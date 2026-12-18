<?php $t = $tech ?? []; $editing = (bool) $tech; ?>
<div class="page-header">
    <div><h1><?= $editing ? 'Edit technician' : 'Register technician' ?></h1>
        <p><?= $editing ? e($t['full_name']) : 'This also creates the technician\'s login so they can see and update their assigned jobs.' ?></p></div>
</div>
<form class="card" method="post" action="<?= url($editing ? 'technicians/' . $t['id'] : 'technicians') ?>" style="max-width:900px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="fieldset-title">Personal details</div>
            <div class="form-group">
                <label for="full_name">Full name <span class="req">*</span></label>
                <input class="form-control<?= has_error('full_name') ?>" id="full_name" name="full_name" value="<?= e(old('full_name', $t['full_name'] ?? '')) ?>" required minlength="3" maxlength="100">
                <?= field_error('full_name') ?>
            </div>
            <div class="form-group">
                <label for="phone">Phone <span class="req">*</span></label>
                <input class="form-control<?= has_error('phone') ?>" id="phone" name="phone" value="<?= e(old('phone', $t['phone'] ?? '')) ?>" required data-phone maxlength="16">
                <?= field_error('phone') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="form-control<?= has_error('email') ?>" id="email" type="email" name="email" value="<?= e(old('email', $t['email'] ?? '')) ?>" maxlength="120">
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="hire_date">Date employed</label>
                <input class="form-control<?= has_error('hire_date') ?>" id="hire_date" type="date" name="hire_date" max="<?= date('Y-m-d') ?>" value="<?= e(old('hire_date', $t['hire_date'] ?? '')) ?>">
                <?= field_error('hire_date') ?>
            </div>
            <div class="form-group">
                <label for="employment_status">Employment status <span class="req">*</span></label>
                <select class="form-control" id="employment_status" name="employment_status" required>
                    <?php foreach (['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contract' => 'Contract', 'intern' => 'Intern / attachment', 'terminated' => 'Terminated (left)'] as $v => $l): ?>
                        <option value="<?= $v ?>"<?= selected(old('employment_status', $t['employment_status'] ?? 'full_time'), $v) ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="notes">Notes</label>
                <input class="form-control" id="notes" name="notes" value="<?= e(old('notes', $t['notes'] ?? '')) ?>" maxlength="255">
            </div>

            <div class="fieldset-title">Specializations</div>
            <div class="span-all check-grid">
                <?php $chosen = flash_bag('old')['specializations'] ?? $selectedSpecs; foreach ($specializations as $s): ?>
                    <label class="check"><input type="checkbox" name="specializations[]" value="<?= $s['id'] ?>"<?= checked(in_array((int) $s['id'], array_map('intval', (array) $chosen), true)) ?>> <?= e($s['name']) ?></label>
                <?php endforeach; ?>
            </div>

            <div class="fieldset-title">Login account</div>
            <div class="form-group">
                <label for="username">Username <span class="req">*</span></label>
                <input class="form-control<?= has_error('username') ?>" id="username" name="username" value="<?= e(old('username', $t['username'] ?? '')) ?>" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]+">
                <?= field_error('username') ?>
            </div>
            <div></div>
            <div class="form-group">
                <label for="password"><?= $editing ? 'New password' : 'Password' ?><?= $editing ? '' : ' <span class="req">*</span>' ?></label>
                <input class="form-control<?= has_error('password') ?>" id="password" type="password" name="password" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password">
                <span class="help"><?= $editing ? 'Leave blank to keep the current password.' : 'At least 8 characters with letters and numbers.' ?></span>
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
        <a class="btn btn-light" href="<?= url($editing ? 'technicians/' . $t['id'] : 'technicians') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save changes' : 'Register technician' ?></button>
    </div>
</form>
