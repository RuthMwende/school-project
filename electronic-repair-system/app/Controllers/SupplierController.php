<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\ValidationException;
use App\Services\AuditLog;

final class SupplierController extends Controller
{
    private const RULES = [
        'name'           => 'required|min:2|max:100',
        'contact_person' => 'nullable|max:100',
        'phone'          => 'nullable|phone',
        'email'          => 'nullable|email|max:120',
        'address'        => 'nullable|max:255',
        'notes'          => 'nullable|max:255',
    ];

    public function index(): void
    {
        $params = [];
        $where = query('show') === 'inactive' ? 's.is_active = 0' : 's.is_active = 1';
        if ($q = query('q')) {
            $where .= ' AND (s.name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $suppliers = DB::all(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM purchases p WHERE p.supplier_id = s.id AND p.status = 'received') AS purchases,
                    (SELECT COALESCE(SUM(pi.quantity * pi.unit_cost),0) FROM purchases p JOIN purchase_items pi ON pi.purchase_id = p.id WHERE p.supplier_id = s.id AND p.status = 'received') AS total_spent,
                    (SELECT MAX(p.purchase_date) FROM purchases p WHERE p.supplier_id = s.id) AS last_purchase
               FROM suppliers s WHERE $where ORDER BY s.name",
            $params
        );
        $this->view('suppliers/index', ['title' => 'Suppliers', 'suppliers' => $suppliers, 'breadcrumbs' => ['Suppliers' => null]]);
    }

    public function create(): void
    {
        $this->view('suppliers/form', ['title' => 'Add supplier', 'supplier' => null, 'breadcrumbs' => ['Suppliers' => url('suppliers'), 'Add' => null]]);
    }

    public function store(): void
    {
        $data = $this->validate(self::RULES);
        $this->assertUnique($data['name']);
        $id = DB::insert('suppliers', $data);
        AuditLog::record('supplier_created', "Added supplier {$data['name']}", 'supplier', $id);
        flash_success('Supplier added.');
        redirect("suppliers/$id");
    }

    public function show(int $id): void
    {
        $supplier = $this->orFail(DB::one('SELECT * FROM suppliers WHERE id = ?', [$id]), 'Supplier');
        $purchases = DB::all(
            'SELECT p.*, (SELECT COALESCE(SUM(quantity * unit_cost),0) FROM purchase_items WHERE purchase_id = p.id) AS total,
                    (SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.id) AS line_count
               FROM purchases p WHERE p.supplier_id = ? ORDER BY p.purchase_date DESC, p.id DESC',
            [$id]
        );
        $parts = DB::all('SELECT id, sku, name, quantity_in_stock, reorder_level FROM spare_parts WHERE default_supplier_id = ? AND is_active = 1 ORDER BY name', [$id]);
        $this->view('suppliers/show', ['title' => $supplier['name'], 'supplier' => $supplier, 'purchases' => $purchases, 'parts' => $parts,
            'breadcrumbs' => ['Suppliers' => url('suppliers'), $supplier['name'] => null]]);
    }

    public function edit(int $id): void
    {
        $supplier = $this->orFail(DB::one('SELECT * FROM suppliers WHERE id = ?', [$id]), 'Supplier');
        $this->view('suppliers/form', ['title' => 'Edit supplier', 'supplier' => $supplier, 'breadcrumbs' => ['Suppliers' => url('suppliers'), $supplier['name'] => url("suppliers/$id"), 'Edit' => null]]);
    }

    public function update(int $id): void
    {
        $this->orFail(DB::one('SELECT id FROM suppliers WHERE id = ?', [$id]), 'Supplier');
        $data = $this->validate(self::RULES);
        $this->assertUnique($data['name'], $id);
        DB::update('suppliers', $data, 'id = ?', [$id]);
        AuditLog::record('supplier_updated', "Updated supplier {$data['name']}", 'supplier', $id);
        flash_success('Supplier updated.');
        redirect("suppliers/$id");
    }

    public function toggle(int $id): void
    {
        $s = $this->orFail(DB::one('SELECT * FROM suppliers WHERE id = ?', [$id]), 'Supplier');
        DB::update('suppliers', ['is_active' => (int) !$s['is_active']], 'id = ?', [$id]);
        AuditLog::record('supplier_' . ($s['is_active'] ? 'deactivated' : 'activated'), ($s['is_active'] ? 'Deactivated' : 'Activated') . " supplier {$s['name']}", 'supplier', $id);
        flash_success($s['is_active'] ? 'Supplier deactivated.' : 'Supplier activated.');
        redirect("suppliers/$id");
    }

    private function assertUnique(string $name, int $exceptId = 0): void
    {
        if (DB::value('SELECT 1 FROM suppliers WHERE name = ? AND id <> ?', [$name, $exceptId])) {
            $this->failBack(new ValidationException('A supplier with this name already exists.', ['name' => 'Already exists.']));
        }
    }
}
