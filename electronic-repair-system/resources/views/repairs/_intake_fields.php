<?php
/** Shared intake fields for "New repair job" and "Edit intake details". $j = existing job or [] */
$j = $j ?? [];
?>
<div class="fieldset-title">Fault &amp; condition at intake</div>
<div class="form-group span-all">
    <label for="reported_fault">Problem reported by the customer <span class="req">*</span></label>
    <textarea class="form-control<?= has_error('reported_fault') ?>" id="reported_fault" name="reported_fault" required minlength="5" maxlength="2000" placeholder="In the customer's words, e.g. &quot;Screen cracked after a fall, touch not working at the bottom&quot;"><?= e(old('reported_fault', $j['reported_fault'] ?? '')) ?></textarea>
    <?= field_error('reported_fault') ?>
</div>
<div class="form-group">
    <label for="device_condition">Physical condition</label>
    <textarea class="form-control<?= has_error('device_condition') ?>" id="device_condition" name="device_condition" maxlength="2000" placeholder="Scratches, dents, cracked back, missing screws, water marks…"><?= e(old('device_condition', $j['device_condition'] ?? '')) ?></textarea>
    <span class="help">Protects the shop in case of disputes at collection.</span>
    <?= field_error('device_condition') ?>
</div>
<div class="form-group">
    <label for="accessories">Accessories received</label>
    <textarea class="form-control<?= has_error('accessories') ?>" id="accessories" name="accessories" maxlength="255" placeholder="Charger, SIM card, memory card, case, bag… or &quot;None&quot;"><?= e(old('accessories', $j['accessories'] ?? '')) ?></textarea>
    <?= field_error('accessories') ?>
</div>
<div class="form-group span-all">
    <label for="initial_diagnosis">Initial check at the counter</label>
    <input class="form-control<?= has_error('initial_diagnosis') ?>" id="initial_diagnosis" name="initial_diagnosis" value="<?= e(old('initial_diagnosis', $j['initial_diagnosis'] ?? '')) ?>" maxlength="2000" placeholder="e.g. Powers on, display black; customer says it was dropped">
    <?= field_error('initial_diagnosis') ?>
</div>
<div class="fieldset-title">Priority &amp; estimates</div>
<div class="form-group">
    <label for="priority">Priority <span class="req">*</span></label>
    <select class="form-control" id="priority" name="priority" required>
        <?php foreach (['normal' => 'Normal', 'low' => 'Low', 'high' => 'High', 'urgent' => 'Urgent (express service)'] as $v => $l): ?>
            <option value="<?= $v ?>"<?= selected(old('priority', $j['priority'] ?? 'normal'), $v) ?>><?= $l ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="estimated_cost">Rough estimate given (<?= e(setting('currency', 'KES')) ?>)</label>
    <input class="form-control<?= has_error('estimated_cost') ?>" id="estimated_cost" name="estimated_cost" type="number" min="0" step="0.01" value="<?= e(old('estimated_cost', $j['estimated_cost'] ?? '')) ?>">
    <span class="help">Optional. The binding price is the quotation after diagnosis.</span>
    <?= field_error('estimated_cost') ?>
</div>
<div class="form-group">
    <label for="estimated_completion">Promised completion date</label>
    <input class="form-control<?= has_error('estimated_completion') ?>" id="estimated_completion" name="estimated_completion" type="date" <?= $j ? '' : 'min="' . date('Y-m-d') . '"' ?> value="<?= e(old('estimated_completion', $j['estimated_completion'] ?? '')) ?>">
    <?= field_error('estimated_completion') ?>
</div>
