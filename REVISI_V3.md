# Revisi V3 — CG (Fitur 5, 9, 10)
Basis V2. Tidak mengubah skema, seed, akun, desain dasar atau alur pembatalan.
- Header: grup notifikasi dan akun di kanan, ikon dipusatkan, CSS/JS cache version.
- PC-F5-01: antrean tanggal masuk ASC, ID ASC. PC-F5-02: snapshot persyaratan, lampiran terotorisasi, histori. PC-F5-03: alasan hanya untuk penolakan; transaksi dan aturan approval dipertahankan.
- PC-F9-01/02: daftar terbaru, validasi kriteria, pencarian nama/NIM/ID dengan parameter, AND antarfilter, reset AJAX, abort request lama, pesan kosong, badge SLA.
- PC-F10-01/02: 3 hari kerja saat submit, ambang 1 hari kerja; 4 status aktif, 3 terminal; flag dibersihkan pada terminal. Deadline lama tidak dihitung ulang. Skema NOT NULL sehingga deadline kosong bukan kondisi valid. Pengecekan saat dashboard/daftar dibuka melengkapi scheduler, bukan menggantikannya. Scheduler CLI tetap perlu dijalankan berkala untuk pengecekan saat website tidak dibuka.
- Upload PDF hasil V2 tetap ada (pengembangan tambahan di luar requirement awal).
- Tes: 41 PHP lint, JS syntax, 3 tes kalender dengan data libur simulasi. Browser dan MySQL end-to-end belum diuji.

## Instalasi lokal yang sudah memiliki database
Backup folder lama di luar htdocs. Ekstrak V3 ke htdocs/layanan-kemahasiswaan. Salin konfigurasi koneksi lokal atau isi DB_PASS kembali (jangan commit password). Salin berkas upload lama. Apache ON, MySQL80 ON, MySQL XAMPP OFF. Jangan import ulang SQL. Buka tes_koneksi.php, lalu login.php dan Ctrl+F5.
