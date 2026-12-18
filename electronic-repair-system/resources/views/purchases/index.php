<div class="page-header">
    <div><h1>Purchases</h1><p>Spare parts bought from suppliers. Stock increases when a purchase is marked as received.</p></div>
    <div class="page-actions"><?php if (can('purchases.manage')): ?><a class="btn btn-primary" href="<?= url('purchases/create') ?>"><?= icon('plus') ?> Record purchase</a><?php endif; ?></div>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('purchases') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Purchase no., supplier invoice or supplier"></div>
        <div class="form-group"><label for="supplier">Supplier</label>
            <select class="form-control" id="supplier" name="supplier" data-autosubmit><option value="">All</option>
                <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"<?= selected(query('supplier'), $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="status">Status</label>
            <select class="form-control" id="status" name="status" data-autosubmit><option value="">All</option>
                <?php foreach (['ordered' => 'Ordered (not received)', 'received' => 'Received', 'cancelled' => 'Cancelled'] as $k => $l): ?><option value="<?= $k ?>"<?= selected(query('status'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-light" type="submit"><?= icon('search') ?> Search</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?><div class="empty"><?= icon('cart') ?><p class="mb-0">No purchases found.</p></div><?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Purchase</th><th>Supplier</th><th>Date</th><th>Supplier invoice</th><th class="text-center">Lines</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $p): ?>
                <tr>
                    <td><a class="mono cell-title" href="<?= url('purchases/' . $p['id']) ?>"><?= e($p['purchase_number']) ?></a><div class="cell-sub"><?= e($p['created_by_name']) ?></div></td>
                    <td><?= e($p['supplier_name']) ?></td>
                    <td><?= fmt_date($p['purchase_date']) ?></td>
                    <td><?= e($p['supplier_invoice'] ?: '—') ?></td>
                    <td class="text-center"><?= (int) $p['line_count'] ?></td>
                    <td class="text-right fw-600"><?= money($p['total']) ?></td>
                    <td><?= badge($p['status']) ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('purchases/' . $p['id']) ?>"><?= icon('eye') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
