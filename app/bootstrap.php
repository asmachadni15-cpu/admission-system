<?php
declare(strict_types=1);

/**
 * Shared bootstrap. Every web page (index.php, admin/, admission/, student/) does:
 *     const PANEL = 'student';   // 'public' | 'student' | 'admin'  (before the require)
 *     require __DIR__ . '/../app/bootstrap.php';   // '/app/...' from the root index.php
 */

if (!defined('PANEL')) {
    define('PANEL', 'public');
}
define('APP_PATH', __DIR__);
define('APP_ROOT', dirname(__DIR__));
define('STORAGE_PATH', APP_ROOT . '/storage');

$configFile = APP_PATH . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing app/config/config.php. Copy app/config/config.example.php to config.php.');
}
$GLOBALS['__config'] = require $configFile;

foreach (['helpers', 'logger', 'i18n', 'db', 'session', 'csrf', 'settings', 'forms', 'validator', 'upload', 'auth'] as $core) {
    require_once APP_PATH . '/core/' . $core . '.php';
}

date_default_timezone_set((string)config('app.timezone', 'Asia/Dhaka'));
mb_internal_encoding('UTF-8');

// Error handling: log always, show only in debug.
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

set_exception_handler(static function (Throwable $e): void {
    log_error($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e . "\n");
        exit(1);
    }
    if (config('app.debug')) {
        http_response_code(500);
        echo '<pre>' . e((string)$e) . '</pre>';
        exit;
    }
    http_error(500);
});

send_security_headers();
session_boot(PANEL);
lang_load(PANEL === 'admin' ? 'en' : 'bn');
