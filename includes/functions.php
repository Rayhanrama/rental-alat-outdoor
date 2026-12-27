<?php
// ponytail: helper murni prosedural tanpa class wrapper, upgrade ke service class jika fitur > 30

function e(?string $str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($num): string {
    return 'Rp' . number_format((int)$num, 0, ',', '.');
}

function format_tanggal(?string $dateStr): string {
    if (!$dateStr) return '—';
    $timestamp = strtotime($dateStr);
    if (!$timestamp) return '—';
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $d = date('j', $timestamp);
    $m = $bulan[(int)date('n', $timestamp)] ?? date('M', $timestamp);
    $y = date('Y', $timestamp);
    return "$d $m $y";
}

function base_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        $envBase = getenv('APP_BASE_URL');
        $app = require __DIR__ . '/../config/app.php';
        if ($envBase !== false && $envBase !== '') {
            $base = rtrim($envBase, '/');
        } elseif (!empty($app['base_url'])) {
            $base = rtrim($app['base_url'], '/');
        } elseif (getenv('VERCEL') !== false) {
            $base = '';
        } else {
            // Auto detect dari SCRIPT_NAME
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
            // Normalisasi backslash di Windows
            $scriptDir = str_replace('\\', '/', $scriptDir);

            // Jika script ada di /admin, /pages, /actions, atau /api
            $scriptDir = preg_replace('#/(admin|pages|actions|api)(/.*)?$#', '', $scriptDir);
            $base = rtrim($scriptDir, '/');
        }
    }
    $cleanPath = ltrim($path, '/');
    return $base ? ($base . '/' . $cleanPath) : ('/' . $cleanPath);
}

function url(string $path = ''): string {
    return base_url($path);
}

function asset(string $path = ''): string {
    return base_url($path);
}

