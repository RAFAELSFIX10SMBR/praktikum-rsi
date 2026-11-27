<?php
declare(strict_types=1);

class PengajuanStafController
{
    public function tampilkanDaftar(string $idStaf): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        $daftar = Pengajuan::getMenungguVerifikasi();
        return [
            'berhasil' => true,
            'daftar'   => $daftar,
            'pesan' => $daftar ? '' : 'Tidak ada pengajuan menunggu verifikasi',
        ];
    }

    public function getDetail(string $idPengajuan, string $idStaf): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        $pengajuan = Pengajuan::findById($idPengajuan);
        if ($pengajuan === null) {
            return ['berhasil' => false, 'pesan' => 'Pengajuan tidak ditemukan'];
        }
        $pengajuan['syaratSalinanParsed'] = json_decode((string) $pengajuan['syaratSalinan'], true) ?? [];
        $lampiran = Lampiran::getByPengajuan($idPengajuan);
        $histori  = HistoriStatus::findByPengajuanId($idPengajuan);
        return [
            'berhasil'          => true,
            'detail'            => $pengajuan,
            'lampiran'          => $lampiran,
            'histori'           => $histori,
            'dapatDiverifikasi' => ($pengajuan['status'] === 'Menunggu Verifikasi'),
        ];
    }

    public function ubahStatus(
        string $idPengajuan,
        string $aksi,
        ?string $alasan,
        string $idStaf
    ): array {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        $aksiValid = ['Diterima', 'Ditolak', 'Diteruskan ke Approval'];
        if (!in_array($aksi, $aksiValid, true)) {
            return ['berhasil' => false, 'pesan' => 'Aksi verifikasi tidak valid'];
        }
        $alasanTrim = trim((string) $alasan);
        if ($aksi === 'Ditolak' && $alasanTrim === '') {
            return ['berhasil' => false, 'pesan' => 'Alasan penolakan wajib diisi'];
        }
        $alasanPotong = $aksi === 'Ditolak' ? mb_substr($alasanTrim, 0, 255) : null;

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $pengajuan = Pengajuan::findById($idPengajuan, true);
            if ($pengajuan === null || $pengajuan['status'] !== 'Menunggu Verifikasi') {
                $pdo->rollBack();
                return [
                    'berhasil' => false,
                    'pesan'    => 'Pengajuan sudah diproses. Silakan muat ulang data.',
                ];
            }

            $butuhApproval = (bool) $pengajuan['butuhApproval'];
            if ($aksi === 'Diterima' && $butuhApproval) {
                $pdo->rollBack();
                return [
                    'berhasil' => false,
                    'pesan'    => 'Jenis dokumen ini memerlukan approval pejabat.',
                ];
            }
            if ($aksi === 'Diteruskan ke Approval' && !$butuhApproval) {
                $pdo->rollBack();
                return [
                    'berhasil' => false,
                    'pesan'    => 'Jenis dokumen ini tidak memerlukan approval pejabat.',
                ];
            }

            $statusBaru = match ($aksi) {
                'Diterima'               => 'Diverifikasi',
                'Diteruskan ke Approval' => 'Menunggu Approval',
                'Ditolak'                => 'Ditolak',
            };

            Pengajuan::updateVerifikasi($idPengajuan, $statusBaru, $alasanPotong);
            HistoriStatus::addLog($idPengajuan, $statusBaru, $idStaf, null, $alasanPotong);

            $pesanNotif = match ($statusBaru) {
                'Diverifikasi'      => "Pengajuan {$idPengajuan} ({$pengajuan['namaJenisDokumen']}) telah diverifikasi staf.",
                'Menunggu Approval' => "Pengajuan {$idPengajuan} ({$pengajuan['namaJenisDokumen']}) diteruskan untuk approval pejabat.",
                'Ditolak'           => "Pengajuan {$idPengajuan} ({$pengajuan['namaJenisDokumen']}) ditolak staf.",
            };
            Notifikasi::buatNotifikasi($pengajuan['nim'], $idPengajuan, $pesanNotif);

            $pdo->commit();
            return [
                'berhasil'   => true,
                'statusBaru' => $statusBaru,
                'pesan'      => "Status pengajuan {$idPengajuan} diperbarui menjadi {$statusBaru}.",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['berhasil' => false, 'pesan' => 'Gagal menyimpan hasil verifikasi'];
        }
    }

    /**
     * Transisi siklus akhir menuju status Selesai (dokumen diterbitkan/diserahkan)
     */
    public function selesaikanPengajuan(string $idPengajuan, string $idStaf, array $file = [], string $informasiPengambilan = ''): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }

        $tmp = $file['tmp_name'] ?? '';
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)) {
            return ['berhasil' => false, 'pesan' => 'Unggah dokumen hasil PDF sebelum menyelesaikan pengajuan'];
        }
        $size = filesize($tmp);
        if (!$size || $size > 5 * 1024 * 1024 || strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'pdf' || (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== 'application/pdf') {
            return ['berhasil' => false, 'pesan' => 'Dokumen hasil wajib PDF, maksimal 5 MB'];
        }
        $saved = null;
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $pengajuan = Pengajuan::findById($idPengajuan, true);
            if ($pengajuan === null || !in_array($pengajuan['status'], ['Diverifikasi', 'Disetujui'], true)) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Hanya pengajuan berstatus Diverifikasi atau Disetujui yang dapat diselesaikan'];
            }

            if ($pengajuan['butuhApproval'] && $pengajuan['status'] !== 'Disetujui') {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Dokumen ini memerlukan persetujuan pejabat'];
            }
            $fisik = ($pengajuan['metodePenerimaan'] ?? 'Digital') === 'Fisik';
            $info = trim($informasiPengambilan);
            if ($fisik && ($info === '' || mb_strlen($info) > 255)) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Isi lokasi dan petunjuk pengambilan dokumen fisik (maksimal 255 karakter).'];
            }
            $dir = __DIR__ . '/../uploads/hasil';
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Folder dokumen hasil tidak dapat dibuat');
            }
            $name = bin2hex(random_bytes(16)) . '.pdf';
            $dest = $dir . '/' . $name;
            if (!move_uploaded_file($tmp, $dest)) throw new RuntimeException('Gagal menyimpan dokumen hasil');
            $saved = $dest;
            Lampiran::simpan($idPengajuan, 'Dokumen hasil staf', 'dokumen-hasil.pdf', 'PDF', (int) ceil($size / 1024), 'uploads/hasil/' . $name);
            $stmtInfo = $pdo->prepare('UPDATE Pengajuan SET informasiPengambilan = :info WHERE idPengajuan = :id');
            $stmtInfo->execute([':info' => $fisik ? $info : null, ':id' => $idPengajuan]);
            if (Pengajuan::tandaiSelesai($idPengajuan) !== 1) {
                throw new RuntimeException('Status pengajuan berubah sebelum penyelesaian');
            }
            HistoriStatus::addLog($idPengajuan, 'Selesai', $idStaf, null, $fisik ? 'PDF diterbitkan dan dokumen fisik siap diambil' : 'Dokumen digital selesai diterbitkan');
            Notifikasi::buatNotifikasi(
                $pengajuan['nim'],
                $idPengajuan,
                $fisik ? "Pengajuan {$idPengajuan} selesai. PDF tersedia dan dokumen fisik siap diambil. Lihat petunjuk di riwayat pengajuan." : "Pengajuan {$idPengajuan} selesai. Dokumen PDF telah dikirim dan dapat diunduh melalui riwayat pengajuan."
            );
            $pdo->commit();

            return [
                'berhasil' => true,
                'pesan'    => "Pengajuan {$idPengajuan} telah ditandai Selesai.",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($saved !== null && is_file($saved)) @unlink($saved);
            error_log($e->getMessage());
            return ['berhasil' => false, 'pesan' => 'Gagal menyelesaikan pengajuan'];
        }
    }

    public function tampilkanSemuaPengajuan(string $idStaf): array
    {
        return $this->cariDanFilter([], $idStaf);
    }

    public function cariDanFilter(array $kriteria, string $idStaf): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        $statusAllowed = [
            'Semua', 'Menunggu Verifikasi', 'Diverifikasi',
            'Menunggu Approval', 'Disetujui', 'Ditolak', 'Selesai', 'Dibatalkan'
        ];
        $urgensiAllowed = ['Semua', 'Normal', 'Mendesak'];
        $status = $kriteria['status'] ?? 'Semua';
        $urgensi = $kriteria['tingkatUrgensi'] ?? 'Semua';
        if ($status === '') $status = 'Semua';
        if ($urgensi === '') $urgensi = 'Semua';
        if (!is_string($kriteria['kataKunci'] ?? '')) return ['berhasil' => false, 'pesan' => 'Kata kunci tidak valid'];
        if (!in_array($status, $statusAllowed, true) || !in_array($urgensi, $urgensiAllowed, true)) {
            return ['berhasil' => false, 'pesan' => 'Kriteria filter tidak valid'];
        }
        $jenis = $kriteria['idJenisDokumen'] ?? 'Semua';
        if ($jenis !== 'Semua' && $jenis !== '' && (!is_string($jenis) || JenisDokumen::getById($jenis) === null)) {
            return ['berhasil' => false, 'pesan' => 'Jenis dokumen tidak valid'];
        }
        $hasil = Pengajuan::findByCriteria([
            'kataKunci'      => trim((string) ($kriteria['kataKunci'] ?? '')),
            'idJenisDokumen' => $kriteria['idJenisDokumen'] ?? 'Semua',
            'status'         => $status,
            'tingkatUrgensi' => $urgensi,
        ]);
        return [
            'berhasil'    => true,
            'daftarHasil' => $hasil,
            'jumlah'      => count($hasil),
            'pesan' => $hasil ? '' : 'Tidak ada pengajuan yang sesuai',
        ];
    }
}
