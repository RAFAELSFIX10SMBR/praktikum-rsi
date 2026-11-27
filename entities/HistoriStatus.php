<?php
declare(strict_types=1);

class HistoriStatus
{
    public static function addLog(
        string $idPengajuan,
        string $status,
        ?string $idStaf = null,
        ?string $idPejabat = null,
        ?string $alasan = null
    ): string {
        $pdo = Database::getConnection();
        $idHistori = Database::nextId('HST');
        $stmt = $pdo->prepare(
            'INSERT INTO HistoriStatus
             (idHistori, idPengajuan, status, waktu, idStaf, idPejabat, alasan)
             VALUES (:id, :idPengajuan, :status, NOW(), :idStaf, :idPejabat, :alasan)'
        );
        $stmt->execute([
            ':id'          => $idHistori,
            ':idPengajuan' => $idPengajuan,
            ':status'      => $status,
            ':idStaf'      => $idStaf,
            ':idPejabat'   => $idPejabat,
            ':alasan'      => $alasan !== null ? mb_substr(trim($alasan), 0, 255) : null,
        ]);
        return $idHistori;
    }

    public static function findByPengajuanId(string $idPengajuan): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT h.*, sk.nama AS namaStaf, pj.nama AS namaPejabat
             FROM HistoriStatus h
             LEFT JOIN StafKemahasiswaan sk ON h.idStaf = sk.idStaf
             LEFT JOIN Pejabat pj ON h.idPejabat = pj.idPejabat
             WHERE h.idPengajuan = :idPengajuan
             ORDER BY h.waktu ASC, h.idHistori ASC'
        );
        $stmt->execute([':idPengajuan' => $idPengajuan]);
        return $stmt->fetchAll();
    }
}
