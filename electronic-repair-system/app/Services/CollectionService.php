<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Models\RepairJob;

/**
 * Releasing a device to the customer.
 *
 * Checks before release:
 *   1. The job is "Ready for Collection" (repaired) or "Cancelled" (returned unrepaired).
 *   2. A repaired device has an invoice, and (if the setting requires it) a zero balance.
 *   3. Anything else needs an administrator OVERRIDE with a written reason,
 *      which is stored on the collection record and in the audit log.
 * Then: record who collected it, set the job to "Collected", write history.
 */
final class CollectionService
{
    /** What is blocking collection? Empty array = ready to release. */
    public static function blockers(array $job): array
    {
        $blockers = [];
        if (!in_array($job['status'], RepairJob::COLLECTABLE, true)) {
            $blockers[] = 'The job is "' . RepairJob::label($job['status']) . '". Only jobs that are Ready for Collection (or Cancelled) can be collected.';
            return $blockers;
        }
        $t = DB::one('SELECT t.* FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id WHERE i.repair_job_id = ? AND i.is_void = 0', [$job['id']]);
        if ($job['status'] === 'ready_for_collection' && !$t) {
            $blockers[] = 'No invoice has been generated for this repair.';
        }
        if ($t && (float) $t['balance'] > 0.004 && setting('require_full_payment', '1') === '1') {
            $blockers[] = 'Outstanding balance of ' . money($t['balance']) . ' must be paid first.';
        }
        return $blockers;
    }

    public static function collect(int $jobId, array $data, array $actor, bool $override = false): int
    {
        $job = RepairService::load($jobId);
        if ($job['status'] === 'collected') {
            throw new ValidationException('This device has already been collected.');
        }
        if (!in_array($job['status'], RepairJob::COLLECTABLE, true)) {
            // Status rule cannot be overridden: a device still being repaired must not leave the shop.
            throw new ValidationException(self::blockers($job)[0]);
        }
        $blockers = self::blockers($job);
        if ($blockers) {
            if (!$override) {
                throw new ValidationException('Cannot release the device: ' . implode(' ', $blockers));
            }
            if (!Auth::roleCan($actor['role'], 'collections.override')) {
                throw new HttpException(403, 'Only an administrator can authorise a collection override.');
            }
            if (empty($data['override_reason'])) {
                throw new ValidationException('Give the reason for the override.', ['override_reason' => 'Reason required.']);
            }
        }

        return DB::transaction(function () use ($job, $data, $actor, $blockers) {
            $balance = (float) (DB::value('SELECT t.balance FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id WHERE i.repair_job_id = ? AND i.is_void = 0', [$job['id']]) ?? 0);
            $id = DB::insert('device_collections', [
                'repair_job_id'         => $job['id'],
                'collector_name'        => $data['collector_name'],
                'collector_id_number'   => $data['collector_id_number'] ?? null,
                'collector_phone'       => $data['collector_phone'] ?? null,
                'is_owner'              => (int) ($data['is_owner'] ?? 1),
                'balance_at_collection' => max(0, $balance),
                'is_override'           => $blockers ? 1 : 0,
                'override_reason'       => $blockers ? $data['override_reason'] : null,
                'notes'                 => $data['notes'] ?? null,
                'released_by'           => $actor['id'],
            ]);
            $remarks = 'Collected by ' . $data['collector_name'] . ($blockers ? ' [OVERRIDE: ' . $data['override_reason'] . ']' : '');
            RepairService::setStatus($job, $job['status'], 'collected', $actor['id'], $remarks);
            AuditLog::record($blockers ? 'collection_override' : 'device_collected', "{$job['reference']} released. $remarks" . ($balance > 0 ? ' (balance ' . money($balance) . ')' : ''), 'repair_job', (int) $job['id'], $actor['id']);
            if ($blockers) {
                Notifier::roles(['admin'], 'collection_override', "Override collection: {$job['reference']}", implode(' ', $blockers) . ' Reason: ' . $data['override_reason'], "repairs/{$job['id']}", $actor['id']);
            }
            return $id;
        });
    }
}
