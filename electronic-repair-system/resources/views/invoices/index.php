<div class="page-header">
    <div><h1>Invoices</h1><p>One invoice per repair job. Totals and balances are calculated from the invoice lines and payments.</p></div>
    <div class="page-actions"><?php if (can('payments.view')): ?><a class="btn btn-light" href="<?= url('payments') ?>"><?= icon('credit-card') ?> Payments</a><?php endif; ?></div>
</div>
<div class="tabs">
    <?php foreach (['' => 'All', 'outstanding' => 'Outstanding', 'unpaid' => 'Unpaid', 'partially_paid' => 'Partially paid', 'paid' => 'Paid', 'void' => 'Void'] as $k => $l): ?>
        <a class="<?= query('status') === $k ? 'active' : '' ?>" href="<?= url('invoices', ['status' => $k, 'q' => query('q')]) ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>
<div class="stat-grid">
    <div class="stat"><span class="stat-icon tone-blue"><?= icon('clipboard') ?></span><div><div class="stat-value"><?= money($sum['total']) ?></div><div class="stat-label">Invoiced (filtered)</div></div></div>
    <div class="stat"><span class="stat-icon tone-green"><?= icon('check-circle') ?></span><div><div class="stat-value"><?= money($sum['paid']) ?></div><div class="stat-label">Paid</div></div></div>
    <div class="stat"><span class="stat-icon tone-red"><?= icon('alert') ?></span><div><div class="stat-value"><?= money($sum['balance']) ?></div><div class="stat-label">Outstanding</div></div></div>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('invoices') ?>">
        <input type="hidden" name="status" value="<?= e(query('status')) ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Invoice no., job no., customer or phone"></div>
        <div class="form-group"><label for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e(query('from')) ?>"></div>
        <div class="form-group"><label for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e(query('to')) ?>"></div>
        <button class="btn btn-light" type="submit"><?= icon('filter') ?> Filter</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?><div class="empty"><?= icon('clipboard') ?><p class="mb-0">No invoices found.</p></div><?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Invoice</th><th>Customer</th><th>Repair job</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $i): ?>
                <tr class="<?= $i['is_void'] ? 'row-muted' : '' ?>">
                    <td><a class="mono cell-title" href="<?= url('invoices/' . $i['id']) ?>"><?= e($i['invoice_number']) ?></a><div class="cell-sub"><?= fmt_date($i['issued_at']) ?></div></td>
                    <td><?= e($i['customer_name']) ?><div class="cell-sub"><?= e($i['customer_phone']) ?></div></td>
                    <td><a class="mono" href="<?= url('repairs/' . $i['job_id']) ?>"><?= e($i['reference']) ?></a><div class="cell-sub"><?= e($i['brand'] . ' ' . $i['model']) ?></div></td>
                    <td class="text-right"><?= money($i['total']) ?></td>
                    <td class="text-right text-success"><?= money($i['amount_paid']) ?></td>
                    <td class="text-right fw-600 <?= $i['balance'] > 0 && !$i['is_void'] ? 'text-danger' : '' ?>"><?= money($i['balance']) ?></td>
                    <td><?= badge($i['payment_status']) ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('invoices/' . $i['id']) ?>"><?= icon('eye') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
