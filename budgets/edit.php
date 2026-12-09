<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Edit Anggaran
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $month = (int)($_POST['month'] ?? date('n'));
    $year = (int)($_POST['year'] ?? date('Y'));
    $amount_raw = $_POST['amount'] ?? '0';
    $amount = (float)str_replace(['.', ',', 'Rp', ' '], '', $amount_raw);

    if ($id <= 0 || $amount <= 0) {
        set_flash('danger', 'ID atau nominal anggaran tidak valid.');
        redirect("/budgets/index.php?month=$month&year=$year");
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("UPDATE budgets SET amount = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$amount, $id, $user_id]);

        set_flash('success', 'Plafon anggaran berhasil diperbarui menjadi ' . format_rupiah($amount) . '.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal memperbarui anggaran: ' . $e->getMessage());
    }

    redirect("/budgets/index.php?month=$month&year=$year");
}

redirect('/budgets/index.php');

