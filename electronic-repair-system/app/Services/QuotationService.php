<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\ValidationException;

/**
 * Quotations: the price offered to the customer before repair work starts.
 *
 * Rules:
 *  - A quotation belongs to one repair job; a job may have several over time
 *    (e.g. the first was rejected), but only ONE may be pending at a time.
 *  - Totals are never stored; they come from the quotation_items lines (view v_quotation_totals).
 *  - An expired quotation cannot be approved; issue a new one.
 *  - Approving moves the job forward automatically:
 *       all quoted parts in stock -> "In Repair", otherwise -> "Awaiting Spare Parts".
 */
final class QuotationService
{
    /**
     * @param array $items list of ['item_type','spare_part_id','description','quantity','unit_price']
     */
    public static function create(int $jobId, string $description, string $validUntil, array $items, array $actor): int
    {
        $job = RepairService::load($jobId);
        if (!in_array($job['status'], ['under_diagnosis', 'awaiting_approval', 'awaiting_parts', 'in_repair'], true)) {
            throw new ValidationException('A quotation can only be prepared after diagnosis has started and before the repair is completed.');
        }
        if (DB::value("SELECT 1 FROM quotations WHERE repair_job_id = ? AND status = 'pending' LIMIT 1", [$jobId])) {
            throw new ValidationException('This job already has a pending quotation. Record the customer\'s response to it first.');
        }
        if (DB::value("SELECT 1 FROM quotations WHERE repair_job_id = ? AND status = 'approved' LIMIT 1", [$jobId])) {
            throw new ValidationException('This job already has an approved quotation. Extra work can be added to the invoice instead.');
        }
        if ($validUntil < date('Y-m-d')) {
            throw new ValidationException('The validity date cannot be in the past.', ['valid_until' => 'Cannot be in the past.']);
        }
        $items = self::cleanItems($items);

        return DB::transaction(function () use ($job, $description, $validUntil, $items, $actor) {
            $number = NumberGenerator::next('QUO');
            $id = DB::insert('quotations', [
                'quotation_number' => $number,
                'repair_job_id'    => $job['id'],
                'description'      => $description,
                'valid_until'      => $validUntil,
                'issued_by'        => $actor['id'],
            ]);
            foreach ($items as $item) {
                DB::insert('quotation_items', $item + ['quotation_id' => $id]);
            }
            if ($job['status'] === 'under_diagnosis') {
                RepairService::setStatus($job, 'under_diagnosis', 'awaiting_approval', $actor['id'], "Quotation $number sent to customer");
            }
            $total = DB::value('SELECT total FROM v_quotation_totals WHERE quotation_id = ?', [$id]);
            AuditLog::record('quotation_created', "Quotation $number for {$job['reference']} (" . money($total) . ')', 'quotation', $id, $actor['id']);
            Notifier::roles(['admin', 'receptionist'], 'quotation_pending', "Quotation $number awaiting customer", "Total " . money($total) . " for {$job['reference']}. Record the customer's response.", "quotations/$id", $actor['id']);
            return $id;
        });
    }

    /** Record the customer's approval or rejection. */
    public static function respond(int $quotationId, bool $approved, string $method, ?string $notes, array $actor): void
    {
        $q = DB::one('SELECT * FROM quotations WHERE id = ?', [$quotationId]);
        if (!$q) {
            throw new ValidationException('Quotation not found.');
        }
        if ($q['status'] !== 'pending') {
            throw new ValidationException('This quotation has already been ' . $q['status'] . '.');
        }
        if ($approved && $q['valid_until'] < date('Y-m-d')) {
            throw new ValidationException('This quotation expired on ' . fmt_date($q['valid_until']) . '. Prepare a new quotation with current prices.');
        }
        $job = RepairService::load((int) $q['repair_job_id']);

        DB::transaction(function () use ($q, $job, $approved, $method, $notes, $actor) {
            $changed = DB::update('quotations', [
                'status'          => $approved ? 'approved' : 'rejected',
                'response_method' => $method,
                'responded_at'    => date('Y-m-d H:i:s'),
                'responded_by'    => $actor['id'],
                'response_notes'  => $notes,
            ], "id = ? AND status = 'pending'", [$q['id']]);
            if ($changed !== 1) {
                throw new ValidationException('This quotation was already answered.');
            }

            $word = $approved ? 'approved' : 'rejected';
            AuditLog::record("quotation_$word", "Customer $word quotation {$q['quotation_number']} via $method", 'quotation', (int) $q['id'], $actor['id']);

            if ($approved && in_array($job['status'], ['under_diagnosis', 'awaiting_approval'], true)) {
                $next = self::partsAvailable((int) $q['id']) ? 'in_repair' : 'awaiting_parts';
                RepairService::setStatus($job, $job['status'], $next, $actor['id'], "Customer approved quotation {$q['quotation_number']}");
            }
            $msg = $approved ? 'The customer approved the quotation. Proceed with the repair.' : 'The customer rejected the quotation. Discuss alternatives or cancel the job.';
            Notifier::technician($job['technician_id'] ? (int) $job['technician_id'] : null, 'quotation_' . $word, "Quotation $word: {$job['reference']}", $msg, "repairs/{$job['id']}");
            Notifier::roles(['admin'], 'quotation_' . $word, "Quotation $word: {$job['reference']}", $msg, "repairs/{$job['id']}", $actor['id']);
        });
    }

    /** Are all spare parts listed on the quotation currently in stock? */
    public static function partsAvailable(int $quotationId): bool
    {
        $short = DB::value(
            "SELECT COUNT(*) FROM (
                 SELECT qi.spare_part_id, SUM(qi.quantity) AS needed
                   FROM quotation_items qi
                  WHERE qi.quotation_id = ? AND qi.spare_part_id IS NOT NULL
                  GROUP BY qi.spare_part_id) need
               JOIN spare_parts sp ON sp.id = need.spare_part_id
              WHERE sp.quantity_in_stock < need.needed",
            [$quotationId]
        );
        return (int) $short === 0;
    }

    /** Validate the item lines typed on the form. */
    private static function cleanItems(array $items): array
    {
        $clean = [];
        foreach ($items as $i => $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            $partId = (int) ($item['spare_part_id'] ?? 0) ?: null;
            if ($desc === '' && !$partId) {
                continue; // empty row on the form
            }
            $type = $item['item_type'] ?? 'other';
            $qty = filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT);
            $price = $item['unit_price'] ?? '';
            if (!in_array($type, ['labour', 'part', 'other'], true)) {
                throw new ValidationException('Line ' . ($i + 1) . ': invalid item type.');
            }
            if ($qty === false || $qty < 1 || $qty > 1000) {
                throw new ValidationException('Line ' . ($i + 1) . ': quantity must be a whole number of at least 1.');
            }
            if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string) $price)) {
                throw new ValidationException('Line ' . ($i + 1) . ': enter a valid unit price.');
            }
            if ($type === 'part') {
                $part = $partId ? DB::one('SELECT name FROM spare_parts WHERE id = ? AND is_active = 1', [$partId]) : null;
                if (!$part) {
                    throw new ValidationException('Line ' . ($i + 1) . ': select a spare part from inventory.');
                }
                $desc = $desc !== '' ? $desc : $part['name'];
            } else {
                $partId = null;
            }
            $clean[] = [
                'item_type'     => $type,
                'spare_part_id' => $partId,
                'description'   => mb_substr($desc, 0, 255),
                'quantity'      => $qty,
                'unit_price'    => $price,
            ];
        }
        if (!$clean) {
            throw new ValidationException('Add at least one line (labour, part or other charge) to the quotation.');
        }
        return $clean;
    }
}
