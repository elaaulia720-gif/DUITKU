<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Proses Tambah / Set Anggaran
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $category_id = (int)($_POST['category_id'] ?? 0);
    $month = (int)($_POST['month'] ?? date('n'));
    $year = (int)($_POST['year'] ?? date('Y'));
    $amount_raw = $_POST['amount'] ?? '0';
    $amount = (float)str_replace(['.', ',', 'Rp', ' '], '', $amount_raw);

    if ($category_id <= 0 || $amount <= 0) {
        set_flash('danger', 'Kategori dan nominal anggaran harus valid.');
        redirect("/budgets/index.php?month=$month&year=$year");
    }

    try {
        $pdo = get_db_connection();

        // Validasi kepemilikan kategori
        $stmt_c = $pdo->prepare("SELECT name FROM categories WHERE id = ? AND user_id = ? AND type = 'expense'");
        $stmt_c->execute([$category_id, $user_id]);
        $cat = $stmt_c->fetch();

        if (!$cat) {
            set_flash('danger', 'Kategori pengeluaran tidak ditemukan.');
            redirect("/budgets/index.php?month=$month&year=$year");
        }

        // Upsert budget
        $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category_id, month, year, amount) 
                               VALUES (?, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE amount = VALUES(amount)");
        $stmt->execute([$user_id, $category_id, $month, $year, $amount]);

        set_flash('success', 'Anggaran untuk <strong>' . e($cat['name']) . '</strong> sebesar ' . format_rupiah($amount) . ' berhasil disimpan.');
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal menyimpan anggaran: ' . $e->getMessage());
    }

    redirect("/budgets/index.php?month=$month&year=$year");
}

redirect('/budgets/index.php');

