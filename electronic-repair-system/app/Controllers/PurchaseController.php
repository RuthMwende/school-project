<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\ValidationException;
use App\Services\AuditLog;
use App\Services\InventoryService;
use App\Services\NumberGenerator;

/**
 * Spare-part purchases from suppliers.
 * A purchase is first recorded as "ordered" (stock unchanged); when the goods
 * arrive it is "received" and every line is added to stock in ONE transaction.
 * If the goods arrived with the purchase, tick "Received now" to do both at once.
 */
final class PurchaseController extends Controller
{
    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        if ($s = query('status')) { $where[] = 'p.status = ?'; $params[] = $s; }
        if ($sup = (int) query('supplier')) { $where[] = 'p.supplier_id = ?'; $params[] = $sup; }
        if ($q = query('q')) { $where[] = '(p.purchase_number LIKE ? OR p.supplier_invoice LIKE ? OR s.name LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
        $w = implode(' AND ', $where);
        $page = Paginator::query(
            "SELECT p.*, s.name AS supplier_name, u.full_name AS created_by_name,
                    (SELECT COALESCE(SUM(quantity * unit_cost),0) FROM purchase_items WHERE purchase_id = p.id) AS total,
                    (SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.id) AS line_count
               FROM purchases p JOIN suppliers s ON s.id = p.supplier_id JOIN users u ON u.id = p.created_by
              WHERE $w ORDER BY p.status = 'ordered' DESC, p.purchase_date DESC, p.id DESC",
            "SELECT COUNT(*) FROM purchases p JOIN suppliers s ON s.id = p.supplier_id WHERE $w",
            $params
        );
        $this->view('purchases/index', ['title' => 'Purchases', 'page' => $page,
            'suppliers' => DB::all('SELECT id, name FROM suppliers ORDER BY name'), 'breadcrumbs' => ['Purchases' => null]]);
    }

    public function create(): void
    {
        $this->view('purchases/create', [
            'title' => 'Record purchase',
            'suppliers' => DB::all('SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name'),
            'parts' => DB::all('SELECT id, sku, name, purchase_price, quantity_in_stock, reorder_level, default_supplier_id FROM spare_parts WHERE is_active = 1 ORDER BY name'),
            'prefillPart' => (int) query('part_id'),
            'breadcrumbs' => ['Purchases' => url('purchases'), 'New' => null],
        ]);
    }

    public function store(): void
    {
        $data = $this->validate([
            'supplier_id'      => 'required|integer',
            'purchase_date'    => 'required|date|not_future',
            'supplier_invoice' => 'nullable|max:50',
            'notes'            => 'nullable|max:255',
            'receive_now'      => 'bool',
        ]);
        try {
            if (!DB::value('SELECT 1 FROM suppliers WHERE id = ? AND is_active = 1', [$data['supplier_id']])) {
                throw new ValidationException('Select an active supplier.', ['supplier_id' => 'Required.']);
            }
            $items = $this->items($_POST['items'] ?? []);
            $id = DB::transaction(function () use ($data, $items) {
                $number = NumberGenerator::next('PUR');
                $id = DB::insert('purchases', [
                    'purchase_number'  => $number,
                    'supplier_id'      => (int) $data['supplier_id'],
                    'supplier_invoice' => $data['supplier_invoice'],
                    'purchase_date'    => $data['purchase_date'],
                    'notes'            => $data['notes'],
                    'created_by'       => Auth::id(),
                ]);
                foreach ($items as $item) {
                    DB::insert('purchase_items', $item + ['purchase_id' => $id]);
                }
                AuditLog::record('purchase_created', "Recorded purchase $number (" . count($items) . ' lines)', 'purchase', $id);
                if ($data['receive_now']) {
                    InventoryService::receivePurchase($id, Auth::actor());
                }
                return $id;
            });
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        flash_success($data['receive_now'] ? 'Purchase recorded and stock updated.' : 'Purchase order recorded. Mark it as received when the parts arrive.');
        redirect("purchases/$id");
    }

    public function show(int $id): void
    {
        $purchase = $this->orFail(DB::one(
            'SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, cu.full_name AS created_by_name, ru.full_name AS received_by_name
               FROM purchases p JOIN suppliers s ON s.id = p.supplier_id JOIN users cu ON cu.id = p.created_by LEFT JOIN users ru ON ru.id = p.received_by
              WHERE p.id = ?',
            [$id]
        ), 'Purchase');
        $items = DB::all('SELECT pi.*, sp.sku, sp.name, sp.quantity_in_stock FROM purchase_items pi JOIN spare_parts sp ON sp.id = pi.spare_part_id WHERE pi.purchase_id = ? ORDER BY sp.name', [$id]);
        $this->view('purchases/show', ['title' => $purchase['purchase_number'], 'purchase' => $purchase, 'items' => $items,
            'breadcrumbs' => ['Purchases' => url('purchases'), $purchase['purchase_number'] => null]]);
    }

    public function receive(int $id): void
    {
        $this->attempt(fn () => InventoryService::receivePurchase($id, Auth::actor()), 'Purchase received. Stock quantities have been updated.', "purchases/$id");
    }

    public function cancel(int $id): void
    {
        $p = $this->orFail(DB::one('SELECT * FROM purchases WHERE id = ?', [$id]), 'Purchase');
        if ($p['status'] !== 'ordered') {
            flash_error('Only purchases that have not been received can be cancelled.');
            redirect("purchases/$id");
        }
        DB::update('purchases', ['status' => 'cancelled'], "id = ? AND status = 'ordered'", [$id]);
        AuditLog::record('purchase_cancelled', "Cancelled purchase {$p['purchase_number']}", 'purchase', $id);
        flash_success('Purchase cancelled.');
        redirect("purchases/$id");
    }

    private function items(mixed $raw): array
    {
        $items = [];
        foreach (is_array($raw) ? array_values($raw) : [] as $i => $r) {
            $partId = (int) ($r['spare_part_id'] ?? 0);
            if (!$partId && ($r['quantity'] ?? '') === '') {
                continue;
            }
            $qty = filter_var($r['quantity'] ?? '', FILTER_VALIDATE_INT);
            $cost = (string) ($r['unit_price'] ?? '');
            if (!$partId || !DB::value('SELECT 1 FROM spare_parts WHERE id = ?', [$partId])) {
                throw new ValidationException('Line ' . ($i + 1) . ': select a spare part.');
            }
            if ($qty === false || $qty < 1 || $qty > 100000) {
                throw new ValidationException('Line ' . ($i + 1) . ': quantity must be a whole number of at least 1.');
            }
            if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $cost)) {
                throw new ValidationException('Line ' . ($i + 1) . ': enter a valid unit cost.');
            }
            if (isset($items[$partId])) {
                throw new ValidationException('Line ' . ($i + 1) . ': the same part appears twice; combine the quantities in one line.');
            }
            $items[$partId] = ['spare_part_id' => $partId, 'quantity' => $qty, 'unit_cost' => $cost];
        }
        if (!$items) {
            throw new ValidationException('Add at least one spare part to the purchase.');
        }
        return array_values($items);
    }
}
