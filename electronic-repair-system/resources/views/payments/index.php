<?php $totals = array_column($byMethod, null, 'method'); $grand = array_sum(array_column($byMethod, 'total')); ?>
<div class="page-header">
    <div><h1>Payments</h1><p><?= fmt_date($from) ?> – <?= fmt_date($to) ?>. Reversed payments are listed but not counted.</p></div>
</div>
<div class="stat-grid">
    <div class="stat"><span class="stat-icon tone-green"><?= icon('dollar') ?></span><div><div class="stat-value"><?= money($grand) ?></div><div class="stat-label">Total received</div></div></div>
    <?php foreach (['cash' => ['Cash', 'tone-slate'], 'mpesa' => ['M-Pesa', 'tone-teal'], 'bank_transfer' => ['Bank transfer', 'tone-blue']] as $k => [$l, $tone]): ?>
        <div class="stat"><span class="stat-icon <?= $tone ?>"><?= icon('credit-card') ?></span><div><div class="stat-value"><?= money($totals[$k]['total'] ?? 0) ?></div><div class="stat-label"><?= $l ?> · <?= (int) ($totals[$k]['n'] ?? 0) ?> payment(s)</div></div></div>
    <?php endforeach; ?>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('payments') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Receipt, M-Pesa code, invoice, job or customer"></div>
        <div class="form-group"><label for="method">Method</label>
            <select class="form-control" id="method" name="method"><option value="">All</option>
                <?php foreach (['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank_transfer' => 'Bank transfer'] as $k => $l): ?><option value="<?= $k ?>"<?= selected(query('method'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>"></div>
        <div class="form-group"><label for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>"></div>
        <label class="check" style="align-self:center"><input type="checkbox" name="reversed" value="1"<?= checked(query('reversed') === '1') ?>> Reversed only</label>
        <button class="btn btn-light" type="submit"><?= icon('filter') ?> Filter</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?><div class="empty"><?= icon('credit-card') ?><p class="mb-0">No payments in this period.</p></div><?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Receipt</th><th>Date</th><th>Customer</th><th>Invoice / job</th><th>Method</th><th class="text-right">Amount</th><th>Received by</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $p): ?>
                <tr class="<?= $p['is_reversed'] ? 'row-muted' : '' ?>">
                    <td class="mono"><?= e($p['receipt_number']) ?><?= $p['is_reversed'] ? ' ' . badge('reversed') : '' ?></td>
                    <td class="nowrap"><?= fmt_datetime($p['paid_at']) ?></td>
                    <td><?= e($p['customer_name']) ?></td>
                    <td><a class="mono" href="<?= url('invoices/' . $p['invoice_id']) ?>"><?= e($p['invoice_number']) ?></a><div class="cell-sub mono"><?= e($p['reference']) ?></div></td>
                    <td><?= e(payment_method_label($p['method'])) ?><?= $p['transaction_ref'] ? '<div class="cell-sub mono">' . e($p['transaction_ref']) . '</div>' : '' ?></td>
                    <td class="text-right fw-600<?= $p['is_reversed'] ? ' strike' : '' ?>"><?= money($p['amount']) ?></td>
                    <td class="text-sm"><?= e($p['received_by_name']) ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('payments/' . $p['id'] . '/receipt') ?>" title="Receipt"><?= icon('printer') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
