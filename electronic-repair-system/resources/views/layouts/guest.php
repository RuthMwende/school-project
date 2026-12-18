<?php
/** Layout for pages shown before login (login, first-time setup, errors). */
$success = App\Core\Session::pullFlash('success');
$error = App\Core\Session::pullFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Welcome') . ' · ' . config('app')['name']) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<?php if ($success): ?><div class="toast-stack"><div class="toast toast-success"><?= icon('check-circle') ?><div><?= e($success) ?></div><button type="button"><?= icon('x', 'icon-sm') ?></button></div></div><?php endif; ?>
<?php if ($error): ?><div class="toast-stack"><div class="toast toast-error"><?= icon('alert') ?><div><?= e($error) ?></div><button type="button"><?= icon('x', 'icon-sm') ?></button></div></div><?php endif; ?>
<?= $content ?>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
