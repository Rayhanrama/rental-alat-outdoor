<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pages/riwayat.php');
if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa.');
    redirect('pages/riwayat.php');
}

$user = current_user();
$sewaId = (int)($_POST['penyewaan_id'] ?? 0);
$mulai = trim($_POST['mulai'] ?? '');
$kembali = trim($_POST['kembali'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');
$rawItems = $_POST['items'] ?? [];
$items = [];
if (is_array($rawItems)) {
    foreach ($rawItems as $key => $item) {
        if (is_array($item)) {
            $alatId = (int)($item['alat_id'] ?? (is_numeric($key) ? $key : 0));
            $jumlah = (int)($item['jumlah'] ?? 0);
        } else {
            $alatId = is_numeric($key) ? (int)$key : 0;
            $jumlah = (int)$item;
        }
        if ($alatId > 0) $items[$alatId] = ($items[$alatId] ?? 0) + $jumlah;
    }
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM penyewaan WHERE id = ? AND user_id = ? FOR UPDATE');
    $stmt->execute([$sewaId, $user['id']]);
    $sewa = $stmt->fetch();
    if (!$sewa || !status_sewa_bisa_diedit($sewa['status'])) {
        throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses admin.');
    }
    if (!data_tanggal_sewa_valid($mulai, $kembali, date('Y-m-d'))) {
        throw new RuntimeException('Tanggal sewa tidak valid. Tanggal kembali harus setelah tanggal mulai.');
    }
    if (!items_sewa_valid(array_map(static fn($aid, $qty) => ['alat_id' => $aid, 'jumlah' => $qty], array_keys($items), $items))) {
        throw new RuntimeException('Pilih minimal satu alat dengan jumlah minimal satu.');
    }

    $lamaHari = (int)((strtotime($kembali) - strtotime($mulai)) / 86400);
    $detailData = [];
    $total = 0;
    $alatIds = array_keys($items);
    sort($alatIds, SORT_NUMERIC);
    foreach ($alatIds as $alatId) {
        $qty = $items[$alatId];
        if ($qty <= 0) {
            throw new RuntimeException('Jumlah alat harus minimal satu.');
        }
        $alatStmt = $pdo->prepare('SELECT * FROM alat WHERE id = ? FOR UPDATE');
        $alatStmt->execute([$alatId]);
        $alat = $alatStmt->fetch();
        if (!$alat || $alat['status'] !== 'tersedia') {
            throw new RuntimeException('Alat yang dipilih tidak tersedia.');
        }
        $tersedia = hitung_sisa_stok((int)$alat['stok'], hitung_stok_terpakai($pdo, (int)$alatId, $sewaId));
        if ($qty > $tersedia) {
            throw new RuntimeException("Stok '{$alat['nama']}' tersisa {$tersedia} unit.");
        }
        $harga = (int)$alat['harga_per_hari'];
        $subtotal = $harga * $qty * $lamaHari;
        $total += $subtotal;
        $detailData[] = [$alatId, $qty, $harga, $subtotal];
    }

    $pdo->prepare('DELETE FROM penyewaan_detail WHERE penyewaan_id = ?')->execute([$sewaId]);
    $insert = $pdo->prepare('INSERT INTO penyewaan_detail (penyewaan_id, alat_id, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)');
    foreach ($detailData as [$alatId, $qty, $harga, $subtotal]) {
        $insert->execute([$sewaId, $alatId, $qty, $harga, $subtotal]);
    }
    $update = $pdo->prepare("UPDATE penyewaan SET tanggal_mulai = ?, tanggal_kembali = ?, lama_hari = ?, total = ?, catatan = ? WHERE id = ? AND user_id = ? AND status = 'menunggu'");
    $update->execute([$mulai, $kembali, $lamaHari, $total, $catatan, $sewaId, $user['id']]);
    if ($update->rowCount() === 0) {
        $stillEditable = $pdo->prepare("SELECT 1 FROM penyewaan WHERE id = ? AND user_id = ? AND status = 'menunggu'");
        $stillEditable->execute([$sewaId, $user['id']]);
        if (!$stillEditable->fetchColumn()) throw new RuntimeException('Pengajuan berubah. Muat ulang halaman.');
    }
    $pdo->commit();
    set_flash('success', 'Pengajuan sewa berhasil diperbarui.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('danger', $e->getMessage());
}
redirect('pages/riwayat.php');
