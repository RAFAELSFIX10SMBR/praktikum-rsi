<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Pejabat');

$ctrl = new ApprovalController();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['keputusan'])) {
    $res = $ctrl->submitApproval(
        (string) $_POST['idPengajuan'],
        (string) $_POST['keputusan'],
        $_POST['alasan'] ?? null,
        $user['idPejabat']
    );
    setFlash($res['berhasil'] ? 'success' : 'error', $res['pesan']);
    header('Location: persetujuan_dokumen.php');
    exit;
}

$dataRes = $ctrl->getPengajuanMenungguApproval($user['idPejabat']);
$daftar = $dataRes['daftar'] ?? [];

$idDipilih = (string) ($_GET['id'] ?? ($daftar[0]['idPengajuan'] ?? ''));
$dipilih = null;
foreach ($daftar as $row) {
    if ($row['idPengajuan'] === $idDipilih) {
        $dipilih = $row;
    }
}
$lampiran = $dipilih ? Lampiran::getByPengajuan($dipilih['idPengajuan']) : [];
$catatanStaf = '';
if ($dipilih) {
    foreach (HistoriStatus::findByPengajuanId($dipilih['idPengajuan']) as $h) {
        if ($h['status'] === 'Menunggu Approval' && !empty($h['alasan'])) {
            $catatanStaf = $h['alasan'];
        }
    }
}

$pageTitle = 'Persetujuan Dokumen - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Persetujuan dokumen</h1>
    <p class="muted lead">Periksa pengajuan yang sudah diverifikasi staf, lalu beri keputusan.</p>
  </div>
</div>

<?php if (empty($daftar)): ?>
  <div class="card empty">
    <div class="empty-ico"><?= ico('check', 24) ?></div>
    <h2>Tidak ada pengajuan menunggu</h2>
    <p class="muted">Pengajuan yang diteruskan staf akan muncul di sini.</p>
  </div>
<?php else: ?>
  <div class="cols cols-wide" style="grid-template-columns:1fr 1.25fr">
    <section class="card" style="padding:0">
      <div class="card-head" style="padding:var(--sp-4) var(--sp-5);margin:0;border-bottom:1px solid var(--line)">
        <h2>Menunggu approval</h2><span class="pill-n"><?= count($daftar) ?></span>
      </div>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead><tr><th>ID pengajuan</th><th>Pemohon</th><th>Jenis dokumen</th></tr></thead>
          <tbody>
            <?php foreach ($daftar as $row): ?>
              <tr class="link <?= $row['idPengajuan'] === $idDipilih ? 'sel' : '' ?>" data-href="persetujuan_dokumen.php?id=<?= urlencode($row['idPengajuan']) ?>">
                <td class="id"><a href="persetujuan_dokumen.php?id=<?= urlencode($row['idPengajuan']) ?>" style="text-decoration:none"><?= e($row['idPengajuan']) ?></a>
                  <?php if ($row['tingkatUrgensi'] === 'Mendesak'): ?><div><span class="badge b-err">Mendesak</span></div><?php endif; ?></td>
                <td><?= e($row['namaMahasiswa']) ?><div class="muted small"><?= e($row['nim']) ?></div></td>
                <td><?= e($row['namaJenisDokumen']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <?php if ($dipilih): ?>
      <section class="card">
        <div class="card-head"><h2>Pengajuan <?= e($dipilih['idPengajuan']) ?></h2><?= badgeStatus($dipilih['status']) ?></div>
        <dl class="kv kv-sm">
          <dt>Pemohon</dt><dd><?= e($dipilih['namaMahasiswa']) ?>, <?= e($dipilih['nim']) ?></dd>
          <dt>Jenis dokumen</dt><dd><?= e($dipilih['namaJenisDokumen']) ?></dd>
          <dt>Keperluan</dt><dd><?= e($dipilih['keperluan']) ?></dd>
          <dt>Tanggal kebutuhan</dt><dd><?= e(tgl($dipilih['tanggalKebutuhan'])) ?></dd>
          <dt>Batas layanan</dt><dd><?= e(tgl($dipilih['deadlineSLA'])) ?></dd>
        </dl>
        <div class="sect">Lampiran</div>
        <div class="chips" style="margin-bottom:var(--sp-5)">
          <?php foreach ($lampiran as $l): ?>
            <a class="chip" href="unduh_lampiran.php?id=<?= urlencode($l['idLampiran']) ?>" target="_blank" rel="noopener"><?= ico('file', 14) ?> <?= e($l['jenisLampiran']) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="note"><b>Catatan verifikasi staf</b>
          <div class="muted"><?= $catatanStaf !== '' ? e($catatanStaf) : 'Tidak ada catatan dari staf.' ?></div></div>

        <form method="POST" data-alasan>
          <?= csrfField() ?>
          <input type="hidden" name="idPengajuan" value="<?= e($dipilih['idPengajuan']) ?>">
          <div class="field">
            <label>Keputusan</label>
            <div class="radios">
              <label class="radio"><input type="radio" name="keputusan" value="Setuju" required> Setuju</label>
              <label class="radio"><input type="radio" name="keputusan" value="Tolak" required> Tolak</label>
            </div>
          </div>
          <div class="field">
            <label for="alasan">Alasan penolakan</label>
            <textarea class="in" name="alasan" id="alasan" maxlength="255" placeholder="Wajib diisi jika memilih Tolak"></textarea>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn">Simpan keputusan</button>
            <a class="btn sec" href="persetujuan_dokumen.php">Batal</a>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
