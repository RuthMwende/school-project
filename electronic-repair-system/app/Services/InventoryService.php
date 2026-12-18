<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Models\RepairJob;

/**
 * Spare parts and stock movements.
 *
 * GOLDEN RULE: spare_parts.quantity_in_stock is only ever changed by
 * self::move(), which, inside one database transaction:
 *   1. locks the part row (SELECT ... FOR UPDATE) so two users cannot both take the last item,
 *   2. checks the new quantity is not negative,
 *   3. updates the quantity,
 *   4. writes the matching row in inventory_transactions (the stock ledger).
 * Therefore the stock figure and the ledger can never disagree.
 */
final class InventoryService
{
    // ------------------------------------------------------------------
    // Spare part master data
    // ------------------------------------------------------------------
    public static function createPart(array $data, int $openingQty, array $actor): int
    {
        if (DB::value('SELECT 1 FROM spare_parts WHERE sku = ?', [$data['sku']])) {
            throw new ValidationException('A part with this SKU already exists.', ['sku' => 'SKU already in use.']);
        }
        return DB::transaction(function () use ($data, $openingQty, $actor) {
            $id = DB::insert('spare_parts', $data + ['quantity_in_stock' => 0]);
            if ($openingQty > 0) {
                self::move($id, 'opening_stock', $openingQty, $actor['id'], 'Opening stock', ['unit_cost' => $data['purchase_price']]);
            }
            AuditLog::record('part_created', "Added spare part {$data['sku']} - {$data['name']} (opening stock $openingQty)", 'spare_part', $id, $actor['id']);
            return $id;
        });
    }

    public static function updatePart(int $id, array $data, array $actor): void
    {
        if (DB::value('SELECT 1 FROM spare_parts WHERE sku = ? AND id <> ?', [$data['sku'], $id])) {
            throw new ValidationException('Another part already uses this SKU.', ['sku' => 'SKU already in use.']);
        }
        // Note: quantity is NOT editable here; use a stock adjustment so the change is recorded.
        DB::update('spare_parts', $data, 'id = ?', [$id]);
        AuditLog::record('part_updated', "Updated spare part {$data['sku']}", 'spare_part', $id, $actor['id']);
    }

    /** Manual stock correction (damaged item, stock count difference ...). Administrator only. */
    public static function adjust(int $partId, string $direction, int $qty, string $reason, array $actor): void
    {
        if ($qty < 1) {
            throw new ValidationException('Quantity must be at least 1.');
        }
        $type = $direction === 'in' ? 'adjustment_in' : 'adjustment_out';
        DB::transaction(function () use ($partId, $type, $qty, $reason, $actor, $direction) {
            $after = self::move($partId, $type, $direction === 'in' ? $qty : -$qty, $actor['id'], $reason);
            AuditLog::record('stock_adjusted', "Stock adjustment ($type) of $qty on part #$partId. New balance $after. Reason: $reason", 'spare_part', $partId, $actor['id']);
        });
    }

    // ------------------------------------------------------------------
    // Parts used on repairs
    // ------------------------------------------------------------------

