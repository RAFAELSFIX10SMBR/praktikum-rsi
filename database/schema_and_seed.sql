-- ============================================================================
-- SKEMA DATABASE & DATA AWAL (SEEDING) - KELOMPOK 2
-- Target: MySQL 8.0+ (utf8mb4_unicode_ci)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS layanan_kemahasiswaan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE layanan_kemahasiswaan;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `Notifikasi`;
DROP TABLE IF EXISTS `HistoriStatus`;
DROP TABLE IF EXISTS `Lampiran`;
DROP TABLE IF EXISTS `Pengajuan`;
DROP TABLE IF EXISTS `LogPerubahan`;
DROP TABLE IF EXISTS `JenisDokumen`;
DROP TABLE IF EXISTS `Pejabat`;
DROP TABLE IF EXISTS `StafKemahasiswaan`;
DROP TABLE IF EXISTS `Mahasiswa`;
DROP TABLE IF EXISTS `HariLibur`;
DROP TABLE IF EXISTS `CounterId`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `CounterId` (
  `prefix` varchar(10) NOT NULL,
  `urutan` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Mahasiswa` (
  `nim` varchar(15) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `StafKemahasiswaan` (
  `idStaf` varchar(10) NOT NULL,
  `nip` varchar(30) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `peran` varchar(30) NOT NULL DEFAULT 'Staf Kemahasiswaan',
  PRIMARY KEY (`idStaf`),
  UNIQUE KEY `StafKemahasiswaan_nip_UK` (`nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Pejabat` (
  `idPejabat` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nip` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `peran` varchar(30) NOT NULL DEFAULT 'Pejabat',
  PRIMARY KEY (`idPejabat`),
  UNIQUE KEY `Pejabat_nip_UK` (`nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `JenisDokumen` (
  `idJenisDokumen` varchar(15) NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `deskripsi` varchar(500) NOT NULL,
  `kategoriPemohon` varchar(20) NOT NULL,
  `daftarSyarat` text NOT NULL,
  `lampiranWajib` text NOT NULL,
  `formatBerkas` varchar(50) NOT NULL,
  `ukuranMaks` int NOT NULL,
  `estimasiWaktu` int NOT NULL DEFAULT 3,
  `butuhApproval` tinyint(1) NOT NULL DEFAULT 0,
  `statusAktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idJenisDokumen`),
  UNIQUE KEY `JenisDokumen_kode_UK` (`kode`),
  CONSTRAINT `JenisDokumen_kategori_CHK` CHECK (`kategoriPemohon` in ('Perorangan','Ormawa')),
  CONSTRAINT `JenisDokumen_daftarSyarat_CHK` CHECK (json_valid(`daftarSyarat`)),
  CONSTRAINT `JenisDokumen_lampiranWajib_CHK` CHECK (json_valid(`lampiranWajib`)),
  CONSTRAINT `JenisDokumen_ukuranMaks_CHK` CHECK (`ukuranMaks` > 0),
  CONSTRAINT `JenisDokumen_estimasiWaktu_CHK` CHECK (`estimasiWaktu` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `LogPerubahan` (
  `idLog` varchar(15) NOT NULL,
  `idJenisDokumen` varchar(15) NOT NULL,
  `idStaf` varchar(10) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fieldBerubah` varchar(255) NOT NULL,
  PRIMARY KEY (`idLog`),
  KEY `LogPerubahan_idJenisDokumen_IDX` (`idJenisDokumen`, `waktu`),
  CONSTRAINT `LogPerubahan_JenisDokumen_FK` FOREIGN KEY (`idJenisDokumen`) REFERENCES `JenisDokumen` (`idJenisDokumen`),
  CONSTRAINT `LogPerubahan_StafKemahasiswaan_FK` FOREIGN KEY (`idStaf`) REFERENCES `StafKemahasiswaan` (`idStaf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Pengajuan` (
  `idPengajuan` varchar(15) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `idJenisDokumen` varchar(15) NOT NULL,
  `keperluan` varchar(255) NOT NULL,
  `tanggalKebutuhan` date NOT NULL,
  `syaratSalinan` text NOT NULL,
  `metodePenerimaan` enum('Digital','Fisik') NOT NULL DEFAULT 'Digital',
  `informasiPengambilan` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Menunggu Verifikasi',
  `alasan` varchar(255) DEFAULT NULL,
  `tingkatUrgensi` varchar(10) NOT NULL DEFAULT 'Normal',
  `tanggalMasuk` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deadlineSLA` datetime NOT NULL,
  `mendekatiDeadline` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idPengajuan`),
  KEY `Pengajuan_nim_IDX` (`nim`, `tanggalMasuk`),
  KEY `Pengajuan_idJenisDokumen_IDX` (`idJenisDokumen`),
  KEY `Pengajuan_status_IDX` (`status`),
  KEY `Pengajuan_deadlineSLA_IDX` (`deadlineSLA`),
  CONSTRAINT `Pengajuan_Mahasiswa_FK` FOREIGN KEY (`nim`) REFERENCES `Mahasiswa` (`nim`),
  CONSTRAINT `Pengajuan_JenisDokumen_FK` FOREIGN KEY (`idJenisDokumen`) REFERENCES `JenisDokumen` (`idJenisDokumen`),
  CONSTRAINT `Pengajuan_syaratSalinan_CHK` CHECK (json_valid(`syaratSalinan`)),
  CONSTRAINT `Pengajuan_status_CHK` CHECK (`status` in ('Menunggu Verifikasi','Diverifikasi','Menunggu Approval','Disetujui','Ditolak','Selesai','Dibatalkan')),
  CONSTRAINT `Pengajuan_alasan_CHK` CHECK (`status` <> 'Ditolak' or (`alasan` is not null and `alasan` <> '')),
  CONSTRAINT `Pengajuan_urgensi_CHK` CHECK (`tingkatUrgensi` in ('Normal','Mendesak')),
  CONSTRAINT `Pengajuan_tanggalKebutuhan_CHK` CHECK (`tanggalKebutuhan` >= cast(`tanggalMasuk` as date))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Lampiran` (
  `idLampiran` varchar(15) NOT NULL,
  `idPengajuan` varchar(15) NOT NULL,
  `jenisLampiran` varchar(100) NOT NULL,
  `namaBerkas` varchar(255) NOT NULL,
  `formatBerkas` varchar(10) NOT NULL,
  `ukuranKB` int NOT NULL,
  `pathBerkas` varchar(255) NOT NULL,
  PRIMARY KEY (`idLampiran`),
  KEY `Lampiran_idPengajuan_IDX` (`idPengajuan`),
  CONSTRAINT `Lampiran_Pengajuan_FK` FOREIGN KEY (`idPengajuan`) REFERENCES `Pengajuan` (`idPengajuan`),
  CONSTRAINT `Lampiran_ukuranKB_CHK` CHECK (`ukuranKB` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `HistoriStatus` (
  `idHistori` varchar(15) NOT NULL,
  `idPengajuan` varchar(15) NOT NULL,
  `status` varchar(20) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `idStaf` varchar(10) DEFAULT NULL,
  `idPejabat` varchar(10) DEFAULT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`idHistori`),
  KEY `HistoriStatus_idPengajuan_IDX` (`idPengajuan`, `waktu`),
  KEY `HistoriStatus_idStaf_IDX` (`idStaf`),
  KEY `HistoriStatus_idPejabat_IDX` (`idPejabat`),
  CONSTRAINT `HistoriStatus_Pengajuan_FK` FOREIGN KEY (`idPengajuan`) REFERENCES `Pengajuan` (`idPengajuan`),
  CONSTRAINT `HistoriStatus_StafKemahasiswaan_FK` FOREIGN KEY (`idStaf`) REFERENCES `StafKemahasiswaan` (`idStaf`),
  CONSTRAINT `HistoriStatus_Pejabat_FK` FOREIGN KEY (`idPejabat`) REFERENCES `Pejabat` (`idPejabat`),
  CONSTRAINT `HistoriStatus_status_CHK` CHECK (`status` in ('Menunggu Verifikasi','Diverifikasi','Menunggu Approval','Disetujui','Ditolak','Selesai','Dibatalkan')),
  CONSTRAINT `HistoriStatus_pelaku_CHK` CHECK (`idStaf` is null or `idPejabat` is null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Notifikasi` (
  `idNotifikasi` varchar(15) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `idPengajuan` varchar(15) NOT NULL,
  `pesan` varchar(255) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `isRead` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idNotifikasi`),
  KEY `Notifikasi_nim_IDX` (`nim`, `isRead`, `waktu`),
  KEY `Notifikasi_idPengajuan_IDX` (`idPengajuan`),
  CONSTRAINT `Notifikasi_Mahasiswa_FK` FOREIGN KEY (`nim`) REFERENCES `Mahasiswa` (`nim`),
  CONSTRAINT `Notifikasi_Pengajuan_FK` FOREIGN KEY (`idPengajuan`) REFERENCES `Pengajuan` (`idPengajuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `HariLibur` (
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) NOT NULL,
  PRIMARY KEY (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEEDING) - PASSWORD SEMUA AKUN: password
-- ============================================================================

-- 4 Anggota Kelompok 2 sebagai akun Mahasiswa
INSERT INTO `Mahasiswa` (`nim`, `nama`, `password`) VALUES
('255150401111055', 'Destha Satrio Nugraha', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('255150401111027', 'Charleen Samaeri Gulo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('255150401111054', 'Sabrina Zalfa Nuraini', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('255150407111056', 'Rafael Mahesa Bayu Raditya', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Akun Staf Kemahasiswaan
INSERT INTO `StafKemahasiswaan` (`idStaf`, `nip`, `nama`, `password`, `peran`) VALUES
('STF-001', '199001012020011001', 'Budi Santoso, S.Kom.', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staf Kemahasiswaan'),
('STF-002', '199205122021022003', 'Siti Aminah, S.AP.', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staf Kemahasiswaan');

-- Akun Pejabat
INSERT INTO `Pejabat` (`idPejabat`, `nama`, `nip`, `password`, `peran`) VALUES
('PJB-001', 'Dr. Ahmad Wijaya, M.Kom.', '198005152008011002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pejabat');

-- Master Jenis Dokumen Awal
INSERT INTO `JenisDokumen`
(`idJenisDokumen`, `kode`, `nama`, `deskripsi`, `kategoriPemohon`, `daftarSyarat`, `lampiranWajib`, `formatBerkas`, `ukuranMaks`, `estimasiWaktu`, `butuhApproval`, `statusAktif`)
VALUES
(
  'JDK-2611-0001',
  'SKAK',
  'Surat Keterangan Aktif Kuliah',
  'Surat keterangan resmi status mahasiswa aktif untuk keperluan tunjangan orang tua, BPJS, atau administrasi umum.',
  'Perorangan',
  '["Berstatus mahasiswa aktif pada semester berjalan", "Tidak memiliki tanggungan administrasi akademik"]',
  '["Kartu Tanda Mahasiswa", "KRS Semester Berjalan"]',
  'PDF,JPG,PNG',
  5,
  2,
  0,
  1
),
(
  'JDK-2611-0002',
  'SRB',
  'Surat Rekomendasi Beasiswa',
  'Surat rekomendasi resmi pimpinan fakultas untuk kelengkapan pendaftaran program beasiswa eksternal.',
  'Perorangan',
  '["IPK minimal 3.00", "Melampirkan transkrip nilai sementara terbaru"]',
  '["Kartu Tanda Mahasiswa", "Transkrip Nilai"]',
  'PDF',
  5,
  3,
  1,
  1
),
(
  'JDK-2611-0003',
  'SIK-ORM',
  'Surat Izin Kegiatan Ormawa',
  'Surat izin pelaksanaan kegiatan kemahasiswaan tingkat fakultas bagi Himpunan/LKM.',
  'Ormawa',
  '["Proposal kegiatan telah disetujui pembina", "Diajukan minimal H-7 sebelum pelaksanaan"]',
  '["Proposal Kegiatan", "Surat Pengantar Ketua Ormawa"]',
  'PDF',
  10,
  4,
  1,
  1
);

INSERT INTO `CounterId` (`prefix`, `urutan`) VALUES ('JDK-2611-', 3);

-- Hari Libur Nasional untuk perhitungan SLA
INSERT INTO `HariLibur` (`tanggal`, `keterangan`) VALUES
('2026-12-25', 'Hari Raya Natal'),
('2027-01-01', 'Tahun Baru 2027');
