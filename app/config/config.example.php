<?php
// Copy this file to config.php and fill in your values. config.php is gitignored.
return [
    'app' => [
        'name'      => 'Feni Polytechnic Institute',
        // URL path prefix if the app is not served from the domain root, e.g. '/admission'. Leave '' otherwise.
        'base_path' => '',
        'debug'     => false,           // true = show errors on screen (development only)
        'timezone'  => 'Asia/Dhaka',
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'fpi_admission',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'student_idle_seconds' => 3600,  // auto logout after inactivity
        'admin_idle_seconds'   => 1800,
        'max_attempts'         => 5,     // failed logins per identifier before lockout
        'max_attempts_ip'      => 20,    // failed logins per IP before lockout
        'lockout_minutes'      => 15,
        'max_registrations_ip' => 10,    // public admission submissions per IP ...
        'register_window_minutes' => 60, // ... per this many minutes
        'max_registrations_ip'    => 10,  // public admission submissions per IP ...
        'register_window_minutes' => 60,  // ... within this many minutes
        'key_length'           => 8,     // auto-generated student security key length
    ],
    'upload' => [
        'dir'         => dirname(__DIR__, 2) . '/storage/uploads',
        'photo_max_kb' => 300,
        'doc_max_kb'   => 1024,   // screenshots / transcript (server upload_max_filesize must be larger)
    ],
];
