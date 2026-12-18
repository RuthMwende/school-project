<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Models\RepairJob;

/**
 * Business logic of the repair workflow:
 *   create job -> assign technician -> diagnose -> (quotation) -> repair -> complete -> ready.
 *
 * Every method receives the acting user ($actor = ['id','role','technician_id'])
 * so that rules such as "a technician may only update his/her own jobs" are
 * enforced here, on the server, whatever page the request came from.
 */
final class RepairService
{
    /** Register a new repair job for an existing device. Returns the new job id. */
    public static function create(array $data, array $actor): int
    {
        $device = DB::one('SELECT d.*, c.is_archived AS customer_archived FROM devices d JOIN customers c ON c.id = d.customer_id WHERE d.id = ?', [$data['device_id']]);
        if (!$device || (int) $device['is_archived'] || (int) $device['customer_archived']) {
            throw new ValidationException('Select a valid, active device.', ['device_id' => 'Select a valid device.']);
        }
        $open = DB::value(
            "SELECT j.reference FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status
              WHERE j.device_id = ? AND s.is_open = 1 LIMIT 1",
            [$data['device_id']]
        );
        if ($open) {
            throw new ValidationException("This device already has an open repair job ($open). Update that job instead of creating a duplicate.");
        }

        return DB::transaction(function () use ($data, $actor) {
            $reference = NumberGenerator::next('REP');
            $jobId = DB::insert('repair_jobs', [
                'reference'            => $reference,
                'device_id'            => (int) $data['device_id'],
                'status'               => 'received',
                'priority'             => $data['priority'] ?? 'normal',
                'reported_fault'       => $data['reported_fault'],
                'device_condition'     => $data['device_condition'] ?? null,
                'accessories'          => $data['accessories'] ?? null,
                'initial_diagnosis'    => $data['initial_diagnosis'] ?? null,
                'estimated_cost'       => $data['estimated_cost'] ?? null,
                'estimated_completion' => $data['estimated_completion'] ?? null,
                'created_by'           => $actor['id'],
            ]);
            self::logStatus($jobId, null, 'received', $actor['id'], 'Device received and booked in');
            AuditLog::record('repair_created', "Created repair job $reference", 'repair_job', $jobId, $actor['id']);
            Notifier::roles(['admin', 'receptionist'], 'repair_new', "New repair job $reference", 'A new device was booked in: ' . mb_substr($data['reported_fault'], 0, 120), "repairs/$jobId", $actor['id']);

            if (!empty($data['technician_id'])) {
                self::assign($jobId, (int) $data['technician_id'], $actor, 'Assigned at intake');
            }
            return $jobId;
        });
    }

    /** Update intake details (fault, condition, accessories, estimates). */
    public static function update(int $jobId, array $data, array $actor): void
    {
        $job = self::load($jobId);
        if (!(int) RepairJob::statuses()[$job['status']]['is_open']) {
            throw new ValidationException('A closed (collected or cancelled) job cannot be edited.');
        }
        DB::update('repair_jobs', [
            'priority'             => $data['priority'],
            'reported_fault'       => $data['reported_fault'],
            'device_condition'     => $data['device_condition'],
            'accessories'          => $data['accessories'],
            'initial_diagnosis'    => $data['initial_diagnosis'],
            'estimated_cost'       => $data['estimated_cost'],
            'estimated_completion' => $data['estimated_completion'],
        ], 'id = ?', [$jobId]);
        AuditLog::record('repair_updated', "Updated intake details of {$job['reference']}", 'repair_job', $jobId, $actor['id']);
    }

    /** Assign (or re-assign) a technician. The previous assignment is closed, not deleted. */
    public static function assign(int $jobId, int $technicianId, array $actor, ?string $notes = null): void
    {
        $job = self::load($jobId);
        if (!(int) RepairJob::statuses()[$job['status']]['is_open'] || $job['status'] === 'ready_for_collection') {
            throw new ValidationException('Technicians can only be assigned to jobs that are still in progress.');
        }
        $tech = DB::one(
            'SELECT t.id, u.full_name FROM technicians t JOIN users u ON u.id = t.user_id
              WHERE t.id = ? AND t.is_active = 1 AND u.is_active = 1',
            [$technicianId]
        );
        if (!$tech) {
            throw new ValidationException('Select an active technician.', ['technician_id' => 'Select an active technician.']);
        }
        if ((int) $job['technician_id'] === $technicianId) {
            throw new ValidationException("{$tech['full_name']} is already assigned to this job.");
        }

        DB::transaction(function () use ($job, $tech, $technicianId, $actor, $notes) {
            DB::run('UPDATE technician_assignments SET ended_at = NOW() WHERE repair_job_id = ? AND ended_at IS NULL', [$job['id']]);
            DB::insert('technician_assignments', [
                'repair_job_id' => $job['id'],
                'technician_id' => $technicianId,
                'assigned_by'   => $actor['id'],
                'notes'         => $notes,
            ]);
            DB::update('repair_jobs', ['technician_id' => $technicianId], 'id = ?', [$job['id']]);
            AuditLog::record('technician_assigned', "Assigned {$job['reference']} to {$tech['full_name']}", 'repair_job', (int) $job['id'], $actor['id']);
            Notifier::technician($technicianId, 'repair_assigned', "Job {$job['reference']} assigned to you", 'Reported fault: ' . mb_substr($job['reported_fault'], 0, 150), "repairs/{$job['id']}", $actor['id']);
        });
    }

