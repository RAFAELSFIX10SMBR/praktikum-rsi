<?php
require_once __DIR__ . '/config/init.php';

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$peran = $_SESSION['user']['peran'] ?? '';
$tujuan = match ($peran) {
    'Mahasiswa'          => 'beranda.php',
    'Staf Kemahasiswaan' => 'dashboard_staf.php',
    'Pejabat'            => 'persetujuan_dokumen.php',
    default              => 'login.php',
};
header('Location: ' . $tujuan);
exit;
