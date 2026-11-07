<?php
require_once __DIR__ . '/../../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/penyewaan.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa.');
    redirect('admin/penyewaan.php');
}

$id = (int)($_POST['id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$alasan = trim($_POST['alasan_penolakan'] ?? '');

$allowed = ['disetujui', 'ditolak', 'dipinjam', 'selesai', 'dibatalkan'];
if (!in_array($status, $allowed)) {
    set_flash('danger', 'Status tidak valid.');
    redirect('admin/penyewaan.php');
}

if ($status === 'ditolak' && empty($alasan)) {
    set_flash('danger', 'Alasan penolakan wajib diisi.');
    redirect('admin/penyewaan.php');
}

$u = current_user();

$stmt = $pdo->prepare("SELECT kode FROM penyewaan WHERE id = ?");
$stmt->execute([$id]);
$kode = $stmt->fetchColumn();

if (!$kode) {
    set_flash('danger', 'Data sewa tidak ditemukan.');
    redirect('admin/penyewaan.php');
}

$sql = "UPDATE penyewaan SET status = ?, admin_id = ?";
$params = [$status, $u['id']];

if ($status === 'ditolak') {
    $sql .= ", alasan_penolakan = ?";
    $params[] = $alasan;
}
$sql .= " WHERE id = ?";
$params[] = $id;

$up = $pdo->prepare($sql);
$up->execute($params);

set_flash('success', "Status transaksi {$kode} berhasil diubah menjadi '" . strtoupper($status) . "'.");
redirect('admin/penyewaan.php');
