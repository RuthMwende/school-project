<?php $s = $supplier ?? []; $editing = (bool) $supplier; ?>
<div class="page-header"><div><h1><?= $editing ? 'Edit supplier' : 'Add supplier' ?></h1></div></div>
<form class="card" method="post" action="<?= url($editing ? 'suppliers/' . $s['id'] : 'suppliers') ?>" style="max-width:800px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group span-2">
                <label for="name">Business name <span class="req">*</span></label>
                <input class="form-control<?= has_error('name') ?>" id="name" name="name" value="<?= e(old('name', $s['name'] ?? '')) ?>" required minlength="2" maxlength="100">
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="contact_person">Contact person</label>
                <input class="form-control" id="contact_person" name="contact_person" value="<?= e(old('contact_person', $s['contact_person'] ?? '')) ?>" maxlength="100">
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input class="form-control<?= has_error('phone') ?>" id="phone" name="phone" value="<?= e(old('phone', $s['phone'] ?? '')) ?>" maxlength="16" data-phone>
                <?= field_error('phone') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="form-control<?= has_error('email') ?>" id="email" type="email" name="email" value="<?= e(old('email', $s['email'] ?? '')) ?>" maxlength="120">
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="address">Location / address</label>
                <input class="form-control" id="address" name="address" value="<?= e(old('address', $s['address'] ?? '')) ?>" maxlength="255">
            </div>
            <div class="form-group span-2">
                <label for="notes">Notes</label>
                <input class="form-control" id="notes" name="notes" value="<?= e(old('notes', $s['notes'] ?? '')) ?>" maxlength="255" placeholder="e.g. Payment terms, delivery days">
            </div>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url($editing ? 'suppliers/' . $s['id'] : 'suppliers') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save changes' : 'Add supplier' ?></button>
    </div>
</form>
