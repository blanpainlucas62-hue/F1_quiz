<?php
$f = __DIR__ . '/db.local.php';
$cfg = is_file($f) ? require $f : ['host' => '127.0.0.1', 'name' => 'f1', 'user' => 'root', 'pass' => ''];

define('DB_HOST', $cfg['host']);
define('DB_NAME', $cfg['name']);
define('DB_USER', $cfg['user']);
define('DB_PASS', $cfg['pass']);

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}