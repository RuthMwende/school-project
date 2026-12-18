<?php
$printReceipt = App\Core\Session::pullFlash('print_receipt');
$canPay = can('payments.record') && $editable && $inv['balance'] > 0;
?>
<div class="page-header">
    <div>
        <h1><span class="mono"><?= e($inv['invoice_number']) ?></span> <?= badge($inv['payment_status']) ?></h1>
        <p><?= e($inv['customer_name']) ?> · job <a class="mono" href="<?= url('repairs/' . $inv['job_id']) ?>"><?= e($inv['reference']) ?></a> <?= status_badge($inv['job_status']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="<?= url('invoices/' . $inv['id'] . '/print') ?>"><?= icon('printer') ?> Print invoice</a>
        <?php if (can('invoices.void') && $editable && (float) $inv['amount_paid'] == 0.0): ?>
            <button class="btn btn-light" type="button" data-modal-open="voidModal"><?= icon('x') ?> Void</button>
        <?php endif; ?>
        <?php if (can('collections.manage') && in_array($inv['job_status'], App\Models\RepairJob::COLLECTABLE, true)): ?>
            <a class="btn btn-success" href="<?= url('repairs/' . $inv['job_id'] . '/collect') ?>"><?= icon('check-circle') ?> Release device</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($printReceipt): ?>
    <div class="alert alert-success"><?= icon('check-circle') ?><div>Payment saved. <a href="<?= url('payments/' . (int) $printReceipt . '/receipt') ?>"><strong>Print the receipt</strong></a> for the customer.</div></div>
<?php endif; ?>
<?php if ($inv['is_void']): ?>
    <div class="alert alert-danger"><?= icon('x') ?><div>This invoice is <strong>void</strong>. Reason: <?= e($inv['void_reason']) ?></div></div>
<?php elseif ($inv['job_status'] === 'collected'): ?>
    <div class="alert alert-info"><?= icon('lock') ?><div>The device has been collected. This invoice is closed.</div></div>
<?php endif; ?>

<div class="grid grid-main">
    <div class="stack">
        <div class="card card-flush">
            <div class="card-header"><h2>Charges</h2>
                <?php if (can('invoices.manage') && $editable): ?><button class="btn btn-light btn-sm" type="button" data-modal-open="itemModal"><?= icon('plus') ?> Add charge</button><?php endif; ?>
            </div>
            <div class="card-body table-wrap">
                <table class="table table-responsive">
                    <thead><tr><th>Type</th><th>Description</th><th class="text-center">Qty</th><th class="text-right">Unit price</th><th class="text-right">Amount</th><th></th></tr></thead>
                    <tbody>
                    <?php if (!$items): ?><tr><td colspan="6" class="muted">No charges yet. Labour comes from the approved quotation; parts are added when issued from stock.</td></tr><?php endif; ?>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= e(ucfirst($it['item_type'])) ?></td>
                            <td><?= e($it['description']) ?><?= $it['sku'] ? '<div class="cell-sub mono">' . e($it['sku']) . '</div>' : '' ?></td>
                            <td class="text-center"><?= (int) $it['quantity'] ?></td>
                            <td class="text-right"><?= money($it['unit_price']) ?></td>
                            <td class="text-right"><?= money($it['quantity'] * $it['unit_price']) ?></td>
                            <td class="actions">
                                <?php if (can('invoices.manage') && $editable && !$it['repair_part_id']): ?>
                                    <form class="inline-form" method="post" action="<?= url('invoice-items/' . $it['id'] . '/delete') ?>" data-confirm="Remove this charge from the invoice?">
                                        <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit" title="Remove"><?= icon('trash') ?></button></form>
                                <?php elseif ($it['repair_part_id']): ?>
                                    <span class="text-xs muted" title="Part lines follow the parts issued to the job">auto</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-flush">
            <div class="card-header"><h2>Payments</h2></div>
            <div class="card-body table-wrap">
                <?php if (!$payments): ?><p class="muted" style="padding:1rem 1.15rem;margin:0">No payments yet.</p><?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Type</th><th class="text-right">Amount</th><th>Received by</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr class="<?= $p['is_reversed'] ? 'row-muted' : '' ?>">
                            <td class="mono"><?= e($p['receipt_number']) ?><?= $p['is_reversed'] ? ' ' . badge('reversed') : '' ?></td>
                            <td><?= fmt_datetime($p['paid_at']) ?></td>
                            <td><?= e(payment_method_label($p['method'])) ?><?= $p['transaction_ref'] ? '<div class="cell-sub mono">' . e($p['transaction_ref']) . '</div>' : '' ?></td>
                            <td><?= e(ucfirst($p['payment_type'])) ?></td>
                            <td class="text-right fw-600<?= $p['is_reversed'] ? ' strike' : '' ?>"><?= money($p['amount']) ?></td>
                            <td class="text-sm"><?= e($p['received_by_name']) ?>
                                <?php if ($p['is_reversed']): ?><div class="cell-sub text-danger">Reversed by <?= e($p['reversed_by_name']) ?>: <?= e($p['reversal_reason']) ?></div><?php endif; ?></td>
                            <td class="actions">
                                <?php if (!$p['is_reversed']): ?>
                                    <a class="btn btn-light btn-sm" href="<?= url('payments/' . $p['id'] . '/receipt') ?>" title="Print receipt"><?= icon('printer') ?></a>
                                    <?php if (can('payments.reverse') && $inv['job_status'] !== 'collected'): ?>
                                        <button class="btn btn-light btn-sm" type="button" data-modal-open="reverseModal<?= $p['id'] ?>" title="Reverse payment"><?= icon('rotate-ccw') ?></button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-header"><h2>Summary</h2></div>
            <div class="card-body">
                <div class="summary-box">
                    <div class="summary-row"><span>Labour</span><span><?= money($inv['labour_total']) ?></span></div>
                    <div class="summary-row"><span>Parts</span><span><?= money($inv['parts_total']) ?></span></div>
                    <div class="summary-row"><span>Other</span><span><?= money($inv['other_total']) ?></span></div>
                    <div class="summary-row"><span>Subtotal</span><span><?= money($inv['subtotal']) ?></span></div>
                    <div class="summary-row"><span>Discount<?= $inv['discount_reason'] ? ' <span class="text-xs muted">(' . e($inv['discount_reason']) . ')</span>' : '' ?></span><span>− <?= money($inv['discount_amount']) ?></span></div>
                    <div class="summary-row total"><span>Total</span><span><?= money($inv['total']) ?></span></div>
                    <div class="summary-row"><span>Paid</span><span class="text-success"><?= money($inv['amount_paid']) ?></span></div>
                    <div class="summary-row <?= $inv['balance'] > 0 ? 'balance' : '' ?>"><span>Balance</span><span><?= money($inv['balance']) ?></span></div>
                </div>
                <?php if (can('invoices.discount') && $editable): ?>
                    <details class="mt-2">
                        <summary class="text-sm">Set discount</summary>
                        <form method="post" action="<?= url('invoices/' . $inv['id'] . '/discount') ?>" class="mt-1">
                            <?= csrf_field() ?>
                            <div class="form-group mb-1"><label for="discount_amount">Discount amount</label><input class="form-control" id="discount_amount" name="discount_amount" type="number" min="0" step="0.01" value="<?= e($inv['discount_amount']) ?>" required></div>
                            <div class="form-group mb-1"><label for="discount_reason">Reason</label><input class="form-control<?= has_error('discount_reason') ?>" id="discount_reason" name="discount_reason" maxlength="255" value="<?= e($inv['discount_reason']) ?>"><?= field_error('discount_reason') ?></div>
                            <button class="btn btn-light btn-sm" type="submit">Save discount</button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canPay): ?>
        <div class="card" id="payment">
            <div class="card-header"><h2>Record payment</h2></div>
            <form class="card-body" method="post" action="<?= url('invoices/' . $inv['id'] . '/payments') ?>">
                <?= csrf_field() ?>
                <div class="form-group mb-2">
                    <label for="amount">Amount (<?= e(setting('currency', 'KES')) ?>) <span class="req">*</span></label>
                    <div class="input-group">
                        <input class="form-control<?= has_error('amount') ?>" id="amount" name="amount" type="number" min="1" step="0.01" max="<?= e($inv['balance']) ?>" required value="<?= e(old('amount')) ?>">
                        <button class="btn btn-light" type="button" data-fill-amount="amount" data-value="<?= e($inv['balance']) ?>">Full balance</button>
                    </div>
                    <?= field_error('amount') ?>
                </div>
                <div class="form-group mb-2">
                    <label for="method">Method <span class="req">*</span></label>
                    <select class="form-control" id="method" name="method" required data-payment-method>
                        <?php foreach (['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank_transfer' => 'Bank transfer'] as $k => $l): ?><option value="<?= $k ?>"<?= selected(old('method', 'cash'), $k) ?>><?= $l ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-2">
                    <label for="transaction_ref" data-payment-ref-label>Transaction reference</label>
                    <input class="form-control mono<?= has_error('transaction_ref') ?>" id="transaction_ref" name="transaction_ref" maxlength="50" value="<?= e(old('transaction_ref')) ?>" data-uppercase data-payment-ref>
                    <span class="help" data-payment-ref-help></span>
                    <?= field_error('transaction_ref') ?>
                </div>
                <div class="form-group mb-2"><label for="pay_notes">Notes</label><input class="form-control" id="pay_notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>"></div>
                <button class="btn btn-success btn-block" type="submit"><?= icon('check') ?> Record payment</button>
                <p class="help mt-1 mb-0">M-Pesa is paid to till <?= e(setting('mpesa_till') ?: '[not set]') ?> on the customer's phone; type in the code from the confirmation SMS. Payments cannot be edited or deleted.</p>
            </form>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><h2>Customer &amp; device</h2></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Customer</dt><dd><a href="<?= url('customers/' . $inv['customer_id']) ?>"><?= e($inv['customer_name']) ?></a><div class="cell-sub"><?= e($inv['customer_phone']) ?></div></dd>
                    <dt>Device</dt><dd><?= e($inv['category'] . ': ' . $inv['brand'] . ' ' . $inv['model']) ?></dd>
                    <dt>Issued</dt><dd><?= fmt_datetime($inv['issued_at']) ?> by <?= e($inv['created_by_name']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if (can('invoices.manage') && $editable): ?>
<div class="modal" id="itemModal" role="dialog" aria-modal="true">
    <form class="modal-dialog" method="post" action="<?= url('invoices/' . $inv['id'] . '/items') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h3>Add charge</h3><button type="button" class="btn btn-ghost btn-sm" data-modal-close><?= icon('x') ?></button></div>
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group"><label for="item_type">Type</label><select class="form-control" id="item_type" name="item_type"><option value="labour">Labour</option><option value="other">Other</option></select></div>
                <div class="form-group"><label for="item_qty">Quantity</label><input class="form-control" id="item_qty" name="quantity" type="number" min="1" value="1" required></div>
                <div class="form-group span-2"><label for="item_desc">Description</label><input class="form-control" id="item_desc" name="description" required minlength="3" maxlength="255"></div>
                <div class="form-group"><label for="item_price">Unit price</label><input class="form-control" id="item_price" name="unit_price" type="number" min="0" step="0.01" required></div>
            </div>
            <p class="help mt-2 mb-0">Spare parts are added automatically when issued to the job from stock.</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">Add</button></div>
    </form>
</div>
<?php endif; ?>

<?php if (can('invoices.void') && $editable): ?>
<div class="modal" id="voidModal" role="dialog" aria-modal="true">
    <form class="modal-dialog" method="post" action="<?= url('invoices/' . $inv['id'] . '/void') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h3>Void invoice</h3><button type="button" class="btn btn-ghost btn-sm" data-modal-close><?= icon('x') ?></button></div>
        <div class="modal-body"><p>A void invoice is kept for the record but no longer counts as owed.</p>
            <div class="form-group"><label for="void_reason">Reason <span class="req">*</span></label><input class="form-control" id="void_reason" name="void_reason" required minlength="5" maxlength="255"></div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-modal-close>Cancel</button><button class="btn btn-danger" type="submit">Void invoice</button></div>
    </form>
</div>
<?php endif; ?>

<?php foreach ($payments as $p): if ($p['is_reversed'] || !can('payments.reverse')) continue; ?>
<div class="modal" id="reverseModal<?= $p['id'] ?>" role="dialog" aria-modal="true">
    <form class="modal-dialog" method="post" action="<?= url('payments/' . $p['id'] . '/reverse') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h3>Reverse payment <?= e($p['receipt_number']) ?></h3><button type="button" class="btn btn-ghost btn-sm" data-modal-close><?= icon('x') ?></button></div>
        <div class="modal-body">
            <p><?= money($p['amount']) ?> (<?= e(payment_method_label($p['method'])) ?>) will no longer count towards this invoice. The record is kept and marked as reversed; this cannot be undone.</p>
            <div class="form-group"><label for="rev<?= $p['id'] ?>">Reason <span class="req">*</span></label><input class="form-control" id="rev<?= $p['id'] ?>" name="reason" required minlength="5" maxlength="255" placeholder="e.g. Recorded on the wrong invoice / M-Pesa code mistyped"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-modal-close>Cancel</button><button class="btn btn-danger" type="submit">Reverse payment</button></div>
    </form>
</div>
<?php endforeach; ?>
