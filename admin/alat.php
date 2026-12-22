<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'alat';
$adminTitle = 'Kelola Alat — RimbaRent Admin';
$adminPageHeader = 'Daftar Alat Outdoor';

$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama ASC")->fetchAll();

$kategoriFilter = (int)($_GET['kategori_id'] ?? 0);
$search = trim($_GET['q'] ?? '');

$sql = "
    SELECT a.*, k.nama AS nama_kategori 
    FROM alat a 
    JOIN kategori k ON a.kategori_id = k.id 
    WHERE 1=1
";
$params = [];
if ($kategoriFilter > 0) {
    $sql .= " AND a.kategori_id = :kategori_id";
    $params['kategori_id'] = $kategoriFilter;
}
if (!empty($search)) {
    $sql .= " AND (a.nama LIKE :q OR a.kode LIKE :q)";
    $params['q'] = '%' . $search . '%';
}
$sql .= " ORDER BY a.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alatList = $stmt->fetchAll();

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$stokMap = hitung_semua_stok_tersedia($pdo, $today, $tomorrow);

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-card">
  <div class="admin-card__head">
    <div>
      <h3 class="admin-card__title">Inventaris Alat Outdoor</h3>
      <p class="text-muted" style="font-size:var(--fs-xs);margin:4px 0 0;">Total <?= count($alatList) ?> alat terdaftar di database.</p>
    </div>
    <div>
      <a class="btn btn--primary" href="<?= url('admin/alat-form.php') ?>">+ Tambah Alat Baru</a>
    </div>
  </div>

  <!-- Filter & Pencarian -->
  <form method="GET" action="<?= url('admin/alat.php') ?>" style="display:flex;flex-wrap:wrap;gap:var(--sp-2);margin-bottom:var(--sp-4);">
    <select class="select" name="kategori_id" style="width:auto;min-width:180px;padding:0.45rem 0.8rem;font-size:var(--fs-sm);">
      <option value="">— Semua Kategori —</option>
      <?php foreach ($kategoriList as $k): ?>
        <option value="<?= $k['id'] ?>" <?= $kategoriFilter === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
      <?php endforeach; ?>
    </select>

    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau kode alat..." style="width:auto;min-width:220px;padding:0.45rem 0.8rem;font-size:var(--fs-sm);">
    <button class="btn btn--ghost btn--sm" type="submit">Filter</button>
    <?php if ($kategoriFilter > 0 || !empty($search)): ?>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/alat.php') ?>">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (empty($alatList)): ?>
    <p class="text-muted" style="padding:var(--sp-6) 0;text-align:center;">Tidak ada alat yang cocok dengan kriteria pencarian.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Foto</th>
            <th>Kode</th>
            <th>Nama Alat</th>
            <th>Kategori</th>
            <th>Harga/Hari</th>
            <th>Stok (Tersedia / Total)</th>
            <th>Status</th>
            <th>Populer</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($alatList as $a): ?>
            <?php
              $imgSrc = strpos($a['gambar'], 'http') === 0 ? $a['gambar'] : asset($a['gambar']);
            ?>
            <tr>
              <td>
                <img class="table-img" src="<?= e($imgSrc) ?>" alt="<?= e($a['nama']) ?>" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'48\' height=\'48\'><rect width=\'48\' height=\'48\' fill=\'%23eee\'/><text x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%23aaa\'>Foto</text></svg>'">
              </td>
              <td><strong><?= e($a['kode']) ?></strong></td>
              <td>
                <div><b><?= e($a['nama']) ?></b></div>
                <small class="text-muted"><?= e($a['kondisi']) ?><?= !empty($a['kapasitas']) ? ' · ' . e($a['kapasitas']) : '' ?></small>
              </td>
              <td><?= e($a['nama_kategori']) ?></td>
              <td><?= rupiah($a['harga_per_hari']) ?></td>
              <td>
                <?php
                  $totalUnit = (int)$a['stok'];
                  $sisaUnit = $stokMap[(int)$a['id']] ?? 0;
                  $tersewaUnit = max(0, $totalUnit - $sisaUnit);
                ?>
                <strong><?= $sisaUnit ?> / <?= $totalUnit ?> unit</strong>
                <?php if ($a['status'] === 'maintenance'): ?>
                  <div><small class="text-muted">Maintenance</small></div>
                <?php elseif ($tersewaUnit > 0): ?>
                  <div><small class="text-muted"><?= $tersewaUnit ?> tersewa hari ini</small></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($a['status'] === 'maintenance'): ?>
                  <span class="badge badge--maint"><span class="badge__dot"></span>Maintenance</span>
                <?php else: ?>
                  <span class="badge badge--ok"><span class="badge__dot"></span>Tersedia</span>
                <?php endif; ?>
              </td>
              <td><?= $a['populer'] ? '⭐ Ya' : '—' ?></td>
              <td>
                <div class="action-group">
                  <a class="btn btn--ghost btn--sm" href="<?= url('admin/alat-form.php?id=' . $a['id']) ?>">Edit</a>
                  <form action="<?= url('actions/admin/alat-hapus.php') ?>" method="POST" onsubmit="return confirm('Yakin ingin menghapus alat <?= e(addslashes($a['nama'])) ?>?')" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <button class="btn btn--ghost btn--sm" style="color:oklch(45% 0.16 27);" type="submit">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
