<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\ValidationException;

/**
 * Invoices and payments.
 *
 * - One invoice per repair job (UNIQUE key). Its lines are:
 *     labour / other charges  -> copied from the approved quotation (editable before payment),
 *     parts                   -> the parts ACTUALLY issued to the job (repair_parts), added
 *                                automatically when issued and never billed twice (UNIQUE key).
 * - Totals, amount paid, balance and payment status are calculated by the view
 *   v_invoice_totals; they are never typed in or stored, so they cannot be wrong.
 * - Payments are never edited or deleted. A mistake is corrected by an
 *   administrator "reversal" (with a reason), which keeps the original record.
 */
final class BillingService
{
    public static function totals(int $invoiceId): array
    {
        return DB::one('SELECT * FROM v_invoice_totals WHERE invoice_id = ?', [$invoiceId])
            ?? throw new HttpException(404, 'Invoice not found.');
    }

    /** Create the invoice for a repair job. Returns the invoice id. */
    public static function createInvoice(int $jobId, array $actor): int
    {
        $job = RepairService::load($jobId);
        if ($existing = DB::value('SELECT id FROM invoices WHERE repair_job_id = ?', [$jobId])) {
            return (int) $existing;
        }
        if (in_array($job['status'], ['received', 'collected'], true)) {
            throw new ValidationException('An invoice can be created once the device has been diagnosed and before it is collected.');
        }
        $quote = DB::one("SELECT * FROM quotations WHERE repair_job_id = ? AND status = 'approved' ORDER BY id DESC LIMIT 1", [$jobId]);

        return DB::transaction(function () use ($job, $quote, $actor) {
            $number = NumberGenerator::next('INV');
            $id = DB::insert('invoices', [
                'invoice_number' => $number,
                'repair_job_id'  => $job['id'],
                'created_by'     => $actor['id'],
            ]);
            // Labour and other charges agreed with the customer on the approved quotation.
            if ($quote) {
                DB::run(
                    "INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price)
                     SELECT ?, item_type, description, quantity, unit_price
                       FROM quotation_items WHERE quotation_id = ? AND item_type IN ('labour','other')",
                    [$id, $quote['id']]
                );
            }
            // Parts actually used on the job.
            foreach (DB::all("SELECT id FROM repair_parts WHERE repair_job_id = ? AND status = 'issued'", [$job['id']]) as $rp) {
                self::syncPartToInvoice((int) $job['id'], (int) $rp['id']);
            }
            AuditLog::record('invoice_created', "Generated invoice $number for {$job['reference']}" . ($quote ? " from quotation {$quote['quotation_number']}" : ''), 'invoice', $id, $actor['id']);
            return $id;
        });
    }

    /** Add an issued part to the job's invoice (if the job has one). Safe to call twice. */
    public static function syncPartToInvoice(int $jobId, int $repairPartId): void
    {
        $invoice = DB::one('SELECT id, is_void FROM invoices WHERE repair_job_id = ?', [$jobId]);
        if (!$invoice || (int) $invoice['is_void']) {
            return;
        }
        DB::run(
            "INSERT IGNORE INTO invoice_items (invoice_id, item_type, repair_part_id, description, quantity, unit_price)
             SELECT ?, 'part', rp.id, CONCAT(sp.name, ' (', sp.sku, ')'), rp.quantity, rp.unit_price
               FROM repair_parts rp JOIN spare_parts sp ON sp.id = rp.spare_part_id
              WHERE rp.id = ? AND rp.status = 'issued'",
            [$invoice['id'], $repairPartId]
        );
    }

    /** Called when a part is returned to stock: take it off the invoice, unless that would leave the customer overpaid. */
    public static function removePartFromInvoice(int $repairPartId): void
    {
        $item = DB::one('SELECT * FROM invoice_items WHERE repair_part_id = ?', [$repairPartId]);
        if (!$item) {
            return;
        }
        $t = self::totals((int) $item['invoice_id']);
        $newTotal = (float) $t['total'] - $item['quantity'] * $item['unit_price'];
        if ($newTotal < (float) $t['amount_paid'] - 0.001) {
            throw new ValidationException('Removing this part would make the payments received exceed the invoice total. Reverse or refund a payment first.');
        }
        DB::run('DELETE FROM invoice_items WHERE id = ?', [$item['id']]);
    }