function redirect(string $path): void {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool {
    $token = $token ?? $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// ponytail: daftar sewa disimpan di session PHP native array, upgrade ke Redis/DB jika butuh keranjang persisten multi-perangkat
function count_daftar_sewa(): int {
    if (empty($_SESSION['daftar_sewa']) || !is_array($_SESSION['daftar_sewa'])) {
        return 0;
    }
    return count($_SESSION['daftar_sewa']);
}

function total_unit_daftar_sewa(): int {
    if (empty($_SESSION['daftar_sewa']) || !is_array($_SESSION['daftar_sewa'])) {
        return 0;
    }
    return array_sum($_SESSION['daftar_sewa']);
}

/**
 * Status penyewaan yang menahan stok (menunggu konfirmasi, disetujui, dan sedang dipinjam).
 */
function status_sewa_menahan_stok(): array {
    return ['menunggu', 'disetujui', 'dipinjam'];
}

/**
 * Sisa stok setelah dikurangi unit yang tertahan oleh transaksi aktif.
 */
function hitung_sisa_stok(int $totalStok, int $terpakai): int {
    return max(0, $totalStok - $terpakai);
}

/**
 * Total unit tertahan per alat untuk seluruh pesanan aktif (menunggu, disetujui, dipinjam).
 * @return array<int,int> [alat_id => jumlah unit tertahan]
 */
function stok_terpakai_semua(PDO $pdo, ?int $excludePenyewaanId = null): array {
    $status = status_sewa_menahan_stok();
    $in = implode(',', array_fill(0, count($status), '?'));
    $sql = "
        SELECT d.alat_id, COALESCE(SUM(d.jumlah), 0) AS terpakai
        FROM penyewaan_detail d
        JOIN penyewaan p ON p.id = d.penyewaan_id
        WHERE p.status IN ($in)
    ";
    $params = $status;
    if ($excludePenyewaanId) {
        $sql .= " AND p.id != ?";
        $params[] = $excludePenyewaanId;
    }
    $sql .= " GROUP BY d.alat_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int)$row['alat_id']] = (int)$row['terpakai'];
    }
    return $map;
}

/**
 * Total unit tertahan untuk satu alat dari pesanan aktif (menunggu, disetujui, dipinjam).
 */
function hitung_stok_terpakai(PDO $pdo, int $alatId, ?int $excludePenyewaanId = null): int {
    $status = status_sewa_menahan_stok();
    $in = implode(',', array_fill(0, count($status), '?'));
    $sql = "
        SELECT COALESCE(SUM(d.jumlah), 0)
        FROM penyewaan_detail d
        JOIN penyewaan p ON p.id = d.penyewaan_id
        WHERE d.alat_id = ?
          AND p.status IN ($in)
    ";
    $params = array_merge([$alatId], $status);
    if ($excludePenyewaanId) {
        $sql .= " AND p.id != ?";
        $params[] = $excludePenyewaanId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

/**
 * Hitung sisa stok alat yang belum ter-booking untuk rentang tanggal tertentu
 */
function hitung_stok_tersedia(PDO $pdo, int $alatId, string $mulai, string $kembali, ?int $excludePenyewaanId = null): int {
    // Ambil total stok alat & status maintenance
    $stmt = $pdo->prepare("SELECT stok, status FROM alat WHERE id = ?");
    $stmt->execute([$alatId]);
    $alat = $stmt->fetch();
    if (!$alat || $alat['status'] === 'maintenance') {
        return 0;
    }

    $sql = "SELECT COALESCE(SUM(d.jumlah), 0) 
            FROM penyewaan_detail d
            JOIN penyewaan p ON p.id = d.penyewaan_id
            WHERE d.alat_id = :alat_id 
              AND p.status IN ('menunggu', 'disetujui', 'dipinjam')
              AND p.tanggal_mulai < :kembali 
              AND p.tanggal_kembali > :mulai";
    $params = [
        'alat_id' => $alatId,
        'mulai'   => $mulai,
        'kembali' => $kembali,
    ];
    if ($excludePenyewaanId) {
        $sql .= " AND p.id != :exclude_id";
        $params['exclude_id'] = $excludePenyewaanId;
    }
    $q = $pdo->prepare($sql);
    $q->execute($params);
    $tersewa = (int)$q->fetchColumn();

    $sisa = (int)$alat['stok'] - $tersewa;
    return max(0, $sisa);
}

/**
 * Hitung sisa stok tersedia untuk semua alat dalam rentang tanggal tertentu
 * @return array<int, int>
 */
function hitung_semua_stok_tersedia(PDO $pdo, string $mulai, string $kembali, ?int $excludePenyewaanId = null): array {
    $alatRows = $pdo->query("SELECT id, stok, status FROM alat")->fetchAll();
    $stokMap = [];
    foreach ($alatRows as $row) {
        $stokMap[(int)$row['id']] = ($row['status'] === 'maintenance') ? 0 : max(0, (int)$row['stok']);
    }

    if (empty($stokMap)) {
        return [];
    }

    $sql = "SELECT d.alat_id, COALESCE(SUM(d.jumlah), 0) AS tersewa
            FROM penyewaan_detail d
            JOIN penyewaan p ON p.id = d.penyewaan_id
            WHERE p.status IN ('menunggu', 'disetujui', 'dipinjam')
              AND p.tanggal_mulai < :kembali
              AND p.tanggal_kembali > :mulai";
    $params = [
        'mulai'   => $mulai,
        'kembali' => $kembali,
    ];
    if ($excludePenyewaanId) {
        $sql .= " AND p.id != :exclude_id";
        $params['exclude_id'] = $excludePenyewaanId;
    }
    $sql .= " GROUP BY d.alat_id";

    $q = $pdo->prepare($sql);
    $q->execute($params);
    foreach ($q->fetchAll() as $booked) {
        $aid = (int)$booked['alat_id'];
        if (isset($stokMap[$aid])) {
            $stokMap[$aid] = max(0, $stokMap[$aid] - (int)$booked['tersewa']);
        }
    }

    return $stokMap;
}

/**
 * Hitung sisa stok alat untuk hari ini (rentang hari ini s/d besok)
 */
function hitung_stok_hari_ini(PDO $pdo, int $alatId): int {
    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    return hitung_stok_tersedia($pdo, $alatId, $today, $tomorrow);
}

function db_insert_returning_id(PDO $pdo, string $sql, array $params): int {
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'pgsql') {
        $stmt = $pdo->prepare($sql . ' RETURNING id');
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$pdo->lastInsertId();
}

function db_ringkasan_alat_sql(PDO $pdo): string {
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'pgsql') {
        return "(SELECT STRING_AGG(a.nama || ' (' || d.jumlah || 'x)', ', ')
            FROM penyewaan_detail d
            JOIN alat a ON d.alat_id = a.id
            WHERE d.penyewaan_id = p.id)";
    }
    if ($driver === 'sqlite') {
        return "(SELECT GROUP_CONCAT(a.nama || ' (' || d.jumlah || 'x)', ', ')
            FROM penyewaan_detail d
            JOIN alat a ON d.alat_id = a.id
            WHERE d.penyewaan_id = p.id)";
    }
    return "(SELECT GROUP_CONCAT(CONCAT(a.nama, ' (', d.jumlah, 'x)') SEPARATOR ', ')
            FROM penyewaan_detail d
            JOIN alat a ON d.alat_id = a.id
            WHERE d.penyewaan_id = p.id)";
}

