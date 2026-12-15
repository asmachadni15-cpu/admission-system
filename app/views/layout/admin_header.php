<?php
/**
 * Admin layout header (English): sidebar + top bar.
 * Vars: string $title, string $active (menu key)
 */
$admin  = require_admin();
$title  = $title ?? t('nav.dashboard');
$active = $active ?? '';

// Add menu entries here as admin pages are built.
$menu = [
    'dashboard'    => ['label' => t('nav.dashboard'), 'icon' => 'dashboard-web', 'href' => 'admin/'],
    'applications' => ['label' => t('nav.applications'), 'icon' => 'files-stack', 'href' => 'admin/applications.php'],
    'report'       => ['label' => t('nav.report'), 'icon' => 'chart-bar-graph', 'href' => 'admin/report.php'],
];
if (admin_can('manage', $admin)) {
    $menu += [
        'settings'    => ['label' => t('nav.settings'), 'icon' => 'settings', 'href' => 'admin/settings.php'],
        'sessions'    => ['label' => t('nav.sessions'), 'icon' => 'calendar', 'href' => 'admin/sessions.php'],
        'departments' => ['label' => t('nav.departments'), 'icon' => 'building-alt', 'href' => 'admin/master.php?type=departments'],
        'shifts'      => ['label' => t('nav.shifts'), 'icon' => 'clock-time', 'href' => 'admin/master.php?type=shifts'],
        'boards'      => ['label' => t('nav.boards'), 'icon' => 'institution', 'href' => 'admin/master.php?type=boards'],
        'admins'      => ['label' => t('nav.admins'), 'icon' => 'users-alt-4', 'href' => 'admin/admins.php'],
        'activity'    => ['label' => t('nav.activity'), 'icon' => 'history', 'href' => 'admin/activity.php'],
    ];
}
$menu['password'] = ['label' => t('nav.password'), 'icon' => 'key', 'href' => 'admin/password.php'];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> — <?= te('site.name') ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/icofont.min.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="min-h-screen lg:flex">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-ink-900 focus:shadow-lg"><?= te('common.skip') ?></a>
<aside id="admin-sidebar" class="no-print hidden w-full shrink-0 border-r border-slate-200 bg-white lg:block lg:w-60">
    <div class="flex items-center gap-3 border-b border-slate-200 px-4 py-4">
        <img src="<?= e(asset('img/logo.png')) ?>" alt="" class="h-10 w-10">
        <div class="leading-tight">
            <p class="text-sm font-semibold text-ink-700">FPI Admission</p>
            <p class="text-xs text-slate-500">Admin Panel</p>
        </div>
    </div>
    <nav class="p-3" aria-label="admin">
        <ul class="space-y-1">
            <?php foreach ($menu as $key => $item): ?>
                <li>
                    <a href="<?= e(url($item['href'])) ?>"
                       class="flex items-center gap-3 rounded-md px-3 py-2 text-sm <?= $key === $active ? 'bg-brand-50 font-medium text-brand-700' : 'text-slate-700 hover:bg-slate-50' ?>"
                       <?= $key === $active ? 'aria-current="page"' : '' ?>><?= icon($item['icon'], 'text-base') ?><?= e($item['label']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</aside>

<div class="flex min-w-0 flex-1 flex-col">
    <header class="no-print flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
        <div class="flex items-center gap-3">
            <button type="button" class="btn-secondary px-3 py-2 lg:hidden" data-toggle="#admin-sidebar" aria-controls="admin-sidebar" aria-expanded="false"><?= icon('navigation-menu') ?><?= te('nav.menu') ?></button>
            <h1 class="text-lg font-semibold text-ink-700"><?= e($title) ?></h1>
        </div>
        <div class="flex items-center gap-3 text-sm">
            <span class="hidden text-slate-600 sm:inline"><?= icon('user-alt-7', 'mr-1') ?><?= e($admin['full_name']) ?> <span class="text-slate-400">(<?= e($admin['username']) ?>)</span> <span class="badge-gray ml-1"><?= te('role.' . $admin['role']) ?></span></span>
            <form method="post" action="<?= e(url('admin/logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn-secondary"><?= icon('logout') ?><?= te('nav.logout') ?></button>
            </form>
        </div>
    </header>
    <div class="h-1 bg-gradient-to-r from-brand-600 via-brand-600 to-accent-600 no-print"></div>

    <main id="main" tabindex="-1" class="flex-1 p-4 sm:p-6">
<?php render('partials/flash'); ?>
