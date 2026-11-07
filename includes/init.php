<?php
// ponytail: bootstrap single file, include di tiap entry point

if (session_status() === PHP_SESSION_NONE) {
    // Session hardening
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$appConfig = require __DIR__ . '/../config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Jakarta');

$dbConfig = require __DIR__ . '/../config/database.php';
try {
    $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], $dbConfig['options']);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage() . "<br>Pastikan MySQL aktif dan database 'rimbarent' sudah di-import.");
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
