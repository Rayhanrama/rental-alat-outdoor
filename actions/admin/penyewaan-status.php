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
if (!in_array($status, $allowed, true)) {
    set_flash('danger', 'Status tidak valid.');
    redirect('admin/penyewaan.php');
}
// Penolakan maupun pembatalan wajib disertai alasan agar penyewa tahu sebabnya.
if (in_array($status, ['ditolak', 'dibatalkan'], true) && $alasan === '') {
    $label = $status === 'ditolak' ? 'penolakan' : 'pembatalan';
    set_flash('danger', 'Alasan ' . $label . ' wajib diisi.');
    redirect('admin/penyewaan.php');
}

$transitions = [
    'disetujui' => ['menunggu'],
    'ditolak' => ['menunggu'],
    'dipinjam' => ['disetujui'],
    'selesai' => ['dipinjam'],
    'dibatalkan' => ['disetujui'],
];
$requiredPhotos = [
    'dipinjam' => ['foto_serah_keluar_1', 'foto_serah_keluar_2'],
    'selesai' => ['foto_serah_kembali_1', 'foto_serah_kembali_2'],
];
$u = current_user();
$uploadedPaths = [];

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT kode, status FROM penyewaan WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $sewa = $stmt->fetch();
    if (!$sewa) {
        throw new RuntimeException('Data sewa tidak ditemukan.');
    }
    if (!in_array($sewa['status'], $transitions[$status], true)) {
        throw new RuntimeException('Transisi status tidak valid. Muat ulang data penyewaan.');
    }

    // Sebelum menyetujui, pastikan alat tidak maintenance dan stok masih mencukupi.
    if ($status === 'disetujui') {
        $itemStmt = $pdo->prepare('SELECT d.alat_id, d.jumlah, a.nama, a.stok AS stok_alat, a.status AS status_alat
                                   FROM penyewaan_detail d
                                   JOIN alat a ON a.id = d.alat_id
                                   WHERE d.penyewaan_id = ?');
        $itemStmt->execute([$id]);
        $itemsSewa = $itemStmt->fetchAll();
        if (!$itemsSewa) {
            throw new RuntimeException('Data item penyewaan tidak ditemukan.');
        }
        $totalPerAlat = [];
        $namaPerAlat = [];
        $stokPerAlat = [];
        foreach ($itemsSewa as $row) {
            $alatId = (int)$row['alat_id'];
            if ($row['status_alat'] === 'maintenance') {
                throw new RuntimeException("Alat '{$row['nama']}' sedang maintenance dan tidak dapat disetujui.");
            }
            $totalPerAlat[$alatId] = ($totalPerAlat[$alatId] ?? 0) + (int)$row['jumlah'];
            $namaPerAlat[$alatId] = $row['nama'];
            $stokPerAlat[$alatId] = (int)$row['stok_alat'];
        }
        foreach ($totalPerAlat as $alatId => $qty) {
            $sisa = hitung_sisa_stok($stokPerAlat[$alatId], hitung_stok_terpakai($pdo, (int)$alatId, $id));
            if ($qty > $sisa) {
                throw new RuntimeException("Stok '{$namaPerAlat[$alatId]}' tidak mencukupi untuk disetujui. Sisa tersedia {$sisa} unit, dibutuhkan {$qty} unit.");
            }
        }
    }

    $photoColumns = [];
    foreach ($requiredPhotos[$status] ?? [] as $field) {
        if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Dua foto bukti wajib diunggah untuk tahap ini.');
        }
        $upload = upload_image($_FILES[$field], 'serah-terima');
        if (!$upload['success']) {
            throw new RuntimeException('Gagal upload foto: ' . $upload['error']);
        }
        $uploadedPaths[] = $upload['path'];
        $photoColumns[] = $field;
    }

    $sql = 'UPDATE penyewaan SET status = ?, admin_id = ?';
    $params = [$status, $u['id']];
    foreach ($photoColumns as $column) {
        $sql .= ", `{$column}` = ?";
        $params[] = $uploadedPaths[array_search($column, $photoColumns, true)];
    }
    if (in_array($status, ['ditolak', 'dibatalkan'], true)) {
        $sql .= ', alasan_penolakan = ?';
        $params[] = $alasan;
    }
    $sql .= ' WHERE id = ? AND status = ?';
    $params[] = $id;
    $params[] = $sewa['status'];
    $up = $pdo->prepare($sql);
    $up->execute($params);
    if ($up->rowCount() !== 1) {
        throw new RuntimeException('Status penyewaan berubah. Muat ulang data.');
    }
    $pdo->commit();
    set_flash('success', "Status transaksi {$sewa['kode']} berhasil diubah menjadi '" . strtoupper($status) . "'.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    foreach ($uploadedPaths as $path) {
        if (strpos($path, 'http') === 0) continue;
        $fullPath = dirname(__DIR__, 2) . '/' . $path;
        if (is_file($fullPath)) @unlink($fullPath);
    }
    set_flash('danger', $e->getMessage());
}

redirect('admin/penyewaan.php');
