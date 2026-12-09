<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Konfigurasi Database PDO
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'duitku_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function get_db_connection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Jika database belum dibuat, arahkan ke panduan setup
            if ($e->getCode() === 1049) {
                // Unknown database
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/setup.php');
                exit;
            }
            die("Koneksi Database Gagal: " . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}

