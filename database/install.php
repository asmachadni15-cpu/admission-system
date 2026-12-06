<?php
declare(strict_types=1);

/**
 * CLI installer: creates the database, tables, master data and the first admin.
 *
 *   php database/install.php [--admin-user=admin] [--admin-pass=SECRET] [--fresh]
 *
 * --fresh drops ALL tables first (destroys data). Without --admin-pass a random password is generated and printed.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$configFile = __DIR__ . '/../app/config/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing app/config/config.php (copy config.example.php first).\n");
    exit(1);
}
$cfg = require $configFile;
$db  = $cfg['db'];

$opts = getopt('', ['admin-user::', 'admin-pass::', 'fresh']);
$adminUser = strtolower((string)($opts["admin-user"] ?? "admin"));
$adminPass = (string)($opts['admin-pass'] ?? '');
$generated = false;
if ($adminPass === '') {
    $adminPass = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Ab'), '=');
    $generated = true;
}
if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $adminUser)) {
    fwrite(STDERR, "Invalid admin username.\n");
    exit(1);
}

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], $db['port'], $db['charset']),
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$name = preg_replace('/[^A-Za-z0-9_]/', '', (string)$db['name']);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$name`");
$pdo->exec("SET NAMES utf8mb4");

if (isset($opts['fresh'])) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $pdo->exec("DROP TABLE `$t`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    echo "Dropped all tables.\n";
}

function run_sql_file(PDO $pdo, string $file): int
{
    $sql = (string)file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $n = 0;
    foreach (preg_split('/;\s*\R/', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') {
            $pdo->exec($stmt);
            $n++;
        }
    }
    return $n;
}

echo 'Schema: ' . run_sql_file($pdo, __DIR__ . '/schema.sql') . " statements\n";
echo 'Seed:   ' . run_sql_file($pdo, __DIR__ . '/seed.sql') . " statements\n";

$exists = $pdo->prepare('SELECT COUNT(*) FROM admins');
$exists->execute();
if ((int)$exists->fetchColumn() === 0) {
    $ins = $pdo->prepare(
        'INSERT INTO admins (username, full_name, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$adminUser, 'Administrator', password_hash($adminPass, PASSWORD_DEFAULT), 'super_admin']);
    echo "Admin created: username=$adminUser" . ($generated ? " password=$adminPass" : '') . "\n";
    if ($generated) {
        echo "Save this password now; it is stored hashed and cannot be shown again.\n";
    }
} else {
    echo "Admin already exists; not created.\n";
}
echo "Done.\n";
