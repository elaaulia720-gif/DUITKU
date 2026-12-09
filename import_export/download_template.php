<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Unduh Berkas Template Excel (.xlsx) atau CSV (.csv)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';

require_login();

$type = strtolower($_GET['type'] ?? 'csv');

if ($type === 'xlsx') {
    $file = ROOT_PATH . '/templates/template_transaksi.xlsx';
    $download_name = 'template_transaksi_duitku.xlsx';
    $content_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
} else {
    $file = ROOT_PATH . '/templates/template_transaksi.csv';
    $download_name = 'template_transaksi_duitku.csv';
    $content_type = 'text/csv; charset=UTF-8';
}

if (!file_exists($file)) {
    die("File template tidak ditemukan.");
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $download_name . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;

