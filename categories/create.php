<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Tambah Kategori
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'expense';
    $icon = trim($_POST['icon'] ?? 'bi-tag');
    $color = trim($_POST['color'] ?? '#C5A253');

    if (empty($name)) {
        set_flash('danger', 'Nama kategori tidak boleh kosong.');
        redirect('/categories/index.php');
    }

    if (!in_array($type, ['income', 'expense'])) {
        $type = 'expense';
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, type, icon, color) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $name, $type, $icon, $color]);

        set_flash('success', 'Kategori <strong>' . e($name) . '</strong> berhasil ditambahkan.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal menambahkan kategori: ' . $e->getMessage());
    }
}

redirect('/categories/index.php');

