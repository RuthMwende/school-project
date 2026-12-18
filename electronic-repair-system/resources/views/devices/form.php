<?php $d = $device ?? []; $editing = (bool) $device; ?>
<div class="page-header">
    <div><h1><?= $editing ? 'Edit device' : 'Register device' ?></h1>
        <p><?= $customer ? 'Owner: ' . e($customer['full_name'] . ' · ' . $customer['phone']) : 'Choose the customer who owns the device.' ?></p></div>
</div>

<form class="card" method="post" action="<?= url($editing ? 'devices/' . $d['id'] : 'devices') ?>" style="max-width:860px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <?php if ($customer): ?>
                <input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>">
            <?php else: ?>
                <div class="form-group span-2">
                    <label for="customer_id">Customer <span class="req">*</span></label>
                    <select class="form-control<?= has_error('customer_id') ?>" id="customer_id" name="customer_id" required>
                        <option value="">Select customer</option>
                        <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"<?= selected(old('customer_id'), $c['id']) ?>><?= e($c['full_name'] . ' — ' . $c['phone']) ?></option><?php endforeach; ?>
                    </select>
                    <span class="help">Not listed? <a href="<?= url('customers/create') ?>">Register the customer first</a>.</span>
                    <?= field_error('customer_id') ?>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="category_id">Category <span class="req">*</span></label>
                <select class="form-control<?= has_error('category_id') ?>" id="category_id" name="category_id" required data-category-select>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" data-imei="<?= (int) $cat['uses_imei'] ?>"<?= selected(old('category_id', $d['category_id'] ?? ''), $cat['id']) ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('category_id') ?>
            </div>
            <div class="form-group">
                <label for="brand">Brand <span class="req">*</span></label>
                <input class="form-control<?= has_error('brand') ?>" id="brand" name="brand" value="<?= e(old('brand', $d['brand'] ?? '')) ?>" required maxlength="50" list="brandList" placeholder="e.g. Samsung, HP, Apple">
                <datalist id="brandList"><?php foreach (['Samsung', 'Apple', 'Tecno', 'Infinix', 'Xiaomi', 'Oppo', 'Huawei', 'Nokia', 'HP', 'Dell', 'Lenovo', 'Acer', 'Asus', 'Toshiba'] as $b): ?><option value="<?= $b ?>"><?php endforeach; ?></datalist>
                <?= field_error('brand') ?>
            </div>
            <div class="form-group">
                <label for="model">Model <span class="req">*</span></label>
                <input class="form-control<?= has_error('model') ?>" id="model" name="model" value="<?= e(old('model', $d['model'] ?? '')) ?>" required maxlength="80" placeholder="e.g. Galaxy A14, EliteBook 840 G5">
                <?= field_error('model') ?>
            </div>
            <div class="form-group">
                <label for="serial_number">Serial number</label>
                <input class="form-control<?= has_error('serial_number') ?>" id="serial_number" name="serial_number" value="<?= e(old('serial_number', $d['serial_number'] ?? '')) ?>" maxlength="80">
                <span class="help">Serial number or IMEI is required.</span>
                <?= field_error('serial_number') ?>
            </div>
            <div class="form-group" data-imei-field>
                <label for="imei">IMEI</label>
                <input class="form-control mono<?= has_error('imei') ?>" id="imei" name="imei" value="<?= e(old('imei', $d['imei'] ?? '')) ?>" pattern="\d{15}" maxlength="15" inputmode="numeric" placeholder="15 digits — dial *#06#">
                <?= field_error('imei') ?>
            </div>
            <div class="form-group">
                <label for="operating_system">Operating system</label>
                <input class="form-control" id="operating_system" name="operating_system" value="<?= e(old('operating_system', $d['operating_system'] ?? '')) ?>" maxlength="50" list="osList" placeholder="e.g. Android 13, Windows 11">
                <datalist id="osList"><?php foreach (['Android', 'iOS', 'iPadOS', 'Windows 10', 'Windows 11', 'macOS', 'Linux', 'KaiOS'] as $os): ?><option value="<?= $os ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="form-group">
                <label for="colour">Colour</label>
                <input class="form-control" id="colour" name="colour" value="<?= e(old('colour', $d['colour'] ?? '')) ?>" maxlength="30">
            </div>
            <div class="form-group span-2">
                <label for="notes">Notes</label>
                <input class="form-control" id="notes" name="notes" value="<?= e(old('notes', $d['notes'] ?? '')) ?>" maxlength="255" placeholder="Permanent details, e.g. engraved name, storage capacity">
                <span class="help">The fault, physical condition and accessories are recorded on each repair job.</span>
            </div>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url($editing ? 'devices/' . $d['id'] : 'devices') ?>">Cancel</a>
        <?php if (!$editing && can('repairs.create')): ?>
            <button class="btn btn-light" type="submit" name="next" value="repair"><?= icon('tool') ?> Save &amp; book repair</button>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save changes' : 'Register device' ?></button>
    </div>
</form>
