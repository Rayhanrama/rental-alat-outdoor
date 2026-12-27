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

$stokTerpakai = stok_terpakai_semua($pdo, (int)$sewa['id']);

// Barang yang sedang disewa pada pengajuan ini (urutan build dipertahankan).
$stmt = $pdo->prepare("
    SELECT a.id, a.nama, a.gambar, a.harga_per_hari, a.stok, d.jumlah
    FROM penyewaan_detail d
    JOIN alat a ON d.alat_id = a.id
    WHERE d.penyewaan_id = ?
    ORDER BY d.id
");
$stmt->execute([$id]);
$cartItems = [];
foreach ($stmt->fetchAll() as $row) {
    $tersedia = hitung_sisa_stok((int)$row['stok'], $stokTerpakai[(int)$row['id']] ?? 0);
    $cartItems[] = [
        'alat_id'       => (int)$row['id'],
        'nama'          => $row['nama'],
        'harga'         => (int)$row['harga_per_hari'],
        // Batas atas input = stok tersedia, tapi tidak boleh lebih kecil dari
        // jumlah yang sudah disewa (agar user tetap bisa menyimpan/menurunkan).
        'stok'          => max(1, $tersedia, (int)$row['jumlah']),
        'jumlah'        => (int)$row['jumlah'],
        'gambar'        => !empty($row['gambar'])
            ? (strpos($row['gambar'], 'http') === 0 ? $row['gambar'] : asset($row['gambar']))
            : '',
    ];
}

// Katalog alat yang boleh ditambahkan: pakai stok yang benar-benar tersedia
// pada rentang tanggal sewa ini (mengabaikan pengajuan ini sendiri), bukan stok total.
$katalog = $pdo->query("
    SELECT a.id, a.nama, a.gambar, a.harga_per_hari, a.stok
    FROM alat a
    WHERE a.status = 'tersedia'
    ORDER BY a.nama
")->fetchAll();

// Alat yang sudah ada di keranjang tidak perlu muncul lagi di pemilih.
// Alat yang stok tersedianya 0 (habis / sedang disewa orang lain di tanggal ini) juga disembunyikan.
$cartIds = array_column($cartItems, 'alat_id');
$pilihanAlat = [];
foreach ($katalog as $a) {
    if (in_array((int)$a['id'], $cartIds, true)) continue;
    $tersedia = hitung_sisa_stok((int)$a['stok'], $stokTerpakai[(int)$a['id']] ?? 0);
    if ($tersedia <= 0) continue;
    $pilihanAlat[] = [
        'alat_id'       => (int)$a['id'],
        'nama'          => $a['nama'],
        'harga'         => (int)$a['harga_per_hari'],
        'stok'          => $tersedia,
        'gambar'        => !empty($a['gambar'])
            ? (strpos($a['gambar'], 'http') === 0 ? $a['gambar'] : asset($a['gambar']))
            : '',
    ];
}

$pageTitle = 'Edit Pengajuan — RimbaRent';
$activeNav = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>
<main id="main">
  <section class="page-hero"><div class="container"><p class="eyebrow">Ubah Pengajuan</p><h1>Edit pengajuan <?= e($sewa['kode']) ?></h1><p>Kamu bisa menambah, mengurangi, atau menghapus alat selama admin belum menyetujui pengajuan.</p></div></section>
  <section class="section section--paper"><div class="container"><div class="form-card" style="max-width:820px;margin:auto;">
    <form action="<?= url('actions/rental-edit-simpan.php') ?>" method="POST" id="editForm">
      <?= csrf_field() ?><input type="hidden" name="penyewaan_id" value="<?= (int)$sewa['id'] ?>">
      <div class="form-grid" style="margin-bottom:var(--sp-5);">
        <div class="form-field"><label for="mulai">Tanggal mulai</label><input class="input" type="date" id="mulai" name="mulai" min="<?= date('Y-m-d') ?>" value="<?= e($sewa['tanggal_mulai']) ?>" required></div>
        <div class="form-field"><label for="kembali">Tanggal kembali</label><input class="input" type="date" id="kembali" name="kembali" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($sewa['tanggal_kembali']) ?>" required></div>
      </div>

      <h2 style="font-size:var(--fs-md);margin-bottom:var(--sp-3);">Alat yang disewa</h2>

      <!-- DAFTAR ALAT TERPILIH -->
      <div id="cartList" style="display:flex;flex-direction:column;gap:var(--sp-2);"></div>

      <p class="text-muted" id="cartEmptyMsg" style="text-align:center;padding:var(--sp-4);font-size:var(--fs-sm);border:1px dashed var(--line);border-radius:var(--rad-sm);margin:var(--sp-2) 0;" hidden>
        Belum ada alat pada pengajuan ini. Tambahkan minimal satu alat di bawah.
      </p>

      <!-- TAMBAH ALAT -->
      <div style="background:var(--cream);padding:var(--sp-4);border-radius:var(--rad-md);border:1px solid var(--line);margin:var(--sp-4) 0;">
        <label for="alatSelect" style="font-size:var(--fs-xs);font-weight:600;display:block;margin-bottom:6px;">Tambah alat lain:</label>
        <div style="display:grid;grid-template-columns:1fr 100px auto;gap:var(--sp-3);align-items:center;">
          <select class="select" id="alatSelect">
            <option value="">— Pilih alat outdoor —</option>
            <?php foreach ($pilihanAlat as $p): ?>
              <option value="<?= $p['alat_id'] ?>"><?= e($p['nama']) ?> — <?= rupiah($p['harga']) ?>/hari (stok <?= $p['stok'] ?>)</option>
            <?php endforeach; ?>
          </select>
          <input class="input" type="number" id="qtyInput" min="1" value="1" aria-label="Jumlah alat yang ditambahkan">
          <button class="btn btn--primary" type="button" id="btnTambah" style="white-space:nowrap;">+ Tambah</button>
        </div>
        <?php if (empty($pilihanAlat)): ?>
          <p class="text-muted" style="margin:var(--sp-2) 0 0;font-size:var(--fs-xs);">Semua alat yang tersedia sudah ada di pengajuan ini.</p>
        <?php endif; ?>
      </div>

      <!-- TOTAL -->
      <div style="display:flex;justify-content:space-between;align-items:center;gap:var(--sp-3);padding:var(--sp-3);background:var(--cream);border-radius:var(--rad-sm);margin-bottom:var(--sp-4);">
        <div>
          <span class="text-muted" style="font-size:var(--fs-xs);display:block;">Total estimasi</span>
          <b id="totalBiaya" style="font-size:var(--fs-lg);">Rp0</b>
        </div>
        <span class="text-muted" id="totalInfo" style="font-size:var(--fs-sm);text-align:right;"></span>
      </div>

      <div class="form-field" style="margin-top:var(--sp-4);"><label for="catatan">Catatan</label><textarea class="textarea" id="catatan" name="catatan" rows="3"><?= e($sewa['catatan']) ?></textarea></div>
      <div class="form-actions mt-6"><button class="btn btn--primary" type="submit">Simpan Perubahan</button><a class="btn btn--ghost" href="<?= url('pages/riwayat.php') ?>">Batal</a></div>
    </form>
  </div></div></section>
</main>

<script>
var cart = <?= json_encode($cartItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
var katalog = <?= json_encode($pilihanAlat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

var rupiahFmt = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
function formatRp(n) { return rupiahFmt.format(Number.isFinite(n) ? n : 0); }

function getDays() {
  var s = document.getElementById('mulai').value;
  var e = document.getElementById('kembali').value;
  if (!s || !e) return 0;
  var diff = Math.round((new Date(e) - new Date(s)) / 86400000);
  return diff > 0 ? diff : 0;
}

function gambarHtml(item) {
  if (item.gambar) {
    return '<img src="' + item.gambar.replace(/"/g, '&quot;') + '" alt="" loading="lazy" ' +
           'style="width:56px;height:56px;object-fit:cover;border-radius:var(--rad-sm);border:1px solid var(--line);flex-shrink:0;" ' +
           'onerror="this.style.display=\'none\'">';
  }
  return '<div style="width:56px;height:56px;border-radius:var(--rad-sm);border:1px solid var(--line);flex-shrink:0;display:grid;place-items:center;background:var(--cream);font-size:var(--fs-xs);color:var(--ink-muted);">Foto</div>';
}

function renderCart() {
  var list = document.getElementById('cartList');
  var emptyMsg = document.getElementById('cartEmptyMsg');
  list.innerHTML = '';

  if (cart.length === 0) { emptyMsg.hidden = false; } else { emptyMsg.hidden = true; }

  var totalPerHari = 0, totalUnit = 0;
  var days = getDays();

  cart.forEach(function (item, idx) {
    totalPerHari += item.harga * item.jumlah;
    totalUnit += item.jumlah;

    var row = document.createElement('div');
    row.style.cssText = 'display:flex;align-items:center;gap:var(--sp-3);padding:var(--sp-2);border:1px solid var(--line);border-radius:var(--rad-sm);';
    row.innerHTML =
      gambarHtml(item) +
      '<div style="flex:1;min-width:0;">' +
        '<strong style="display:block;">' + escapeHtml(item.nama) + '</strong>' +
        '<small class="text-muted">' + formatRp(item.harga) + '/hari · stok ' + item.stok + '</small>' +
      '</div>' +
      '<input type="number" min="1" max="' + item.stok + '" value="' + item.jumlah + '" ' +
        'aria-label="Jumlah ' + escapeHtml(item.nama) + '" data-idx="' + idx + '">' +
      '<button class="btn btn--ghost btn--sm" type="button" data-idx="' + idx + '" ' +
        'style="color:oklch(45% 0.16 27);padding:0.2rem 0.6rem;" title="Hapus alat">&times;</button>' +
      '<input type="hidden" name="items[' + idx + '][alat_id]" value="' + item.alat_id + '">' +
      '<input type="hidden" name="items[' + idx + '][jumlah]" value="' + item.jumlah + '">';
    list.appendChild(row);
  });

  // Pasang class & listener setelah render
  list.querySelectorAll('input[type=number]').forEach(function (inp) {
    inp.className = 'input';
    inp.style.maxWidth = '90px';
    inp.addEventListener('change', function () { ubahJumlah(parseInt(inp.dataset.idx, 10), inp.value); });
  });
  list.querySelectorAll('button[data-idx]').forEach(function (btn) {
    btn.addEventListener('click', function () { hapusItem(parseInt(btn.dataset.idx, 10)); });
  });

  document.getElementById('totalBiaya').textContent = formatRp(totalPerHari * days);
  document.getElementById('totalInfo').textContent = cart.length + ' jenis · ' + totalUnit + ' unit · ' + days + ' hari';
}

function ubahJumlah(idx, val) {
  var q = parseInt(val, 10);
  var maks = cart[idx].stok;
  if (isNaN(q) || q < 1) q = 1;
  if (q > maks) { q = maks; alert('Stok tersedia hanya ' + maks + ' unit untuk ' + cart[idx].nama + '.'); }
  cart[idx].jumlah = q;
  renderCart();
}

function hapusItem(idx) {
  if (!confirm('Hapus ' + cart[idx].nama + ' dari pengajuan?')) return;
  var removed = cart.splice(idx, 1)[0];
  if (removed && !katalog.some(function (k) { return k.alat_id === removed.alat_id; })) {
    katalog.push({
      alat_id: removed.alat_id,
      nama: removed.nama,
      harga: removed.harga,
      stok: removed.stok,
      gambar: removed.gambar
    });
  }
  renderCart();
  sinkronPilihan();
}

function sinkronPilihan() {
  var sel = document.getElementById('alatSelect');
  if (!sel) return;
  var inCart = cart.map(function (c) { return String(c.alat_id); });

  while (sel.options.length > 1) sel.remove(1);

  katalog.forEach(function (k) {
    if (inCart.indexOf(String(k.alat_id)) !== -1) return;
    if (k.stok <= 0) return;
    var opt = document.createElement('option');
    opt.value = k.alat_id;
    opt.textContent = k.nama + ' — ' + formatRp(k.harga) + '/hari (stok ' + k.stok + ')';
    sel.appendChild(opt);
  });
}

function refreshEditStok() {
  var mulai = document.getElementById('mulai').value;
  var kembali = document.getElementById('kembali').value;
  if (!mulai || !kembali || kembali <= mulai) return;
  fetch('<?= url("actions/cek-stok.php") ?>?mulai=' + encodeURIComponent(mulai) + '&kembali=' + encodeURIComponent(kembali) + '&exclude_id=<?= (int)$sewa["id"] ?>')
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (data) {
      if (!data || !data.ok || !data.stok) return;
      cart.forEach(function (item) {
        if (typeof data.stok[item.alat_id] === 'number') {
          item.stok = Math.max(1, data.stok[item.alat_id]);
          if (item.jumlah > item.stok) item.jumlah = item.stok;
        }
      });
      katalog.forEach(function (item) {
        if (typeof data.stok[item.alat_id] === 'number') {
          item.stok = data.stok[item.alat_id];
        }
      });
      renderCart();
      sinkronPilihan();
    })
    .catch(function () {});
}

function escapeHtml(str) {
  return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', function () {
  var sel = document.getElementById('alatSelect');
  var qty = document.getElementById('qtyInput');
  var btn = document.getElementById('btnTambah');

  if (btn) {
    btn.addEventListener('click', function () {
      if (!sel || !sel.value) { alert('Pilih alat terlebih dahulu.'); return; }
      var aid = parseInt(sel.value, 10);
      var item = null;
      for (var i = 0; i < katalog.length; i++) {
        if (katalog[i].alat_id === aid) { item = katalog[i]; break; }
      }
      if (!item) return;

      var j = Math.max(1, parseInt(qty.value, 10) || 1);
      if (item.stok <= 0) {
        alert('Stok ' + item.nama + ' sedang habis untuk tanggal sewa ini.');
        return;
      }
      if (j > item.stok) {
        alert('Stok tersedia hanya ' + item.stok + ' unit untuk ' + item.nama +
              ' pada tanggal ' + document.getElementById('mulai').value + ' s/d ' +
              document.getElementById('kembali').value + '.');
        j = item.stok;
      }
      cart.push({
        alat_id: item.alat_id,
        nama: item.nama,
        harga: item.harga,
        stok: item.stok,
        jumlah: j,
        gambar: item.gambar
      });
      qty.value = 1;
      renderCart();
      sinkronPilihan();
      sel.value = '';
    });
  }

  document.getElementById('mulai').addEventListener('change', function () { renderCart(); refreshEditStok(); });
  document.getElementById('kembali').addEventListener('change', function () { renderCart(); refreshEditStok(); });

  document.getElementById('editForm').addEventListener('submit', function (e) {
    if (cart.length === 0) {
      e.preventDefault();
      alert('Pengajuan harus memiliki minimal satu alat.');
    }
  });

  renderCart();
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
