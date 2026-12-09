<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Template Header & Navigasi Atas
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';

// Pastikan pengguna sudah login untuk halaman dalam
require_login();
$user = current_user();
$page_title = $page_title ?? 'Dashboard Keuangan';
$current_page = $current_page ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - DUITKU Luxury Finance</title>
    
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>👑</text></svg>">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom Luxury Elegant CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="app-wrapper">
    <!-- Sidebar Navigasi -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Konten Utama -->
    <div class="app-main">
        <!-- Top Navbar -->
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-sm btn-outline-burgundy d-lg-none" id="sidebarToggle" title="Buka Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-md-block">
                    <span class="text-muted small">Selamat Datang di</span>
                    <h6 class="mb-0 fw-bold text-burgundy" style="color: var(--color-burgundy-dark); font-family: var(--font-brand);">DUITKU PRIVATE WEALTH</h6>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- Smart Financial Advice Notification Icon -->
                <a href="<?= BASE_URL ?>/feedback/advice.php" class="btn btn-sm btn-outline-gold d-flex align-items-center gap-2" title="Saran Finansial Otomatis">
                    <i class="bi bi-lightbulb-fill text-warning"></i>
                    <span class="d-none d-sm-inline small">Saran Finansial</span>
                </a>

                <!-- Quick Action Tambah Transaksi -->
                <a href="<?= BASE_URL ?>/transactions/create.php" class="btn btn-sm btn-gold d-flex align-items-center gap-1 shadow-sm">
                    <i class="bi bi-plus-circle"></i>
                    <span class="d-none d-sm-inline">Transaksi Baru</span>
                </a>

                <!-- User Dropdown Menu -->
                <div class="dropdown">
                    <div class="user-profile-badge dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="user-avatar-circle">
                            <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="d-none d-sm-block text-start">
                            <div class="fw-semibold small text-truncate" style="max-width: 130px; color: var(--color-burgundy-dark);">
                                <?= e($user['name'] ?? 'Pengguna') ?>
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                <?= e($user['email'] ?? '') ?>
                            </div>
                        </div>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" style="border-radius: 10px;">
                        <li><h6 class="dropdown-header text-uppercase small text-gold" style="color: var(--color-gold);">Akun Pribadi</h6></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/auth/profile.php"><i class="bi bi-person-gear me-2 text-burgundy"></i> Profil & Pengaturan</a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/feedback/index.php"><i class="bi bi-chat-heart me-2 text-gold"></i> Saran & Tanggapan</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar Akun</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Flash Alert Message -->
        <div class="px-4 pt-3">
            <?php require_once __DIR__ . '/alert.php'; ?>
        </div>

        <!-- Wadah Konten Dinamis -->
        <main class="app-content">

