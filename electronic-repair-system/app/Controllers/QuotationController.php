<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Models\RepairJob;
use App\Services\QuotationService;

final class QuotationController extends Controller
{
    private const SELECT = "SELECT q.*, t.labour_total, t.parts_total, t.other_total, t.total,
                                   j.reference, j.status AS job_status, j.id AS job_id,
                                   d.brand, d.model, dc.name AS category, d.imei, d.serial_number,
                                   c.id AS customer_id, c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email,
                                   iu.full_name AS issued_by_name, ru.full_name AS responded_by_name
                              FROM quotations q
                              JOIN v_quotation_totals t ON t.quotation_id = q.id
                              JOIN repair_jobs j ON j.id = q.repair_job_id
                              JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id
                              JOIN customers c ON c.id = d.customer_id
                              JOIN users iu ON iu.id = q.issued_by
                              LEFT JOIN users ru ON ru.id = q.responded_by";

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        $status = query('status');
        if ($status === 'expired') {
            $where[] = "q.status = 'pending' AND q.valid_until < CURDATE()";
        } elseif (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where[] = 'q.status = ?';
            $params[] = $status;
        }
        if ($q = query('q')) {
            $where[] = '(q.quotation_number LIKE ? OR j.reference LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $w = implode(' AND ', $where);
        $page = Paginator::query(
            self::SELECT . " WHERE $w ORDER BY q.status = 'pending' DESC, q.issued_at DESC",
            "SELECT COUNT(*) FROM quotations q JOIN repair_jobs j ON j.id = q.repair_job_id JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id WHERE $w",
            $params
        );
        $this->view('quotations/index', ['title' => 'Quotations', 'page' => $page, 'breadcrumbs' => ['Quotations' => null]]);
    }

    public function create(int $jobId): void
    {
        $job = $this->orFail(RepairJob::find($jobId), 'Repair job');
        $diagnosis = RepairJob::diagnostics($jobId)[0] ?? null;
        $this->view('quotations/create', [
            'title' => 'New quotation · ' . $job['reference'],
            'job' => $job,
            'diagnosis' => $diagnosis,
            'parts' => DB::all('SELECT id, sku, name, selling_price, quantity_in_stock FROM spare_parts WHERE is_active = 1 ORDER BY name'),
            'validDays' => (int) setting('quotation_validity_days', '7'),
            'breadcrumbs' => ['Repair jobs' => url('repairs'), $job['reference'] => url("repairs/$jobId"), 'New quotation' => null],
        ]);
    }

    public function store(int $jobId): void
    {
        $data = $this->validate(['description' => 'required|min:5|max:4000', 'valid_until' => 'required|date|after_or_today']);
        $items = is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [];
        try {
            $id = QuotationService::create($jobId, $data['description'], $data['valid_until'], $items, Auth::actor());
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        flash_success('Quotation created. Share it with the customer and record their answer.');
        redirect("quotations/$id");
    }

    public function show(int $id): void
    {
        $q = $this->orFail(DB::one(self::SELECT . ' WHERE q.id = ?', [$id]), 'Quotation');
        $this->view('quotations/show', [
            'title' => $q['quotation_number'], 'q' => $q,
            'items' => DB::all('SELECT qi.*, sp.sku, sp.quantity_in_stock FROM quotation_items qi LEFT JOIN spare_parts sp ON sp.id = qi.spare_part_id WHERE qi.quotation_id = ? ORDER BY FIELD(qi.item_type,\'labour\',\'part\',\'other\'), qi.id', [$id]),
            'partsAvailable' => QuotationService::partsAvailable($id),
            'breadcrumbs' => ['Quotations' => url('quotations'), $q['quotation_number'] => null],
        ]);
    }

    public function respond(int $id): void
    {
        $data = $this->validate([
            'decision' => 'required|in:approved,rejected',
            'method'   => 'required|in:in_person,phone_call,sms,whatsapp,email',
            'notes'    => 'nullable|max:255',
        ]);
        $approved = $data['decision'] === 'approved';
        $this->attempt(
            fn () => QuotationService::respond($id, $approved, $data['method'], $data['notes'], Auth::actor()),
            $approved ? 'Approval recorded. The job has moved forward automatically.' : 'Rejection recorded. You may prepare a new quotation or cancel the job.',
            "quotations/$id"
        );
    }

    public function print(int $id): void
    {
        $q = $this->orFail(DB::one(self::SELECT . ' WHERE q.id = ?', [$id]), 'Quotation');
        $items = DB::all('SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY FIELD(item_type,\'labour\',\'part\',\'other\'), id', [$id]);
        $this->view('print/quotation', ['title' => 'Quotation ' . $q['quotation_number'], 'q' => $q, 'items' => $items, 'backUrl' => url("quotations/$id")], 'layouts/print');
    }
}