    /**
     * Change the status of a job, enforcing the workflow rules.
     * $override lets an administrator bypass the "approved quotation" rule (recorded in the remarks and audit log).
     */
    public static function changeStatus(int $jobId, string $to, array $actor, ?string $remarks = null, bool $override = false): void
    {
        $job = self::load($jobId);
        $from = $job['status'];
        $statuses = RepairJob::statuses();

        if (!isset($statuses[$to])) {
            throw new ValidationException('Unknown status.');
        }
        if ($to === 'collected') {
            throw new ValidationException('Use the Collection process to release a device to the customer.');
        }
        if (!in_array($to, RepairJob::TRANSITIONS[$from] ?? [], true)) {
            throw new ValidationException(sprintf('A job cannot move from "%s" to "%s".', $statuses[$from]['label'], $statuses[$to]['label']));
        }

        // Role rules
        if ($actor['role'] === 'technician') {
            if (!RepairJob::isAssignedTo($job, $actor)) {
                throw new HttpException(403, 'You can only update jobs assigned to you.');
            }
            if (!in_array($to, RepairJob::TECHNICIAN_STATUSES, true)) {
                throw new ValidationException('Technicians cannot set this status. Ask the front office.');
            }
        }

        // Workflow rules
        if (in_array($to, ['awaiting_approval', 'in_repair', 'awaiting_parts'], true)
            && !DB::value('SELECT 1 FROM repair_diagnostics WHERE repair_job_id = ? LIMIT 1', [$jobId])) {
            throw new ValidationException('Record a diagnosis before moving the job to this stage.');
        }
        if ($to === 'in_repair' && in_array($from, ['under_diagnosis', 'awaiting_approval', 'awaiting_parts'], true)
            && !DB::value("SELECT 1 FROM quotations WHERE repair_job_id = ? AND status = 'approved' LIMIT 1", [$jobId])) {
            if (!$override || !Auth::roleCan($actor['role'], 'repairs.override')) {
                throw new ValidationException('The customer has not approved a quotation for this job. Record the approval first (or an administrator can override with a reason).');
            }
            if (!$remarks) {
                throw new ValidationException('Give a reason for overriding the approval requirement.', ['remarks' => 'Reason required for override.']);
            }
            $remarks = '[OVERRIDE: no approved quotation] ' . $remarks;
        }
        if ($to === 'completed' && !$job['technician_id']) {
            throw new ValidationException('Assign a technician before marking the repair as completed.');
        }
        if ($to === 'completed' && DB::value("SELECT 1 FROM repair_parts WHERE repair_job_id = ? AND status = 'requested' LIMIT 1", [$jobId])) {
            throw new ValidationException('There are spare-part requests still waiting for approval. Issue or reject them first.');
        }

        DB::transaction(function () use ($job, $from, $to, $actor, $remarks, $statuses) {
            self::setStatus($job, $from, $to, $actor['id'], $remarks);

            if ($to === 'cancelled') {
                // Outstanding part requests are no longer needed.
                DB::run(
                    "UPDATE repair_parts SET status = 'rejected', actioned_by = ?, actioned_at = NOW(), notes = CONCAT_WS(' | ', notes, 'Job cancelled')
                      WHERE repair_job_id = ? AND status = 'requested'",
                    [$actor['id'], $job['id']]
                );
            }

            $label = $statuses[$to]['label'];
            if ($to === 'completed') {
                Notifier::roles(['admin', 'receptionist'], 'repair_completed', "Repair {$job['reference']} completed", 'The repair is complete. Prepare the invoice and inform the customer.', "repairs/{$job['id']}", $actor['id']);
            } else {
                Notifier::roles(['admin', 'receptionist'], 'repair_status', "{$job['reference']}: $label", 'Status changed from ' . $statuses[$from]['label'] . " to $label.", "repairs/{$job['id']}", $actor['id']);
            }
            Notifier::technician($job['technician_id'] ? (int) $job['technician_id'] : null, 'repair_status', "{$job['reference']}: $label", 'Status changed from ' . $statuses[$from]['label'] . " to $label.", "repairs/{$job['id']}", $actor['id']);
        });
    }

