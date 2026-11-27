<?php
declare(strict_types=1);

class Mahasiswa
{
    public static function findByNim(string $nim): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT nim, nama, password FROM Mahasiswa WHERE nim = :nim LIMIT 1'
        );
        $stmt->execute([':nim' => trim($nim)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query('SELECT nim, nama FROM Mahasiswa ORDER BY nama ASC')->fetchAll();
    }
}
