<?php
declare(strict_types=1);

const PANEL = 'public';
require __DIR__ . '/../../app/bootstrap.php';

// The security key is shown exactly once: pull it out of the session and forget it.
$done = $_SESSION['admission_done'] ?? null;
unset($_SESSION['admission_done']);

if (!is_array($done)) {
    flash('info', t('success.expired'));
    redirect('student/login.php');
}

render('layout/site_header', ['title' => t('success.title')]);
?>
<div class="mx-auto max-w-2xl">
    <div class="card">
        <div class="card-body">
            <div class="mb-5 text-center">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-brand-100 text-3xl text-brand-700" aria-hidden="true"><?= icon('check') ?></div>
                <h1 class="text-xl font-semibold text-ink-700"><?= te('success.title') ?></h1>
            </div>

            <dl class="mb-6 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500"><?= te('success.app_no') ?></dt><dd class="font-semibold"><?= e($done['application_no']) ?></dd></div>
                <div><dt class="text-slate-500"><?= te('success.name') ?></dt><dd class="font-semibold"><?= e($done['name']) ?></dd></div>
            </dl>

            <h2 class="section-title"><?= icon('key', 'mr-2') ?><?= te('success.login_info') ?></h2>
            <dl class="mb-4 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500"><?= te('success.ssc_year') ?></dt><dd class="font-semibold"><?= e(bn_digits($done['ssc_year'])) ?></dd></div>
                <div><dt class="text-slate-500"><?= te('success.ssc_roll') ?></dt><dd class="font-semibold"><?= e(bn_digits($done['ssc_roll'])) ?></dd></div>
            </dl>

            <div class="rounded-md border-2 border-dashed border-brand-600 bg-brand-50 p-4 text-center">
                <p class="text-sm text-brand-800"><?= te('success.key') ?></p>
                <p id="security-key" class="my-2 select-all font-mono text-3xl font-bold tracking-widest text-ink-900"><?= e(format_security_key($done['security_key'])) ?></p>
                <button type="button" class="btn-primary no-print" data-copy="#security-key" data-copied="<?= te('common.copied') ?>"><?= icon('ui-copy') ?><?= te('common.copy') ?></button>
            </div>

            <div class="alert-error mt-4" role="alert">
                <p class="mb-1 font-semibold"><?= icon('warning-alt', 'mr-1') ?><?= te('success.warning_title') ?></p>
                <p><?= te('success.warning') ?></p>
            </div>

            <p class="mt-4 text-sm text-slate-600"><?= te('success.next') ?></p>

            <div class="no-print mt-6 flex flex-col gap-3 sm:flex-row">
                <a href="<?= e(url('student/login.php')) ?>" class="btn-primary grow"><?= icon('login') ?><?= te('success.go_login') ?></a>
                <button type="button" class="btn-secondary grow" data-print><?= icon('print') ?><?= te('common.print') ?></button>
            </div>
        </div>
    </div>
</div>
<?php render('layout/site_footer'); ?>
