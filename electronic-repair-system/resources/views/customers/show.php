<?php $c = $customer; ?>
<div class="page-header">
    <div>
        <h1><?= e($c['full_name']) ?> <?= $c['is_archived'] ? badge('archived') : '' ?></h1>
        <p class="mono"><?= e($c['customer_code']) ?> · registered <?= fmt_date($c['created_at']) ?><?= $c['created_by_name'] ? ' by ' . e($c['created_by_name']) : '' ?></p>
    </div>
    <div class="page-actions">
        <?php if (!$c['is_archived'] && can('devices.manage')): ?>
            <a class="btn btn-light" href="<?= url('devices/create', ['customer_id' => $c['id']]) ?>"><?= icon('smartphone') ?> Add device</a>
        <?php endif; ?>
        <?php if (!$c['is_archived'] && can('repairs.create')): ?>
            <a class="btn btn-primary" href="<?= url('repairs/create', ['customer_id' => $c['id']]) ?>"><?= icon('plus') ?> New repair job</a>
        <?php endif; ?>
        <?php if (can('customers.manage')): ?>
            <a class="btn btn-light" href="<?= url('customers/' . $c['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
        <?php endif; ?>
        <?php if (can('customers.archive')): ?>
            <?php if ($c['is_archived']): ?>
                <form class="inline-form" method="post" action="<?= url('customers/' . $c['id'] . '/restore') ?>"><?= csrf_field() ?><button class="btn btn-light" type="submit"><?= icon('rotate-ccw') ?> Restore</button></form>
            <?php else: ?>
                <form class="inline-form" method="post" action="<?= url('customers/' . $c['id'] . '/archive') ?>" data-confirm="Archive <?= e($c['full_name']) ?>? Their records are kept but they will be hidden from lists and new jobs."><?= csrf_field() ?><button class="btn btn-light" type="submit"><?= icon('archive') ?> Archive</button></form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-main">
    <div class="stack">
        <div class="card card-flush">
            <div class="card-header"><h2>Repair history</h2><span class="muted text-sm"><?= count($jobs) ?> job(s)</span></div>
            <div class="card-body table-wrap">
                <?php if (!$jobs): ?>
                    <div class="empty"><?= icon('tool') ?><p class="mb-0">No repairs yet.</p></div>
                <?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Job</th><th>Device</th><th>Fault</th><th>Status</th><th class="text-right">Invoice</th><th class="text-right">Balance</th></tr></thead>
                    <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td><a class="mono cell-title" href="<?= url('repairs/' . $j['id']) ?>"><?= e($j['reference']) ?></a><div class="cell-sub"><?= fmt_date($j['received_at']) ?></div></td>
                            <td><?= e($j['brand'] . ' ' . $j['model']) ?></td>
                            <td><?= e(mb_strimwidth($j['reported_fault'], 0, 60, '…')) ?></td>
                            <td><?= status_badge($j['status']) ?></td>
                            <td class="text-right"><?php if ($j['invoice_id'] && can('invoices.view')): ?><a href="<?= url('invoices/' . $j['invoice_id']) ?>"><?= money($j['invoice_total']) ?></a><?php else: ?>—<?php endif; ?></td>
                            <td class="text-right <?= $j['balance'] > 0 ? 'text-danger fw-600' : '' ?>"><?= $j['invoice_id'] ? money(max(0, (float) $j['balance'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="card card-flush">
            <div class="card-header"><h2>Devices</h2>
                <?php if (!$c['is_archived'] && can('devices.manage')): ?><a class="btn btn-light btn-sm" href="<?= url('devices/create', ['customer_id' => $c['id']]) ?>"><?= icon('plus') ?> Add device</a><?php endif; ?></div>
            <div class="card-body table-wrap">
                <?php if (!$devices): ?>
                    <div class="empty"><?= icon('smartphone') ?><p class="mb-0">No devices registered.</p></div>
                <?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Device</th><th>Category</th><th>IMEI / Serial</th><th class="text-center">Repairs</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($devices as $d): ?>
                        <tr class="<?= $d['is_archived'] ? 'row-muted' : '' ?>">
                            <td><a class="cell-title" href="<?= url('devices/' . $d['id']) ?>"><?= e($d['brand'] . ' ' . $d['model']) ?></a><?= $d['is_archived'] ? ' ' . badge('archived') : '' ?></td>
                            <td><?= e($d['category']) ?></td>
                            <td class="mono text-sm"><?= e($d['imei'] ?: ($d['serial_number'] ?: '—')) ?></td>
                            <td class="text-center"><?= (int) $d['job_count'] ?></td>
                            <td class="actions"><?php if (!$d['is_archived'] && can('repairs.create')): ?><a class="btn btn-light btn-sm" href="<?= url('repairs/create', ['customer_id' => $c['id'], 'device_id' => $d['id']]) ?>">Book repair</a><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-header"><h2>Contact details</h2></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Phone</dt><dd><a href="tel:<?= e($c['phone']) ?>"><?= e($c['phone']) ?></a></dd>
                    <dt>Alt. phone</dt><dd><?= e($c['alt_phone'] ?: '—') ?></dd>
                    <dt>Email</dt><dd><?= $c['email'] ? '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>' : '—' ?></dd>
                    <dt>Address</dt><dd><?= e($c['address'] ?: '—') ?></dd>
                    <dt>Notes</dt><dd><?= nl2br(e($c['notes'] ?: '—')) ?></dd>
                </dl>
            </div>
        </div>
        <?php if (can('invoices.view')): ?>
        <div class="card">
            <div class="card-header"><h2>Account summary</h2></div>
            <div class="card-body">
                <div class="summary-box">
                    <div class="summary-row"><span>Repairs</span><strong><?= count($jobs) ?></strong></div>
                    <div class="summary-row"><span>Total billed</span><strong><?= money($totals['billed']) ?></strong></div>
                    <div class="summary-row <?= $totals['balance'] > 0 ? 'balance' : '' ?>"><span>Outstanding balance</span><strong><?= money($totals['balance']) ?></strong></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