    /**
     * Step 1-2 of the workflow: a technician requests a part for a job.
     * If approval is not required by the settings (or the requester may issue parts),
     * the part is issued immediately.
     */
    public static function requestPart(int $jobId, int $partId, int $qty, ?string $notes, array $actor): array
    {
        $job = RepairService::load($jobId);
        if ($actor['role'] === 'technician' && !RepairJob::isAssignedTo($job, $actor)) {
            throw new HttpException(403, 'You can only request parts for jobs assigned to you.');
        }
        if (!in_array($job['status'], ['under_diagnosis', 'awaiting_approval', 'awaiting_parts', 'in_repair'], true)) {
            throw new ValidationException('Parts can only be requested while the job is being diagnosed or repaired.');
        }
        if ($qty < 1 || $qty > 100) {
            throw new ValidationException('Quantity must be between 1 and 100.');
        }
        $part = DB::one('SELECT * FROM spare_parts WHERE id = ? AND is_active = 1', [$partId]);
        if (!$part) {
            throw new ValidationException('Select a valid spare part.', ['spare_part_id' => 'Select a spare part.']);
        }

        $id = DB::transaction(function () use ($job, $part, $qty, $notes, $actor) {
            $id = DB::insert('repair_parts', [
                'repair_job_id' => $job['id'],
                'spare_part_id' => $part['id'],
                'quantity'      => $qty,
                'unit_price'    => $part['selling_price'],   // price frozen at time of use
                'requested_by'  => $actor['id'],
                'notes'         => $notes,
            ]);
            AuditLog::record('part_requested', "Requested {$qty} x {$part['name']} for {$job['reference']}", 'repair_job', (int) $job['id'], $actor['id']);
            return $id;
        });

        $autoIssue = setting('require_part_approval', '1') !== '1' || Auth::roleCan($actor['role'], 'parts.issue');
        if ($autoIssue) {
            try {
                self::issuePart($id, $actor, true);
                return ['id' => $id, 'issued' => true, 'message' => "{$qty} x {$part['name']} issued from stock and added to the job."];
            } catch (ValidationException $e) {
                // e.g. not enough stock: the request stays pending so it can be issued when stock arrives.
                Notifier::roles(['admin'], 'part_request', "Part needed for {$job['reference']}", "{$qty} x {$part['name']} could not be issued: " . $e->getMessage(), "repairs/{$job['id']}#parts", $actor['id']);
                return ['id' => $id, 'issued' => false, 'message' => 'Request recorded but NOT issued: ' . $e->getMessage()];
            }
        }
        Notifier::roles(['admin', 'receptionist'], 'part_request', "Part request for {$job['reference']}", "{$qty} x {$part['name']} requested. Approve to issue from stock.", "repairs/{$job['id']}#parts", $actor['id']);
        return ['id' => $id, 'issued' => false, 'message' => 'Part request sent for approval.'];
    }

    /**
     * Steps 3-8: approve a request, check stock, deduct it, record the ledger row,
     * keep the part linked to the job, and add it to the job's invoice if one exists.
     * All in ONE transaction. Calling it twice for the same request is impossible:
     * the request row is locked and must still be in status "requested".
     */
    public static function issuePart(int $repairPartId, array $actor, bool $requestedBySelf = false): void
    {
        if (!$requestedBySelf && !Auth::roleCan($actor['role'], 'parts.issue')) {
            throw new HttpException(403, 'You are not allowed to issue parts from stock.');
        }
        $lowStock = null;
        DB::transaction(function () use ($repairPartId, $actor, &$lowStock) {
            $rp = DB::one('SELECT rp.*, j.reference, j.status AS job_status, j.technician_id FROM repair_parts rp JOIN repair_jobs j ON j.id = rp.repair_job_id WHERE rp.id = ? FOR UPDATE', [$repairPartId]);
            if (!$rp) {
                throw new ValidationException('Part request not found.');
            }
            if ($rp['status'] !== 'requested') {
                throw new ValidationException('This part request has already been ' . $rp['status'] . '. Stock was not deducted again.');
            }
            if (!in_array($rp['job_status'], RepairJob::WORKABLE, true)) {
                throw new ValidationException('The job is no longer in progress; the part cannot be issued.');
            }

            $part = DB::one('SELECT name, quantity_in_stock, reorder_level FROM spare_parts WHERE id = ?', [$rp['spare_part_id']]);
            $after = self::move((int) $rp['spare_part_id'], 'repair_out', -(int) $rp['quantity'], $actor['id'], "Used on {$rp['reference']}", ['repair_part_id' => $rp['id']]);

            DB::update('repair_parts', ['status' => 'issued', 'actioned_by' => $actor['id'], 'actioned_at' => date('Y-m-d H:i:s')], 'id = ?', [$rp['id']]);
            BillingService::syncPartToInvoice((int) $rp['repair_job_id'], (int) $rp['id']);

            AuditLog::record('part_issued', "Issued {$rp['quantity']} x {$part['name']} to {$rp['reference']} (stock now $after)", 'repair_job', (int) $rp['repair_job_id'], $actor['id']);
            if ((int) $rp['requested_by'] !== $actor['id']) {
                Notifier::user((int) $rp['requested_by'], 'part_issued', "Part issued for {$rp['reference']}", "{$rp['quantity']} x {$part['name']} has been issued to you.", "repairs/{$rp['repair_job_id']}#parts");
            }
            if ($after <= (int) $part['reorder_level'] && (int) $part['quantity_in_stock'] > (int) $part['reorder_level']) {
                $lowStock = [$rp['spare_part_id'], $part['name'], $after];
            }
        });
        if ($lowStock) {
            Notifier::roles(['admin'], 'low_stock', "Low stock: {$lowStock[1]}", "Only {$lowStock[2]} left. Re-order from your supplier.", "inventory/{$lowStock[0]}");
        }
    }

