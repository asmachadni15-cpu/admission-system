<?php
declare(strict_types=1);

/** Router for PHP's built-in server, run from the project root: php -S localhost:8000 router.php */

require __DIR__ . '/app/core/webroot.php';

if (!is_public_path(rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)))) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('404 Not Found');
}

return false; // let the built-in server serve the file
