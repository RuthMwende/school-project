<div class="page-header">
    <div><h1>Suppliers</h1><p>Where spare parts are bought from.</p></div>
    <div class="page-actions">
        <?php if (can('suppliers.manage')): ?><a class="btn btn-primary" href="<?= url('suppliers/create') ?>"><?= icon('plus') ?> Add supplier</a><?php endif; ?>
    </div>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('suppliers') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Name, contact person or phone"></div>
        <div class="form-group"><label for="show">Show</label>
            <select class="form-control" id="show" name="show" data-autosubmit><option value="">Active</option><option value="inactive"<?= selected(query('show'), 'inactive') ?>>Inactive</option></select></div>
        <button class="btn btn-light" type="submit"><?= icon('search') ?> Search</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$suppliers): ?><div class="empty"><?= icon('truck') ?><p class="mb-0">No suppliers found.</p></div><?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Supplier</th><th>Contact</th><th class="text-center">Purchases received</th><?php if (can('reports.financial')): ?><th class="text-right">Total bought</th><?php endif; ?><th>Last purchase</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td><a class="cell-title" href="<?= url('suppliers/' . $s['id']) ?>"><?= e($s['name']) ?></a><div class="cell-sub"><?= e($s['address'] ?: '') ?></div></td>
                    <td><?= e($s['contact_person'] ?: '—') ?><div class="cell-sub"><?= e($s['phone'] ?: '') ?><?= $s['email'] ? ' · ' . e($s['email']) : '' ?></div></td>
                    <td class="text-center"><?= (int) $s['purchases'] ?></td>
                    <?php if (can('reports.financial')): ?><td class="text-right"><?= money($s['total_spent']) ?></td><?php endif; ?>
                    <td><?= fmt_date($s['last_purchase']) ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('suppliers/' . $s['id']) ?>"><?= icon('eye') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
