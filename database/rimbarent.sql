-- Skema Database RimbaRent
-- Sistem Informasi Rental Alat Outdoor Berbasis Web

CREATE DATABASE IF NOT EXISTS `rimbarent` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rimbarent`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `penyewaan_detail`;
DROP TABLE IF EXISTS `penyewaan`;
DROP TABLE IF EXISTS `alat`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel users
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `no_wa` VARCHAR(30) NOT NULL,
  `alamat` TEXT NULL,
  `role` ENUM('admin', 'penyewa') NOT NULL DEFAULT 'penyewa',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel kategori
CREATE TABLE `kategori` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `deskripsi` VARCHAR(255) NULL,
  `gambar` VARCHAR(500) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel alat
CREATE TABLE `alat` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(20) NOT NULL UNIQUE,
  `nama` VARCHAR(150) NOT NULL,
  `kategori_id` INT NOT NULL,
  `harga_per_hari` INT NOT NULL,
  `stok` INT NOT NULL DEFAULT 1,
  `status` ENUM('tersedia', 'maintenance') NOT NULL DEFAULT 'tersedia',
  `kondisi` VARCHAR(50) NOT NULL DEFAULT 'Baik',
  `kapasitas` VARCHAR(50) NULL,
  `berat` VARCHAR(50) NULL,
  `deskripsi` TEXT NULL,
  `gambar` VARCHAR(500) NULL,
  `populer` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel penyewaan (Header)
CREATE TABLE `penyewaan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_kembali` DATE NOT NULL,
  `lama_hari` INT NOT NULL,
  `total` INT NOT NULL,
  `catatan` TEXT NULL,
  `status` ENUM('menunggu', 'disetujui', 'ditolak', 'dipinjam', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
  `alasan_penolakan` TEXT NULL,
  `foto_serah_keluar_1` VARCHAR(500) NULL,
  `foto_serah_keluar_2` VARCHAR(500) NULL,
  `foto_serah_kembali_1` VARCHAR(500) NULL,
  `foto_serah_kembali_2` VARCHAR(500) NULL,
  `admin_id` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_sewa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_sewa_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel penyewaan_detail (Items Multi-Barang)
CREATE TABLE `penyewaan_detail` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `penyewaan_id` INT NOT NULL,
  `alat_id` INT NOT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  `harga_satuan` INT NOT NULL,
  `subtotal` INT NOT NULL,
  CONSTRAINT `fk_detail_penyewaan` FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_alat` FOREIGN KEY (`alat_id`) REFERENCES `alat` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY `uniq_sewa_alat` (`penyewaan_id`, `alat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- SEED DATA
-- ==========================================================

-- Users
-- admin123: $2y$12$strl4NHK6UsnYrAYtlySq.KgNYyVdTW9uho/zintIigmODuDxmrgi
-- rayhanganteng123: $2y$12$ZDg2TK7kkN2w.GiD3xyiyO5Xs0JoVYxLnjoqAtRIIJ7YMqFCdbw1W
-- dhannisyacantik123: $2y$12$b1gBIyr08QUYlwolLJx5su6IykgyzpY0iNDSIsLlVbTq0g6ROWh6u
INSERT INTO `users` (`id`, `nama`, `email`, `password_hash`, `no_wa`, `alamat`, `role`, `aktif`) VALUES
(1, 'Administrator RimbaRent', 'admin@gmail.com', '$2y$12$strl4NHK6UsnYrAYtlySq.KgNYyVdTW9uho/zintIigmODuDxmrgi', '081234567890', 'Kantor RimbaRent, Jl. Rimba Raya No. 12, Padang', 'admin', 1),
(2, 'Rayhan Pratama', 'rayhan@gmail.com', '$2y$12$ZDg2TK7kkN2w.GiD3xyiyO5Xs0JoVYxLnjoqAtRIIJ7YMqFCdbw1W', '081234567891', 'Jl. Khatib Sulaiman No. 45, Padang', 'penyewa', 1),
(3, 'Dhannisya Putri', 'dhannisya@gmail.com', '$2y$12$b1gBIyr08QUYlwolLJx5su6IykgyzpY0iNDSIsLlVbTq0g6ROWh6u', '081234567892', 'Jl. Hamka No. 18, Padang', 'penyewa', 1);

-- Kategori
INSERT INTO `kategori` (`id`, `nama`, `slug`, `deskripsi`, `gambar`) VALUES
(1, 'Tenda', 'tenda', '2 – 4 orang', 'https://i.pinimg.com/736x/1a/02/e0/1a02e013ead352b6f57c1bef7786283b.jpg'),
(2, 'Carrier', 'carrier', '45 – 65 liter', 'https://i.pinimg.com/736x/76/b0/c8/76b0c8309813fb0bba4c47b0e058b3e8.jpg'),
(3, 'Sleeping Bag', 'sleeping-bag', 'Hangat & ringkas', 'https://i.pinimg.com/736x/51/34/41/51344143a97e4603564c2b167ae97078.jpg'),
(4, 'Matras', 'matras', 'Anti lembap', 'https://i.pinimg.com/736x/3d/3c/9d/3d3c9dde2622b1a67ff6882bad6e88e7.jpg'),
(5, 'Kompor Outdoor', 'kompor', 'Portable', 'https://i.pinimg.com/736x/e8/b2/04/e8b204737c59e09933a65c7dfc81972c.jpg'),
(6, 'Trekking Pole', 'trekking-pole', 'Ringan', 'https://i.pinimg.com/736x/7a/19/10/7a1910df716276157bbf80a029b241c6.jpg'),
(7, 'Headlamp', 'headlamp', 'Lampu kepala', 'https://i.pinimg.com/736x/2c/df/3a/2cdf3a190d83c0c1b19b225b46514715.jpg'),
(8, 'Peralatan Camping', 'camping', 'Flysheet & masak', 'https://i.pinimg.com/736x/38/cf/ea/38cfeaf6f032dc69807597f3bd30ca21.jpg');

-- Alat
INSERT INTO `alat` (`id`, `kode`, `nama`, `kategori_id`, `harga_per_hari`, `stok`, `status`, `kondisi`, `kapasitas`, `berat`, `deskripsi`, `gambar`, `populer`) VALUES
(1, 'P01', 'Tenda Naturehike 2P', 1, 35000, 3, 'tersedia', 'Sangat Baik', '2 orang', '2.4 kg', 'Tenda dome 2 orang dengan double layer, frame aluminium ringan, dan flysheet tahan hujan 3000mm. Cocok untuk pendakian ringan sampai sedang, mudah dipasang pemula.', 'https://i.pinimg.com/736x/1c/b2/62/1cb2620dae9363ff7d3f97ba2b4c4e75.jpg', 1),
(2, 'P02', 'Tenda Naturehike 4P', 1, 55000, 2, 'tersedia', 'Baik', '4 orang', '4.0 kg', 'Tenda kapasitas 4 orang dengan vestibular luas, ventilasi ganda, dan ketahanan cuaca tinggi untuk camping keluarga atau kelompok.', 'https://i.pinimg.com/736x/67/79/64/6779647ac02e4c25d5df76e22e1e753a.jpg', 1),
(3, 'P03', 'Carrier Osprey 65L', 2, 45000, 2, 'tersedia', 'Baik', '65 liter', '2.1 kg', 'Carrier ekspedisi kapasitas besar dengan suspensi Anti-Gravity, sabuk pinggang fit-on-the-fly, dan kompartemen sleeping bag terpisah.', 'https://i.pinimg.com/736x/25/eb/d6/25ebd66f838e9f953d559f8af4ce0a12.jpg', 1),
(4, 'P04', 'Carrier Arabas 60L', 2, 40000, 2, 'tersedia', 'Sangat Baik', '60 liter', '1.8 kg', 'Carrier ergonomis untuk pendakian 2-3 hari. Bahan cordura tahan abrasi dengan busa punggung berongga yang sejuk saat mendaki.', 'https://i.pinimg.com/736x/41/1d/f4/411df4ac3ac5b94deb4b7e6929127826.jpg', 1),
(5, 'P05', 'Sleeping Bag', 3, 20000, 5, 'tersedia', 'Baik', '1 orang', '1.1 kg', 'Kantong tidur hangat model kepompong dengan lapisan dacron tebal, cocok untuk suhu udara 10-15 derajat Celcius di puncak gunung.', 'https://i.pinimg.com/736x/51/34/41/51344143a97e4603564c2b167ae97078.jpg', 0),
(6, 'P06', 'Matras Outdoor', 4, 15000, 6, 'tersedia', 'Baik', '1 orang', '0.9 kg', 'Matras aluminium foil anti-lembap dan empuk untuk lapisan alas tidur di dalam tenda agar terhindar dari hawa dingin tanah.', 'https://i.pinimg.com/736x/3d/3c/9d/3d3c9dde2622b1a67ff6882bad6e88e7.jpg', 0),
(7, 'P07', 'Kompor Portable', 5, 18000, 4, 'tersedia', 'Sangat Baik', '—', '0.4 kg', 'Kompor gas lipat mini praktis dengan pemantik piezo otomatis. Stabil menopang nesting dan efisien dalam konsumsi gas butane.', 'https://i.pinimg.com/736x/e8/b2/04/e8b204737c59e09933a65c7dfc81972c.jpg', 0),
(8, 'P08', 'Trekking Pole', 6, 12000, 6, 'tersedia', 'Baik', '—', '0.3 kg', 'Tongkat pendakian duralumin 7075 berkekuatan tinggi dengan sistem kunci putar dan pegangan busa EVA yang anti-slip.', 'https://i.pinimg.com/736x/7a/19/10/7a1910df716276157bbf80a029b241c6.jpg', 0),
(9, 'P09', 'Headlamp', 7, 10000, 4, 'maintenance', 'Cukup', '—', '0.2 kg', 'Lampu kepala LED rechargeable 300 lumen dengan baterai tahan 8 jam dan strap elastis anti-keringat.', 'https://i.pinimg.com/736x/2c/df/3a/2cdf3a190d83c0c1b19b225b46514715.jpg', 0),
(10, 'P10', 'Flysheet', 8, 22000, 3, 'tersedia', 'Baik', '4 orang', '1.2 kg', 'Flysheet ukuran 3x4 meter water-repellent dengan 19 titik webbing gantungan untuk pelindung teras tenda atau bivak darurat.', 'https://i.pinimg.com/736x/38/cf/ea/38cfeaf6f032dc69807597f3bd30ca21.jpg', 0),
(11, 'P11', 'Cooking Set', 8, 20000, 3, 'tersedia', 'Baik', '2–3 orang', '0.8 kg', 'Satu set peralatan masak nesting aluminium anodized lengkap (2 panci, 1 wajan, 3 mangkuk kecil, sendok sup, spons pembersih).', 'https://i.pinimg.com/736x/ba/76/81/ba768186d1f363fbf9cfd5c575ba39fc.jpg', 0),
(12, 'P12', 'Kursi Camping', 8, 15000, 4, 'tersedia', 'Baik', '1 orang', '1.0 kg', 'Kursi lipat santai portabel dengan rangka besi kokoh dan kain oxford 600D, nyaman untuk duduk santai di depan tenda.', 'https://i.pinimg.com/736x/13/b5/5e/13b55eb47fa9b09a6e3497ff626da942.jpg', 0);

-- Data Transaksi Demo Multi-Item
INSERT INTO `penyewaan` (`id`, `kode`, `user_id`, `tanggal_mulai`, `tanggal_kembali`, `lama_hari`, `total`, `catatan`, `status`, `alasan_penolakan`, `admin_id`, `created_at`) VALUES
(1, 'R-20261108-0001', 2, '2026-11-10', '2026-11-12', 2, 142000, 'Tolong dicek pasak tenda dan kompornya ya kak', 'menunggu', NULL, NULL, NOW()),
(2, 'R-20261108-0002', 3, '2026-11-09', '2026-11-11', 2, 90000, 'Ambil jam 8 pagi', 'disetujui', NULL, 1, NOW());

-- Detail Barang Transaksi Demo
INSERT INTO `penyewaan_detail` (`penyewaan_id`, `alat_id`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 1, 35000, 70000),  -- Tenda 2P (2 hari)
(1, 7, 2, 18000, 72000),  -- Kompor 2 unit (2 hari)
(2, 3, 1, 45000, 90000);  -- Carrier Osprey 65L (2 hari)
