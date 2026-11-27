<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}
$user = requireRole('Staf Kemahasiswaan');
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    (new SLAController())->hitungDanTandai(new DateTimeImmutable('now'));
}

$ctrl = new PengajuanStafController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['selesai_id'])) {
        $res = $ctrl->selesaikanPengajuan((string) $_POST['selesai_id'], $user['idStaf'], $_FILES['dokumen_hasil'] ?? [], is_string($_POST['informasiPengambilan'] ?? null) ? $_POST['informasiPengambilan'] : '');
        setFlash($res['berhasil'] ? 'success' : 'error', $res['pesan']);
        header('Location: detail_verifikasi.php?id=' . urlencode((string) $_POST['selesai_id']));
        exit;
    }
}

$filterGet = static function (string $key, string $default = ''): string {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : $default;
};
$kriteria = [
    'kataKunci'      => $filterGet('kataKunci'),
    'idJenisDokumen' => $filterGet('idJenisDokumen', 'Semua'),
    'status'         => $filterGet('status', 'Semua'),
    'tingkatUrgensi' => $filterGet('tingkatUrgensi', 'Semua'),
];

$hasilFilter = $ctrl->cariDanFilter($kriteria, $user['idStaf']);
$daftarPengajuan = $hasilFilter['daftarHasil'] ?? [];
$pesanFilter = $hasilFilter['berhasil'] ? null : ($hasilFilter['pesan'] ?? 'Filter tidak valid');
if (($_GET['ajax'] ?? '') === '1') {
    // Fragmen hasil untuk filter tanpa reload; halaman normal tetap bekerja tanpa JS.
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/includes/hasil_filter_pengajuan.php';
    exit;
}
$daftarJenis = JenisDokumen::getAll();

$pageTitle = 'Daftar Pengajuan - Layanan Kemahasiswaan';
require __DIR__ . '/includes/header.php';
$statusOpsi = ['Semua', 'Menunggu Verifikasi', 'Diverifikasi', 'Menunggu Approval', 'Disetujui', 'Ditolak', 'Selesai', 'Dibatalkan'];
?>

<div class="page-head">
  <div>
    <h1>Daftar pengajuan</h1>
    <p class="muted lead">Cari pengajuan mahasiswa, periksa lampiran, dan proses verifikasi.</p>
  </div>
</div>

<form method="GET" id="filter-pengajuan" class="toolbar card" style="padding:var(--sp-4)">
  <div class="field">
    <label for="kataKunci">Cari NIM, nama, atau ID</label>
    <input class="in" type="text" id="kataKunci" name="kataKunci" value="<?= e($kriteria['kataKunci']) ?>" placeholder="Contoh: Destha">
  </div>
  <div class="field">
    <label for="idJenisDokumen">Jenis dokumen</label>
    <select class="in" id="idJenisDokumen" name="idJenisDokumen">
      <option value="Semua">Semua jenis</option>
      <?php foreach ($daftarJenis as $jd): ?>
        <option value="<?= e($jd['idJenisDokumen']) ?>" <?= $kriteria['idJenisDokumen'] === $jd['idJenisDokumen'] ? 'selected' : '' ?>><?= e($jd['nama']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label for="status">Status</label>
    <select class="in" id="status" name="status">
      <?php foreach ($statusOpsi as $st): ?>
        <option value="<?= e($st) ?>" <?= $kriteria['status'] === $st ? 'selected' : '' ?>><?= e($st === 'Semua' ? 'Semua status' : $st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label for="tingkatUrgensi">Urgensi</label>
    <select class="in" id="tingkatUrgensi" name="tingkatUrgensi">
      <?php foreach (['Semua', 'Normal', 'Mendesak'] as $ug): ?>
        <option value="<?= e($ug) ?>" <?= $kriteria['tingkatUrgensi'] === $ug ? 'selected' : '' ?>><?= e($ug === 'Semua' ? 'Semua urgensi' : $ug) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="btn-row">
    <button type="submit" class="btn">Terapkan</button>
    <a class="btn sec" data-reset-filter href="verifikasi_pengajuan.php">Reset</a>
  </div>
</form>

<div id="hasil-filter-pengajuan" aria-live="polite">
  <?php require __DIR__ . '/includes/hasil_filter_pengajuan.php'; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
