# Alur Serah-Terima Rental Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tambah bukti foto per transaksi untuk serah-terima keluar/masuk, kode inventaris otomatis, penyuntingan item penyewaan sebelum persetujuan, dan perapian tampilan kategori.

**Architecture:** Gunakan kolom foto nullable pada `penyewaan` melalui migrasi terpisah untuk database yang sudah ada. Perubahan status `dipinjam` dan `selesai` mewajibkan dua berkas foto per tahap, divalidasi dan disimpan melalui helper upload yang ada; data status/foto ditulis setelah validasi berhasil. Pengajuan `menunggu` dapat diedit oleh pemilik transaksi dengan pemeriksaan stok server-side dan transaksi DB. Kode alat baru dihitung dari angka terbesar kode `P<n>` di server; UI menampilkannya sebagai perkiraan dan server tetap menjadi sumber kebenaran.

**Tech Stack:** PHP prosedural, PDO/MySQL, HTML/CSS/JavaScript vanilla; tanpa dependensi baru.

**Spec:** Desain disepakati di percakapan: dua foto wajib saat barang diserahkan ke penyewa dan dua foto saat pengembalian, per transaksi; edit item/jumlah dan tanggal hanya saat `menunggu`; kategori dirapikan di tampilan pengelolaan yang ada; kode alat `P` bernomor berurutan.

## Global Constraints

- Ikuti pola proyek PHP/PDO dan session/CSRF yang sudah ada.
- Foto wajib JPG, PNG, atau WebP, batas 2 MB per foto, menggunakan `upload_image()`.
- Gunakan validasi sisi server untuk hak pemilik, status transaksi, tanggal, stok, dan upload.
- Tidak menambah dependency.
- Jangan menyimpan kode alat yang dikirim client sebagai sumber kebenaran.

## Review Focus

- Upload pasangan foto gagal sebagian: status transaksi harus tetap, dan file sementara/hasil upload tidak boleh membuat data transaksi tampak selesai.
- Penyewa mengubah detail saat status sudah berubah dari `menunggu`: tolak perubahan tanpa menyentuh detail/total.
- Banyak alat dan permintaan bersamaan: kode otomatis tetap unik, dengan penanganan benturan unique key.
- Stok berubah setelah halaman edit dibuka: validasi ulang ketika simpan, jangan izinkan kelebihan booking.
- URL gambar lama berasal dari sumber luar: tampilan bukti tetap aman dengan escaping dan tidak membuat kerusakan layout.

---

## File Structure

- Modify `database/rimbarent.sql`: tambahkan kolom bukti foto pada schema fresh-install.
- Create `database/migrasi_bukti_serah_terima.sql`: migrasi aman bagi database yang sudah berjalan.
- Modify `includes/functions.php`: gunakan helper upload gambar yang sudah ada dan helper pembentuk kode alat jika memang perlu diuji terpisah.
- Modify `admin/alat-form.php`, `actions/admin/alat-simpan.php`: kode otomatis, preview, dan pengisian server-side.
- Modify `admin/kategori.php`, `css/admin.css`: rapikan susunan daftar/form dan responsivitas tanpa mengubah CRUD.
- Modify `admin/penyewaan-modal.php`, `actions/admin/penyewaan-status.php`: form dua foto pada transisi keluar/pulang, galeri bukti, validasi status.
- Modify `pages/riwayat.php`, `actions/rental-simpan.php` atau handler edit khusus, serta `pages/rental-edit.php`: akses penyewa untuk edit selama menunggu dan ringkasan bukti foto.
- Create `tests/feature_checks.php`: pemeriksaan runnable berbasis assertion untuk aturan kode dan aturan validasi/domain yang dapat diuji tanpa framework.

## Task 1: Schema Bukti Foto Serah-Terima

**Files:**
- Modify: `database/rimbarent.sql`
- Create: `database/migrasi_bukti_serah_terima.sql`
- Test: `tests/feature_checks.php`

