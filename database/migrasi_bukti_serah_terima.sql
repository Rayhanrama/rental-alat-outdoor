USE `rimbarent`;

SET @table_name = 'penyewaan';
SET @column_name = 'foto_serah_keluar_1';
SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @table_name AND COLUMN_NAME = @column_name);
SET @sql = IF(@column_exists = 0, 'ALTER TABLE `penyewaan` ADD COLUMN `foto_serah_keluar_1` VARCHAR(500) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @column_name = 'foto_serah_keluar_2';
SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @table_name AND COLUMN_NAME = @column_name);
SET @sql = IF(@column_exists = 0, 'ALTER TABLE `penyewaan` ADD COLUMN `foto_serah_keluar_2` VARCHAR(500) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @column_name = 'foto_serah_kembali_1';
SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @table_name AND COLUMN_NAME = @column_name);
SET @sql = IF(@column_exists = 0, 'ALTER TABLE `penyewaan` ADD COLUMN `foto_serah_kembali_1` VARCHAR(500) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @column_name = 'foto_serah_kembali_2';
SET @column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @table_name AND COLUMN_NAME = @column_name);
SET @sql = IF(@column_exists = 0, 'ALTER TABLE `penyewaan` ADD COLUMN `foto_serah_kembali_2` VARCHAR(500) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