    public static function rejectPart(int $repairPartId, string $reason, array $actor): void
    {
        $rp = DB::one('SELECT rp.*, j.reference FROM repair_parts rp JOIN repair_jobs j ON j.id = rp.repair_job_id WHERE rp.id = ?', [$repairPartId]);
        if (!$rp || $rp['status'] !== 'requested') {
            throw new ValidationException('Only pending requests can be rejected.');
        }
        $own = (int) $rp['requested_by'] === $actor['id'];
        if (!$own && !Auth::roleCan($actor['role'], 'parts.issue')) {
            throw new HttpException(403, 'You cannot reject this request.');
        }
        DB::update('repair_parts', ['status' => 'rejected', 'actioned_by' => $actor['id'], 'actioned_at' => date('Y-m-d H:i:s'), 'notes' => $reason], "id = ? AND status = 'requested'", [$repairPartId]);
        AuditLog::record('part_rejected', ($own ? 'Withdrew' : 'Rejected') . " part request #{$repairPartId} on {$rp['reference']}: $reason", 'repair_job', (int) $rp['repair_job_id'], $actor['id']);
        if (!$own) {
            Notifier::user((int) $rp['requested_by'], 'part_rejected', "Part request rejected ({$rp['reference']})", $reason, "repairs/{$rp['repair_job_id']}#parts");
        }
    }

    /** Return an issued (unused) part to stock. Removes it from the invoice. Administrator only. */
    public static function returnPart(int $repairPartId, string $reason, array $actor): void
    {
        if (!Auth::roleCan($actor['role'], 'parts.return')) {
            throw new HttpException(403, 'Only an administrator can return parts to stock.');
        }
        DB::transaction(function () use ($repairPartId, $reason, $actor) {
            $rp = DB::one('SELECT rp.*, j.reference, j.status AS job_status FROM repair_parts rp JOIN repair_jobs j ON j.id = rp.repair_job_id WHERE rp.id = ? FOR UPDATE', [$repairPartId]);
            if (!$rp || $rp['status'] !== 'issued') {
                throw new ValidationException('Only issued parts can be returned to stock.');
            }
            if ($rp['job_status'] === 'collected') {
                throw new ValidationException('The device has already been collected; parts can no longer be returned against this job.');
            }
            BillingService::removePartFromInvoice((int) $rp['id']);
            $after = self::move((int) $rp['spare_part_id'], 'repair_return', (int) $rp['quantity'], $actor['id'], "Returned from {$rp['reference']}: $reason", ['repair_part_id' => $rp['id']]);
            DB::update('repair_parts', ['status' => 'returned', 'actioned_by' => $actor['id'], 'actioned_at' => date('Y-m-d H:i:s'), 'notes' => $reason], 'id = ?', [$rp['id']]);
            AuditLog::record('part_returned', "Returned {$rp['quantity']} x part #{$rp['spare_part_id']} from {$rp['reference']} to stock (now $after). Reason: $reason", 'repair_job', (int) $rp['repair_job_id'], $actor['id']);
        });
    }

    // ------------------------------------------------------------------
    // Purchases from suppliers
    // ------------------------------------------------------------------

