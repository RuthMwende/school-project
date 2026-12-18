<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/**
 * Repair job queries and the repair STATUS WORKFLOW.
 */
final class RepairJob
{
    /**
     * Allowed manual status changes ("from" => list of "to").
     * "collected" is deliberately absent: a job only becomes collected through the
     * Collections module (CollectionService), which checks payment and records who collected.
     */
    public const TRANSITIONS = [
        'received'             => ['under_diagnosis', 'cancelled'],
        'under_diagnosis'      => ['awaiting_approval', 'awaiting_parts', 'in_repair', 'cancelled'],
        'awaiting_approval'    => ['under_diagnosis', 'awaiting_parts', 'in_repair', 'cancelled'],
        'awaiting_parts'       => ['in_repair', 'cancelled'],
        'in_repair'            => ['awaiting_parts', 'completed', 'cancelled'],
        'completed'            => ['ready_for_collection', 'in_repair'],
        'ready_for_collection' => ['in_repair'],
        'collected'            => [],
        'cancelled'            => [],
    ];

    /** Statuses a technician may set (on jobs assigned to him/her). */
    public const TECHNICIAN_STATUSES = ['under_diagnosis', 'awaiting_parts', 'in_repair', 'completed'];

    /** Statuses in which the device may be handed back to the customer. */
    public const COLLECTABLE = ['ready_for_collection', 'cancelled'];

    /** Statuses in which work (diagnosis, parts) can still be recorded. */
    public const WORKABLE = ['received', 'under_diagnosis', 'awaiting_approval', 'awaiting_parts', 'in_repair'];

    private static ?array $statuses = null;

    /** code => [label, colour, sort_order, is_open] (from the repair_statuses table). */
    public static function statuses(): array
    {
        if (self::$statuses === null) {
            self::$statuses = [];
            foreach (DB::all('SELECT * FROM repair_statuses ORDER BY sort_order') as $s) {
                self::$statuses[$s['code']] = $s;
            }
        }
        return self::$statuses;
    }

    public static function label(string $code): string
    {
        return self::statuses()[$code]['label'] ?? $code;
    }

    /** Base SELECT that joins everything a job page needs. */
    public const SELECT = "
        SELECT j.*, d.brand, d.model, d.serial_number, d.imei, d.operating_system, d.colour,
               dc.name AS category, d.customer_id,
               c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email, c.customer_code,
               tu.full_name AS technician_name, cu.full_name AS created_by_name,
               rs.label AS status_label
          FROM repair_jobs j
          JOIN devices d            ON d.id = j.device_id
          JOIN device_categories dc ON dc.id = d.category_id
          JOIN customers c          ON c.id = d.customer_id
          JOIN repair_statuses rs   ON rs.code = j.status
          LEFT JOIN technicians t   ON t.id = j.technician_id
          LEFT JOIN users tu        ON tu.id = t.user_id
          JOIN users cu             ON cu.id = j.created_by";

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE j.id = ?', [$id]);
    }

    public static function history(int $jobId): array
    {
        return DB::all(
            'SELECT h.*, u.full_name AS user_name FROM repair_status_history h
               JOIN users u ON u.id = h.changed_by
              WHERE h.repair_job_id = ? ORDER BY h.changed_at, h.id',
            [$jobId]
        );
    }

    public static function diagnostics(int $jobId): array
    {
        return DB::all(
            'SELECT rd.*, u.full_name AS recorded_by_name FROM repair_diagnostics rd
               JOIN users u ON u.id = rd.recorded_by
              WHERE rd.repair_job_id = ? ORDER BY rd.diagnosed_at DESC, rd.id DESC',
            [$jobId]
        );
    }

    public static function notes(int $jobId): array
    {
        return DB::all(
            'SELECT n.*, u.full_name AS user_name, r.name AS role_name FROM repair_notes n
               JOIN users u ON u.id = n.user_id JOIN roles r ON r.id = u.role_id
              WHERE n.repair_job_id = ? ORDER BY n.created_at DESC, n.id DESC',
            [$jobId]
        );
    }

    public static function parts(int $jobId): array
    {
        return DB::all(
            'SELECT rp.*, sp.name AS part_name, sp.sku, sp.quantity_in_stock,
                    ru.full_name AS requested_by_name, au.full_name AS actioned_by_name
               FROM repair_parts rp
               JOIN spare_parts sp ON sp.id = rp.spare_part_id
               JOIN users ru ON ru.id = rp.requested_by
               LEFT JOIN users au ON au.id = rp.actioned_by
              WHERE rp.repair_job_id = ? ORDER BY rp.requested_at, rp.id',
            [$jobId]
        );
    }

    public static function assignments(int $jobId): array
    {
        return DB::all(
            'SELECT ta.*, tu.full_name AS technician_name, au.full_name AS assigned_by_name
               FROM technician_assignments ta
               JOIN technicians t ON t.id = ta.technician_id
               JOIN users tu ON tu.id = t.user_id
               JOIN users au ON au.id = ta.assigned_by
              WHERE ta.repair_job_id = ? ORDER BY ta.assigned_at, ta.id',
            [$jobId]
        );
    }

    /**
     * Can this actor VIEW this job? Technicians see jobs currently or previously
     * assigned to them (their repair history), nothing else.
     */
    public static function visibleTo(array $job, array $actor): bool
    {
        if ($actor['role'] !== 'technician') {
            return true;
        }
        if (self::isAssignedTo($job, $actor)) {
            return true;
        }
        return $actor['technician_id'] !== null && (bool) DB::value(
            'SELECT 1 FROM technician_assignments WHERE repair_job_id = ? AND technician_id = ? LIMIT 1',
            [$job['id'], $actor['technician_id']]
        );
    }

    /** Is the job CURRENTLY assigned to this technician? (required to change it) */
    public static function isAssignedTo(array $job, array $actor): bool
    {
        return $actor['technician_id'] !== null && (int) $job['technician_id'] === (int) $actor['technician_id'];
    }
}
