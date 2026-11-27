<?php
declare(strict_types=1);
require_once __DIR__ . '/config/init.php';

$user = $_SESSION['user'] ?? null;
if (!is_array($user)) {
    http_response_code(403);
    exit('Silakan login terlebih dahulu.');
}
$idLampiran = (string) ($_GET['id'] ?? '');
if ($idLampiran === '' || strlen($idLampiran) > 15) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}
$lampiran = Lampiran::findById($idLampiran);
if (!$lampiran) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}
$peran = $user['peran'] ?? '';
$boleh = ($peran === 'Mahasiswa' && ($user['nim'] ?? '') === $lampiran['nim'])
    || $peran === 'Staf Kemahasiswaan'
    || $peran === 'Pejabat';
if (!$boleh) {
    http_response_code(403);
    exit('Akses lampiran ditolak.');
}

$base = realpath(__DIR__ . '/uploads');
$relatif = (string) $lampiran['pathBerkas'];
// Hanya path yang dibuat aplikasi, tanpa traversal dan tanpa file selain PDF/JPEG/PNG.
if (!$base || !str_starts_with($relatif, 'uploads/') || str_contains($relatif, '..')) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}
$path = realpath(__DIR__ . '/' . $relatif);
if (!$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}
$mime = match (strtoupper((string) $lampiran['formatBerkas'])) {
    'PDF' => 'application/pdf',
    'JPG', 'JPEG' => 'image/jpeg',
    'PNG' => 'image/png',
    default => null,
};
if ($mime === null) {
    http_response_code(415);
    exit('Format lampiran tidak didukung.');
}
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Disposition: ' . (str_starts_with($relatif, 'uploads/hasil/') ? 'attachment; filename="dokumen-hasil.pdf"' : 'inline; filename="lampiran.' . strtolower((string) $lampiran['formatBerkas']) . '"'));
header('Content-Length: ' . filesize($path));
readfile($path);
