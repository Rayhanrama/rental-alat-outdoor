<?php
require_once __DIR__ . '/../includes/init.php';

$pageTitle = 'Tentang & Kontak — RimbaRent';
$activeNav = 'tentang';
require_once __DIR__ . '/../includes/header.php';
?>

<main id="main">

  <!-- ================= PAGE HEADER ================= -->
  <section class="page-hero">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Tentang &amp; Kontak</span>
      </nav>
      <p class="eyebrow">Tentang Kami</p>
      <h1>RimbaRent, teman perjalananmu</h1>
      <p>Berawal dari kecintaan pada gunung dan keinginan membantu pendaki pemula, RimbaRent hadir menyediakan alat outdoor berkualitas dengan harga yang bersahabat.</p>
    </div>
  </section>

  <!-- ================= TENTANG ================= -->
  <section class="section section--paper" aria-labelledby="tentang-title">
    <div class="container">
      <div class="about-split">
        <div>
          <span class="eyebrow">Siapa Kami</span>
          <h2 id="tentang-title" class="mt-6">Dari pendaki, untuk pendaki</h2>
          <p class="lead">RimbaRent didirikan pada 2019 di Padang sebagai penyewaan alat outdoor terpercaya. Kini kami melayani ribuan penyewa — terutama mahasiswa dan komunitas pendaki.</p>
          <p>Kami percaya bahwa biaya tidak seharusnya menghalangi siapa pun untuk menjelajah. Karena itu setiap alat kami rawat rutin, diperiksa sebelum disewakan, dan disewakan dengan harga yang jujur.</p>

          <div class="value-list mt-6">
            <div class="value-item">
              <div class="value-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3Z"/></svg></div>
              <div><h3>Visi</h3><p>Menjadi penyedia rental alat outdoor paling terpercaya dan ramah untuk pendaki muda di Indonesia.</p></div>
            </div>
            <div class="value-item">
              <div class="value-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M6 21V7l6-4 6 4v14"/><path d="M10 21v-6h4v6"/></svg></div>
              <div><h3>Misi</h3><p>Menyediakan alat yang bersih, aman, dan layak pakai, dengan proses sewa yang sederhana dan transparan.</p></div>
            </div>
          </div>
        </div>

        <div class="about-media" aria-label="Foto suasana RimbaRent">
          <img src="<?= asset('assets/images/hero/gambar1.jpeg') ?>" alt="Pendaki menikmati pemandangan puncak gunung bersama RimbaRent" onerror="this.style.display='none'">
        </div>
      </div>

      <!-- Keunggulan -->
      <hr class="rule mt-7">
      <div class="section-head section-head--center mt-7">
        <span class="eyebrow">Keunggulan</span>
        <h2>Kenapa memilih RimbaRent</h2>
      </div>

      <div class="grid features-grid">
        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></div>
          <h3>Alat Terawat</h3>
          <p>Setiap alat dibersihkan dan diperiksa fungsi sebelum diserahkan ke penyewa.</p>
        </article>
        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M5 6h14"/><path d="M5 6a3 3 0 0 0 0 6h14a3 3 0 0 0 0-6"/></svg></div>
          <h3>Harga Jujur</h3>
          <p>Tarif per hari jelas, tanpa biaya tersembunyi. Diskon otomatis untuk sewa 3 hari ke atas.</p>
        </article>
        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 0 1-11.8 7L3 20l1.1-4.9A8 8 0 1 1 20 12Z"/><path d="M8.5 9.5c0 3 2 5 5 5"/></svg></div>
          <h3>Konsultasi Gratis</h3>
          <p>Bingung pilih alat? Tim kami siap membantu merencanakan perlengkapan perjalananmu.</p>
        </article>
        <article class="feature-card">
          <div class="feature-card__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18"/><path d="M3 12h18"/></svg></div>
          <h3>Antar-Jemput</h3>
          <p>Gratis antar-jemput alat untuk area Padang kota dengan pemesanan paket lengkap.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- ================= KONTAK ================= -->
  <section class="section section--cream" id="kontak" aria-labelledby="kontak-title">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Kontak</span>
        <h2 id="kontak-title">Hubungi &amp; kunjungi kami</h2>
        <p class="lead">Punya pertanyaan sebelum menyewa? Hubungi kami melalui salah satu kanal berikut.</p>
      </div>

      <div class="contact-grid">
        <div class="contact-list">
          <div class="contact-item">
            <div class="contact-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 0 1-11.8 7L3 20l1.1-4.9A8 8 0 1 1 20 12Z"/><path d="M8.5 9.5c0 3 2 5 5 5"/></svg></div>
            <div><h3>WhatsApp</h3><p>0812-3456-7890<br>Balasan tercepat, Senin–Sabtu</p></div>
          </div>
          <div class="contact-item">
            <div class="contact-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></div>
            <div><h3>Email</h3><p>halo@rimbarent.id<br>Untuk kerja sama &amp; komunitas</p></div>
          </div>
          <div class="contact-item">
            <div class="contact-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg></div>
            <div><h3>Alamat</h3><p>Jl. Rimba Raya No. 12, Padang 25111<br>Patokan: seberang Taman Rimba</p></div>
          </div>
          <div class="contact-item">
            <div class="contact-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
            <div>
              <h3>Jam Operasional</h3>
              <ul class="hours-list">
                <li><span>Senin – Jumat</span><span>08.00 – 20.00</span></li>
                <li><span>Sabtu</span><span>08.00 – 18.00</span></li>
                <li><span>Minggu</span><span>Tutup</span></li>
              </ul>
            </div>
          </div>

          <div>
            <h3 style="font-size:var(--fs-base);margin-bottom:var(--sp-3)">Ikuti kami</h3>
            <div class="social-row">
              <a class="social-link" href="#" aria-label="Instagram RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></a>
              <a class="social-link" href="#" aria-label="WhatsApp RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 0 1-11.8 7L3 20l1.1-4.9A8 8 0 1 1 20 12Z"/><path d="M8.5 9.5c0 3 2 5 5 5"/></svg></a>
              <a class="social-link" href="#" aria-label="TikTok RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3v10a4 4 0 1 1-4-4"/><path d="M15 7a5 5 0 0 0 5 3"/></svg></a>
              <a class="social-link" href="#" aria-label="Email RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></a>
            </div>
          </div>
        </div>

        <!-- Map placeholder -->
        <div class="map-placeholder" role="img" aria-label="Peta lokasi RimbaRent (placeholder, bukan peta sebenarnya)">
          <div class="map-pin">
            <span class="map-pin__badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            </span>
            <b>Basecamp RimbaRent</b>
            <span>Jl. Rimba Raya No. 12, Padang · Lokasi Basecamp</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= CTA ================= -->
  <section class="section section--paper" aria-labelledby="cta-title">
    <div class="container">
      <div class="cta-band">
        <div>
          <h2 id="cta-title">Siap memulai petualangan?</h2>
          <p>Amankan alatmu sekarang. Konsultasi gratis, bayar saat pengambilan.</p>
        </div>
        <div class="cta-band__actions">
          <a class="btn btn--accent btn--lg" href="<?= url('pages/rental.php') ?>">Mulai Rental</a>
          <a class="btn btn--outline-light btn--lg" href="<?= url('pages/katalog.php') ?>">Lihat Katalog</a>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