**Interfaces:**
- Produces: kolom nullable `foto_serah_keluar_1`, `foto_serah_keluar_2`, `foto_serah_kembali_1`, `foto_serah_kembali_2` pada `penyewaan`, tipe `VARCHAR(500) NULL`.

- [ ] Tambah assertion bahwa schema fresh-install memuat empat nama kolom dan migrasi idempotent secara pola `information_schema`.
- [ ] Jalankan `php tests/feature_checks.php`; pastikan gagal karena kolom belum ada.
- [ ] Tambahkan kolom pada definisi tabel dan migrasi additive MySQL yang memeriksa keberadaan setiap kolom sebelum ALTER.
- [ ] Jalankan `php tests/feature_checks.php`; pastikan lolos.
- [ ] Jalankan `php -l` terhadap file PHP test jika diperlukan, lalu commit schema/migrasi/test.

## Task 2: Kode Alat Otomatis

**Files:**
- Modify: `admin/alat-form.php`
- Modify: `actions/admin/alat-simpan.php`
- Test: `tests/feature_checks.php`

**Interfaces:**
- Aturan kode baru: ambil nilai numerik maksimum dari `kode` yang cocok `P[0-9]+`, lalu format `P` diikuti integer berikutnya tanpa zero-padding; contoh `P12` menjadi `P13`.
- Edit alat mempertahankan kode yang tersimpan kecuali admin secara eksplisit mengubahnya; kode produk baru selalu dihasilkan server-side.

- [ ] Tambah assertion untuk nomor terakhir, daftar kosong, dan kode yang tidak cocok pola.
- [ ] Jalankan `php tests/feature_checks.php`; pastikan gagal pada fungsi kode yang belum tersedia.
- [ ] Implementasikan fungsi murni pembentuk kode berikutnya di `includes/functions.php`; query server-side alat-form memberi kode contoh.
- [ ] Hilangkan edit kode manual dari form tambah; saat POST tambah, abaikan nilai kode client dan hitung ulang di dalam transaksi serta tangani konflik unique key dengan percobaan ulang terbatas.
- [ ] Jalankan test assertion dan `php -l admin/alat-form.php actions/admin/alat-simpan.php includes/functions.php`.
- [ ] Commit.

## Task 3: Upload Foto dan Transisi Status

**Files:**
- Modify: `admin/penyewaan-modal.php`
- Modify: `actions/admin/penyewaan-status.php`
- Modify: `includes/functions.php` bila validasi upload perlu disempurnakan.
- Test: `tests/feature_checks.php`

**Interfaces:**
- `dipinjam` menerima `foto_serah_keluar_1`, `foto_serah_keluar_2`.
- `selesai` menerima `foto_serah_kembali_1`, `foto_serah_kembali_2`.
- Semua berkas harus lolos pemeriksaan upload dan MIME helper; perubahan status dan lokasi foto ditulis atomik sesudah upload valid.

- [ ] Tambah assertion untuk daftar status, nama field tiap tahap, dan pasangan wajib.
- [ ] Jalankan test; pastikan gagal karena kebutuhan foto belum dilaksanakan.
- [ ] Tambahkan enctype multipart dan dua input wajib pada form status `disetujui` serta `dipinjam`; tampilkan foto tersimpan di modal.
- [ ] Handler hanya menerima transisi legal dari status sebelumnya; validasi kedua berkas dahulu, simpan upload, lalu jalankan update SQL bersyarat status lama dan tulis dua lokasi foto dalam satu query. Jika update gagal, hapus file baru bila memungkinkan dan biarkan status lama.
- [ ] Verifikasi CSRF, MIME, ukuran, field kosong, status tidak sesuai, escaping URL, dan sintaks `php -l`.
- [ ] Commit.

## Task 4: Edit Pengajuan Penyewa Saat Menunggu

**Files:**
- Create: `pages/rental-edit.php`
- Create: `actions/rental-edit-simpan.php`
- Modify: `pages/riwayat.php`
- Test: `tests/feature_checks.php`

