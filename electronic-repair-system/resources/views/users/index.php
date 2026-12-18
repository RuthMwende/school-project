<div class="page-header">
    <div><h1>Users</h1><p>Staff accounts. Permissions come from the role: Administrator, Receptionist or Technician.</p></div>
    <div class="page-actions"><a class="btn btn-primary" href="<?= url('users/create') ?>"><?= icon('plus') ?> New user</a></div>
</div>
<div class="card card-flush">
    <div class="card-body table-wrap">
        <table class="table table-responsive">
            <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Contact</th><th>Last login</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $self = (int) $u['id'] === auth()['id']; ?>
                <tr class="<?= !$u['is_active'] ? 'row-muted' : '' ?>">
                    <td class="cell-title"><?= e($u['full_name']) ?><?= $self ? ' <span class="text-xs muted">(you)</span>' : '' ?></td>
                    <td class="mono"><?= e($u['username']) ?></td>
                    <td><?= badge($u['role'] === 'admin' ? 'urgent' : ($u['role'] === 'technician' ? 'normal' : 'active'), $u['role_name']) ?></td>
                    <td class="text-sm"><?= e($u['phone'] ?: '') ?><div class="cell-sub"><?= e($u['email'] ?: '') ?></div></td>
                    <td class="text-sm"><?= $u['last_login_at'] ? time_ago($u['last_login_at']) : '<span class="muted">Never</span>' ?></td>
                    <td><?= badge($u['is_active'] ? 'active' : 'inactive') ?></td>
                    <td class="actions">
                        <?php if ($u['technician_id']): ?><a class="btn btn-light btn-sm" href="<?= url('technicians/' . $u['technician_id']) ?>" title="Technician profile"><?= icon('user-check') ?></a><?php endif; ?>
                        <a class="btn btn-light btn-sm" href="<?= url('users/' . $u['id'] . '/edit') ?>" title="Edit"><?= icon('edit') ?></a>
                        <?php if (!$self): ?>
                            <form class="inline-form" method="post" action="<?= url('users/' . $u['id'] . '/toggle') ?>" data-confirm="<?= $u['is_active'] ? 'Deactivate ' . e($u['full_name']) . '? They will be logged out and unable to log in.' : 'Activate ' . e($u['full_name']) . '?' ?>" data-confirm-style="<?= $u['is_active'] ? 'btn-danger' : 'btn-primary' ?>">
                                <?= csrf_field() ?><button class="btn btn-light btn-sm" type="submit" title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>"><?= icon($u['is_active'] ? 'lock' : 'check') ?></button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="help mt-2">Accounts are deactivated rather than deleted so the history of who did what stays intact.</p>
