<?php
declare(strict_types=1);

class LogPerubahan
{
    public static function catatLog(string $idJenisDokumen, string $idStaf, string $fieldBerubah): string
    {
        $pdo = Database::getConnection();
        $idLog = Database::nextId('LOG');
        $stmt = $pdo->prepare(
            'INSERT INTO LogPerubahan (idLog, idJenisDokumen, idStaf, waktu, fieldBerubah)
             VALUES (:idLog, :idJenis, :idStaf, NOW(), :field)'
        );
        $stmt->execute([
            ':idLog'   => $idLog,
            ':idJenis' => $idJenisDokumen,
            ':idStaf'  => $idStaf,
            ':field'   => mb_substr($fieldBerubah, 0, 255),
        ]);
        return $idLog;
    }

    public static function getByJenisDokumen(string $idJenisDokumen): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT lp.idLog, lp.waktu, lp.fieldBerubah, sk.nama AS namaStaf
             FROM LogPerubahan lp
             JOIN StafKemahasiswaan sk ON lp.idStaf = sk.idStaf
             WHERE lp.idJenisDokumen = :id
             ORDER BY lp.waktu DESC, lp.idLog DESC'
        );
        $stmt->execute([':id' => $idJenisDokumen]);
        return $stmt->fetchAll();
    }
}
