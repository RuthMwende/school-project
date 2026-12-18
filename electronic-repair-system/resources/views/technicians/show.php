<?php $t = $tech; $statusLabels = ['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contract' => 'Contract', 'intern' => 'Intern', 'terminated' => 'Terminated']; ?>
<div class="page-header">
    <div><h1><?= e($t['full_name']) ?> <?= badge($t['user_active'] ? 'active' : 'inactive') ?></h1>
        <p><?= e($statusLabels[$t['employment_status']] ?? '') ?> technician<?= $t['hire_date'] ? ' since ' . fmt_date($t['hire_date']) : '' ?> · login <span class="mono"><?= e($t['username']) ?></span></p></div>
    <div class="page-actions">
        <a class="btn btn-light" href="<?= url('repairs', ['technician' => $t['id']]) ?>"><?= icon('tool') ?> All jobs</a>
        <?php if (can('technicians.manage')): ?>
            <a class="btn btn-light" href="<?= url('technicians/' . $t['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
            <form class="inline-form" method="post" action="<?= url('technicians/' . $t['id'] . '/toggle') ?>" data-confirm="<?= $t['user_active'] ? 'Deactivate this technician? They will not be able to log in or be assigned jobs.' : 'Activate this technician?' ?>" data-confirm-style="<?= $t['user_active'] ? 'btn-danger' : 'btn-primary' ?>">
                <?= csrf_field() ?><button class="btn btn-light" type="submit"><?= icon($t['user_active'] ? 'lock' : 'check') ?> <?= $t['user_active'] ? 'Deactivate' : 'Activate' ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="stat-grid">
    <div class="stat"><span class="stat-icon tone-indigo"><?= icon('cpu') ?></span><div><div class="stat-value"><?= (int) $stats['active'] ?></div><div class="stat-label">Active jobs</div></div></div>
    <div class="stat"><span class="stat-icon tone-green"><?= icon('check-circle') ?></span><div><div class="stat-value"><?= (int) $stats['completed'] ?></div><div class="stat-label">Completed repairs</div></div></div>
    <div class="stat"><span class="stat-icon tone-slate"><?= icon('tool') ?></span><div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-label">Jobs assigned</div></div></div>
    <div class="stat"><span class="stat-icon tone-teal"><?= icon('clock') ?></span><div><div class="stat-value"><?= $stats['avg_hours'] !== null ? round($stats['avg_hours'] / 24, 1) . ' d' : '—' ?></div><div class="stat-label">Avg. time to complete</div></div></div>
</div>

<div class="grid grid-main">
    <div class="card card-flush">
        <div class="card-header"><h2>Assigned jobs</h2></div>
        <div class="card-body table-wrap">
            <?php if (!$jobs): ?><div class="empty"><?= icon('inbox') ?><p class="mb-0">No jobs assigned.</p></div><?php else: ?>
            <table class="table table-responsive">
                <thead><tr><th>Job</th><th>Device</th><th>Customer</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $j): ?>
                    <tr class="<?= !$j['is_open'] ? 'row-muted' : '' ?>">
                        <td><a class="mono cell-title" href="<?= url('repairs/' . $j['id']) ?>"><?= e($j['reference']) ?></a><div class="cell-sub"><?= fmt_date($j['received_at']) ?></div></td>
                        <td><?= e($j['brand'] . ' ' . $j['model']) ?><div class="cell-sub"><?= e($j['category']) ?></div></td>
                        <td><?= e($j['customer_name']) ?></td>
                        <td><?= fmt_date($j['estimated_completion']) ?></td>
                        <td><?= status_badge($j['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2>Profile</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Phone</dt><dd><?= e($t['phone'] ?: '—') ?></dd>
                <dt>Email</dt><dd><?= e($t['email'] ?: '—') ?></dd>
                <dt>Specializations</dt><dd><?= e($t['specializations'] ?: '—') ?></dd>
                <dt>Registered</dt><dd><?= fmt_date($t['created_at']) ?></dd>
                <dt>Last login</dt><dd><?= fmt_datetime($t['last_login_at']) ?></dd>
                <dt>Notes</dt><dd><?= e($t['notes'] ?: '—') ?></dd>
            </dl>
        </div>
    </div>
</div>
