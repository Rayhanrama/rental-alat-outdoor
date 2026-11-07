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
$isEdit = $id > 0;

$kode = strtoupper(trim($_POST['kode'] ?? ''));
$nama = trim($_POST['nama'] ?? '');
$kategoriId = (int)($_POST['kategori_id'] ?? 0);
$hargaPerHari = max(1000, (int)($_POST['harga_per_hari'] ?? 0));
$stok = max(0, (int)($_POST['stok'] ?? 0));
$status = in_array($_POST['status'] ?? '', ['tersedia', 'maintenance']) ? $_POST['status'] : 'tersedia';
$kondisi = trim($_POST['kondisi'] ?? 'Baik');
$kapasitas = trim($_POST['kapasitas'] ?? '');
$berat = trim($_POST['berat'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$gambarUrl = trim($_POST['gambar_url'] ?? '');
$populer = !empty($_POST['populer']) ? 1 : 0;

if (empty($kode) || empty($nama) || $kategoriId <= 0) {
    set_flash('danger', 'Kode, nama alat, dan kategori wajib diisi.');
    redirect($isEdit ? 'admin/alat-form.php?id=' . $id : 'admin/alat-form.php');
}

// Cek keunikan kode
$cekSql = "SELECT id FROM alat WHERE kode = ?";
$cekParams = [$kode];
if ($isEdit) {
    $cekSql .= " AND id != ?";
    $cekParams[] = $id;
}
$cek = $pdo->prepare($cekSql);
$cek->execute($cekParams);
if ($cek->fetch()) {
    set_flash('danger', "Kode alat '{$kode}' sudah digunakan oleh produk lain.");
    redirect($isEdit ? 'admin/alat-form.php?id=' . $id : 'admin/alat-form.php');
}

// Handle gambar
$gambar = $gambarUrl;
if (!empty($_FILES['gambar_file']['name'])) {
    $upload = upload_image($_FILES['gambar_file'], 'alat');
    if ($upload['success']) {
        $gambar = $upload['path'];
    } else {
        set_flash('danger', 'Gagal upload foto: ' . $upload['error']);
        redirect($isEdit ? 'admin/alat-form.php?id=' . $id : 'admin/alat-form.php');
    }
}

if ($isEdit) {
    if (empty($gambar)) {
        // Ambil gambar lama jika tidak diganti
        $old = $pdo->prepare("SELECT gambar FROM alat WHERE id = ?");
        $old->execute([$id]);
        $gambar = $old->fetchColumn() ?: '';
    }

    $stmt = $pdo->prepare("
        UPDATE alat SET 
          kode = ?, nama = ?, kategori_id = ?, harga_per_hari = ?, stok = ?, 
          status = ?, kondisi = ?, kapasitas = ?, berat = ?, deskripsi = ?, 
          gambar = ?, populer = ? 
        WHERE id = ?
    ");
    $stmt->execute([
        $kode, $nama, $kategoriId, $hargaPerHari, $stok,
        $status, $kondisi, $kapasitas, $berat, $deskripsi,
        $gambar, $populer, $id
    ]);
    set_flash('success', "Data alat '{$nama}' berhasil diperbarui.");
} else {
    $stmt = $pdo->prepare("
        INSERT INTO alat 
          (kode, nama, kategori_id, harga_per_hari, stok, status, kondisi, kapasitas, berat, deskripsi, gambar, populer) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $kode, $nama, $kategoriId, $hargaPerHari, $stok,
        $status, $kondisi, $kapasitas, $berat, $deskripsi,
        $gambar, $populer
    ]);
    set_flash('success', "Alat baru '{$nama}' berhasil ditambahkan ke katalog.");
}

redirect('admin/alat.php');
