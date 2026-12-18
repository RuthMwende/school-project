<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Services\BillingService;

/**
 * Payments are recorded (never edited or deleted). M-Pesa payments are received
 * on the shop's till/paybill outside the system; the cashier types in the
 * M-Pesa confirmation code, which is validated for format and duplicates.
 */
final class PaymentController extends Controller
{
    private const SELECT = 'SELECT p.*, i.invoice_number, i.id AS invoice_id, j.reference, j.id AS job_id,
                                   c.full_name AS customer_name, c.phone AS customer_phone,
                                   u.full_name AS received_by_name, ru.full_name AS reversed_by_name
                              FROM payments p
                              JOIN invoices i ON i.id = p.invoice_id
                              JOIN repair_jobs j ON j.id = i.repair_job_id
                              JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id
                              JOIN users u ON u.id = p.received_by LEFT JOIN users ru ON ru.id = p.reversed_by';

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        if (in_array($m = query('method'), ['cash', 'mpesa', 'bank_transfer'], true)) { $where[] = 'p.method = ?'; $params[] = $m; }
        if (query('reversed') === '1') { $where[] = 'p.is_reversed = 1'; }
        if ($q = query('q')) {
            $where[] = '(p.receipt_number LIKE ? OR p.transaction_ref LIKE ? OR i.invoice_number LIKE ? OR j.reference LIKE ? OR c.full_name LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $from = query('from') ?: date('Y-m-01');
        $to = query('to') ?: date('Y-m-d');
        $where[] = 'p.paid_at BETWEEN ? AND ?';
        array_push($params, $from . ' 00:00:00', $to . ' 23:59:59');
        $w = implode(' AND ', $where);
        $joins = 'FROM payments p JOIN invoices i ON i.id = p.invoice_id JOIN repair_jobs j ON j.id = i.repair_job_id JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id';
        $page = Paginator::query(self::SELECT . " WHERE $w ORDER BY p.paid_at DESC, p.id DESC", "SELECT COUNT(*) $joins WHERE $w", $params, 25);
        $byMethod = DB::all("SELECT p.method, COUNT(*) AS n, SUM(p.amount) AS total $joins WHERE $w AND p.is_reversed = 0 GROUP BY p.method", $params);
        $this->view('payments/index', ['title' => 'Payments', 'page' => $page, 'byMethod' => $byMethod, 'from' => $from, 'to' => $to, 'breadcrumbs' => ['Payments' => null]]);
    }

    public function store(int $invoiceId): void
    {
        $data = $this->validate([
            'amount'          => 'required|money|min_value:1',
            'method'          => 'required|in:cash,mpesa,bank_transfer',
            'transaction_ref' => 'nullable|max:50',
            'notes'           => 'nullable|max:255',
        ]);
        try {
            $id = BillingService::recordPayment($invoiceId, $data, Auth::actor());
        } catch (ValidationException $e) {
            $this->failBack($e, "invoices/$invoiceId#payment");
        }
        $receipt = DB::value('SELECT receipt_number FROM payments WHERE id = ?', [$id]);
        flash_success("Payment recorded. Receipt $receipt.");
        \App\Core\Session::flash('print_receipt', $id);
        redirect("invoices/$invoiceId");
    }

    public function receipt(int $id): void
    {
        $p = $this->orFail(DB::one(self::SELECT . ' WHERE p.id = ?', [$id]), 'Payment');
        $t = BillingService::totals((int) $p['invoice_id']);
        // Balance immediately after this payment (receipts printed later stay correct).
        $paidUpTo = (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id = ? AND is_reversed = 0 AND (paid_at < ? OR (paid_at = ? AND id <= ?))', [$p['invoice_id'], $p['paid_at'], $p['paid_at'], $id]);
        $this->view('print/receipt', ['title' => 'Receipt ' . $p['receipt_number'], 'p' => $p, 't' => $t, 'paidUpTo' => $paidUpTo,
            'backUrl' => url('invoices/' . $p['invoice_id'])], 'layouts/print');
    }

    public function reverse(int $id): void
    {
        $data = $this->validate(['reason' => 'required|min:5|max:255']);
        $invoiceId = (int) DB::value('SELECT invoice_id FROM payments WHERE id = ?', [$id]);
        $this->attempt(fn () => BillingService::reversePayment($id, $data['reason'], Auth::actor()), 'Payment reversed. The original record is kept for audit.', $invoiceId ? "invoices/$invoiceId" : 'payments');
    }
}
