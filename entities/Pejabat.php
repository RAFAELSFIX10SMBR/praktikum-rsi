<?php
declare(strict_types=1);

class Pejabat
{
    public static function findByNip(string $nip): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT idPejabat, nama, nip, password, peran
             FROM Pejabat WHERE nip = :nip LIMIT 1'
        );
        $stmt->execute([':nip' => trim($nip)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function memilikiAkses(?string $idPejabat): bool
    {
        if ($idPejabat === null || trim($idPejabat) === '') {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT peran FROM Pejabat WHERE idPejabat = :id LIMIT 1'
        );
        $stmt->execute([':id' => $idPejabat]);
        $row = $stmt->fetch();
        return $row !== false && $row['peran'] === 'Pejabat';
    }
}
