<?php
// ponytail: bootstrap single file, include di tiap entry point

$appConfig = require __DIR__ . '/../config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Jakarta');

$dbConfigFile = is_file(__DIR__ . '/../config/database.php')
    ? __DIR__ . '/../config/database.php'
    : __DIR__ . '/../config/database.example.php';
$dbConfig = require $dbConfigFile;

$dbDriver = $dbConfig['driver'] ?? 'mysql';
try {
    if ($dbDriver === 'pgsql') {
        $ssl = !empty($dbConfig['sslmode']) ? ";sslmode={$dbConfig['sslmode']}" : '';
        $dsn = "pgsql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['dbname']}{$ssl}";
    } else {
        $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    }
    $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], $dbConfig['options']);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage() . "<br>Pastikan database sudah aktif dan konfigurasi koneksi benar.");
}

if (session_status() === PHP_SESSION_NONE) {
    $useDbSession = getenv('DB_SESSION') === '1' || getenv('VERCEL') !== false || $dbDriver === 'pgsql';
    if ($useDbSession && PHP_SAPI !== 'cli') {
        require_once __DIR__ . '/db_session.php';
        session_set_save_handler(new DbSessionHandler($pdo), true);
    }

    $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    // Session hardening
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
