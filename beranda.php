<?php
require_once __DIR__ . '/config/init.php';
$user = requireRole('Mahasiswa');

$riwayat = (new RiwayatPengajuanController())->getDaftarRiwayat($user['nim']);
$diproses = count(array_filter($riwayat, fn ($r) => in_array($r['status'], ['Menunggu Verifikasi', 'Diverifikasi', 'Menunggu Approval', 'Disetujui'], true)));
$selesai = count(array_filter($riwayat, fn ($r) => $r['status'] === 'Selesai'));

$ditolak = count(array_filter($riwayat, fn ($r) => $r['status'] === 'Ditolak'));
$dibatalkan = count(array_filter($riwayat, fn ($r) => $r['status'] === 'Dibatalkan'));

$pageTitle = 'Beranda - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Halo, <?= e(namaDepan($user['nama'])) ?></h1>
    <p class="muted lead">
      Pantau perkembangan pengajuan dokumenmu.
    </p>
  </div>
  <a class="btn" href="katalog_dokumen.php"><?= ico('plus', 16) ?> Ajukan dokumen</a>
</div>

<div class="stats student-stats">
  <a class="card stat stat-link stat-total" href="riwayat_pengajuan.php"><span class="stat-icon"><?= ico('file', 20) ?></span><span class="small muted">Total pengajuan</span><span class="stat-n"><?= count($riwayat) ?></span><span class="small muted">Seluruh status</span></a>
  <a class="card stat stat-link stat-process" href="riwayat_pengajuan.php?ringkasan=proses"><span class="stat-icon"><?= ico('clock', 20) ?></span><span class="small muted">Sedang diproses</span><span class="stat-n"><?= $diproses ?></span><span class="small muted">Verifikasi hingga penerbitan</span></a>
  <a class="card stat stat-link stat-done" href="riwayat_pengajuan.php?ringkasan=selesai"><span class="stat-icon"><?= ico('check', 20) ?></span><span class="small muted">Selesai</span><span class="stat-n"><?= $selesai ?></span><span class="small muted">Dokumen telah diterbitkan</span></a>
  <a class="card stat stat-link stat-closed" href="riwayat_pengajuan.php?ringkasan=berhenti"><span class="stat-icon"><?= ico('file-x', 20) ?></span><span class="small muted">Tidak dilanjutkan</span><span class="stat-n"><?= $ditolak + $dibatalkan ?></span><span class="small muted"><?= $ditolak ?> ditolak &middot; <?= $dibatalkan ?> dibatalkan</span></a>
</div>

<section class="card">
  <div class="card-head"><h2>Pengajuan terbaru</h2><a class="btn sm sec" href="riwayat_pengajuan.php">Semua riwayat</a></div>
  <?php if (!$riwayat): ?><p class="muted">Belum ada pengajuan.</p><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>ID</th><th>Jenis dokumen</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach (array_slice($riwayat, 0, 5) as $r): ?>
  <tr><td><?= e($r['idPengajuan']) ?></td><td><?= e($r['namaJenisDokumen']) ?></td><td><?= badgeStatus($r['status']) ?></td><td><a class="btn sm sec" href="riwayat_pengajuan.php?id=<?= urlencode($r['idPengajuan']) ?>#detail">Detail</a></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
