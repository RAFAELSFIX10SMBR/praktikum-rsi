<?php
declare(strict_types=1);

class Pengajuan
{
    public static function countAktif(string $nim, string $idJenisDokumen): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM Pengajuan
             WHERE nim = :nim
               AND idJenisDokumen = :idJenis
               AND status IN ('Menunggu Verifikasi','Diverifikasi','Menunggu Approval','Disetujui')"
        );
        $stmt->execute([':nim' => $nim, ':idJenis' => $idJenisDokumen]);
        return (int) $stmt->fetchColumn();
    }

    public static function simpan(array $data): string
    {
        $pdo = Database::getConnection();
        $idPengajuan = Database::nextId('PGJ');
        $stmt = $pdo->prepare(
            'INSERT INTO Pengajuan
             (idPengajuan, nim, idJenisDokumen, keperluan, tanggalKebutuhan,
              syaratSalinan, metodePenerimaan, status, tingkatUrgensi, tanggalMasuk, deadlineSLA, mendekatiDeadline)
             VALUES
             (:id, :nim, :idJenis, :keperluan, :tglKebutuhan,
              :syaratSalinan, :metode, :status, :urgensi, :tglMasuk, :deadlineSLA, 0)'
        );
        $stmt->execute([
            ':id'            => $idPengajuan,
            ':nim'           => $data['nim'],
            ':idJenis'       => $data['idJenisDokumen'],
            ':keperluan'     => trim($data['keperluan']),
            ':tglKebutuhan'  => $data['tanggalKebutuhan'],
            ':syaratSalinan' => $data['syaratSalinan'],
            ':metode'        => $data['metodePenerimaan'],
            ':status'        => $data['status'] ?? 'Menunggu Verifikasi',
            ':urgensi'       => $data['tingkatUrgensi'] ?? 'Normal',
            ':tglMasuk'      => $data['tanggalMasuk'],
            ':deadlineSLA'   => $data['deadlineSLA'],
        ]);
        return $idPengajuan;
    }

    public static function findById(string $idPengajuan, bool $forUpdate = false): ?array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT p.*, m.nama AS namaMahasiswa, j.nama AS namaJenisDokumen,
                       j.kode AS kodeJenisDokumen, j.butuhApproval AS masterButuhApproval,
                       j.estimasiWaktu AS masterEstimasiWaktu
                FROM Pengajuan p
                JOIN Mahasiswa m ON p.nim = m.nim
                JOIN JenisDokumen j ON p.idJenisDokumen = j.idJenisDokumen
                WHERE p.idPengajuan = :id LIMIT 1';
        if ($forUpdate) {
            // Kunci hanya baris Pengajuan. Sintaks ini kompatibel dengan MySQL 8 dan MariaDB XAMPP.
            // Dipanggil dalam transaksi oleh controller perubahan status.
            $lock = $pdo->prepare('SELECT idPengajuan FROM Pengajuan WHERE idPengajuan = :id FOR UPDATE');
            $lock->execute([':id' => $idPengajuan]);
            if (!$lock->fetch()) {
                return null;
            }
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idPengajuan]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        // Gunakan snapshot aturan pada syaratSalinan jika tersedia agar konsisten
        $salinan = json_decode((string) $row['syaratSalinan'], true);
        if (is_array($salinan) && array_key_exists('butuhApproval', $salinan)) {
            $row['butuhApproval'] = (int) $salinan['butuhApproval'];
        } else {
            $row['butuhApproval'] = (int) $row['masterButuhApproval'];
        }

        if (is_array($salinan) && array_key_exists('estimasiWaktu', $salinan)) {
            $row['estimasiWaktu'] = (int) $salinan['estimasiWaktu'];
        } else {
            $row['estimasiWaktu'] = (int) $row['masterEstimasiWaktu'];
        }

        return $row;
    }

    public static function findByNim(string $nim): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT p.*, j.nama AS namaJenisDokumen, j.kode AS kodeJenisDokumen
             FROM Pengajuan p
             JOIN JenisDokumen j ON p.idJenisDokumen = j.idJenisDokumen
             WHERE p.nim = :nim
             ORDER BY p.tanggalMasuk DESC, p.idPengajuan DESC'
        );
        $stmt->execute([':nim' => $nim]);
        return $stmt->fetchAll();
    }

    public static function updateStatusBatal(string $idPengajuan): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE Pengajuan
             SET status = 'Dibatalkan', mendekatiDeadline = 0
             WHERE idPengajuan = :id AND status = 'Menunggu Verifikasi'"
        );
        $stmt->execute([':id' => $idPengajuan]);
        return $stmt->rowCount();
    }

    public static function getMenungguVerifikasi(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT p.*, m.nama AS namaMahasiswa, j.nama AS namaJenisDokumen, j.kode AS kodeJenisDokumen
             FROM Pengajuan p
             JOIN Mahasiswa m ON p.nim = m.nim
             JOIN JenisDokumen j ON p.idJenisDokumen = j.idJenisDokumen
             WHERE p.status = 'Menunggu Verifikasi'
             ORDER BY p.tanggalMasuk ASC, p.idPengajuan ASC"
        );
        return $stmt->fetchAll();
    }

    public static function findByStatus(string $status): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT p.*, m.nama AS namaMahasiswa, j.nama AS namaJenisDokumen, j.kode AS kodeJenisDokumen
             FROM Pengajuan p
             JOIN Mahasiswa m ON p.nim = m.nim
             JOIN JenisDokumen j ON p.idJenisDokumen = j.idJenisDokumen
             WHERE p.status = :status
             ORDER BY FIELD(p.tingkatUrgensi, \'Mendesak\', \'Normal\'), p.tanggalMasuk ASC, p.idPengajuan ASC'
        );
        $stmt->execute([':status' => $status]);
        return $stmt->fetchAll();
    }

    public static function updateVerifikasi(string $idPengajuan, string $statusBaru, ?string $alasan): bool
    {
        $pdo = Database::getConnection();
        $isNonQueue = in_array($statusBaru, ['Ditolak', 'Selesai', 'Dibatalkan'], true);
        $stmt = $pdo->prepare(
            'UPDATE Pengajuan
             SET status = :status,
                 alasan = :alasan,
                 mendekatiDeadline = IF(:isNonQueue = 1, 0, mendekatiDeadline)
             WHERE idPengajuan = :id'
        );
        return $stmt->execute([
            ':status'     => $statusBaru,
            ':alasan'     => $statusBaru === 'Ditolak' ? $alasan : null,
            ':isNonQueue' => $isNonQueue ? 1 : 0,
            ':id'         => $idPengajuan,
        ]);
    }

    public static function updateApproval(string $idPengajuan, string $statusBaru, ?string $alasan): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE Pengajuan
             SET status = :status,
                 alasan = :alasan,
                 mendekatiDeadline = IF(:terminal = 1, 0, mendekatiDeadline)
             WHERE idPengajuan = :id'
        );
        return $stmt->execute([
            ':status' => $statusBaru,
            ':alasan' => $statusBaru === 'Ditolak' ? $alasan : null,
            ':terminal' => $statusBaru === 'Ditolak' ? 1 : 0,
            ':id'     => $idPengajuan,
        ]);
    }

    public static function tandaiSelesai(string $idPengajuan): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE Pengajuan
             SET status = 'Selesai', mendekatiDeadline = 0
             WHERE idPengajuan = :id AND status IN ('Diverifikasi', 'Disetujui')"
        );
        $stmt->execute([':id' => $idPengajuan]);
        return $stmt->rowCount();
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            'SELECT p.*, m.nama AS namaMahasiswa, j.nama AS namaJenisDokumen, j.kode AS kodeJenisDokumen
             FROM Pengajuan p
             JOIN Mahasiswa m ON p.nim = m.nim
             JOIN JenisDokumen j ON p.idJenisDokumen = j.idJenisDokumen
             ORDER BY p.tanggalMasuk DESC, p.idPengajuan DESC'
        );
        return $stmt->fetchAll();
    }

    public static function findByCriteria(array $kriteria): array
    {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if (trim((string) ($kriteria['kataKunci'] ?? '')) !== '') {
            $kw = '%' . strtr(mb_strtolower(trim($kriteria['kataKunci'])), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(LOWER(m.nama) LIKE :kw1 ESCAPE '!' OR LOWER(m.nim) LIKE :kw2 ESCAPE '!' OR LOWER(p.idPengajuan) LIKE :kw3 ESCAPE '!')";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
        }
        if (!empty($kriteria['idJenisDokumen']) && $kriteria['idJenisDokumen'] !== 'Semua') {
            $where[] = 'p.idJenisDokumen = :idJenis';
            $params[':idJenis'] = $kriteria['idJenisDokumen'];
        }
        if (!empty($kriteria['status']) && $kriteria['status'] !== 'Semua') {
            $where[] = 'p.status = :status';
            $params[':status'] = $kriteria['status'];
        }
        if (!empty($kriteria['tingkatUrgensi']) && $kriteria['tingkatUrgensi'] !== 'Semua') {
            $where[] = 'p.tingkatUrgensi = :urgensi';
            $params[':urgensi'] = $kriteria['tingkatUrgensi'];
        }

        $sql = 'SELECT p.*, m.nama AS namaMahasiswa, j.nama AS namaJenisDokumen, j.kode AS kodeJenisDokumen
                FROM Pengajuan p
                JOIN Mahasiswa m ON p.nim = m.nim
                JOIN JenisDokumen j ON p.idJenisDokumen = j.idJenisDokumen';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.tanggalMasuk DESC, p.idPengajuan DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getPengajuanAktif(): array
    {
        $pdo = Database::getConnection();
        // Pantau seluruh status nonterminal sampai dokumen selesai.
        $stmt = $pdo->query(
            "SELECT * FROM Pengajuan
             WHERE status IN ('Menunggu Verifikasi','Diverifikasi','Menunggu Approval','Disetujui')
             ORDER BY deadlineSLA ASC"
        );
        return $stmt->fetchAll();
    }

    public static function setPenandaDeadline(string $idPengajuan, bool $flag): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE Pengajuan
             SET mendekatiDeadline = :flag
             WHERE idPengajuan = :id
               AND status IN ('Menunggu Verifikasi','Diverifikasi','Menunggu Approval','Disetujui')"
        );
        $stmt->execute([
            ':flag' => $flag ? 1 : 0,
            ':id'   => $idPengajuan,
        ]);
        return $stmt->rowCount() > 0;
    }
}
