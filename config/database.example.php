<?php
// Konfigurasi database otomatis mendukung environment variables (Vercel + Supabase PostgreSQL)
// maupun fallback ke MySQL lokal (XAMPP/Laragon).

$dbPassEnv = getenv('DB_PASS');
$envUrl = ($dbPassEnv === false || $dbPassEnv === '')
    ? (getenv('DATABASE_URL') ?: getenv('SUPABASE_DB_URL') ?: getenv('POSTGRES_URL') ?: '')
    : '';

if ($envUrl !== '') {
    $parts = parse_url($envUrl);
    $scheme = strtolower($parts['scheme'] ?? 'pgsql');
    $driver = ($scheme === 'postgres' || $scheme === 'postgresql' || $scheme === 'pgsql') ? 'pgsql' : 'mysql';
    $port = (int)($parts['port'] ?? ($driver === 'pgsql' ? 6543 : 3306));
    parse_str($parts['query'] ?? '', $queryParams);

    return [
        'driver'  => $driver,
        'host'    => $parts['host'] ?? '127.0.0.1',
        'port'    => $port,
        'dbname'  => ltrim($parts['path'] ?? '/postgres', '/'),
        'user'    => isset($parts['user']) ? rawurldecode($parts['user']) : '',
        'pass'    => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
        'charset' => 'utf8mb4',
        'sslmode' => $queryParams['sslmode'] ?? ($driver === 'pgsql' ? 'require' : ''),
        'options' => [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Transaction pooler (PgBouncer port 6543) membutuhkan emulate prepares agar tidak bentrok antar koneksi
            PDO::ATTR_EMULATE_PREPARES   => ($driver === 'pgsql' && $port === 6543),
        ],
    ];
}

$driver = strtolower(getenv('DB_DRIVER') ?: (getenv('SUPABASE_URL') ? 'pgsql' : 'mysql'));
$port = (int)(getenv('DB_PORT') ?: ($driver === 'pgsql' ? 6543 : 3306));

return [
    'driver'  => $driver,
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => $port,
    'dbname'  => getenv('DB_NAME') ?: ($driver === 'pgsql' ? 'postgres' : 'rimbarent'),
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
    'sslmode' => getenv('DB_SSLMODE') ?: ($driver === 'pgsql' ? 'require' : ''),
    'options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => ($driver === 'pgsql' && $port === 6543),
    ],
];
