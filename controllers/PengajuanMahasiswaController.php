<?php
declare(strict_types=1);

class PengajuanMahasiswaController
{
    private string $uploadBaseDir;

    public function __construct(string $uploadBaseDir = __DIR__ . '/../uploads')
    {
        $this->uploadBaseDir = rtrim($uploadBaseDir, '/\\');
    }

    /**
     * Memetakan $_FILES['berkas'][i] + $_POST['jenis_berkas'][i] ke associative array nama lampiran
     */
    public static function mapUploadedFiles(array $filesInput, array $postInput): array
    {
        $mapped = [];
        if (
            !isset($filesInput['berkas']['name']) ||
            !is_array($filesInput['berkas']['name']) ||
            !isset($postInput['jenis_berkas']) ||
            !is_array($postInput['jenis_berkas'])
        ) {
            return $mapped;
        }

        foreach ($postInput['jenis_berkas'] as $idx => $jenisNama) {
            $label = trim((string) $jenisNama);
            if ($label === '' || !isset($filesInput['berkas']['name'][$idx])) {
                continue;
            }
            $mapped[$label] = [
                'name'     => $filesInput['berkas']['name'][$idx],
                'type'     => $filesInput['berkas']['type'][$idx] ?? '',
                'tmp_name' => $filesInput['berkas']['tmp_name'][$idx] ?? '',
                'error'    => $filesInput['berkas']['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $filesInput['berkas']['size'][$idx] ?? 0,
            ];
        }
        return $mapped;
    }

    public function bukaFormPengajuan(?string $idJenis = null): array
    {
        $daftarAktif = JenisDokumen::getAktif();
        if (empty($daftarAktif)) {
            return [
                'daftarJenis' => [],
                'terpilih'    => null,
                'pesan'       => 'Belum ada jenis dokumen yang tersedia',
            ];
        }
        $terpilih = null;
        if ($idJenis !== null && trim($idJenis) !== '') {
            $ditemukan = array_filter(
                $daftarAktif,
                fn(array $j): bool => $j['idJenisDokumen'] === $idJenis
            );
            if (!empty($ditemukan)) {
                $terpilih = array_values($ditemukan)[0];
            }
        }
        return [
            'daftarJenis' => $daftarAktif,
            'terpilih'    => $terpilih,
        ];
    }

    public function cekPengajuanAktif(string $nim, string $idJenis): bool
    {
        return Pengajuan::countAktif($nim, $idJenis) > 0;
    }

    public function validasiPengajuan(array $dataPengajuan, array $daftarLampiran, array $jenisDokumen): array
    {
        $errors = [];
        $keperluan = trim((string) ($dataPengajuan['keperluan'] ?? ''));
        if ($keperluan === '' || mb_strlen($keperluan) > 255) {
            $errors['keperluan'] = 'Keperluan wajib diisi dan maksimal 255 karakter';
        }
        $tanggalInput = (string) ($dataPengajuan['tanggalKebutuhan'] ?? '');
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalInput, new DateTimeZone('Asia/Jakarta'));
        if (!$tanggal || $tanggal->format('Y-m-d') !== $tanggalInput) {
            $errors['tanggalKebutuhan'] = 'Tanggal kebutuhan tidak valid';
        } elseif ($tanggalInput < (new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d')) {
            $errors['tanggalKebutuhan'] = 'Tanggal kebutuhan tidak boleh kurang dari hari ini';
        }
        if (!in_array(($dataPengajuan['tingkatUrgensi'] ?? 'Normal'), ['Normal', 'Mendesak'], true)) {
            $errors['tingkatUrgensi'] = 'Tingkat urgensi tidak valid';
        }

        if (!in_array($dataPengajuan['metodePenerimaan'] ?? null, ['Digital', 'Fisik'], true)) {
            $errors['metodePenerimaan'] = 'Pilih metode penerimaan Digital atau Fisik';
        }

        // Meskipun staf mengatur format, jangan pernah mengizinkan berkas eksekusi.
        $mimeByExtension = [
            'PDF' => ['application/pdf'],
            'JPG' => ['image/jpeg'],
            'JPEG' => ['image/jpeg'],
            'PNG' => ['image/png'],
        ];
        $allowedFormats = array_map(
            fn(string $f): string => strtoupper(trim($f)),
            explode(',', (string) $jenisDokumen['formatBerkas'])
        );
        $maxKB = ((int) $jenisDokumen['ukuranMaks']) * 1024;

        foreach ($jenisDokumen['lampiranWajib'] as $itemWajib) {
            if (
                !isset($daftarLampiran[$itemWajib]) ||
                ($daftarLampiran[$itemWajib]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
                empty($daftarLampiran[$itemWajib]['tmp_name'])
            ) {
                $errors["lampiran_{$itemWajib}"] = "Lampiran '{$itemWajib}' wajib diunggah";
                continue;
            }
            $file = $daftarLampiran[$itemWajib];
            $ext = strtoupper(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            $sizeKB = (int) ceil(((int) $file['size']) / 1024);

            $errBerkas = [];
            if (!in_array($ext, $allowedFormats, true) || !isset($mimeByExtension[$ext])) {
                $errBerkas[] = "Format berkas '{$itemWajib}' tidak diizinkan (wajib: {$jenisDokumen['formatBerkas']})";
            }
            if ($sizeKB <= 0 || $sizeKB > $maxKB) {
                $errBerkas[] = "Ukuran berkas '{$itemWajib}' tidak sesuai batas {$jenisDokumen['ukuranMaks']} MB";
            }
            // Wajib berkas yang benar-benar diunggah via HTTP, bukan path lokal buatan.
            if (!is_uploaded_file((string) $file['tmp_name'])) {
                $errBerkas[] = "Upload berkas '{$itemWajib}' tidak valid";
            } elseif (isset($mimeByExtension[$ext])) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file((string) $file['tmp_name']);
                if (!in_array($mime, $mimeByExtension[$ext], true)) {
                    $errBerkas[] = "Isi berkas '{$itemWajib}' tidak sesuai dengan ekstensi";
                }
            }
            if (!empty($errBerkas)) {
                $errors["lampiran_{$itemWajib}"] = implode(' · ', $errBerkas);
            }
        }
        return $errors;
    }

    public function submitPengajuan(string $nim, array $dataPengajuan, array $daftarLampiran): array
    {
        $idJenis = (string) ($dataPengajuan['idJenisDokumen'] ?? '');
        $jenis = JenisDokumen::getById($idJenis);
        if ($jenis === null || !$jenis['statusAktif']) {
            return ['berhasil' => false, 'pesan' => 'Jenis dokumen tidak tersedia atau sudah nonaktif'];
        }

        $errors = $this->validasiPengajuan($dataPengajuan, $daftarLampiran, $jenis);
        if (!empty($errors)) {
            return ['berhasil' => false, 'pesan' => implode('. ', $errors), 'errors' => $errors];
        }

        // Snapshot syarat, lampiran wajib, butuhApproval & estimasiWaktu
        $syaratSalinan = json_encode([
            'syarat'        => $jenis['daftarSyarat'],
            'lampiran'      => $jenis['lampiranWajib'],
            'butuhApproval' => (bool) $jenis['butuhApproval'],
            'estimasiWaktu' => (int) $jenis['estimasiWaktu'],
        ], JSON_UNESCAPED_UNICODE);

        $tz = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $tz);
        $tanggalMasuk = $now->format('Y-m-d H:i:s');
        // SLA global sesuai SR-40: 3 hari kerja. Estimasi jenis dokumen tetap ditampilkan di katalog.
        $deadlineSLA = KalenderKerja::tambahHariKerja($now, 3)
            ->format('Y-m-d H:i:s');

        $pdo = Database::getConnection();
        $savedFiles = [];
        $pdo->beginTransaction();
        try {
            // Kunci baris Mahasiswa terlebih dahulu untuk mencegah race condition double submit
            $stmtLock = $pdo->prepare('SELECT nim FROM Mahasiswa WHERE nim = :nim FOR UPDATE');
            $stmtLock->execute([':nim' => $nim]);
            if (!$stmtLock->fetch()) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Data mahasiswa tidak ditemukan'];
            }

            if ($this->cekPengajuanAktif($nim, $idJenis)) {
                $pdo->rollBack();
                return [
                    'berhasil' => false,
                    'pesan'    => 'Anda masih memiliki pengajuan aktif untuk jenis dokumen ini.',
                ];
            }

            $idPengajuan = Pengajuan::simpan([
                'nim'              => $nim,
                'idJenisDokumen'   => $idJenis,
                'keperluan'        => $dataPengajuan['keperluan'],
                'tanggalKebutuhan' => $dataPengajuan['tanggalKebutuhan'],
                'syaratSalinan'    => $syaratSalinan,
                'metodePenerimaan' => $dataPengajuan['metodePenerimaan'],
                'status'           => 'Menunggu Verifikasi',
                'tingkatUrgensi'   => $dataPengajuan['tingkatUrgensi'] ?? 'Normal',
                'tanggalMasuk'     => $tanggalMasuk,
                'deadlineSLA'      => $deadlineSLA,
            ]);

            $subDir = date('ym') . '/' . $idPengajuan;
            $targetDir = $this->uploadBaseDir . '/' . $subDir;
            if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
                throw new RuntimeException('Folder upload tidak dapat dibuat');
            }

            foreach ($jenis['lampiranWajib'] as $idx => $itemWajib) {
                $file = $daftarLampiran[$itemWajib];
                $origName = basename((string) $file['name']);
                $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                // Beri awalan indeks unik agar berkas bernama sama (mis. scan.pdf) tidak saling menimpa
                $safeName = ($idx + 1) . '_' . $cleanName;
                $ext = strtoupper(pathinfo($safeName, PATHINFO_EXTENSION));
                $sizeKB = max(1, (int) ceil(((int) $file['size']) / 1024));

                $destFull = $targetDir . '/' . $safeName;
                $relPath  = 'uploads/' . $subDir . '/' . $safeName;

                if (!move_uploaded_file((string) $file['tmp_name'], $destFull)) {
                    throw new RuntimeException("Gagal menyimpan berkas {$safeName}");
                }
                $savedFiles[] = $destFull;

                Lampiran::simpan($idPengajuan, $itemWajib, $safeName, $ext, $sizeKB, $relPath);
            }

            HistoriStatus::addLog($idPengajuan, 'Menunggu Verifikasi', null, null, null);
            $pdo->commit();

            return [
                'berhasil'      => true,
                'idPengajuan'   => $idPengajuan,
                'estimasiWaktu' => (int) $jenis['estimasiWaktu'],
                'pesan'         => "Pengajuan berhasil dikirim dengan ID {$idPengajuan}.",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($savedFiles as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            error_log('Gagal membuat pengajuan: ' . $e->getMessage());
            return ['berhasil' => false, 'pesan' => 'Pengajuan gagal dikirim. Periksa kembali data atau hubungi staf.'];
        }
    }

    public function batalkanPengajuan(string $idPengajuan, string $nim): array
    {
        $pengajuan = Pengajuan::findById($idPengajuan);
        if ($pengajuan === null || $pengajuan['nim'] !== $nim) {
            return ['berhasil' => false, 'pesan' => 'Pengajuan tidak ditemukan'];
        }
        if ($pengajuan['status'] !== 'Menunggu Verifikasi') {
            return ['berhasil' => false, 'pesan' => 'Pengajuan sudah diproses dan tidak dapat dibatalkan'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $affected = Pengajuan::updateStatusBatal($idPengajuan);
            if ($affected === 0) {
                $pdo->rollBack();
                return ['berhasil' => false, 'pesan' => 'Pengajuan sudah diproses dan tidak dapat dibatalkan'];
            }
            HistoriStatus::addLog($idPengajuan, 'Dibatalkan', null, null, null);
            $pdo->commit();

            return [
                'berhasil' => true,
                'pesan'    => "Pengajuan {$idPengajuan} berhasil dibatalkan.",
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['berhasil' => false, 'pesan' => 'Pengajuan gagal dibatalkan'];
        }
    }
}
