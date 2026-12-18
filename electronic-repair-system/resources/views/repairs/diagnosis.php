<div class="page-header">
    <div><h1>Record diagnosis · <span class="mono"><?= e($job['reference']) ?></span></h1>
        <p><?= e($job['category'] . ': ' . $job['brand'] . ' ' . $job['model']) ?> · <?= status_badge($job['status']) ?></p></div>
</div>

<div class="grid grid-main">
    <form class="card" method="post" action="<?= url('repairs/' . $job['id'] . '/diagnosis') ?>">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="alert alert-info"><?= icon('info') ?><div><strong>Customer reported:</strong> <?= e($job['reported_fault']) ?></div></div>
            <div class="form-grid">
                <div class="form-group span-all">
                    <label for="identified_fault">Identified fault <span class="req">*</span></label>
                    <input class="form-control<?= has_error('identified_fault') ?>" id="identified_fault" name="identified_fault" value="<?= e(old('identified_fault')) ?>" required minlength="3" maxlength="255" placeholder="e.g. Broken LCD and digitizer; charging IC OK" autofocus>
                    <?= field_error('identified_fault') ?>
                </div>
                <div class="form-group span-all">
                    <label for="findings">Diagnostic findings <span class="req">*</span></label>
                    <textarea class="form-control<?= has_error('findings') ?>" id="findings" name="findings" required minlength="5" maxlength="4000" rows="4" placeholder="Tests performed and results"><?= e(old('findings')) ?></textarea>
                    <?= field_error('findings') ?>
                </div>
                <div class="form-group span-all">
                    <label for="recommended_repairs">Recommended repairs</label>
                    <textarea class="form-control" id="recommended_repairs" name="recommended_repairs" maxlength="4000" placeholder="What should be done"><?= e(old('recommended_repairs')) ?></textarea>
                </div>
                <div class="form-group span-all">
                    <label for="required_parts">Required spare parts</label>
                    <input class="form-control" id="required_parts" name="required_parts" value="<?= e(old('required_parts')) ?>" maxlength="2000" placeholder="e.g. 1 x Samsung A14 display assembly">
                    <span class="help">Parts are actually taken from stock on the job page (Parts used &rarr; Request part).</span>
                </div>
                <div class="form-group">
                    <label for="labour_cost">Labour cost (<?= e(setting('currency', 'KES')) ?>) <span class="req">*</span></label>
                    <input class="form-control<?= has_error('labour_cost') ?>" id="labour_cost" name="labour_cost" type="number" min="0" step="0.01" required value="<?= e(old('labour_cost', '0')) ?>">
                    <?= field_error('labour_cost') ?>
                </div>
                <div class="form-group">
                    <label for="estimated_parts_cost">Estimated parts cost (<?= e(setting('currency', 'KES')) ?>) <span class="req">*</span></label>
                    <input class="form-control<?= has_error('estimated_parts_cost') ?>" id="estimated_parts_cost" name="estimated_parts_cost" type="number" min="0" step="0.01" required value="<?= e(old('estimated_parts_cost', '0')) ?>">
                    <?= field_error('estimated_parts_cost') ?>
                </div>
            </div>
        </div>
        <div class="card-footer form-actions">
            <a class="btn btn-light" href="<?= url('repairs/' . $job['id']) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save diagnosis</button>
        </div>
    </form>

    <div class="card">
        <div class="card-header"><h2>Intake details</h2></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Condition</dt><dd><?= nl2br(e($job['device_condition'] ?: '—')) ?></dd>
                <dt>Accessories</dt><dd><?= e($job['accessories'] ?: '—') ?></dd>
                <dt>Counter check</dt><dd><?= e($job['initial_diagnosis'] ?: '—') ?></dd>
                <dt>OS</dt><dd><?= e($job['operating_system'] ?: '—') ?></dd>
            </dl>
            <?php if ($previous): ?>
                <h3 class="mt-3">Previous diagnoses</h3>
                <?php foreach ($previous as $p): ?>
                    <div class="note"><div class="note-meta"><?= fmt_datetime($p['diagnosed_at']) ?> · <?= e($p['recorded_by_name']) ?></div><strong><?= e($p['identified_fault']) ?></strong><div class="text-sm"><?= nl2br(e($p['findings'])) ?></div></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
