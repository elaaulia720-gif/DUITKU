<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Hapus Kategori
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    set_flash('danger', 'Token CSRF tidak valid.');
    redirect('/categories/index.php');
}

if ($id <= 0) {
    set_flash('danger', 'ID kategori tidak valid.');
    redirect('/categories/index.php');
}

try {
    $pdo = get_db_connection();

    // Periksa apakah kategori sedang digunakan pada transaksi
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE category_id = ? AND user_id = ?");
    $stmt_check->execute([$id, $user_id]);
    $usage_count = (int)$stmt_check->fetchColumn();

    if ($usage_count > 0) {
        set_flash('warning', "Kategori tidak dapat dihapus karena masih digunakan oleh $usage_count transaksi. Silakan ubah atau hapus transaksi terkait terlebih dahulu.");
    } else {
        $stmt_del = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        $stmt_del->execute([$id, $user_id]);
        set_flash('success', 'Kategori berhasil dihapus.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus kategori: ' . $e->getMessage());
}

redirect('/categories/index.php');

