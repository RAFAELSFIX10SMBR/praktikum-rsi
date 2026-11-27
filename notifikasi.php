<?php
require_once __DIR__ . '/config/init.php';
$user = requireRole('Mahasiswa');
$notifCtrl = new NotifikasiController();
if (($_GET['popup'] ?? '') === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        requireCsrf();
        $id = $_POST['notif'] ?? '';
        if (!is_string($id) || $id === '') { http_response_code(400); echo json_encode(['error'=>'Notifikasi tidak valid']); exit; }
        $notifCtrl->readNotifikasi($id, $user['nim']);
    }
    $daftar = $notifCtrl->getDaftarNotifikasi($user['nim']);
    $items = array_map(static fn(array $n): array => [
        'id' => $n['idNotifikasi'], 'pengajuan' => $n['idPengajuan'], 'pesan' => $n['pesan'],
        'waktu' => tgl($n['waktu'], true), 'read' => (bool) $n['isRead'],
    ], $daftar);
    echo json_encode(['items' => $items, 'unread' => count(array_filter($items, static fn(array $n): bool => !$n['read']))], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
    $id = (string) ($_POST['notif'] ?? '');
    $notifCtrl->readNotifikasi($id, $user['nim']);
    header('Location: notifikasi.php?notif=' . urlencode($id));
    exit;
}
if (isset($_GET['badge'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['unread' => $notifCtrl->getBadgeUnreadCount($user['nim'])]);
    exit;
}
$dipilih = (string) ($_GET['notif'] ?? '');

$daftarNotif = $notifCtrl->getDaftarNotifikasi($user['nim']);
$belumDibaca = count(array_filter($daftarNotif, fn ($n) => !$n['isRead']));
$notifAktif = null;
foreach ($daftarNotif as $n) {
    if ($n['idNotifikasi'] === $dipilih) {
        $notifAktif = $n;
    }
}

$pageTitle = 'Notifikasi - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Notifikasi</h1><p class="muted lead">Pemberitahuan perubahan status pengajuan.</p></div></div>
<div class="cols cols-wide" id="notifikasi">
  <section class="card" style="padding:0;overflow:hidden">
    <div class="card-head" style="padding:var(--sp-4) var(--sp-5);margin:0;border-bottom:1px solid var(--line)">
      <h2>Notifikasi</h2>
      <?php if ($belumDibaca): ?><span class="pill-n"><?= $belumDibaca ?> baru</span><?php endif; ?>
    </div>
    <?php if (empty($daftarNotif)): ?>
      <div class="empty">
        <div class="empty-ico"><?= ico('bell', 24) ?></div>
        <h2>Belum ada notifikasi</h2>
        <p class="muted">Kamu akan diberi tahu di sini setiap kali status pengajuanmu berubah.</p>
      </div>
    <?php else: ?>
      <?php foreach ($daftarNotif as $n): ?>
        <form method="POST" action="notifikasi.php" class="notif-row"><?= csrfField() ?><input type="hidden" name="notif" value="<?= e($n['idNotifikasi']) ?>"><button type="submit" class="nitem <?= !$n['isRead'] ? 'unread' : '' ?> <?= $n['idNotifikasi'] === $dipilih ? 'sel' : '' ?>"
           >
          <span class="dot <?= $n['isRead'] ? 'read' : '' ?>"></span>
          <span><span class="nt"><?= e($n['pesan']) ?></span><span class="muted small"><?= e(tgl($n['waktu'], true)) ?></span></span>
        </button></form>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="card">
    <?php if ($notifAktif): ?>
      <h2>Detail notifikasi</h2>
      <p style="margin:var(--sp-2) 0 var(--sp-3)"><?= e($notifAktif['pesan']) ?></p>
      <p class="muted small" style="margin-bottom:var(--sp-5)"><?= e(tgl($notifAktif['waktu'], true)) ?> &middot; <?= $notifAktif['isRead'] ? 'Sudah dibaca' : 'Belum dibaca' ?></p>
      <a class="btn" href="riwayat_pengajuan.php?id=<?= urlencode($notifAktif['idPengajuan']) ?>#detail">Lihat pengajuan</a>
    <?php else: ?>
      <div class="empty">
        <div class="empty-ico"><?= ico('inbox', 24) ?></div>
        <h2>Pilih notifikasi</h2>
        <p class="muted">Isi notifikasi akan tampil di sini dan otomatis ditandai sudah dibaca.</p>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
