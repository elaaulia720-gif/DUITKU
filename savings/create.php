<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Buat Target Tabungan Baru
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $target_amount_raw = $_POST['target_amount'] ?? '0';
    $target_amount = (float)str_replace(['.', ',', 'Rp', ' '], '', $target_amount_raw);
    $target_date = !empty($_POST['target_date']) ? $_POST['target_date'] : null;
    $notes = trim($_POST['notes'] ?? '');

    if (empty($name) || $target_amount <= 0) {
        set_flash('danger', 'Nama target dan nominal target harus diisi dengan benar.');
        redirect('/savings/index.php');
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("INSERT INTO savings_goals (user_id, name, target_amount, current_amount, target_date, status, notes) VALUES (?, ?, ?, 0.00, ?, 'active', ?)");
        $stmt->execute([$user_id, $name, $target_amount, $target_date, $notes]);

        set_flash('success', 'Target impian <strong>' . e($name) . '</strong> sebesar ' . format_rupiah($target_amount) . ' berhasil dibuat!');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal membuat target tabungan: ' . $e->getMessage());
    }
}

redirect('/savings/index.php');

