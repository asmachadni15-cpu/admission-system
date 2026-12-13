<?php
/**
 * Public + student layout header (Bangla).
 * Vars: string $title (page title), optional bool $bare (no nav: used for print pages)
 */
$student = current_student();
$title   = $title ?? t('site.tagline');
?><!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — <?= te('site.name') ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/icofont.min.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="flex min-h-screen flex-col">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-ink-900 focus:shadow-lg"><?= te('common.skip') ?></a>
<header class="no-print border-b border-slate-200 bg-white">
    <div class="container-page flex items-center justify-between py-3">
        <a href="<?= e(url('')) ?>" class="flex items-center gap-3">
            <img src="<?= e(asset('img/logo.png')) ?>" alt="" class="h-12 w-12">
            <span class="leading-tight">
                <span class="block text-lg font-semibold text-ink-700"><?= te('site.name') ?></span>
                <span class="block text-xs text-slate-500"><?= te('site.tagline') ?></span>
            </span>
        </a>

        <button type="button" class="btn-secondary px-3 py-2 sm:hidden" data-toggle="#site-nav" aria-controls="site-nav" aria-expanded="false">
            <?= icon('navigation-menu') ?><?= te('nav.menu') ?>
        </button>

        <nav id="site-nav" class="absolute inset-x-0 top-[73px] z-10 hidden border-b border-slate-200 bg-white p-4 sm:static sm:z-auto sm:flex sm:border-0 sm:bg-transparent sm:p-0" aria-label="main">
            <ul class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-1">
                <li><a class="block rounded-md px-3 py-2 text-sm text-ink-700 hover:bg-ink-50" href="<?= e(url('')) ?>"><?= icon('home', 'mr-1') ?><?= te('nav.home') ?></a></li>
                <?php if ($student): ?>
                    <li><a class="block rounded-md px-3 py-2 text-sm text-ink-700 hover:bg-ink-50" href="<?= e(url('student/')) ?>"><?= icon('dashboard-web', 'mr-1') ?><?= te('nav.dashboard') ?></a></li>
                    <li>
                        <form method="post" action="<?= e(url('student/logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-secondary w-full"><?= icon('logout') ?><?= te('nav.logout') ?></button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a class="btn-primary w-full" href="<?= e(url('admission/')) ?>"><?= icon('ui-edit') ?><?= te('nav.admission') ?></a></li>
                    <li><a class="btn-secondary w-full" href="<?= e(url('student/login.php')) ?>"><?= icon('login') ?><?= te('nav.login') ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <div class="h-1 bg-gradient-to-r from-brand-600 via-brand-600 to-accent-600"></div>
</header>

<main id="main" tabindex="-1" class="container-page w-full flex-1 py-8">
<?php render('partials/flash'); ?>
