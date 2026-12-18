<div class="page-header">
    <div><h1>Devices</h1><p>Phones, tablets, laptops and desktops registered to customers.</p></div>
    <div class="page-actions">
        <?php if (can('devices.manage')): ?><a class="btn btn-primary" href="<?= url('devices/create') ?>"><?= icon('plus') ?> Register device</a><?php endif; ?>
    </div>
</div>

<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('devices') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Brand, model, IMEI, serial number or owner"></div>
        <div class="form-group"><label for="category">Category</label>
            <select class="form-control" id="category" name="category" data-autosubmit>
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>"<?= selected(query('category'), $cat['id']) ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="archived">Show</label>
            <select class="form-control" id="archived" name="archived" data-autosubmit>
                <option value="">Active</option><option value="1"<?= selected(query('archived'), '1') ?>>Archived</option>
            </select></div>
        <button class="btn btn-light" type="submit"><?= icon('search') ?> Search</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?>
            <div class="empty"><?= icon('smartphone') ?><p>No devices found.</p></div>
        <?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Device</th><th>Category</th><th>IMEI / Serial no.</th><th>Owner</th><th class="text-center">Repairs</th><th>Latest status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $d): ?>
                <tr>
                    <td><a class="cell-title" href="<?= url('devices/' . $d['id']) ?>"><?= e($d['brand'] . ' ' . $d['model']) ?></a><div class="cell-sub"><?= e($d['operating_system'] ?: '') ?><?= $d['colour'] ? ' · ' . e($d['colour']) : '' ?></div></td>
                    <td><?= e($d['category']) ?></td>
                    <td class="mono text-sm"><?= e($d['imei'] ?: '') ?><?= $d['imei'] && $d['serial_number'] ? '<br>' : '' ?><?= e($d['serial_number'] ?: '') ?></td>
                    <td><a href="<?= url('customers/' . $d['customer_id']) ?>"><?= e($d['customer_name']) ?></a><div class="cell-sub"><?= e($d['customer_phone']) ?></div></td>
                    <td class="text-center"><?= (int) $d['job_count'] ?></td>
                    <td><?= $d['last_status'] ? status_badge($d['last_status']) : '<span class="muted">—</span>' ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('devices/' . $d['id']) ?>"><?= icon('eye') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
