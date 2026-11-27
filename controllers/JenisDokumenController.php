<?php
declare(strict_types=1);

class JenisDokumenController
{
    public function tampilkanDaftar(string $kataKunci = '', bool $hanyaAktif = false): array
    {
        $kw = trim($kataKunci);
        if ($kw === '') {
            return $hanyaAktif ? JenisDokumen::getAktif() : JenisDokumen::getAll();
        }
        return JenisDokumen::cari($kw, $hanyaAktif);
    }

    public function validasiFieldWajib(array $data): array
    {
        $errors = [];
        $wajibTeks = [
            'kode'         => 'Kode jenis dokumen wajib diisi',
            'nama'         => 'Nama dokumen wajib diisi',
            'deskripsi'    => 'Deskripsi wajib diisi',
            'formatBerkas' => 'Format berkas wajib diisi',
        ];
        foreach ($wajibTeks as $field => $msg) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                $errors[$field] = $msg;
            }
        }
        if (!isset($data['daftarSyarat']) || !is_array($data['daftarSyarat']) ||
            count(array_filter($data['daftarSyarat'], fn($x) => is_string($x) && trim($x) !== '')) === 0) {
            $errors['daftarSyarat'] = 'Daftar syarat wajib diisi minimal 1 item';
        }
        if (!isset($data['lampiranWajib']) || !is_array($data['lampiranWajib']) ||
            count(array_filter($data['lampiranWajib'], fn($x) => is_string($x) && trim($x) !== '')) === 0) {
            $errors['lampiranWajib'] = 'Lampiran wajib harus diisi minimal 1 item';
        }
        $format = strtoupper(str_replace(' ', '', (string) ($data['formatBerkas'] ?? '')));
        if (!preg_match('/^(PDF|JPG|JPEG|PNG)(,(PDF|JPG|JPEG|PNG))*$/', $format)) {
            $errors['formatBerkas'] = 'Format yang didukung: PDF, JPG, JPEG, PNG';
        }
        if (mb_strlen(trim((string) ($data['kode'] ?? ''))) > 20 ||
            mb_strlen(trim((string) ($data['nama'] ?? ''))) > 100 ||
            mb_strlen(trim((string) ($data['deskripsi'] ?? ''))) > 500) {
            $errors['panjang'] = 'Kode, nama, atau deskripsi melebihi panjang yang diizinkan';
        }
        $kategori = $data['kategoriPemohon'] ?? '';
        if (!in_array($kategori, ['Perorangan', 'Ormawa'], true)) {
            $errors['kategoriPemohon'] = 'Kategori pemohon harus Perorangan atau Ormawa';
        }
        $ukuran = filter_var($data['ukuranMaks'] ?? null, FILTER_VALIDATE_INT);
        if ($ukuran === false || $ukuran <= 0) {
            $errors['ukuranMaks'] = 'Ukuran maksimal harus berupa angka positif';
        }
        $estimasi = filter_var($data['estimasiWaktu'] ?? null, FILTER_VALIDATE_INT);
        if ($estimasi === false || $estimasi <= 0) {
            $errors['estimasiWaktu'] = 'Estimasi waktu harus berupa angka positif';
        }
        return $errors;
    }

    public function simpanJenisDokumen(string $idStaf, array $data): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        $errors = $this->validasiFieldWajib($data);
        if (!empty($errors)) {
            return ['berhasil' => false, 'pesan' => implode('. ', $errors), 'errors' => $errors];
        }
        if (!JenisDokumen::cekKodeUnik((string) $data['kode'])) {
            return ['berhasil' => false, 'pesan' => 'Kode jenis dokumen sudah digunakan'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $idBaru = JenisDokumen::simpan($data);
            $pdo->commit();
            return [
                'berhasil'       => true,
                'idJenisDokumen' => $idBaru,
                'pesan'          => "Jenis dokumen berhasil ditambahkan ({$idBaru}).",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menyimpan jenis dokumen: ' . $e->getMessage());
            return ['berhasil' => false, 'pesan' => 'Data gagal disimpan. Silakan periksa isian atau kode yang sudah digunakan.'];
        }
    }

    public function validasiDataPerubahan(array $dataBaru): array
    {
        $dataUntukCek = array_merge($dataBaru, ['kode' => 'LOCKED']);
        $errors = $this->validasiFieldWajib($dataUntukCek);
        unset($errors['kode']);
        return $errors;
    }

    public function ubahJenisDokumen(string $idJenis, array $dataBaru, string $idStaf): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }
        $errors = $this->validasiDataPerubahan($dataBaru);
        if (!empty($errors)) {
            return ['berhasil' => false, 'pesan' => implode('. ', $errors), 'errors' => $errors];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            // Kunci baris JenisDokumen di dalam transaksi agar bebas lost update
            $dataLama = JenisDokumen::getById($idJenis, true);
            if ($dataLama === null) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Jenis dokumen tidak ditemukan'];
            }

            if (!array_key_exists('statusAktif', $dataBaru)) {
                $dataBaru['statusAktif'] = $dataLama['statusAktif'] ? 1 : 0;
            }

            $perubahan = $this->deteksiPerubahan($dataLama, $dataBaru);
            if (empty($perubahan)) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Tidak ada perubahan data yang disimpan'];
            }

            JenisDokumen::ubah($idJenis, $dataBaru);
            LogPerubahan::catatLog($idJenis, $idStaf, implode('; ', $perubahan));
            $pdo->commit();

            return [
                'berhasil' => true,
                'pesan'    => 'Perubahan jenis dokumen berhasil disimpan.',
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal mengubah jenis dokumen: ' . $e->getMessage());
            return ['berhasil' => false, 'pesan' => 'Perubahan gagal disimpan. Silakan coba kembali.'];
        }
    }

    public function nonaktifkanJenisDokumen(string $idJenis, string $idStaf): array
    {
        if (!StafKemahasiswaan::memilikiAkses($idStaf)) {
            return ['berhasil' => false, 'pesan' => 'Akses ditolak'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $dokumen = JenisDokumen::getById($idJenis, true);
            if ($dokumen === null) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Jenis dokumen tidak ditemukan'];
            }
            if (!$dokumen['statusAktif']) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Jenis dokumen sudah nonaktif'];
            }

            JenisDokumen::setStatusAktif($idJenis, false);
            LogPerubahan::catatLog($idJenis, $idStaf, 'statusAktif: TRUE -> FALSE');
            $pdo->commit();

            return [
                'berhasil' => true,
                'pesan'    => 'Jenis dokumen berhasil dinonaktifkan.',
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['berhasil' => false, 'pesan' => 'Gagal menonaktifkan dokumen'];
        }
    }

    private function deteksiPerubahan(array $lama, array $baru): array
    {
        $diff = [];
        $scalarFields = ['nama', 'deskripsi', 'kategoriPemohon', 'formatBerkas'];
        foreach ($scalarFields as $f) {
            if (trim((string) $lama[$f]) !== trim((string) $baru[$f])) {
                $diff[] = "{$f}: {$lama[$f]} -> {$baru[$f]}";
            }
        }
        if ((int) $lama['ukuranMaks'] !== (int) $baru['ukuranMaks']) {
            $diff[] = "ukuranMaks: {$lama['ukuranMaks']} -> {$baru['ukuranMaks']}";
        }
        if ((int) $lama['estimasiWaktu'] !== (int) $baru['estimasiWaktu']) {
            $diff[] = "estimasiWaktu: {$lama['estimasiWaktu']} -> {$baru['estimasiWaktu']}";
        }
        if ($lama['daftarSyarat'] !== array_values($baru['daftarSyarat'])) {
            $diff[] = 'daftarSyarat diperbarui';
        }
        if ($lama['lampiranWajib'] !== array_values($baru['lampiranWajib'])) {
            $diff[] = 'lampiranWajib diperbarui';
        }
        $appBaru = !empty($baru['butuhApproval']);
        if ($lama['butuhApproval'] !== $appBaru) {
            $diff[] = 'butuhApproval: ' . ($lama['butuhApproval'] ? 'TRUE' : 'FALSE')
                    . ' -> ' . ($appBaru ? 'TRUE' : 'FALSE');
        }
        $aktBaru = !empty($baru['statusAktif']);
        if ($lama['statusAktif'] !== $aktBaru) {
            $diff[] = 'statusAktif: ' . ($lama['statusAktif'] ? 'TRUE' : 'FALSE')
                    . ' -> ' . ($aktBaru ? 'TRUE' : 'FALSE');
        }
        return $diff;
    }
}
