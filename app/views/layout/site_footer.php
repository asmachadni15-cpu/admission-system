</main>

<footer class="no-print border-t border-slate-200 bg-white">
    <div class="container-page flex flex-col items-center justify-between gap-2 py-4 text-xs text-slate-500 sm:flex-row">
        <p><?= e(t('footer.copy', ['year' => bn_digits(date('Y'))])) ?></p>
        <a class="hover:text-ink-700" href="<?= e(url('admin/login.php')) ?>"><?= te('footer.admin') ?></a>
    </div>
</footer>
</body>
</html>
