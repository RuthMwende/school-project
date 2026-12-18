<?php
$old = flash_bag('old');
$rows = $old['items'] ?? null;
if (!$rows) {
    $pre = null;
    foreach ($parts as $p) { if ((int) $p['id'] === $prefillPart) { $pre = $p; } }
    $rows = [['spare_part_id' => $pre['id'] ?? '', 'quantity' => $pre ? max(1, (int) $pre['reorder_level'] * 2 - (int) $pre['quantity_in_stock']) : 1, 'unit_price' => $pre['purchase_price'] ?? '']];
}
$supplierId = $old['supplier_id'] ?? (query('supplier_id') ?: ($pre['default_supplier_id'] ?? ''));
$partOptions = function ($sel) use ($parts) {
    $h = '<option value="">Select part</option>';
    foreach ($parts as $p) {
        $h .= '<option value="' . $p['id'] . '" data-price="' . e($p['purchase_price']) . '"' . selected($sel, $p['id']) . '>'
            . e($p['name'] . ' (' . $p['sku'] . ') — stock ' . $p['quantity_in_stock']) . '</option>';
    }
    return $h;
};
$row = function ($i, $r) use ($partOptions) {
    ob_start(); ?>
    <tr>
        <td><select class="form-control" name="items[<?= $i ?>][spare_part_id]" data-part required><?= $partOptions($r['spare_part_id'] ?? '') ?></select></td>
        <td style="width:110px"><input class="form-control" type="number" min="1" name="items[<?= $i ?>][quantity]" value="<?= e($r['quantity'] ?? 1) ?>" required data-qty></td>
        <td style="width:150px"><input class="form-control" type="number" min="0" step="0.01" name="items[<?= $i ?>][unit_price]" value="<?= e($r['unit_price'] ?? '') ?>" required data-price></td>
        <td class="text-right nowrap fw-600" style="width:130px" data-line-total>0.00</td>
        <td style="width:44px"><button type="button" class="btn btn-ghost btn-sm" data-remove title="Remove line"><?= icon('trash') ?></button></td>
    </tr>
    <?php return ob_get_clean();
};
?>
<div class="page-header"><div><h1>Record purchase</h1><p>Spare parts bought from a supplier.</p></div></div>
<?php if (!$suppliers): ?>
    <div class="alert alert-warning"><?= icon('alert') ?><div>Add a supplier first. <a href="<?= url('suppliers/create') ?>">Add supplier</a></div></div>
<?php endif; ?>
<form class="card" method="post" action="<?= url('purchases') ?>">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label for="supplier_id">Supplier <span class="req">*</span></label>
                <select class="form-control<?= has_error('supplier_id') ?>" id="supplier_id" name="supplier_id" required>
                    <option value="">Select supplier</option>
                    <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"<?= selected($supplierId, $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
                <?= field_error('supplier_id') ?>
            </div>
            <div class="form-group">
                <label for="purchase_date">Purchase date <span class="req">*</span></label>
                <input class="form-control<?= has_error('purchase_date') ?>" id="purchase_date" type="date" name="purchase_date" required max="<?= date('Y-m-d') ?>" value="<?= e(old('purchase_date', date('Y-m-d'))) ?>">
                <?= field_error('purchase_date') ?>
            </div>
            <div class="form-group">
                <label for="supplier_invoice">Supplier invoice / receipt no.</label>
                <input class="form-control" id="supplier_invoice" name="supplier_invoice" value="<?= e(old('supplier_invoice')) ?>" maxlength="50">
            </div>
            <div class="form-group">
                <label for="notes">Notes</label>
                <input class="form-control" id="notes" name="notes" value="<?= e(old('notes')) ?>" maxlength="255">
            </div>
        </div>
        <div class="mt-3" data-lines>
            <h3>Items</h3>
            <div class="table-wrap">
                <table class="table lines-table">
                    <thead><tr><th>Spare part</th><th>Quantity</th><th>Unit cost (<?= e(setting('currency', 'KES')) ?>)</th><th class="text-right">Line total</th><th></th></tr></thead>
                    <tbody><?php foreach (array_values($rows) as $i => $r) echo $row($i, $r); ?></tbody>
                    <tfoot><tr><td colspan="3" class="text-right">Total</td><td class="text-right" data-grand-total>0.00</td><td></td></tr></tfoot>
                </table>
            </div>
            <template><?= $row('__i__', []) ?></template>
            <button class="btn btn-light btn-sm mt-1" type="button" data-add-line><?= icon('plus') ?> Add item</button>
            <p class="help mt-1">Part not listed? <a href="<?= url('inventory/create') ?>">Add the spare part</a> first (with opening stock 0).</p>
        </div>
        <div class="mt-2">
            <input type="hidden" name="receive_now" value="0">
            <label class="check"><input type="checkbox" name="receive_now" value="1"<?= checked(old('receive_now', '1')) ?>> The parts have been received — add them to stock now</label>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url('purchases') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save purchase</button>
    </div>
</form>