    /** Receive a purchase order: every line is added to stock in one transaction. */
    public static function receivePurchase(int $purchaseId, array $actor): void
    {
        DB::transaction(function () use ($purchaseId, $actor) {
            $p = DB::one('SELECT * FROM purchases WHERE id = ? FOR UPDATE', [$purchaseId]);
            if (!$p) {
                throw new ValidationException('Purchase not found.');
            }
            if ($p['status'] !== 'ordered') {
                throw new ValidationException('This purchase has already been ' . $p['status'] . '. Stock was not added again.');
            }
            $items = DB::all('SELECT pi.*, sp.name FROM purchase_items pi JOIN spare_parts sp ON sp.id = pi.spare_part_id WHERE pi.purchase_id = ?', [$purchaseId]);
            if (!$items) {
                throw new ValidationException('The purchase has no items.');
            }
            foreach ($items as $item) {
                self::move((int) $item['spare_part_id'], 'purchase_in', (int) $item['quantity'], $actor['id'], "Received on {$p['purchase_number']}", [
                    'purchase_item_id' => $item['id'],
                    'unit_cost'        => $item['unit_cost'],
                ]);
                // Keep the latest buying price on the part record.
                DB::update('spare_parts', ['purchase_price' => $item['unit_cost'], 'default_supplier_id' => $p['supplier_id']], 'id = ?', [$item['spare_part_id']]);
            }
            DB::update('purchases', ['status' => 'received', 'received_at' => date('Y-m-d H:i:s'), 'received_by' => $actor['id']], 'id = ?', [$purchaseId]);
            AuditLog::record('purchase_received', "Received purchase {$p['purchase_number']} (" . count($items) . ' lines) into stock', 'purchase', $purchaseId, $actor['id']);
        });
        self::notifyWaitingJobs();
    }

    /** After new stock arrives, tell the front office which "Awaiting Spare Parts" jobs can continue. */
    private static function notifyWaitingJobs(): void
    {
        $count = (int) DB::value("SELECT COUNT(*) FROM repair_jobs WHERE status = 'awaiting_parts'");
        if ($count > 0) {
            Notifier::roles(['admin', 'receptionist'], 'stock_received', 'New stock received', "$count job(s) are awaiting spare parts. Check whether they can now continue.", 'repairs?status=awaiting_parts');
        }
    }

    // ------------------------------------------------------------------
    // The one and only place where stock quantities change
    // ------------------------------------------------------------------
    /**
     * @param int $delta positive = into stock, negative = out of stock
     * @return int the new quantity
     */
    public static function move(int $partId, string $type, int $delta, int $userId, ?string $notes = null, array $extra = []): int
    {
        return DB::transaction(function () use ($partId, $type, $delta, $userId, $notes, $extra) {
            $part = DB::one('SELECT id, name, quantity_in_stock, purchase_price FROM spare_parts WHERE id = ? FOR UPDATE', [$partId]);
            if (!$part) {
                throw new ValidationException('Spare part not found.');
            }
            $after = (int) $part['quantity_in_stock'] + $delta;
            if ($after < 0) {
                throw new ValidationException(sprintf(
                    'Not enough stock of "%s": %d available, %d needed. Record a purchase first.',
                    $part['name'], $part['quantity_in_stock'], -$delta
                ));
            }
            DB::update('spare_parts', ['quantity_in_stock' => $after], 'id = ?', [$partId]);
            DB::insert('inventory_transactions', [
                'spare_part_id'    => $partId,
                'txn_type'         => $type,
                'quantity'         => $delta,
                'balance_after'    => $after,
                'unit_cost'        => $extra['unit_cost'] ?? $part['purchase_price'],
                'repair_part_id'   => $extra['repair_part_id'] ?? null,
                'purchase_item_id' => $extra['purchase_item_id'] ?? null,
                'user_id'          => $userId,
                'notes'            => $notes ? mb_substr($notes, 0, 255) : null,
            ]);
            return $after;
        });
    }
}
