<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'alat';
$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama ASC")->fetchAll();
$kodeAlatBerikutnya = $isEdit ? '' : kode_alat_berikutnya($pdo->query("SELECT kode FROM alat WHERE kode LIKE 'P%'")->fetchAll(PDO::FETCH_COLUMN));
$alat = [
    'id'             => 0,
    'kode'           => $kodeAlatBerikutnya,
    'nama'           => '',
    'kategori_id'    => '',
    'harga_per_hari' => 30000,
    'stok'           => 2,
    'status'         => 'tersedia',
    'kondisi'        => 'Baik',
    'kapasitas'      => '',
    'berat'          => '',
    'deskripsi'      => '',
    'gambar'         => '',
    'populer'        => 0,
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM alat WHERE id = ?");
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('danger', 'Alat tidak ditemukan.');
        redirect('admin/alat.php');
    }
    $alat = $found;
}

$adminTitle = ($isEdit ? 'Edit Alat' : 'Tambah Alat') . ' — RimbaRent Admin';
$adminPageHeader = $isEdit ? 'Edit Data Alat: ' . e($alat['nama']) : 'Tambah Alat Outdoor Baru';

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-card" style="max-width: 820px; margin: 0 auto;">
  <div class="admin-card__head">
    <h3 class="admin-card__title"><?= $isEdit ? 'Formulir Perubahan Data Alat' : 'Formulir Penambahan Alat Baru' ?></h3>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/alat.php') ?>">&larr; Kembali ke Daftar Alat</a>
  </div>

  <form action="<?= url('actions/admin/alat-simpan.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $alat['id'] ?>">

    <div class="form-grid">

      <div class="form-field">
        <label for="kode">Kode Alat</label>
        <input class="input" type="text" id="kode" name="kode" value="<?= e($alat['kode']) ?>" readonly aria-readonly="true">
        <span class="hint"><?= $isEdit ? 'Kode alat tersimpan.' : 'Kode berikutnya dibuat otomatis.' ?></span>
      </div>

      <div class="form-field">
        <label for="nama">Nama Alat <span class="req">*</span></label>
        <input class="input" type="text" id="nama" name="nama" value="<?= e($alat['nama']) ?>" placeholder="Contoh: Tenda Rei 2P" required>
      </div>

      <div class="form-field">
        <label for="kategori_id">Kategori <span class="req">*</span></label>
        <select class="select" id="kategori_id" name="kategori_id" required>
          <option value="">— Pilih Kategori —</option>
          <?php foreach ($kategoriList as $k): ?>
            <option value="<?= $k['id'] ?>" <?= (int)$alat['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>>
              <?= e($k['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="harga_per_hari">Harga Sewa per Hari (Rp) <span class="req">*</span></label>
        <input class="input" type="number" id="harga_per_hari" name="harga_per_hari" value="<?= (int)$alat['harga_per_hari'] ?>" min="1000" step="1000" required>
      </div>

      <div class="form-field">
        <label for="stok">Total Stok Unit <span class="req">*</span></label>
        <input class="input" type="number" id="stok" name="stok" value="<?= (int)$alat['stok'] ?>" min="0" required>
      </div>

      <div class="form-field">
        <label for="status">Status Operasional <span class="req">*</span></label>
        <select class="select" id="status" name="status" required>
          <option value="tersedia" <?= $alat['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia untuk disewa</option>
          <option value="maintenance" <?= $alat['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance / Perawatan</option>
        </select>
      </div>

      <div class="form-field">
        <label for="kondisi">Kondisi Alat <span class="req">*</span></label>
        <select class="select" id="kondisi" name="kondisi">
          <option value="Sangat Baik" <?= $alat['kondisi'] === 'Sangat Baik' ? 'selected' : '' ?>>Sangat Baik</option>
          <option value="Baik" <?= $alat['kondisi'] === 'Baik' ? 'selected' : '' ?>>Baik</option>
          <option value="Cukup" <?= $alat['kondisi'] === 'Cukup' ? 'selected' : '' ?>>Cukup</option>
        </select>
      </div>

      <div class="form-field">
        <label for="kapasitas">Kapasitas</label>
        <input class="input" type="text" id="kapasitas" name="kapasitas" value="<?= e($alat['kapasitas']) ?>" placeholder="Contoh: 2 orang, 60 liter, —">
      </div>

      <div class="form-field">
        <label for="berat">Berat</label>
        <input class="input" type="text" id="berat" name="berat" value="<?= e($alat['berat']) ?>" placeholder="Contoh: 2.4 kg, 800 gram">
      </div>

      <div class="form-field form-field--full">
        <label for="deskripsi">Deskripsi &amp; Spesifikasi</label>
        <textarea class="textarea" id="deskripsi" name="deskripsi" rows="3" placeholder="Jelaskan bahan, kelengkapan, dan petunjuk pemakaian alat..."><?= e($alat['deskripsi']) ?></textarea>
      </div>

      <div class="form-field form-field--full">
        <label>Foto Alat</label>
        <?php if (!empty($alat['gambar'])): ?>
          <div style="margin-bottom:var(--sp-2);display:flex;align-items:center;gap:var(--sp-3);">
            <?php $curImg = strpos($alat['gambar'], 'http') === 0 ? $alat['gambar'] : asset($alat['gambar']); ?>
            <img src="<?= e($curImg) ?>" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:var(--rad-sm);border:1px solid var(--line);">
            <span class="text-muted" style="font-size:var(--fs-xs);">Foto saat ini: <?= e($alat['gambar']) ?></span>
          </div>
        <?php endif; ?>

        <div style="display:flex;flex-direction:column;gap:var(--sp-2);">
          <div>
            <label for="gambar_file" style="font-size:var(--fs-xs);font-weight:600;display:block;margin-bottom:4px;">Upload File Foto (JPG / PNG / WebP, maks 2MB):</label>
            <input class="input" type="file" id="gambar_file" name="gambar_file" accept="image/jpeg,image/png,image/webp">
          </div>
          <div>
            <label for="gambar_url" style="font-size:var(--fs-xs);font-weight:600;display:block;margin-bottom:4px;">Atau Masukkan URL Gambar Eksternal:</label>
            <input class="input" type="url" id="gambar_url" name="gambar_url" value="<?= e($alat['gambar']) ?>" placeholder="https://example.com/foto-alat.jpg">
          </div>
        </div>
      </div>

      <div class="form-field form-field--full">
        <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
          <input type="checkbox" name="populer" value="1" <?= $alat['populer'] ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Tampilkan sebagai <strong>Alat Populer</strong> di halaman depan (Home)</span>
        </label>
      </div>

    </div>

    <div class="form-actions mt-6">
      <button class="btn btn--primary btn--lg" type="submit">
        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Alat' ?>
      </button>
      <a class="btn btn--ghost btn--lg" href="<?= url('admin/alat.php') ?>">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
