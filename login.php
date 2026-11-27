<?php
require_once __DIR__ . '/config/init.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();
}

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$errorMsg = null;
$identitas = trim((string) ($_POST['identitas'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    $password = (string) ($_POST['password'] ?? '');

    // Satu formulir untuk semua peran: sistem mencocokkan NIM, lalu NIP staf, lalu NIP pejabat.
    $res = $auth->login($identitas, $password);
    if (!$res['berhasil']) {
        $res = $auth->loginStaf($identitas, $password);
    }
    if (!$res['berhasil']) {
        $res = $auth->loginPejabat($identitas, $password);
    }

    if ($res['berhasil']) {
        header('Location: index.php');
        exit;
    }
    $errorMsg = 'NIM/NIP atau kata sandi tidak sesuai.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk - Layanan Kemahasiswaan FILKOM UB</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login">
  <aside class="login-side">
    <div class="brand"><img class="brand-logo" src="assets/logo-kemahasiswaan-filkom.svg" alt="" aria-hidden="true">Layanan Kemahasiswaan FILKOM</div>
    <div>
      <h1>Ajukan dokumen kemahasiswaan tanpa bolak-balik.</h1>
      <p>Pilih jenis dokumen, unggah lampiran, lalu pantau statusnya dari verifikasi staf sampai persetujuan pejabat.</p>
      <ul>
        <li><i></i>Syarat dan lampiran terlihat sebelum mengajukan</li>
        <li><i></i>Status setiap tahap bisa dilacak</li>
        <li><i></i>Notifikasi saat status berubah</li>
      </ul>
    </div>
    <div class="small">Fakultas Ilmu Komputer, Universitas Brawijaya</div>
  </aside>
  <main class="login-main">
    <div class="login-box">
      <h2>Masuk</h2>
      <p class="muted lead">Gunakan NIM (mahasiswa) atau NIP (staf dan pejabat).</p>

      <?php if ($errorMsg): ?>
        <div class="alert a-err" role="alert"><?= ico('alert') ?><div><?= e($errorMsg) ?></div></div>
      <?php endif; ?>

      <form method="POST" autocomplete="on">
          <?= csrfField() ?>
        <div class="field">
          <label for="identitas">NIM atau NIP</label>
          <input class="in <?= $errorMsg ? 'err' : '' ?>" type="text" name="identitas" id="identitas" required autofocus
                 inputmode="numeric" value="<?= e($identitas) ?>" placeholder="Contoh: 255150401111055">
        </div>
        <div class="field">
          <label for="password">Kata sandi</label>
          <input class="in <?= $errorMsg ? 'err' : '' ?>" type="password" name="password" id="password" required
                 placeholder="Masukkan kata sandi">
        </div>
        <button type="submit" class="btn block">Masuk</button>
      </form>

      <details class="demo">
        <summary>Akun uji coba (kata sandi: <code>password</code>)</summary>
        <table>
          <tr><td>Mahasiswa</td><td><code>255150401111055</code></td></tr>
          <tr><td>Staf</td><td><code>199001012020011001</code></td></tr>
          <tr><td>Pejabat</td><td><code>198005152008011002</code></td></tr>
        </table>
      </details>
    </div>
  </main>
</div>
</body>
</html>
