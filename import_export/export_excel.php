<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Ekspor Transaksi ke Excel (.xls / .xlsx kompatibel)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/simple_xlsx.php';

require_login();
$user_id = current_user_id();
$pdo = get_db_connection();

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$type = $_GET['type'] ?? '';

$where = ["t.user_id = :uid"];
$params = [':uid' => $user_id];

if (!empty($start_date)) {
    $where[] = "t.transaction_date >= :sdate";
    $params[':sdate'] = $start_date;
}
if (!empty($end_date)) {
    $where[] = "t.transaction_date <= :edate";
    $params[':edate'] = $end_date;
}
if (!empty($type) && in_array($type, ['income', 'expense'])) {
    $where[] = "t.type = :type";
    $params[':type'] = $type;
}

$where_clause = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT t.transaction_date, t.type, c.name as category_name, t.amount, t.description 
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE $where_clause
    ORDER BY t.transaction_date ASC, t.id ASC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$headers = ['Tanggal', 'Jenis Transaksi', 'Kategori Pos', 'Nominal (Rp)', 'Keterangan'];
$data = [];

foreach ($rows as $r) {
    $data[] = [
        'tanggal' => $r['transaction_date'],
        'jenis' => ($r['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran'),
        'kategori' => $r['category_name'] ?: 'Umum',
        'nominal' => (float)$r['amount'],
        'keterangan' => $r['description'] ?: '-'
    ];
}

$filename = 'transaksi_duitku_' . date('Ymd_His') . '.xls';
$title = 'LAPORAN TRANSAKSI KEUANGAN DUITKU - ' . date('d/m/Y H:i');

DuitkuSpreadsheet::exportExcel($filename, $title, $headers, $data);

