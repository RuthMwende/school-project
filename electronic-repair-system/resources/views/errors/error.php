<?php
$titles = [403 => 'Access denied', 404 => 'Not found', 405 => 'Not allowed', 400 => 'Form expired', 500 => 'Something went wrong'];
$title = $titles[$status] ?? 'Error';
?>
<div class="<?= auth() ? '' : 'setup-wrap' ?>">
    <div class="card" style="max-width:640px;margin:2rem auto;">
        <div class="card-body text-center" style="padding:2.5rem 1.5rem">
            <div class="stat-icon <?= $status === 403 ? 'tone-amber' : ($status >= 500 ? 'tone-red' : 'tone-slate') ?>" style="margin:0 auto 1rem;width:56px;height:56px">
                <?= icon($status === 403 ? 'lock' : 'alert', 'icon-lg') ?>
            </div>
            <h1><?= e($status . ' · ' . $title) ?></h1>
            <p class="muted"><?= e($message) ?></p>
            <div class="flex gap-1" style="justify-content:center">
                <a class="btn btn-light" href="javascript:history.back()"><?= icon('arrow-left') ?> Go back</a>
                <a class="btn btn-primary" href="<?= url(auth() ? 'dashboard' : 'login') ?>"><?= auth() ? 'Dashboard' : 'Log in' ?></a>
            </div>
        </div>
    </div>
    <?php if (!empty($detail)): ?>
        <div class="card" style="max-width:960px;margin:0 auto 2rem;">
            <div class="card-header"><h3>Debug details (APP_DEBUG=true)</h3></div>
            <div class="card-body"><pre class="debug"><?= e($detail) ?></pre></div>
        </div>
    <?php endif; ?>
</div>
