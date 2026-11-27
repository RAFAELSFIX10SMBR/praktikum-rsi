# Revisi V4 — Notifikasi pop-up dan penerimaan dokumen

Basis: V3. Desain, data demo, akun, status pengajuan, persetujuan pejabat, filter Fitur 9 dan aturan SLA Fitur 10 dipertahankan.

## Perubahan
- Lonceng membuka dialog notifikasi di halaman aktif. Klik pesan menandainya dibaca via POST + CSRF, memperbarui badge dan menampilkan tombol Lihat pengajuan. Escape, tombol Tutup, dan klik di luar dialog menutupnya. Halaman notifikasi lama tetap tersedia sebagai fallback tanpa JavaScript.
- Mahasiswa memilih Digital atau Fisik + digital saat submit. Controller memvalidasi pilihan. Data tersimpan pada `Pengajuan.metodePenerimaan`.
- Staf tetap memverifikasi di halaman staf. Setelah Diverifikasi (tanpa approval) atau Disetujui pejabat (jika perlu approval), staf mengirim PDF hasil melalui aplikasi. Untuk Fisik, petunjuk pengambilan wajib diisi dan staf hanya menyelesaikan pengajuan ketika dokumen fisik siap. Informasi tersebut disimpan pada `Pengajuan.informasiPengambilan`.
- Status Selesai berarti dokumen siap/disediakan, bukan bukti dokumen fisik sudah diambil. V4 tidak memiliki pencatatan serah terima fisik atau pengiriman email.
- Notifikasi penyelesaian sesuai metode penerimaan; PDF tersedia melalui riwayat pemilik pengajuan. Alur pembatalan tetap tanpa persetujuan staf.
- Halaman yang tidak sesuai dengan role sesi mengembalikan 403; detail_pengajuan.php memilih tujuan berdasarkan role sesi. Pengujian beberapa role bersamaan perlu browser/profile terpisah karena tab biasa berbagi sesi.

## Upgrade database lama (XAMPP + MySQL80)
1. Backup database dan uploads. Jangan jalankan schema_and_seed.sql pada database lama (skrip tersebut bersifat reset).
2. Ekstrak project baru ke C:/xampp/htdocs/layanan-kemahasiswaan dan pulihkan uploads lama. Atur kembali kredensial lokal di config/Database.php atau environment.
3. Login ke MySQL80 dan jalankan:
   SOURCE C:/xampp/htdocs/layanan-kemahasiswaan/database/migrasi_v4.sql
4. Migrasi menambah dua kolom, tidak menghapus data, dan dapat dijalankan kembali. Pengajuan lama dianggap Digital secara default; informasi pengambilan kosong.
5. Untuk instalasi baru, schema_and_seed.sql sudah berisi kedua kolom. Docker dengan volume lama juga perlu migrasi, jangan menghapus volume.

## Pengujian
- PHP lint seluruh 41 berkas dan JavaScript syntax check.
- Uji komponen frontend dengan Chromium pada viewport 1366 dan 390 px, HTML fixture dan API notifikasi simulasi: posisi ikon, buka pop-up tanpa navigasi, baca notifikasi, badge, link detail, dan tutup dialog lolos.
- Belum ada server MySQL/PDO MySQL dalam lingkungan pengujian, sehingga migrasi SQL, autentikasi dan alur unggah/unduh nyata belum diuji end-to-end. Jalankan pengujian dua metode penerimaan pada MySQL80 lokal.

## Implikasi modul
Pilihan metode penerimaan dan pengambilan fisik adalah requirement tambahan. Sesuaikan Modul 1 (SR pengajuan dan penyelesaian), Modul 2 (PDM Pengajuan, form dan pseudocode), dan Modul 3 (DDL, implementasi serta traceability). Status yang sudah ada tidak diubah.
