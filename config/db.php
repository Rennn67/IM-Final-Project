<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'vendor_stall_db', 'user' => 'root', 'pass' => ''];
    $secrets = __DIR__ . '/secrets.php';           // optional local override (gitignored)
    if (is_file($secrets)) {
        $cfg = array_merge($cfg, (array) require $secrets);
    }

    $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['name']};charset=utf8mb4";
    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}