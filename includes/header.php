<?php
$user = current_user();
$flash = get_flash();
$title = !empty($pageTitle) ? $pageTitle : 'RimbaRent — Rental Alat Outdoor Berbasis Web';
$desc = !empty($pageDesc) ? $pageDesc : 'Sewa perlengkapan outdoor berkualitas di RimbaRent — tenda, carrier, sleeping bag, kompor, dan alat camping siap pakai.';
$active = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($desc) ?>">
  <title><?= e($title) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter+Tight:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body>
  <a class="skip-link" href="#main">Lewati ke konten utama</a>

  <!-- ================= HEADER / NAVBAR ================= -->
  <header class="site-header">
    <div class="container">
      <nav class="nav" aria-label="Navigasi utama">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="RimbaRent, kembali ke beranda">
          <span class="brand__mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3 3 20h18L12 3Z"/><path d="M12 13 8.5 20h7L12 13Z"/>
            </svg>
          </span>
          <span class="brand__name">Rimba<b>Rent</b></span>
        </a>

        <ul class="nav__menu">
          <li><a class="nav__link <?= $active === 'home' ? 'aria-current="page"' : '' ?>" href="<?= url('index.php') ?>">Home</a></li>
          <li><a class="nav__link <?= $active === 'katalog' ? 'aria-current="page"' : '' ?>" href="<?= url('pages/katalog.php') ?>">Katalog</a></li>
          <li>
            <a class="nav__link <?= $active === 'rental' ? 'aria-current="page"' : '' ?>" href="<?= url('pages/rental.php') ?>" style="display:inline-flex;align-items:center;gap:6px;">
              Daftar Sewa
              <?php $sewaCount = count_daftar_sewa(); if ($sewaCount > 0): ?>
                <span class="badge badge--ok" style="padding:0 6px;font-size:0.75rem;line-height:1.6;font-weight:700;"><?= $sewaCount ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li><a class="nav__link <?= $active === 'tentang' ? 'aria-current="page"' : '' ?>" href="<?= url('pages/tentang.php') ?>">Tentang</a></li>
          <li><a class="nav__link <?= $active === 'kontak' ? 'aria-current="page"' : '' ?>" href="<?= url('pages/tentang.php#kontak') ?>">Kontak</a></li>
          <?php if (is_penyewa()): ?>
            <li><a class="nav__link <?= $active === 'riwayat' ? 'aria-current="page"' : '' ?>" href="<?= url('pages/riwayat.php') ?>">Riwayat Saya</a></li>
          <?php endif; ?>
          <?php if (is_admin()): ?>
            <li><a class="nav__link" href="<?= url('admin/index.php') ?>" style="color:var(--earth);font-weight:700">★ Panel Admin</a></li>
          <?php endif; ?>
        </ul>

        <div class="nav__actions">
          <?php if (is_logged_in()): ?>
            <a class="btn btn--ghost btn--sm" href="<?= is_admin() ? url('admin/index.php') : url('pages/profil.php') ?>">
              <?= e($user['nama']) ?> <?= is_admin() ? '(Admin)' : '' ?>
            </a>
            <a class="btn btn--ghost btn--sm" href="<?= url('logout.php') ?>" title="Logout">Keluar</a>
          <?php else: ?>
            <a class="btn btn--ghost btn--sm" href="<?= url('login.php') ?>">Masuk</a>
            <a class="btn btn--primary" href="<?= url('pages/rental.php') ?>">Sewa Sekarang</a>
          <?php endif; ?>

          <button class="nav__toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="nav-drawer" aria-label="Buka menu navigasi">
            <span aria-hidden="true"></span>
          </button>
        </div>
      </nav>
    </div>

    <!-- Drawer mobile -->
    <div class="nav__drawer" id="nav-drawer" data-nav-drawer>
      <div class="container">
        <ul>
          <li><a href="<?= url('index.php') ?>">Home</a></li>
          <li><a href="<?= url('pages/katalog.php') ?>">Katalog</a></li>
          <li><a href="<?= url('pages/rental.php') ?>">Daftar Sewa (<?= count_daftar_sewa() ?>)</a></li>
          <li><a href="<?= url('pages/tentang.php') ?>">Tentang</a></li>
          <?php if (is_penyewa()): ?>
            <li><a href="<?= url('pages/riwayat.php') ?>">Riwayat Sewa</a></li>
            <li><a href="<?= url('pages/profil.php') ?>">Profil Saya</a></li>
          <?php endif; ?>
          <?php if (is_admin()): ?>
            <li><a href="<?= url('admin/index.php') ?>">Panel Admin</a></li>
          <?php endif; ?>
          <?php if (is_logged_in()): ?>
            <li><a href="<?= url('logout.php') ?>">Keluar (<?= e($user['nama']) ?>)</a></li>
          <?php else: ?>
            <li><a href="<?= url('login.php') ?>">Masuk (Login)</a></li>
            <li><a href="<?= url('register.php') ?>">Daftar Akun</a></li>
          <?php endif; ?>
        </ul>
        <?php if (!is_logged_in()): ?>
          <a class="btn btn--primary btn--block" href="<?= url('pages/rental.php') ?>">Sewa Sekarang</a>
        <?php endif; ?>
        <p class="drawer-contact">WhatsApp: 0812-3456-7890 · Senin–Sabtu 08.00–20.00</p>
      </div>
    </div>
  </header>

  <?php if ($flash): ?>
    <?php
      $ftype = $flash['type']; // 'success', 'danger', 'warning', 'info'
      $ftitle = [
          'success' => 'Berhasil!',
          'danger'  => 'Perhatian / Terjadi Kesalahan',
          'warning' => 'Perhatian!',
          'info'    => 'Pemberitahuan'
      ][$ftype] ?? 'Informasi';
    ?>
    <div class="modal-overlay" id="flashModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <div class="modal-card">
        <div class="modal-icon modal-icon--<?= e($ftype) ?>" aria-hidden="true">
          <?php if ($ftype === 'success'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          <?php elseif ($ftype === 'danger'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
          <?php elseif ($ftype === 'warning'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          <?php else: ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
          <?php endif; ?>
        </div>
        <h3 class="modal-title" id="modalTitle"><?= e($ftitle) ?></h3>
        <p class="modal-desc"><?= e($flash['message']) ?></p>
        <button class="btn btn--primary btn--block btn--lg" type="button" onclick="closeFlashModal()">
          Mengerti &amp; Tutup
        </button>
      </div>
    </div>
    <script>
      function closeFlashModal() {
        var m = document.getElementById('flashModal');
        if (m) m.classList.add('is-hidden');
      }
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeFlashModal();
      });
      document.addEventListener('click', function(e) {
        var m = document.getElementById('flashModal');
        if (m && e.target === m) closeFlashModal();
      });
    </script>
  <?php endif; ?>
