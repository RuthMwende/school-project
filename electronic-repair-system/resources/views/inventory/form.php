<?php $p = $part ?? []; $editing = (bool) $part; ?>
<div class="page-header">
    <div><h1><?= $editing ? 'Edit spare part' : 'Add spare part' ?></h1>
        <p><?= $editing ? 'Stock quantity is changed through purchases or stock adjustments, not here.' : 'Register a part type. Enter the quantity you already have as opening stock.' ?></p></div>
</div>
<form class="card" method="post" action="<?= url($editing ? 'inventory/' . $p['id'] : 'inventory') ?>" style="max-width:900px">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label for="sku">SKU / part code <span class="req">*</span></label>
                <input class="form-control mono<?= has_error('sku') ?>" id="sku" name="sku" value="<?= e(old('sku', $p['sku'] ?? '')) ?>" required maxlength="40" pattern="[A-Za-z0-9_.\-]+" placeholder="e.g. SCR-SAM-A14" data-uppercase>
                <?= field_error('sku') ?>
            </div>
            <div class="form-group">
                <label for="category_id">Category <span class="req">*</span></label>
                <select class="form-control<?= has_error('category_id') ?>" id="category_id" name="category_id" required>
                    <option value="">Select</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected(old('category_id', $p['category_id'] ?? ''), $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                </select>
                <?= field_error('category_id') ?>
            </div>
            <div class="form-group span-2">
                <label for="name">Part name <span class="req">*</span></label>
                <input class="form-control<?= has_error('name') ?>" id="name" name="name" value="<?= e(old('name', $p['name'] ?? '')) ?>" required minlength="3" maxlength="120" placeholder="e.g. Samsung Galaxy A14 LCD + touch assembly">
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="brand">Brand</label>
                <input class="form-control" id="brand" name="brand" value="<?= e(old('brand', $p['brand'] ?? '')) ?>" maxlength="50">
            </div>
            <div class="form-group">
                <label for="compatible_models">Compatible models</label>
                <input class="form-control" id="compatible_models" name="compatible_models" value="<?= e(old('compatible_models', $p['compatible_models'] ?? '')) ?>" maxlength="255" placeholder="e.g. A14, A14 5G">
            </div>
            <div class="form-group span-2">
                <label for="description">Description</label>
                <input class="form-control" id="description" name="description" value="<?= e(old('description', $p['description'] ?? '')) ?>" maxlength="255">
            </div>
            <div class="form-group">
                <label for="purchase_price">Purchase (cost) price <span class="req">*</span></label>
                <input class="form-control<?= has_error('purchase_price') ?>" id="purchase_price" name="purchase_price" type="number" min="0" step="0.01" required value="<?= e(old('purchase_price', $p['purchase_price'] ?? '')) ?>">
                <?= field_error('purchase_price') ?>
            </div>
            <div class="form-group">
                <label for="selling_price">Selling price <span class="req">*</span></label>
                <input class="form-control<?= has_error('selling_price') ?>" id="selling_price" name="selling_price" type="number" min="0" step="0.01" required value="<?= e(old('selling_price', $p['selling_price'] ?? '')) ?>">
                <span class="help">Price charged to the customer when the part is used on a repair.</span>
                <?= field_error('selling_price') ?>
            </div>
            <div class="form-group">
                <label for="reorder_level">Minimum stock (re-order level) <span class="req">*</span></label>
                <input class="form-control<?= has_error('reorder_level') ?>" id="reorder_level" name="reorder_level" type="number" min="0" required value="<?= e(old('reorder_level', $p['reorder_level'] ?? '2')) ?>">
                <span class="help">A low-stock alert appears when stock falls to this level.</span>
                <?= field_error('reorder_level') ?>
            </div>
            <?php if (!$editing): ?>
            <div class="form-group">
                <label for="opening_stock">Opening stock</label>
                <input class="form-control<?= has_error('opening_stock') ?>" id="opening_stock" name="opening_stock" type="number" min="0" value="<?= e(old('opening_stock', '0')) ?>">
                <span class="help">Recorded as an "opening stock" movement.</span>
                <?= field_error('opening_stock') ?>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="default_supplier_id">Usual supplier</label>
                <select class="form-control" id="default_supplier_id" name="default_supplier_id">
                    <option value="">—</option>
                    <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"<?= selected(old('default_supplier_id', $p['default_supplier_id'] ?? ''), $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="justify-content:flex-end">
                <input type="hidden" name="is_active" value="0">
                <label class="check"><input type="checkbox" name="is_active" value="1"<?= checked(old('is_active', $p['is_active'] ?? 1)) ?>> Active (available for repairs)</label>
            </div>
        </div>
    </div>
    <div class="card-footer form-actions">
        <a class="btn btn-light" href="<?= url($editing ? 'inventory/' . $p['id'] : 'inventory') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editing ? 'Save changes' : 'Add spare part' ?></button>
    </div>
</form>
