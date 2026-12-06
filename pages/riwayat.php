<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$u = current_user();

$stmt = $pdo->prepare("
    SELECT p.* 
    FROM penyewaan p 
    WHERE p.user_id = ? 
    ORDER BY p.id DESC
");
$stmt->execute([$u['id']]);
$riwayatList = $stmt->fetchAll();

// Ambil semua detail barang untuk transaksi penyewa ini
$sewaIds = array_column($riwayatList, 'id');
$itemsBySewa = [];
if (!empty($sewaIds)) {
    $inClause = implode(',', array_fill(0, count($sewaIds), '?'));
    $itemStmt = $pdo->prepare("
        SELECT d.*, a.nama AS nama_alat, a.gambar AS gambar_alat, k.nama AS nama_kategori 
        FROM penyewaan_detail d
        JOIN alat a ON d.alat_id = a.id
        JOIN kategori k ON a.kategori_id = k.id
        WHERE d.penyewaan_id IN ($inClause)
        ORDER BY d.id ASC
    ");
    $itemStmt->execute($sewaIds);
    while ($it = $itemStmt->fetch()) {
        $itemsBySewa[$it['penyewaan_id']][] = $it;
    }
}

$totalPengeluaran = 0;
foreach ($riwayatList as $r) {
    if ($r['status'] === 'selesai' || $r['status'] === 'dipinjam') {
        $totalPengeluaran += (int)$r['total'];
    }
}

$pageTitle = 'Riwayat Sewa — RimbaRent';
$activeNav = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>

<main id="main">

  <section class="page-hero">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Riwayat Sewa</span>
      </nav>
      <p class="eyebrow">Daftar Transaksi</p>
      <h1>Riwayat Pengajuan Sewa</h1>
      <p>Pantau status pengajuan sewa, jadwal peminjaman, dan rincian alat outdoor yang kamu sewa.</p>
    </div>
  </section>

  <section class="section section--paper">
    <div class="container">

      <div class="history-summary" style="margin-bottom:var(--sp-6);">
        <div class="history-summary__item">
          <span>Total transaksi</span>
          <b><?= count($riwayatList) ?> transaksi</b>
        </div>
        <div class="history-summary__item">
          <span>Total aktif &amp; selesai</span>
          <b><?= rupiah($totalPengeluaran) ?></b>
        </div>
        <a class="btn btn--primary btn--sm" href="<?= url('pages/rental.php') ?>">+ Buat Pengajuan Baru</a>
      </div>

      <?php if (empty($riwayatList)): ?>
        <p class="empty-state" style="display:block;text-align:center;padding:var(--sp-8) 0;">
          Kamu belum memiliki riwayat pengajuan sewa.
          <br><br>
          <a class="btn btn--primary" href="<?= url('pages/rental.php') ?>">Mulai Sewa Sekarang</a>
        </p>
      <?php else: ?>
        <div class="history-list">
          <?php foreach ($riwayatList as $r): ?>
            <?php 
              $st = status_sewa_badge($r['status']); 
              $items = $itemsBySewa[$r['id']] ?? [];
              $totalUnit = 0;
              foreach ($items as $it) { $totalUnit += (int)$it['jumlah']; }
            ?>
            <article class="history-card">
              <div class="history-card__head">
                <div>
                  <h3 class="history-card__tool">
                    Kode: <?= e($r['kode']) ?>
                  </h3>
                  <p class="history-card__date">
                    Diajukan: <?= format_tanggal($r['created_at']) ?> · <strong><?= count($items) ?> jenis alat (<?= $totalUnit ?> unit)</strong>
                  </p>
                </div>
                <span class="badge <?= $st['cls'] ?> history-card__badge">
                  <span class="badge__dot"></span><?= $st['text'] ?>
                </span>
              </div>

              <!-- DAFTAR BARANG YANG DISEWA -->
              <div style="background:var(--cream);padding:var(--sp-3) var(--sp-4);border-radius:var(--rad-sm);margin:var(--sp-3) 0;">
                <span style="font-size:var(--fs-xs);font-weight:600;text-transform:uppercase;color:var(--ink-muted);display:block;margin-bottom:6px;">Daftar Alat:</span>
                <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:6px;font-size:var(--fs-sm);">
                  <?php foreach ($items as $it): ?>
                    <li style="display:flex;justify-content:space-between;align-items:center;">
                      <div>
                        <strong><?= e($it['nama_alat']) ?></strong> 
                        <span class="text-muted">(<?= $it['jumlah'] ?>x @ <?= rupiah($it['harga_satuan']) ?>/hari)</span>
                      </div>
                      <div>
                        <b><?= rupiah($it['subtotal']) ?></b>
                      </div>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>

              <div class="history-card__rows">
                <div><span>Lama sewa</span><b><?= $r['lama_hari'] ?> hari</b></div>
                <div><span>Mulai</span><b><?= format_tanggal($r['tanggal_mulai']) ?></b></div>
                <div><span>Kembali</span><b><?= format_tanggal($r['tanggal_kembali']) ?></b></div>
                <div><span>Total Biaya</span><b class="history-card__total"><?= rupiah($r['total']) ?></b></div>
              </div>

              <?php
                $fotoBukti = array_filter([
                    'Barang sebelum diserahkan' => $r['foto_serah_keluar_1'] ?? '',
                    'Barang diserahkan ke penyewa' => $r['foto_serah_keluar_2'] ?? '',
                    'Barang saat diterima kembali' => $r['foto_serah_kembali_1'] ?? '',
                    'Penyewa menyerahkan barang' => $r['foto_serah_kembali_2'] ?? '',
                ]);
              ?>
              <?php if ($fotoBukti): ?>
                <div style="margin-top:var(--sp-3);">
                  <span style="font-size:var(--fs-xs);font-weight:600;text-transform:uppercase;color:var(--ink-muted);display:block;margin-bottom:6px;">Bukti Foto Serah-Terima:</span>
                  <div style="display:flex;flex-wrap:wrap;gap:var(--sp-2);">
                    <?php foreach ($fotoBukti as $label => $path): ?>
                      <?php $src = strpos($path, 'http') === 0 ? $path : asset($path); ?>
                      <a href="<?= e($src) ?>" target="_blank" rel="noopener noreferrer" style="font-size:var(--fs-xs);color:var(--ink-muted);">
                        <img src="<?= e($src) ?>" alt="<?= e($label) ?>" style="width:96px;height:72px;object-fit:cover;border-radius:var(--rad-sm);display:block;margin-bottom:2px;">
                        <?= e($label) ?>
                      </a>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if (!empty($r['catatan'])): ?>
                <div style="margin-top:var(--sp-3);font-size:var(--fs-sm);color:var(--ink-muted);">
                  <strong>Catatan pengajuan:</strong> <?= e($r['catatan']) ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($r['alasan_penolakan'])): ?>
                <?php $isBatal = $r['status'] === 'dibatalkan'; ?>
                <div style="margin-top:var(--sp-3);padding:var(--sp-2) var(--sp-3);background:var(--maint-bg);border-radius:var(--rad-sm);font-size:var(--fs-sm);color:oklch(35% 0.16 27);">
                  <strong>Alasan <?= $isBatal ? 'pembatalan' : 'penolakan' ?> dari admin:</strong> <?= e($r['alasan_penolakan']) ?>
                </div>
              <?php endif; ?>

              <div class="history-card__actions" style="margin-top:var(--sp-4);">
                <a class="btn btn--ghost btn--sm" href="<?= url('pages/rental.php') ?>">Sewa lagi</a>

                <?php if ($r['status'] === 'menunggu'): ?>
                  <a class="btn btn--ghost btn--sm" href="<?= url('pages/rental-edit.php?id=' . (int)$r['id']) ?>">Edit Pengajuan</a>
                  <form action="<?= url('actions/rental-batal.php') ?>" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pengajuan sewa <?= e(addslashes($r['kode'])) ?>?')" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="penyewaan_id" value="<?= $r['id'] ?>">
                    <button class="btn btn--ghost btn--sm history-card__remove" type="submit">Batalkan</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
