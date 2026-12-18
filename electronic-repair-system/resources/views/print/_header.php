<?php /** Business header shared by all printed documents. $docTitle, $docNumber, $docDate */ ?>
<div class="doc-header">
    <div class="doc-biz">
        <strong><?= e(setting('business_name')) ?></strong>
        <div><?= e(setting('business_address')) ?></div>
        <div>Tel: <?= e(setting('business_phone')) ?><?= setting('business_email') ? ' · ' . e(setting('business_email')) : '' ?></div>
        <?php if (setting('kra_pin')): ?><div>KRA PIN: <?= e(setting('kra_pin')) ?></div><?php endif; ?>
    </div>
    <div class="doc-meta">
        <h1><?= e($docTitle) ?></h1>
        <div class="mono fw-600"><?= e($docNumber) ?></div>
        <div><?= e($docDate) ?></div>
    </div>
</div>
