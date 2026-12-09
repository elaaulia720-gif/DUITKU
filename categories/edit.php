<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Edit Kategori
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'expense';
    $icon = trim($_POST['icon'] ?? 'bi-tag');
    $color = trim($_POST['color'] ?? '#C5A253');

    if (empty($name) || $id <= 0) {
        set_flash('danger', 'Nama kategori atau ID tidak valid.');
        redirect('/categories/index.php');
    }

    if (!in_array($type, ['income', 'expense'])) {
        $type = 'expense';
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, type = ?, icon = ?, color = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$name, $type, $icon, $color, $id, $user_id]);

        set_flash('success', 'Kategori <strong>' . e($name) . '</strong> berhasil diperbarui.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal memperbarui kategori: ' . $e->getMessage());
    }
}

redirect('/categories/index.php');

