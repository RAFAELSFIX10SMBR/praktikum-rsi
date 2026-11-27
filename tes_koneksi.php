<?php
require_once __DIR__ . '/config/init.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Pengecekan koneksi hanya tersedia dari localhost.');
}
try {
    $pdo = Database::getConnection();
    $info = $pdo->query('SELECT VERSION() AS versi, NOW() AS waktu_db, @@session.time_zone AS tz')->fetch();
    echo '<h3>Koneksi database berhasil!</h3>';
    echo 'Versi server: <b>' . e($info['versi']) . '</b><br>';
    echo 'Waktu database: <b>' . e($info['waktu_db']) . '</b> (TZ: ' . e($info['tz']) . ')<br>';
    $kolom = $pdo->query("SELECT LOWER(COLUMN_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='pengajuan'")->fetchAll(PDO::FETCH_COLUMN);
    $kurang = array_diff(['metodepenerimaan','informasipengambilan'], $kolom);
    if ($kurang) {
        echo '<p>Struktur database belum lengkap. Jalankan database/migrasi_v5.sql sebelum membuat atau menyelesaikan pengajuan.</p>';
    } else {
        echo '<p>Kolom penerimaan dokumen tersedia.</p><a href="login.php">Lanjut ke login</a>';
    }
} catch (Throwable $e) {
    error_log('Gagal koneksi database: ' . $e->getMessage());
    http_response_code(503);
    echo '<h3>Koneksi database gagal.</h3><p>Periksa apakah MySQL aktif, nama basis data, port, dan DB_USER/DB_PASS sesuai konfigurasi XAMPP.</p>';
}
