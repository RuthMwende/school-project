<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Services\BillingService;

final class InvoiceController extends Controller
{
    public const SELECT = "SELECT i.*, t.labour_total, t.parts_total, t.other_total, t.subtotal, t.total, t.amount_paid, t.balance, t.payment_status,
                                  j.reference, j.status AS job_status, j.id AS job_id, j.completed_at,
                                  d.brand, d.model, dc.name AS category, d.imei, d.serial_number,
                                  c.id AS customer_id, c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email, c.customer_code,
                                  u.full_name AS created_by_name
                             FROM invoices i
                             JOIN v_invoice_totals t ON t.invoice_id = i.id
                             JOIN repair_jobs j ON j.id = i.repair_job_id
                             JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id
                             JOIN customers c ON c.id = d.customer_id
                             JOIN users u ON u.id = i.created_by";

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        $status = query('status');
        if ($status === 'outstanding') {
            $where[] = "t.payment_status IN ('unpaid','partially_paid')";
        } elseif (in_array($status, ['unpaid', 'partially_paid', 'paid', 'void'], true)) {
            $where[] = 't.payment_status = ?';
            $params[] = $status;
        }
        if ($q = query('q')) {
            $where[] = '(i.invoice_number LIKE ? OR j.reference LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        if ($from = query('from')) { $where[] = 'i.issued_at >= ?'; $params[] = $from . ' 00:00:00'; }
        if ($to = query('to'))     { $where[] = 'i.issued_at <= ?'; $params[] = $to . ' 23:59:59'; }
        $w = implode(' AND ', $where);
        $from = "FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id JOIN repair_jobs j ON j.id = i.repair_job_id JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id WHERE $w";
        $page = Paginator::query(self::SELECT . " WHERE $w ORDER BY i.issued_at DESC, i.id DESC", "SELECT COUNT(*) $from", $params);
        $sum = DB::one("SELECT COALESCE(SUM(t.total),0) AS total, COALESCE(SUM(t.amount_paid),0) AS paid, COALESCE(SUM(GREATEST(t.balance,0)),0) AS balance $from AND i.is_void = 0", $params);
        $this->view('invoices/index', ['title' => 'Invoices', 'page' => $page, 'sum' => $sum, 'breadcrumbs' => ['Invoices' => null]]);
    }

    public function store(int $jobId): void
    {
        try {
            $id = BillingService::createInvoice($jobId, Auth::actor());
        } catch (ValidationException $e) {
            $this->failBack($e, "repairs/$jobId");
        }
        flash_success('Invoice ready. Labour from the approved quotation and the parts used have been added.');
        redirect("invoices/$id");
    }

    public function show(int $id): void
    {
        $inv = $this->orFail(DB::one(self::SELECT . ' WHERE i.id = ?', [$id]), 'Invoice');
        $this->view('invoices/show', [
            'title' => $inv['invoice_number'],
            'inv' => $inv,
            'items' => $this->items($id),
            'payments' => DB::all(
                'SELECT p.*, u.full_name AS received_by_name, ru.full_name AS reversed_by_name FROM payments p
                   JOIN users u ON u.id = p.received_by LEFT JOIN users ru ON ru.id = p.reversed_by
                  WHERE p.invoice_id = ? ORDER BY p.paid_at, p.id',
                [$id]
            ),
            'editable' => !$inv['is_void'] && $inv['job_status'] !== 'collected',
            'breadcrumbs' => ['Invoices' => url('invoices'), $inv['invoice_number'] => null],
        ]);
    }

    public function addItem(int $id): void
    {
        $data = $this->validate([
            'item_type'   => 'required|in:labour,other',
            'description' => 'required|min:3|max:255',
            'quantity'    => 'required|integer|min_value:1|max_value:1000',
            'unit_price'  => 'required|money',
        ]);
        $this->attempt(fn () => BillingService::addItem($id, $data, Auth::actor()), 'Charge added to the invoice.', "invoices/$id");
    }

    public function removeItem(int $itemId): void
    {
        $invoiceId = (int) DB::value('SELECT invoice_id FROM invoice_items WHERE id = ?', [$itemId]);
        $this->attempt(fn () => BillingService::removeItem($itemId, Auth::actor()), 'Line removed.', $invoiceId ? "invoices/$invoiceId" : 'invoices');
    }

    public function discount(int $id): void
    {
        $data = $this->validate(['discount_amount' => 'required|money', 'discount_reason' => 'nullable|max:255']);
        $this->attempt(fn () => BillingService::setDiscount($id, $data['discount_amount'], $data['discount_reason'], Auth::actor()), 'Discount updated.', "invoices/$id");
    }

    public function void(int $id): void
    {
        $data = $this->validate(['void_reason' => 'required|min:5|max:255']);
        $this->attempt(fn () => BillingService::void($id, $data['void_reason'], Auth::actor()), 'Invoice voided.', "invoices/$id");
    }

    public function print(int $id): void
    {
        $inv = $this->orFail(DB::one(self::SELECT . ' WHERE i.id = ?', [$id]), 'Invoice');
        $payments = DB::all('SELECT * FROM payments WHERE invoice_id = ? AND is_reversed = 0 ORDER BY paid_at', [$id]);
        $this->view('print/invoice', ['title' => 'Invoice ' . $inv['invoice_number'], 'inv' => $inv, 'items' => $this->items($id), 'payments' => $payments, 'backUrl' => url("invoices/$id")], 'layouts/print');
    }

    private function items(int $id): array
    {
        return DB::all("SELECT ii.*, sp.sku FROM invoice_items ii LEFT JOIN repair_parts rp ON rp.id = ii.repair_part_id LEFT JOIN spare_parts sp ON sp.id = rp.spare_part_id
                         WHERE ii.invoice_id = ? ORDER BY FIELD(ii.item_type,'labour','part','other'), ii.id", [$id]);
    }
}