    /** Add an extra labour/other line to an invoice. */
    public static function addItem(int $invoiceId, array $data, array $actor): void
    {
        $inv = self::editableInvoice($invoiceId);
        if (!in_array($data['item_type'], ['labour', 'other'], true)) {
            throw new ValidationException('Parts are added automatically when issued from stock.');
        }
        DB::insert('invoice_items', [
            'invoice_id'  => $invoiceId,
            'item_type'   => $data['item_type'],
            'description' => $data['description'],
            'quantity'    => (int) $data['quantity'],
            'unit_price'  => $data['unit_price'],
        ]);
        AuditLog::record('invoice_item_added', "Added {$data['item_type']} line \"{$data['description']}\" ({$data['quantity']} x {$data['unit_price']}) to {$inv['invoice_number']}", 'invoice', $invoiceId, $actor['id']);
    }

    public static function removeItem(int $itemId, array $actor): void
    {
        $item = DB::one('SELECT * FROM invoice_items WHERE id = ?', [$itemId]) ?? throw new HttpException(404, 'Invoice line not found.');
        $inv = self::editableInvoice((int) $item['invoice_id']);
        if ($item['repair_part_id']) {
            throw new ValidationException('Part lines are removed by returning the part to stock (Repair job > Parts).');
        }
        $t = self::totals((int) $item['invoice_id']);
        if ((float) $t['total'] - $item['quantity'] * $item['unit_price'] < (float) $t['amount_paid'] - 0.001) {
            throw new ValidationException('Removing this line would make the payments exceed the invoice total.');
        }
        DB::run('DELETE FROM invoice_items WHERE id = ?', [$itemId]);
        AuditLog::record('invoice_item_removed', "Removed line \"{$item['description']}\" from {$inv['invoice_number']}", 'invoice', (int) $item['invoice_id'], $actor['id']);
    }

    /** Discounts need administrator authority and a reason. */
    public static function setDiscount(int $invoiceId, string $amount, ?string $reason, array $actor): void
    {
        if (!Auth::roleCan($actor['role'], 'invoices.discount')) {
            throw new HttpException(403, 'Only an administrator can give discounts.');
        }
        $inv = self::editableInvoice($invoiceId);
        $t = self::totals($invoiceId);
        if ((float) $amount > (float) $t['subtotal']) {
            throw new ValidationException('The discount cannot be larger than the invoice subtotal.');
        }
        if ((float) $t['subtotal'] - (float) $amount < (float) $t['amount_paid'] - 0.001) {
            throw new ValidationException('With this discount the customer would have overpaid. Reduce the discount.');
        }
        if ((float) $amount > 0 && !$reason) {
            throw new ValidationException('Give a reason for the discount.', ['discount_reason' => 'Reason required.']);
        }
        DB::update('invoices', ['discount_amount' => $amount, 'discount_reason' => $reason], 'id = ?', [$invoiceId]);
        AuditLog::record('invoice_discount', "Discount on {$inv['invoice_number']} set to $amount. Reason: $reason", 'invoice', $invoiceId, $actor['id']);
    }

    public static function void(int $invoiceId, string $reason, array $actor): void
    {
        if (!Auth::roleCan($actor['role'], 'invoices.void')) {
            throw new HttpException(403, 'Only an administrator can void invoices.');
        }
        $inv = self::editableInvoice($invoiceId);
        if ((float) self::totals($invoiceId)['amount_paid'] > 0) {
            throw new ValidationException('This invoice has payments. Reverse the payments before voiding it.');
        }
        DB::update('invoices', ['is_void' => 1, 'void_reason' => $reason], 'id = ?', [$invoiceId]);
        AuditLog::record('invoice_voided', "Voided invoice {$inv['invoice_number']}. Reason: $reason", 'invoice', $invoiceId, $actor['id']);
    }

    // ------------------------------------------------------------------
    // Payments
    // ------------------------------------------------------------------

