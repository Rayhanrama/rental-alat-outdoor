<?php
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa. Silakan coba lagi.');
    redirect('register.php');
}

$nama = trim($_POST['nama'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$no_wa = trim($_POST['no_wa'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

if (empty($nama) || empty($email) || empty($no_wa) || empty($alamat) || empty($password)) {
    set_flash('danger', 'Semua kolom bertanda bintang (*) wajib diisi.');
    redirect('register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('danger', 'Format alamat email tidak valid.');
    redirect('register.php');
}

if (strlen($password) < 6) {
    set_flash('danger', 'Kata sandi minimal 6 karakter.');
    redirect('register.php');
}

if ($password !== $password_confirm) {
    set_flash('danger', 'Konfirmasi kata sandi tidak cocok.');
    redirect('register.php');
}

// Cek apakah email sudah terdaftar
$check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$check->execute([$email]);
if ($check->fetch()) {
    set_flash('danger', 'Email sudah terdaftar. Silakan gunakan email lain atau login.');
    redirect('register.php');
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$insert = $pdo->prepare("INSERT INTO users (nama, email, password_hash, no_wa, alamat, role, aktif) VALUES (?, ?, ?, ?, ?, 'penyewa', 1)");
$insert->execute([$nama, $email, $hash, $no_wa, $alamat]);

$newUserId = (int)$pdo->lastInsertId();
$newUser = [
    'id'    => $newUserId,
    'nama'  => $nama,
    'email' => $email,
    'no_wa' => $no_wa,
    'role'  => 'penyewa',
];

login_user($newUser);
set_flash('success', 'Akun berhasil dibuat! Selamat datang di RimbaRent, ' . $nama . '.');
redirect('index.php');
