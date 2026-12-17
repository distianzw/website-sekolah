<?php
/**
 * security_init.php - penguatan sesi & error handling.
 * Cara pakai: di baris PALING ATAS index.php (dan halaman admin/login/ppdb/alumni),
 * ganti   session_start();
 * dengan  require_once __DIR__ . '/security_init.php';
 * (untuk file di subfolder seperti admin/, pakai require_once __DIR__ . '/../security_init.php';)
 */

// 1. Jangan tampilkan error ke pengunjung, catat saja ke log
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// 2. Cookie sesi yang aman
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// 3. Timeout sesi otomatis (30 menit tidak aktif)
if (isset($_SESSION['_last']) && time() - $_SESSION['_last'] > 1800) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['_last'] = time();

// 4. Pembatas kirim pesan (anti-spam): maks 3 pesan per 10 menit per sesi
function batas_kirim_pesan(int $maks = 3, int $detik = 600): bool
{
    $now = time();
    $_SESSION['_kirim'] = array_filter(
        $_SESSION['_kirim'] ?? [],
        fn($t) => $now - $t < $detik
    );
    if (count($_SESSION['_kirim']) >= $maks) {
        return false; // terlalu sering
    }
    $_SESSION['_kirim'][] = $now;
    return true;
}

// 5. Batasi percobaan login (dipakai di login.php): maks 5 gagal / 15 menit
function login_terkunci(int $maks = 5, int $detik = 900): bool
{
    $now = time();
    $_SESSION['_gagal'] = array_filter(
        $_SESSION['_gagal'] ?? [],
        fn($t) => $now - $t < $detik
    );
    return count($_SESSION['_gagal']) >= $maks;
}
function catat_login_gagal(): void
{
    $_SESSION['_gagal'][] = time();
}
