<?php
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'RimbaRent — Rental Alat Outdoor Berkualitas';
$activeNav = 'home';

// Ambil semua kategori dari database
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY id ASC")->fetchAll();

// Ambil 4 produk populer dari database
$populerStmt = $pdo->query("
    SELECT a.*, k.nama AS nama_kategori 
    FROM alat a 
    JOIN kategori k ON a.kategori_id = k.id 
    WHERE a.populer = 1 
    ORDER BY a.id ASC 
    LIMIT 4
");
$populerList = $populerStmt->fetchAll();

// Jika kurang dari 4, fallback ke alat teratas
if (count($populerList) < 4) {
    $populerStmt = $pdo->query("
        SELECT a.*, k.nama AS nama_kategori 
        FROM alat a 
        JOIN kategori k ON a.kategori_id = k.id 
        ORDER BY a.id ASC 
        LIMIT 4
    ");
    $populerList = $populerStmt->fetchAll();
}

$stokTerpakai = stok_terpakai_semua($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<main id="main">

  <!-- ================= HERO ================= -->
  <section class="hero hero--placeholder" aria-labelledby="hero-title">
    <div class="hero__media" aria-hidden="true">
      <img src="<?= asset('assets/images/hero/gambar1.jpeg') ?>" alt="Dua pendaki berjalan di punggungan gunung saat matahari terbit" onerror="this.style.display='none'">
    </div>
    <div class="hero__overlay" aria-hidden="true"></div>

    <div class="hero__inner">
      <div class="hero__text">
        <p class="hero__eyebrow">Rental Alat Outdoor · Sejak 2019</p>
        <h1 id="hero-title">Siapkan Petualanganmu.</h1>
        <p class="hero__lead">Sewa perlengkapan outdoor berkualitas untuk menemani setiap perjalananmu — dari tenda sampai carrier, siap pakai dan terawat.</p>

        <div class="hero__cta">
          <a class="btn btn--accent btn--lg" href="<?= url('pages/katalog.php') ?>">
            Lihat Katalog
            <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </a>
          <a class="btn btn--outline-light btn--lg" href="<?= url('pages/rental.php') ?>">Sewa Sekarang</a>
        </div>

        <dl class="hero__stats">
          <div class="hero__stat"><b>120+</b><span>Alat siap sewa</span></div>
          <div class="hero__stat"><b>3.500+</b><span>Penyewa puas</span></div>
          <div class="hero__stat"><b>4.9/5</b><span>Rating pelanggan</span></div>
        </dl>
      </div>

      <figure class="hero__figure">
        <img src="<?= asset('assets/images/hero/gambar1.jpeg') ?>" alt="Dua pendaki berjalan di punggungan gunung saat matahari terbit" onerror="this.style.display='none'">
        <span class="hero__figure-fallback" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 19h18L14 6l-4 6-2-3-5 10Z"/><circle cx="8" cy="6" r="1.6"/></svg>
          <em>hero-hikers.jpg · 4:3</em>
        </span>
      </figure>
    </div>
  </section>

  <!-- ================= KATEGORI ================= -->
  <section class="section section--paper" aria-labelledby="kategori-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="eyebrow">Kategori Alat</span>
        <h2 id="kategori-title">Semua kebutuhan camping &amp; hiking</h2>
        <p class="lead center">Pilih dari kategori alat yang paling sering dibutuhkan pendaki — semuanya diperiksa sebelum disewakan.</p>
      </div>

      <div class="grid categories-grid">
        <?php foreach ($kategoriList as $k): ?>
          <a class="category-card" href="<?= url('pages/katalog.php?kategori=' . urlencode($k['slug'])) ?>">
            <div class="category-card__media">
              <?php 
                $imgSrc = strpos($k['gambar'], 'http') === 0 ? $k['gambar'] : asset($k['gambar']);
              ?>
              <img src="<?= e($imgSrc) ?>" alt="<?= e($k['nama']) ?>" onerror="this.style.display='none'">
              <span class="category-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4 2 20h20L12 4Z"/><path d="M12 12 9 20h6l-3-8Z"/></svg>
              </span>
            </div>
            <div class="category-card__body">
              <h3><?= e($k['nama']) ?></h3>
              <span><?= e($k['deskripsi'] ?? 'Peralatan outdoor') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ================= ALAT POPULER ================= -->
  <section class="section section--cream" aria-labelledby="populer-title">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Paling Dicari</span>
        <h2 id="populer-title">Alat populer minggu ini</h2>
        <p class="lead">Pilihan favorit para pendaki. Harga jelas per hari, status ketersediaan selalu diperbarui dari database.</p>
      </div>

      <div class="grid products-grid">
        <?php foreach ($populerList as $p): ?>
          <?php
            $sisaStok = ($p['status'] === 'maintenance')
              ? 0
              : hitung_sisa_stok((int)$p['stok'], $stokTerpakai[(int)$p['id']] ?? 0);
            $imgSrc = strpos($p['gambar'], 'http') === 0 ? $p['gambar'] : asset($p['gambar']);
          ?>
          <article class="product-card">
            <div class="product-card__media">
              <img src="<?= e($imgSrc) ?>" alt="<?= e($p['nama']) ?>" loading="lazy" onerror="this.style.display='none'">
            </div>
            <div class="product-card__body">
              <?php if ($p['status'] === 'maintenance'): ?>
                <span class="badge badge--maint product-card__badge"><span class="badge__dot"></span>Maintenance</span>
              <?php elseif ($sisaStok > 0): ?>
                <span class="badge badge--ok product-card__badge"><span class="badge__dot"></span>Tersedia (<?= $sisaStok ?>)</span>
              <?php else: ?>
                <span class="badge badge--busy product-card__badge"><span class="badge__dot"></span>Sedang Disewa</span>
              <?php endif; ?>

              <span class="product-card__cat"><?= e($p['nama_kategori']) ?></span>
              <h3 class="product-card__name"><?= e($p['nama']) ?></h3>
              <div class="product-card__foot" style="flex-wrap:wrap;gap:var(--sp-2);">
                <p class="price"><?= rupiah($p['harga_per_hari']) ?> <small>/ hari</small></p>
                <div style="display:inline-flex;gap:6px;align-items:center;">
                  <a class="btn btn--ghost btn--sm" href="<?= url('pages/detail.php?id=' . $p['id']) ?>">Detail</a>
                  <?php if ($p['status'] === 'tersedia' && $sisaStok > 0): ?>
                    <a class="btn btn--primary btn--sm" href="<?= url('actions/daftar-sewa-aksi.php?alat_id=' . $p['id'] . '&aksi=tambah') ?>" title="Masukkan ke Daftar Sewa">+ Sewa</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="center mt-6">
        <a class="btn btn--primary btn--lg" href="<?= url('pages/katalog.php') ?>">Lihat semua alat</a>
      </div>
    </div>
  </section>

  <!-- ================= KEUNGGULAN ================= -->
  <section class="section section--paper" aria-labelledby="keunggulan-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="eyebrow">Kenapa RimbaRent</span>
        <h2 id="keunggulan-title">Sewa tanpa ribet, alat terjamin</h2>
      </div>

      <div class="grid features-grid">
        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
          </div>
          <h3>Alat Berkualitas</h3>
          <p>Peralatan outdoor dirawat dan diperiksa sebelum disewakan, sehingga siap dipakai di medan apa pun.</p>
        </article>

        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M5 6h14"/><path d="M5 6a3 3 0 0 0 0 6h14a3 3 0 0 0 0-6"/></svg>
          </div>
          <h3>Harga Terjangkau</h3>
          <p>Harga rental ramah untuk mahasiswa dan komunitas, mulai Rp10.000 per hari tanpa biaya tersembunyi.</p>
        </article>

        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
          </div>
          <h3>Pilihan Lengkap</h3>
          <p>Berbagai kebutuhan camping dan hiking tersedia — dari tenda, carrier, hingga cooking set lengkap.</p>
        </article>

        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h7l-1 8 10-12h-7l1-8Z"/></svg>
          </div>
          <h3>Mudah Disewa</h3>
          <p>Proses pengajuan rental sederhana — pilih alat, tentukan tanggal, ajukan, lalu ambil alatmu.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- ================= CARA RENTAL ================= -->
  <section class="section section--cream" aria-labelledby="cara-title">
    <div class="container">
      <div class="section-head section-head--center">
        <span class="eyebrow">Alur Sewa</span>
        <h2 id="cara-title">4 langkah mudah menyewa alat</h2>
      </div>

      <div class="grid steps-grid">
        <article class="step-card">
          <span class="step-card__num" aria-hidden="true">1</span>
          <h3>Pilih Alat</h3>
          <p>Buka katalog, lihat spesifikasi dan cek ketersediaan alat yang kamu perlukan.</p>
        </article>

        <article class="step-card">
          <span class="step-card__num" aria-hidden="true">2</span>
          <h3>Ajukan Rental</h3>
          <p>Isi form pemesanan dengan tanggal mulai dan pengembalian. Total biaya terhitung otomatis.</p>
        </article>

        <article class="step-card">
          <span class="step-card__num" aria-hidden="true">3</span>
          <h3>Konfirmasi Tim</h3>
          <p>Admin memverifikasi ketersediaan dan status pengajuanmu langsung diperbarui di sistem.</p>
        </article>

        <article class="step-card">
          <span class="step-card__num" aria-hidden="true">4</span>
          <h3>Ambil &amp; Berangkat</h3>
          <p>Ambil alat di toko RimbaRent Padang, periksa kondisi bersama, dan nikmati petualanganmu.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- ================= CTA ================= -->
  <section class="section section--paper" aria-labelledby="cta-title">
    <div class="container">
      <div class="cta-band">
        <div>
          <h2 id="cta-title">Sudah siap menjelajah?</h2>
          <p>Amankan alatmu lebih awal. Stok terbatas di musim pendakian — ajukan rental sekarang, bayar saat pengambilan.</p>
        </div>
        <div class="cta-band__actions">
          <a class="btn btn--accent btn--lg" href="<?= url('pages/rental.php') ?>">Mulai Rental</a>
          <a class="btn btn--outline-light btn--lg" href="<?= url('pages/katalog.php') ?>">Lihat Katalog</a>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
