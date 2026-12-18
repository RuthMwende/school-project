<?php $statusLabels = ['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contract' => 'Contract', 'intern' => 'Intern', 'terminated' => 'Terminated']; ?>
<div class="page-header">
    <div><h1>Technicians</h1><p>Workshop staff, their specializations and current workload.</p></div>
    <div class="page-actions">
        <?php if (can('technicians.manage')): ?><a class="btn btn-primary" href="<?= url('technicians/create') ?>"><?= icon('plus') ?> Register technician</a><?php endif; ?>
    </div>
</div>

<div class="card card-flush">
    <div class="card-body table-wrap">
        <?php if (!$technicians): ?>
            <div class="empty"><?= icon('user-check') ?><p>No technicians registered yet.</p></div>
        <?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Technician</th><th>Specializations</th><th>Employment</th><th style="min-width:160px">Workload (active jobs)</th><th class="text-center">Completed</th><th class="text-center">This month</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($technicians as $t): ?>
                <tr class="<?= !$t['user_active'] ? 'row-muted' : '' ?>">
                    <td><a class="cell-title" href="<?= url('technicians/' . $t['id']) ?>"><?= e($t['full_name']) ?></a><div class="cell-sub"><?= e($t['phone'] ?: $t['username']) ?></div></td>
                    <td class="text-sm"><?= e($t['specializations'] ?: '—') ?></td>
                    <td><?= e($statusLabels[$t['employment_status']] ?? $t['employment_status']) ?></td>
                    <td><div class="flex gap-1"><div class="progress" style="flex:1"><span style="width:<?= round(100 * $t['active_jobs'] / $maxLoad) ?>%"></span></div><strong><?= (int) $t['active_jobs'] ?></strong></div></td>
                    <td class="text-center"><?= (int) $t['completed_jobs'] ?></td>
                    <td class="text-center"><?= (int) $t['completed_month'] ?></td>
                    <td><?= badge($t['user_active'] ? 'active' : 'inactive') ?></td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="<?= url('repairs', ['technician' => $t['id'], 'status' => 'open']) ?>">Jobs</a>
                        <a class="btn btn-light btn-sm" href="<?= url('technicians/' . $t['id']) ?>"><?= icon('eye') ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
