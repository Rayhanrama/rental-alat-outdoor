<?php
// Konfigurasi database otomatis mendukung environment variables (Vercel + Supabase PostgreSQL)
// maupun fallback ke MySQL lokal (XAMPP/Laragon).

$envUrl = getenv('DATABASE_URL') ?: getenv('SUPABASE_DB_URL') ?: getenv('POSTGRES_URL') ?: '';

if ($envUrl !== '') {
    $parts = parse_url($envUrl);
    $scheme = strtolower($parts['scheme'] ?? 'pgsql');
    $driver = ($scheme === 'postgres' || $scheme === 'postgresql' || $scheme === 'pgsql') ? 'pgsql' : 'mysql';
    parse_str($parts['query'] ?? '', $queryParams);

    return [
        'driver'  => $driver,
        'host'    => $parts['host'] ?? '127.0.0.1',
        'port'    => (int)($parts['port'] ?? ($driver === 'pgsql' ? 6543 : 3306)),
        'dbname'  => ltrim($parts['path'] ?? '/postgres', '/'),
        'user'    => isset($parts['user']) ? rawurldecode($parts['user']) : '',
        'pass'    => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
        'charset' => 'utf8mb4',
        'sslmode' => $queryParams['sslmode'] ?? ($driver === 'pgsql' ? 'require' : ''),
        'options' => [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ],
    ];
}

$driver = strtolower(getenv('DB_DRIVER') ?: (getenv('SUPABASE_URL') ? 'pgsql' : 'mysql'));

return [
    'driver'  => $driver,
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => (int)(getenv('DB_PORT') ?: ($driver === 'pgsql' ? 6543 : 3306)),
    'dbname'  => getenv('DB_NAME') ?: ($driver === 'pgsql' ? 'postgres' : 'rimbarent'),
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
    'sslmode' => getenv('DB_SSLMODE') ?: ($driver === 'pgsql' ? 'require' : ''),
    'options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
