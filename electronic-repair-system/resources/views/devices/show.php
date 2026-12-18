<?php $d = $device; ?>
<div class="page-header">
    <div>
        <h1><?= e($d['brand'] . ' ' . $d['model']) ?> <?= $d['is_archived'] ? badge('archived') : '' ?></h1>
        <p><?= e($d['category']) ?> · owner <a href="<?= url('customers/' . $d['customer_id']) ?>"><?= e($d['customer_name']) ?></a> (<?= e($d['customer_phone']) ?>)</p>
    </div>
    <div class="page-actions">
        <?php if (!$d['is_archived'] && can('repairs.create')): ?>
            <a class="btn btn-primary" href="<?= url('repairs/create', ['customer_id' => $d['customer_id'], 'device_id' => $d['id']]) ?>"><?= icon('plus') ?> Book repair</a>
        <?php endif; ?>
        <?php if (can('devices.manage')): ?>
            <a class="btn btn-light" href="<?= url('devices/' . $d['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
            <form class="inline-form" method="post" action="<?= url('devices/' . $d['id'] . '/archive') ?>" data-confirm="<?= $d['is_archived'] ? 'Restore this device?' : 'Archive this device? Its repair history is kept.' ?>" data-confirm-style="btn-primary">
                <?= csrf_field() ?><button class="btn btn-light" type="submit"><?= icon($d['is_archived'] ? 'rotate-ccw' : 'archive') ?> <?= $d['is_archived'] ? 'Restore' : 'Archive' ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-main">
    <div class="card card-flush">
        <div class="card-header"><h2>Repair history</h2><span class="muted text-sm"><?= count($jobs) ?> job(s)</span></div>
        <div class="card-body table-wrap">
            <?php if (!$jobs): ?>
                <div class="empty"><?= icon('tool') ?><p class="mb-0">This device has not been repaired yet.</p></div>
            <?php else: ?>
            <table class="table table-responsive">
                <thead><tr><th>Job</th><th>Reported fault</th><th>Technician</th><th>Status</th><th>Completed</th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $j): ?>
                    <tr>
                        <td><a class="mono cell-title" href="<?= url('repairs/' . $j['id']) ?>"><?= e($j['reference']) ?></a><div class="cell-sub"><?= fmt_date($j['received_at']) ?></div></td>
                        <td><?= e(mb_strimwidth($j['reported_fault'], 0, 80, '…')) ?></td>
                        <td><?= e($j['technician_name'] ?? '—') ?></td>
                        <td><?= status_badge($j['status']) ?></td>
                        <td><?= fmt_date($j['completed_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2>Device details</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Category</dt><dd><?= e($d['category']) ?></dd>
                <dt>Brand / model</dt><dd><?= e($d['brand'] . ' ' . $d['model']) ?></dd>
                <dt>Serial number</dt><dd class="mono"><?= e($d['serial_number'] ?: '—') ?></dd>
                <?php if ($d['uses_imei']): ?><dt>IMEI</dt><dd class="mono"><?= e($d['imei'] ?: '—') ?></dd><?php endif; ?>
                <dt>Operating system</dt><dd><?= e($d['operating_system'] ?: '—') ?></dd>
                <dt>Colour</dt><dd><?= e($d['colour'] ?: '—') ?></dd>
                <dt>Notes</dt><dd><?= e($d['notes'] ?: '—') ?></dd>
                <dt>Registered</dt><dd><?= fmt_datetime($d['created_at']) ?><?= $d['created_by_name'] ? '<div class="cell-sub">by ' . e($d['created_by_name']) . '</div>' : '' ?></dd>
            </dl>
        </div>
    </div>
</div>
