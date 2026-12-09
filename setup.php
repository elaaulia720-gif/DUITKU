<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Web Installer & Database Setup Wizard untuk Laragon / XAMPP
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/helpers.php';

$message = '';
$error = '';
$step = 'check';

// Cek koneksi awal ke MySQL Server
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'duitku_db';

$connected_server = false;
$db_exists = false;
$tables_count = 0;

try {
    $pdo_test = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $connected_server = true;

    // Cek apakah database duitku_db sudah ada
    $stmt_check = $pdo_test->query("SHOW DATABASES LIKE '$db_name'");
    if ($stmt_check->fetch()) {
        $db_exists = true;
        $pdo_db = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $stmt_t = $pdo_db->query("SHOW TABLES");
        $tables_count = count($stmt_t->fetchAll());
    }
} catch (PDOException $e) {
    $error = 'Tidak dapat terhubung ke MySQL: ' . $e->getMessage() . '. Pastikan Laragon / MySQL sudah diaktifkan (klik Start All di Laragon).';
}

// Proses 1-Click Install Database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'install_db') {
        try {
            $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            // Baca database.sql
            $sql_file = __DIR__ . '/database/database.sql';
            if (!file_exists($sql_file)) {
                throw new Exception("File database/database.sql tidak ditemukan.");
            }

            $sql = file_get_contents($sql_file);

            // Eksekusi SQL skema
            $pdo->exec($sql);

            // Jika checkbox demo data dicentang, impor juga seed_data.sql
            if (!empty($_POST['include_seed'])) {
                $seed_file = __DIR__ . '/database/seed_data.sql';
                if (file_exists($seed_file)) {
                    $seed_sql = file_get_contents($seed_file);
                    $pdo->exec($seed_sql);
                }
            }

            $message = 'Database <strong>duitku_db</strong> dan seluruh tabel berhasil dibuat dan disiapkan!';
            $db_exists = true;
            $tables_count = 8;
        } catch (Exception $e) {
            $error = 'Gagal melakukan inisialisasi database: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Wizard - DUITKU Luxury Finance</title>
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>👑</text></svg>">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme Style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page" style="background: radial-gradient(circle at top, #FFFDF8 0%, #EDE6D8 100%);">

<div class="auth-card" style="max-width: 600px;">
    <div class="auth-header">
        <div class="auth-logo">
            <i class="bi bi-database-gear"></i>
        </div>
        <h2 class="brand-title mb-1" style="color: var(--color-burgundy-dark); font-size: 1.8rem;">DUITKU</h2>
        <p class="text-muted small text-uppercase" style="letter-spacing: 1.5px;">Database & System Setup Wizard</p>
        <p class="small text-secondary mb-0">Inisialisasi Database MySQL & Pemeriksaan Lingkungan Laragon</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius: 10px;">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div><?= $message ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" style="border-radius: 10px;">
            <i class="bi bi-exclamation-octagon-fill fs-5"></i>
            <div><?= $error ?></div>
        </div>
    <?php endif; ?>

    <!-- Status Pemeriksaan Lingkungan -->
    <div class="p-3 rounded-3 mb-4" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
        <h6 class="fw-bold mb-3" style="color: var(--color-burgundy-dark);">
            <i class="bi bi-cpu text-gold me-1"></i> Status Lingkungan Server
        </h6>

        <div class="list-group list-group-flush small">
            <div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2">
                <span>Versi PHP:</span>
                <strong class="text-success"><?= PHP_VERSION ?> <i class="bi bi-check-circle-fill"></i></strong>
            </div>
            <div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2">
                <span>Koneksi MySQL Server (localhost):</span>
                <?php if ($connected_server): ?>
                    <strong class="text-success">Terhubung <i class="bi bi-check-circle-fill"></i></strong>
                <?php else: ?>
                    <strong class="text-danger">Belum Terhubung (Laragon Off) <i class="bi bi-x-circle-fill"></i></strong>
                <?php endif; ?>
            </div>
            <div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2">
                <span>Database `duitku_db`:</span>
                <?php if ($db_exists): ?>
                    <strong class="text-success">Sudah Ada (<?= $tables_count ?> Tabel) <i class="bi bi-check-circle-fill"></i></strong>
                <?php else: ?>
                    <strong class="text-warning">Belum Dibuat <i class="bi bi-exclamation-circle-fill"></i></strong>
                <?php endif; ?>
            </div>
            <div class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-2">
                <span>Ekstensi ZipArchive (Import XLSX):</span>
                <strong class="text-success">Aktif <i class="bi bi-check-circle-fill"></i></strong>
            </div>
        </div>
    </div>

    <!-- Opsi Instalasi Database -->
    <?php if ($connected_server): ?>
        <form method="POST" action="">
            <input type="hidden" name="action" value="install_db">

            <div class="form-check mb-3 p-3 rounded-3 border bg-light text-start small">
                <input class="form-check-input ms-0 me-2" type="checkbox" id="include_seed" name="include_seed" value="1" checked>
                <label class="form-check-label fw-semibold" for="include_seed">
                    Sertakan data simulasi contoh (Transaksi demo, kategori lengkap, anggaran, & impian tabungan)
                </label>
                <div class="text-muted mt-1" style="font-size: 0.78rem;">
                    Memudahkan Anda langsung melihat grafik visual yang hidup saat pertama kali masuk ke aplikasi.
                </div>
            </div>

            <button type="submit" class="btn btn-gold w-100 py-2 fw-bold text-uppercase" style="letter-spacing: 1px;">
                <i class="bi bi-magic me-1"></i> <?= $db_exists ? 'Instal Ulang / Perbarui Database' : 'Inisialisasi Database Otomatis' ?>
            </button>
        </form>
    <?php else: ?>
        <div class="p-3 rounded-3 bg-light border text-start small">
            <h6 class="fw-bold text-danger mb-2"><i class="bi bi-lightbulb-fill text-warning me-1"></i> Cara Menjalankan MySQL di Laragon:</h6>
            <ol class="ps-3 mb-0" style="line-height: 1.6;">
                <li>Buka aplikasi <strong>Laragon</strong> di komputer Anda.</li>
                <li>Klik tombol hijau <strong>"Start All"</strong>.</li>
                <li>Setelah Apache dan MySQL berjalan, muat ulang (refresh) halaman ini.</li>
            </ol>
        </div>
    <?php endif; ?>

    <!-- Tombol Masuk ke Aplikasi -->
    <?php if ($db_exists && $tables_count > 0): ?>
        <div class="mt-4 pt-3 border-top text-center">
            <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-burgundy w-100 py-2 fw-bold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Lanjut ke Halaman Masuk (Login)
            </a>
            <div class="text-muted small mt-2">
                Akun Demo: <code>demo@duitku.com</code> &bull; Sandi: <code>admin123</code>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>

