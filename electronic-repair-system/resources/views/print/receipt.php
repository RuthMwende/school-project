<?php $docTitle = $p['is_reversed'] ? 'RECEIPT (REVERSED)' : 'PAYMENT RECEIPT'; $docNumber = $p['receipt_number']; $docDate = fmt_datetime($p['paid_at']); ?>
<div class="document document-narrow">
    <?php require VIEW_PATH . '/print/_header.php'; ?>
    <table class="doc-table">
        <tbody>
            <tr><th style="width:42%">Received from</th><td><?= e($p['customer_name']) ?> (<?= e($p['customer_phone']) ?>)</td></tr>
            <tr><th>Amount</th><td><strong style="font-size:1.15rem"><?= money($p['amount']) ?></strong></td></tr>
            <tr><th>Payment method</th><td><?= e(payment_method_label($p['method'])) ?></td></tr>
            <?php if ($p['transaction_ref']): ?><tr><th><?= $p['method'] === 'mpesa' ? 'M-Pesa code' : 'Reference' ?></th><td class="mono"><?= e($p['transaction_ref']) ?></td></tr><?php endif; ?>
            <tr><th>Payment type</th><td><?= e(ucfirst($p['payment_type'])) ?> payment</td></tr>
            <tr><th>For</th><td>Invoice <span class="mono"><?= e($p['invoice_number']) ?></span>, repair <span class="mono"><?= e($p['reference']) ?></span></td></tr>
            <tr><th>Invoice total</th><td><?= money($t['total']) ?></td></tr>
            <tr><th>Paid to date (incl. this)</th><td><?= money($paidUpTo) ?></td></tr>
            <tr><th>Balance after this payment</th><td><strong><?= money(max(0, (float) $t['total'] - $paidUpTo)) ?></strong></td></tr>
            <tr><th>Received by</th><td><?= e($p['received_by_name']) ?></td></tr>
        </tbody>
    </table>
    <?php if ($p['is_reversed']): ?><p class="text-danger"><strong>This payment was reversed on <?= fmt_datetime($p['reversed_at']) ?>.</strong> Reason: <?= e($p['reversal_reason']) ?></p><?php endif; ?>
    <div class="doc-footer"><?= e(setting('receipt_footer')) ?></div>
</div>
