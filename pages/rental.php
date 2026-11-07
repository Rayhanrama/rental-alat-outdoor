<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$user = current_user();
$selectedAlatId = (int)($_GET['alat_id'] ?? 0);

// Ambil daftar alat yang tersedia (bukan maintenance)
$alatList = $pdo->query("
    SELECT a.*, k.nama AS nama_kategori 
    FROM alat a 
    JOIN kategori k ON a.kategori_id = k.id 
    WHERE a.status = 'tersedia'
    ORDER BY a.nama ASC
")->fetchAll();

// Ambil isi Daftar Sewa dari session
$initialCart = [];
if (!empty($_SESSION['daftar_sewa']) && is_array($_SESSION['daftar_sewa'])) {
    foreach ($_SESSION['daftar_sewa'] as $aid => $qty) {
        foreach ($alatList as $a) {
            if ((int)$a['id'] === (int)$aid) {
                $initialCart[] = [
                    'alat_id' => (int)$a['id'],
                    'nama'    => $a['nama'],
                    'harga'   => (int)$a['harga_per_hari'],
                    'stok'    => (int)$a['stok'],
                    'jumlah'  => max(1, (int)$qty),
                ];
                break;
            }
        }
    }
}

// Tambahkan juga jika ada parameter alat_id dari URL
if ($selectedAlatId > 0) {
    $exists = false;
    foreach ($initialCart as $c) {
        if ($c['alat_id'] === $selectedAlatId) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        foreach ($alatList as $a) {
            if ((int)$a['id'] === $selectedAlatId) {
                $initialCart[] = [
                    'alat_id' => (int)$a['id'],
                    'nama'    => $a['nama'],
                    'harga'   => (int)$a['harga_per_hari'],
                    'stok'    => (int)$a['stok'],
                    'jumlah'  => 1,
                ];
                break;
            }
        }
    }
}

$pageTitle = 'Form Rental — RimbaRent';
$activeNav = 'rental';
require_once __DIR__ . '/../includes/header.php';
?>

<main id="main">

  <!-- ================= PAGE HEADER ================= -->
  <section class="page-hero">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <a href="<?= url('pages/katalog.php') ?>">Katalog</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Rental</span>
      </nav>
      <p class="eyebrow">Pengajuan Sewa</p>
      <h1>Ajukan sewa perlengkapan</h1>
      <p>Kamu bisa menyewa <strong>banyak alat sekaligus</strong> dalam satu kali pengajuan. Tentukan tanggal dan tambahkan alat kebutuhanmu ke daftar.</p>
    </div>
  </section>

  <!-- ================= FORM + ESTIMASI ================= -->
  <section class="section section--paper" aria-labelledby="form-title">
    <div class="container">
      <div class="form-layout">

        <!-- FORM -->
        <div class="form-card">
          <h2 id="form-title" style="font-size:var(--fs-lg);margin-bottom:var(--sp-5)">Formulir Pengajuan Sewa</h2>

          <form action="<?= url('actions/rental-simpan.php') ?>" method="POST" id="rentalForm" novalidate>
            <?= csrf_field() ?>

            <!-- DATA PENYEWA -->
            <h3 style="font-size:var(--fs-base);margin:0 0 var(--sp-3);color:var(--forest);">1. Data Kontak Penyewa</h3>
            <div class="form-grid" style="margin-bottom:var(--sp-6);">
              <div class="form-field form-field--full">
                <label for="nama">Nama lengkap <span class="req">*</span></label>
                <input class="input" type="text" id="nama" name="nama" value="<?= e($user['nama']) ?>" required>
                <span class="hint">Harus sesuai kartu identitas saat pengambilan alat di toko.</span>
              </div>

              <div class="form-field">
                <label for="wa">Nomor WhatsApp <span class="req">*</span></label>
                <input class="input" type="tel" id="wa" name="wa" value="<?= e($user['no_wa']) ?>" required>
              </div>

              <div class="form-field">
                <label for="email">Email <span class="req">*</span></label>
                <input class="input" type="email" id="email" value="<?= e($user['email']) ?>" readonly style="background:var(--cream);cursor:not-allowed">
              </div>
            </div>

            <!-- PERIODE TANGGAL -->
            <h3 style="font-size:var(--fs-base);margin:0 0 var(--sp-3);color:var(--forest);">2. Periode Sewa</h3>
            <div class="form-grid" style="margin-bottom:var(--sp-6);">
              <div class="form-field">
                <label for="mulai">Tanggal mulai rental <span class="req">*</span></label>
                <input class="input" type="date" id="mulai" name="mulai" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
              </div>

              <div class="form-field">
                <label for="kembali">Tanggal pengembalian <span class="req">*</span></label>
                <input class="input" type="date" id="kembali" name="kembali" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
              </div>
            </div>

            <!-- PILIH ALAT MULTI-ITEM -->
            <h3 style="font-size:var(--fs-base);margin:0 0 var(--sp-3);color:var(--forest);">3. Pilih Alat yang Ingin Disewa</h3>
            <div style="background:var(--cream);padding:var(--sp-4);border-radius:var(--rad-md);border:1px solid var(--line);margin-bottom:var(--sp-4);">
              <div style="display:grid;grid-template-columns:1fr 110px auto;gap:var(--sp-3);align-items:end;">
                <div>
                  <label for="alatSelect" style="font-size:var(--fs-xs);font-weight:600;display:block;margin-bottom:4px;">Pilih Alat Outdoor:</label>
                  <select class="select" id="alatSelect">
                    <option value="">— Pilih alat outdoor —</option>
                    <?php foreach ($alatList as $a): ?>
                      <option value="<?= $a['id'] ?>" data-nama="<?= e($a['nama']) ?>" data-price="<?= $a['harga_per_hari'] ?>" data-stok="<?= $a['stok'] ?>">
                        <?= e($a['nama']) ?> — <?= rupiah($a['harga_per_hari']) ?>/hari (Stok: <?= $a['stok'] ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div>
                  <label for="qtyInput" style="font-size:var(--fs-xs);font-weight:600;display:block;margin-bottom:4px;">Jumlah:</label>
                  <input class="input" type="number" id="qtyInput" min="1" max="20" value="1">
                </div>

                <div>
                  <button class="btn btn--primary" type="button" id="btnAddTool" style="white-space:nowrap;">+ Tambah ke Daftar</button>
                </div>
              </div>
            </div>

            <!-- DAFTAR ALAT TERPILIH (KERANJANG) -->
            <div style="margin-bottom:var(--sp-6);">
              <div class="table-responsive">
                <table class="data-table" id="cartTable">
                  <thead>
                    <tr>
                      <th>Alat Outdoor</th>
                      <th>Harga/Hari</th>
                      <th style="width:110px;">Jumlah</th>
                      <th>Subtotal / Hari</th>
                      <th style="text-align:center;width:60px;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="cartTableBody">
                    <!-- Diisi lewat JS -->
                  </tbody>
                </table>
              </div>
              <p class="text-muted" id="cartEmptyMsg" style="text-align:center;padding:var(--sp-4);font-size:var(--fs-sm);border:1px dashed var(--line);border-radius:var(--rad-sm);margin-top:var(--sp-2);">
                Belum ada alat yang ditambahkan. Silakan pilih alat di atas lalu klik <strong>+ Tambah ke Daftar</strong>.
              </p>
            </div>

            <!-- CONTAINER HIDDEN INPUTS ITEMS -->
            <div id="hiddenInputsContainer"></div>

            <!-- CATATAN -->
            <h3 style="font-size:var(--fs-base);margin:0 0 var(--sp-3);color:var(--forest);">4. Catatan Tambahan</h3>
            <div class="form-field form-field--full" style="margin-bottom:var(--sp-6);">
              <label for="catatan">Kebutuhan / Permintaan Khusus <span class="text-muted">(opsional)</span></label>
              <textarea class="textarea" id="catatan" name="catatan" rows="3" placeholder="Contoh: ambil pagi pukul 07.30, butuh pasak ekstra, warna tenda biru jika ada, dll."></textarea>
            </div>

            <div class="form-actions">
              <button class="btn btn--primary btn--lg" type="submit" id="btnSubmit">
                Kirim Pengajuan Sewa
                <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </button>
              <a class="btn btn--ghost btn--lg" href="<?= url('pages/riwayat.php') ?>">Lihat Riwayat Sewa</a>
            </div>
          </form>
        </div>

        <!-- ESTIMASI STICKY -->
        <aside class="estimate" aria-labelledby="estimate-title">
          <div class="estimate__head">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M9 7h6M9 11h6M9 15h4"/></svg>
            <h3 id="estimate-title">Ringkasan Estimasi</h3>
          </div>

          <div class="estimate__rows">
            <div class="estimate__row"><span>Jenis alat</span><b id="estJenis">0 jenis</b></div>
            <div class="estimate__row"><span>Total unit</span><b id="estTotalQty">0 unit</b></div>
            <div class="estimate__row"><span>Total tarif / hari</span><b id="estPerDay">Rp0</b></div>
            <div class="estimate__row"><span>Lama rental</span><b id="estDays">0 hari</b></div>
          </div>

          <div class="estimate__total">
            <span>Total estimasi</span>
            <b id="estGrandTotal">Rp0</b>
          </div>

          <p class="estimate__note">
            Perhitungan resmi: <em>Total tarif per hari × Lama hari sewa</em>.
            Biaya deposit dibayarkan saat serah terima alat di toko.
          </p>
        </aside>

      </div>
    </div>
  </section>

</main>

<script>
// Data awal jika pre-selected dari katalog/detail
var cart = <?= json_encode($initialCart) ?>;

var rupiahFmt = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0
});

