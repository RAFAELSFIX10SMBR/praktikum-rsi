<?php
$currentUser = $_SESSION['user'] ?? null;
$currentPage = basename($_SERVER['PHP_SELF']);
$peran = $currentUser['peran'] ?? '';
$unreadNotif = 0;
if ($peran === 'Mahasiswa') {
    $unreadNotif = (new NotifikasiController())->getBadgeUnreadCount($currentUser['nim']);
}
$flash = getFlash();
$menu = match ($peran) {
    'Mahasiswa' => [
        ['beranda.php', 'Beranda', ['beranda.php']],
        ['katalog_dokumen.php', 'Katalog dokumen', ['katalog_dokumen.php', 'ajukan_dokumen.php']],
        ['riwayat_pengajuan.php', 'Riwayat pengajuan', ['riwayat_pengajuan.php']],
    ],
    'Staf Kemahasiswaan' => [
        ['dashboard_staf.php', 'Dashboard', ['dashboard_staf.php']],
        ['verifikasi_pengajuan.php', 'Daftar pengajuan', ['verifikasi_pengajuan.php', 'detail_verifikasi.php']],
        ['master_jenis_dokumen.php', 'Jenis dokumen', ['master_jenis_dokumen.php']],
    ],
    'Pejabat' => [
        ['persetujuan_dokumen.php', 'Persetujuan dokumen', ['persetujuan_dokumen.php']],
    ],
    default => [],
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Layanan Kemahasiswaan FILKOM UB') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="assets/style.css?v=5">
  <script src="assets/app.js?v=5" defer></script>
</head>
<body>
<a class="skip" href="#isi">Lewati ke konten</a>
<?php if ($currentUser): ?>
<nav class="nav" aria-label="Navigasi utama">
  <a class="brand" href="index.php"><img class="brand-logo" src="assets/logo-kemahasiswaan-filkom.svg" alt="" aria-hidden="true">Layanan Kemahasiswaan FILKOM</a>
  <?php foreach ($menu as [$href, $label, $aktifDi]): ?>
    <a href="<?= e($href) ?>" class="<?= in_array($currentPage, $aktifDi, true) ? 'on' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
  <div class="nav-actions">
  <?php if ($peran === 'Mahasiswa'): ?>
    <a data-notif-open aria-haspopup="dialog" class="bell <?= $currentPage === 'notifikasi.php' ? 'on' : '' ?>" id="notif-bell" aria-expanded="false" href="notifikasi.php" aria-label="Notifikasi, <?= $unreadNotif ?> belum dibaca">
      <?= ico('bell', 16) ?><b <?= $unreadNotif === 0 ? 'hidden' : '' ?>><?= $unreadNotif ?></b>
    </a>
  <?php endif; ?>
  <div class="user">
    <span class="avatar"><?= e(inisial($currentUser['nama'])) ?></span>
    <div><?= e($currentUser['nama']) ?><small><?= e($peran) ?></small></div>
  </div>
  <a class="out" href="logout.php">Keluar</a>
  </div>
</nav>
<?php endif; ?>
<main class="page" id="isi">
<?php if ($flash): ?>
  <?php $tipe = $flash['type'] === 'success' ? 'ok' : ($flash['type'] === 'warning' ? 'warn' : 'err'); ?>
  <div class="alert a-<?= $tipe ?>" role="status">
    <?= ico($tipe === 'ok' ? 'check' : 'alert') ?>
    <div><?= e($flash['message']) ?></div>
  </div>
<?php endif; ?>
