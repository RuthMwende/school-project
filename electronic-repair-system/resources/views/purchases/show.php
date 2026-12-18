<?php $p = $purchase; $total = array_sum(array_map(fn ($i) => $i['quantity'] * $i['unit_cost'], $items)); ?>
<div class="page-header">
    <div><h1><span class="mono"><?= e($p['purchase_number']) ?></span> <?= badge($p['status']) ?></h1>
        <p><?= e($p['supplier_name']) ?> · <?= fmt_date($p['purchase_date']) ?> · recorded by <?= e($p['created_by_name']) ?></p></div>
    <div class="page-actions">
        <?php if ($p['status'] === 'ordered' && can('purchases.manage')): ?>
            <form class="inline-form" method="post" action="<?= url('purchases/' . $p['id'] . '/cancel') ?>" data-confirm="Cancel this purchase order? Stock is not affected.">
                <?= csrf_field() ?><button class="btn btn-light" type="submit"><?= icon('x') ?> Cancel order</button></form>
            <form class="inline-form" method="post" action="<?= url('purchases/' . $p['id'] . '/receive') ?>" data-confirm="Confirm the parts have arrived? All quantities below will be added to stock." data-confirm-style="btn-primary" data-confirm-button="Receive">
                <?= csrf_field() ?><button class="btn btn-success" type="submit"><?= icon('check') ?> Mark as received</button></form>
        <?php endif; ?>
    </div>
</div>
<div class="grid grid-main">
    <div class="card card-flush">
        <div class="card-header"><h2>Items</h2></div>
        <div class="card-body table-wrap">
            <table class="table table-responsive">
                <thead><tr><th>Part</th><th class="text-center">Qty</th><th class="text-right">Unit cost</th><th class="text-right">Total</th><th class="text-center">Now in stock</th></tr></thead>
                <tbody>
                <?php foreach ($items as $i): ?>
                    <tr><td><a href="<?= url('inventory/' . $i['spare_part_id']) ?>"><?= e($i['name']) ?></a><div class="cell-sub mono"><?= e($i['sku']) ?></div></td>
                        <td class="text-center"><?= (int) $i['quantity'] ?></td><td class="text-right"><?= money($i['unit_cost']) ?></td>
                        <td class="text-right"><?= money($i['quantity'] * $i['unit_cost']) ?></td><td class="text-center"><?= (int) $i['quantity_in_stock'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="3" class="text-right">Total</td><td class="text-right"><?= money($total) ?></td><td></td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2>Details</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Supplier</dt><dd><a href="<?= url('suppliers/' . $p['supplier_id']) ?>"><?= e($p['supplier_name']) ?></a><div class="cell-sub"><?= e($p['supplier_phone'] ?: '') ?></div></dd>
                <dt>Supplier invoice</dt><dd><?= e($p['supplier_invoice'] ?: '—') ?></dd>
                <dt>Status</dt><dd><?= badge($p['status']) ?></dd>
                <?php if ($p['received_at']): ?><dt>Received</dt><dd><?= fmt_datetime($p['received_at']) ?> by <?= e($p['received_by_name']) ?></dd><?php endif; ?>
                <dt>Notes</dt><dd><?= e($p['notes'] ?: '—') ?></dd>
            </dl>
        </div>
    </div>
</div>
