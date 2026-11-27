# Revisi kedua — UI dan dokumen hasil

Basis: ZIP REVISI_DOCKER_XAMPP. Skema dan seed SQL tidak diubah. Untuk instalasi yang sudah berjalan, jangan import ulang SQL. Simpan salinan config/Database.php lokal dan folder uploads sebelum menimpa file. Jangan menyalin password lokal ke repository.

- Notifikasi: ikon header kanan, halaman khusus notifikasi, POST + CSRF untuk menandai dibaca, tautan detail pengajuan, polling badge setiap 5 detik ketika tab terlihat.
- Modal: posisi fixed di tengah, label aksesibilitas.
- Dashboard mahasiswa: jumlah ditolak/dibatalkan, pengajuan terbaru. Dashboard staf: jumlah dibatalkan dan tautan filter. Pembatalan tetap langsung oleh mahasiswa pada Menunggu Verifikasi.
- Dokumen hasil staf: melalui detail pengajuan setelah verifikasi (tanpa approval) atau persetujuan pejabat. PDF maksimal 5 MB, MIME dan upload HTTP diperiksa di server. Dokumen hasil disimpan sebagai Lampiran dengan jenis Dokumen hasil staf dan path uploads/hasil/; dipisahkan secara visual dari lampiran mahasiswa. Status selesai, histori, notifikasi dan metadata dicatat dalam transaksi; file dibersihkan saat transaksi gagal. Mahasiswa pemilik dapat mengunduh melalui riwayat. Tidak ada perubahan DDL. Data pengajuan lama berstatus Selesai tetap ada, mungkin belum memiliki hasil digital.
- Keputusan desain tambahan: dokumen digital wajib untuk penyelesaian baru; ini memperluas requirement awal sehingga perlu dicatat dalam modul jika disepakati kelompok. Jika layanan fisik diperlukan, aturan ini perlu disesuaikan. Pastikan upload_max_filesize minimal 5M dan post_max_size lebih besar (misalnya 8M) pada php.ini XAMPP, restart Apache jika diubah.

## Uji penerimaan manual
1. Mahasiswa klik lonceng, pilih notifikasi, periksa detail, badge dan tautan pengajuan.
2. Batalkan pengajuan Menunggu Verifikasi, cek modal tengah dan status pada kedua dashboard; staf tidak bisa memproses pengajuan batal.
3. Staf verifikasi pengajuan; jika perlu approval, pejabat menyetujui terlebih dahulu. Staf unggah PDF valid melalui detail; cek status Selesai, histori, notifikasi, unduhan akun mahasiswa pemilik. Uji file bukan PDF, kosong, >5 MB, dan akses unduh mahasiswa lain.
4. Periksa halaman pada ukuran desktop dan mobile.

Pemeriksaan yang dilakukan: PHP lint seluruh file dan Node syntax check. Belum diuji dengan database/browser XAMPP aktual.
