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
check(str_contains($editHandler, 'hitung_stok_tersedia'), 'edit rechecks current stock');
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

// Dynamic stock calculation checks with SQLite in-memory DB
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
    (5, '2026-12-23', '2026-12-25', 'dibatalkan')");
$memPdo->exec("INSERT INTO penyewaan_detail (id, penyewaan_id, alat_id, jumlah) VALUES
    (1, 1, 1, 1),
    (2, 2, 1, 1),
    (3, 3, 1, 2),
    (4, 4, 1, 2),
    (5, 5, 1, 2)");

check(hitung_stok_tersedia($memPdo, 1, '2026-12-23', '2026-12-24') === 2, 'today rental reduces available stock from 3 to 2');
check(hitung_stok_tersedia($memPdo, 1, '2026-12-24', '2026-12-25') === 1, 'overlapping rentals reduce available stock to 1');
check(hitung_stok_tersedia($memPdo, 1, '2026-12-26', '2026-12-28') === 3, 'non-overlapping future dates retain full stock');
check(hitung_stok_tersedia($memPdo, 1, '2026-12-23', '2026-12-24', 1) === 3, 'excluding own rental restores stock during edit');
check(hitung_stok_tersedia($memPdo, 2, '2026-12-23', '2026-12-25') === 0, 'maintenance tool always has 0 available stock');

$batch = hitung_semua_stok_tersedia($memPdo, '2026-12-23', '2026-12-25');
check(($batch[1] ?? -1) === 1 && ($batch[2] ?? -1) === 0 && ($batch[3] ?? -1) === 2, 'batch stock helper computes all tool stocks accurately');

$rentalPage = file_get_contents(__DIR__ . '/../pages/rental.php');
check(str_contains($rentalPage, 'hitung_semua_stok_tersedia'), 'rental form uses available stock instead of raw total stock');
check(str_contains($rentalPage, 'actions/cek-stok.php'), 'rental form refreshes stock dynamically by selected dates');

$cartAction = file_get_contents(__DIR__ . '/../actions/daftar-sewa-aksi.php');
check(str_contains($cartAction, 'hitung_stok_hari_ini'), 'daftar-sewa-aksi validates against available stock');

$adminAlat = file_get_contents(__DIR__ . '/../admin/alat.php');
check(str_contains($adminAlat, 'hitung_semua_stok_tersedia'), 'admin alat page displays available vs total stock');

$detailPage = file_get_contents(__DIR__ . '/../pages/detail.php');
check(str_contains($detailPage, 'Stok Tersedia Hari Ini'), 'detail page displays available stock today');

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
