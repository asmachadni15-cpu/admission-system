<?php
/** Renders queued flash messages. */
foreach (flash_pull() as $f):
    $type = in_array($f['type'], ['success', 'error', 'info', 'warning'], true) ? $f['type'] : 'info';
    ?>
    <div class="alert-<?= e($type) ?> mb-4 flex items-start justify-between gap-3" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <span><?= icon(['success' => 'check-circled', 'error' => 'warning-alt', 'info' => 'info-circle', 'warning' => 'warning-alt'][$type], 'mr-2') ?><?= e($f['message']) ?></span>
        <button type="button" class="shrink-0 text-lg leading-none opacity-60 hover:opacity-100" data-dismiss aria-label="<?= te('common.close', []) ?>">&times;</button>
    </div>
<?php endforeach; ?>
