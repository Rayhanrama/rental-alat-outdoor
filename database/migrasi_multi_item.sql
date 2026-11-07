-- Migrasi multi-item rental: penyewaan -> penyewaan_detail
USE `rimbarent`;

CREATE TABLE IF NOT EXISTS `penyewaan_detail` (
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

-- Salin data lama jika kolom alat_id masih ada di tabel penyewaan
SET @col_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS 
  WHERE TABLE_SCHEMA = 'rimbarent' AND TABLE_NAME = 'penyewaan' AND COLUMN_NAME = 'alat_id'
);

SET @sql = IF(@col_exists > 0, 
  'INSERT INTO `penyewaan_detail` (`penyewaan_id`, `alat_id`, `jumlah`, `harga_satuan`, `subtotal`)
   SELECT p.id, p.alat_id, p.jumlah, a.harga_per_hari, p.total
   FROM `penyewaan` p
   JOIN `alat` a ON p.alat_id = a.id
   ON DUPLICATE KEY UPDATE `jumlah` = VALUES(`jumlah`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Drop foreign key lama dan kolom alat_id, jumlah di penyewaan bila ada
SET @fk_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
  WHERE TABLE_SCHEMA = 'rimbarent' AND TABLE_NAME = 'penyewaan' AND CONSTRAINT_NAME = 'fk_sewa_alat'
);
SET @drop_fk = IF(@fk_exists > 0, 'ALTER TABLE `penyewaan` DROP FOREIGN KEY `fk_sewa_alat`', 'SELECT 1');
PREPARE stmt_fk FROM @drop_fk;
EXECUTE stmt_fk;
DEALLOCATE PREPARE stmt_fk;

SET @col_alat_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS 
  WHERE TABLE_SCHEMA = 'rimbarent' AND TABLE_NAME = 'penyewaan' AND COLUMN_NAME = 'alat_id'
);
SET @drop_cols = IF(@col_alat_exists > 0, 'ALTER TABLE `penyewaan` DROP COLUMN `alat_id`, DROP COLUMN `jumlah`', 'SELECT 1');
PREPARE stmt_cols FROM @drop_cols;
EXECUTE stmt_cols;
DEALLOCATE PREPARE stmt_cols;
