<div class="page-header">
    <div><h1>Edit intake · <span class="mono"><?= e($job['reference']) ?></span></h1>
        <p><?= e($job['brand'] . ' ' . $job['model'] . ' — ' . $job['customer_name']) ?></p></div>
</div>
<form class="card" method="post" action="<?= url('repairs/' . $job['id']) ?>" style="max-width:980px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <?php $j = $job; require VIEW_PATH . '/repairs/_intake_fields.php'; ?>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url('repairs/' . $job['id']) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save changes</button>
    </div>
</form>
