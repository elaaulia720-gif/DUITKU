<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Template Sidebar Burgundy & Gold
 */
$current_page = $current_page ?? 'dashboard';
?>
<aside class="app-sidebar">
    <!-- Sidebar Header / Brandddd -->
    <div class="sidebar-header">
        <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none d-block">
            <div class="sidebar-brand-icon">
                <i class="bi bi-gem"></i>
            </div>
            <h1 class="sidebar-brand-name">DUITKU</h1>
            <p class="sidebar-brand-subtitle">CATATAN KEUANGAN PRIBADI</p>
        </a>
    </div>

    <!-- Sidebar Navigation -->
    <nav class="sidebar-menu">
        <div class="nav-section-title">Navigasi Utama</div>
        <a href="<?= BASE_URL ?>/index.php" class="sidebar-nav-link <?= ($current_page === 'dashboard') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-section-title">Manajemen Kas</div>
        <a href="<?= BASE_URL ?>/transactions/index.php" class="sidebar-nav-link <?= ($current_page === 'transactions') ? 'active' : '' ?>">
            <i class="bi bi-arrow-left-right"></i>
            <span>Transaksi</span>
        </a>
        <a href="<?= BASE_URL ?>/categories/index.php" class="sidebar-nav-link <?= ($current_page === 'categories') ? 'active' : '' ?>">
            <i class="bi bi-tags"></i>
            <span>Kategori</span>
        </a>

        <div class="nav-section-title">Perencanaan Finansial</div>
        <a href="<?= BASE_URL ?>/budgets/index.php" class="sidebar-nav-link <?= ($current_page === 'budgets') ? 'active' : '' ?>">
            <i class="bi bi-pie-chart"></i>
            <span>Anggaran Bulanan</span>
        </a>
        <a href="<?= BASE_URL ?>/savings/index.php" class="sidebar-nav-link <?= ($current_page === 'savings') ? 'active' : '' ?>">
            <i class="bi bi-piggy-bank"></i>
            <span>Target Tabungan</span>
        </a>

        <div class="nav-section-title">Laporan & Data</div>
        <a href="<?= BASE_URL ?>/reports/index.php" class="sidebar-nav-link <?= ($current_page === 'reports') ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan Keuangan</span>
        </a>
        <a href="<?= BASE_URL ?>/import_export/index.php" class="sidebar-nav-link <?= ($current_page === 'import_export') ? 'active' : '' ?>">
            <i class="bi bi-cloud-arrow-up-down"></i>
            <span>Import & Export</span>
        </a>

        <div class="nav-section-title">Wawasan & Dukungan</div>
        <a href="<?= BASE_URL ?>/feedback/advice.php" class="sidebar-nav-link <?= ($current_page === 'advice') ? 'active' : '' ?>">
            <i class="bi bi-stars"></i>
            <span>Saran Keuangan Cerdas</span>
        </a>
        <a href="<?= BASE_URL ?>/feedback/index.php" class="sidebar-nav-link <?= ($current_page === 'feedback') ? 'active' : '' ?>">
            <i class="bi bi-chat-square-quote"></i>
            <span>Saran & Tanggapan</span>
        </a>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/auth/profile.php" class="sidebar-nav-link mb-2 <?= ($current_page === 'profile') ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i>
            <span>Pengaturan Akun</span>
        </a>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="sidebar-nav-link text-danger" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
            <i class="bi bi-box-arrow-left text-danger"></i>
            <span>Keluar Akun</span>
        </a>
    </div>
</aside>

