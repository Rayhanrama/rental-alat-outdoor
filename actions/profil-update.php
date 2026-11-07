<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/profil.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan tidak valid.');
    redirect('pages/profil.php');
}

$u = current_user();
$nama = trim($_POST['nama'] ?? '');
$no_wa = trim($_POST['no_wa'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$passBaru = $_POST['password_baru'] ?? '';
$passKonf = $_POST['password_konfirmasi'] ?? '';

if (empty($nama) || empty($no_wa)) {
    set_flash('danger', 'Nama lengkap dan nomor WhatsApp wajib diisi.');
    redirect('pages/profil.php');
}

if (!empty($passBaru)) {
    if (strlen($passBaru) < 6) {
        set_flash('danger', 'Kata sandi baru minimal 6 karakter.');
        redirect('pages/profil.php');
    }
    if ($passBaru !== $passKonf) {
        set_flash('danger', 'Konfirmasi kata sandi baru tidak cocok.');
        redirect('pages/profil.php');
    }
    $hash = password_hash($passBaru, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET nama = ?, no_wa = ?, alamat = ?, password_hash = ? WHERE id = ?");
    $stmt->execute([$nama, $no_wa, $alamat, $hash, $u['id']]);
} else {
    $stmt = $pdo->prepare("UPDATE users SET nama = ?, no_wa = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama, $no_wa, $alamat, $u['id']]);
}

// Update session user name
$_SESSION['user']['nama'] = $nama;
$_SESSION['user']['no_wa'] = $no_wa;

set_flash('success', 'Profil berhasil diperbarui!');
redirect('pages/profil.php');
