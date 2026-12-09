<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Konfigurasi Aplikasi & Session
 */

// Aktifkan error reporting untuk pengembangan (bisa dimatikan saat production)
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Set timezone Indonesia (WIB)
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi session yang aman
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Auto-detect Base URL
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    
    // Hitung direktori relatif terhadap web root
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    
    // Cari lokasi root aplikasi (folder APLIKASI_BUTIK atau root jika virtual host)
    // Jika script berjalan di subfolder seperti /transactions/index.php, kita potong ke root
    $current_dir = str_replace('\\', '/', __DIR__);
    $root_dir = dirname($current_dir); // d:/APLIKASI_BUTIK
    
    $doc_root = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) : '';
    
    if (!empty($doc_root) && strpos($root_dir, $doc_root) === 0) {
        $subpath = substr($root_dir, strlen($doc_root));
        $base_url = rtrim($protocol . $host . $subpath, '/');
    } else {
        // Fallback: deteksi berdasarkan request URI
        $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        if (preg_match('#^(/[^/]+)#', $request_uri, $matches)) {
            $base_url = rtrim($protocol . $host . $matches[1], '/');
        } else {
            $base_url = rtrim($protocol . $host, '/');
        }
    }

    define('BASE_URL', $base_url);
    define('ROOT_PATH', dirname(__DIR__));
}

// CSRF Token Helpers
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_token() {
    return $_SESSION['csrf_token'] ?? '';
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        header('HTTP/1.1 403 Forbidden');
        die('Akses ditolak: Validasi CSRF Token gagal. Silakan muat ulang halaman.');
    }
    return true;
}

