<?php
declare(strict_types=1);

class KalenderKerja
{
    public static function getDaftarHariLibur(): array
    {
        static $libur = null;
        if ($libur === null) {
            $pdo = Database::getConnection();
            $libur = $pdo->query('SELECT tanggal FROM HariLibur')->fetchAll(PDO::FETCH_COLUMN);
        }
        return $libur;
    }

    public static function isHariKerja(DateTimeInterface $tanggal, array $daftarLibur): bool
    {
        $hariKe = (int) $tanggal->format('N'); // 6 = Sabtu, 7 = Minggu
        if ($hariKe >= 6) {
            return false;
        }
        return !in_array($tanggal->format('Y-m-d'), $daftarLibur, true);
    }

    public static function tambahHariKerja(DateTimeImmutable $mulai, int $jumlahHari): DateTimeImmutable
    {
        $libur = self::getDaftarHariLibur();
        $cursor = $mulai;
        $terhitung = 0;

        while ($terhitung < $jumlahHari) {
            $cursor = $cursor->modify('+1 day');
            if (self::isHariKerja($cursor, $libur)) {
                $terhitung++;
            }
        }
        return $cursor;
    }

    public static function hitungSisaHariKerja(
        DateTimeImmutable $sekarang,
        DateTimeImmutable $deadline
    ): int {
        if ($sekarang >= $deadline) {
            return 0;
        }
        $libur = self::getDaftarHariLibur();
        $cursor = $sekarang;
        $sisaHari = 0;

        while ($cursor->format('Y-m-d') < $deadline->format('Y-m-d')) {
            $cursor = $cursor->modify('+1 day');
            if (self::isHariKerja($cursor, $libur)) {
                $sisaHari++;
            }
        }
        return $sisaHari;
    }
}
