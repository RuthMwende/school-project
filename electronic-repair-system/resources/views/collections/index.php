<div class="page-header">
    <div><h1>Collections</h1><p>Devices waiting to be picked up, and the record of devices released to customers.</p></div>
</div>
<div class="tabs">
    <a class="<?= $tab === 'ready' ? 'active' : '' ?>" href="<?= url('collections') ?>">Waiting for collection</a>
    <a class="<?= $tab === 'collected' ? 'active' : '' ?>" href="<?= url('collections', ['tab' => 'collected']) ?>">Collected</a>
</div>
<div class="card card-flush">
    <div class="card-body table-wrap">
    <?php if ($tab === 'ready'): ?>
        <?php if (!$items): ?><div class="empty"><?= icon('inbox') ?><p class="mb-0">No devices are waiting for collection.</p></div><?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Job</th><th>Customer</th><th>Device</th><th>Status</th><th>Waiting</th><th class="text-right">Balance</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $j): $days = days_since($j['updated_at']); ?>
                <tr class="<?= $days > 30 ? 'row-warning' : '' ?>">
                    <td><a class="mono cell-title" href="<?= url('repairs/' . $j['id']) ?>"><?= e($j['reference']) ?></a></td>
                    <td><?= e($j['customer_name']) ?><div class="cell-sub"><a href="tel:<?= e($j['customer_phone']) ?>"><?= e($j['customer_phone']) ?></a></div></td>
                    <td><?= e($j['brand'] . ' ' . $j['model']) ?><div class="cell-sub"><?= e($j['category']) ?></div></td>
                    <td><?= status_badge($j['status']) ?></td>
                    <td><?= $days ?> day(s)</td>
                    <td class="text-right fw-600 <?= $j['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= $j['total'] === null ? '<span class="muted">No invoice</span>' : money($j['balance']) ?></td>
                    <td class="actions"><?php if (can('collections.manage')): ?><a class="btn btn-success btn-sm" href="<?= url('repairs/' . $j['id'] . '/collect') ?>">Release</a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php else: ?>
        <?php if (!$page->items): ?><div class="empty"><?= icon('inbox') ?><p class="mb-0">No devices collected yet.</p></div><?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Job</th><th>Device</th><th>Owner</th><th>Collected by</th><th>Date</th><th>Released by</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $c): ?>
                <tr>
                    <td><a class="mono" href="<?= url('repairs/' . $c['job_id']) ?>"><?= e($c['reference']) ?></a></td>
                    <td><?= e($c['brand'] . ' ' . $c['model']) ?></td>
                    <td><?= e($c['customer_name']) ?></td>
                    <td><?= e($c['collector_name']) ?><?= $c['is_owner'] ? '' : '<div class="cell-sub">ID ' . e($c['collector_id_number']) . '</div>' ?></td>
                    <td class="nowrap"><?= fmt_datetime($c['collected_at']) ?></td>
                    <td><?= e($c['released_by_name']) ?></td>
                    <td><?= $c['is_override'] ? badge('urgent', 'Override') : '' ?><?= (float) $c['balance_at_collection'] > 0 ? ' <span class="text-xs text-danger">' . money($c['balance_at_collection']) . ' owed</span>' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php endif; ?>
    </div>
    <?php if ($page) App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
