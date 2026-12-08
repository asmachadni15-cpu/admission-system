</main>

<footer class="no-print border-t border-slate-200 bg-white">
<?php $contact = array_filter([
    'location-pin' => setting('institute_address_bn'),
    'phone'        => bn_digits(setting('institute_phone')),
    'email'        => setting('institute_email'),
]); ?>
<?php if ($contact): ?>
    <ul class="container-page flex flex-wrap justify-center gap-x-5 gap-y-1 pt-4 text-xs text-slate-600 sm:justify-start">
        <?php foreach ($contact as $iconName => $value): ?>
            <li><?= icon($iconName, 'mr-1') ?><?= e($value) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
    <div class="container-page flex flex-col items-center justify-between gap-2 py-4 text-xs text-slate-500 sm:flex-row">
        <p><?= e(t('footer.copy', ['year' => bn_digits(date('Y'))])) ?></p>
        <a class="hover:text-ink-700" href="<?= e(url('admin/login.php')) ?>"><?= icon('lock', 'mr-1') ?><?= te('footer.admin') ?></a>
    </div>
</footer>
</body>
</html>
