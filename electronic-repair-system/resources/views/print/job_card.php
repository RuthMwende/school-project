<?php $j = $job; $docTitle = 'JOB CARD'; $docNumber = $j['reference']; $docDate = fmt_datetime($j['received_at']); ?>
<div class="document">
    <?php require VIEW_PATH . '/print/_header.php'; ?>
    <div class="doc-cols">
        <div class="doc-box">
            <h4>Customer</h4>
            <strong><?= e($j['customer_name']) ?></strong><br>
            <?= e($j['customer_phone']) ?><br>
            <span class="mono text-sm"><?= e($j['customer_code']) ?></span>
        </div>
        <div class="doc-box">
            <h4>Device</h4>
            <strong><?= e($j['category'] . ': ' . $j['brand'] . ' ' . $j['model']) ?></strong><br>
            <?php if ($j['imei']): ?>IMEI: <span class="mono"><?= e($j['imei']) ?></span><br><?php endif; ?>
            <?php if ($j['serial_number']): ?>S/N: <span class="mono"><?= e($j['serial_number']) ?></span><br><?php endif; ?>
            <?= e(trim(($j['colour'] ?? '') . ' ' . ($j['operating_system'] ?? ''))) ?>
        </div>
    </div>
    <table class="doc-table">
        <tbody>
            <tr><th style="width:30%">Reported fault</th><td><?= nl2br(e($j['reported_fault'])) ?></td></tr>
            <tr><th>Condition at intake</th><td><?= nl2br(e($j['device_condition'] ?: 'Not recorded')) ?></td></tr>
            <tr><th>Accessories received</th><td><?= e($j['accessories'] ?: 'None') ?></td></tr>
            <tr><th>Priority</th><td><?= e(ucfirst($j['priority'])) ?></td></tr>
            <tr><th>Estimated cost</th><td><?= $j['estimated_cost'] !== null ? money($j['estimated_cost']) . ' (subject to diagnosis)' : 'To be quoted after diagnosis' ?></td></tr>
            <tr><th>Expected completion</th><td><?= fmt_date($j['estimated_completion']) ?></td></tr>
            <tr><th>Received by</th><td><?= e($j['created_by_name']) ?></td></tr>
        </tbody>
    </table>
    <p class="text-sm"><strong>Terms:</strong> Please present this job card when collecting the device. A quotation will be given after diagnosis and no repair will be carried out without your approval.
        The shop is not responsible for data loss; please back up your data. <?= e(setting('receipt_footer')) ?></p>
    <div class="signature-row">
        <div>Customer signature</div>
        <div>For <?= e(setting('business_name')) ?></div>
    </div>
    <div class="doc-footer">Track this repair by quoting <strong class="mono"><?= e($j['reference']) ?></strong> · <?= e(setting('business_phone')) ?></div>
</div>
