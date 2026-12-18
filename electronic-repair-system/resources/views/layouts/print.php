<?php /** Layout for printable documents: job card, quotation, invoice, receipt. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Document') ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="print-page">
<div class="print-toolbar">
    <a class="btn btn-light" href="<?= e($backUrl ?? url('dashboard')) ?>"><?= icon('arrow-left') ?> Back</a>
    <button type="button" class="btn btn-primary" data-print><?= icon('printer') ?> Print</button>
</div>
<?= $content ?>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($_GET['autoprint'])): ?><script>window.addEventListener('load', () => window.print());</script><?php endif; ?>
</body>
</html>
