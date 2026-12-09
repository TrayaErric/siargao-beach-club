<?php
// Shared PDO connection to the site's MySQL database.
declare(strict_types=1);

// The club runs on Philippine time; keep PHP and MySQL on the same clock.
date_default_timezone_set('Asia/Manila');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = (require __DIR__ . '/../config/config.php')['db'];
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );
        $pdo->exec("SET time_zone = '+08:00'");
    }
    return $pdo;
}
