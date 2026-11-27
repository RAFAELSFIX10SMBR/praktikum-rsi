<?php
declare(strict_types=1);

class JenisDokumen
{
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            'SELECT * FROM JenisDokumen ORDER BY statusAktif DESC, nama ASC'
        );
        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function getAktif(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            'SELECT * FROM JenisDokumen WHERE statusAktif = 1 ORDER BY nama ASC'
        );
        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function cari(string $kataKunci, bool $hanyaAktif = false): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT * FROM JenisDokumen
                WHERE (LOWER(nama) LIKE :kw1 OR LOWER(kode) LIKE :kw2 OR LOWER(kategoriPemohon) LIKE :kw3)';
        if ($hanyaAktif) {
            $sql .= ' AND statusAktif = 1';
        }
        $sql .= ' ORDER BY statusAktif DESC, nama ASC';
        $kw = '%' . mb_strtolower(trim($kataKunci)) . '%';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':kw1' => $kw, ':kw2' => $kw, ':kw3' => $kw]);
        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function getById(string $idJenisDokumen, bool $forUpdate = false): ?array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT * FROM JenisDokumen WHERE idJenisDokumen = :id LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idJenisDokumen]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function cekKodeUnik(string $kode): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM JenisDokumen WHERE UPPER(kode) = UPPER(:kode)'
        );
        $stmt->execute([':kode' => trim($kode)]);
        return (int) $stmt->fetchColumn() === 0;
    }

    public static function simpan(array $data): string
    {
        $pdo = Database::getConnection();
        $id = Database::nextId('JDK');
        $stmt = $pdo->prepare(
            'INSERT INTO JenisDokumen
             (idJenisDokumen, kode, nama, deskripsi, kategoriPemohon,
              daftarSyarat, lampiranWajib, formatBerkas, ukuranMaks,
              estimasiWaktu, butuhApproval, statusAktif)
             VALUES
             (:id, :kode, :nama, :deskripsi, :kategori,
              :syarat, :lampiran, :format, :ukuran,
              :estimasi, :approval, :aktif)'
        );
        $stmt->execute([
            ':id'        => $id,
            ':kode'      => strtoupper(trim($data['kode'])),
            ':nama'      => trim($data['nama']),
            ':deskripsi' => trim($data['deskripsi']),
            ':kategori'  => $data['kategoriPemohon'],
            ':syarat'    => json_encode(array_values($data['daftarSyarat']), JSON_UNESCAPED_UNICODE),
            ':lampiran'  => json_encode(array_values($data['lampiranWajib']), JSON_UNESCAPED_UNICODE),
            ':format'    => strtoupper(trim($data['formatBerkas'])),
            ':ukuran'    => (int) $data['ukuranMaks'],
            ':estimasi'  => (int) $data['estimasiWaktu'],
            ':approval'  => !empty($data['butuhApproval']) ? 1 : 0,
            ':aktif'     => isset($data['statusAktif']) ? (!empty($data['statusAktif']) ? 1 : 0) : 1,
        ]);
        return $id;
    }

    public static function ubah(string $idJenisDokumen, array $data): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE JenisDokumen SET
                nama = :nama,
                deskripsi = :deskripsi,
                kategoriPemohon = :kategori,
                daftarSyarat = :syarat,
                lampiranWajib = :lampiran,
                formatBerkas = :format,
                ukuranMaks = :ukuran,
                estimasiWaktu = :estimasi,
                butuhApproval = :approval,
                statusAktif = :aktif
             WHERE idJenisDokumen = :id'
        );
        return $stmt->execute([
            ':id'        => $idJenisDokumen,
            ':nama'      => trim($data['nama']),
            ':deskripsi' => trim($data['deskripsi']),
            ':kategori'  => $data['kategoriPemohon'],
            ':syarat'    => json_encode(array_values($data['daftarSyarat']), JSON_UNESCAPED_UNICODE),
            ':lampiran'  => json_encode(array_values($data['lampiranWajib']), JSON_UNESCAPED_UNICODE),
            ':format'    => strtoupper(trim($data['formatBerkas'])),
            ':ukuran'    => (int) $data['ukuranMaks'],
            ':estimasi'  => (int) $data['estimasiWaktu'],
            ':approval'  => !empty($data['butuhApproval']) ? 1 : 0,
            ':aktif'     => !empty($data['statusAktif']) ? 1 : 0,
        ]);
    }

    public static function setStatusAktif(string $idJenisDokumen, bool $aktif): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE JenisDokumen SET statusAktif = :aktif WHERE idJenisDokumen = :id'
        );
        return $stmt->execute([
            ':id'    => $idJenisDokumen,
            ':aktif' => $aktif ? 1 : 0,
        ]);
    }

    private static function hydrate(array $row): array
    {
        $row['daftarSyarat']  = json_decode($row['daftarSyarat'], true) ?? [];
        $row['lampiranWajib'] = json_decode($row['lampiranWajib'], true) ?? [];
        $row['ukuranMaks']    = (int) $row['ukuranMaks'];
        $row['estimasiWaktu'] = (int) $row['estimasiWaktu'];
        $row['butuhApproval'] = (bool) $row['butuhApproval'];
        $row['statusAktif']   = (bool) $row['statusAktif'];
        return $row;
    }
}
