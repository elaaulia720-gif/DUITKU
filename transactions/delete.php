<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Hapus Transaksi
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
    redirect('/transactions/index.php');
}

if ($id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect('/transactions/index.php');
}

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Transaksi berhasil dihapus.');
    } else {
        set_flash('warning', 'Transaksi tidak ditemukan atau sudah dihapus.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus transaksi: ' . $e->getMessage());
}

redirect('/transactions/index.php');

