<?php
// ponytail: auth berbasis PHP session native, upgrade ke JWT/OAuth jika bikin mobile app API

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']['id']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function is_penyewa(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'penyewa';
}

function login_user(array $user): void {
    // Regenerasi session ID cegah session fixation
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int)$user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'no_wa' => $user['no_wa'],
        'role'  => $user['role'],
    ];
}

function logout_user(): void {
    $_SESSION['user'] = null;
    unset($_SESSION['user']);
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function require_login(?string $redirectBack = null): void {
    if (!is_logged_in()) {
        $target = $redirectBack ?? ($_SERVER['REQUEST_URI'] ?? '/');
        $_SESSION['redirect_after_login'] = $target;
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        redirect('login.php');
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak! Halaman ini hanya untuk Administrator.');
        redirect('index.php');
    }
}

function require_penyewa(): void {
    require_login();
    if (!is_penyewa()) {
        set_flash('warning', 'Halaman ini khusus untuk penyewa.');
        redirect('index.php');
    }
}

function require_guest(): void {
    if (is_logged_in()) {
        if (is_admin()) {
            redirect('admin/index.php');
        } else {
            redirect('index.php');
        }
    }
}
