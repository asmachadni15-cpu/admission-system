</main>

<footer class="no-print border-t border-slate-200 bg-white">
<?php $contact = array_filter([setting('institute_address_bn'), bn_digits(setting('institute_phone')), setting('institute_email')]); ?>
<?php if ($contact): ?>
    <p class="container-page pt-4 text-center text-xs text-slate-600 sm:text-left"><?= e(implode(' · ', $contact)) ?></p>
<?php endif; ?>
    <div class="container-page flex flex-col items-center justify-between gap-2 py-4 text-xs text-slate-500 sm:flex-row">
        <p><?= e(t('footer.copy', ['year' => bn_digits(date('Y'))])) ?></p>
        <a class="hover:text-ink-700" href="<?= e(url('admin/login.php')) ?>"><?= te('footer.admin') ?></a>
    </div>
</footer>
</body>
</html>
