<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Mahasiswa');

$ctrl = new PengajuanMahasiswaController();
$idJenisSelected = (string) ($_POST['idJenisDokumen'] ?? $_GET['idJenis'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pengajuan'])) {
    $daftarLampiran = PengajuanMahasiswaController::mapUploadedFiles($_FILES, $_POST);
    $res = $ctrl->submitPengajuan($user['nim'], $_POST, $daftarLampiran);
    if ($res['berhasil']) {
        setFlash('success', $res['pesan']);
        header('Location: riwayat_pengajuan.php');
        exit;
    }
    setFlash('error', $res['pesan']);
    header('Location: ajukan_dokumen.php?idJenis=' . urlencode($idJenisSelected));
    exit;
}

$formState = $ctrl->bukaFormPengajuan($idJenisSelected);
$daftarJenis = $formState['daftarJenis'];
$terpilih = $formState['terpilih'];
$sudahAdaAktif = $terpilih ? $ctrl->cekPengajuanAktif($user['nim'], $terpilih['idJenisDokumen']) : false;

$pageTitle = 'Ajukan Dokumen - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <div class="crumb"><a href="katalog_dokumen.php">Katalog dokumen</a> / Ajukan dokumen</div>
    <h1>Ajukan dokumen</h1>
    <p class="muted lead">Pilih jenis dokumen, isi data, lalu unggah lampiran yang diwajibkan.</p>
  </div>
</div>

<?php if (!$terpilih): ?>
  <div class="card" style="max-width:640px">
    <form method="GET">
      <div class="field" style="margin:0">
        <label for="pilihJenis">Jenis dokumen</label>
        <select class="in" name="idJenis" id="pilihJenis" onchange="this.form.submit()">
          <option value="">Pilih jenis dokumen</option>
          <?php foreach ($daftarJenis as $j): ?>
            <option value="<?= e($j['idJenisDokumen']) ?>">[<?= e($j['kode']) ?>] <?= e($j['nama']) ?> (<?= e($j['kategoriPemohon']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <div class="help">Belum yakin dokumen mana yang kamu butuhkan? Lihat <a href="katalog_dokumen.php">katalog dokumen</a>.</div>
      </div>
      <noscript><button class="btn" type="submit" style="margin-top:12px">Lanjut</button></noscript>
    </form>
  </div>
<?php else: ?>
  <div class="cols cols-wide" style="grid-template-columns:1.4fr 1fr">
    <section class="card">
      <form method="GET" class="field">
        <label for="pilihJenis">Jenis dokumen</label>
        <select class="in" name="idJenis" id="pilihJenis" onchange="this.form.submit()">
          <?php foreach ($daftarJenis as $j): ?>
            <option value="<?= e($j['idJenisDokumen']) ?>" <?= $terpilih['idJenisDokumen'] === $j['idJenisDokumen'] ? 'selected' : '' ?>>
              [<?= e($j['kode']) ?>] <?= e($j['nama']) ?> (<?= e($j['kategoriPemohon']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>

      <?php if ($sudahAdaAktif): ?>
        <div class="alert a-warn" style="margin:var(--sp-4) 0 0">
          <?= ico('alert') ?>
          <div><b>Pengajuan sebelumnya masih berjalan</b>
            Kamu masih punya pengajuan aktif untuk <?= e($terpilih['nama']) ?>. Tunggu sampai selesai atau batalkan lewat
            <a href="riwayat_pengajuan.php">riwayat pengajuan</a>.</div>
        </div>
      <?php else: ?>
        <form method="POST" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="idJenisDokumen" value="<?= e($terpilih['idJenisDokumen']) ?>">

          <div class="sect">Data pengajuan</div>
          <div class="field">
            <label for="keperluan">Keperluan <span class="req">*</span></label>
            <textarea class="in" name="keperluan" id="keperluan" required maxlength="255"
                      placeholder="Contoh: Kelengkapan pendaftaran Beasiswa Unggulan 2026"></textarea>
          </div>
          <div class="grid-2">
            <div class="field">
              <label for="tanggalKebutuhan">Tanggal kebutuhan <span class="req">*</span></label>
              <input class="in" type="date" name="tanggalKebutuhan" id="tanggalKebutuhan" required
                     min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
              <div class="help">Kapan dokumen ini kamu perlukan. Proses tetap mengikuti estimasi layanan.</div>
            </div>
            <div class="field">
              <label for="tingkatUrgensi">Tingkat urgensi</label>
              <select class="in" name="tingkatUrgensi" id="tingkatUrgensi">
                <option value="Normal">Normal</option>
                <option value="Mendesak">Mendesak</option>
              </select>
            </div>
          </div>

          <div class="sect">Penerimaan dokumen</div>
          <fieldset class="delivery-options"><legend class="sr-only">Metode penerimaan (wajib)</legend>
            <label class="delivery-option"><input type="radio" name="metodePenerimaan" value="Digital" required checked><span><b>Digital</b><small>Unduh PDF dari riwayat pengajuan. Tidak perlu datang ke kampus.</small></span></label>
            <label class="delivery-option"><input type="radio" name="metodePenerimaan" value="Fisik" required><span><b>Fisik + digital</b><small>Unduh PDF dan ambil dokumen fisik sendiri setelah staf memberi informasi pengambilan.</small></span></label>
          </fieldset>
          <div class="sect">Lampiran wajib</div>
          <?php foreach ($terpilih['lampiranWajib'] as $idx => $itemWajib): ?>
            <div class="upload">
              <label for="berkas_<?= $idx ?>"><?= e($itemWajib) ?> <span class="req">*</span></label>
              <div class="help"><?= e($terpilih['formatBerkas']) ?>, maks. <?= (int) $terpilih['ukuranMaks'] ?> MB</div>
              <input type="hidden" name="jenis_berkas[<?= $idx ?>]" value="<?= e($itemWajib) ?>">
              <input type="file" name="berkas[<?= $idx ?>]" id="berkas_<?= $idx ?>" required
                     data-max="<?= (int) $terpilih['ukuranMaks'] ?>" data-ext="<?= e($terpilih['formatBerkas']) ?>">
            </div>
          <?php endforeach; ?>

          <div class="btn-row" style="margin-top:var(--sp-5)">
            <button type="submit" name="submit_pengajuan" value="1" class="btn">Kirim pengajuan</button>
            <a class="btn sec" href="katalog_dokumen.php">Batal</a>
          </div>
        </form>
      <?php endif; ?>
    </section>

    <aside class="card sticky">
      <span class="badge b-done"><?= e($terpilih['kode']) ?></span>
      <h2 style="margin-top:var(--sp-3)"><?= e($terpilih['nama']) ?></h2>
      <p class="muted" style="margin-bottom:var(--sp-4)"><?= e($terpilih['deskripsi']) ?></p>
      <div class="sect">Syarat</div>
      <ul class="checklist">
        <?php foreach ($terpilih['daftarSyarat'] as $syarat): ?>
          <li><?= ico('check', 16) ?><span><?= e($syarat) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <div class="sect">Ketentuan layanan</div>
      <dl class="kv kv-sm" style="margin:0">
        <dt>Estimasi proses</dt><dd><?= (int) $terpilih['estimasiWaktu'] ?> hari kerja</dd>
        <dt>Alur</dt><dd><?= $terpilih['butuhApproval'] ? 'Staf, lalu pejabat' : 'Verifikasi staf' ?></dd>
        <dt>Kategori</dt><dd><?= e($terpilih['kategoriPemohon']) ?></dd>
      </dl>
    </aside>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
