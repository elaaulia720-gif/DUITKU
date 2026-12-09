<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Ekspor Transaksi ke File CSV (UTF-8 BOM)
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

$headers = ['tanggal', 'jenis_transaksi', 'kategori', 'nominal', 'keterangan'];
$data = [];

foreach ($rows as $r) {
    $data[] = [
        $r['transaction_date'],
        ($r['type'] === 'income' ? 'pemasukan' : 'pengeluaran'),
        $r['category_name'] ?: 'Umum',
        (float)$r['amount'],
        $r['description'] ?: '-'
    ];
}

$filename = 'transaksi_duitku_' . date('Ymd_His') . '.csv';
DuitkuSpreadsheet::exportCSV($filename, $headers, $data);

