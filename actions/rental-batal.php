<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/riwayat.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan tidak valid.');
    redirect('pages/riwayat.php');
}

$u = current_user();
$sewaId = (int)($_POST['penyewaan_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ? AND user_id = ?");
$stmt->execute([$sewaId, $u['id']]);
$sewa = $stmt->fetch();

if (!$sewa) {
    set_flash('danger', 'Pengajuan sewa tidak ditemukan.');
    redirect('pages/riwayat.php');
}

if ($sewa['status'] !== 'menunggu') {
    set_flash('warning', 'Pengajuan ini sudah diproses dan tidak dapat dibatalkan secara mandiri.');
    redirect('pages/riwayat.php');
}

$up = $pdo->prepare("UPDATE penyewaan SET status = 'dibatalkan' WHERE id = ?");
$up->execute([$sewaId]);

set_flash('info', 'Pengajuan sewa ' . $sewa['kode'] . ' telah dibatalkan.');
redirect('pages/riwayat.php');
