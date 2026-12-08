<?php
/** Placeholder until the printable documents are built (Phase 5). @var string $title */
?>
<div class="card mx-auto max-w-lg text-center">
    <div class="card-body">
        <h1 class="mb-2 text-xl font-semibold text-ink-700"><?= e($title) ?></h1>
        <p class="text-sm text-slate-600"><?= te('print.pending') ?></p>
        <a href="<?= e(url('student/')) ?>" class="btn-secondary mt-5"><?= te('common.back') ?></a>
    </div>
</div>
