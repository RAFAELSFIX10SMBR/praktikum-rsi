<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Staf Kemahasiswaan');

$ctrl = new PengajuanStafController();
$id = (string) ($_GET['id'] ?? $_POST['idPengajuan'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_verifikasi'])) {
    $res = $ctrl->ubahStatus(
        $id,
        (string) $_POST['aksi_verifikasi'],
        $_POST['alasan'] ?? null,
        $user['idStaf']
    );
    setFlash($res['berhasil'] ? 'success' : 'error', $res['pesan']);
    header('Location: detail_verifikasi.php?id=' . urlencode($id));
    exit;
}

$detailRes = $ctrl->getDetail($id, $user['idStaf']);
if (!$detailRes['berhasil']) {
    setFlash('error', $detailRes['pesan']);
    header('Location: verifikasi_pengajuan.php');
    exit;
}

$p = $detailRes['detail'];
$lampiran = $detailRes['lampiran'];
$histori = $detailRes['histori'];

$pageTitle = 'Verifikasi ' . $p['idPengajuan'] . ' - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <div class="crumb"><a href="verifikasi_pengajuan.php">Daftar pengajuan</a> / <?= e($p['idPengajuan']) ?></div>
    <h1>Pemeriksaan pengajuan <?= badgeStatus($p['status']) ?></h1>
    <p class="muted lead"><?= e($p['namaMahasiswa']) ?>, <?= e($p['nim']) ?></p>
  </div>
</div>

<div class="cols cols-wide verification-detail">
  <div class="stack">
    <section class="card">
      <div class="sect">Data pengajuan</div>
      <dl class="kv">
        <dt>Jenis dokumen</dt><dd>[<?= e($p['kodeJenisDokumen']) ?>] <?= e($p['namaJenisDokumen']) ?></dd>
        <dt>Alur</dt><dd><?= $p['butuhApproval'] ? 'Verifikasi staf, lalu approval pejabat' : 'Cukup verifikasi staf' ?></dd>
        <dt>Penerimaan</dt><dd><?= ($p['metodePenerimaan'] ?? 'Digital') === 'Fisik' ? 'Fisik + digital' : 'Digital' ?></dd>
        <dt>Keperluan</dt><dd><?= e($p['keperluan']) ?></dd>
        <dt>Tanggal masuk</dt><dd><?= e(tgl($p['tanggalMasuk'], true)) ?></dd>
        <dt>Tanggal kebutuhan</dt><dd><?= e(tgl($p['tanggalKebutuhan'])) ?></dd>
        <dt>Batas layanan</dt><dd><?= e(tgl($p['deadlineSLA'], true)) ?></dd>
        <dt>Urgensi</dt><dd><?= e($p['tingkatUrgensi']) ?></dd>
      </dl>
      <?php [$slaLabel, $slaClass] = infoSla($p); ?>
      <?php if ($slaClass !== '' && $slaClass !== 'b-ok'): ?><div class="pickup-info"><span class="badge <?= e($slaClass) ?>"><?= e($slaLabel) ?></span></div><?php endif; ?>
      <div class="sect">Persyaratan saat pengajuan dibuat</div>
      <?php $snapshot = $p['syaratSalinanParsed'] ?? []; ?>
      <?php foreach (['syarat' => 'Daftar syarat', 'lampiran' => 'Lampiran wajib'] as $key => $label): ?>
        <h3 class="small" style="margin-top:8px"><?= e($label) ?></h3>
        <?php if (isset($snapshot[$key]) && is_array($snapshot[$key])): ?>
          <?php if (!$snapshot[$key]): ?><p class="muted small">Tidak ada.</p><?php else: ?>
          <ul><?php foreach ($snapshot[$key] as $item): ?><?php if (is_string($item)): ?><li><?= e($item) ?></li><?php endif; ?><?php endforeach; ?></ul>
          <?php endif; ?>
        <?php else: ?><p class="muted small">Snapshot tidak tersedia pada data lama.</p><?php endif; ?>
      <?php endforeach; ?>
      <div class="sect">Lampiran mahasiswa</div>
      <div class="filelist">
        <?php foreach ($lampiran as $l): ?>
              <?php if (str_starts_with($l['pathBerkas'], 'uploads/hasil/')) continue; ?>
          <div class="fileitem">
            <?= ico('file') ?>
            <div class="meta"><b><?= e($l['jenisLampiran']) ?></b><span class="small muted"><?= e($l['namaBerkas']) ?>, <?= e($l['formatBerkas']) ?>, <?= (int) $l['ukuranKB'] ?> KB</span></div>
            <a class="btn sm sec" href="unduh_lampiran.php?id=<?= urlencode($l['idLampiran']) ?>" target="_blank" rel="noopener">Buka berkas</a>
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

    </section>

    <section class="card">
      <div class="sect">Histori status</div>
      <ul class="tl">
        <?php foreach ($histori as $i => $h): ?>
          <li class="<?= $i === count($histori) - 1 ? 'now' : '' ?>">
            <span class="tl-dot"></span>
            <b><?= e($h['status']) ?></b>
            <div class="muted small"><?= e(tgl($h['waktu'], true)) ?><?= !empty($h['namaStaf']) ? ' &middot; ' . e($h['namaStaf']) : '' ?><?= !empty($h['namaPejabat']) ? ' &middot; ' . e($h['namaPejabat']) : '' ?></div>
            <?php if (!empty($h['alasan'])): ?><div class="hist-note"><?= e($h['alasan']) ?></div><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <aside class="card sticky">
    <?php if ($detailRes['dapatDiverifikasi']): ?>
      <h2>Keputusan verifikasi</h2>
      <p class="muted" style="margin-bottom:var(--sp-4)">Periksa kelengkapan lampiran, lalu putuskan.</p>
      <form method="POST" data-alasan>
          <?= csrfField() ?>
        <input type="hidden" name="idPengajuan" value="<?= e($p['idPengajuan']) ?>">
        <div class="field">
          <label for="alasan">Catatan</label>
          <textarea class="in" name="alasan" id="alasan" maxlength="255" placeholder="Tulis alasan penolakan"></textarea>
          <div class="help">Wajib diisi jika ditolak; tidak disimpan untuk keputusan lainnya.</div>
        </div>
        <div class="btn-row">
          <?php if ($p['butuhApproval']): ?>
            <button type="submit" name="aksi_verifikasi" value="Diteruskan ke Approval" class="btn">Teruskan ke pejabat</button>
          <?php else: ?>
            <button type="submit" name="aksi_verifikasi" value="Diterima" class="btn ok">Terima dan verifikasi</button>
          <?php endif; ?>
          <button type="submit" name="aksi_verifikasi" value="Ditolak" data-tolak="1" class="btn sec danger">Tolak</button>
        </div>
      </form>
    <?php else: ?>
      <h2>Status pengajuan</h2>
      <p style="margin:var(--sp-3) 0"><?= badgeStatus($p['status']) ?></p>
      <p class="muted">Pengajuan ini sudah diproses sehingga keputusan verifikasi tidak dapat diubah.</p>
      <?php if (in_array($p['status'], ['Diverifikasi', 'Disetujui'], true)): ?>
        <form method="POST" enctype="multipart/form-data" action="verifikasi_pengajuan.php" style="margin-top:var(--sp-4)" data-confirm="Tandai pengajuan <?= e($p['idPengajuan']) ?> sebagai selesai? Mahasiswa akan menerima notifikasi." data-judul="Tandai selesai?" data-tombol="Tandai selesai">
                      <?= csrfField() ?>
          <input type="hidden" name="selesai_id" value="<?= e($p['idPengajuan']) ?>">
          <div class="field"><label for="dokumen_hasil">Dokumen hasil (PDF)</label><input class="in" type="file" name="dokumen_hasil" id="dokumen_hasil" accept=".pdf,application/pdf" data-ext="pdf" data-max="5" required><div class="help">Maksimal 5 MB. Mahasiswa dapat mengunduh setelah selesai.</div></div>
          <?php if (($p['metodePenerimaan'] ?? 'Digital') === 'Fisik'): ?>
            <div class="field"><label for="informasiPengambilan">Lokasi dan petunjuk pengambilan <span class="req">*</span></label><textarea class="in" id="informasiPengambilan" name="informasiPengambilan" maxlength="255" required placeholder="Contoh: Loket kemahasiswaan, Senin–Jumat 09.00–15.00; bawa KTM."></textarea><div class="help">Isi hanya jika dokumen fisik benar-benar sudah siap diambil. PDF juga wajib dikirim.</div></div>
          <?php endif; ?>
          <button type="submit" class="btn ok block"><?= ($p['metodePenerimaan'] ?? 'Digital') === 'Fisik' ? 'Kirim PDF & tandai siap diambil' : 'Kirim PDF & selesaikan' ?></button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
