<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Models\RepairJob;
use App\Services\CollectionService;
use App\Services\InventoryService;
use App\Services\RepairService;

/**
 * Repair jobs: the centre of the system. Thin controller - the workflow rules
 * are in App\Services\RepairService, InventoryService, QuotationService, etc.
 */
final class RepairController extends Controller
{
    private const INTAKE_RULES = [
        'priority'             => 'required|in:low,normal,high,urgent',
        'reported_fault'       => 'required|min:5|max:2000',
        'device_condition'     => 'nullable|max:2000',
        'accessories'          => 'nullable|max:255',
        'initial_diagnosis'    => 'nullable|max:2000',
        'estimated_cost'       => 'nullable|money',
        'estimated_completion' => 'nullable|date|after_or_today',
    ];

    public function index(): void
    {
        $actor = Auth::actor();
        $where = ['1=1'];
        $params = [];

        if ($actor['role'] === 'technician') {
            // Technicians see their own queue (current jobs) and history (jobs they worked on).
            if (query('scope') === 'history') {
                $where[] = 'j.id IN (SELECT repair_job_id FROM technician_assignments WHERE technician_id = ?)';
            } else {
                $where[] = 'j.technician_id = ?';
            }
            $params[] = $actor['technician_id'] ?? 0;
        } elseif ($tech = (int) query('technician')) {
            $where[] = 'j.technician_id = ?';
            $params[] = $tech;
        } elseif (query('technician') === 'none') {
            $where[] = 'j.technician_id IS NULL';
        }

        $status = query('status');
        if ($status === 'open') {
            $where[] = 's.is_open = 1';
        } elseif ($status === 'completed') {
            $where[] = "j.status IN ('completed','ready_for_collection','collected')";
        } elseif ($status !== '' && isset(RepairJob::statuses()[$status])) {
            $where[] = 'j.status = ?';
            $params[] = $status;
        }
        if ($q = query('q')) {
            $where[] = '(j.reference LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ? OR d.imei LIKE ? OR d.serial_number LIKE ? OR d.brand LIKE ? OR d.model LIKE ? OR j.reported_fault LIKE ?)';
            array_push($params, ...array_fill(0, 8, "%$q%"));
        }
        if ($p = query('priority')) {
            $where[] = 'j.priority = ?';
            $params[] = $p;
        }
        if ($cat = (int) query('category')) {
            $where[] = 'd.category_id = ?';
            $params[] = $cat;
        }
        match (query('period')) {
            'today' => $where[] = 'DATE(j.received_at) = CURDATE()',
            'week'  => $where[] = 'j.received_at >= (CURDATE() - INTERVAL 7 DAY)',
            'month' => $where[] = "j.received_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
            default => null,
        };
        if (query('parts') === 'pending') {
            $where[] = "EXISTS (SELECT 1 FROM repair_parts rp WHERE rp.repair_job_id = j.id AND rp.status = 'requested')";
        }
        if (query('overdue') === '1') {
            $where[] = "s.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection') AND j.estimated_completion < CURDATE()";
        }

        $w = implode(' AND ', $where);
        $from = "FROM repair_jobs j
                 JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id
                 JOIN customers c ON c.id = d.customer_id JOIN repair_statuses s ON s.code = j.status
                 LEFT JOIN technicians t ON t.id = j.technician_id LEFT JOIN users tu ON tu.id = t.user_id";
        $page = Paginator::query(
            "SELECT j.id, j.reference, j.status, j.priority, j.reported_fault, j.received_at, j.estimated_completion, j.completed_at,
                    d.brand, d.model, dc.name AS category, c.full_name AS customer_name, c.phone AS customer_phone,
                    tu.full_name AS technician_name, s.is_open,
                    (SELECT COUNT(*) FROM repair_parts rp WHERE rp.repair_job_id = j.id AND rp.status = 'requested') AS pending_parts
               $from WHERE $w
              ORDER BY s.is_open DESC, FIELD(j.priority,'urgent','high','normal','low'), j.received_at DESC",
            "SELECT COUNT(*) $from WHERE $w",
            $params
        );

        $this->view('repairs/index', [
            'title' => $actor['role'] === 'technician' ? 'My repair jobs' : 'Repair jobs',
            'page' => $page,
            'statuses' => RepairJob::statuses(),
            'technicians' => $this->technicians(),
            'categories' => DB::all('SELECT * FROM device_categories ORDER BY id'),
            'isTech' => $actor['role'] === 'technician',
            'breadcrumbs' => ['Repair jobs' => null],
        ]);
    }

    public function create(): void
    {
        $this->view('repairs/create', [
            'title' => 'New repair job',
            'customers' => DB::all('SELECT id, full_name, phone FROM customers WHERE is_archived = 0 ORDER BY full_name'),
            'technicians' => $this->technicians(true),
            'selectedCustomer' => (int) query('customer_id'),
            'selectedDevice' => (int) query('device_id'),
            'breadcrumbs' => ['Repair jobs' => url('repairs'), 'New' => null],
        ]);
    }

