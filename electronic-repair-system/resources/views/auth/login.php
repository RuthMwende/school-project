<div class="auth-page">
    <section class="auth-hero">
        <div class="flex gap-1" style="color:#fff;font-weight:700;font-size:1.1rem">
            <span class="brand-mark"><?= icon('tool') ?></span> <?= e(config('app')['name']) ?>
        </div>
        <div>
            <h2>Every repair, every part and every shilling — tracked from intake to collection.</h2>
            <ul>
                <li><?= icon('smartphone') ?> Phones, tablets, laptops and desktops</li>
                <li><?= icon('activity') ?> Live repair status with full history</li>
                <li><?= icon('package') ?> Spare-parts stock updated automatically</li>
                <li><?= icon('credit-card') ?> Cash, M-Pesa and bank payments with receipts</li>
            </ul>
        </div>
        <small style="color:#8da0c8"><?= e(setting('business_name')) ?></small>
    </section>

    <section class="auth-form-wrap">
        <div class="auth-card">
            <h1>Sign in</h1>
            <p class="muted mb-3">Use the account given to you by the administrator.</p>
            <form method="post" action="<?= url('login') ?>" autocomplete="on">
                <?= csrf_field() ?>
                <div class="form-group mb-2">
                    <label for="username">Username</label>
                    <input class="form-control" id="username" name="username" value="<?= e(old('username')) ?>" required autofocus autocomplete="username" maxlength="50">
                </div>
                <div class="form-group mb-3">
                    <label for="password">Password</label>
                    <input class="form-control" id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('lock') ?> Log in</button>
            </form>
            <p class="text-xs muted mt-3 mb-0">Forgotten your password? Ask the administrator to reset it from <em>Users</em>.</p>
        </div>
    </section>
</div>
