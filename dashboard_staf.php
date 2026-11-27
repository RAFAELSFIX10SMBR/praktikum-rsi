<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Staf Kemahasiswaan');
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    (new SLAController())->hitungDanTandai(new DateTimeImmutable('now'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_sla'])) {
    define('INTERNAL_SCHEDULER', true);
    $hasil = (new SLAController())->jalankanPengecekanSLA();
    setFlash('success', "Penanda SLA diperbarui: {$hasil['diperiksa']} pengajuan diperiksa, {$hasil['diperbarui']} berubah.");
    header('Location: dashboard_staf.php');
    exit;
}

$resDaftar = (new PengajuanStafController())->tampilkanSemuaPengajuan($user['idStaf']);
if (!$resDaftar['berhasil']) { http_response_code(403); exit('Akses ditolak'); }
$semua = $resDaftar['daftarHasil'];
$hitung = fn (string $st) => count(array_filter($semua, fn ($p) => $p['status'] === $st));
$aktif = array_values(array_filter($semua, fn ($p) => in_array($p['status'], ['Menunggu Verifikasi', 'Diverifikasi', 'Menunggu Approval', 'Disetujui'], true)));
usort($aktif, fn ($a, $b) => strcmp((string) $a['deadlineSLA'], (string) $b['deadlineSLA']));
$perhatian = count(array_filter($aktif, fn ($p) => infoSla($p)[1] !== 'b-ok'));

$pageTitle = 'Dashboard Staf - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Dashboard staf</h1>
    <p class="muted lead">Ringkasan antrean dan pemantauan batas layanan (SLA).</p>
  </div>
  <form method="POST">
          <?= csrfField() ?>
    <button type="submit" name="run_sla" value="1" class="btn sec"><?= ico('clock', 16) ?> Perbarui penanda SLA</button>
  </form>
</div>

<div class="stats stats-expanded">
  <div class="card stat"><span class="small muted">Menunggu verifikasi</span><span class="stat-n"><?= $hitung('Menunggu Verifikasi') ?></span></div>
  <div class="card stat"><span class="small muted">Menunggu approval</span><span class="stat-n"><?= $hitung('Menunggu Approval') ?></span></div>
  <div class="card stat"><span class="small muted">Mendekati atau melewati SLA</span><span class="stat-n <?= $perhatian ? 'err' : '' ?>"><?= $perhatian ?></span></div>
  <div class="card stat"><span class="small muted">Selesai</span><span class="stat-n"><?= $hitung('Selesai') ?></span></div>
  <a class="card stat stat-link" href="verifikasi_pengajuan.php?status=Dibatalkan"><span class="small muted">Dibatalkan mahasiswa</span><span class="stat-n"><?= $hitung('Dibatalkan') ?></span></a>
</div>

<section class="card" style="padding:0">
  <div class="card-head" style="padding:var(--sp-4) var(--sp-5);margin:0;border-bottom:1px solid var(--line)">
    <div><h2>Pemantauan SLA</h2><div class="muted small">Pengajuan aktif, diurutkan dari batas layanan terdekat.</div></div>
    <a class="btn sm sec" href="verifikasi_pengajuan.php">Semua pengajuan</a>
  </div>
  <?php if (empty($aktif)): ?>
    <div class="empty">
      <div class="empty-ico"><?= ico('check', 24) ?></div>
      <h2>Tidak ada antrean</h2>
      <p class="muted">Semua pengajuan sudah diproses.</p>
    </div>
  <?php else: ?>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>ID pengajuan</th><th>Mahasiswa</th><th>Jenis dokumen</th><th>Status</th><th>Batas layanan</th><th>SLA</th><th class="act"></th></tr></thead>
        <tbody>
          <?php foreach ($aktif as $p): ?>
            <?php [$labelSla, $kelasSla] = infoSla($p); ?>
            <tr class="<?= $kelasSla === 'b-ok' ? '' : 'warn' ?>">
              <td class="id"><?= e($p['idPengajuan']) ?></td>
              <td><?= e($p['namaMahasiswa']) ?><div class="muted small"><?= e($p['nim']) ?></div></td>
              <td><?= e($p['namaJenisDokumen']) ?></td>
              <td><?= badgeStatus($p['status']) ?></td>
              <td class="num"><?= e(tgl($p['deadlineSLA'], true)) ?></td>
              <td><span class="badge <?= $kelasSla ?>"><?= e($labelSla) ?></span></td>
              <td class="act">
                <?php if ($p['status'] === 'Menunggu Verifikasi'): ?>
                  <a class="btn sm" href="detail_verifikasi.php?id=<?= urlencode($p['idPengajuan']) ?>">Periksa</a>
                <?php else: ?>
                  <a class="btn sm sec" href="detail_verifikasi.php?id=<?= urlencode($p['idPengajuan']) ?>">Detail</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
