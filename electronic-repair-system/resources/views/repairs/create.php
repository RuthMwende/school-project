<div class="page-header">
    <div><h1>New repair job</h1><p>Book a device in. A unique job number (REP-<?= date('Y') ?>-0001 …) is generated automatically.</p></div>
</div>

<form class="card" method="post" action="<?= url('repairs') ?>" style="max-width:980px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="fieldset-title">Customer &amp; device</div>
            <div class="form-group">
                <label for="customer_id">Customer <span class="req">*</span></label>
                <select class="form-control<?= has_error('customer_id') ?>" id="customer_id" name="customer_id" required data-customer-select data-devices-url="<?= e(url('customers/__id__/devices')) ?>">
                    <option value="">Select customer</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>"<?= selected(old('customer_id', $selectedCustomer ?: ''), $c['id']) ?>><?= e($c['full_name'] . ' — ' . $c['phone']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help">New customer? <a href="<?= url('customers/create') ?>">Register them first</a>.</span>
                <?= field_error('customer_id') ?>
            </div>
            <div class="form-group">
                <label for="device_id">Device <span class="req">*</span></label>
                <select class="form-control<?= has_error('device_id') ?>" id="device_id" name="device_id" required data-device-select data-selected="<?= e(old('device_id', $selectedDevice ?: '')) ?>">
                    <option value="">Select a customer first</option>
                </select>
                <span class="help">Device not listed? <a href="<?= url('devices/create') ?>" data-add-device-link data-base="<?= e(url('devices/create')) ?>">Register a device</a>.</span>
                <?= field_error('device_id') ?>
            </div>

            <?php $j = []; require VIEW_PATH . '/repairs/_intake_fields.php'; ?>

            <?php if (can('repairs.assign')): ?>
            <div class="form-group">
                <label for="technician_id">Assign technician</label>
                <select class="form-control" id="technician_id" name="technician_id">
                    <option value="">Assign later</option>
                    <?php foreach ($technicians as $t): ?>
                        <option value="<?= $t['id'] ?>"<?= selected(old('technician_id'), $t['id']) ?>><?= e($t['full_name']) ?> (<?= (int) $t['open_jobs'] ?> open<?= $t['specializations'] ? ' · ' . e($t['specializations']) : '' ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url('repairs') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> Create repair job</button>
    </div>
</form>