**Interfaces:**
- Edit form mengirim `penyewaan_id`, tanggal, catatan, `items[][alat_id]`, dan `items[][jumlah]`.
- Handler memastikan `penyewaan.user_id` milik user aktif dan `status = 'menunggu'`; hitung ulang subtotal dan total dari harga DB serta lama hari; validasi stok dengan mengecualikan transaksi saat ini.

- [ ] Tambah assertion untuk aturan editable-status dan validasi tanggal/kuantitas domain yang dipisahkan dari request.
- [ ] Jalankan test; pastikan gagal pada aturan edit belum ada.
- [ ] Tambahkan tautan edit di riwayat hanya untuk status `menunggu`; buat form dengan item existing yang bisa dihapus/ditambah dan kuantitas diubah, memakai katalog alat tersedia.
- [ ] Simpan dalam transaksi: kunci header transaksi, pastikan pemilik/status, validasi tanggal dan minimal satu item, hitung ketersediaan dengan exclude id, hitung harga dari DB, lalu replace rows dan update total/tanggal/lama hari/catatan atomik.
- [ ] Jalankan `php tests/feature_checks.php`, lint PHP semua file terkait, dan cek aturan kepemilikan/status serta kegagalan stok.
- [ ] Commit.

## Task 5: Perapian Kategori dan Bukti di Riwayat

**Files:**
- Modify: `admin/kategori.php`
- Modify: `css/admin.css`
- Modify: `pages/riwayat.php`
- Test: `tests/feature_checks.php`

**Interfaces:**
- Layout daftar/form kategori responsif pada desktop dan layar sempit.
- Riwayat menampilkan bukti foto keluar dan kembali yang tersedia, dengan label tahapan dan URL yang di-escape.

- [ ] Tambah pemeriksaan source-level minimal bahwa tampilan riwayat memasukkan keempat kolom bukti.
- [ ] Jalankan test; pastikan gagal sebelum tampilan bukti ditambahkan.
- [ ] Rapikan kategori dengan class CSS bernama, grid desktop, satu kolom mobile, pertahankan seluruh aksi/form dan field.
- [ ] Tambahkan galeri bukti ke setiap kartu riwayat dengan alt text kontekstual, tautan foto, dan layout fleksibel.
- [ ] Jalankan assertion, lint PHP, dan cek CSS media query serta tidak ada duplikasi selector baru.
- [ ] Commit.

## Catatan Status Pengerjaan

Perubahan fitur sudah ada di working tree, tetapi belum di-commit atau di-push. Lanjutkan pengerjaan langsung di branch `main`; jangan commit atau push sebelum diminta.

### Verifikasi yang sudah berjalan

- `php -l` untuk semua file PHP berubah: lolos.
- `php tests/feature_checks.php`: `PASS: feature checks`.
- `git diff --check`: tidak menemukan whitespace error; Git memberi peringatan konversi LF ke CRLF pada working tree.
- `git pull --ff-only` sebelumnya selesai dan branch saat itu up to date.

### Pekerjaan tersisa

- MySQL lokal tidak aktif pada pemeriksaan terakhir. Nyalakan MySQL lalu uji migrasi di database uji, bukan database produksi.
- Tes belum menjalankan alur database edit rental, upload foto, atau UI end-to-end.
- Periksa race condition pembuatan kode alat. Kunci baris alat terbaru belum menjamin insert bersamaan menghasilkan kode unik; pastikan strategi koordinasi benar dan uji benturan unique key.
- Ganti assertion source-level upload/status dengan verifikasi perilaku yang realistis bila memungkinkan, termasuk satu foto gagal setelah foto pertama sukses.
- Review seluruh diff, pastikan tidak ada file runtime atau upload ikut terpilih.

### Sebelum integrasi

- Jalankan ulang test dan lint setelah semua perbaikan.
- Pastikan `git status` dan diff hanya berisi perubahan fitur yang dimaksud.
- Minta review independen.
- Commit dan push hanya setelah pemilik meminta; push hanya sesudah memastikan remote tidak bergerak, tanpa force push.
