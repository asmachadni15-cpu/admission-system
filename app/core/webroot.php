<?php
declare(strict_types=1);

/**
 * The project folder is the web root, so only the paths listed here may be requested.
 * Everything else (app/, database/, storage/, tests/, .git, *.md, CSV exports, ...) is a 404.
 * Used by router.php (php -S) and LocalValetDriver.php (Herd). .htaccess (Apache) repeats this rule.
 */
function is_public_path(string $path): bool
{
    return preg_match(
        '#^/(?:index\.php'
        . '|(?:admin|admission|student|api)(?:/(?:[a-z0-9-]+\.php)?)?'
        . '|assets/(?:css|js|img|fonts)/[A-Za-z0-9_-][A-Za-z0-9._-]*'
        . ')?$#D',
        $path
    ) === 1;
}
