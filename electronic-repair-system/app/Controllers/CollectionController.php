<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Models\RepairJob;
use App\Services\CollectionService;

final class CollectionController extends Controller
{
    public function index(): void
    {
        $tab = query('tab') === 'collected' ? 'collected' : 'ready';
        if ($tab === 'ready') {
            $items = DB::all(
                "SELECT j.id, j.reference, j.status, j.updated_at, j.completed_at, d.brand, d.model, dc.name AS category,
                        c.full_name AS customer_name, c.phone AS customer_phone, tu.full_name AS technician_name,
                        t.total, t.balance
                   FROM repair_jobs j
                   JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id
                   JOIN customers c ON c.id = d.customer_id
                   LEFT JOIN technicians te ON te.id = j.technician_id LEFT JOIN users tu ON tu.id = te.user_id
                   LEFT JOIN invoices i ON i.repair_job_id = j.id AND i.is_void = 0
                   LEFT JOIN v_invoice_totals t ON t.invoice_id = i.id
                  WHERE j.status IN ('ready_for_collection','cancelled')
                  ORDER BY j.updated_at"
            );
            $page = null;
        } else {
            $page = Paginator::query(
                "SELECT dc.*, j.reference, j.id AS job_id, c.full_name AS customer_name, c.phone AS customer_phone, d.brand, d.model, u.full_name AS released_by_name
                   FROM device_collections dc JOIN repair_jobs j ON j.id = dc.repair_job_id JOIN devices d ON d.id = j.device_id
                   JOIN customers c ON c.id = d.customer_id JOIN users u ON u.id = dc.released_by
                  ORDER BY dc.collected_at DESC",
                'SELECT COUNT(*) FROM device_collections',
                []
            );
            $items = [];
        }
        $this->view('collections/index', ['title' => 'Collections', 'tab' => $tab, 'items' => $items, 'page' => $page, 'breadcrumbs' => ['Collections' => null]]);
    }

    public function create(int $jobId): void
    {
        $job = $this->orFail(RepairJob::find($jobId), 'Repair job');
        if ($job['status'] === 'collected') {
            flash_error('This device has already been collected.');
            redirect("repairs/$jobId");
        }
        $invoice = DB::one('SELECT i.*, t.total, t.amount_paid, t.balance, t.payment_status FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id WHERE i.repair_job_id = ? AND i.is_void = 0', [$jobId]);
        $this->view('collections/create', [
            'title' => 'Release device · ' . $job['reference'],
            'job' => $job, 'invoice' => $invoice,
            'blockers' => CollectionService::blockers($job),
            'breadcrumbs' => ['Repair jobs' => url('repairs'), $job['reference'] => url("repairs/$jobId"), 'Release device' => null],
        ]);
    }

    public function store(int $jobId): void
    {
        $data = $this->validate([
            'collector_name'      => 'required|min:3|max:100',
            'is_owner'            => 'bool',
            'collector_id_number' => 'nullable|max:30',
            'collector_phone'     => 'nullable|phone',
            'notes'               => 'nullable|max:255',
            'override'            => 'bool',
            'override_reason'     => 'nullable|max:255',
        ]);
        if (!$data['is_owner'] && !$data['collector_id_number']) {
            $this->failBack(new ValidationException('Record the ID number of the person collecting on behalf of the owner.', ['collector_id_number' => 'Required when the collector is not the owner.']));
        }
        $this->attempt(
            fn () => CollectionService::collect($jobId, $data, Auth::actor(), (bool) $data['override']),
            'Device released. The repair job is now closed.',
            "repairs/$jobId"
        );
    }
}
