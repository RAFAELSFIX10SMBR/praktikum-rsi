<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Mahasiswa');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batal_id'])) {
    $res = (new PengajuanMahasiswaController())->batalkanPengajuan((string) $_POST['batal_id'], $user['nim']);
    setFlash($res['berhasil'] ? 'success' : 'error', $res['pesan']);
    header('Location: riwayat_pengajuan.php');
    exit;
}

$ctrl = new RiwayatPengajuanController();
$daftar = $ctrl->getDaftarRiwayat($user['nim']);

$ringkasan = is_string($_GET['ringkasan'] ?? null) ? $_GET['ringkasan'] : '';
$kelompok = [
    'proses' => ['Menunggu Verifikasi', 'Diverifikasi', 'Menunggu Approval', 'Disetujui'],
    'selesai' => ['Selesai'],
    'berhenti' => ['Ditolak', 'Dibatalkan'],
];
$labelRingkasan = ['proses' => 'Sedang diproses', 'selesai' => 'Selesai', 'berhenti' => 'Tidak dilanjutkan'];
if (!isset($kelompok[$ringkasan])) $ringkasan = '';
if ($ringkasan !== '') {
    $daftar = array_values(array_filter($daftar, fn ($r) => in_array($r['status'], $kelompok[$ringkasan], true)));
}
$filterUrl = $ringkasan !== '' ? '&ringkasan=' . urlencode($ringkasan) : '';

$idDipilih = (string) ($_GET['id'] ?? ($daftar[0]['idPengajuan'] ?? ''));
$detail = $idDipilih !== '' ? $ctrl->getDetailAndHistori($idDipilih, $user['nim']) : null;
if ($detail && !$detail['berhasil']) {
    setFlash('error', $detail['pesan']);
    header('Location: riwayat_pengajuan.php');
    exit;
}

$pageTitle = 'Riwayat Pengajuan - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Riwayat pengajuan</h1>
    <p class="muted lead">Pantau status setiap dokumen yang kamu ajukan.</p>
  </div>
  <a class="btn" href="katalog_dokumen.php"><?= ico('plus', 16) ?> Ajukan dokumen</a>
</div>

<?php if ($ringkasan !== ''): ?>
<div class="card-head"><p class="muted">Filter: <b><?= e($labelRingkasan[$ringkasan]) ?></b> &middot; <?= count($daftar) ?> pengajuan</p><a class="btn sm sec" href="riwayat_pengajuan.php">Semua riwayat</a></div>
<?php endif; ?>
<?php if (empty($daftar)): ?>
  <div class="card empty">
    <div class="empty-ico"><?= ico('file', 24) ?></div>
    <h2><?= $ringkasan !== '' ? 'Tidak ada pengajuan pada kategori ini' : 'Belum ada pengajuan' ?></h2>
    <p class="muted">Pengajuan yang kamu buat akan muncul di sini beserta statusnya.</p>
    <a class="btn" href="katalog_dokumen.php">Lihat katalog dokumen</a>
  </div>
