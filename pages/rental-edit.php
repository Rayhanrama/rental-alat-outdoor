<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
$user = current_user();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ? AND user_id = ? AND status = 'menunggu'");
$stmt->execute([$id, $user['id']]);
$sewa = $stmt->fetch();
if (!$sewa) {
    set_flash('warning', 'Pengajuan tidak ditemukan atau sudah diproses admin.');
    redirect('pages/riwayat.php');
}
$alatList = $pdo->query("SELECT id, nama, harga_per_hari, stok FROM alat WHERE status = 'tersedia' ORDER BY nama")->fetchAll();
$detail = $pdo->prepare('SELECT alat_id, jumlah FROM penyewaan_detail WHERE penyewaan_id = ?');
$detail->execute([$id]);
$selected = [];
foreach ($detail->fetchAll() as $item) $selected[(int)$item['alat_id']] = (int)$item['jumlah'];
$pageTitle = 'Edit Pengajuan — RimbaRent';
$activeNav = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>
<main id="main">
  <section class="page-hero"><div class="container"><p class="eyebrow">Ubah Pengajuan</p><h1>Edit pengajuan <?= e($sewa['kode']) ?></h1><p>Perubahan hanya dapat disimpan sebelum admin menyetujui pengajuan.</p></div></section>
  <section class="section section--paper"><div class="container"><div class="form-card" style="max-width:760px;margin:auto;">
    <form action="<?= url('actions/rental-edit-simpan.php') ?>" method="POST">
      <?= csrf_field() ?><input type="hidden" name="penyewaan_id" value="<?= $sewa['id'] ?>">
      <div class="form-grid" style="margin-bottom:var(--sp-4);">
        <div class="form-field"><label for="mulai">Tanggal mulai</label><input class="input" type="date" id="mulai" name="mulai" min="<?= date('Y-m-d') ?>" value="<?= e($sewa['tanggal_mulai']) ?>" required></div>
        <div class="form-field"><label for="kembali">Tanggal kembali</label><input class="input" type="date" id="kembali" name="kembali" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($sewa['tanggal_kembali']) ?>" required></div>
      </div>
      <h2 style="font-size:var(--fs-md);">Alat dan jumlah</h2>
      <div class="form-grid" style="grid-template-columns:1fr;">
        <?php foreach ($alatList as $alat): ?>
          <label style="display:flex;align-items:center;justify-content:space-between;gap:var(--sp-3);padding:var(--sp-2);border-bottom:1px solid var(--line);">
            <span><?= e($alat['nama']) ?> <small class="text-muted">(<?= rupiah($alat['harga_per_hari']) ?>/hari, stok <?= (int)$alat['stok'] ?>)</small></span>
            <input class="input" style="max-width:100px;" type="number" min="0" max="<?= (int)$alat['stok'] ?>" name="items[<?= (int)$alat['id'] ?>][jumlah]" value="<?= (int)($selected[$alat['id']] ?? 0) ?>" aria-label="Jumlah <?= e($alat['nama']) ?>">
            <input type="hidden" name="items[<?= (int)$alat['id'] ?>][alat_id]" value="<?= (int)$alat['id'] ?>">
          </label>
        <?php endforeach; ?>
      </div>
      <div class="form-field" style="margin-top:var(--sp-4);"><label for="catatan">Catatan</label><textarea class="textarea" id="catatan" name="catatan" rows="3"><?= e($sewa['catatan']) ?></textarea></div>
      <div class="form-actions mt-6"><button class="btn btn--primary" type="submit">Simpan Perubahan</button><a class="btn btn--ghost" href="<?= url('pages/riwayat.php') ?>">Batal</a></div>
    </form>
  </div></div></section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
