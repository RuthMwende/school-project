<div class="page-header">
    <div><h1>Quotations</h1><p>Prices offered to customers after diagnosis, and their answers.</p></div>
</div>
<div class="tabs">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'expired' => 'Expired', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $l): ?>
        <a class="<?= query('status') === $k ? 'active' : '' ?>" href="<?= url('quotations', ['status' => $k, 'q' => query('q')]) ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('quotations') ?>">
        <input type="hidden" name="status" value="<?= e(query('status')) ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Quotation no., job no., customer or phone"></div>
        <button class="btn btn-light" type="submit"><?= icon('search') ?> Search</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?>
            <div class="empty"><?= icon('file-text') ?><p class="mb-0">No quotations found.</p></div>
        <?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Quotation</th><th>Repair job</th><th>Customer</th><th>Device</th><th class="text-right">Total</th><th>Valid until</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $q): $expired = $q['status'] === 'pending' && $q['valid_until'] < date('Y-m-d'); ?>
                <tr class="<?= $expired ? 'row-warning' : '' ?>">
                    <td><a class="mono cell-title" href="<?= url('quotations/' . $q['id']) ?>"><?= e($q['quotation_number']) ?></a><div class="cell-sub"><?= fmt_date($q['issued_at']) ?></div></td>
                    <td><a class="mono" href="<?= url('repairs/' . $q['job_id']) ?>"><?= e($q['reference']) ?></a></td>
                    <td><?= e($q['customer_name']) ?><div class="cell-sub"><?= e($q['customer_phone']) ?></div></td>
                    <td><?= e($q['brand'] . ' ' . $q['model']) ?></td>
                    <td class="text-right fw-600"><?= money($q['total']) ?></td>
                    <td class="<?= $expired ? 'text-danger' : '' ?>"><?= fmt_date($q['valid_until']) ?><?= $expired ? '<div class="cell-sub text-danger">Expired</div>' : '' ?></td>
                    <td><?= badge($q['status']) ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('quotations/' . $q['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
