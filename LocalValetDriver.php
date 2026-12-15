<?php
declare(strict_types=1);

use Valet\Drivers\BasicValetDriver;

require_once __DIR__ . '/app/core/webroot.php';

/** Herd/Valet: serve from the project root, but only the public paths. */
class LocalValetDriver extends BasicValetDriver
{
    public function isStaticFile(string $sitePath, string $siteName, string $uri)
    {
        return is_public_path($uri) ? parent::isStaticFile($sitePath, $siteName, $uri) : false;
    }

    public function frontControllerPath(string $sitePath, string $siteName, string $uri): ?string
    {
        return is_public_path($uri) ? parent::frontControllerPath($sitePath, $siteName, $uri) : null;
    }
}