<?php else: ?>
  <form method="POST" id="form-batal" data-confirm="" data-judul="Batalkan pengajuan?" data-tombol="Ya, batalkan" data-bahaya="1">
          <?= csrfField() ?>
    <input type="hidden" name="batal_id" value="">
  </form>

  <section class="card" style="padding:0">
    <div class="tbl-wrap">
      <table class="tbl">
        <thead>
          <tr><th>ID pengajuan</th><th>Jenis dokumen</th><th>Tanggal pengajuan</th><th>Status</th><th class="act"></th></tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $row): ?>
            <tr class="link <?= $row['idPengajuan'] === $idDipilih ? 'sel' : '' ?>" data-href="riwayat_pengajuan.php?id=<?= urlencode($row['idPengajuan']) . e($filterUrl) ?>#detail">
              <td class="id"><?= e($row['idPengajuan']) ?></td>
              <td><?= e($row['namaJenisDokumen']) ?><div class="muted small"><?= ($row['metodePenerimaan'] ?? 'Digital') === 'Fisik' ? 'Fisik + digital' : 'Digital' ?></div></td>
              <td class="num"><?= e(tgl($row['tanggalPengajuan'])) ?></td>
              <td><?= badgeStatus($row['status']) ?></td>
              <td class="act">
                <div class="act-group">
                  <a class="btn sm <?= $row['idPengajuan'] === $idDipilih ? '' : 'sec' ?>" href="riwayat_pengajuan.php?id=<?= urlencode($row['idPengajuan']) . e($filterUrl) ?>#detail">Lihat detail</a>
                  <?php if ($row['status'] === 'Menunggu Verifikasi'): ?>
                    <button type="button" class="btn sm sec danger" data-batal="<?= e($row['idPengajuan']) ?>">Batalkan</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($detail): ?>
    <?php $p = $detail['pengajuan']; $histori = $detail['histori']; $lampiran = $detail['lampiran']; ?>
    <section class="card" id="detail" style="margin-top:var(--sp-5)">
      <div class="card-head">
        <h2>Detail pengajuan <?= e($p['idPengajuan']) ?></h2>
        <?= badgeStatus($p['status']) ?>
      </div>

      <?php if (in_array($p['status'], ['Ditolak', 'Dibatalkan'], true)): ?>
        <div class="alert <?= $p['status'] === 'Ditolak' ? 'a-err' : 'a-info' ?>" style="margin-bottom:var(--sp-5)">
          <?= ico($p['status'] === 'Ditolak' ? 'alert' : 'info') ?>
          <div><b>Pengajuan <?= $p['status'] === 'Ditolak' ? 'ditolak' : 'dibatalkan' ?></b>
            <?= !empty($p['alasan']) ? 'Alasan: ' . e($p['alasan']) : 'Kamu bisa membuat pengajuan baru dari katalog dokumen.' ?></div>
        </div>
      <?php else: ?>
        <div style="margin-bottom:var(--sp-5)"><?= stepper($p['status'], !empty($p['butuhApproval'])) ?></div>
      <?php endif; ?>

      <div class="cols cols-2">
        <div>
          <div class="sect">Data pengajuan</div>
          <dl class="kv">
            <dt>Jenis dokumen</dt><dd>[<?= e($p['kodeJenisDokumen'] ?? '') ?>] <?= e($p['namaJenisDokumen']) ?></dd>
            <dt>Penerimaan</dt><dd><?= ($p['metodePenerimaan'] ?? 'Digital') === 'Fisik' ? 'Fisik + digital' : 'Digital' ?></dd>
        <dt>Keperluan</dt><dd><?= e($p['keperluan']) ?></dd>
            <dt>Tanggal kebutuhan</dt><dd><?= e(tgl($p['tanggalKebutuhan'])) ?></dd>
            <dt>Batas layanan</dt><dd><?= e(tgl($p['deadlineSLA'])) ?></dd>
            <dt>Urgensi</dt><dd><?= e($p['tingkatUrgensi']) ?></dd>
          </dl>
          <div class="sect">Lampiran</div>
          <div class="filelist">
            <?php foreach ($lampiran as $l): ?>
              <?php if (str_starts_with($l['pathBerkas'], 'uploads/hasil/')) continue; ?>
              <div class="fileitem">
                <?= ico('file') ?>
                <div class="meta"><b><?= e($l['jenisLampiran']) ?></b><span class="small muted"><?= e($l['namaBerkas']) ?>, <?= (int) $l['ukuranKB'] ?> KB</span></div>
                <a class="btn sm sec" href="unduh_lampiran.php?id=<?= urlencode($l['idLampiran']) ?>" target="_blank" rel="noopener">Buka</a>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="sect">Dokumen hasil staf</div>
          <?php if (($p['metodePenerimaan'] ?? 'Digital') === 'Fisik'): ?>
            <div class="pickup-info"><b>Pengambilan dokumen fisik</b>
            <?php if ($p['status'] === 'Selesai' && !empty($p['informasiPengambilan'])): ?><p>Siap diambil. <?= e($p['informasiPengambilan']) ?></p>
            <?php elseif (in_array($p['status'], ['Ditolak','Dibatalkan'], true)): ?><p>Pengambilan tidak tersedia.</p>
            <?php else: ?><p>Petunjuk pengambilan akan diberikan setelah dokumen siap.</p><?php endif; ?></div>
          <?php endif; ?>
          <?php $hasilDokumen = array_filter($lampiran, fn ($l) => str_starts_with($l['pathBerkas'], 'uploads/hasil/')); ?>
          <?php if (!$hasilDokumen): ?><p class="muted small">Belum ada dokumen hasil yang diunggah.</p><?php endif; ?>
          <?php foreach ($hasilDokumen as $l): ?>
          <div class="fileitem"><?= ico('file') ?><div class="meta"><b><?= e($l['namaBerkas']) ?></b><span class="small muted"><?= (int) $l['ukuranKB'] ?> KB</span></div><a class="btn sm sec" href="unduh_lampiran.php?id=<?= urlencode($l['idLampiran']) ?>">Unduh PDF</a></div>
          <?php endforeach; ?>

        </div>
        <div>
          <div class="sect">Histori status</div>
          <ul class="tl">
            <?php foreach ($histori as $i => $h): ?>
              <li class="<?= $i === count($histori) - 1 ? 'now' : '' ?>">
                <span class="tl-dot"></span>
                <b><?= e($h['status']) ?></b>
                <div class="muted small"><?= e(tgl($h['waktu'], true)) ?>
                  <?php if (!empty($h['namaStaf'])): ?> &middot; <?= e($h['namaStaf']) ?>
                  <?php elseif (!empty($h['namaPejabat'])): ?> &middot; <?= e($h['namaPejabat']) ?><?php endif; ?></div>
                <?php if (!empty($h['alasan'])): ?><div class="hist-note"><?= e($h['alasan']) ?></div><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
