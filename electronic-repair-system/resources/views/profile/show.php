<div class="page-header"><div><h1>My profile</h1><p><?= e($user['role_name']) ?> · username <span class="mono"><?= e($user['username']) ?></span></p></div></div>
<div class="grid grid-2">
    <div class="stack">
        <form class="card" method="post" action="<?= url('profile') ?>">
            <?= csrf_field() ?>
            <div class="card-header"><h2>Details</h2></div>
            <div class="card-body">
                <div class="form-group mb-2"><label for="full_name">Full name</label>
                    <input class="form-control<?= has_error('full_name') ?>" id="full_name" name="full_name" required minlength="3" maxlength="100" value="<?= e(old('full_name', $user['full_name'])) ?>"><?= field_error('full_name') ?></div>
                <div class="form-group mb-2"><label for="phone">Phone</label>
                    <input class="form-control<?= has_error('phone') ?>" id="phone" name="phone" maxlength="16" data-phone value="<?= e(old('phone', $user['phone'] ?? '')) ?>"><?= field_error('phone') ?></div>
                <div class="form-group"><label for="email">Email</label>
                    <input class="form-control<?= has_error('email') ?>" id="email" type="email" name="email" maxlength="120" value="<?= e(old('email', $user['email'] ?? '')) ?>"><?= field_error('email') ?></div>
            </div>
            <div class="card-footer form-actions"><button class="btn btn-primary" type="submit">Save details</button></div>
        </form>
        <form class="card" method="post" action="<?= url('profile/password') ?>">
            <?= csrf_field() ?>
            <div class="card-header"><h2>Change password</h2></div>
            <div class="card-body">
                <div class="form-group mb-2"><label for="current_password">Current password</label>
                    <input class="form-control<?= has_error('current_password') ?>" id="current_password" type="password" name="current_password" required autocomplete="current-password"><?= field_error('current_password') ?></div>
                <div class="form-group mb-2"><label for="password">New password</label>
                    <input class="form-control<?= has_error('password') ?>" id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
                    <span class="help">At least 8 characters with letters and numbers.</span><?= field_error('password') ?></div>
                <div class="form-group"><label for="password_confirmation">Confirm new password</label>
                    <input class="form-control<?= has_error('password_confirmation') ?>" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"><?= field_error('password_confirmation') ?></div>
            </div>
            <div class="card-footer form-actions"><button class="btn btn-primary" type="submit">Change password</button></div>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><h2>My recent activity</h2></div>
        <div class="card-body">
            <?php if (!$activity): ?><p class="muted mb-0">No activity yet.</p><?php endif; ?>
            <ul class="timeline">
                <?php foreach ($activity as $i => $a): ?>
                    <li class="<?= $i === 0 ? 'first' : '' ?>"><div class="tl-title text-sm"><?= e($a['description']) ?></div><div class="tl-meta"><?= fmt_datetime($a['created_at']) ?></div></li>
                <?php endforeach; ?>
            </ul>
            <p class="help mb-0">Last login: <?= fmt_datetime($user['last_login_at']) ?></p>
        </div>
    </div>
</div>
