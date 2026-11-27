<?php
declare(strict_types=1);

class ApprovalController
{
    public function getPengajuanMenungguApproval(string $idPejabat): array
    {
        if (!Pejabat::memilikiAkses($idPejabat)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        return [
            'berhasil' => true,
            'daftar'   => Pengajuan::findByStatus('Menunggu Approval'),
        ];
    }

    public function submitApproval(
        string $idPengajuan,
        string $keputusan,
        ?string $alasan,
        string $idPejabat
    ): array {
        if (!Pejabat::memilikiAkses($idPejabat)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        if (!in_array($keputusan, ['Setuju', 'Tolak'], true)) {
            return ['berhasil' => false, 'pesan' => 'Pilihan keputusan tidak valid'];
        }
        $alasanTrim = trim((string) $alasan);
        if ($keputusan === 'Tolak' && $alasanTrim === '') {
            return ['berhasil' => false, 'pesan' => 'Alasan penolakan wajib diisi'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $pengajuan = Pengajuan::findById($idPengajuan, true);
            if ($pengajuan === null || $pengajuan['status'] !== 'Menunggu Approval') {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Pengajuan tidak berstatus Menunggu Approval'];
            }

            $statusBaru = ($keputusan === 'Setuju') ? 'Disetujui' : 'Ditolak';
            $alasanSimpan = ($keputusan === 'Tolak') ? mb_substr($alasanTrim, 0, 255) : null;

            Pengajuan::updateApproval($idPengajuan, $statusBaru, $alasanSimpan);
            HistoriStatus::addLog($idPengajuan, $statusBaru, null, $idPejabat, $alasanSimpan);

            $kataStatus = ($statusBaru === 'Disetujui') ? 'disetujui pejabat' : 'ditolak pejabat';
            $pesanNotif = "Pengajuan {$idPengajuan} ({$pengajuan['namaJenisDokumen']}) telah {$kataStatus}.";
            Notifikasi::buatNotifikasi($pengajuan['nim'], $idPengajuan, $pesanNotif);

            $pdo->commit();
            return [
                'berhasil'   => true,
                'statusBaru' => $statusBaru,
                'pesan'      => "Keputusan {$statusBaru} untuk pengajuan {$idPengajuan} berhasil disimpan.",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['berhasil' => false, 'pesan' => 'Gagal menyimpan keputusan approval'];
        }
    }
}
