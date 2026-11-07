  <!-- ================= FOOTER ================= -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a class="brand" href="<?= url('index.php') ?>">
            <span class="brand__mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 3 3 20h18L12 3Z"/><path d="M12 13 8.5 20h7L12 13Z"/>
              </svg>
            </span>
            <span class="brand__name">Rimba<b>Rent</b></span>
          </a>
          <p>Teman perjalananmu sejak 2019. Sewa perlengkapan outdoor berkualitas dengan harga ramah dan pelayanan cepat.</p>
          <div class="footer-social">
            <a href="#" aria-label="Instagram RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></a>
            <a href="https://wa.me/6281234567890" target="_blank" rel="noopener" aria-label="WhatsApp RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 0 1-11.8 7L3 20l1.1-4.9A8 8 0 1 1 20 12Z"/><path d="M8.5 9.5c0 3 2 5 5 5"/></svg></a>
            <a href="#" aria-label="TikTok RimbaRent"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3v10a4 4 0 1 1-4-4"/><path d="M15 7a5 5 0 0 0 5 3"/></svg></a>
          </div>
        </div>

        <nav class="footer-col" aria-label="Menu footer">
          <h4>Jelajahi</h4>
          <ul>
            <li><a href="<?= url('index.php') ?>">Home</a></li>
            <li><a href="<?= url('pages/katalog.php') ?>">Katalog Alat</a></li>
            <li><a href="<?= url('pages/rental.php') ?>">Rental</a></li>
            <li><a href="<?= url('pages/tentang.php') ?>">Tentang &amp; Kontak</a></li>
            <?php if (is_penyewa()): ?>
              <li><a href="<?= url('pages/riwayat.php') ?>">Riwayat Sewa</a></li>
            <?php endif; ?>
          </ul>
        </nav>

        <nav class="footer-col" aria-label="Kategori footer">
          <h4>Kategori</h4>
          <ul>
            <li><a href="<?= url('pages/katalog.php?kategori=tenda') ?>">Tenda</a></li>
            <li><a href="<?= url('pages/katalog.php?kategori=carrier') ?>">Carrier</a></li>
            <li><a href="<?= url('pages/katalog.php?kategori=sleeping-bag') ?>">Sleeping Bag</a></li>
            <li><a href="<?= url('pages/katalog.php?kategori=camping') ?>">Peralatan Camping</a></li>
          </ul>
        </nav>

        <div class="footer-col">
          <h4>Kontak</h4>
          <ul class="footer-contact">
            <li><b>WhatsApp:</b> 0812-3456-7890</li>
            <li><b>Email:</b> halo@rimbarent.id</li>
            <li><b>Alamat:</b> Jl. Rimba Raya No. 12, Padang</li>
            <li><b>Jam:</b> Senin–Sabtu, 08.00–20.00</li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; <span data-year><?= date('Y') ?></span> RimbaRent. Sistem Informasi Rental Alat Outdoor.</p>
        <p>Gear Up. Explore More.</p>
      </div>
    </div>
  </footer>

  <script src="<?= asset('js/script.js') ?>"></script>
</body>
</html>
