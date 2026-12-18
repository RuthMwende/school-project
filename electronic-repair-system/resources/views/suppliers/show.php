<?php $s = $supplier; ?>
<div class="page-header">
    <div><h1><?= e($s['name']) ?> <?= badge($s['is_active'] ? 'active' : 'inactive') ?></h1><p><?= e($s['address'] ?: '') ?></p></div>
    <div class="page-actions">
        <?php if (can('purchases.manage') && $s['is_active']): ?><a class="btn btn-primary" href="<?= url('purchases/create', ['supplier_id' => $s['id']]) ?>"><?= icon('cart') ?> New purchase</a><?php endif; ?>
        <?php if (can('suppliers.manage')): ?>
            <a class="btn btn-light" href="<?= url('suppliers/' . $s['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
            <form class="inline-form" method="post" action="<?= url('suppliers/' . $s['id'] . '/toggle') ?>" data-confirm="<?= $s['is_active'] ? 'Deactivate this supplier? Past purchases are kept.' : 'Activate this supplier?' ?>">
                <?= csrf_field() ?><button class="btn btn-light" type="submit"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
        <?php endif; ?>
    </div>
</div>
<div class="grid grid-main">
    <div class="stack">
        <div class="card card-flush">
            <div class="card-header"><h2>Purchases</h2></div>
            <div class="card-body table-wrap">
                <?php if (!$purchases): ?><p class="muted" style="padding:1rem 1.15rem;margin:0">No purchases recorded.</p><?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Purchase</th><th>Date</th><th>Supplier invoice</th><th class="text-center">Lines</th><th class="text-right">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($purchases as $p): ?>
                        <tr>
                            <td><a class="mono" href="<?= url('purchases/' . $p['id']) ?>"><?= e($p['purchase_number']) ?></a></td>
                            <td><?= fmt_date($p['purchase_date']) ?></td>
                            <td><?= e($p['supplier_invoice'] ?: '—') ?></td>
                            <td class="text-center"><?= (int) $p['line_count'] ?></td>
                            <td class="text-right"><?= money($p['total']) ?></td>
                            <td><?= badge($p['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($parts): ?>
        <div class="card card-flush">
            <div class="card-header"><h2>Parts usually bought here</h2></div>
            <div class="card-body table-wrap">
                <table class="table table-sm">
                    <thead><tr><th>Part</th><th class="text-center">In stock</th><th class="text-center">Re-order at</th></tr></thead>
                    <tbody><?php foreach ($parts as $p): ?>
                        <tr class="<?= $p['quantity_in_stock'] <= $p['reorder_level'] ? 'row-warning' : '' ?>"><td><a href="<?= url('inventory/' . $p['id']) ?>"><?= e($p['name']) ?></a> <span class="cell-sub mono"><?= e($p['sku']) ?></span></td>
                            <td class="text-center"><?= (int) $p['quantity_in_stock'] ?></td><td class="text-center"><?= (int) $p['reorder_level'] ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="card">
        <div class="card-header"><h2>Contact</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Contact person</dt><dd><?= e($s['contact_person'] ?: '—') ?></dd>
                <dt>Phone</dt><dd><?= $s['phone'] ? '<a href="tel:' . e($s['phone']) . '">' . e($s['phone']) . '</a>' : '—' ?></dd>
                <dt>Email</dt><dd><?= e($s['email'] ?: '—') ?></dd>
                <dt>Notes</dt><dd><?= e($s['notes'] ?: '—') ?></dd>
                <dt>Added</dt><dd><?= fmt_date($s['created_at']) ?></dd>
            </dl>
        </div>
    </div>
</div>
