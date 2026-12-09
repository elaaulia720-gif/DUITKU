<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Edit Target Tabungan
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
    $target_amount_raw = $_POST['target_amount'] ?? '0';
    $target_amount = (float)str_replace(['.', ',', 'Rp', ' '], '', $target_amount_raw);
    $target_date = !empty($_POST['target_date']) ? $_POST['target_date'] : null;
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');

    if ($id <= 0 || empty($name) || $target_amount <= 0) {
        set_flash('danger', 'Data target tabungan tidak lengkap atau nominal tidak valid.');
        redirect('/savings/index.php');
    }

    if (!in_array($status, ['active', 'achieved', 'cancelled'])) {
        $status = 'active';
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("UPDATE savings_goals SET name = ?, target_amount = ?, target_date = ?, status = ?, notes = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$name, $target_amount, $target_date, $status, $notes, $id, $user_id]);

        set_flash('success', 'Target tabungan <strong>' . e($name) . '</strong> berhasil diperbarui.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal memperbarui target tabungan: ' . $e->getMessage());
    }
}

redirect('/savings/index.php');

