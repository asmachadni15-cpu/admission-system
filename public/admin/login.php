<?php
declare(strict_types=1);

const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';

if (current_admin() !== null) {
    redirect('admin/');
}

if (is_post()) {
    csrf_guard();
    // The password is read untrimmed: spaces can be part of it.
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $result = admin_login(post('username'), $password);
    if ($result === true) {
        redirect('admin/');
    }
    flash('error', t('auth.' . $result));
    flash_old(['username' => post('username')]);
    redirect('admin/login.php');
}

form_ctx(['username' => old('username')]);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= te('login.title') ?> — <?= te('site.name') ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/icofont.min.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
<main class="w-full max-w-sm">
    <?php render('partials/flash'); ?>
    <div class="card">
        <div class="card-body">
            <div class="mb-5 text-center">
                <img src="<?= e(asset('img/logo.png')) ?>" alt="" class="mx-auto mb-3 h-16 w-16">
                <h1 class="text-lg font-semibold text-ink-700"><?= te('login.title') ?></h1>
                <p class="text-sm text-slate-500"><?= te('site.name') ?></p>
            </div>
            <form method="post" action="<?= e(url('admin/login.php')) ?>" class="space-y-4">
                <?= csrf_field() ?>
                <?php
                form_input('username', t('field.username'), ['attrs' => ['maxlength' => 50, 'required' => 'required', 'autocomplete' => 'username', 'autocapitalize' => 'none']]);
                form_input('password', t('field.password'), ['type' => 'password', 'attrs' => ['maxlength' => 200, 'required' => 'required', 'autocomplete' => 'current-password']]);
                ?>
                <button type="submit" class="btn-primary w-full"><?= icon('login') ?><?= te('login.submit') ?></button>
            </form>
        </div>
    </div>
    <p class="mt-4 text-center text-sm"><a class="text-slate-500 hover:text-ink-700" href="<?= e(url('')) ?>"><?= te('login.site') ?></a></p>
</main>
</body>
</html>
