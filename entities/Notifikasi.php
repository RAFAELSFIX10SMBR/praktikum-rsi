<?php
declare(strict_types=1);

class Notifikasi
{
    public static function buatNotifikasi(string $nim, string $idPengajuan, string $pesan): string
    {
        $pdo = Database::getConnection();
        $idNotifikasi = Database::nextId('NTF');
        $stmt = $pdo->prepare(
            'INSERT INTO Notifikasi (idNotifikasi, nim, idPengajuan, pesan, waktu, isRead)
             VALUES (:id, :nim, :idPengajuan, :pesan, NOW(), 0)'
        );
        $stmt->execute([
            ':id'          => $idNotifikasi,
            ':nim'         => $nim,
            ':idPengajuan' => $idPengajuan,
            ':pesan'       => mb_substr(trim($pesan), 0, 255),
        ]);
        return $idNotifikasi;
    }

    public static function findByNim(string $nim): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT idNotifikasi, nim, idPengajuan, pesan, waktu, isRead
             FROM Notifikasi
             WHERE nim = :nim
             ORDER BY waktu DESC, idNotifikasi DESC'
        );
        $stmt->execute([':nim' => $nim]);
        return array_map(function (array $row): array {
            $row['isRead'] = (bool) $row['isRead'];
            return $row;
        }, $stmt->fetchAll());
    }

    public static function countUnread(string $nim): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM Notifikasi WHERE nim = :nim AND isRead = 0'
        );
        $stmt->execute([':nim' => $nim]);
        return (int) $stmt->fetchColumn();
    }

    public static function markAsRead(string $idNotifikasi, string $nim): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE Notifikasi SET isRead = 1
             WHERE idNotifikasi = :id AND nim = :nim'
        );
        $stmt->execute([':id' => $idNotifikasi, ':nim' => $nim]);
        return $stmt->rowCount() > 0;
    }
}
