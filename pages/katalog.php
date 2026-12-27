<?php
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Katalog Alat — RimbaRent';
$activeNav = 'katalog';

// Ambil kategori untuk filter bar
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY id ASC")->fetchAll();

// Parameter filter & search
$selectedKategoriSlug = trim($_GET['kategori'] ?? 'all');
$searchQuery = trim($_GET['q'] ?? '');

$sql = "
    SELECT a.*, k.nama AS nama_kategori, k.slug AS slug_kategori 
    FROM alat a 
    JOIN kategori k ON a.kategori_id = k.id 
    WHERE 1=1
";
$params = [];

if ($selectedKategoriSlug !== 'all' && !empty($selectedKategoriSlug)) {
    $sql .= " AND k.slug = :slug";
    $params['slug'] = $selectedKategoriSlug;
}

if (!empty($searchQuery)) {
    $sql .= " AND (a.nama LIKE :q OR a.deskripsi LIKE :q OR a.kode LIKE :q)";
    $params['q'] = '%' . $searchQuery . '%';
}

$sql .= " ORDER BY a.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alatList = $stmt->fetchAll();

$stokTerpakai = stok_terpakai_semua($pdo);

require_once __DIR__ . '/../includes/header.php';
?>

<main id="main">

  <!-- ================= PAGE HEADER ================= -->
  <section class="page-hero">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Katalog</span>
      </nav>
      <p class="eyebrow">Katalog Perlengkapan</p>
      <h1>Pilih perlengkapanmu</h1>
      <p><?= count($alatList) ?> alat outdoor terdata di sistem, lengkap dengan harga sewa per hari dan stok ketersediaan real-time.</p>
    </div>
  </section>

  <!-- ================= FILTER & PENCARIAN ================= -->
  <div class="container">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:var(--sp-4);margin-top:var(--sp-4);">
      <div class="filter-bar" role="group" aria-label="Filter kategori alat" style="margin:0;">
        <span class="filter-bar__label">Kategori:</span>
        <a class="chip <?= $selectedKategoriSlug === 'all' ? 'is-active' : '' ?>" href="<?= url('pages/katalog.php' . (!empty($searchQuery) ? '?q=' . urlencode($searchQuery) : '')) ?>">Semua</a>
        <?php foreach ($kategoriList as $k): ?>
          <a class="chip <?= $selectedKategoriSlug === $k['slug'] ? 'is-active' : '' ?>" href="<?= url('pages/katalog.php?kategori=' . urlencode($k['slug']) . (!empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '')) ?>">
            <?= e($k['nama']) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <form action="<?= url('pages/katalog.php') ?>" method="GET" style="display:flex;gap:var(--sp-2);min-width:260px;">
        <?php if ($selectedKategoriSlug !== 'all'): ?>
          <input type="hidden" name="kategori" value="<?= e($selectedKategoriSlug) ?>">
        <?php endif; ?>
        <input class="input" type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari tenda, carrier..." style="padding:0.45rem 0.8rem;font-size:var(--fs-sm);">
        <button class="btn btn--primary btn--sm" type="submit">Cari</button>
      </form>
    </div>
  </div>

  <!-- ================= GRID PRODUK ================= -->
  <section class="section section--paper" aria-label="Daftar alat outdoor">
    <div class="container">
      <?php if (empty($alatList)): ?>
        <p class="empty-state" style="display:block;padding:var(--sp-8) 0;text-align:center;">
          Tidak ada alat yang ditemukan untuk kategori atau kata kunci tersebut.
          <br><br>
          <a class="btn btn--ghost btn--sm" href="<?= url('pages/katalog.php') ?>">Reset Pencarian</a>
        </p>
      <?php else: ?>
        <div class="grid products-grid">
          <?php foreach ($alatList as $p): ?>
            <?php
              $sisaStok = ($p['status'] === 'maintenance')
                ? 0
                : hitung_sisa_stok((int)$p['stok'], $stokTerpakai[(int)$p['id']] ?? 0);
              $imgSrc = strpos($p['gambar'], 'http') === 0 ? $p['gambar'] : asset($p['gambar']);
            ?>
            <article class="product-card" data-category="<?= e($p['slug_kategori']) ?>">
              <div class="product-card__media">
                <img src="<?= e($imgSrc) ?>" alt="<?= e($p['nama']) ?>" loading="lazy" onerror="this.style.display='none'">
              </div>
              <div class="product-card__body">
                <?php if ($p['status'] === 'maintenance'): ?>
                  <span class="badge badge--maint product-card__badge"><span class="badge__dot"></span>Maintenance</span>
                <?php elseif ($sisaStok > 0): ?>
                  <span class="badge badge--ok product-card__badge"><span class="badge__dot"></span>Tersedia (<?= $sisaStok ?> unit)</span>
                <?php else: ?>
                  <span class="badge badge--busy product-card__badge"><span class="badge__dot"></span>Sedang Disewa</span>
                <?php endif; ?>

                <span class="product-card__cat"><?= e($p['nama_kategori']) ?></span>
                <h3 class="product-card__name"><?= e($p['nama']) ?></h3>
                <div class="product-card__meta">
                  Kondisi: <?= e($p['kondisi']) ?><?= !empty($p['berat']) ? ' · ' . e($p['berat']) : '' ?>
                </div>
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
      <?php endif; ?>
    </div>
  </section>

  <!-- ================= CTA ================= -->
  <section class="section section--cream" aria-labelledby="cta-title">
    <div class="container">
      <div class="cta-band">
        <div>
          <h2 id="cta-title">Sudah menemukan alatmu?</h2>
          <p>Ajukan rental sekarang — estimasi biaya langsung terhitung otomatis dan tersimpan aman di akunmu.</p>
        </div>
        <div class="cta-band__actions">
          <a class="btn btn--accent btn--lg" href="<?= url('pages/rental.php') ?>">Mulai Rental</a>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
