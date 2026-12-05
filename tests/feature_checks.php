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
check(str_contains($codeHandler, "if (\$e->getCode() === '23000')"), 'asset code uniqueness conflict handled');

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

fwrite(STDOUT, "PASS: feature checks\n");
