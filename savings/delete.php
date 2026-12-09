<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Hapus Target Tabungan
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
    redirect('/savings/index.php');
}

if ($id <= 0) {
    set_flash('danger', 'ID target tidak valid.');
    redirect('/savings/index.php');
}

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("DELETE FROM savings_goals WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);

    set_flash('success', 'Target tabungan dan riwayat setorannya berhasil dihapus.');
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus target tabungan: ' . $e->getMessage());
}

redirect('/savings/index.php');

