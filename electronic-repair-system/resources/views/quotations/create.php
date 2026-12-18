<?php
/** New quotation with a dynamic line-item editor (see app.js section 7). */
$old = flash_bag('old');
$rows = $old['items'] ?? null;
if (!$rows) {
    // Pre-fill from the latest diagnosis: one labour line.
    $rows = [['item_type' => 'labour', 'spare_part_id' => '', 'description' => 'Labour: ' . ($diagnosis['identified_fault'] ?? 'repair'), 'quantity' => 1, 'unit_price' => $diagnosis['labour_cost'] ?? '']];
}
$currency = setting('currency', 'KES');
$partOptions = function ($selected = '') use ($parts) {
    $html = '<option value="">Select part</option>';
    foreach ($parts as $p) {
        $html .= '<option value="' . $p['id'] . '" data-name="' . e($p['name']) . '" data-price="' . e($p['selling_price']) . '"' . selected($selected, $p['id']) . '>'
            . e($p['name'] . ' (' . $p['sku'] . ') — ' . $p['quantity_in_stock'] . ' in stock') . '</option>';
    }
    return $html;
};
$row = function ($i, $r) use ($partOptions) {
    $type = $r['item_type'] ?? 'labour';
    ob_start(); ?>
    <tr>
        <td style="width:130px"><select class="form-control" name="items[<?= $i ?>][item_type]" data-type>
            <?php foreach (['labour' => 'Labour', 'part' => 'Spare part', 'other' => 'Other'] as $v => $l): ?><option value="<?= $v ?>"<?= selected($type, $v) ?>><?= $l ?></option><?php endforeach; ?>
        </select></td>
        <td>
            <div class="part-cell mb-1"><select class="form-control" name="items[<?= $i ?>][spare_part_id]" data-part><?= $partOptions($r['spare_part_id'] ?? '') ?></select></div>
            <input class="form-control" name="items[<?= $i ?>][description]" value="<?= e($r['description'] ?? '') ?>" maxlength="255" placeholder="Description" data-desc>
        </td>
        <td style="width:90px"><input class="form-control" type="number" min="1" max="1000" name="items[<?= $i ?>][quantity]" value="<?= e($r['quantity'] ?? 1) ?>" required data-qty></td>
        <td style="width:140px"><input class="form-control" type="number" min="0" step="0.01" name="items[<?= $i ?>][unit_price]" value="<?= e($r['unit_price'] ?? '') ?>" required data-price></td>
        <td class="text-right nowrap fw-600" style="width:120px" data-line-total>0.00</td>
        <td style="width:44px"><button type="button" class="btn btn-ghost btn-sm" data-remove title="Remove line"><?= icon('trash') ?></button></td>
    </tr>
    <?php return ob_get_clean();
};
?>
<div class="page-header">
    <div><h1>New quotation · <span class="mono"><?= e($job['reference']) ?></span></h1>
        <p><?= e($job['customer_name']) ?> · <?= e($job['brand'] . ' ' . $job['model']) ?></p></div>
</div>

<?php if ($diagnosis): ?>
<div class="alert alert-info"><?= icon('search') ?><div><strong>Technician's diagnosis:</strong> <?= e($diagnosis['identified_fault']) ?>.
    <?php if ($diagnosis['required_parts']): ?>Parts: <?= e($diagnosis['required_parts']) ?>.<?php endif; ?>
    Estimate: labour <?= money($diagnosis['labour_cost']) ?> + parts <?= money($diagnosis['estimated_parts_cost']) ?>.</div></div>
<?php endif; ?>

<form class="card" method="post" action="<?= url('repairs/' . $job['id'] . '/quotations') ?>">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group span-2">
                <label for="description">Description of proposed work <span class="req">*</span></label>
                <textarea class="form-control<?= has_error('description') ?>" id="description" name="description" required minlength="5" maxlength="4000"><?= e(old('description', $diagnosis['recommended_repairs'] ?? '')) ?></textarea>
                <?= field_error('description') ?>
            </div>
            <div class="form-group">
                <label for="valid_until">Valid until <span class="req">*</span></label>
                <input class="form-control<?= has_error('valid_until') ?>" id="valid_until" type="date" name="valid_until" required min="<?= date('Y-m-d') ?>" value="<?= e(old('valid_until', date('Y-m-d', strtotime("+$validDays days")))) ?>">
                <?= field_error('valid_until') ?>
            </div>
        </div>

        <div class="mt-3" data-lines>
            <h3>Charges</h3>
            <div class="table-wrap">
                <table class="table lines-table">
                    <thead><tr><th>Type</th><th>Item</th><th>Qty</th><th>Unit price (<?= e($currency) ?>)</th><th class="text-right">Line total</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach (array_values($rows) as $i => $r) echo $row($i, $r); ?>
                    </tbody>
                    <tfoot><tr><td colspan="4" class="text-right">Total (<?= e($currency) ?>)</td><td class="text-right" data-grand-total>0.00</td><td></td></tr></tfoot>
                </table>
            </div>
            <template><?= $row('__i__', ['item_type' => 'part']) ?></template>
            <button class="btn btn-light btn-sm mt-1" type="button" data-add-line><?= icon('plus') ?> Add line</button>
            <p class="help mt-1">Choosing a spare part fills in its current selling price. Parts are only deducted from stock when actually issued to the job.</p>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url('repairs/' . $job['id']) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> Create quotation</button>
    </div>
</form>