function formatRp(n) {
  return rupiahFmt.format(Number.isFinite(n) ? n : 0);
}

function getDays() {
  var s = document.getElementById('mulai').value;
  var e = document.getElementById('kembali').value;
  if (!s || !e) return 0;
  var d1 = new Date(s);
  var d2 = new Date(e);
  if (isNaN(d1) || isNaN(d2)) return 0;
  var diff = Math.round((d2 - d1) / 86400000);
  return diff > 0 ? diff : 0;
}

function renderCart() {
  var tbody = document.getElementById('cartTableBody');
  var emptyMsg = document.getElementById('cartEmptyMsg');
  var hiddenContainer = document.getElementById('hiddenInputsContainer');

  tbody.innerHTML = '';
  hiddenContainer.innerHTML = '';

  if (cart.length === 0) {
    emptyMsg.hidden = false;
    document.getElementById('cartTable').hidden = true;
  } else {
    emptyMsg.hidden = true;
    document.getElementById('cartTable').hidden = false;
  }

  var totalPerDay = 0;
  var totalQty = 0;
  var days = getDays();

  cart.forEach(function(item, idx) {
    var subPerDay = item.harga * item.jumlah;
    totalPerDay += subPerDay;
    totalQty += item.jumlah;

    var tr = document.createElement('tr');
    tr.innerHTML =
      '<td><b>' + escapeHtml(item.nama) + '</b></td>' +
      '<td>' + formatRp(item.harga) + '</td>' +
      '<td>' +
        '<input class="input" type="number" min="1" max="20" value="' + item.jumlah + '" style="padding:0.25rem 0.5rem;font-size:0.875rem;" onchange="updateCartQty(' + idx + ', this.value)">' +
      '</td>' +
      '<td><strong>' + formatRp(subPerDay) + '</strong></td>' +
      '<td style="text-align:center;">' +
        '<button class="btn btn--ghost btn--sm" type="button" style="color:oklch(45% 0.16 27);padding:0.2rem 0.5rem;" onclick="removeCartItem(' + idx + ')" title="Hapus alat">&times;</button>' +
      '</td>';
    tbody.appendChild(tr);

    // Hidden inputs untuk submit POST
    hiddenContainer.innerHTML +=
      '<input type="hidden" name="items[' + idx + '][alat_id]" value="' + item.alat_id + '">' +
      '<input type="hidden" name="items[' + idx + '][jumlah]" value="' + item.jumlah + '">';
  });

  // Update ringkasan estimasi
  document.getElementById('estJenis').textContent = cart.length + ' jenis';
  document.getElementById('estTotalQty').textContent = totalQty + ' unit';
  document.getElementById('estPerDay').textContent = formatRp(totalPerDay);
  document.getElementById('estDays').textContent = days + ' hari';
  document.getElementById('estGrandTotal').textContent = formatRp(totalPerDay * days);
}

