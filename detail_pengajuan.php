<?php
require_once __DIR__ . '/config/init.php';
$role = $_SESSION['user']['peran'] ?? '';
$target = match ($role) {
    'Staf Kemahasiswaan' => 'detail_verifikasi.php',
    'Mahasiswa' => 'riwayat_pengajuan.php',
    'Pejabat' => 'persetujuan_dokumen.php',
    default => 'login.php',
};
header('Location: ' . $target . '?id=' . urlencode((string) ($_GET['id'] ?? '')));
exit;
