<?php
require_once __DIR__ . '/../includes/functions.php';

function check(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$schema = file_get_contents(__DIR__ . '/../database/rimbarent.sql');
$migration = file_get_contents(__DIR__ . '/../database/migrasi_bukti_serah_terima.sql');
$photoColumns = ['foto_serah_keluar_1', 'foto_serah_keluar_2', 'foto_serah_kembali_1', 'foto_serah_kembali_2'];
foreach ($photoColumns as $column) {
    check(str_contains($schema, "`{$column}` VARCHAR(500) NULL"), "fresh schema contains {$column}");
    check(str_contains($migration, $column), "migration contains {$column}");
}
check(str_contains($migration, 'information_schema.COLUMNS'), 'migration guards existing columns');

check(kode_alat_berikutnya([]) === 'P1', 'empty inventory starts at P1');
check(kode_alat_berikutnya(['P12', 'P2', 'TND-99']) === 'P13', 'P numeric maximum increments');
check(kode_alat_berikutnya(['p99', 'P-100', 'TND-2']) === 'P1', 'non-matching codes ignored');
check(substr_count(file_get_contents(__DIR__ . '/../admin/penyewaan-modal.php'), 'SELECT p.*,') === 1, 'modal selects rental proof columns once through p.*');

$editHandler = file_get_contents(__DIR__ . '/../actions/rental-edit-simpan.php');
check(str_contains($editHandler, "WHERE id = ? AND user_id = ? AND status = 'menunggu'"), 'edit update scopes owner and pending status');
check(str_contains($editHandler, 'if ($update->rowCount() === 0)') && str_contains($editHandler, "SELECT 1 FROM penyewaan WHERE id = ? AND user_id = ? AND status = 'menunggu'"), 'no-op edit accepted only while pending and owned');
check(str_contains($editHandler, 'DELETE FROM penyewaan_detail'), 'edit replaces old detail rows transactionally');
check(str_contains($editHandler, 'hitung_stok_terpakai'), 'edit rechecks current stock');
$codeHandler = file_get_contents(__DIR__ . '/../actions/admin/alat-simpan.php');
check(str_contains($codeHandler, "SELECT id FROM alat ORDER BY id DESC LIMIT 1 FOR UPDATE"), 'new asset numbering locks inventory');
check(str_contains($codeHandler, "'23000'") && str_contains($codeHandler, "'23505'"), 'asset code uniqueness conflict handled for MySQL and PostgreSQL');

$statusHandler = file_get_contents(__DIR__ . '/../actions/admin/penyewaan-status.php');
check(str_contains($statusHandler, "'disetujui' => ['menunggu']"), 'approval only allowed from pending');
check(str_contains($statusHandler, "'dipinjam' => ['disetujui']"), 'handover only allowed from approved');
check(str_contains($statusHandler, "'selesai' => ['dipinjam']"), 'return only allowed from borrowed');
check(str_contains($statusHandler, "WHERE id = ? AND status = ?"), 'status update checks previous state');
check(str_contains($statusHandler, "if (!\$upload['success'])"), 'failed image upload aborts status change');

check(status_sewa_bisa_diedit('menunggu'), 'pending rental editable');
check(!status_sewa_bisa_diedit('disetujui'), 'approved rental locked');
check(!status_sewa_bisa_diedit('dipinjam'), 'borrowed rental locked');
check(data_tanggal_sewa_valid('2026-12-06', '2026-12-07', '2026-12-06'), 'valid date range accepted');
check(!data_tanggal_sewa_valid('2026-02-30', '2026-03-10', '2026-02-01'), 'impossible calendar date rejected');
check(!data_tanggal_sewa_valid('2026-12-06', '2026-12-06', '2026-12-06'), 'same-day return rejected');
check(!data_tanggal_sewa_valid('2026-12-05', '2026-12-07', '2026-12-06'), 'past start rejected');
check(items_sewa_valid([['alat_id' => 1, 'jumlah' => 2]]), 'positive item accepted');
check(!items_sewa_valid([['alat_id' => 1, 'jumlah' => 0]]), 'zero quantity rejected');

$statusHandler = file_get_contents(__DIR__ . '/../actions/admin/penyewaan-status.php');
foreach (['foto_serah_keluar_1', 'foto_serah_keluar_2', 'foto_serah_kembali_1', 'foto_serah_kembali_2'] as $field) {
    check(str_contains($statusHandler, $field), "status handler processes {$field}");
}
$history = file_get_contents(__DIR__ . '/../pages/riwayat.php');
foreach ($photoColumns as $column) {
    check(str_contains($history, $column), "history displays {$column}");
}

$category = file_get_contents(__DIR__ . '/../admin/kategori.php');
$adminCss = file_get_contents(__DIR__ . '/../css/admin.css');
check(str_contains($category, 'kategori-layout'), 'category page uses responsive layout class');
check(str_contains($adminCss, '.kategori-layout'), 'admin CSS styles category layout');

// Global stock calculation checks (menunggu, disetujui, dipinjam hold stock across all dates)
check(status_sewa_menahan_stok() === ['menunggu', 'disetujui', 'dipinjam'], 'pending, approved, and borrowed statuses hold stock');
check(hitung_sisa_stok(5, 2) === 3, 'available stock subtracts active units');
check(hitung_sisa_stok(2, 5) === 0, 'available stock never goes negative');

$memPdo = new PDO('sqlite::memory:');
$memPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$memPdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$memPdo->exec('CREATE TABLE alat (id INTEGER PRIMARY KEY, stok INTEGER NOT NULL, status TEXT NOT NULL)');
$memPdo->exec('CREATE TABLE penyewaan (id INTEGER PRIMARY KEY, tanggal_mulai TEXT NOT NULL, tanggal_kembali TEXT NOT NULL, status TEXT NOT NULL)');
$memPdo->exec('CREATE TABLE penyewaan_detail (id INTEGER PRIMARY KEY, penyewaan_id INTEGER NOT NULL, alat_id INTEGER NOT NULL, jumlah INTEGER NOT NULL)');

$memPdo->exec("INSERT INTO alat (id, stok, status) VALUES (1, 3, 'tersedia'), (2, 4, 'maintenance'), (3, 2, 'tersedia')");
$memPdo->exec("INSERT INTO penyewaan (id, tanggal_mulai, tanggal_kembali, status) VALUES
    (1, '2026-12-23', '2026-12-25', 'menunggu'),
    (2, '2026-12-24', '2026-12-26', 'dipinjam'),
    (3, '2026-12-23', '2026-12-25', 'selesai'),
    (4, '2026-12-23', '2026-12-25', 'ditolak'),
    (5, '2026-12-23', '2026-12-25', 'dibatalkan'),
    (6, '2027-01-10', '2027-01-12', 'menunggu')");
$memPdo->exec("INSERT INTO penyewaan_detail (id, penyewaan_id, alat_id, jumlah) VALUES
    (1, 1, 1, 1),
    (2, 2, 1, 1),
    (3, 3, 1, 2),
    (4, 4, 1, 2),
    (5, 5, 1, 2),
    (6, 6, 3, 2)");

check(hitung_sisa_stok(3, hitung_stok_terpakai($memPdo, 1)) === 1, 'menunggu and dipinjam reduce available stock from 3 to 1 while selesai/ditolak/dibatalkan do not');
check(hitung_sisa_stok(2, hitung_stok_terpakai($memPdo, 3)) === 0, 'future-dated menunggu booking of 2/2 ransel leaves 0 available stock');
check(hitung_sisa_stok(2, hitung_stok_terpakai($memPdo, 3, 6)) === 2, 'excluding own pending rental restores stock for edit/approval');

$memPdo->exec("UPDATE penyewaan SET status = 'ditolak' WHERE id = 6");
check(hitung_sisa_stok(2, hitung_stok_terpakai($memPdo, 3)) === 2, 'rejecting pending rental restores available stock to 2');

$batch = stok_terpakai_semua($memPdo);
check(($batch[1] ?? 0) === 2 && ($batch[3] ?? 0) === 0, 'batch global stock helper computes active units accurately');

foreach ([
    'index.php',
    'pages/katalog.php',
    'pages/detail.php',
    'pages/rental.php',
    'admin/alat.php',
    'admin/index.php',
    'admin/penyewaan-modal.php',
] as $view) {
    $src = file_get_contents(__DIR__ . '/../' . $view);
    check(str_contains($src, 'hitung_sisa_stok'), "{$view} uses global available stock helper");
}

$rentalPage = file_get_contents(__DIR__ . '/../pages/rental.php');
check(str_contains($rentalPage, 'stok_terpakai_semua'), 'rental form uses global available stock');
check(str_contains($rentalPage, 'actions/cek-stok.php'), 'rental form refreshes stock dynamically');

$cartAction = file_get_contents(__DIR__ . '/../actions/daftar-sewa-aksi.php');
check(str_contains($cartAction, 'hitung_stok_terpakai'), 'daftar-sewa-aksi validates against global available stock');

$modalSrc = file_get_contents(__DIR__ . '/../admin/penyewaan-modal.php');
check(str_contains($modalSrc, 'Stok tersedia:'), 'rental modal shows remaining stock per item');
check(str_contains($statusHandler, 'hitung_stok_terpakai'), 'approval rechecks stock availability');
check(str_contains($statusHandler, 'tidak mencukupi untuk disetujui'), 'approval blocks insufficient stock');

$detailPage = file_get_contents(__DIR__ . '/../pages/detail.php');
check(str_contains($detailPage, 'Stok Tersedia'), 'detail page displays available stock');

// Vercel + Supabase compatibility checks
$vercelJson = json_decode(file_get_contents(__DIR__ . '/../vercel.json'), true);
check(is_array($vercelJson) && !empty($vercelJson['functions']['api/index.php']['runtime']), 'vercel.json configures vercel-php runtime');
check(is_file(__DIR__ . '/../api/index.php'), 'Vercel router api/index.php exists');

$pgSchema = file_get_contents(__DIR__ . '/../database/supabase_postgres.sql');
foreach (['CREATE TABLE users', 'CREATE TABLE kategori', 'CREATE TABLE alat', 'CREATE TABLE penyewaan', 'CREATE TABLE penyewaan_detail', 'CREATE TABLE sessions', 'setval('] as $pgToken) {
    check(str_contains($pgSchema, $pgToken), "Supabase schema contains {$pgToken}");
}

$initPhp = file_get_contents(__DIR__ . '/../includes/init.php');
check(str_contains($initPhp, 'pgsql:') && str_contains($initPhp, 'DbSessionHandler'), 'init.php supports pgsql driver and DB session handler');

$functionsPhp = file_get_contents(__DIR__ . '/../includes/functions.php');
check(str_contains($functionsPhp, 'SUPABASE_URL') && str_contains($functionsPhp, 'STRING_AGG'), 'functions.php supports Supabase Storage and PostgreSQL aggregation');

require_once __DIR__ . '/../includes/db_session.php';
$memPdo->exec('CREATE TABLE sessions (id TEXT PRIMARY KEY, data TEXT NOT NULL, last_activity INTEGER NOT NULL)');
$sessionHandler = new DbSessionHandler($memPdo);
check($sessionHandler->write('sess-1', 'user|s:4:"test";') === true, 'DbSessionHandler writes session');
check($sessionHandler->read('sess-1') === 'user|s:4:"test";', 'DbSessionHandler reads session');
check($sessionHandler->destroy('sess-1') === true && $sessionHandler->read('sess-1') === '', 'DbSessionHandler destroys session');

$alatForm = file_get_contents(__DIR__ . '/../admin/alat-form.php');
check(str_contains($alatForm, 'id="kode" name="kode"'), 'alat-form submits kode on edit');

fwrite(STDOUT, "PASS: feature checks\n");
