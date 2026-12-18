<div class="setup-wrap">
    <div class="flex gap-1 mb-2" style="font-weight:700;font-size:1.15rem">
        <span class="brand-mark"><?= icon('tool') ?></span> <?= e(config('app')['name']) ?> — first-time setup
    </div>

    <?php if ($state === 'no_connection'): ?>
        <div class="card">
            <div class="card-header"><h2>Step 1 · Connect to the database</h2></div>
            <div class="card-body">
                <div class="alert alert-danger"><?= icon('alert') ?><div>The system cannot connect to MySQL with the settings in the <code>.env</code> file.</div></div>
                <ol>
                    <li>Start <strong>Apache</strong> and <strong>MySQL</strong> in the XAMPP Control Panel.</li>
                    <li>In phpMyAdmin create a database named <code><?= e($db['database']) ?></code> (collation <code>utf8mb4_unicode_ci</code>).</li>
                    <li>Copy <code>.env.example</code> to <code>.env</code> and set <code>DB_USERNAME</code> / <code>DB_PASSWORD</code> (XAMPP default: <code>root</code> with an empty password).</li>
                    <li>Reload this page.</li>
                </ol>
                <p class="text-sm muted mb-0">Currently trying: <code><?= e($db['username']) ?>@<?= e($db['host']) ?>:<?= e($db['port']) ?>/<?= e($db['database']) ?></code></p>
                <?php if ($dbError): ?><pre class="debug mt-2"><?= e($dbError) ?></pre><?php endif; ?>
            </div>
        </div>

    <?php elseif ($state === 'no_tables'): ?>
        <div class="card">
            <div class="card-header"><h2>Step 2 · Install the database tables</h2></div>
            <div class="card-body">
                <p>Connected to <code><?= e($db['database']) ?></code>, but the tables do not exist yet. This will run <code>database/schema.sql</code> and <code>database/seed.sql</code>.</p>
                <p class="text-sm muted">You can also import both files manually in phpMyAdmin (Import tab), in that order.</p>
                <form method="post" action="<?= url('setup/install') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit"><?= icon('database') ?> Install tables</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <div class="card">
            <div class="card-header"><h2>Step 3 · Create the administrator account</h2></div>
            <form method="post" action="<?= url('setup') ?>" class="card-body">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group span-2">
                        <label for="business_name">Business name <span class="req">*</span></label>
                        <input class="form-control<?= has_error('business_name') ?>" id="business_name" name="business_name" value="<?= e(old('business_name')) ?>" required maxlength="100" placeholder="e.g. the repair shop's trading name">
                        <?= field_error('business_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Your full name <span class="req">*</span></label>
                        <input class="form-control<?= has_error('full_name') ?>" id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" required maxlength="100">
                        <?= field_error('full_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="username">Username <span class="req">*</span></label>
                        <input class="form-control<?= has_error('username') ?>" id="username" name="username" value="<?= e(old('username')) ?>" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]+">
                        <?= field_error('username') ?>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input class="form-control<?= has_error('email') ?>" id="email" type="email" name="email" value="<?= e(old('email')) ?>" maxlength="120">
                        <?= field_error('email') ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input class="form-control<?= has_error('phone') ?>" id="phone" name="phone" value="<?= e(old('phone')) ?>" data-phone maxlength="15">
                        <?= field_error('phone') ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Password <span class="req">*</span></label>
                        <input class="form-control<?= has_error('password') ?>" id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
                        <span class="help">At least 8 characters with letters and numbers.</span>
                        <?= field_error('password') ?>
                    </div>
                    <div class="form-group">
                        <label for="password_confirmation">Confirm password <span class="req">*</span></label>
                        <input class="form-control<?= has_error('password_confirmation') ?>" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                        <?= field_error('password_confirmation') ?>
                    </div>
                    <div class="span-all">
                        <label class="check"><input type="checkbox" name="demo_data" value="1"<?= checked(old('demo_data')) ?>> Load demonstration data</label>
                        <p class="help mt-1 mb-0">Adds sample staff, customers, devices, spare parts and repair jobs so the system can be demonstrated immediately.
                            Demo staff accounts (<code>reception</code>, <code>tech.james</code>, <code>tech.amina</code>) use the same password you type above.
                            Do <strong>not</strong> tick this for a real installation.</p>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit"><?= icon('check') ?> Complete setup</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>
