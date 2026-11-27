USE layanan_kemahasiswaan;

INSERT IGNORE INTO Pengajuan (idPengajuan, nim, idJenisDokumen, keperluan, tanggalKebutuhan, syaratSalinan, status, alasan, tingkatUrgensi, tanggalMasuk, deadlineSLA, mendekatiDeadline) VALUES
('PGJ-2611-0002', '255150401111055', 'JDK-2611-0001', 'Kelengkapan pendaftaran magang semester genap', CURDATE() + INTERVAL 6 DAY, '{}', 'Menunggu Verifikasi', NULL, 'Normal', NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 2 DAY, 0),
('PGJ-2611-0003', '255150401111027', 'JDK-2611-0003', 'Kegiatan pelatihan kepemimpinan himpunan', CURDATE() + INTERVAL 5 DAY, '{}', 'Menunggu Approval', NULL, 'Mendesak', NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 1 DAY, 1),
('PGJ-2611-0004', '255150401111054', 'JDK-2611-0002', 'Pendaftaran beasiswa prestasi akademik', CURDATE() + INTERVAL 3 DAY, '{}', 'Menunggu Verifikasi', NULL, 'Mendesak', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 1 DAY, 1),
('PGJ-2611-0005', '255150407111056', 'JDK-2611-0001', 'Persyaratan administrasi lomba nasional', CURDATE() + INTERVAL 8 DAY, '{}', 'Ditolak', 'Kartu Tanda Mahasiswa tidak terbaca, mohon unggah ulang dengan resolusi lebih jelas.', 'Normal', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 1 DAY, 0),
('PGJ-2611-0006', '255150401111055', 'JDK-2611-0003', 'Kegiatan bakti sosial himpunan', CURDATE() + INTERVAL 9 DAY, '{}', 'Dibatalkan', NULL, 'Normal', NOW() - INTERVAL 3 DAY, NOW() + INTERVAL 1 DAY, 0);

INSERT IGNORE INTO Lampiran (idLampiran, idPengajuan, jenisLampiran, namaBerkas, formatBerkas, ukuranKB, pathBerkas) VALUES
('LMP-2611-0010', 'PGJ-2611-0002', 'Kartu Tanda Mahasiswa', 'ktm_destha.pdf', 'PDF', 214, 'uploads/demo/ktm.pdf'),
('LMP-2611-0011', 'PGJ-2611-0002', 'KRS Semester Berjalan', 'krs_ganjil.pdf', 'PDF', 188, 'uploads/demo/dokumen-pendukung.pdf'),
('LMP-2611-0012', 'PGJ-2611-0003', 'Proposal Kegiatan', 'proposal_latihan_kepemimpinan.pdf', 'PDF', 842, 'uploads/demo/dokumen-pendukung.pdf'),
('LMP-2611-0013', 'PGJ-2611-0003', 'Surat Pengantar Ketua Ormawa', 'pengantar_himpunan.pdf', 'PDF', 96, 'uploads/demo/ktm.pdf'),
('LMP-2611-0014', 'PGJ-2611-0004', 'Kartu Tanda Mahasiswa', 'ktm_sabrina.pdf', 'PDF', 201, 'uploads/demo/ktm.pdf'),
('LMP-2611-0015', 'PGJ-2611-0004', 'Transkrip Nilai', 'transkrip_sabrina.pdf', 'PDF', 530, 'uploads/demo/dokumen-pendukung.pdf');

INSERT IGNORE INTO HistoriStatus (idHistori, idPengajuan, status, waktu, idStaf, idPejabat, alasan) VALUES
('HST-2611-0010', 'PGJ-2611-0002', 'Menunggu Verifikasi', NOW() - INTERVAL 1 DAY, NULL, NULL, NULL),
('HST-2611-0011', 'PGJ-2611-0003', 'Menunggu Verifikasi', NOW() - INTERVAL 2 DAY, NULL, NULL, NULL),
('HST-2611-0012', 'PGJ-2611-0003', 'Menunggu Approval', NOW() - INTERVAL 1 DAY, 'STF-001', NULL, 'Proposal dan surat pengantar sudah lengkap, tinggal legalisasi.'),
('HST-2611-0013', 'PGJ-2611-0004', 'Menunggu Verifikasi', NOW() - INTERVAL 5 DAY, NULL, NULL, NULL),
('HST-2611-0014', 'PGJ-2611-0005', 'Menunggu Verifikasi', NOW() - INTERVAL 4 DAY, NULL, NULL, NULL),
('HST-2611-0015', 'PGJ-2611-0005', 'Ditolak', NOW() - INTERVAL 3 DAY, 'STF-002', NULL, 'Kartu Tanda Mahasiswa tidak terbaca, mohon unggah ulang dengan resolusi lebih jelas.'),
('HST-2611-0016', 'PGJ-2611-0006', 'Menunggu Verifikasi', NOW() - INTERVAL 3 DAY, NULL, NULL, NULL),
('HST-2611-0017', 'PGJ-2611-0006', 'Dibatalkan', NOW() - INTERVAL 2 DAY, NULL, NULL, NULL);

INSERT IGNORE INTO Notifikasi (idNotifikasi, nim, idPengajuan, pesan, waktu, isRead) VALUES
('NTF-2611-0010', '255150401111055', 'PGJ-2611-0002', 'Pengajuan PGJ-2611-0002 diterima dan menunggu verifikasi staf.', NOW() - INTERVAL 1 DAY, 0),
('NTF-2611-0011', '255150401111055', 'PGJ-2611-0006', 'Pengajuan PGJ-2611-0006 telah dibatalkan.', NOW() - INTERVAL 2 DAY, 0);

INSERT INTO CounterId (prefix, urutan) VALUES ('PGJ-2611-', 6), ('LMP-2611-', 15), ('HST-2611-', 17), ('NTF-2611-', 11)
ON DUPLICATE KEY UPDATE urutan = GREATEST(urutan, VALUES(urutan));
