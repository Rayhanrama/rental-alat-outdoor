<?php
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa. Silakan coba lagi.');
    redirect('login.php');
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    set_flash('danger', 'Email dan kata sandi wajib diisi.');
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    set_flash('danger', 'Email atau kata sandi tidak cocok.');
    redirect('login.php');
}

if ((int)$user['aktif'] !== 1) {
    set_flash('danger', 'Akun Anda telah dinonaktifkan oleh Administrator. Hubungi kami untuk bantuan.');
    redirect('login.php');
}

login_user($user);

$target = $_SESSION['redirect_after_login'] ?? null;
unset($_SESSION['redirect_after_login']);

if ($user['role'] === 'admin') {
    set_flash('success', 'Selamat datang kembali, Administrator!');
    redirect('admin/index.php');
} else {
    set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
    if ($target && strpos($target, 'http') === false) {
        redirect($target);
    } else {
        redirect('index.php');
    }
}
