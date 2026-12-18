<div class="document document-wide">
    <div class="doc-header">
        <div class="doc-biz"><strong><?= e(setting('business_name')) ?></strong><div><?= e(setting('business_address')) ?></div><div>Tel: <?= e(setting('business_phone')) ?></div></div>
        <div class="doc-meta"><h1 style="font-size:1.15rem"><?= e($r['title']) ?></h1><div><?= e($r['period']) ?></div><div class="text-sm">Printed <?= fmt_datetime(date('Y-m-d H:i:s')) ?> by <?= e(auth()['full_name'] ?? '') ?></div></div>
    </div>
    <?php if ($r['note']): ?><p class="text-sm muted"><?= e($r['note']) ?></p><?php endif; ?>
    <?php require VIEW_PATH . '/reports/_table.php'; ?>
</div>