    public function store(): void
    {
        $data = $this->validate(self::INTAKE_RULES + ['customer_id' => 'required|integer', 'device_id' => 'required|integer', 'technician_id' => 'nullable|integer']);
        try {
            $owner = DB::value('SELECT customer_id FROM devices WHERE id = ?', [$data['device_id']]);
            if ((int) $owner !== (int) $data['customer_id']) {
                throw new ValidationException('The selected device does not belong to the selected customer.', ['device_id' => 'Wrong device.']);
            }
            $id = RepairService::create($data, Auth::actor());
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        $ref = DB::value('SELECT reference FROM repair_jobs WHERE id = ?', [$id]);
        flash_success("Repair job $ref created. Print the job card for the customer.");
        redirect("repairs/$id");
    }

    public function show(int $id): void
    {
        $actor = Auth::actor();
        $job = $this->orFail(RepairJob::find($id), 'Repair job');
        if (!RepairJob::visibleTo($job, $actor)) {
            throw new HttpException(403, 'This job is not assigned to you.');
        }
        $quotations = DB::all(
            'SELECT q.*, t.total, u.full_name AS issued_by_name FROM quotations q JOIN v_quotation_totals t ON t.quotation_id = q.id
               JOIN users u ON u.id = q.issued_by WHERE q.repair_job_id = ? ORDER BY q.issued_at DESC',
            [$id]
        );
        $invoice = DB::one('SELECT i.*, t.* FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id WHERE i.repair_job_id = ?', [$id]);
        $collection = DB::one('SELECT dc.*, u.full_name AS released_by_name FROM device_collections dc JOIN users u ON u.id = dc.released_by WHERE dc.repair_job_id = ?', [$id]);

        // Which status buttons to offer this user (the service re-checks everything).
        $transitions = RepairJob::TRANSITIONS[$job['status']] ?? [];
        if ($actor['role'] === 'technician') {
            $transitions = RepairJob::isAssignedTo($job, $actor) ? array_values(array_intersect($transitions, RepairJob::TECHNICIAN_STATUSES)) : [];
        }

        $this->view('repairs/show', [
            'title' => $job['reference'],
            'job' => $job,
            'actor' => $actor,
            'canWork' => $actor['role'] !== 'technician' || RepairJob::isAssignedTo($job, $actor),
            'statuses' => RepairJob::statuses(),
            'transitions' => $transitions,
            'history' => RepairJob::history($id),
            'diagnostics' => RepairJob::diagnostics($id),
            'notes' => RepairJob::notes($id),
            'parts' => RepairJob::parts($id),
            'assignments' => RepairJob::assignments($id),
            'quotations' => $quotations,
            'invoice' => $invoice,
            'collection' => $collection,
            'collectBlockers' => in_array($job['status'], RepairJob::COLLECTABLE, true) ? CollectionService::blockers($job) : null,
            'technicians' => $this->technicians(true),
            'spareParts' => DB::all('SELECT id, sku, name, quantity_in_stock, selling_price FROM spare_parts WHERE is_active = 1 ORDER BY name'),
            'breadcrumbs' => ['Repair jobs' => url('repairs'), $job['reference'] => null],
        ]);
    }

    public function edit(int $id): void
    {
        $job = $this->orFail(RepairJob::find($id), 'Repair job');
        $this->view('repairs/edit', ['title' => 'Edit ' . $job['reference'], 'job' => $job,
            'breadcrumbs' => ['Repair jobs' => url('repairs'), $job['reference'] => url("repairs/$id"), 'Edit intake' => null]]);
    }

    public function update(int $id): void
    {
        $rules = self::INTAKE_RULES;
        $rules['estimated_completion'] = 'nullable|date'; // an existing date may already be in the past
        $data = $this->validate($rules);
        $this->attempt(fn () => RepairService::update($id, $data, Auth::actor()), 'Intake details updated.', "repairs/$id");
    }

    public function assign(int $id): void
    {
        $data = $this->validate(['technician_id' => 'required|integer', 'notes' => 'nullable|max:255']);
        $this->attempt(fn () => RepairService::assign($id, (int) $data['technician_id'], Auth::actor(), $data['notes']), 'Technician assigned.', "repairs/$id");
    }

    public function status(int $id): void
    {
        $data = $this->validate(['status' => 'required|max:30', 'remarks' => 'nullable|max:255', 'override' => 'bool']);
        $label = RepairJob::label($data['status']);
        $this->attempt(fn () => RepairService::changeStatus($id, $data['status'], Auth::actor(), $data['remarks'], (bool) $data['override']), "Status changed to \"$label\".", "repairs/$id");
    }

    public function diagnosisForm(int $id): void
    {
        $actor = Auth::actor();
        $job = $this->orFail(RepairJob::find($id), 'Repair job');
        if ($actor['role'] === 'technician' && !RepairJob::isAssignedTo($job, $actor)) {
            throw new HttpException(403, 'You can only diagnose jobs assigned to you.');
        }
        $this->view('repairs/diagnosis', [
            'title' => 'Diagnosis · ' . $job['reference'], 'job' => $job, 'previous' => RepairJob::diagnostics($id),
            'breadcrumbs' => ['Repair jobs' => url('repairs'), $job['reference'] => url("repairs/$id"), 'Diagnosis' => null],
        ]);
    }

    public function diagnose(int $id): void
    {
        $data = $this->validate([
            'identified_fault'     => 'required|min:3|max:255',
            'findings'             => 'required|min:5|max:4000',
            'recommended_repairs'  => 'nullable|max:4000',
            'required_parts'       => 'nullable|max:2000',
            'labour_cost'          => 'required|money',
            'estimated_parts_cost' => 'required|money',
        ]);
        $this->attempt(fn () => RepairService::diagnose($id, $data, Auth::actor()), 'Diagnosis recorded. The front office has been notified to prepare a quotation.', "repairs/$id");
    }

    public function addNote(int $id): void
    {
        $data = $this->validate(['note' => 'required|min:2|max:2000']);
        $this->attempt(fn () => RepairService::addNote($id, $data['note'], Auth::actor()), 'Note added.', "repairs/$id#notes");
    }

    public function requestPart(int $id): void
    {
        $data = $this->validate(['spare_part_id' => 'required|integer', 'quantity' => 'required|integer|min_value:1|max_value:100', 'notes' => 'nullable|max:255']);
        try {
            $result = InventoryService::requestPart($id, (int) $data['spare_part_id'], (int) $data['quantity'], $data['notes'], Auth::actor());
        } catch (ValidationException $e) {
            $this->failBack($e, "repairs/$id#parts");
        }
        $result['issued'] || str_starts_with($result['message'], 'Part request sent') ? flash_success($result['message']) : flash_error($result['message']);
        redirect("repairs/$id#parts");
    }

    public function issuePart(int $repairPartId): void
    {
        $jobId = $this->partJob($repairPartId);
        $this->attempt(fn () => InventoryService::issuePart($repairPartId, Auth::actor()), 'Part issued: stock deducted and added to the job.', "repairs/$jobId#parts");
    }

    public function rejectPart(int $repairPartId): void
    {
        $jobId = $this->partJob($repairPartId);
        $reason = trim((string) input('reason', '')) ?: 'Not approved';
        $this->attempt(fn () => InventoryService::rejectPart($repairPartId, mb_substr($reason, 0, 255), Auth::actor()), 'Part request closed.', "repairs/$jobId#parts");
    }

    public function returnPart(int $repairPartId): void
    {
        $jobId = $this->partJob($repairPartId);
        $data = $this->validate(['reason' => 'required|min:3|max:255']);
        $this->attempt(fn () => InventoryService::returnPart($repairPartId, $data['reason'], Auth::actor()), 'Part returned to stock and removed from the invoice.', "repairs/$jobId#parts");
    }

    /** Printable job card / intake receipt given to the customer when the device is left. */
    public function jobCard(int $id): void
    {
        $job = $this->orFail(RepairJob::find($id), 'Repair job');
        if (!RepairJob::visibleTo($job, Auth::actor())) {
            throw new HttpException(403, 'This job is not assigned to you.');
        }
        $this->view('print/job_card', ['title' => 'Job card ' . $job['reference'], 'job' => $job, 'backUrl' => url("repairs/$id")], 'layouts/print');
    }

    // ------------------------------------------------------------------
    private function partJob(int $repairPartId): int
    {
        $jobId = DB::value('SELECT repair_job_id FROM repair_parts WHERE id = ?', [$repairPartId]);
        if (!$jobId) {
            throw new HttpException(404, 'Part request not found.');
        }
        return (int) $jobId;
    }

    private function technicians(bool $activeOnly = false): array
    {
        return DB::all(
            "SELECT t.id, u.full_name,
                    (SELECT COUNT(*) FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status
                      WHERE j.technician_id = t.id AND s.is_open = 1 AND j.status <> 'ready_for_collection') AS open_jobs,
                    (SELECT GROUP_CONCAT(sp.name ORDER BY sp.name SEPARATOR ', ') FROM technician_specializations ts
                       JOIN specializations sp ON sp.id = ts.specialization_id WHERE ts.technician_id = t.id) AS specializations
               FROM technicians t JOIN users u ON u.id = t.user_id
              " . ($activeOnly ? 'WHERE t.is_active = 1 AND u.is_active = 1' : '') . '
              ORDER BY u.full_name'
        );
    }
}
