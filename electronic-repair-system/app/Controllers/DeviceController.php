<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Services\AuditLog;

/**
 * Devices belong to customers (one customer -> many devices) and have many repair jobs over time.
 * The physical condition, reported fault and accessories are recorded on each REPAIR JOB,
 * because they are different every time the device comes in.
 */
final class DeviceController extends Controller
{
    private const RULES = [
        'customer_id'      => 'required|integer',
        'category_id'      => 'required|integer',
        'brand'            => 'required|max:50',
        'model'            => 'required|max:80',
        'serial_number'    => 'nullable|max:80',
        'imei'             => 'nullable|imei',
        'operating_system' => 'nullable|max:50',
        'colour'           => 'nullable|max:30',
        'notes'            => 'nullable|max:255',
    ];

    public function index(): void
    {
        $where = ['d.is_archived = 0'];
        $params = [];
        if ($q = query('q')) {
            $where[] = '(d.brand LIKE ? OR d.model LIKE ? OR d.imei LIKE ? OR d.serial_number LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
            array_push($params, ...array_fill(0, 6, "%$q%"));
        }
        if ($cat = (int) query('category')) {
            $where[] = 'd.category_id = ?';
            $params[] = $cat;
        }
        if (query('archived') === '1') {
            $where[0] = 'd.is_archived = 1';
        }
        $w = implode(' AND ', $where);
        $page = Paginator::query(
            "SELECT d.*, dc.name AS category, c.full_name AS customer_name, c.phone AS customer_phone,
                    (SELECT COUNT(*) FROM repair_jobs j WHERE j.device_id = d.id) AS job_count,
                    (SELECT j.status FROM repair_jobs j WHERE j.device_id = d.id ORDER BY j.received_at DESC LIMIT 1) AS last_status
               FROM devices d JOIN device_categories dc ON dc.id = d.category_id JOIN customers c ON c.id = d.customer_id
              WHERE $w ORDER BY d.created_at DESC",
            "SELECT COUNT(*) FROM devices d JOIN customers c ON c.id = d.customer_id WHERE $w",
            $params
        );
        $this->view('devices/index', [
            'title' => 'Devices', 'page' => $page,
            'categories' => DB::all('SELECT * FROM device_categories ORDER BY id'),
            'breadcrumbs' => ['Devices' => null],
        ]);
    }

    public function create(): void
    {
        $customer = ($cid = (int) query('customer_id')) ? DB::one('SELECT id, full_name, phone FROM customers WHERE id = ? AND is_archived = 0', [$cid]) : null;
        $this->view('devices/form', [
            'title' => 'Register device', 'device' => null, 'customer' => $customer,
            'customers' => $customer ? [] : DB::all('SELECT id, full_name, phone FROM customers WHERE is_archived = 0 ORDER BY full_name'),
            'categories' => DB::all('SELECT * FROM device_categories ORDER BY id'),
            'breadcrumbs' => ['Devices' => url('devices'), 'Register' => null],
        ]);
    }

    public function store(): void
    {
        $data = $this->validated();
        $id = DB::transaction(function () use ($data) {
            $id = DB::insert('devices', $data + ['created_by' => Auth::id()]);
            AuditLog::record('device_registered', "Registered {$data['brand']} {$data['model']} for customer #{$data['customer_id']}", 'device', $id);
            return $id;
        });
        flash_success("{$data['brand']} {$data['model']} registered.");
        if (input('next') === 'repair' && Auth::can('repairs.create')) {
            redirect('repairs/create', ['customer_id' => $data['customer_id'], 'device_id' => $id]);
        }
        redirect("devices/$id");
    }

    public function show(int $id): void
    {
        $device = $this->orFail(DB::one(
            'SELECT d.*, dc.name AS category, dc.uses_imei, c.full_name AS customer_name, c.phone AS customer_phone, c.customer_code, u.full_name AS created_by_name
               FROM devices d JOIN device_categories dc ON dc.id = d.category_id JOIN customers c ON c.id = d.customer_id
               LEFT JOIN users u ON u.id = d.created_by WHERE d.id = ?',
            [$id]
        ), 'Device');
        $jobs = DB::all(
            'SELECT j.*, tu.full_name AS technician_name FROM repair_jobs j
               LEFT JOIN technicians t ON t.id = j.technician_id LEFT JOIN users tu ON tu.id = t.user_id
              WHERE j.device_id = ? ORDER BY j.received_at DESC',
            [$id]
        );
        $this->view('devices/show', [
            'title' => $device['brand'] . ' ' . $device['model'], 'device' => $device, 'jobs' => $jobs,
            'breadcrumbs' => ['Devices' => url('devices'), $device['brand'] . ' ' . $device['model'] => null],
        ]);
    }

