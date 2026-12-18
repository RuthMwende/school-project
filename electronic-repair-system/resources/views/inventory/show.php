<?php $p = $part; $low = $p['quantity_in_stock'] <= $p['reorder_level']; ?>
<div class="page-header">
    <div><h1><?= e($p['name']) ?> <?= !$p['is_active'] ? badge('inactive', 'Discontinued') : '' ?></h1>
        <p class="mono"><?= e($p['sku']) ?> · <?= e($p['category']) ?></p></div>
    <div class="page-actions">
        <?php if (can('inventory.adjust')): ?><button class="btn btn-light" type="button" data-modal-open="adjustModal"><?= icon('refresh') ?> Adjust stock</button><?php endif; ?>
        <?php if (can('purchases.manage')): ?><a class="btn btn-light" href="<?= url('purchases/create', ['part_id' => $p['id']]) ?>"><?= icon('cart') ?> Purchase</a><?php endif; ?>
        <?php if (can('inventory.manage')): ?><a class="btn btn-light" href="<?= url('inventory/' . $p['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a><?php endif; ?>
    </div>
</div>

<?php if ($low): ?>
    <div class="alert alert-<?= (int) $p['quantity_in_stock'] === 0 ? 'danger' : 'warning' ?>"><?= icon('alert') ?><div><?= (int) $p['quantity_in_stock'] === 0 ? 'Out of stock.' : 'Low stock.' ?> Re-order level is <?= (int) $p['reorder_level'] ?>.<?= $p['supplier_name'] ? ' Usual supplier: ' . e($p['supplier_name']) . ($p['supplier_phone'] ? ' (' . e($p['supplier_phone']) . ')' : '') . '.' : '' ?></div></div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat"><span class="stat-icon <?= $low ? 'tone-red' : 'tone-green' ?>"><?= icon('package') ?></span><div><div class="stat-value"><?= (int) $p['quantity_in_stock'] ?></div><div class="stat-label">In stock</div></div></div>
    <div class="stat"><span class="stat-icon tone-amber"><?= icon('clock') ?></span><div><div class="stat-value"><?= (int) $usage['requested'] ?></div><div class="stat-label">Requested (awaiting issue)</div></div></div>
    <div class="stat"><span class="stat-icon tone-blue"><?= icon('tool') ?></span><div><div class="stat-value"><?= (int) $usage['used'] ?></div><div class="stat-label">Used on repairs</div></div></div>
    <div class="stat"><span class="stat-icon tone-teal"><?= icon('dollar') ?></span><div><div class="stat-value"><?= money($p['selling_price']) ?></div><div class="stat-label">Selling price</div></div></div>
</div>

<div class="grid grid-main">
    <?php if (can('inventory.movements')): ?>
    <div class="card card-flush">
        <div class="card-header"><h2>Stock movements</h2><a class="btn btn-light btn-sm" href="<?= url('stock-movements', ['q' => $p['sku']]) ?>">All movements</a></div>
        <div class="card-body table-wrap">
            <?php if (!$movements): ?><p class="muted" style="padding:1rem 1.15rem;margin:0">No movements recorded.</p><?php else: ?>
            <table class="table table-sm table-responsive">
                <thead><tr><th>Date</th><th>Type</th><th class="text-center">Qty</th><th class="text-center">Balance</th><th>Reference</th><th>By</th></tr></thead>
                <tbody><?php foreach ($movements as $m) { require VIEW_PATH . '/inventory/_movement_row.php'; } ?></tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-header"><h2>Details</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Brand</dt><dd><?= e($p['brand'] ?: '—') ?></dd>
                <dt>Compatible with</dt><dd><?= e($p['compatible_models'] ?: '—') ?></dd>
                <dt>Description</dt><dd><?= e($p['description'] ?: '—') ?></dd>
                <?php if (can('inventory.cost')): ?>
                    <dt>Purchase price</dt><dd><?= money($p['purchase_price']) ?></dd>
                    <dt>Margin</dt><dd><?= money($p['selling_price'] - $p['purchase_price']) ?></dd>
                    <dt>Stock value</dt><dd><?= money($p['quantity_in_stock'] * $p['purchase_price']) ?> (cost)</dd>
                <?php endif; ?>
                <dt>Re-order level</dt><dd><?= (int) $p['reorder_level'] ?></dd>
                <dt>Usual supplier</dt><dd><?= e($p['supplier_name'] ?: '—') ?></dd>
                <dt>Date added</dt><dd><?= fmt_date($p['created_at']) ?></dd>
            </dl>
        </div>
    </div>
</div>

<?php if (can('inventory.adjust')): ?>
<div class="modal" id="adjustModal" role="dialog" aria-modal="true">
    <form class="modal-dialog" method="post" action="<?= url('inventory/' . $p['id'] . '/adjust') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h3>Stock adjustment</h3><button type="button" class="btn btn-ghost btn-sm" data-modal-close><?= icon('x') ?></button></div>
        <div class="modal-body">
            <p class="text-sm muted">Use this only for corrections (stock count differences, damaged or lost items). Purchases and repairs update stock automatically.</p>
            <div class="form-grid">
                <div class="form-group"><label for="direction">Type</label>
                    <select class="form-control" id="direction" name="direction" required><option value="in">Add to stock (+)</option><option value="out">Remove from stock (−)</option></select></div>
                <div class="form-group"><label for="adj_quantity">Quantity</label><input class="form-control" id="adj_quantity" name="quantity" type="number" min="1" required value="1"></div>
                <div class="form-group span-2"><label for="reason">Reason <span class="req">*</span></label><input class="form-control" id="reason" name="reason" required minlength="3" maxlength="200" placeholder="e.g. Physical count on 30 June / damaged during fitting"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">Record adjustment</button></div>
    </form>
</div>
<?php endif; ?>
