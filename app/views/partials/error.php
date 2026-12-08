<?php
/** @var int $code @var string $message */
$home = PANEL === 'admin' ? 'admin/' : '';
?><!DOCTYPE html>
<html lang="<?= e(lang_code()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($code) ?> — <?= te('site.name') ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/icofont.min.css')) ?>">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
    <main class="card w-full max-w-md text-center">
        <div class="card-body">
            <img src="<?= e(asset('img/logo.png')) ?>" alt="" class="mx-auto mb-4 h-16 w-16">
            <p class="text-5xl font-semibold text-accent-600"><?= e(PANEL === 'admin' ? $code : bn_digits($code)) ?></p>
            <p class="mt-3 text-slate-700"><?= e($message) ?></p>
            <a href="<?= e(url($home)) ?>" class="btn-primary mt-6"><?= icon('home') ?><?= te('error.home') ?></a>
        </div>
    </main>
</body>
</html>
