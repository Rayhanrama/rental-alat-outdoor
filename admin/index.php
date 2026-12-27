<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'dashboard';
$adminTitle = 'Dashboard — RimbaRent Admin';
$adminPageHeader = 'Ringkasan Dashboard';

// Statistik
$totalAlat = (int)$pdo->query("SELECT COUNT(*) FROM alat")->fetchColumn();
$totalStok = (int)$pdo->query("SELECT COALESCE(SUM(stok), 0) FROM alat")->fetchColumn();
$terpakaiMap = stok_terpakai_semua($pdo);
$stokTersediaHariIni = 0;
foreach ($pdo->query("SELECT id, stok, status FROM alat")->fetchAll() as $row) {
    if ($row['status'] === 'maintenance') continue;
    $stokTersediaHariIni += hitung_sisa_stok((int)$row['stok'], $terpakaiMap[(int)$row['id']] ?? 0);
}
$menungguCount = (int)$pdo->query("SELECT COUNT(*) FROM penyewaan WHERE status = 'menunggu'")->fetchColumn();
$dipinjamCount = (int)$pdo->query("SELECT COUNT(*) FROM penyewaan WHERE status = 'dipinjam'")->fetchColumn();
$totalSelesai = (int)$pdo->query("SELECT COUNT(*) FROM penyewaan WHERE status = 'selesai'")->fetchColumn();
$totalPendapatan = (int)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM penyewaan WHERE status = 'selesai'")->fetchColumn();
$totalPenyewa = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'penyewa'")->fetchColumn();

// 6 Transaksi Terbaru
$ringkasanSql = db_ringkasan_alat_sql($pdo);
$latestRentals = $pdo->query("
    SELECT p.*, u.nama AS nama_penyewa, u.no_wa,
           {$ringkasanSql} AS ringkasan_alat,
           (SELECT COALESCE(SUM(d.jumlah), 0)
            FROM penyewaan_detail d
            WHERE d.penyewaan_id = p.id) AS total_unit
    FROM penyewaan p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.id DESC 
    LIMIT 6
")->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<!-- STATS CARDS -->
<div class="stats-grid">
  <div class="stat-box">
    <div class="stat-box__icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= $totalAlat ?></div>
      <div class="stat-box__lbl"><?= $stokTersediaHariIni ?> Tersedia / <?= $totalStok ?> Total Unit</div>
    </div>
  </div>

  <div class="stat-box">
    <div class="stat-box__icon" style="background:var(--busy-bg);color:oklch(42% 0.13 60);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= $menungguCount ?></div>
      <div class="stat-box__lbl">Menunggu Konfirmasi</div>
    </div>
  </div>

  <div class="stat-box">
    <div class="stat-box__icon" style="background:var(--cream);color:var(--forest);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= $dipinjamCount ?></div>
      <div class="stat-box__lbl">Sedang Dipinjam</div>
    </div>
  </div>

  <div class="stat-box">
    <div class="stat-box__icon" style="background:var(--ok-bg);color:oklch(34% 0.11 148);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= rupiah($totalPendapatan) ?></div>
      <div class="stat-box__lbl"><?= $totalSelesai ?> Selesai Sewa</div>
    </div>
  </div>
</div>

<!-- LATEST TRANSACTIONS -->
<div class="admin-card">
  <div class="admin-card__head">
    <h3 class="admin-card__title">Transaksi Rental Terbaru</h3>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/penyewaan.php') ?>">Lihat Semua Transaksi &rarr;</a>
  </div>

  <?php if (empty($latestRentals)): ?>
    <p class="text-muted">Belum ada data transaksi rental.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Penyewa</th>
            <th>Alat</th>
            <th>Tanggal Sewa</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($latestRentals as $r): ?>
            <?php $st = status_sewa_badge($r['status']); ?>
            <tr>
              <td><strong><?= e($r['kode']) ?></strong></td>
              <td>
                <div><b><?= e($r['nama_penyewa']) ?></b></div>
                <small class="text-muted"><?= e($r['no_wa']) ?></small>
              </td>
              <td>
                <div><b><?= e($r['ringkasan_alat'] ?: 'Alat outdoor') ?></b></div>
                <small class="text-muted"><?= $r['total_unit'] ?> total unit</small>
              </td>
              <td>
                <small><?= format_tanggal($r['tanggal_mulai']) ?> s/d <?= format_tanggal($r['tanggal_kembali']) ?></small>
                <div><small class="text-muted"><?= $r['lama_hari'] ?> hari</small></div>
              </td>
              <td><strong><?= rupiah($r['total']) ?></strong></td>
              <td>
                <span class="badge <?= $st['cls'] ?>"><span class="badge__dot"></span><?= $st['text'] ?></span>
              </td>
              <td>
                <a class="btn btn--ghost btn--sm" href="<?= url('admin/penyewaan.php') ?>">Kelola</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