    /**
     * Record a payment (deposit, partial or full). Returns the payment id.
     * The invoice row is locked so two cashiers cannot both collect the last balance.
     */
    public static function recordPayment(int $invoiceId, array $data, array $actor): int
    {
        $amount = (string) $data['amount'];
        $method = $data['method'];
        $ref = $data['transaction_ref'] !== null ? strtoupper(preg_replace('/\s+/', '', (string) $data['transaction_ref'])) : null;

        if ((float) $amount <= 0) {
            throw new ValidationException('Amount must be greater than zero.', ['amount' => 'Must be greater than zero.']);
        }
        if ($method === 'mpesa' && !preg_match('/^[A-Z0-9]{10}$/', (string) $ref)) {
            throw new ValidationException('Enter the 10-character M-Pesa transaction code (e.g. SAB3XY12CD).', ['transaction_ref' => 'Invalid M-Pesa code.']);
        }
        if ($method === 'bank_transfer' && !$ref) {
            throw new ValidationException('Enter the bank transfer reference.', ['transaction_ref' => 'Reference required.']);
        }

        return DB::transaction(function () use ($invoiceId, $amount, $method, $ref, $data, $actor) {
            $inv = DB::one('SELECT i.*, j.reference, j.status AS job_status FROM invoices i JOIN repair_jobs j ON j.id = i.repair_job_id WHERE i.id = ? FOR UPDATE', [$invoiceId])
                ?? throw new HttpException(404, 'Invoice not found.');
            if ((int) $inv['is_void']) {
                throw new ValidationException('This invoice is void; payments cannot be recorded against it.');
            }
            if ($ref && DB::value('SELECT receipt_number FROM payments WHERE transaction_ref = ? AND method = ? AND is_reversed = 0', [$ref, $method])) {
                throw new ValidationException("Transaction reference $ref has already been recorded. Check for a duplicate payment.", ['transaction_ref' => 'Already used.']);
            }
            $t = self::totals($invoiceId);
            $balance = round((float) $t['balance'], 2);
            if ($balance <= 0) {
                throw new ValidationException('This invoice is already fully paid.');
            }
            if ((float) $amount > $balance + 0.001) {
                throw new ValidationException('Amount exceeds the outstanding balance of ' . money($balance) . '.', ['amount' => 'Maximum ' . number_format($balance, 2)]);
            }

            $settles = abs((float) $amount - $balance) < 0.005;
            $type = $settles ? 'full' : ((float) $t['amount_paid'] == 0.0 && !in_array($inv['job_status'], ['completed', 'ready_for_collection'], true) ? 'deposit' : 'partial');

            $receipt = NumberGenerator::next('RCT');
            $id = DB::insert('payments', [
                'receipt_number'  => $receipt,
                'invoice_id'      => $invoiceId,
                'amount'          => $amount,
                'method'          => $method,
                'transaction_ref' => $ref,
                'payment_type'    => $type,
                'notes'           => $data['notes'] ?? null,
                'received_by'     => $actor['id'],
            ]);
            AuditLog::record('payment_recorded', "Receipt $receipt: " . money($amount) . ' (' . payment_method_label($method) . ($ref ? " $ref" : '') . ") on {$inv['invoice_number']} / {$inv['reference']}", 'payment', $id, $actor['id']);
            return $id;
        });
    }

    /** Administrator correction of a wrong payment. The record stays, marked as reversed. */
    public static function reversePayment(int $paymentId, string $reason, array $actor): void
    {
        if (!Auth::roleCan($actor['role'], 'payments.reverse')) {
            throw new HttpException(403, 'Only an administrator can reverse payments.');
        }
        DB::transaction(function () use ($paymentId, $reason, $actor) {
            $p = DB::one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]) ?? throw new HttpException(404, 'Payment not found.');
            if ((int) $p['is_reversed']) {
                throw new ValidationException('This payment has already been reversed.');
            }
            DB::update('payments', [
                'is_reversed'     => 1,
                'reversed_by'     => $actor['id'],
                'reversed_at'     => date('Y-m-d H:i:s'),
                'reversal_reason' => $reason,
            ], 'id = ?', [$paymentId]);
            AuditLog::record('payment_reversed', "Reversed receipt {$p['receipt_number']} (" . money($p['amount']) . "). Reason: $reason", 'payment', $paymentId, $actor['id']);
        });
    }

    private static function editableInvoice(int $invoiceId): array
    {
        $inv = DB::one('SELECT i.*, j.status AS job_status FROM invoices i JOIN repair_jobs j ON j.id = i.repair_job_id WHERE i.id = ?', [$invoiceId])
            ?? throw new HttpException(404, 'Invoice not found.');
        if ((int) $inv['is_void']) {
            throw new ValidationException('This invoice is void and cannot be changed.');
        }
        if ($inv['job_status'] === 'collected') {
            throw new ValidationException('The device has been collected; the invoice is closed.');
        }
        return $inv;
    }
}