    public function edit(int $id): void
    {
        $device = $this->orFail(DB::one('SELECT d.*, c.full_name AS customer_name, c.phone AS customer_phone FROM devices d JOIN customers c ON c.id = d.customer_id WHERE d.id = ?', [$id]), 'Device');
        $this->view('devices/form', [
            'title' => 'Edit device', 'device' => $device,
            'customer' => ['id' => $device['customer_id'], 'full_name' => $device['customer_name'], 'phone' => $device['customer_phone']],
            'customers' => [],
            'categories' => DB::all('SELECT * FROM device_categories ORDER BY id'),
            'breadcrumbs' => ['Devices' => url('devices'), $device['brand'] . ' ' . $device['model'] => url("devices/$id"), 'Edit' => null],
        ]);
    }

    public function update(int $id): void
    {
        $this->orFail(DB::one('SELECT * FROM devices WHERE id = ?', [$id]), 'Device');
        $data = $this->validated($id);
        unset($data['customer_id']); // ownership is not changed from this form
        DB::update('devices', $data, 'id = ?', [$id]);
        AuditLog::record('device_updated', "Updated device {$data['brand']} {$data['model']}", 'device', $id);
        flash_success('Device updated.');
        redirect("devices/$id");
    }

    public function archive(int $id): void
    {
        $device = $this->orFail(DB::one('SELECT * FROM devices WHERE id = ?', [$id]), 'Device');
        if (DB::value('SELECT 1 FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status WHERE j.device_id = ? AND s.is_open = 1 LIMIT 1', [$id])) {
            flash_error('This device has an open repair job and cannot be archived.');
            redirect("devices/$id");
        }
        $archive = (int) !$device['is_archived'];
        DB::update('devices', ['is_archived' => $archive], 'id = ?', [$id]);
        AuditLog::record($archive ? 'device_archived' : 'device_restored', ($archive ? 'Archived' : 'Restored') . " device {$device['brand']} {$device['model']}", 'device', $id);
        flash_success($archive ? 'Device archived.' : 'Device restored.');
        redirect("devices/$id");
    }

    private function validated(?int $exceptId = null): array
    {
        $data = $this->validate(self::RULES);
        try {
            $category = DB::one('SELECT * FROM device_categories WHERE id = ?', [$data['category_id']]);
            if (!$category) {
                throw new ValidationException('Select a device category.', ['category_id' => 'Required.']);
            }
            if (!$exceptId && !DB::value('SELECT 1 FROM customers WHERE id = ? AND is_archived = 0', [$data['customer_id']])) {
                throw new ValidationException('Select an active customer.', ['customer_id' => 'Required.']);
            }
            if (!(int) $category['uses_imei']) {
                $data['imei'] = null;
            }
            if (!$data['serial_number'] && !$data['imei']) {
                throw new ValidationException('Enter the serial number or IMEI so the device can be identified when it is collected.', ['serial_number' => 'Serial number or IMEI required.']);
            }
            // The same physical device should only be registered once.
            foreach (['imei' => 'IMEI', 'serial_number' => 'serial number'] as $field => $label) {
                if ($data[$field] && ($dup = DB::one("SELECT d.id, c.full_name FROM devices d JOIN customers c ON c.id = d.customer_id WHERE d.$field = ? AND d.id <> ?", [$data[$field], $exceptId ?? 0]))) {
                    throw new ValidationException("A device with this $label is already registered (owner: {$dup['full_name']}).", [$field => 'Already registered.']);
                }
            }
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        $data['customer_id'] = (int) $data['customer_id'];
        $data['category_id'] = (int) $data['category_id'];
        return $data;
    }
}
