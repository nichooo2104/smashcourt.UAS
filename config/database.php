<?php
/**
 * Konfigurasi Koneksi Database PDO (MySQL / MariaDB)
 */

$httpHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
$isLocal = PHP_SAPI === 'cli'
    || str_contains($httpHost, 'localhost')
    || str_contains($httpHost, '127.0.0.1');

if ($isLocal) {
    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', '3306');
    define('DB_NAME', 'smashcourt');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // Konfigurasi Hosting (InfinityFree)
    define('DB_HOST', 'sql113.infinityfree.com');
    define('DB_PORT', '3306');
    define('DB_NAME', 'if0_43646323_smashcourt');
    define('DB_USER', 'if0_43646323');
    define('DB_PASS', 'ISI_PASSWORD_MYSQL_ANDA');
}
define('DB_CHARSET', 'utf8mb4');

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        http_response_code(500);
        die('Koneksi database gagal. Pastikan layanan MySQL XAMPP aktif dan database "smashcourt" sudah di-import.');
    }

    return $pdo;
}

$pdo = get_pdo();

