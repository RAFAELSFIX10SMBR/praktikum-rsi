<?php
declare(strict_types=1);

class AuthController
{
    public function login(string $nim, string $password): array
    {
        if (trim($nim) === '' || $password === '') {
            return ['berhasil' => false, 'pesan' => 'NIM dan kata sandi wajib diisi'];
        }
        $mhs = Mahasiswa::findByNim($nim);
        if ($mhs === null || !password_verify($password, $mhs['password'])) {
            return ['berhasil' => false, 'pesan' => 'NIM atau kata sandi tidak sesuai'];
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'peran' => 'Mahasiswa',
            'nim'   => $mhs['nim'],
            'nama'  => $mhs['nama'],
        ];
        return ['berhasil' => true, 'redirect' => 'beranda.php'];
    }

    public function loginStaf(string $nip, string $password): array
    {
        if (trim($nip) === '' || $password === '') {
            return ['berhasil' => false, 'pesan' => 'NIP dan kata sandi wajib diisi'];
        }
        $staf = StafKemahasiswaan::findByNip($nip);
        if ($staf === null || !password_verify($password, $staf['password'])) {
            return ['berhasil' => false, 'pesan' => 'NIP atau kata sandi tidak sesuai'];
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'peran'  => $staf['peran'],
            'idStaf' => $staf['idStaf'],
            'nip'    => $staf['nip'],
            'nama'   => $staf['nama'],
        ];
        return ['berhasil' => true, 'redirect' => 'verifikasi_pengajuan.php'];
    }

    public function loginPejabat(string $nip, string $password): array
    {
        if (trim($nip) === '' || $password === '') {
            return ['berhasil' => false, 'pesan' => 'NIP dan kata sandi wajib diisi'];
        }
        $pejabat = Pejabat::findByNip($nip);
        if ($pejabat === null || !password_verify($password, $pejabat['password'])) {
            return ['berhasil' => false, 'pesan' => 'NIP atau kata sandi tidak sesuai'];
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'peran'     => $pejabat['peran'],
            'idPejabat' => $pejabat['idPejabat'],
            'nip'       => $pejabat['nip'],
            'nama'      => $pejabat['nama'],
        ];
        return ['berhasil' => true, 'redirect' => 'persetujuan_dokumen.php'];
    }
}
