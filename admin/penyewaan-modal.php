<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo '<p style="padding:20px;color:red;">ID transaksi tidak valid.</p>';
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*,
           u.nama AS nama_penyewa, u.email AS email_penyewa, u.no_wa AS wa_penyewa, u.alamat AS alamat_penyewa,
           adm.nama AS nama_admin
    FROM penyewaan p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN users adm ON p.admin_id = adm.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    echo '<p style="padding:20px;color:red;">Data transaksi sewa tidak ditemukan.</p>';
    exit;
}

// Ambil item detail
$detailStmt = $pdo->prepare("
    SELECT d.*, a.nama AS nama_alat, a.kode AS kode_alat, a.gambar AS gambar_alat, a.kondisi, k.nama AS nama_kategori 
    FROM penyewaan_detail d
    JOIN alat a ON d.alat_id = a.id
    JOIN kategori k ON a.kategori_id = k.id
    WHERE d.penyewaan_id = ?
    ORDER BY d.id ASC
");
$detailStmt->execute([$id]);
$items = $detailStmt->fetchAll();

$st = status_sewa_badge($r['status']);
?>

<div class="modal-dialog-content">
  <div class="modal-dialog-header">
    <div>
      <h3 style="margin:0;font-size:var(--fs-md);font-family:var(--font-display);">
        Transaksi: <?= e($r['kode']) ?>
      </h3>
      <small class="text-muted">Diajukan pada: <?= format_tanggal($r['created_at']) ?> (<?= $r['created_at'] ?>)</small>
    </div>
    <div style="display:flex;align-items:center;gap:var(--sp-3);">
      <span class="badge <?= $st['cls'] ?>"><span class="badge__dot"></span><?= $st['text'] ?></span>
      <button type="button" class="dialog-close-btn" onclick="document.getElementById('modalPenyewaan').close()" aria-label="Tutup">&times;</button>
    </div>
  </div>

  <div class="modal-dialog-body">
    <!-- INFO PENYEWA -->
    <div style="background:var(--cream);padding:var(--sp-4);border-radius:var(--rad-sm);margin-bottom:var(--sp-4);display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:var(--sp-3);font-size:var(--fs-sm);">
      <div>
        <span class="text-muted" style="display:block;font-size:var(--fs-xs);">Nama Penyewa:</span>
        <b><?= e($r['nama_penyewa']) ?></b>
      </div>
      <div>
        <span class="text-muted" style="display:block;font-size:var(--fs-xs);">Nomor WhatsApp:</span>
        <b><a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $r['wa_penyewa']) ?>" target="_blank" style="color:var(--forest);"><?= e($r['wa_penyewa']) ?> ↗</a></b>
      </div>
      <div>
        <span class="text-muted" style="display:block;font-size:var(--fs-xs);">Email:</span>
        <b><?= e($r['email_penyewa']) ?></b>
      </div>
      <div>
        <span class="text-muted" style="display:block;font-size:var(--fs-xs);">Jadwal Sewa:</span>
        <b><?= format_tanggal($r['tanggal_mulai']) ?> s/d <?= format_tanggal($r['tanggal_kembali']) ?> (<?= $r['lama_hari'] ?> hari)</b>
      </div>
      <?php if (!empty($r['alamat_penyewa'])): ?>
        <div style="grid-column: 1 / -1;">
          <span class="text-muted" style="display:block;font-size:var(--fs-xs);">Alamat:</span>
          <span><?= nl2br(e($r['alamat_penyewa'])) ?></span>
        </div>
      <?php endif; ?>
    </div>

    <!-- TABEL DAFTAR BARANG -->
    <div style="margin-bottom:var(--sp-4);">
      <span style="font-size:var(--fs-xs);font-weight:700;text-transform:uppercase;color:var(--ink-muted);display:block;margin-bottom:6px;">Daftar Alat Yang Disewa (<?= count($items) ?> Jenis):</span>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:48px;">Foto</th>
              <th>Alat</th>
              <th>Kategori</th>
              <th>Harga/Hari</th>
              <th>Jumlah</th>
              <th style="text-align:right;">Subtotal (<?= $r['lama_hari'] ?> Hari)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php $imgSrc = strpos($it['gambar_alat'], 'http') === 0 ? $it['gambar_alat'] : asset($it['gambar_alat']); ?>
              <tr>
                <td>
                  <img src="<?= e($imgSrc) ?>" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:var(--rad-sm);">
                </td>
                <td>
                  <b><?= e($it['nama_alat']) ?></b>
                  <div class="text-muted" style="font-size:var(--fs-xs);">Kode: <?= e($it['kode_alat']) ?> · Kondisi: <?= e($it['kondisi']) ?></div>
                </td>
                <td><?= e($it['nama_kategori']) ?></td>
                <td><?= rupiah($it['harga_satuan']) ?></td>
                <td><strong><?= $it['jumlah'] ?> unit</strong></td>
                <td style="text-align:right;"><b><?= rupiah($it['subtotal']) ?></b></td>
              </tr>
            <?php endforeach; ?>
            <tr style="background:var(--cream);">
              <td colspan="5" style="font-weight:700;font-size:var(--fs-sm);">TOTAL PEMBAYARAN:</td>
              <td style="text-align:right;font-size:var(--fs-md);font-weight:700;color:var(--forest);"><?= rupiah($r['total']) ?></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (!empty($r['catatan'])): ?>
      <div style="margin-bottom:var(--sp-4);font-size:var(--fs-sm);padding:var(--sp-3);background:var(--paper);border-radius:var(--rad-sm);border:1px solid var(--line);">
        <strong>Catatan Penyewa:</strong> <?= nl2br(e($r['catatan'])) ?>
      </div>
    <?php endif; ?>

    <?php
      $fotoBukti = [
          'Serah-terima keluar: kondisi barang' => $r['foto_serah_keluar_1'] ?? '',
          'Serah-terima keluar: barang diserahkan' => $r['foto_serah_keluar_2'] ?? '',
          'Pengembalian: kondisi barang' => $r['foto_serah_kembali_1'] ?? '',
          'Pengembalian: penyewa menyerahkan barang' => $r['foto_serah_kembali_2'] ?? '',
      ];
      $fotoBukti = array_filter($fotoBukti);
    ?>
    <?php if ($fotoBukti): ?>
      <div style="display:flex;flex-wrap:wrap;gap:var(--sp-3);margin-bottom:var(--sp-4);">
        <?php foreach ($fotoBukti as $label => $path): ?>
          <?php $src = strpos($path, 'http') === 0 ? $path : asset($path); ?>
          <a href="<?= e($src) ?>" target="_blank" rel="noopener noreferrer" style="font-size:var(--fs-xs);">
            <img src="<?= e($src) ?>" alt="<?= e($label) ?>" style="width:120px;height:90px;object-fit:cover;border-radius:var(--rad-sm);display:block;">
            <?= e($label) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($r['alasan_penolakan'])): ?>
      <div style="margin-bottom:var(--sp-4);padding:var(--sp-3);background:var(--maint-bg);border-radius:var(--rad-sm);color:oklch(35% 0.16 27);font-size:var(--fs-sm);">
        <strong>Alasan Penolakan:</strong> <?= e($r['alasan_penolakan']) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($r['nama_admin'])): ?>
      <div style="font-size:var(--fs-xs);color:var(--ink-muted);margin-bottom:var(--sp-4);">
        Terakhir diproses oleh admin: <strong><?= e($r['nama_admin']) ?></strong>
      </div>
    <?php endif; ?>

    <!-- AKSI STATUS -->
    <div style="padding-top:var(--sp-4);border-top:1px solid var(--line);">
      <span style="font-size:var(--fs-xs);font-weight:700;text-transform:uppercase;color:var(--ink-muted);display:block;margin-bottom:8px;">Kelola Status Transaksi:</span>

      <?php if ($r['status'] === 'menunggu'): ?>
        <div style="display:flex;flex-wrap:wrap;gap:var(--sp-3);align-items:flex-start;">
          <form action="<?= url('actions/admin/penyewaan-status.php') ?>" method="POST" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input type="hidden" name="status" value="disetujui">
            <button class="btn btn--primary" type="submit" onclick="return confirm('Setujui transaksi <?= e($r['kode']) ?>?')">
              ✓ Setujui Pengajuan
            </button>
          </form>

          <details style="flex:1;min-width:260px;">
            <summary class="btn btn--ghost btn--sm" style="color:oklch(45% 0.16 27);cursor:pointer;display:inline-block;">✕ Tolak Pengajuan...</summary>
            <form action="<?= url('actions/admin/penyewaan-status.php') ?>" method="POST" style="margin-top:var(--sp-2);">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <input type="hidden" name="status" value="ditolak">
              <textarea class="textarea" name="alasan_penolakan" rows="2" placeholder="Wajib tuliskan alasan penolakan..." required style="margin-bottom:var(--sp-2);font-size:var(--fs-xs);"></textarea>
              <button class="btn btn--danger btn--sm" type="submit" onclick="return confirm('Yakin ingin menolak pengajuan ini?')">Konfirmasi Tolak</button>
            </form>
          </details>
        </div>

      <?php elseif ($r['status'] === 'disetujui'): ?>
        <div style="display:flex;gap:var(--sp-3);align-items:center;">
          <form action="<?= url('actions/admin/penyewaan-status.php') ?>" method="POST" enctype="multipart/form-data" style="display:grid;gap:var(--sp-2);max-width:420px;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input type="hidden" name="status" value="dipinjam">
            <label>Foto barang sebelum diserahkan <input class="input" type="file" name="foto_serah_keluar_1" accept="image/jpeg,image/png,image/webp" required></label>
            <label>Foto barang diserahkan ke penyewa <input class="input" type="file" name="foto_serah_keluar_2" accept="image/jpeg,image/png,image/webp" required></label>
            <button class="btn btn--primary" type="submit" onclick="return confirm('Konfirmasi serah terima alat ke penyewa?')">
              Serah Terima (Sedang Dipinjam)
            </button>
          </form>

          <form action="<?= url('actions/admin/penyewaan-status.php') ?>" method="POST" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input type="hidden" name="status" value="dibatalkan">
            <button class="btn btn--ghost btn--sm" type="submit" onclick="return confirm('Batalkan transaksi sewa ini?')">
              Batalkan
            </button>
          </form>
        </div>

      <?php elseif ($r['status'] === 'dipinjam'): ?>
        <form action="<?= url('actions/admin/penyewaan-status.php') ?>" method="POST" enctype="multipart/form-data" style="display:grid;gap:var(--sp-2);max-width:420px;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="hidden" name="status" value="selesai">
          <label>Foto barang saat diterima kembali <input class="input" type="file" name="foto_serah_kembali_1" accept="image/jpeg,image/png,image/webp" required></label>
          <label>Foto penyewa menyerahkan barang <input class="input" type="file" name="foto_serah_kembali_2" accept="image/jpeg,image/png,image/webp" required></label>
          <button class="btn btn--primary" type="submit" onclick="return confirm('Konfirmasi bahwa alat telah dikembalikan lengkap dan transaksi selesai?')">
            ✓ Konfirmasi Selesai (Alat Kembali)
          </button>
        </form>

      <?php else: ?>
        <p class="text-muted" style="margin:0;font-size:var(--fs-sm);">Status transaksi ini sudah <strong><?= strtoupper($r['status']) ?></strong> (Final).</p>
      <?php endif; ?>
    </div>
  </div>
</div>
