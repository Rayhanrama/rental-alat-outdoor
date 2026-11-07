<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$u = current_user();
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$u['id']]);
$userData = $stmt->fetch();
if (!$userData) {
    redirect('logout.php');
}

$pageTitle = 'Profil Saya — RimbaRent';
$activeNav = 'profil';
require_once __DIR__ . '/../includes/header.php';
?>

<main id="main">
  <section class="page-hero">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Profil Saya</span>
      </nav>
      <p class="eyebrow">Akun Pengguna</p>
      <h1>Pengaturan Profil</h1>
      <p>Kelola data diri, kontak WhatsApp, alamat, dan kata sandi akunmu.</p>
    </div>
  </section>

  <section class="section section--paper">
    <div class="container">
      <div class="auth-wrapper" style="max-width: 650px;">
        <div class="form-card">
          <form action="<?= url('actions/profil-update.php') ?>" method="POST" novalidate>
            <?= csrf_field() ?>

            <h3 style="font-size:var(--fs-lg);margin-bottom:var(--sp-4);">Informasi Pribadi</h3>

            <div class="form-grid">
              <div class="form-field form-field--full">
                <label for="nama">Nama Lengkap <span class="req">*</span></label>
                <input class="input" type="text" id="nama" name="nama" value="<?= e($userData['nama']) ?>" required>
              </div>

              <div class="form-field">
                <label for="email">Alamat Email</label>
                <input class="input" type="email" id="email" value="<?= e($userData['email']) ?>" disabled style="background:var(--cream);cursor:not-allowed">
                <span class="hint">Email tidak dapat diubah (digunakan untuk login).</span>
              </div>

              <div class="form-field">
                <label for="no_wa">Nomor WhatsApp <span class="req">*</span></label>
                <input class="input" type="tel" id="no_wa" name="no_wa" value="<?= e($userData['no_wa']) ?>" required>
              </div>

              <div class="form-field form-field--full">
                <label for="alamat">Alamat Lengkap</label>
                <textarea class="textarea" id="alamat" name="alamat" rows="3"><?= e($userData['alamat']) ?></textarea>
              </div>
            </div>

            <hr style="border:none;border-top:1px solid var(--line);margin:var(--sp-6) 0;">

            <h3 style="font-size:var(--fs-lg);margin-bottom:var(--sp-4);">Ganti Kata Sandi (Opsional)</h3>
            <p class="text-muted" style="margin-bottom:var(--sp-4);font-size:var(--fs-sm);">Biarkan kosong jika tidak ingin mengganti kata sandi.</p>

            <div class="form-grid">
              <div class="form-field">
                <label for="password_baru">Kata Sandi Baru</label>
                <input class="input" type="password" id="password_baru" name="password_baru" placeholder="Minimal 6 karakter">
              </div>

              <div class="form-field">
                <label for="password_konfirmasi">Ulangi Kata Sandi Baru</label>
                <input class="input" type="password" id="password_konfirmasi" name="password_konfirmasi" placeholder="Ketik ulang sandi baru">
              </div>
            </div>

            <div class="form-actions mt-6">
              <button class="btn btn--primary btn--lg" type="submit">
                Simpan Perubahan
                <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