function updateCartQty(idx, val) {
  var q = parseInt(val, 10);
  if (isNaN(q) || q < 1) q = 1;
  cart[idx].jumlah = q;
  renderCart();
}

function removeCartItem(idx) {
  cart.splice(idx, 1);
  renderCart();
}

function escapeHtml(str) {
  return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', function() {
  var btnAdd = document.getElementById('btnAddTool');
  var sel = document.getElementById('alatSelect');
  var qtyInput = document.getElementById('qtyInput');
  var mulaiInput = document.getElementById('mulai');
  var kembaliInput = document.getElementById('kembali');

  btnAdd.addEventListener('click', function() {
    var opt = sel.options[sel.selectedIndex];
    if (!sel.value || !opt) {
      alert('Pilih alat terlebih dahulu.');
      return;
    }
    var aid = parseInt(sel.value, 10);
    var nama = opt.getAttribute('data-nama');
    var harga = parseInt(opt.getAttribute('data-price'), 10) || 0;
    var stok = parseInt(opt.getAttribute('data-stok'), 10) || 0;
    var qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);

    // Cek apakah alat sudah ada di keranjang, jika ada tambahkan jumlahnya
    var found = false;
    for (var i = 0; i < cart.length; i++) {
      if (cart[i].alat_id === aid) {
        cart[i].jumlah += qty;
        found = true;
        break;
      }
    }
    if (!found) {
      cart.push({
        alat_id: aid,
        nama: nama,
        harga: harga,
        stok: stok,
        jumlah: qty
      });
    }

    sel.value = '';
    qtyInput.value = 1;
    renderCart();
  });

  mulaiInput.addEventListener('change', function() {
    if (kembaliInput.value <= mulaiInput.value) {
      var d = new Date(mulaiInput.value);
      d.setDate(d.getDate() + 2);
      kembaliInput.value = d.toISOString().split('T')[0];
    }
    kembaliInput.min = mulaiInput.value;
    renderCart();
  });

  kembaliInput.addEventListener('change', renderCart);

  // Validasi form saat submit
  document.getElementById('rentalForm').addEventListener('submit', function(e) {
    if (cart.length === 0) {
      e.preventDefault();
      alert('Pilih minimal satu alat outdoor ke daftar sewa sebelum mengirim pengajuan.');
      sel.focus();
    }
  });

  renderCart();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
