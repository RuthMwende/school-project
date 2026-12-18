<div class="page-header">
    <div><h1>Inventory</h1><p>Spare parts in stock. Quantities change only through purchases, repairs and recorded adjustments.</p></div>
    <div class="page-actions">
        <?php if (can('inventory.movements')): ?><a class="btn btn-light" href="<?= url('stock-movements') ?>"><?= icon('layers') ?> Stock movements</a><?php endif; ?>
        <?php if (can('purchases.manage')): ?><a class="btn btn-light" href="<?= url('purchases/create') ?>"><?= icon('cart') ?> Record purchase</a><?php endif; ?>
        <?php if (can('inventory.manage')): ?><a class="btn btn-primary" href="<?= url('inventory/create') ?>"><?= icon('plus') ?> Add spare part</a><?php endif; ?>
    </div>
</div>

<?php if ($valuation): ?>
<div class="stat-grid">
    <div class="stat"><span class="stat-icon tone-blue"><?= icon('package') ?></span><div><div class="stat-value"><?= number_format((int) $valuation['items']) ?></div><div class="stat-label">Active part types</div></div></div>
    <div class="stat"><span class="stat-icon tone-slate"><?= icon('layers') ?></span><div><div class="stat-value"><?= number_format((int) $valuation['units']) ?></div><div class="stat-label">Units in stock</div></div></div>
    <div class="stat"><span class="stat-icon tone-teal"><?= icon('dollar') ?></span><div><div class="stat-value"><?= money($valuation['cost_value']) ?></div><div class="stat-label">Stock value (cost)</div></div></div>
    <div class="stat"><span class="stat-icon tone-green"><?= icon('trending-up') ?></span><div><div class="stat-value"><?= money($valuation['retail_value']) ?></div><div class="stat-label">Stock value (selling)</div></div></div>
    <a class="stat" href="<?= url('inventory', ['stock' => 'low']) ?>"><span class="stat-icon <?= $valuation['low'] ? 'tone-red' : 'tone-slate' ?>"><?= icon('alert') ?></span><div><div class="stat-value"><?= (int) $valuation['low'] ?></div><div class="stat-label">At or below re-order level</div></div></a>
</div>
<?php endif; ?>

<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('inventory') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Part name, SKU, brand or compatible model"></div>
        <div class="form-group"><label for="category">Category</label>
            <select class="form-control" id="category" name="category" data-autosubmit><option value="">All</option>
                <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected(query('category'), $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="stock">Stock</label>
            <select class="form-control" id="stock" name="stock" data-autosubmit>
                <option value="">Any level</option><option value="low"<?= selected(query('stock'), 'low') ?>>Low stock</option>
                <option value="out"<?= selected(query('stock'), 'out') ?>>Out of stock</option><option value="in"<?= selected(query('stock'), 'in') ?>>In stock</option>
            </select></div>
        <div class="form-group"><label for="show">Show</label>
            <select class="form-control" id="show" name="show" data-autosubmit><option value="">Active parts</option><option value="inactive"<?= selected(query('show'), 'inactive') ?>>Discontinued</option></select></div>
        <button class="btn btn-light" type="submit"><?= icon('search') ?> Search</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?>
            <div class="empty"><?= icon('package') ?><p class="mb-0">No spare parts found.</p></div>
        <?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Part</th><th>Category</th><th>Compatible with</th><?php if (can('inventory.cost')): ?><th class="text-right">Cost</th><?php endif; ?><th class="text-right">Selling price</th><th class="text-center">In stock</th><th class="text-center">Re-order at</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $p): $low = $p['quantity_in_stock'] <= $p['reorder_level']; ?>
                <tr class="<?= (int) $p['quantity_in_stock'] === 0 ? 'row-danger' : ($low ? 'row-warning' : '') ?>">
                    <td><a class="cell-title" href="<?= url('inventory/' . $p['id']) ?>"><?= e($p['name']) ?></a><div class="cell-sub mono"><?= e($p['sku']) ?><?= $p['brand'] ? ' · ' . e($p['brand']) : '' ?></div></td>
                    <td><?= e($p['category']) ?></td>
                    <td class="text-sm"><?= e($p['compatible_models'] ?: '—') ?></td>
                    <?php if (can('inventory.cost')): ?><td class="text-right"><?= money($p['purchase_price'], false) ?></td><?php endif; ?>
                    <td class="text-right"><?= money($p['selling_price'], false) ?></td>
                    <td class="text-center fw-600 <?= $low ? 'text-danger' : '' ?>"><?= (int) $p['quantity_in_stock'] ?></td>
                    <td class="text-center"><?= (int) $p['reorder_level'] ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('inventory/' . $p['id']) ?>"><?= icon('eye') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
