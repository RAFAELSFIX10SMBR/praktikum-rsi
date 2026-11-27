<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

require_once __DIR__ . '/Database.php';
require_once dirname(__DIR__) . '/includes/ui.php';

spl_autoload_register(function (string $className): void {
    $baseDir = dirname(__DIR__);
    $paths = [
        $baseDir . '/entities/' . $className . '.php',
        $baseDir . '/helpers/' . $className . '.php',
        $baseDir . '/controllers/' . $className . '.php',
    ];

    foreach ($paths as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

function e(?string $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}

function requireRole(string $expectedRole): array
{
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    if (($_SESSION['user']['peran'] ?? '') !== $expectedRole) {
        http_response_code(403);
        exit('Akses ditolak: halaman ini khusus ' . e($expectedRole) . '. <a href="index.php">Kembali ke dashboard akun aktif</a>.');
    }
    return $_SESSION['user'];
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Token untuk setiap form yang mengubah data. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function requireCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? null;
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.');
    }
}
