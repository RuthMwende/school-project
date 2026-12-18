<?php $docTitle = $inv['is_void'] ? 'INVOICE (VOID)' : 'INVOICE'; $docNumber = $inv['invoice_number']; $docDate = 'Date: ' . fmt_date($inv['issued_at']); ?>
<div class="document">
    <?php require VIEW_PATH . '/print/_header.php'; ?>
    <div class="doc-cols">
        <div class="doc-box"><h4>Bill to</h4><strong><?= e($inv['customer_name']) ?></strong><br><?= e($inv['customer_phone']) ?><?= $inv['customer_email'] ? '<br>' . e($inv['customer_email']) : '' ?><br><span class="mono text-sm"><?= e($inv['customer_code']) ?></span></div>
        <div class="doc-box"><h4>Repair</h4>Job <strong class="mono"><?= e($inv['reference']) ?></strong><br><?= e($inv['category'] . ': ' . $inv['brand'] . ' ' . $inv['model']) ?><br>
            <?php if ($inv['imei']): ?>IMEI <span class="mono"><?= e($inv['imei']) ?></span><?php elseif ($inv['serial_number']): ?>S/N <span class="mono"><?= e($inv['serial_number']) ?></span><?php endif; ?></div>
    </div>
    <table class="doc-table">
        <thead><tr><th>Description</th><th style="width:60px">Qty</th><th style="width:120px" class="text-right">Unit price</th><th style="width:120px" class="text-right">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr><td><?= e($it['description']) ?></td><td><?= (int) $it['quantity'] ?></td><td class="text-right"><?= money($it['unit_price'], false) ?></td><td class="text-right"><?= money($it['quantity'] * $it['unit_price'], false) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="doc-totals summary-box">
        <div class="summary-row"><span>Subtotal</span><span><?= money($inv['subtotal']) ?></span></div>
        <?php if ((float) $inv['discount_amount']): ?><div class="summary-row"><span>Discount</span><span>− <?= money($inv['discount_amount']) ?></span></div><?php endif; ?>
        <div class="summary-row total"><span>TOTAL</span><span><?= money($inv['total']) ?></span></div>
        <?php foreach ($payments as $p): ?>
            <div class="summary-row text-sm"><span><?= fmt_date($p['paid_at']) ?> · <?= e(payment_method_label($p['method'])) ?> <?= e($p['receipt_number']) ?></span><span>− <?= money($p['amount']) ?></span></div>
        <?php endforeach; ?>
        <div class="summary-row total"><span>BALANCE DUE</span><span><?= money($inv['balance']) ?></span></div>
    </div>
    <p class="mt-2 text-sm">
        <?php if (setting('mpesa_till')): ?>Pay via M-Pesa till number <strong><?= e(setting('mpesa_till')) ?></strong>. <?php endif; ?>
        Warranty: <?= (int) setting('default_warranty_days', '30') ?> days on the work done, excluding physical or liquid damage.
        <?= e(setting('receipt_footer')) ?>
    </p>
    <div class="doc-footer">Served by <?= e($inv['created_by_name']) ?> · Printed <?= fmt_datetime(date('Y-m-d H:i:s')) ?></div>
</div>
