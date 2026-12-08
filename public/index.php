<?php
declare(strict_types=1);

const PANEL = 'public';
require __DIR__ . '/../app/bootstrap.php';

$session      = active_session();
$open         = admission_open();
$instructions = array_filter(array_map('trim', preg_split('/\R/u', setting('admission_instructions_bn')) ?: []));

render('layout/site_header', ['title' => t('site.tagline')]);
?>
<section class="mb-8 text-center">
    <img src="<?= e(asset('img/logo.png')) ?>" alt="<?= te('site.name') ?>" class="mx-auto mb-4 h-28 w-28">
    <h1 class="text-2xl font-semibold text-ink-700 sm:text-3xl"><?= te('site.name') ?></h1>
    <p class="mt-1 text-sm text-slate-500"><?= te('site.est') ?></p>
    <?php if ($session): ?>
        <p class="mt-3 inline-block rounded-full bg-brand-50 px-4 py-1 text-sm font-medium text-brand-800">
            <?= icon('calendar', 'mr-1') ?>ভর্তি সেশন: <?= e(bn_digits($session['title'])) ?>
        </p>
    <?php endif; ?>

    <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
        <?php if ($open): ?>
            <a href="<?= e(url('admission/')) ?>" class="btn-primary btn-lg w-full sm:w-auto"><?= icon('ui-edit') ?>ভর্তি হোন</a>
        <?php else: ?>
            <span class="btn-primary btn-lg w-full opacity-50 sm:w-auto" aria-disabled="true"><?= icon('lock') ?>ভর্তি হোন</span>
        <?php endif; ?>
        <a href="<?= e(url('student/login.php')) ?>" class="btn-secondary btn-lg w-full sm:w-auto"><?= icon('login') ?><?= te('nav.login') ?></a>
    </div>
    <?php if (!$open): ?>
        <p class="mt-3 text-sm text-accent-700">বর্তমানে অনলাইন ভর্তি কার্যক্রম বন্ধ আছে।</p>
    <?php endif; ?>
</section>

<section class="card mx-auto max-w-3xl">
    <div class="card-body">
        <h2 class="section-title"><?= icon('info-circle', 'mr-2') ?>ভর্তি সংক্রান্ত নির্দেশনা</h2>
        <?php if ($instructions): ?>
            <ol class="list-decimal space-y-2 pl-5 text-sm leading-relaxed text-slate-700">
                <?php foreach ($instructions as $line): ?>
                    <li><?= e($line) ?></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if ($session && $open): ?>
            <p class="mt-4 text-sm text-slate-600">
                আবেদনের শেষ তারিখ: <strong><?= e(format_date($session['end_date'])) ?></strong>
                · ভর্তি ফি: <strong><?= e(bn_digits(number_format((float)$session['fee_amount']))) ?> টাকা</strong>
            </p>
        <?php endif; ?>
    </div>
</section>
<?php render('layout/site_footer'); ?>
