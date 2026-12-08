<?php
declare(strict_types=1);

const PANEL = 'admin';
require __DIR__ . '/../../app/bootstrap.php';

if (!is_post()) {
    redirect('admin/');
}
csrf_guard();
admin_logout();

// The old session is gone; start a fresh one only to carry the goodbye message.
session_boot(PANEL);
session_regenerate_id(true);
flash('success', t('auth.logged_out'));
redirect('admin/login.php');
