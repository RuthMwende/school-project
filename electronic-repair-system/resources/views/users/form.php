<?php $editing = (bool) $u; $u = $u ?? []; ?>
<div class="page-header"><div><h1><?= $editing ? 'Edit user' : 'New user' ?></h1></div></div>
<form class="card" method="post" action="<?= url($editing ? 'users/' . $u['id'] : 'users') ?>" style="max-width:800px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label for="full_name">Full name <span class="req">*</span></label>
                <input class="form-control<?= has_error('full_name') ?>" id="full_name" name="full_name" required minlength="3" maxlength="100" value="<?= e(old('full_name', $u['full_name'] ?? '')) ?>">
                <?= field_error('full_name') ?>
            </div>
            <div class="form-group">
                <label for="role">Role <span class="req">*</span></label>
                <select class="form-control<?= has_error('role') ?>" id="role" name="role" required>
                    <?php foreach (['receptionist' => 'Receptionist / front office', 'technician' => 'Technician', 'admin' => 'Administrator'] as $k => $l): ?>
                        <option value="<?= $k ?>"<?= selected(old('role', $u['role'] ?? 'receptionist'), $k) ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('role') ?>
            </div>
            <div class="form-group">
                <label for="username">Username <span class="req">*</span></label>
                <input class="form-control<?= has_error('username') ?>" id="username" name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]+" value="<?= e(old('username', $u['username'] ?? '')) ?>" autocomplete="off">
                <?= field_error('username') ?>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input class="form-control<?= has_error('phone') ?>" id="phone" name="phone" maxlength="16" data-phone value="<?= e(old('phone', $u['phone'] ?? '')) ?>">
                <?= field_error('phone') ?>
            </div>
            <div class="form-group span-2">
                <label for="email">Email</label>
                <input class="form-control<?= has_error('email') ?>" id="email" type="email" name="email" maxlength="120" value="<?= e(old('email', $u['email'] ?? '')) ?>">
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="password"><?= $editing ? 'Reset password' : 'Password' ?><?= $editing ? '' : ' <span class="req">*</span>' ?></label>
                <input class="form-control<?= has_error('password') ?>" id="password" type="password" name="password" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password">
                <span class="help"><?= $editing ? 'Leave blank to keep the current password.' : 'At least 8 characters with letters and numbers. Ask the user to change it after first login.' ?></span>
                <?= field_error('password') ?>
            </div>
            <div class="form-group">
                <label for="password_confirmation">Confirm password</label>
                <input class="form-control<?= has_error('password_confirmation') ?>" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                <?= field_error('password_confirmation') ?>
            </div>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url('users') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save changes' : 'Create user' ?></button>
    </div>
</form>
