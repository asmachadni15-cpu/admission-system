<?php
declare(strict_types=1);

const PANEL = 'student';
require __DIR__ . '/../../app/bootstrap.php';

if (!is_post()) {
    redirect('student/');
}
csrf_guard();
student_logout();

// The old session is gone; start a fresh one only to carry the goodbye message.
session_boot(PANEL);
session_regenerate_id(true);
flash('success', t('auth.logged_out'));
redirect('student/login.php');
