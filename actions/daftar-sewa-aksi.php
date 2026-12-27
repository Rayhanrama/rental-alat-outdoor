<?php
require_once __DIR__ . '/../includes/init.php';

// Inisialisasi session array jika belum ada
if (!isset($_SESSION['daftar_sewa']) || !is_array($_SESSION['daftar_sewa'])) {
    $_SESSION['daftar_sewa'] = [];
}

$action = trim($_POST['aksi'] ?? $_GET['aksi'] ?? 'tambah');
$alatId = (int)($_POST['alat_id'] ?? $_GET['alat_id'] ?? 0);
$jumlah = max(1, (int)($_POST['jumlah'] ?? $_GET['jumlah'] ?? 1));
$redirectTarget = $_POST['redirect'] ?? $_GET['redirect'] ?? ($_SERVER['HTTP_REFERER'] ?? url('pages/katalog.php'));

if ($action === 'tambah') {
    if ($alatId <= 0) {
        set_flash('danger', 'Alat outdoor tidak valid.');
        redirect($redirectTarget);
    }

    $stmt = $pdo->prepare("SELECT id, nama, status, stok FROM alat WHERE id = ?");
    $stmt->execute([$alatId]);
    $alat = $stmt->fetch();

    if (!$alat) {
        set_flash('danger', 'Alat outdoor tidak ditemukan.');
        redirect($redirectTarget);
    }

    if ($alat['status'] === 'maintenance') {
        set_flash('danger', "Alat '{$alat['nama']}' sedang maintenance dan tidak bisa disewa.");
        redirect($redirectTarget);
    }

    $tersedia = hitung_sisa_stok((int)$alat['stok'], hitung_stok_terpakai($pdo, $alatId));
    if ($tersedia <= 0) {
        set_flash('warning', "'{$alat['nama']}' sedang disewa (tersedia: 0 unit).");
        redirect($redirectTarget);
    }

    // Tambahkan atau akumulasi jumlah
    $current = (int)($_SESSION['daftar_sewa'][$alatId] ?? 0);
    $newTotal = $current + $jumlah;

    if ($newTotal > $tersedia) {
        $newTotal = $tersedia;
        $_SESSION['daftar_sewa'][$alatId] = $newTotal;
        set_flash('warning', "Jumlah '{$alat['nama']}' disesuaikan dengan stok tersedia ({$tersedia} unit).");
    } else {
        $_SESSION['daftar_sewa'][$alatId] = $newTotal;
        set_flash('success', "{$jumlah}x '{$alat['nama']}' berhasil dimasukkan ke Daftar Sewa!");
    }

    redirect($redirectTarget);
}

if ($action === 'hapus') {
    if (isset($_SESSION['daftar_sewa'][$alatId])) {
        unset($_SESSION['daftar_sewa'][$alatId]);
        set_flash('info', 'Alat telah dihapus dari Daftar Sewa.');
    }
    redirect($redirectTarget);
}

if ($action === 'update') {
    if ($alatId > 0 && isset($_SESSION['daftar_sewa'][$alatId])) {
        $stmt = $pdo->prepare("SELECT stok FROM alat WHERE id = ?");
        $stmt->execute([$alatId]);
        $alat = $stmt->fetch();
        if ($alat) {
            $tersedia = hitung_sisa_stok((int)$alat['stok'], hitung_stok_terpakai($pdo, $alatId));
            $_SESSION['daftar_sewa'][$alatId] = min($jumlah, max(1, $tersedia));
        }
    }
    redirect($redirectTarget);
}

if ($action === 'kosongkan') {
    $_SESSION['daftar_sewa'] = [];
    set_flash('info', 'Daftar Sewa telah dikosongkan.');
    redirect($redirectTarget);
}

redirect($redirectTarget);
