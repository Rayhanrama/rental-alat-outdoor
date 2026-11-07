<?php
require_once __DIR__ . '/../../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/alat.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa.');
    redirect('admin/alat.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    redirect('admin/alat.php');
}

// Cek apakah pernah disewa
$cek = $pdo->prepare("SELECT COUNT(*) FROM penyewaan_detail WHERE alat_id = ?");
$cek->execute([$id]);
$adaTransaksi = (int)$cek->fetchColumn() > 0;

if ($adaTransaksi) {
    set_flash('danger', 'Alat ini tidak dapat dihapus karena sudah memiliki riwayat transaksi penyewaan. Ubah status menjadi "Maintenance" jika alat tidak lagi disewakan.');
    redirect('admin/alat.php');
}

$stmt = $pdo->prepare("SELECT nama FROM alat WHERE id = ?");
$stmt->execute([$id]);
$nama = $stmt->fetchColumn();

$del = $pdo->prepare("DELETE FROM alat WHERE id = ?");
$del->execute([$id]);

set_flash('success', "Alat '{$nama}' berhasil dihapus dari sistem.");
redirect('admin/alat.php');
