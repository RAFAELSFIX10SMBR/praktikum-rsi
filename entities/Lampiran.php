<?php
declare(strict_types=1);

class Lampiran
{
    public static function simpan(
        string $idPengajuan,
        string $jenisLampiran,
        string $namaBerkas,
        string $formatBerkas,
        int $ukuranKB,
        string $pathBerkas
    ): string {
        $pdo = Database::getConnection();
        $idLampiran = Database::nextId('LMP');
        $stmt = $pdo->prepare(
            'INSERT INTO Lampiran
             (idLampiran, idPengajuan, jenisLampiran, namaBerkas, formatBerkas, ukuranKB, pathBerkas)
             VALUES (:id, :idPengajuan, :jenis, :nama, :format, :ukuran, :path)'
        );
        $stmt->execute([
            ':id'          => $idLampiran,
            ':idPengajuan' => $idPengajuan,
            ':jenis'       => $jenisLampiran,
            ':nama'        => $namaBerkas,
            ':format'      => strtoupper($formatBerkas),
            ':ukuran'      => max(1, $ukuranKB),
            ':path'        => $pathBerkas,
        ]);
        return $idLampiran;
    }

    public static function findById(string $idLampiran): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT l.*, p.nim FROM Lampiran l JOIN Pengajuan p ON p.idPengajuan = l.idPengajuan
             WHERE l.idLampiran = :id LIMIT 1'
        );
        $stmt->execute([':id' => $idLampiran]);
        $hasil = $stmt->fetch();
        return $hasil ?: null;
    }

    public static function getByPengajuan(string $idPengajuan): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT idLampiran, idPengajuan, jenisLampiran, namaBerkas, formatBerkas, ukuranKB, pathBerkas
             FROM Lampiran
             WHERE idPengajuan = :idPengajuan
             ORDER BY idLampiran ASC'
        );
        $stmt->execute([':idPengajuan' => $idPengajuan]);
        return $stmt->fetchAll();
    }
}
