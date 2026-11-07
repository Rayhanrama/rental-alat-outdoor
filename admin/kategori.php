<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'kategori';
$adminTitle = 'Kelola Kategori — RimbaRent Admin';
$adminPageHeader = 'Kategori Alat Outdoor';

$editId = (int)($_GET['edit_id'] ?? 0);
$editKategori = null;
if ($editId > 0) {
    $st = $pdo->prepare("SELECT * FROM kategori WHERE id = ?");
    $st->execute([$editId]);
    $editKategori = $st->fetch();
}

// Ambil semua kategori + jumlah alat
$kategoriList = $pdo->query("
    SELECT k.*, COUNT(a.id) AS jumlah_alat 
    FROM kategori k 
    LEFT JOIN alat a ON a.kategori_id = k.id 
    GROUP BY k.id 
    ORDER BY k.id ASC
")->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:var(--sp-6);align-items:start;">

  <!-- DAFTAR KATEGORI -->
  <div class="admin-card">
    <div class="admin-card__head">
      <div>
        <h3 class="admin-card__title">Daftar Kategori</h3>
        <p class="text-muted" style="font-size:var(--fs-xs);margin:4px 0 0;">Total <?= count($kategoriList) ?> kategori alat.</p>
      </div>
    </div>

    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Foto</th>
            <th>Nama Kategori</th>
            <th>Slug URL</th>
            <th>Alat Terkait</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kategoriList as $k): ?>
            <?php
              $imgSrc = strpos($k['gambar'], 'http') === 0 ? $k['gambar'] : asset($k['gambar']);
            ?>
            <tr>
              <td>
                <img class="table-img" src="<?= e($imgSrc) ?>" alt="<?= e($k['nama']) ?>" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'48\' height=\'48\'><rect width=\'48\' height=\'48\' fill=\'%23eee\'/><text x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%23aaa\'>Foto</text></svg>'">
              </td>
              <td>
                <div><b><?= e($k['nama']) ?></b></div>
                <small class="text-muted"><?= e($k['deskripsi'] ?? '—') ?></small>
              </td>
              <td><code><?= e($k['slug']) ?></code></td>
              <td><span class="badge badge--ok"><?= (int)$k['jumlah_alat'] ?> alat</span></td>
              <td>
                <div class="action-group">
                  <a class="btn btn--ghost btn--sm" href="<?= url('admin/kategori.php?edit_id=' . $k['id']) ?>">Edit</a>
                  <form action="<?= url('actions/admin/kategori-hapus.php') ?>" method="POST" onsubmit="return confirm('Yakin ingin menghapus kategori <?= e(addslashes($k['nama'])) ?>?')" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                    <button class="btn btn--ghost btn--sm" style="color:oklch(45% 0.16 27);" type="submit">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- FORM TAMBAH / EDIT KATEGORI -->
  <div class="admin-card">
    <div class="admin-card__head">
      <h3 class="admin-card__title"><?= $editKategori ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
      <?php if ($editKategori): ?>
        <a class="btn btn--ghost btn--sm" href="<?= url('admin/kategori.php') ?>">Batal Edit</a>
      <?php endif; ?>
    </div>

    <form action="<?= url('actions/admin/kategori-simpan.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $editKategori ? $editKategori['id'] : 0 ?>">

      <div class="form-grid" style="grid-template-columns:1fr;">
        <div class="form-field form-field--full">
          <label for="nama">Nama Kategori <span class="req">*</span></label>
          <input class="input" type="text" id="nama" name="nama" value="<?= e($editKategori['nama'] ?? '') ?>" placeholder="Contoh: Hammock & Bivak" required>
        </div>

        <div class="form-field form-field--full">
          <label for="deskripsi">Keterangan Singkat</label>
          <input class="input" type="text" id="deskripsi" name="deskripsi" value="<?= e($editKategori['deskripsi'] ?? '') ?>" placeholder="Contoh: Santai & perlindungan cuaca">
        </div>

        <div class="form-field form-field--full">
          <label for="gambar_file">Upload Foto Kategori (opsional)</label>
          <input class="input" type="file" id="gambar_file" name="gambar_file" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="form-field form-field--full">
          <label for="gambar_url">Atau URL Gambar</label>
          <input class="input" type="url" id="gambar_url" name="gambar_url" value="<?= e($editKategori['gambar'] ?? '') ?>" placeholder="https://...">
        </div>
      </div>

      <div class="form-actions mt-6">
        <button class="btn btn--primary btn--block" type="submit">
          <?= $editKategori ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
        </button>
      </div>
    </form>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
