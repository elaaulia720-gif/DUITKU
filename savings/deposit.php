<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Setoran Tabungan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $goal_id = (int)($_POST['savings_goal_id'] ?? 0);
    $amount_raw = $_POST['amount'] ?? '0';
    $amount = (float)str_replace(['.', ',', 'Rp', ' '], '', $amount_raw);
    $transaction_date = trim($_POST['transaction_date'] ?? date('Y-m-d'));
    $notes = trim($_POST['notes'] ?? '');

    if ($goal_id <= 0 || $amount <= 0 || empty($transaction_date)) {
        set_flash('danger', 'Data setoran tabungan tidak valid atau nominal 0.');
        redirect('/savings/index.php');
    }

    try {
        $pdo = get_db_connection();

        // Cek validitas target tabungan milik user
        $stmt_g = $pdo->prepare("SELECT id, name, target_amount, current_amount, status FROM savings_goals WHERE id = ? AND user_id = ?");
        $stmt_g->execute([$goal_id, $user_id]);
        $goal = $stmt_g->fetch();

        if (!$goal) {
            set_flash('danger', 'Target tabungan tidak ditemukan.');
            redirect('/savings/index.php');
        }

        // Mulai database transaction untuk konsistensi
        $pdo->beginTransaction();

        // 1. Simpan setoran ke savings_transactions
        $stmt_in = $pdo->prepare("INSERT INTO savings_transactions (user_id, savings_goal_id, amount, transaction_date, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt_in->execute([$user_id, $goal_id, $amount, $transaction_date, $notes]);

        // 2. Hitung total baru yang tersimpan pada goal
        $new_current = (float)$goal['current_amount'] + $amount;
        $new_status = ($new_current >= (float)$goal['target_amount']) ? 'achieved' : $goal['status'];

        $stmt_up = $pdo->prepare("UPDATE savings_goals SET current_amount = ?, status = ? WHERE id = ?");
        $stmt_up->execute([$new_current, $new_status, $goal_id]);

        $pdo->commit();

        if ($new_status === 'achieved' && $goal['status'] !== 'achieved') {
            set_flash('success', '🎉 <strong>Selamat!</strong> Anda telah mencapai 100% target tabungan untuk <strong>' . e($goal['name']) . '</strong> sebesar ' . format_rupiah($goal['target_amount']) . '!');
        } else {
            set_flash('success', 'Setoran tabungan sebesar ' . format_rupiah($amount) . ' untuk <strong>' . e($goal['name']) . '</strong> berhasil dicatat.');
        }

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal mencatat setoran: ' . $e->getMessage());
    }
}

redirect('/savings/index.php');

