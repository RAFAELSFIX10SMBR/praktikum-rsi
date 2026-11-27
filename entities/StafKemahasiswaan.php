<?php
declare(strict_types=1);

class StafKemahasiswaan
{
    public static function findByNip(string $nip): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT idStaf, nip, nama, password, peran
             FROM StafKemahasiswaan
             WHERE nip = :nip LIMIT 1'
        );
        $stmt->execute([':nip' => trim($nip)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function memilikiAkses(?string $idStaf): bool
    {
        if ($idStaf === null || trim($idStaf) === '') {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT peran FROM StafKemahasiswaan WHERE idStaf = :idStaf LIMIT 1'
        );
        $stmt->execute([':idStaf' => $idStaf]);
        $row = $stmt->fetch();
        return $row !== false && $row['peran'] === 'Staf Kemahasiswaan';
    }
}
