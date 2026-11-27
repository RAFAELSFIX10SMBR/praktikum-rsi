<?php
declare(strict_types=1);

class SLAController
{
    private int $ambangBatasHariKerja = 1;

    public function jalankanPengecekanSLA(): array
    {
        if (PHP_SAPI !== 'cli' && !defined('INTERNAL_SCHEDULER')) {
            throw new RuntimeException('Akses ditolak: hanya scheduler internal yang diizinkan.');
        }
        $tz = new DateTimeZone('Asia/Jakarta');
        $waktuSekarang = new DateTimeImmutable('now', $tz);
        return $this->hitungDanTandai($waktuSekarang);
    }

    public function hitungDanTandai(DateTimeImmutable $waktuSekarang): array
    {
        $pdo = Database::getConnection();
        $aktif = Pengajuan::getPengajuanAktif();
        $diperiksa = 0;
        $diperbarui = 0;
        $gagal = 0;
        $tz = new DateTimeZone('Asia/Jakarta');

        foreach ($aktif as $row) {
            $diperiksa++;
            try {
                $deadline = new DateTimeImmutable((string) $row['deadlineSLA'], $tz);
                $lewatSLA = ($waktuSekarang > $deadline);
                $sisaHari = $lewatSLA
                    ? 0
                    : KalenderKerja::hitungSisaHariKerja($waktuSekarang, $deadline);

                $flagBaru = ($lewatSLA || $sisaHari <= $this->ambangBatasHariKerja);
                $flagLama = (bool) $row['mendekatiDeadline'];

                if ($flagBaru !== $flagLama) {
                    if (Pengajuan::setPenandaDeadline($row['idPengajuan'], $flagBaru)) {
                        $diperbarui++;
                    }
                }
            } catch (Throwable $e) {
                $gagal++;
                error_log('SLA: gagal memeriksa ' . $row['idPengajuan'] . ': ' . $e->getMessage());
            }
        }

        // Bersihkan penanda SLA pada pengajuan yang sudah keluar dari antrean
        $pdo->exec(
            "UPDATE Pengajuan
             SET mendekatiDeadline = 0
             WHERE status NOT IN ('Menunggu Verifikasi', 'Diverifikasi', 'Menunggu Approval', 'Disetujui')
               AND mendekatiDeadline = 1"
        );

        return [
            'waktuCek'   => $waktuSekarang->format('Y-m-d H:i:s'),
            'diperiksa'  => $diperiksa,
            'diperbarui' => $diperbarui,
            'gagal'      => $gagal,
        ];
    }
}
