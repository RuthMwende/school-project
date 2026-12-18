<?php $docTitle = 'QUOTATION'; $docNumber = $q['quotation_number']; $docDate = 'Date: ' . fmt_date($q['issued_at']); ?>
<div class="document">
    <?php require VIEW_PATH . '/print/_header.php'; ?>
    <div class="doc-cols">
        <div class="doc-box">
            <h4>Prepared for</h4>
            <strong><?= e($q['customer_name']) ?></strong><br><?= e($q['customer_phone']) ?><?= $q['customer_email'] ? '<br>' . e($q['customer_email']) : '' ?>
        </div>
        <div class="doc-box">
            <h4>Device &amp; job</h4>
            <strong><?= e($q['category'] . ': ' . $q['brand'] . ' ' . $q['model']) ?></strong><br>
            <?php if ($q['imei']): ?>IMEI <span class="mono"><?= e($q['imei']) ?></span><br><?php endif; ?>
            Job <span class="mono"><?= e($q['reference']) ?></span>
        </div>
    </div>
    <p><strong>Proposed work:</strong> <?= nl2br(e($q['description'])) ?></p>
    <table class="doc-table">
        <thead><tr><th>Description</th><th style="width:60px">Qty</th><th style="width:120px" class="text-right">Unit price</th><th style="width:120px" class="text-right">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr><td><?= e($it['description']) ?></td><td><?= (int) $it['quantity'] ?></td><td class="text-right"><?= money($it['unit_price'], false) ?></td><td class="text-right"><?= money($it['quantity'] * $it['unit_price'], false) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="doc-totals summary-box">
        <div class="summary-row"><span>Labour</span><span><?= money($q['labour_total']) ?></span></div>
        <div class="summary-row"><span>Parts</span><span><?= money($q['parts_total']) ?></span></div>
        <?php if ((float) $q['other_total']): ?><div class="summary-row"><span>Other</span><span><?= money($q['other_total']) ?></span></div><?php endif; ?>
        <div class="summary-row total"><span>TOTAL</span><span><?= money($q['total']) ?></span></div>
    </div>
    <p class="mt-2 text-sm">This quotation is valid until <strong><?= fmt_date($q['valid_until']) ?></strong>. Work starts only after your approval.
        Status: <strong><?= e(ucfirst($q['status'])) ?></strong>. Warranty on repairs: <?= (int) setting('default_warranty_days', '30') ?> days (parts and labour, excluding physical or liquid damage).</p>
    <div class="signature-row"><div>Customer approval (signature &amp; date)</div><div>Prepared by <?= e($q['issued_by_name']) ?></div></div>
    <div class="doc-footer"><?= e(setting('receipt_footer')) ?></div>
</div>
