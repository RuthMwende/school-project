<?php
$v = fn ($k) => old($k, $settings[$k]['setting_value'] ?? '');
$text = function (string $k, string $type = 'text', string $extra = '') use ($settings, $v) { ?>
    <div class="form-group">
        <label for="<?= $k ?>"><?= e($settings[$k]['label'] ?? $k) ?></label>
        <input class="form-control<?= has_error($k) ?>" id="<?= $k ?>" name="<?= $k ?>" type="<?= $type ?>" value="<?= e($v($k)) ?>" <?= $extra ?>>
        <?= field_error($k) ?>
    </div>
<?php };
?>
<div class="page-header"><div><h1>Settings</h1><p>Business details printed on documents, and how the workflow behaves.</p></div></div>

<div class="grid grid-main">
    <form class="card" method="post" action="<?= url('settings') ?>">
        <?= csrf_field() ?>
        <div class="card-header"><h2>Business &amp; workflow</h2></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="fieldset-title">Shown on job cards, quotations, invoices and receipts</div>
                <?php $text('business_name', 'text', 'required maxlength="100"'); ?>
                <?php $text('business_phone', 'text', 'required maxlength="40"'); ?>
                <?php $text('business_address', 'text', 'required maxlength="200"'); ?>
                <?php $text('business_email', 'email', 'maxlength="120"'); ?>
                <?php $text('kra_pin', 'text', 'maxlength="20"'); ?>
                <?php $text('mpesa_till', 'text', 'maxlength="20"'); ?>
                <div class="form-group span-2">
                    <label for="receipt_footer"><?= e($settings['receipt_footer']['label'] ?? 'Footer') ?></label>
                    <textarea class="form-control" id="receipt_footer" name="receipt_footer" maxlength="500" rows="2"><?= e($v('receipt_footer')) ?></textarea>
                </div>

                <div class="fieldset-title">Workflow</div>
                <?php $text('currency', 'text', 'required maxlength="5"'); ?>
                <?php $text('quotation_validity_days', 'number', 'required min="1" max="90"'); ?>
                <?php $text('default_warranty_days', 'number', 'required min="0" max="365"'); ?>
                <div></div>
                <div class="form-group">
                    <label for="require_part_approval">Technician part requests</label>
                    <select class="form-control" id="require_part_approval" name="require_part_approval">
                        <option value="1"<?= selected($v('require_part_approval'), '1') ?>>Need approval before stock is issued</option>
                        <option value="0"<?= selected($v('require_part_approval'), '0') ?>>Are issued immediately</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="require_full_payment">Before collection</label>
                    <select class="form-control" id="require_full_payment" name="require_full_payment">
                        <option value="1"<?= selected($v('require_full_payment'), '1') ?>>Full payment is required</option>
                        <option value="0"<?= selected($v('require_full_payment'), '0') ?>>A balance may remain (credit)</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Save settings</button></div>
    </form>

    <div class="stack">
        <div class="card" id="categories">
            <div class="card-header"><h2>Spare part categories</h2></div>
            <div class="card-body">
                <ul class="legend-list mb-2">
                    <?php foreach ($partCategories as $c): ?><li><span><?= e($c['name']) ?></span><span class="muted text-sm"><?= (int) $c['parts'] ?> part(s)</span></li><?php endforeach; ?>
                </ul>
                <form class="flex gap-1" method="post" action="<?= url('settings/part-categories') ?>">
                    <?= csrf_field() ?>
                    <input class="form-control" name="name" required minlength="2" maxlength="60" placeholder="New category" aria-label="New category">
                    <button class="btn btn-light" type="submit"><?= icon('plus') ?> Add</button>
                </form>
            </div>
        </div>

        <?php if (can('backup.run')): ?>
        <div class="card">
            <div class="card-header"><h2>Backup</h2></div>
            <div class="card-body">
                <p class="text-sm">Download a complete copy of the database (<?= number_format((int) $stats['jobs']) ?> repair jobs, <?= number_format((int) $stats['customers']) ?> customers, <?= number_format((int) $stats['payments']) ?> payments). Keep it somewhere safe, off this computer.</p>
                <form method="post" action="<?= url('settings/backup') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary btn-block" type="submit" data-no-disable><?= icon('download') ?> Download backup (.sql)</button>
                </form>
                <p class="help mt-1 mb-0">To restore: phpMyAdmin → create an empty database → Import → choose the file.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
