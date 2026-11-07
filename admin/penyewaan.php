<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'penyewaan';
$adminTitle = 'Transaksi Sewa — RimbaRent Admin';
$adminPageHeader = 'Manajemen Transaksi Sewa';

$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

$sql = "
    SELECT p.*, u.nama AS nama_penyewa, u.email AS email_penyewa, u.no_wa,
           (SELECT GROUP_CONCAT(CONCAT(a.nama, ' (', d.jumlah, 'x)') SEPARATOR ', ')
            FROM penyewaan_detail d
            JOIN alat a ON d.alat_id = a.id
            WHERE d.penyewaan_id = p.id) AS ringkasan_alat,
           (SELECT COALESCE(SUM(d.jumlah), 0)
            FROM penyewaan_detail d
            WHERE d.penyewaan_id = p.id) AS total_unit,
           (SELECT COUNT(*)
            FROM penyewaan_detail d
            WHERE d.penyewaan_id = p.id) AS total_jenis
    FROM penyewaan p 
    JOIN users u ON p.user_id = u.id 
    WHERE 1=1
";
$params = [];

if (!empty($statusFilter)) {
    $sql .= " AND p.status = :status";
    $params['status'] = $statusFilter;
}

if (!empty($search)) {
    $sql .= " AND (p.kode LIKE :q OR u.nama LIKE :q OR u.email LIKE :q)";
    $params['q'] = '%' . $search . '%';
}

$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sewaList = $stmt->fetchAll();

// Hitung rekap per status
$counts = $pdo->query("
    SELECT status, COUNT(*) AS jml 
    FROM penyewaan 
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-card">
  <div class="admin-card__head">
    <div>
      <h3 class="admin-card__title">Daftar Transaksi Penyewaan</h3>
      <p class="text-muted" style="font-size:var(--fs-xs);margin:4px 0 0;">Menampilkan <?= count($sewaList) ?> transaksi.</p>
    </div>
  </div>

  <!-- Filter Status Tabs & Search -->
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:var(--sp-3);margin-bottom:var(--sp-4);">
    <div style="display:flex;flex-wrap:wrap;gap:4px;">
      <a class="chip <?= empty($statusFilter) ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php' . (!empty($search) ? '?q=' . urlencode($search) : '')) ?>">
        Semua (<?= array_sum($counts) ?>)
      </a>
      <a class="chip <?= $statusFilter === 'menunggu' ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php?status=menunggu' . (!empty($search) ? '&q=' . urlencode($search) : '')) ?>">
        Menunggu (<?= $counts['menunggu'] ?? 0 ?>)
      </a>
      <a class="chip <?= $statusFilter === 'disetujui' ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php?status=disetujui' . (!empty($search) ? '&q=' . urlencode($search) : '')) ?>">
        Disetujui (<?= $counts['disetujui'] ?? 0 ?>)
      </a>
      <a class="chip <?= $statusFilter === 'dipinjam' ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php?status=dipinjam' . (!empty($search) ? '&q=' . urlencode($search) : '')) ?>">
        Dipinjam (<?= $counts['dipinjam'] ?? 0 ?>)
      </a>
      <a class="chip <?= $statusFilter === 'selesai' ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php?status=selesai' . (!empty($search) ? '&q=' . urlencode($search) : '')) ?>">
        Selesai (<?= $counts['selesai'] ?? 0 ?>)
      </a>
      <a class="chip <?= $statusFilter === 'ditolak' ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php?status=ditolak' . (!empty($search) ? '&q=' . urlencode($search) : '')) ?>">
        Ditolak (<?= $counts['ditolak'] ?? 0 ?>)
      </a>
    </div>

    <form method="GET" action="<?= url('admin/penyewaan.php') ?>" style="display:flex;gap:var(--sp-2);">
      <?php if (!empty($statusFilter)): ?>
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <?php endif; ?>
      <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode atau penyewa..." style="padding:0.45rem 0.8rem;font-size:var(--fs-sm);width:220px;">
      <button class="btn btn--primary btn--sm" type="submit">Cari</button>
    </form>
  </div>

  <?php if (empty($sewaList)): ?>
    <p class="text-muted" style="padding:var(--sp-6) 0;text-align:center;">Tidak ada transaksi sewa dengan status atau kata kunci tersebut.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Penyewa</th>
            <th>Daftar Alat</th>
            <th>Mulai – Selesai</th>
            <th>Total Biaya</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sewaList as $r): ?>
            <?php $st = status_sewa_badge($r['status']); ?>
            <tr>
              <td>
                <button type="button" class="btn btn--ghost btn--sm" style="font-weight:700;padding:2px 6px;text-align:left;" onclick="openSewaModal(<?= $r['id'] ?>)">
                  <?= e($r['kode']) ?>
                </button>
                <div style="font-size:var(--fs-xs);color:var(--ink-muted);padding-left:6px;"><?= format_tanggal($r['created_at']) ?></div>
              </td>
              <td>
                <div><b><?= e($r['nama_penyewa']) ?></b></div>
                <small class="text-muted"><?= e($r['no_wa']) ?></small>
              </td>
              <td style="max-width:280px;">
                <div><b><?= e($r['ringkasan_alat'] ?: '—') ?></b></div>
                <small class="text-muted"><?= $r['total_unit'] ?> total unit (<?= $r['total_jenis'] ?> jenis)</small>
              </td>
              <td>
                <div><?= format_tanggal($r['tanggal_mulai']) ?></div>
                <div style="color:var(--ink-muted);font-size:var(--fs-xs);">s/d <?= format_tanggal($r['tanggal_kembali']) ?> (<?= $r['lama_hari'] ?>h)</div>
              </td>
              <td><strong><?= rupiah($r['total']) ?></strong></td>
              <td>
                <span class="badge <?= $st['cls'] ?>"><span class="badge__dot"></span><?= $st['text'] ?></span>
              </td>
              <td>
                <div class="action-group">
                  <button class="btn btn--primary btn--sm" type="button" onclick="openSewaModal(<?= $r['id'] ?>)">
                    Kelola
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- NATIVE DIALOG POP-UP MODAL KELOLA TRANSAKSI -->
<dialog id="modalPenyewaan" class="admin-dialog">
  <div style="padding:40px;text-align:center;">Memuat data transaksi...</div>
</dialog>

<script>
function openSewaModal(id) {
  var d = document.getElementById('modalPenyewaan');
  d.innerHTML = '<div style="padding:40px;text-align:center;font-size:var(--fs-sm);color:var(--ink-muted);">Memuat data transaksi #' + id + '...</div>';
  d.showModal();

  fetch('<?= url("admin/penyewaan-modal.php") ?>?id=' + id)
    .then(function(res) {
      if (!res.ok) throw new Error('Gagal memuat');
      return res.text();
    })
    .then(function(html) {
      d.innerHTML = html;
    })
    .catch(function(err) {
      d.innerHTML =
        '<div style="padding:30px;text-align:center;">' +
          '<p style="color:oklch(45% 0.16 27);font-weight:600;">Gagal memuat data transaksi sewa.</p>' +
          '<button class="btn btn--ghost btn--sm" type="button" onclick="document.getElementById(\'modalPenyewaan\').close()">Tutup</button>' +
        '</div>';
    });
}

// Tutup jika klik backdrop
document.getElementById('modalPenyewaan').addEventListener('click', function(e) {
  if (e.target === this) {
    this.close();
  }
});
</script>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
