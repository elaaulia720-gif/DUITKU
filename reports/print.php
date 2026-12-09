<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Format Cetak & Ekspor PDF Laporan Keuangan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

require_login();
$user = current_user();
$user_id = current_user_id();
$pdo = get_db_connection();

$period_type = $_GET['period'] ?? 'this_month';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Ambil Statistik
$stmt_sum = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_inc,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_exp,
    COUNT(id) as total_tx
    FROM transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?");
$stmt_sum->execute([$user_id, $start_date, $end_date]);
$stats = $stmt_sum->fetch();

$total_inc = (float)$stats['total_inc'];
$total_exp = (float)$stats['total_exp'];
$net_balance = $total_inc - $total_exp;

// Ambil Rincian Transaksi
$stmt_tx = $pdo->prepare("SELECT t.*, c.name as category_name 
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.transaction_date BETWEEN ? AND ?
    ORDER BY t.transaction_date ASC, t.id ASC");
$stmt_tx->execute([$user_id, $start_date, $end_date]);
$transactions = $stmt_tx->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - <?= e($user['name']) ?> (<?= date('d/m/Y', strtotime($start_date)) ?> - <?= date('d/m/Y', strtotime($end_date)) ?>)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #FFFFFF;
            font-family: 'Times New Roman', Times, serif;
            color: #222;
            padding: 20px;
        }
        .report-header {
            border-bottom: 3px double #800020;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: bold;
            color: #800020;
            letter-spacing: 2px;
        }
        .brand-subtitle {
            font-size: 11px;
            color: #C5A253;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .stat-box {
            border: 1px solid #D8D2C4;
            border-radius: 6px;
            padding: 12px 16px;
            background: #FDFBF7;
        }
        .table-print th {
            background-color: #800020 !important;
            color: #FFFFFF !important;
            font-size: 11px;
            text-transform: uppercase;
            padding: 8px 10px;
        }
        .table-print td {
            font-size: 11px;
            padding: 7px 10px;
            border-bottom: 1px solid #E5DFD5;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

<div class="container-fluid" style="max-width: 900px;">
    <!-- Tombol Aksi Layar (Bukan Cetak) -->
    <div class="no-print d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded-3 border">
        <div>
            <a href="<?= BASE_URL ?>/reports/index.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke Aplikasi
            </a>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-primary">
                <i class="bi bi-printer me-1"></i> Cetak / Simpan sebagai PDF
            </button>
        </div>
    </div>

    <!-- Header Dokumen Laporan -->
    <div class="report-header d-flex justify-content-between align-items-end">
        <div>
            <div class="brand-title">DUITKU &bull; LUXURY WEALTH</div>
            <div class="brand-subtitle">Private Personal Financial Report</div>
            <div class="small text-muted mt-1">Dicetak pada: <?= date('d/m/Y H:i') ?> WIB</div>
        </div>
        <div class="text-end">
            <h5 class="mb-0 fw-bold" style="color: #800020;">LAPORAN KEUANGAN RESMI</h5>
            <div class="small fw-semibold text-secondary">
                Periode: <?= date('d/m/Y', strtotime($start_date)) ?> &mdash; <?= date('d/m/Y', strtotime($end_date)) ?>
            </div>
            <div class="small text-muted">Pemilik Akun: <strong><?= e($user['name']) ?></strong> (<?= e($user['email']) ?>)</div>
        </div>
    </div>

    <!-- Ringkasan Neraca Saldo -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="stat-box">
                <div class="small text-muted text-uppercase">Total Pemasukan</div>
                <h5 class="fw-bold text-success mb-0"><?= format_rupiah($total_inc) ?></h5>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-box">
                <div class="small text-muted text-uppercase">Total Pengeluaran</div>
                <h5 class="fw-bold text-danger mb-0"><?= format_rupiah($total_exp) ?></h5>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-box">
                <div class="small text-muted text-uppercase">Saldo Kas Bersih (Net)</div>
                <h5 class="fw-bold <?= $net_balance >= 0 ? 'text-success' : 'text-danger' ?> mb-0">
                    <?= format_rupiah($net_balance) ?>
                </h5>
            </div>
        </div>
    </div>

    <!-- Rincian Transaksi -->
    <h6 class="fw-bold text-uppercase mb-2" style="color: #800020; letter-spacing: 1px;">Rincian Transaksi Pembukuan</h6>
    <table class="table table-print mb-4">
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">No</th>
                <th style="width: 90px;">Tanggal</th>
                <th style="width: 100px;">Jenis</th>
                <th style="width: 150px;">Kategori</th>
                <th>Keterangan / Pos</th>
                <th class="text-end" style="width: 140px;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">Tidak ada transaksi pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($transactions as $t): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></td>
                        <td>
                            <strong style="color: <?= $t['type'] === 'income' ? '#2E7D32' : '#C62828' ?>;">
                                <?= $t['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?>
                            </strong>
                        </td>
                        <td><?= e($t['category_name']) ?></td>
                        <td><?= e($t['description'] ?: '-') ?></td>
                        <td class="text-end fw-bold" style="color: <?= $t['type'] === 'income' ? '#2E7D32' : '#C62828' ?>;">
                            <?= ($t['type'] === 'income' ? '+' : '-') ?> <?= format_rupiah($t['amount'], false) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr style="background: #F8F5ED; font-weight: bold;">
                <td colspan="5" class="text-end text-uppercase">Surplus / Defisit Kas Akhir:</td>
                <td class="text-end <?= $net_balance >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= format_rupiah($net_balance) ?>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Tanda Tangan & Pernyataan -->
    <div class="row pt-4 mt-5">
        <div class="col-6">
            <div class="small text-muted">Catatan Keuangan:</div>
            <p class="small text-secondary fst-italic">
                Laporan ini dibuat dan diarsipkan secara otomatis melalui sistem pencatatan keuangan pribadi DUITKU dengan integritas data berbasis database terenkripsi.
            </p>
        </div>
        <div class="col-6 text-end">
            <div class="small text-muted mb-4">Pemilik Akun & Penanggung Jawab,</div>
            <div style="height: 50px;"></div>
            <div class="fw-bold" style="color: #800020;"><?= e($user['name']) ?></div>
            <div class="small text-muted">ID: #<?= str_pad($user['id'], 5, '0', STR_PAD_LEFT) ?></div>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function() {
    // Otomatis buka dialog cetak jika parameter print=true diberikan
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('auto') === '1') {
        window.print();
    }
});
</script>

</body>
</html>

