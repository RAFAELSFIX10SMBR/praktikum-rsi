-- Jalankan sekali (aman diulang). Tidak menghapus tabel atau data.
USE layanan_kemahasiswaan;
SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='pengajuan' AND LOWER(COLUMN_NAME)='metodepenerimaan')=0, 'ALTER TABLE Pengajuan ADD COLUMN metodePenerimaan ENUM(''Digital'',''Fisik'') NOT NULL DEFAULT ''Digital''', 'SELECT ''metodePenerimaan sudah tersedia''');
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
SET @ddl = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='pengajuan' AND LOWER(COLUMN_NAME)='informasipengambilan')=0, 'ALTER TABLE Pengajuan ADD COLUMN informasiPengambilan VARCHAR(255) NULL', 'SELECT ''informasiPengambilan sudah tersedia''');
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
SHOW COLUMNS FROM Pengajuan;
