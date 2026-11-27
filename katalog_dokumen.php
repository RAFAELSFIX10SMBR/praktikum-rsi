<?php
require_once __DIR__ . '/config/init.php';
$user = requireRole('Mahasiswa');

$kw = trim((string) ($_GET['q'] ?? ''));
$kat = (string) ($_GET['kategori'] ?? 'Semua');
$daftar = (new JenisDokumenController())->tampilkanDaftar($kw, true);
if (in_array($kat, ['Perorangan', 'Ormawa'], true)) {
    $daftar = array_values(array_filter($daftar, fn ($d) => $d['kategoriPemohon'] === $kat));
}

function urlKat(string $kat, string $kw): string
{
    return 'katalog_dokumen.php?' . http_build_query(array_filter(['kategori' => $kat === 'Semua' ? '' : $kat, 'q' => $kw]));
}

$pageTitle = 'Katalog Dokumen - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Katalog dokumen</h1>
    <p class="muted lead">Pilih jenis dokumen untuk melihat syarat dan lampiran yang perlu disiapkan.</p>
  </div>
</div>

<form method="GET" class="toolbar t-cat">
  <div class="field">
    <label for="q">Cari dokumen</label>
    <input class="in" type="text" id="q" name="q" value="<?= e($kw) ?>" placeholder="Nama atau kode dokumen">
    <?php if (in_array($kat, ['Perorangan', 'Ormawa'], true)): ?><input type="hidden" name="kategori" value="<?= e($kat) ?>"><?php endif; ?>
  </div>
  <div class="btn-row">
    <div class="seg" role="group" aria-label="Kategori pemohon">
      <?php foreach (['Semua', 'Perorangan', 'Ormawa'] as $k): ?>
        <a href="<?= e(urlKat($k, $kw)) ?>" class="<?= $kat === $k || ($k === 'Semua' && !in_array($kat, ['Perorangan', 'Ormawa'], true)) ? 'on' : '' ?>"><?= e($k) ?></a>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="btn sec">Cari</button>
  </div>
</form>

<?php if (empty($daftar)): ?>
  <div class="card empty">
    <div class="empty-ico"><?= ico('file', 24) ?></div>
    <h2>Dokumen tidak ditemukan</h2>
    <p class="muted">Coba kata kunci lain atau tampilkan semua kategori.</p>
    <a class="btn sec" href="katalog_dokumen.php">Tampilkan semua</a>
  </div>
<?php else: ?>
  <div class="catalog">
    <?php foreach ($daftar as $doc): ?>
      <article class="card doc">
        <div class="top">
          <span class="badge b-done"><?= e($doc['kode']) ?></span>
          <span class="badge b-mute"><?= e($doc['kategoriPemohon']) ?></span>
        </div>
        <h3><?= e($doc['nama']) ?></h3>
        <p><?= e($doc['deskripsi']) ?></p>
        <div class="facts">
          <div class="fact"><?= ico('clock', 16) ?><span>Estimasi <b><?= (int) $doc['estimasiWaktu'] ?> hari kerja</b></span></div>
          <div class="fact"><?= ico('check', 16) ?><span><b><?= $doc['butuhApproval'] ? 'Verifikasi staf, lalu approval pejabat' : 'Verifikasi staf' ?></b></span></div>
          <div class="fact"><?= ico('file', 16) ?><span><b><?= e($doc['formatBerkas']) ?></b>, maks. <?= (int) $doc['ukuranMaks'] ?> MB per berkas</span></div>
        </div>
        <div class="chips">
          <?php foreach ($doc['lampiranWajib'] as $lw): ?><span class="chip"><?= e($lw) ?></span><?php endforeach; ?>
        </div>
        <div class="foot">
          <a class="btn block" href="ajukan_dokumen.php?idJenis=<?= urlencode($doc['idJenisDokumen']) ?>">Ajukan dokumen ini</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
