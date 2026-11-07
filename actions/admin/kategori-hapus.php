<?php
require_once __DIR__ . '/../../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/kategori.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa.');
    redirect('admin/kategori.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    redirect('admin/kategori.php');
}

// Cek apakah ada alat di kategori ini
$cek = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE kategori_id = ?");
$cek->execute([$id]);
$jumlahAlat = (int)$cek->fetchColumn();

if ($jumlahAlat > 0) {
    set_flash('danger', "Kategori tidak dapat dihapus karena masih digunakan oleh {$jumlahAlat} alat outdoor. Pindahkan atau hapus alat terkait terlebih dahulu.");
    redirect('admin/kategori.php');
}

$del = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
$del->execute([$id]);

set_flash('success', 'Kategori berhasil dihapus.');
redirect('admin/kategori.php');
