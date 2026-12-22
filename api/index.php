<?php
// Front controller untuk Vercel serverless PHP (vercel-php)

$rootDir = realpath(dirname(__DIR__));
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$cleanPath = ltrim($uriPath, '/');

if ($cleanPath === '') {
    $cleanPath = 'index.php';
} elseif ($cleanPath === 'admin' || $cleanPath === 'admin/') {
    $cleanPath = 'admin/index.php';
}

// Izinkan akses hanya ke entry point PHP aplikasi yang sah
$allowedPattern = '#^(index\.php|login\.php|register\.php|logout\.php|(pages|admin)/[a-z0-9_-]+\.php|actions(/[a-z0-9_-]+){1,2}\.php)$#i';

if (!preg_match($allowedPattern, $cleanPath)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$targetFile = realpath($rootDir . '/' . $cleanPath);
if ($targetFile === false || strpos($targetFile, $rootDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($targetFile)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/' . $cleanPath;
$_SERVER['PHP_SELF'] = '/' . $cleanPath;
$_SERVER['SCRIPT_FILENAME'] = $targetFile;

require $targetFile;
