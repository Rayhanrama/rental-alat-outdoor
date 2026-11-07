<?php
require_once __DIR__ . '/../../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/pengguna.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa.');
    redirect('admin/pengguna.php');
}

$id = (int)($_POST['id'] ?? 0);
$aktif = (int)($_POST['aktif'] ?? 1) === 1 ? 1 : 0;

if ($id <= 0) {
    redirect('admin/pengguna.php');
}

$stmt = $pdo->prepare("SELECT nama, role FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'Pengguna tidak ditemukan.');
    redirect('admin/pengguna.php');
}

if ($user['role'] === 'admin') {
    set_flash('danger', 'Akun Administrator tidak dapat dinonaktifkan.');
    redirect('admin/pengguna.php');
}

$up = $pdo->prepare("UPDATE users SET aktif = ? WHERE id = ?");
$up->execute([$aktif, $id]);

$pesan = $aktif ? "Akun '{$user['nama']}' berhasil diaktifkan kembali." : "Akun '{$user['nama']}' telah dinonaktifkan.";
set_flash('success', $pesan);
redirect('admin/pengguna.php');
