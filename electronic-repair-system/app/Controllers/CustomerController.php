<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Services\AuditLog;
use App\Services\NumberGenerator;

final class CustomerController extends Controller
{
    private const RULES = [
        'full_name' => 'required|min:3|max:100',
        'phone'     => 'required|phone',
        'alt_phone' => 'nullable|phone',
        'email'     => 'nullable|email|max:120',
        'address'   => 'nullable|max:255',
        'notes'     => 'nullable|max:2000',
    ];

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        if ($q = query('q')) {
            $where[] = '(c.full_name LIKE ? OR c.phone LIKE ? OR c.alt_phone LIKE ? OR c.email LIKE ? OR c.customer_code LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $status = query('status', 'active');
        if ($status === 'active') $where[] = 'c.is_archived = 0';
        if ($status === 'archived') $where[] = 'c.is_archived = 1';
        if (query('balance') === 'outstanding') {
            $where[] = "EXISTS (SELECT 1 FROM devices d2 JOIN repair_jobs j2 ON j2.device_id = d2.id JOIN invoices i2 ON i2.repair_job_id = j2.id
                                JOIN v_invoice_totals t2 ON t2.invoice_id = i2.id WHERE d2.customer_id = c.id AND t2.balance > 0 AND i2.is_void = 0)";
        }
        $w = implode(' AND ', $where);
        $sort = ['name' => 'c.full_name', 'newest' => 'c.created_at DESC', 'oldest' => 'c.created_at'][query('sort', 'newest')] ?? 'c.created_at DESC';

