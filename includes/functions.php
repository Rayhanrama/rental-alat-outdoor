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
        $app = require __DIR__ . '/../config/app.php';
        if (!empty($app['base_url'])) {
            $base = rtrim($app['base_url'], '/');
        } else {
            // Auto detect dari SCRIPT_NAME
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
            // Normalisasi backslash di Windows
            $scriptDir = str_replace('\\', '/', $scriptDir);

            // Jika script ada di /admin atau /pages atau /actions
            $scriptDir = preg_replace('#/(admin|pages|actions)(/.*)?$#', '', $scriptDir);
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
 * Handle upload foto alat / kategori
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
    $targetDir = __DIR__ . '/../assets/uploads/' . trim($targetSubdir, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $targetPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Gagal menyimpan file ke server'];
    }

    return [
        'success'  => true,
        'path'     => 'assets/uploads/' . trim($targetSubdir, '/') . '/' . $filename,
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
