<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Staf Kemahasiswaan');

$ctrl = new JenisDokumenController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah' || $action === 'ubah') {
        $syaratArr = array_values(array_filter(array_map('trim', explode("
", (string) ($_POST['daftarSyarat'] ?? '')))));
        $lampiranArr = array_values(array_filter(array_map('trim', explode("
", (string) ($_POST['lampiranWajib'] ?? '')))));

        $payload = [
            'kode'            => $_POST['kode'] ?? '',
            'nama'            => $_POST['nama'] ?? '',
            'deskripsi'       => $_POST['deskripsi'] ?? '',
            'kategoriPemohon' => $_POST['kategoriPemohon'] ?? 'Perorangan',
            'daftarSyarat'    => $syaratArr,
            'lampiranWajib'   => $lampiranArr,
            'formatBerkas'    => $_POST['formatBerkas'] ?? 'PDF',
            'ukuranMaks'      => $_POST['ukuranMaks'] ?? 5,
            'estimasiWaktu'   => $_POST['estimasiWaktu'] ?? 3,
            'butuhApproval'   => isset($_POST['butuhApproval']) ? 1 : 0,
            'statusAktif'     => isset($_POST['statusAktif']) ? 1 : 0,
        ];

        if ($action === 'tambah') {
            $res = $ctrl->simpanJenisDokumen($user['idStaf'], $payload);
        } else {
            $res = $ctrl->ubahJenisDokumen((string) $_POST['idJenisDokumen'], $payload, $user['idStaf']);
        }
        setFlash($res['berhasil'] ? 'success' : 'error', $res['pesan']);
        header('Location: master_jenis_dokumen.php');
        exit;
    }

    if ($action === 'nonaktifkan') {
        $res = $ctrl->nonaktifkanJenisDokumen((string) $_POST['idJenisDokumen'], $user['idStaf']);
        setFlash($res['berhasil'] ? 'success' : 'error', $res['pesan']);
        header('Location: master_jenis_dokumen.php');
        exit;
    }
}

$editDoc = null;
if (!empty($_GET['edit'])) {
    $editDoc = JenisDokumen::getById((string) $_GET['edit']);
}

$logDoc = null;
$logs = [];
if (!empty($_GET['log'])) {
    $logDoc = JenisDokumen::getById((string) $_GET['log']);
    if ($logDoc) {
        $logs = LogPerubahan::getByJenisDokumen($logDoc['idJenisDokumen']);
    }
}

$daftarDokumen = $ctrl->tampilkanDaftar((string) ($_GET['q'] ?? ''), false);

$filterStatus = (string) ($_GET['status'] ?? 'Semua');
if ($filterStatus === 'Aktif') {
    $daftarDokumen = array_values(array_filter($daftarDokumen, fn ($d) => $d['statusAktif']));
} elseif ($filterStatus === 'Nonaktif') {
    $daftarDokumen = array_values(array_filter($daftarDokumen, fn ($d) => !$d['statusAktif']));
}
$tampilForm = $editDoc !== null || (($_GET['aksi'] ?? '') === 'tambah');

$pageTitle = 'Jenis Dokumen - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Jenis dokumen</h1>
    <p class="muted lead">Kelola katalog dokumen yang dapat diajukan mahasiswa.</p>
  </div>
  <?php if (!$tampilForm): ?>
    <a class="btn" href="master_jenis_dokumen.php?aksi=tambah"><?= ico('plus', 16) ?> Tambah jenis dokumen</a>
  <?php endif; ?>
</div>

<?php if ($logDoc): ?>
  <section class="card" style="margin-bottom:var(--sp-5)">
    <div class="card-head">
      <h2>Riwayat perubahan: <?= e($logDoc['nama']) ?></h2>
      <a class="btn sm sec" href="master_jenis_dokumen.php">Tutup</a>
    </div>
    <?php if (empty($logs)): ?>
      <p class="muted">Belum ada perubahan tercatat untuk jenis dokumen ini.</p>
    <?php else: ?>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Waktu</th><th>Staf</th><th>Perubahan</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
            <tr><td class="num"><?= e(tgl($lg['waktu'], true)) ?></td><td><?= e($lg['namaStaf']) ?></td><td><?= e($lg['fieldBerubah']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($tampilForm): ?>
  <section class="card" style="margin-bottom:var(--sp-5)">
    <div class="card-head">
      <h2><?= $editDoc ? 'Ubah jenis dokumen ' . e($editDoc['kode']) : 'Tambah jenis dokumen' ?></h2>
      <a class="btn sm sec" href="master_jenis_dokumen.php">Batal</a>
    </div>
    <form method="POST">
          <?= csrfField() ?>
      <input type="hidden" name="action" value="<?= $editDoc ? 'ubah' : 'tambah' ?>">
      <?php if ($editDoc): ?><input type="hidden" name="idJenisDokumen" value="<?= e($editDoc['idJenisDokumen']) ?>"><?php endif; ?>

      <div class="grid-3">
        <div class="field">
          <label for="kode">Kode <span class="req">*</span></label>
          <input class="in" type="text" id="kode" name="kode" required maxlength="20" value="<?= e($editDoc['kode'] ?? '') ?>" <?= $editDoc ? 'readonly' : '' ?> placeholder="Contoh: SKL">
          <?php if ($editDoc): ?><div class="help">Kode tidak dapat diubah.</div><?php endif; ?>
        </div>
        <div class="field">
          <label for="nama">Nama jenis dokumen <span class="req">*</span></label>
          <input class="in" type="text" id="nama" name="nama" required maxlength="100" value="<?= e($editDoc['nama'] ?? '') ?>" placeholder="Contoh: Surat Keterangan Lulus">
        </div>
        <div class="field">
          <label for="kategoriPemohon">Kategori pemohon <span class="req">*</span></label>
          <select class="in" id="kategoriPemohon" name="kategoriPemohon">
            <?php foreach (['Perorangan', 'Ormawa'] as $k): ?>
              <option value="<?= $k ?>" <?= ($editDoc['kategoriPemohon'] ?? 'Perorangan') === $k ? 'selected' : '' ?>><?= $k ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="deskripsi">Deskripsi layanan <span class="req">*</span></label>
        <textarea class="in" id="deskripsi" name="deskripsi" required maxlength="500"><?= e($editDoc['deskripsi'] ?? '') ?></textarea>
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="daftarSyarat">Daftar syarat <span class="req">*</span></label>
          <textarea class="in" id="daftarSyarat" name="daftarSyarat" required placeholder="Satu syarat per baris"><?= e($editDoc ? implode("\n", $editDoc['daftarSyarat']) : '') ?></textarea>
        </div>
        <div class="field">
          <label for="lampiranWajib">Lampiran wajib <span class="req">*</span></label>
          <textarea class="in" id="lampiranWajib" name="lampiranWajib" required placeholder="Satu nama berkas per baris"><?= e($editDoc ? implode("\n", $editDoc['lampiranWajib']) : '') ?></textarea>
        </div>
      </div>
      <div class="grid-3">
        <div class="field">
          <label for="formatBerkas">Format berkas <span class="req">*</span></label>
          <input class="in" type="text" id="formatBerkas" name="formatBerkas" required value="<?= e($editDoc['formatBerkas'] ?? 'PDF,JPG,PNG') ?>">
        </div>
        <div class="field">
          <label for="ukuranMaks">Ukuran maksimal (MB) <span class="req">*</span></label>
          <input class="in" type="number" id="ukuranMaks" name="ukuranMaks" min="1" required value="<?= (int) ($editDoc['ukuranMaks'] ?? 5) ?>">
        </div>
        <div class="field">
          <label for="estimasiWaktu">Estimasi (hari kerja) <span class="req">*</span></label>
          <input class="in" type="number" id="estimasiWaktu" name="estimasiWaktu" min="1" required value="<?= (int) ($editDoc['estimasiWaktu'] ?? 3) ?>">
        </div>
      </div>
      <div class="btn-row" style="gap:var(--sp-6);margin:var(--sp-2) 0 var(--sp-5)">
        <label class="sw-line"><input type="checkbox" name="butuhApproval" value="1" <?= !empty($editDoc['butuhApproval']) ? 'checked' : '' ?>> Perlu approval pejabat</label>
        <label class="sw-line"><input type="checkbox" name="statusAktif" value="1" <?= (!$editDoc || !empty($editDoc['statusAktif'])) ? 'checked' : '' ?>> Aktif di katalog</label>
      </div>
      <div class="btn-row">
        <button type="submit" class="btn"><?= $editDoc ? 'Simpan perubahan' : 'Tambah jenis dokumen' ?></button>
        <a class="btn sec" href="master_jenis_dokumen.php">Batal</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<form method="GET" class="toolbar t-cat card" style="padding:var(--sp-4)">
  <div class="field">
    <label for="q">Cari jenis dokumen</label>
    <input class="in" type="text" id="q" name="q" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="Nama atau kode">
  </div>
  <div class="btn-row">
    <div class="seg" role="group" aria-label="Status">
      <?php foreach (['Semua', 'Aktif', 'Nonaktif'] as $st): ?>
        <a href="master_jenis_dokumen.php?status=<?= $st ?>" class="<?= $filterStatus === $st ? 'on' : '' ?>"><?= $st ?></a>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="btn sec">Cari</button>
  </div>
</form>

<section class="card" style="padding:0">
  <?php if (empty($daftarDokumen)): ?>
    <div class="empty"><div class="empty-ico"><?= ico('file', 24) ?></div><h2>Tidak ada jenis dokumen</h2><p class="muted">Ubah filter atau tambahkan jenis dokumen baru.</p></div>
  <?php else: ?>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Kode</th><th>Nama dokumen</th><th>Kategori</th><th>Estimasi</th><th>Approval</th><th>Status</th><th class="act"></th></tr></thead>
        <tbody>
          <?php foreach ($daftarDokumen as $d): ?>
            <tr>
              <td class="id"><?= e($d['kode']) ?></td>
              <td><?= e($d['nama']) ?></td>
              <td><?= e($d['kategoriPemohon']) ?></td>
              <td class="num"><?= (int) $d['estimasiWaktu'] ?> hari kerja</td>
              <td><?= $d['butuhApproval'] ? 'Pejabat' : 'Tidak perlu' ?></td>
              <td><?= $d['statusAktif'] ? '<span class="badge b-ok">Aktif</span>' : '<span class="badge b-mute">Nonaktif</span>' ?></td>
              <td class="act">
                <div class="act-group">
                  <a class="btn sm sec" href="master_jenis_dokumen.php?edit=<?= urlencode($d['idJenisDokumen']) ?>">Ubah</a>
                  <a class="btn sm sec" href="master_jenis_dokumen.php?log=<?= urlencode($d['idJenisDokumen']) ?>">Riwayat</a>
                  <?php if ($d['statusAktif']): ?>
                    <form method="POST" data-confirm="Jenis dokumen <?= e($d['nama']) ?> tidak akan muncul lagi di katalog mahasiswa." data-judul="Nonaktifkan jenis dokumen?" data-tombol="Nonaktifkan" data-bahaya="1">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="nonaktifkan">
                      <input type="hidden" name="idJenisDokumen" value="<?= e($d['idJenisDokumen']) ?>">
                      <button type="submit" class="btn sm sec danger">Nonaktifkan</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
