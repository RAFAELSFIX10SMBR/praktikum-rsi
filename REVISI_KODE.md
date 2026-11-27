# Audit dan Revisi Kode — Layanan Kemahasiswaan FILKOM

**Bahan perbandingan:** Kelompok 2 Modul 1 (requirement/SRS), Modul 2 (PDM, pseudocode, sketsa UI), Modul 3 (DDL dan implementasi kode). Ini adalah pemeriksaan statis + tes sintaks; pengujian end-to-end pada MySQL dan XAMPP setempat tetap diperlukan.

## Yang tetap dipertahankan

- Struktur direktori `config/`, `entities/`, `controllers/`, `helpers/`, `assets/`, `database/` dan halaman PHP yang sudah dibuat.
- Nama tabel, kolom, relasi FK, seed, status pengajuan, login mahasiswa/staf/pejabat, dan pola `View–Controller–Entity`.
- Desain dasar navy, putih, oranye, navigasi per peran, serta struktur UI dashboard/form yang ada.

## Kesesuaian dan revisi terhadap requirement

| Fitur | Requirement | Temuan pada kode awal | Revisi sekarang |
|---|---|---|---|
| 1 – Jenis dokumen | RR-SR-01 s.d. 06 | Tambah/list/search/katalog aktif ada; format dan item array belum divalidasi kuat | Validasi format PDF/JPG/JPEG/PNG, minimal satu syarat dan lampiran, panjang kolom |
| 2 – Ubah master | RR-SR-07 s.d. 13 | Edit/nonaktif, audit log, dan snapshot syarat sudah ada | Validasi master diperketat; error database tidak lagi ditampilkan mentah |
| 3 – Ajukan | SZ-SR-14 s.d. 16 | Upload hanya cek ekstensi/ukuran; ada fallback `copy()` untuk path non-upload; urgensi/tanggal kurang ketat | Periksa MIME konten, `is_uploaded_file`, `move_uploaded_file`; validasi tanggal & urgensi |
| 4 – Riwayat | DN-SR-17 s.d. 19 | Daftar, detail, histori ada; lampiran berpotensi terbuka langsung | Semua tautan lampiran diarahkan ke endpoint yang menguji kepemilikan/login |
| 5 – Verifikasi | CG-SR-20 s.d. 24 | Transaksi/otorisasi, alasan, histori, notifikasi tersedia | Query lock baris lebih kompatibel dengan XAMPP; CSRF form |
| 6 – Approval | DN-SR-25 s.d. 29 | Persetujuan/penolakan dan histori sudah ada | CSRF form & tautan lampiran terotorisasi |
| 7 – Notifikasi | DN-SR-30 s.d. 33 | Badge/daftar/mark read tersedia | Mengandalkan proses notifikasi dalam transaksi status yang sudah ada |
| 8 – Batalkan | SZ-SR-34 s.d. 35 | Konfirmasi, perubahan status, histori sudah ada | CSRF form pembatalan |
| 9 – Pencarian/filter | CG-SR-36 s.d. 39 | Kombinasi query benar, tapi GET selalu reload penuh; filter tak valid kurang jelas | Update fragmen hasil melalui AJAX dengan fallback normal dan pesan kesalahan |
| 10 – SLA | CG-SR-40 s.d. 42 | Scheduler ada, namun deadline dibuat dengan `estimasiWaktu` per jenis (2/3/4 hari) | Deadline 3 hari kerja; scheduler & kebutuhan Task Scheduler dijelaskan |

## Risiko yang ditemukan

1. **Tinggi — lampiran dapat dibuka dengan URL langsung** tanpa validasi peran, karena file disimpan dalam `htdocs/uploads`. Kini dilindungi oleh `.htaccess` di Apache dan endpoint `unduh_lampiran.php`.
2. **Tinggi — upload hanya percaya ekstensi file dan menerima fallback `copy()`**. Kini berkas harus berasal dari upload HTTP dan MIME harus sesuai ekstensi yang diizinkan.
3. **Tinggi — semua POST tidak memiliki CSRF token**, sehingga aksi pengguna yang login berpotensi dipicu situs lain. Kini diverifikasi.
4. **Sedang — DB_PASS secara bawaan `root`**, tidak cocok dengan instalasi XAMPP standar tanpa password. Nilai bawaan direvisi kosong; port/akun dapat diatur dari environment.
5. **Sedang — `FOR UPDATE OF p` tidak kompatibel dengan sebagian server MariaDB/XAMPP**. Diganti lock baris pada satu tabel lalu pembacaan relasi.
6. **Sedang — Fitur 9 belum memenuhi syarat tanpa full reload**. Kini hasil disegarkan dengan fetch.
7. **Sedang — SLA per jenis dokumen berbeda dari aturan 3 hari kerja pada SR-40**. Kini tiga hari kerja tetap.
8. **Sedang — validasi tanggal/urgensi dan ekstensi master tidak lengkap**. Diperketat di server.
9. **Sedang — halaman diagnostik menampilkan daftar pengguna dan error database mentah**. Kini hanya localhost, tanpa daftar pengguna dan error mentah.
10. **Operasional — scheduler PHP belum otomatis berjalan hanya dengan adanya file cron**. Perlu Task Scheduler/cron yang sungguh aktif.

## Catatan batasan & hal yang belum diubah

- Sebagian hal baru bisa diverifikasi setelah aplikasi tersambung ke **MySQL 8/MariaDB** dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`. Tidak dinyatakan sudah lolos uji end-to-end.
- `schema_and_seed.sql` masih **destruktif** (`DROP TABLE`), karena fondasi database sengaja dipertahankan. Backup, jangan impor ulang pada database yang berisi data nyata.
- Pengisian tanggal hari libur nasional pada `HariLibur` masih harus dipelihara operator; seed hanya contoh.
- Login demo memakai kata sandi `password` dan belum punya rate limiter; hanya untuk praktikum lokal.
- AJAX membutuhkan browser dengan JavaScript aktif, namun filter tetap dapat digunakan lewat GET biasa.
- Pengaturan `uploads/.htaccess` hanya efektif jika Apache mengizinkan override. Jangan publikasikan ke Nginx atau konfigurasi Apache lain tanpa aturan blokir yang setara.
- Belum ditambahkan pengujian otomatis database dan integrasi berbasis HTTP yang membutuhkan lingkungan MySQL terpasang.

## Menjalankan dengan Docker atau XAMPP

Keduanya didukung sebagai pilihan lingkungan lokal: **XAMPP** menggunakan koneksi bawaan MySQL/MariaDB `127.0.0.1:3306` (username `root`, password kosong jika belum diubah), sedangkan **Docker Compose** menyertakan PHP 8.2/Apache, MySQL 8, dan phpMyAdmin pada port terpisah (`8080`, `3307`, `8081`). File `Dockerfile`, `compose.yaml`, dan `.dockerignore` merupakan konfigurasi opsional dan tidak mengubah arsitektur aplikasi. Perlu dites di komputer karena Docker dan MySQL tidak terpasang di lingkungan pemeriksaan ini.
