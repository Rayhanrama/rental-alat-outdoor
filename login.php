<?php
require_once __DIR__ . '/includes/init.php';
require_guest();

$pageTitle = 'Masuk — RimbaRent';
$activeNav = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<main id="main">
  <section class="section section--paper">
    <div class="container">
      <div class="auth-wrapper">
        <div class="form-card">
          <div class="section-head section-head--center" style="margin-bottom: var(--sp-6);">
            <span class="eyebrow">Autentikasi</span>
            <h2>Masuk ke Akunmu</h2>
            <p class="lead center">Silakan masuk untuk menyewa alat atau mengelola rental.</p>
          </div>

          <form action="<?= url('actions/login.php') ?>" method="POST" novalidate>
            <?= csrf_field() ?>

            <div class="form-grid">
              <div class="form-field form-field--full">
                <label for="email">Alamat Email <span class="req">*</span></label>
                <input class="input" type="email" id="email" name="email" placeholder="nama@email.com" required autofocus autocomplete="email">
              </div>

              <div class="form-field form-field--full">
                <label for="password">Kata Sandi <span class="req">*</span></label>
                <input class="input" type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
              </div>
            </div>

            <div class="form-actions mt-6">
              <button class="btn btn--primary btn--block btn--lg" type="submit">
                Masuk Sekarang
                <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </button>
            </div>
          </form>

          <p class="auth-footer-text">
            Belum punya akun? <a href="<?= url('register.php') ?>" style="color:var(--forest);font-weight:600">Daftar sekarang</a>
          </p>

          <div style="margin-top:var(--sp-6);padding:var(--sp-3);background:var(--cream);border-radius:var(--rad-md);font-size:var(--fs-xs);color:var(--ink-muted);line-height:1.5">
            <b>Akun Demo:</b><br>
            • Admin: <code>admin@gmail.com</code> / <code>admin123</code><br>
            • Penyewa 1: <code>rayhan@gmail.com</code> / <code>rayhanganteng123</code><br>
            • Penyewa 2: <code>dhannisya@gmail.com</code> / <code>dhannisyacantik123</code>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
