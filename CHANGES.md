# Perubahan terhadap bab sebelumnya

## Modul 2, bagian 2.7 (Sketsa UI)
| ID UI | Perubahan |
|---|---|
| UI-F3-01 dan UI-F1-01 | Dua formulir login digabung menjadi satu halaman `login.php`. Peran dikenali dari NIM atau NIP, tanpa pilihan peran. |
| UI-F7-01 | Menjadi `beranda.php`: ringkasan, daftar notifikasi, dan panel isi notifikasi. Membuka notifikasi menandainya sudah dibaca. Halaman `notifikasi.php` dialihkan ke sini. |
| UI-F1-04 | Katalog dokumen menjadi halaman `katalog_dokumen.php` (kartu, pencarian, filter kategori). |
| UI-F3-02 | Formulir pengajuan dua kolom: formulir di kiri, panel syarat di kanan. Berkas divalidasi format dan ukurannya di browser. |
| UI-F4-01 | Detail pengajuan tampil di halaman riwayat (`riwayat_pengajuan.php?id=`) dengan stepper dan histori. `detail_pengajuan.php` dialihkan ke sini. |
| UI-F8-01 | Pembatalan memakai dialog konfirmasi pada halaman riwayat. |
| UI-F10-01 | Menjadi `dashboard_staf.php` (ringkasan antrean dan pemantauan SLA). Tombol perbarui penanda SLA dipindah dari daftar pengajuan ke dashboard. |
| UI-F5-01 | `detail_verifikasi.php` dua kolom: data dan lampiran di kiri, keputusan di kanan. |
| UI-F6-01 | `persetujuan_dokumen.php` menampilkan daftar dan detail berdampingan, termasuk catatan verifikasi staf. |
| UI-F1-02, F1-03, F2-01, F2-02 | Dalam `master_jenis_dokumen.php`: formulir tambah/ubah dan riwayat perubahan tampil di atas daftar. |

## Modul 3, bagian 3.2 (Program Implementation Code)
| Berkas | Perubahan |
|---|---|
| `config/Database.php` | `nextId`: nilai awal penghitung memakai `LAST_INSERT_ID(1)`. Sebelumnya ID pertama tiap bulan menjadi `...-0000` dan `0001` terlewati. |
| `entities/Pengajuan.php` | `findByStatus`: tanda kutip pada `FIELD(...)` di-escape. Sebelumnya berkas ini galat sintaksis dan halaman persetujuan pejabat tidak dapat dibuka. |
| `config/init.php` | Memuat `includes/ui.php`. |
| `includes/ui.php` | Baru: fungsi tampilan (tanggal Indonesia, badge status, stepper, ikon, status SLA). |
| `includes/header.php`, `includes/footer.php` | Ditulis ulang: navigasi per peran, lonceng notifikasi, dialog konfirmasi. Judul fakultas diperbaiki dari "FIA UB" menjadi "FILKOM UB". |
| `login.php` | Satu formulir untuk semua peran. Logika `AuthController` tidak diubah. |
| `beranda.php`, `katalog_dokumen.php`, `ajukan_dokumen.php`, `riwayat_pengajuan.php` | Tampilan baru. `beranda.php` kini ringkasan dan notifikasi, sedangkan katalog dipindah ke `katalog_dokumen.php`. |
| `dashboard_staf.php` | Baru. |
| `verifikasi_pengajuan.php`, `detail_verifikasi.php`, `persetujuan_dokumen.php`, `master_jenis_dokumen.php` | Tampilan baru. Logika POST dipertahankan. |
| `assets/style.css`, `assets/app.js` | Diganti dengan design system v2 dan skrip interaksi. |
| `database/demo_data.sql` | Baru: data contoh opsional. |

## Tidak berubah
Skema database (`schema_and_seed.sql`), seluruh controller dan entity selain dua perbaikan di atas, dan logika alur status.