/**
 * Handle upload foto alat / kategori (Supabase Storage jika env tersedia, atau disk lokal)
 */
function upload_image(array $file, string $targetSubdir): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Gagal upload file (kode: ' . $file['error'] . ')'];
    }

    // Maks 2MB
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['success' => false, 'error' => 'Ukuran file maksimal 2 MB'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['success' => false, 'error' => 'Format file harus JPG, PNG, atau WebP'];
    }

    $ext = $allowed[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $cleanSubdir = trim($targetSubdir, '/');

    $supabaseUrl = rtrim((string)(getenv('SUPABASE_URL') ?: ''), '/');
    $supabaseKey = (string)(getenv('SUPABASE_SERVICE_ROLE_KEY') ?: getenv('SUPABASE_KEY') ?: '');
    $bucket = trim((string)(getenv('SUPABASE_STORAGE_BUCKET') ?: 'rimbarent'), '/');

    if ($supabaseUrl !== '' && $supabaseKey !== '') {
        $objectPath = $cleanSubdir . '/' . $filename;
        $endpoint = $supabaseUrl . '/storage/v1/object/' . rawurlencode($bucket) . '/' . $objectPath;
        $binary = @file_get_contents($file['tmp_name']);
        if ($binary === false) {
            return ['success' => false, 'error' => 'Gagal membaca file upload'];
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $binary,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $supabaseKey,
                'apikey: ' . $supabaseKey,
                'Content-Type: ' . $mime,
                'x-upsert: true',
            ],
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300) {
            return ['success' => false, 'error' => 'Upload ke Supabase Storage gagal (' . ($curlErr ?: "HTTP {$httpCode}: {$resp}") . ')'];
        }

        return [
            'success'  => true,
            'path'     => $supabaseUrl . '/storage/v1/object/public/' . rawurlencode($bucket) . '/' . $objectPath,
            'filename' => $filename,
        ];
    }

    if (getenv('VERCEL') !== false) {
        return ['success' => false, 'error' => 'Upload file di Vercel membutuhkan SUPABASE_URL dan SUPABASE_SERVICE_ROLE_KEY (atau gunakan URL gambar eksternal).'];
    }

    $targetDir = __DIR__ . '/../assets/uploads/' . $cleanSubdir;
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
        return ['success' => false, 'error' => 'Gagal membuat folder upload'];
    }
    $targetPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Gagal menyimpan file ke server'];
    }

    return [
        'success'  => true,
        'path'     => 'assets/uploads/' . $cleanSubdir . '/' . $filename,
        'filename' => $filename,
    ];
}

function kode_alat_berikutnya(array $kodeList): string {
    $maks = 0;
    foreach ($kodeList as $kode) {
        if (preg_match('/^P([0-9]+)$/', (string)$kode, $matches)) {
            $maks = max($maks, (int)$matches[1]);
        }
    }
    return 'P' . ($maks + 1);
}

function status_sewa_bisa_diedit(string $status): bool {
    return $status === 'menunggu';
}

function data_tanggal_sewa_valid(string $mulai, string $kembali, string $today): bool {
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $mulai);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d', $kembali);
    $min = DateTimeImmutable::createFromFormat('!Y-m-d', $today);
    $dateErrors = DateTimeImmutable::getLastErrors();
    return $start && $end && $min
        && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
        && $start->format('Y-m-d') === $mulai
        && $end->format('Y-m-d') === $kembali
        && $min->format('Y-m-d') === $today
        && $mulai >= $today
        && $kembali > $mulai;
}

function items_sewa_valid(array $items): bool {
    if (empty($items)) return false;
    foreach ($items as $item) {
        if ((int)($item['alat_id'] ?? 0) <= 0 || (int)($item['jumlah'] ?? 0) <= 0) return false;
    }
    return true;
}

function status_sewa_badge(string $status): array {
    switch ($status) {
        case 'disetujui':
            return ['text' => 'Disetujui', 'cls' => 'badge--ok'];
        case 'dipinjam':
            return ['text' => 'Sedang Dipinjam', 'cls' => 'badge--busy'];
        case 'selesai':
            return ['text' => 'Selesai', 'cls' => 'badge--ok'];
        case 'ditolak':
            return ['text' => 'Ditolak', 'cls' => 'badge--maint'];
        case 'dibatalkan':
            return ['text' => 'Dibatalkan', 'cls' => 'badge--maint'];
        case 'menunggu':
        default:
            return ['text' => 'Menunggu Konfirmasi', 'cls' => 'badge--busy'];
    }
}
