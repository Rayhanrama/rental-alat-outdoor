<?php
require_once __DIR__ . '/init.php';
require_admin();

$adminUser = current_user();
$flash = get_flash();
$adminNav = $adminNav ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Admin Panel — RimbaRent';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($adminTitle) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter+Tight:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>

<div class="admin-layout">

  <!-- SIDEBAR -->
  <aside class="admin-sidebar">
    <div class="admin-sidebar__head">
      <a class="admin-sidebar__brand" href="<?= url('admin/index.php') ?>">
        <span class="brand__mark" aria-hidden="true" style="color:var(--cream);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="width:24px;height:24px;"><path d="M12 3 3 20h18L12 3Z"/><path d="M12 13 8.5 20h7L12 13Z"/></svg>
        </span>
        <span style="font-family:var(--font-display);font-size:var(--fs-md);font-weight:700;">Rimba<b>Admin</b></span>
      </a>
    </div>

    <nav class="admin-sidebar__nav">
      <ul class="admin-sidebar__list">
        <li>
          <a class="admin-nav__link <?= $adminNav === 'dashboard' ? 'is-active' : '' ?>" href="<?= url('admin/index.php') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard
          </a>
        </li>
        <li>
          <a class="admin-nav__link <?= $adminNav === 'alat' ? 'is-active' : '' ?>" href="<?= url('admin/alat.php') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m14.7 6.3 5 5-9.4 9.4H5.3v-5l9.4-9.4Z"/><path d="m13.3 7.7 3 3"/></svg>
            Kelola Alat
          </a>
        </li>
        <li>
          <a class="admin-nav__link <?= $adminNav === 'kategori' ? 'is-active' : '' ?>" href="<?= url('admin/kategori.php') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/></svg>
            Kelola Kategori
          </a>
        </li>
        <li>
          <a class="admin-nav__link <?= $adminNav === 'penyewaan' ? 'is-active' : '' ?>" href="<?= url('admin/penyewaan.php') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            Transaksi Sewa
          </a>
        </li>
        <li>
          <a class="admin-nav__link <?= $adminNav === 'pengguna' ? 'is-active' : '' ?>" href="<?= url('admin/pengguna.php') ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Kelola Pengguna
          </a>
        </li>

        <li style="margin-top:var(--sp-4);padding-top:var(--sp-4);border-top:1px solid rgba(255,255,255,0.08);">
          <a class="admin-nav__link" href="<?= url('index.php') ?>" target="_blank">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            Buka Website
          </a>
        </li>
      </ul>
    </nav>

    <div class="admin-sidebar__foot">
      <div>Login sebagai:</div>
      <strong style="color:#fff;"><?= e($adminUser['nama']) ?></strong>
    </div>
  </aside>

  <!-- MAIN WRAPPER -->
  <div class="admin-main">

    <header class="admin-topbar">
      <div>
        <h2 style="font-size:var(--fs-md);margin:0;font-family:var(--font-display);"><?= e($adminPageHeader ?? 'Panel Kontrol') ?></h2>
      </div>
      <div style="display:flex;align-items:center;gap:var(--sp-3);">
        <span class="user-menu-badge">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;"><circle cx="12" cy="7" r="4"/><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/></svg>
          <?= e($adminUser['email']) ?>
        </span>
        <a class="btn btn--ghost btn--sm" href="<?= url('logout.php') ?>">Logout</a>
      </div>
    </header>

    <div class="admin-content">
      <?php if ($flash): ?>
        <?php
          $ftype = $flash['type'];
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
