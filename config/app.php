<?php
/**
 * Konfigurasi Utama Aplikasi SmashCourt
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/smashcourt/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SmashCourt');
define('APP_TAGLINE', 'Sistem Manajemen & Booking Lapangan Badminton Modern');
define('BASE_URL', '/smashcourt');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/assets/uploads');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
define('BOOKING_EXPIRE_HOURS', 2);

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/rbac.php';

// Cek otomatis booking pending yang melewati batas waktu 2 jam
expire_pending_bookings($pdo);

