<?php $c = $customer ?? []; $editing = (bool) $customer; ?>
<div class="page-header">
    <div><h1><?= $editing ? 'Edit customer' : 'Register customer' ?></h1>
        <p><?= $editing ? e($c['customer_code'] . ' · ' . $c['full_name']) : 'Search first to avoid duplicates — the phone number must be unique.' ?></p></div>
</div>

<form class="card" method="post" action="<?= url($editing ? 'customers/' . $c['id'] : 'customers') ?>" style="max-width:860px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group span-2">
                <label for="full_name">Full name <span class="req">*</span></label>
                <input class="form-control<?= has_error('full_name') ?>" id="full_name" name="full_name" value="<?= e(old('full_name', $c['full_name'] ?? '')) ?>" required minlength="3" maxlength="100" autofocus>
                <?= field_error('full_name') ?>
            </div>
            <div class="form-group">
                <label for="phone">Phone number <span class="req">*</span></label>
                <input class="form-control<?= has_error('phone') ?>" id="phone" name="phone" value="<?= e(old('phone', $c['phone'] ?? '')) ?>" required data-phone maxlength="16" placeholder="0712 345 678" inputmode="tel">
                <span class="help">Used to find the customer and to call when the device is ready.</span>
                <?= field_error('phone') ?>
            </div>
            <div class="form-group">
                <label for="alt_phone">Alternative phone</label>
                <input class="form-control<?= has_error('alt_phone') ?>" id="alt_phone" name="alt_phone" value="<?= e(old('alt_phone', $c['alt_phone'] ?? '')) ?>" data-phone maxlength="16" inputmode="tel">
                <?= field_error('alt_phone') ?>
            </div>
            <div class="form-group">
                <label for="email">Email address</label>
                <input class="form-control<?= has_error('email') ?>" id="email" type="email" name="email" value="<?= e(old('email', $c['email'] ?? '')) ?>" maxlength="120">
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="address">Physical address</label>
                <input class="form-control<?= has_error('address') ?>" id="address" name="address" value="<?= e(old('address', $c['address'] ?? '')) ?>" maxlength="255" placeholder="Estate / street / town">
                <?= field_error('address') ?>
            </div>
            <div class="form-group span-2">
                <label for="notes">Notes</label>
                <textarea class="form-control<?= has_error('notes') ?>" id="notes" name="notes" maxlength="2000" placeholder="e.g. preferred contact time, corporate client"><?= e(old('notes', $c['notes'] ?? '')) ?></textarea>
                <?= field_error('notes') ?>
            </div>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url($editing ? 'customers/' . $c['id'] : 'customers') ?>">Cancel</a>
        <?php if (!$editing && can('devices.manage')): ?>
            <button class="btn btn-light" type="submit" name="next" value="device"><?= icon('smartphone') ?> Save &amp; register device</button>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save changes' : 'Register customer' ?></button>
    </div>
</form>
