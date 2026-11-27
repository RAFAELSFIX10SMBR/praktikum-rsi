# Revisi V5

- Beranda mahasiswa: empat kartu (Total, Sedang diproses, Selesai, Tidak dilanjutkan). Ditolak dan Dibatalkan tetap berbeda dalam riwayat dan dirinci pada kartu terakhir. Notifikasi tetap melalui lonceng V4. Setiap kartu membuka riwayat terkait.
- Desain dasar, pilihan digital/fisik, akun, dan status V4 dipertahankan.
- Migrasi aman diulang untuk dua kolom penerimaan dokumen. Tes koneksi kini memeriksa keberadaan kedua kolom. Instalasi baru sudah memuat keduanya dalam schema_and_seed.sql.

## Upgrade database yang sudah ada (backup terlebih dahulu)
Jangan mengimpor ulang schema_and_seed.sql atau demo_data.sql.

Windows dengan MySQL80: masuk ke mysql CLI dan jalankan:
```
SOURCE C:/xampp/htdocs/layanan-kemahasiswaan/database/migrasi_v5.sql
```
Docker Compose: dari direktori project yang sama (gunakan volume lama), jalankan:
```
docker compose exec mysql mysql -u root -p
```
Di prompt mysql, jalankan perintah SQL berikut setelah memeriksa kolom:
```
USE layanan_kemahasiswaan;
SHOW COLUMNS FROM Pengajuan;
```
Jika belum ada, tambahkan kolom yang hilang saja:
```
ALTER TABLE Pengajuan ADD COLUMN metodePenerimaan ENUM('Digital','Fisik') NOT NULL DEFAULT 'Digital';
ALTER TABLE Pengajuan ADD COLUMN informasiPengambilan VARCHAR(255) DEFAULT NULL;
```
Alternatif: import migrasi_v5.sql dari phpMyAdmin Docker. Tidak perlu menghapus volume atau container. Jangan hardcode kredensial pribadi ke source yang dibagikan.

Untuk mengganti folder, backup di luar htdocs, pertahankan uploads lama dan sesuaikan konfigurasi koneksi lokal. Apache dan MySQL80 dapat digunakan tanpa MySQL bawaan XAMPP. Pengujian runtime database/browser tetap diperlukan.
