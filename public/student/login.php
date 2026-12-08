<?php
declare(strict_types=1);

const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';

if (current_student() !== null) {
    redirect('student/');
}

if (is_post()) {
    csrf_guard();
    $result = student_login(post('ssc_year'), post('ssc_roll'), post('security_key'));
    if ($result === true) {
        redirect('student/');
    }
    flash('error', t('auth.' . $result, ['minutes' => bn_digits((int)config('security.lockout_minutes', 15))]));
    flash_old(['ssc_year' => post('ssc_year'), 'ssc_roll' => post('ssc_roll')]);
    redirect('student/login.php');
}

form_ctx(['ssc_year' => old('ssc_year'), 'ssc_roll' => old('ssc_roll')]);

render('layout/site_header', ['title' => t('login.title')]);
?>
<div class="mx-auto max-w-md">
    <div class="card">
        <div class="card-body">
            <h1 class="text-xl font-semibold text-ink-700"><?= te('login.title') ?></h1>
            <p class="mt-1 mb-5 text-sm text-slate-600"><?= te('login.subtitle') ?></p>

            <form method="post" action="<?= e(url('student/login.php')) ?>" class="space-y-4">
                <?= csrf_field() ?>
                <?php
                form_input('ssc_year', t('field.ssc_year'), ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 4, 'required' => 'required', 'autocomplete' => 'off']]);
                form_input('ssc_roll', t('field.ssc_roll'), ['attrs' => ['inputmode' => 'numeric', 'maxlength' => 20, 'required' => 'required', 'autocomplete' => 'username']]);
                form_input('security_key', t('field.security_key'), [
                    'type' => 'password', 'hint' => t('login.key_hint'),
                    'attrs' => ['maxlength' => 20, 'required' => 'required', 'autocomplete' => 'current-password', 'autocapitalize' => 'characters'],
                ]);
                ?>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" class="h-4 w-4 accent-brand-600" data-reveal="#security_key">
                    <?= te('login.show_key') ?>
                </label>
                <button type="submit" class="btn-primary btn-lg w-full"><?= icon('login') ?><?= te('nav.login') ?></button>
            </form>

            <p class="hint mt-4"><?= te('login.lost_key') ?></p>
        </div>
    </div>
    <p class="mt-4 text-center text-sm text-slate-600">
        <?= te('login.no_account') ?>
        <a href="<?= e(url('admission/')) ?>" class="font-medium text-brand-700 hover:underline"><?= te('nav.admission') ?></a>
    </p>
</div>
<?php render('layout/site_footer'); ?>
