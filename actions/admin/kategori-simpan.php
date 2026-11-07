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
$isEdit = $id > 0;
$nama = trim($_POST['nama'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$gambarUrl = trim($_POST['gambar_url'] ?? '');

if (empty($nama)) {
    set_flash('danger', 'Nama kategori wajib diisi.');
    redirect('admin/kategori.php');
}

$slug = slugify($nama);

// Cek keunikan slug
$cekSql = "SELECT id FROM kategori WHERE slug = ?";
$cekParams = [$slug];
if ($isEdit) {
    $cekSql .= " AND id != ?";
    $cekParams[] = $id;
}
$cek = $pdo->prepare($cekSql);
$cek->execute($cekParams);
if ($cek->fetch()) {
    $slug .= '-' . rand(10, 99);
}

$gambar = $gambarUrl;
if (!empty($_FILES['gambar_file']['name'])) {
    $upload = upload_image($_FILES['gambar_file'], 'kategori');
    if ($upload['success']) {
        $gambar = $upload['path'];
    }
}

if ($isEdit) {
    if (empty($gambar)) {
        $old = $pdo->prepare("SELECT gambar FROM kategori WHERE id = ?");
        $old->execute([$id]);
        $gambar = $old->fetchColumn() ?: '';
    }
    $stmt = $pdo->prepare("UPDATE kategori SET nama = ?, slug = ?, deskripsi = ?, gambar = ? WHERE id = ?");
    $stmt->execute([$nama, $slug, $deskripsi, $gambar, $id]);
    set_flash('success', "Kategori '{$nama}' berhasil diperbarui.");
} else {
    $stmt = $pdo->prepare("INSERT INTO kategori (nama, slug, deskripsi, gambar) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nama, $slug, $deskripsi, $gambar]);
    set_flash('success', "Kategori baru '{$nama}' berhasil ditambahkan.");
}

redirect('admin/kategori.php');