        $page = Paginator::query(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM devices d WHERE d.customer_id = c.id) AS device_count,
                    (SELECT COUNT(*) FROM repair_jobs j JOIN devices d ON d.id = j.device_id WHERE d.customer_id = c.id) AS job_count,
                    (SELECT COALESCE(SUM(t.balance),0) FROM devices d JOIN repair_jobs j ON j.device_id = d.id JOIN invoices i ON i.repair_job_id = j.id
                       JOIN v_invoice_totals t ON t.invoice_id = i.id WHERE d.customer_id = c.id AND i.is_void = 0 AND t.balance > 0) AS balance
               FROM customers c WHERE $w ORDER BY $sort",
            "SELECT COUNT(*) FROM customers c WHERE $w",
            $params
        );
        $this->view('customers/index', ['title' => 'Customers', 'page' => $page, 'breadcrumbs' => ['Customers' => null]]);
    }

    public function create(): void
    {
        $this->view('customers/form', ['title' => 'Register customer', 'customer' => null, 'breadcrumbs' => ['Customers' => url('customers'), 'Register' => null]]);
    }

    public function store(): void
    {
        $data = $this->validate(self::RULES);
        $data['phone'] = self::normalisePhone($data['phone']);
        $data['alt_phone'] = $data['alt_phone'] ? self::normalisePhone($data['alt_phone']) : null;
        $this->assertUniquePhone($data['phone']);

        $id = DB::transaction(function () use ($data) {
            $id = DB::insert('customers', $data + ['customer_code' => NumberGenerator::next('CUS'), 'created_by' => Auth::id()]);
            AuditLog::record('customer_created', "Registered customer {$data['full_name']} ({$data['phone']})", 'customer', $id);
            return $id;
        });
        flash_success("Customer {$data['full_name']} registered.");
        // "Save and register device" button sends the user straight to the device form.
        if (input('next') === 'device') {
            redirect('devices/create', ['customer_id' => $id]);
        }
        redirect("customers/$id");
    }

    public function show(int $id): void
    {
        $customer = $this->orFail(DB::one('SELECT c.*, u.full_name AS created_by_name FROM customers c LEFT JOIN users u ON u.id = c.created_by WHERE c.id = ?', [$id]), 'Customer');
        $devices = DB::all(
            'SELECT d.*, dc.name AS category, (SELECT COUNT(*) FROM repair_jobs j WHERE j.device_id = d.id) AS job_count
               FROM devices d JOIN device_categories dc ON dc.id = d.category_id WHERE d.customer_id = ? ORDER BY d.is_archived, d.created_at DESC',
            [$id]
        );
        $jobs = DB::all(
            'SELECT j.id, j.reference, j.status, j.reported_fault, j.received_at, j.completed_at, d.brand, d.model,
                    t.total AS invoice_total, t.balance, t.payment_status, i.id AS invoice_id
               FROM repair_jobs j JOIN devices d ON d.id = j.device_id
               LEFT JOIN invoices i ON i.repair_job_id = j.id AND i.is_void = 0
               LEFT JOIN v_invoice_totals t ON t.invoice_id = i.id
              WHERE d.customer_id = ? ORDER BY j.received_at DESC',
            [$id]
        );
        $totals = [
            'billed' => array_sum(array_map(fn ($j) => (float) $j['invoice_total'], $jobs)),
            'balance' => array_sum(array_map(fn ($j) => max(0, (float) $j['balance']), $jobs)),
        ];
        $this->view('customers/show', [
            'title' => $customer['full_name'],
            'customer' => $customer, 'devices' => $devices, 'jobs' => $jobs, 'totals' => $totals,
            'breadcrumbs' => ['Customers' => url('customers'), $customer['full_name'] => null],
        ]);
    }

    public function edit(int $id): void
    {
        $customer = $this->orFail(DB::one('SELECT * FROM customers WHERE id = ?', [$id]), 'Customer');
        $this->view('customers/form', ['title' => 'Edit customer', 'customer' => $customer, 'breadcrumbs' => ['Customers' => url('customers'), $customer['full_name'] => url("customers/$id"), 'Edit' => null]]);
    }

    public function update(int $id): void
    {
        $customer = $this->orFail(DB::one('SELECT * FROM customers WHERE id = ?', [$id]), 'Customer');
        $data = $this->validate(self::RULES);
        $data['phone'] = self::normalisePhone($data['phone']);
        $data['alt_phone'] = $data['alt_phone'] ? self::normalisePhone($data['alt_phone']) : null;
        $this->assertUniquePhone($data['phone'], $id);

        DB::update('customers', $data, 'id = ?', [$id]);
        $changed = array_keys(array_filter($data, fn ($v, $k) => (string) $v !== (string) $customer[$k], ARRAY_FILTER_USE_BOTH));
        AuditLog::record('customer_updated', "Updated customer {$data['full_name']}" . ($changed ? ' (' . implode(', ', $changed) . ')' : ''), 'customer', $id);
        flash_success('Customer details updated.');
        redirect("customers/$id");
    }

    /**
     * Customers with repair or financial records are never deleted (that would
     * destroy history and break foreign keys). They are ARCHIVED instead:
     * hidden from lists and from new jobs, but all their records remain.
     */
    public function archive(int $id): void
    {
        $customer = $this->orFail(DB::one('SELECT * FROM customers WHERE id = ?', [$id]), 'Customer');
        $open = DB::value("SELECT COUNT(*) FROM repair_jobs j JOIN devices d ON d.id = j.device_id JOIN repair_statuses s ON s.code = j.status WHERE d.customer_id = ? AND s.is_open = 1", [$id]);
        if ($open > 0) {
            flash_error('This customer has open repair jobs and cannot be archived until they are collected or cancelled.');
            redirect("customers/$id");
        }
        DB::update('customers', ['is_archived' => 1], 'id = ?', [$id]);
        AuditLog::record('customer_archived', "Archived customer {$customer['full_name']}", 'customer', $id);
        flash_success('Customer archived. Their history is kept and they can be restored at any time.');
        redirect("customers/$id");
    }

    public function restore(int $id): void
    {
        $customer = $this->orFail(DB::one('SELECT * FROM customers WHERE id = ?', [$id]), 'Customer');
        DB::update('customers', ['is_archived' => 0], 'id = ?', [$id]);
        AuditLog::record('customer_restored', "Restored customer {$customer['full_name']}", 'customer', $id);
        flash_success('Customer restored.');
        redirect("customers/$id");
    }

    /** JSON list of a customer's devices (used by the "Create repair job" form). */
    public function devicesJson(int $id): void
    {
        $rows = DB::all(
            "SELECT d.id, CONCAT(dc.name, ' — ', d.brand, ' ', d.model, COALESCE(CONCAT(' (', NULLIF(d.imei,''), ')'), COALESCE(CONCAT(' (S/N ', NULLIF(d.serial_number,''), ')'), ''))) AS label
               FROM devices d JOIN device_categories dc ON dc.id = d.category_id
              WHERE d.customer_id = ? AND d.is_archived = 0 ORDER BY d.created_at DESC",
            [$id]
        );
        $this->json($rows);
    }

    /** 0712345678, +254712345678 and 254 712 345 678 are stored the same way: 0712345678. */
    public static function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            return '0' . substr($digits, 3);
        }
        return str_starts_with($phone, '+') ? '+' . $digits : $digits;
    }

    private function assertUniquePhone(string $phone, ?int $exceptId = null): void
    {
        $dup = DB::one('SELECT id, full_name, customer_code FROM customers WHERE (phone = ? OR alt_phone = ?) AND id <> ?', [$phone, $phone, $exceptId ?? 0]);
        if ($dup) {
            $this->failBack(new ValidationException(
                "This phone number is already registered to {$dup['full_name']} ({$dup['customer_code']}). Open that customer instead of creating a duplicate.",
                ['phone' => 'Already registered.']
            ));
        }
    }
}
