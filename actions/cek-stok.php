<?php
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');

$mulai = trim($_GET['mulai'] ?? '');
$kembali = trim($_GET['kembali'] ?? '');
$excludeId = (int)($_GET['exclude_id'] ?? 0);

$start = DateTimeImmutable::createFromFormat('!Y-m-d', $mulai);
$end = DateTimeImmutable::createFromFormat('!Y-m-d', $kembali);
$errors = DateTimeImmutable::getLastErrors();
$validDates = $start && $end
    && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
    && $start->format('Y-m-d') === $mulai
    && $end->format('Y-m-d') === $kembali
    && $kembali > $mulai;

if (!$validDates) {
    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => 'Rentang tanggal tidak valid.',
    ]);
    exit;
}

$validExclude = null;
if ($excludeId > 0 && is_logged_in()) {
    $u = current_user();
    $cek = $pdo->prepare('SELECT id FROM penyewaan WHERE id = ? AND user_id = ?');
    $cek->execute([$excludeId, $u['id']]);
    if ($cek->fetchColumn()) {
        $validExclude = $excludeId;
    }
}

$stokMap = hitung_semua_stok_tersedia($pdo, $mulai, $kembali, $validExclude);

echo json_encode([
    'ok'      => true,
    'mulai'   => $mulai,
    'kembali' => $kembali,
    'stok'    => $stokMap,
]);