    /**
     * Low-level status write + history row. Also used by QuotationService and
     * CollectionService, which perform their own checks first.
     */
    public static function setStatus(array $job, string $from, string $to, int $userId, ?string $remarks = null): void
    {
        $fields = ['status' => $to];
        if ($to === 'completed') {
            $fields['completed_at'] = date('Y-m-d H:i:s');
        }
        if ($to === 'in_repair' && $from !== 'awaiting_parts') {
            $fields['completed_at'] = null;   // re-work after completion
        }
        // Optimistic check: only update if nobody changed the status in the meantime.
        $changed = DB::update('repair_jobs', $fields, 'id = ? AND status = ?', [$job['id'], $from]);
        if ($changed !== 1) {
            throw new ValidationException('The job status was changed by someone else. Refresh the page and try again.');
        }
        self::logStatus((int) $job['id'], $from, $to, $userId, $remarks);
        AuditLog::record('repair_status', "{$job['reference']}: $from -> $to" . ($remarks ? " ($remarks)" : ''), 'repair_job', (int) $job['id'], $userId);
    }

    private static function logStatus(int $jobId, ?string $from, string $to, int $userId, ?string $remarks): void
    {
        DB::insert('repair_status_history', [
            'repair_job_id' => $jobId,
            'from_status'   => $from,
            'to_status'     => $to,
            'changed_by'    => $userId,
            'remarks'       => $remarks ? mb_substr($remarks, 0, 255) : null,
        ]);
    }

    /** Record the technician's diagnosis. Moves a "Received" job to "Under Diagnosis" automatically. */
    public static function diagnose(int $jobId, array $data, array $actor): int
    {
        $job = self::load($jobId);
        if ($actor['role'] === 'technician' && !RepairJob::isAssignedTo($job, $actor)) {
            throw new HttpException(403, 'You can only diagnose jobs assigned to you.');
        }
        if (!in_array($job['status'], RepairJob::WORKABLE, true)) {
            throw new ValidationException('A diagnosis can only be recorded while the job is being worked on.');
        }

        return DB::transaction(function () use ($job, $data, $actor) {
            $id = DB::insert('repair_diagnostics', [
                'repair_job_id'        => $job['id'],
                'technician_id'        => $actor['technician_id'] ?? $job['technician_id'],
                'recorded_by'          => $actor['id'],
                'identified_fault'     => $data['identified_fault'],
                'findings'             => $data['findings'],
                'recommended_repairs'  => $data['recommended_repairs'] ?? null,
                'required_parts'       => $data['required_parts'] ?? null,
                'labour_cost'          => $data['labour_cost'] ?? 0,
                'estimated_parts_cost' => $data['estimated_parts_cost'] ?? 0,
            ]);
            if ($job['status'] === 'received') {
                self::setStatus($job, 'received', 'under_diagnosis', $actor['id'], 'Diagnosis started');
            }
            AuditLog::record('repair_diagnosed', "Diagnosis recorded for {$job['reference']}: {$data['identified_fault']}", 'repair_job', (int) $job['id'], $actor['id']);
            Notifier::roles(['admin', 'receptionist'], 'repair_diagnosed', "Diagnosis ready: {$job['reference']}", $data['identified_fault'] . ' — prepare a quotation for the customer.', "repairs/{$job['id']}", $actor['id']);
            return $id;
        });
    }

    public static function addNote(int $jobId, string $note, array $actor): void
    {
        $job = self::load($jobId);
        if (!RepairJob::visibleTo($job, $actor)) {
            throw new HttpException(403, 'You cannot add notes to this job.');
        }
        DB::insert('repair_notes', ['repair_job_id' => $jobId, 'user_id' => $actor['id'], 'note' => $note]);
        AuditLog::record('repair_note', "Note added to {$job['reference']}", 'repair_job', $jobId, $actor['id']);
    }

    public static function load(int $jobId): array
    {
        $job = DB::one('SELECT * FROM repair_jobs WHERE id = ?', [$jobId]);
        if (!$job) {
            throw new HttpException(404, 'Repair job not found.');
        }
        return $job;
    }
}
