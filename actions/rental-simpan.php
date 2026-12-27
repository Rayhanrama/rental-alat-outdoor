<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/rental.php');
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan kadaluarsa. Silakan ajukan ulang.');
    redirect('pages/rental.php');
}

$u = current_user();
$mulai = trim($_POST['mulai'] ?? '');
$kembali = trim($_POST['kembali'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');
$nama = trim($_POST['nama'] ?? $u['nama']);
$wa = trim($_POST['wa'] ?? $u['no_wa']);

// Parsing items (bisa dari array items[] atau fallback single alat_id)
$rawItems = $_POST['items'] ?? [];
$items = [];

if (is_array($rawItems) && !empty($rawItems)) {
    foreach ($rawItems as $it) {
        $aid = (int)($it['alat_id'] ?? 0);
        $qty = max(1, (int)($it['jumlah'] ?? 1));
        if ($aid > 0) {
            // Gabung jika ada alat_id yang sama
            $items[$aid] = ($items[$aid] ?? 0) + $qty;
        }
    }
} elseif (!empty($_POST['alat_id'])) {
    $aid = (int)$_POST['alat_id'];
    $qty = max(1, (int)($_POST['jumlah'] ?? 1));
    if ($aid > 0) {
        $items[$aid] = $qty;
    }
}

if (empty($items)) {
    set_flash('danger', 'Silakan pilih minimal satu alat outdoor untuk disewa.');
    redirect('pages/rental.php');
}

if (empty($mulai) || empty($kembali)) {
    set_flash('danger', 'Tanggal mulai dan tanggal kembali wajib diisi.');
    redirect('pages/rental.php');
}

$today = date('Y-m-d');
if ($mulai < $today) {
    set_flash('danger', 'Tanggal mulai rental minimal hari ini (' . format_tanggal($today) . ').');
    redirect('pages/rental.php');
}

if ($kembali <= $mulai) {
    set_flash('danger', 'Tanggal pengembalian harus setelah tanggal mulai.');
    redirect('pages/rental.php');
}

$d1 = strtotime($mulai);
$d2 = strtotime($kembali);
$lamaHari = max(1, (int)round(($d2 - $d1) / 86400));

try {
    $pdo->beginTransaction();

    $totalBiaya = 0;
    $detailData = [];

    // Validasi & kunci semua alat
    foreach ($items as $alatId => $qty) {
        $stmt = $pdo->prepare("SELECT * FROM alat WHERE id = ? FOR UPDATE");
        $stmt->execute([$alatId]);
        $alat = $stmt->fetch();

        if (!$alat) {
            $pdo->rollBack();
            set_flash('danger', 'Salah satu alat yang dipilih tidak ditemukan.');
            redirect('pages/rental.php');
        }

        if ($alat['status'] === 'maintenance') {
            $pdo->rollBack();
            set_flash('danger', "Alat '{$alat['nama']}' sedang dalam masa perawatan (maintenance).");
            redirect('pages/rental.php');
        }

        $sisaStok = hitung_sisa_stok((int)$alat['stok'], hitung_stok_terpakai($pdo, (int)$alatId));
        if ($qty > $sisaStok) {
            $pdo->rollBack();
            set_flash('danger', "Stok alat '{$alat['nama']}' tidak mencukupi. Sisa stok tersedia: {$sisaStok} unit (diminta: {$qty} unit).");
            redirect('pages/rental.php');
        }

        $hargaSatuan = (int)$alat['harga_per_hari'];
        $subtotal = $hargaSatuan * $qty * $lamaHari;
        $totalBiaya += $subtotal;

        $detailData[] = [
            'alat_id'      => $alatId,
            'jumlah'       => $qty,
            'harga_satuan' => $hargaSatuan,
            'subtotal'     => $subtotal,
        ];
    }

    // Generate kode unik R-YYYYMMDD-XXXX
    do {
        $kode = 'R-' . date('Ymd') . '-' . sprintf('%04d', random_int(1, 9999));
        $cek = $pdo->prepare("SELECT id FROM penyewaan WHERE kode = ?");
        $cek->execute([$kode]);
    } while ($cek->fetch());

    // Insert Header Penyewaan
    $penyewaanId = db_insert_returning_id(
        $pdo,
        "INSERT INTO penyewaan 
        (kode, user_id, tanggal_mulai, tanggal_kembali, lama_hari, total, catatan, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu')",
        [
            $kode,
            $u['id'],
            $mulai,
            $kembali,
            $lamaHari,
            $totalBiaya,
            $catatan
        ]
    );

    // Insert Items Detail
    $insertDetail = $pdo->prepare("
        INSERT INTO penyewaan_detail 
        (penyewaan_id, alat_id, jumlah, harga_satuan, subtotal) 
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($detailData as $row) {
        $insertDetail->execute([
            $penyewaanId,
            $row['alat_id'],
            $row['jumlah'],
            $row['harga_satuan'],
            $row['subtotal']
        ]);
    }

    // Update info kontak user jika berubah
    if (!empty($nama) && !empty($wa)) {
        $up = $pdo->prepare("UPDATE users SET nama = ?, no_wa = ? WHERE id = ?");
        $up->execute([$nama, $wa, $u['id']]);
        $_SESSION['user']['nama'] = $nama;
        $_SESSION['user']['no_wa'] = $wa;
    }

    $pdo->commit();

    // Kosongkan daftar sewa setelah berhasil diajukan
    unset($_SESSION['daftar_sewa']);

    set_flash('success', "Pengajuan rental {$kode} (" . count($detailData) . " item) berhasil dibuat! Total: " . rupiah($totalBiaya));
    redirect('pages/riwayat.php');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Terjadi kesalahan sistem: ' . $e->getMessage());
    redirect('pages/rental.php');
}
