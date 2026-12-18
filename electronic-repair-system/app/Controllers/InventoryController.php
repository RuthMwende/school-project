<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Services\InventoryService;

final class InventoryController extends Controller
{
    private const RULES = [
        'sku'                 => 'required|max:40|alpha_dash',
        'name'                => 'required|min:3|max:120',
        'category_id'         => 'required|integer',
        'brand'               => 'nullable|max:50',
        'compatible_models'   => 'nullable|max:255',
        'description'         => 'nullable|max:255',
        'purchase_price'      => 'required|money',
        'selling_price'       => 'required|money',
        'reorder_level'       => 'required|integer|min_value:0|max_value:10000',
        'default_supplier_id' => 'nullable|integer',
        'is_active'           => 'bool',
    ];

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        if ($q = query('q')) {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR p.compatible_models LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        if ($cat = (int) query('category')) {
            $where[] = 'p.category_id = ?';
            $params[] = $cat;
        }
        match (query('stock')) {
            'low'  => $where[] = 'p.quantity_in_stock <= p.reorder_level',
            'out'  => $where[] = 'p.quantity_in_stock = 0',
            'in'   => $where[] = 'p.quantity_in_stock > 0',
            default => null,
        };
        $where[] = query('show') === 'inactive' ? 'p.is_active = 0' : 'p.is_active = 1';
        $w = implode(' AND ', $where);
        $page = Paginator::query(
            "SELECT p.*, c.name AS category, s.name AS supplier_name FROM spare_parts p
               JOIN spare_part_categories c ON c.id = p.category_id LEFT JOIN suppliers s ON s.id = p.default_supplier_id
              WHERE $w ORDER BY (p.quantity_in_stock <= p.reorder_level) DESC, p.name",
            "SELECT COUNT(*) FROM spare_parts p WHERE $w",
            $params,
            20
        );
        $valuation = Auth::can('inventory.cost') ? DB::one(
            'SELECT COUNT(*) AS items, COALESCE(SUM(quantity_in_stock),0) AS units,
                    COALESCE(SUM(quantity_in_stock * purchase_price),0) AS cost_value,
                    COALESCE(SUM(quantity_in_stock * selling_price),0) AS retail_value,
                    SUM(quantity_in_stock <= reorder_level) AS low
               FROM spare_parts WHERE is_active = 1'
        ) : null;
        $this->view('inventory/index', [
            'title' => 'Inventory', 'page' => $page, 'valuation' => $valuation,
            'categories' => DB::all('SELECT * FROM spare_part_categories ORDER BY name'),
            'breadcrumbs' => ['Inventory' => null],
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $data = $this->validated();
        $opening = $this->validate(['opening_stock' => 'nullable|integer|min_value:0|max_value:100000'])['opening_stock'] ?? 0;
        try {
            $id = InventoryService::createPart($data, (int) $opening, Auth::actor());
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        flash_success("Spare part {$data['name']} added" . ($opening ? " with opening stock of $opening." : '.'));
        redirect("inventory/$id");
    }

    public function show(int $id): void
    {
        $part = $this->orFail(DB::one(
            'SELECT p.*, c.name AS category, s.name AS supplier_name, s.phone AS supplier_phone FROM spare_parts p
               JOIN spare_part_categories c ON c.id = p.category_id LEFT JOIN suppliers s ON s.id = p.default_supplier_id WHERE p.id = ?',
            [$id]
        ), 'Spare part');
        $movements = Auth::can('inventory.movements') ? DB::all(
            'SELECT it.*, u.full_name AS user_name, j.reference, j.id AS job_id, pu.purchase_number, pu.id AS purchase_id
               FROM inventory_transactions it JOIN users u ON u.id = it.user_id
               LEFT JOIN repair_parts rp ON rp.id = it.repair_part_id LEFT JOIN repair_jobs j ON j.id = rp.repair_job_id
               LEFT JOIN purchase_items pi ON pi.id = it.purchase_item_id LEFT JOIN purchases pu ON pu.id = pi.purchase_id
              WHERE it.spare_part_id = ? ORDER BY it.created_at DESC, it.id DESC LIMIT 50',
            [$id]
        ) : [];
        $usage = DB::one(
            "SELECT COALESCE(SUM(CASE WHEN status = 'issued' THEN quantity END),0) AS used,
                    COALESCE(SUM(CASE WHEN status = 'requested' THEN quantity END),0) AS requested
               FROM repair_parts WHERE spare_part_id = ?",
            [$id]
        );
        $this->view('inventory/show', ['title' => $part['name'], 'part' => $part, 'movements' => $movements, 'usage' => $usage,
            'breadcrumbs' => ['Inventory' => url('inventory'), $part['name'] => null]]);
    }

    public function edit(int $id): void
    {
        $this->form($this->orFail(DB::one('SELECT * FROM spare_parts WHERE id = ?', [$id]), 'Spare part'));
    }

    public function update(int $id): void
    {
        $this->orFail(DB::one('SELECT id FROM spare_parts WHERE id = ?', [$id]), 'Spare part');
        $data = $this->validated();
        $this->attempt(fn () => InventoryService::updatePart($id, $data, Auth::actor()), 'Spare part updated.', "inventory/$id");
    }

    public function adjust(int $id): void
    {
        $data = $this->validate(['direction' => 'required|in:in,out', 'quantity' => 'required|integer|min_value:1|max_value:100000', 'reason' => 'required|min:3|max:200']);
        $this->attempt(fn () => InventoryService::adjust($id, $data['direction'], (int) $data['quantity'], $data['reason'], Auth::actor()), 'Stock adjusted and recorded in the stock ledger.', "inventory/$id");
    }

    /** The stock ledger: every movement in or out, with who did it and why. */
    public function movements(): void
    {
        $where = ['1=1'];
        $params = [];
        if ($t = query('type')) {
            $where[] = 'it.txn_type = ?';
            $params[] = $t;
        }
        if ($q = query('q')) {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR it.notes LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if ($from = query('from')) { $where[] = 'it.created_at >= ?'; $params[] = $from . ' 00:00:00'; }
        if ($to = query('to'))     { $where[] = 'it.created_at <= ?'; $params[] = $to . ' 23:59:59'; }
        $w = implode(' AND ', $where);
        $page = Paginator::query(
            "SELECT it.*, p.name AS part_name, p.sku, u.full_name AS user_name, j.reference, j.id AS job_id, pu.purchase_number, pu.id AS purchase_id
               FROM inventory_transactions it JOIN spare_parts p ON p.id = it.spare_part_id JOIN users u ON u.id = it.user_id
               LEFT JOIN repair_parts rp ON rp.id = it.repair_part_id LEFT JOIN repair_jobs j ON j.id = rp.repair_job_id
               LEFT JOIN purchase_items pi ON pi.id = it.purchase_item_id LEFT JOIN purchases pu ON pu.id = pi.purchase_id
              WHERE $w ORDER BY it.created_at DESC, it.id DESC",
            "SELECT COUNT(*) FROM inventory_transactions it JOIN spare_parts p ON p.id = it.spare_part_id WHERE $w",
            $params,
            25
        );
        $this->view('inventory/movements', ['title' => 'Stock movements', 'page' => $page, 'breadcrumbs' => ['Inventory' => url('inventory'), 'Stock movements' => null]]);
    }

    private function form(?array $part): void
    {
        $this->view('inventory/form', [
            'title' => $part ? 'Edit spare part' : 'Add spare part', 'part' => $part,
            'categories' => DB::all('SELECT * FROM spare_part_categories ORDER BY name'),
            'suppliers' => DB::all('SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name'),
            'breadcrumbs' => ['Inventory' => url('inventory'), $part ? $part['name'] : 'Add' => null],
        ]);
    }

    private function validated(): array
    {
        $data = $this->validate(self::RULES);
        $data['sku'] = strtoupper($data['sku']);
        $data['category_id'] = (int) $data['category_id'];
        $data['default_supplier_id'] = $data['default_supplier_id'] ? (int) $data['default_supplier_id'] : null;
        $data['reorder_level'] = (int) $data['reorder_level'];
        if ((float) $data['selling_price'] < (float) $data['purchase_price']) {
            $this->failBack(new ValidationException('The selling price is lower than the purchase price. Check the prices.', ['selling_price' => 'Below cost.']));
        }
        return $data;
    }
}
