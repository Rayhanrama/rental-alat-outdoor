<?php
require_once __DIR__ . '/includes/init.php';
require_guest();

$pageTitle = 'Daftar Akun — RimbaRent';
$activeNav = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<main id="main">
  <section class="section section--paper">
    <div class="container">
      <div class="auth-wrapper" style="max-width: 580px;">
        <div class="form-card">
          <div class="section-head section-head--center" style="margin-bottom: var(--sp-6);">
            <span class="eyebrow">Pendaftaran Penyewa</span>
            <h2>Buat Akun RimbaRent</h2>
            <p class="lead center">Daftar sekarang untuk mulai sewa peralatan outdoor favoritmu.</p>
          </div>

          <form action="<?= url('actions/register.php') ?>" method="POST" novalidate>
            <?= csrf_field() ?>

            <div class="form-grid">
              <div class="form-field form-field--full">
                <label for="nama">Nama Lengkap <span class="req">*</span></label>
                <input class="input" type="text" id="nama" name="nama" placeholder="Contoh: Budi Prakoso" required autocomplete="name">
                <span class="hint">Harus sesuai kartu identitas (KTP/SIM/KTM) saat pengambilan alat.</span>
              </div>

              <div class="form-field">
                <label for="email">Alamat Email <span class="req">*</span></label>
                <input class="input" type="email" id="email" name="email" placeholder="nama@email.com" required autocomplete="email">
              </div>

              <div class="form-field">
                <label for="no_wa">Nomor WhatsApp <span class="req">*</span></label>
                <input class="input" type="tel" id="no_wa" name="no_wa" placeholder="0812xxxxxxxx" required autocomplete="tel">
              </div>

              <div class="form-field form-field--full">
                <label for="alamat">Alamat Domisili <span class="req">*</span></label>
                <textarea class="textarea" id="alamat" name="alamat" rows="2" placeholder="Alamat lengkap tempat tinggal atau kos saat ini..." required></textarea>
              </div>

              <div class="form-field">
                <label for="password">Kata Sandi <span class="req">*</span></label>
                <input class="input" type="password" id="password" name="password" placeholder="Minimal 6 karakter" minlength="6" required autocomplete="new-password">
              </div>

              <div class="form-field">
                <label for="password_confirm">Ulangi Kata Sandi <span class="req">*</span></label>
                <input class="input" type="password" id="password_confirm" name="password_confirm" placeholder="Ketik ulang kata sandi" minlength="6" required autocomplete="new-password">
              </div>
            </div>

            <div class="form-actions mt-6">
              <button class="btn btn--primary btn--block btn--lg" type="submit">
                Daftar Akun Baru
                <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </button>
            </div>
          </form>

          <p class="auth-footer-text">
            Sudah punya akun? <a href="<?= url('login.php') ?>" style="color:var(--forest);font-weight:600">Masuk ke sini</a>
          </p>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
