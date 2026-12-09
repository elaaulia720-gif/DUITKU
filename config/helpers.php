<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Helper Functions & Utilities
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';

// Escape HTML untuk mencegah XSS
function e($string) {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

// Format Angka ke Rupiah
function format_rupiah($amount, $withPrefix = true) {
    $formatted = number_format((float)$amount, 0, ',', '.');
    return $withPrefix ? 'Rp ' . $formatted : $formatted;
}

// Format Tanggal Bahasa Indonesia
function format_date_id($date_string) {
    if (!$date_string) return '-';
    $timestamp = strtotime($date_string);
    if (!$timestamp) return $date_string;
    
    $bulan_indo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $d = date('d', $timestamp);
    $m = (int)date('m', $timestamp);
    $y = date('Y', $timestamp);
    
    return $d . ' ' . $bulan_indo[$m] . ' ' . $y;
}

function format_month_id($month, $year) {
    $bulan_indo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return ($bulan_indo[(int)$month] ?? '') . ' ' . $year;
}

// Flash Messages
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Authentication Helpers
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    
    static $user_cache = null;
    if ($user_cache !== null && $user_cache['id'] == $_SESSION['user_id']) {
        return $user_cache;
    }
    
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("SELECT id, name, email, phone, avatar, currency, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_cache = $stmt->fetch();
        return $user_cache;
    } catch (PDOException $e) {
        return null;
    }
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk ke akun Anda terlebih dahulu.');
        redirect('/auth/login.php');
        exit;
    }
}

function redirect($path) {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header("Location: $path");
    } else {
        $clean_path = '/' . ltrim($path, '/');
        header("Location: " . BASE_URL . $clean_path);
    }
    exit;
}

// Seed Default Categories untuk pengguna baru
function seed_default_categories($user_id, $pdo) {
    $default_categories = [
        // Pemasukan
        ['name' => 'Gaji Utama', 'type' => 'income', 'icon' => 'bi-cash-stack', 'color' => '#C5A253'],
        ['name' => 'Bonus & THR', 'type' => 'income', 'icon' => 'bi-gift', 'color' => '#800020'],
        ['name' => 'Hasil Investasi', 'type' => 'income', 'icon' => 'bi-graph-up-arrow', 'color' => '#2E7D32'],
        ['name' => 'Bisnis & Penjualan', 'type' => 'income', 'icon' => 'bi-shop', 'color' => '#C5A253'],
        ['name' => 'Pemasukan Lainnya', 'type' => 'income', 'icon' => 'bi-wallet2', 'color' => '#4A0E1C'],
        // Pengeluaran
        ['name' => 'Makanan & Minuman', 'type' => 'expense', 'icon' => 'bi-cup-straw', 'color' => '#800020'],
        ['name' => 'Belanja Kebutuhan', 'type' => 'expense', 'icon' => 'bi-bag-heart', 'color' => '#C5A253'],
        ['name' => 'Transportasi', 'type' => 'expense', 'icon' => 'bi-car-front', 'color' => '#4A0E1C'],
        ['name' => 'Tagihan & Utilitas', 'type' => 'expense', 'icon' => 'bi-receipt', 'color' => '#D32F2F'],
        ['name' => 'Hiburan & Gaya Hidup', 'type' => 'expense', 'icon' => 'bi-controller', 'color' => '#6A1B9A'],
        ['name' => 'Kesehatan & Medis', 'type' => 'expense', 'icon' => 'bi-heart-pulse', 'color' => '#00897B'],
        ['name' => 'Pendidikan & Kursus', 'type' => 'expense', 'icon' => 'bi-book', 'color' => '#1976D2'],
        ['name' => 'Zakat & Donasi', 'type' => 'expense', 'icon' => 'bi-hand-thumbs-up', 'color' => '#F57C00'],
        ['name' => 'Pengeluaran Lainnya', 'type' => 'expense', 'icon' => 'bi-three-dots', 'color' => '#757575'],
    ];

    $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, type, icon, color) VALUES (?, ?, ?, ?, ?)");
    foreach ($default_categories as $cat) {
        $stmt->execute([$user_id, $cat['name'], $cat['type'], $cat['icon'], $cat['color']]);
    }

    // Default settings
    $stmt_set = $pdo->prepare("INSERT INTO user_settings (user_id, currency_symbol, currency_code, alert_threshold_percent) VALUES (?, 'Rp', 'IDR', 80) ON DUPLICATE KEY UPDATE user_id=user_id");
    $stmt_set->execute([$user_id]);
}

// Hitung Ringkasan Keuangan Pengguna
function get_financial_summary($user_id, $month = null, $year = null) {
    $pdo = get_db_connection();
    
    // Total Pemasukan & Pengeluaran All-Time
    $stmt_all = $pdo->prepare("SELECT 
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense
        FROM transactions WHERE user_id = ?");
    $stmt_all->execute([$user_id]);
    $all_time = $stmt_all->fetch();
    
    // Total Tabungan Tersimpan All-Time
    $stmt_savings = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_savings FROM savings_transactions WHERE user_id = ?");
    $stmt_savings->execute([$user_id]);
    $savings_data = $stmt_savings->fetch();
    
    $total_savings = (float)$savings_data['total_savings'];
    $total_income = (float)$all_time['total_income'];
    $total_expense = (float)$all_time['total_expense'];
    
    // Saldo Kas Bebas = Total Pemasukan - Total Pengeluaran - Total Tabungan Disimpan
    // Saldo Total Kekayaan = Saldo Kas Bebas + Total Tabungan = Total Pemasukan - Total Pengeluaran
    $free_balance = $total_income - $total_expense - $total_savings;
    $net_worth = $total_income - $total_expense;

    // Filter Periode Bulanan (jika diberikan)
    $monthly_stats = null;
    if ($month && $year) {
        $stmt_m = $pdo->prepare("SELECT 
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as month_income,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as month_expense
            FROM transactions 
            WHERE user_id = ? AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
        $stmt_m->execute([$user_id, $month, $year]);
        $monthly_stats = $stmt_m->fetch();

        // Tabungan bulan ini
        $stmt_ms = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as month_savings FROM savings_transactions WHERE user_id = ? AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
        $stmt_ms->execute([$user_id, $month, $year]);
        $monthly_stats['month_savings'] = (float)$stmt_ms->fetchColumn();
    }

    return [
        'total_income'  => $total_income,
        'total_expense' => $total_expense,
        'total_savings' => $total_savings,
        'free_balance'  => $free_balance,
        'net_worth'     => $net_worth,
        'monthly'       => $monthly_stats
    ];
}

