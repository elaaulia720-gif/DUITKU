<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Laporan Keuangan (Harian, Mingguan, Bulanan, Tahunan, Kustom)
 */
$page_title = 'Laporan Keuangan';
$current_page = 'reports';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Preset filter
$period_type = $_GET['period'] ?? 'this_month';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

$today = date('Y-m-d');

if ($period_type === 'today') {
    $start_date = $today;
    $end_date = $today;
    $period_label = 'Hari Ini (' . format_date_id($today) . ')';
} elseif ($period_type === 'this_week') {
    $start_date = date('Y-m-d', strtotime('monday this week'));
    $end_date = date('Y-m-d', strtotime('sunday this week'));
    $period_label = 'Minggu Ini (' . date('d/m', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)) . ')';
} elseif ($period_type === 'this_month') {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
    $period_label = 'Bulan Ini (' . format_month_id(date('n'), date('Y')) . ')';
} elseif ($period_type === 'this_year') {
    $start_date = date('Y-01-01');
    $end_date = date('Y-12-31');
    $period_label = 'Tahun Ini (' . date('Y') . ')';
} elseif ($period_type === 'custom') {
    if (empty($start_date)) $start_date = date('Y-m-01');
    if (empty($end_date)) $end_date = date('Y-m-t');
    $period_label = 'Rentang: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date));
} else {
    $period_type = 'this_month';
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
    $period_label = 'Bulan Ini (' . format_month_id(date('n'), date('Y')) . ')';
}

// 1. Ambil Total Pemasukan & Pengeluaran pada Periode Terpilih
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

// 2. Ambil Rincian Transaksi
$stmt_tx = $pdo->prepare("SELECT t.*, c.name as category_name, c.icon as category_icon, c.color as category_color 
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.transaction_date BETWEEN ? AND ?
    ORDER BY t.transaction_date ASC, t.id ASC");
$stmt_tx->execute([$user_id, $start_date, $end_date]);
$transactions = $stmt_tx->fetchAll();

// 3. Ambil Rincian Pengeluaran per Kategori untuk Periode Ini
$stmt_cat_sum = $pdo->prepare("SELECT c.name, c.color, SUM(t.amount) as total_amount, COUNT(t.id) as item_count
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.type = 'expense' AND t.transaction_date BETWEEN ? AND ?
    GROUP BY c.id, c.name, c.color
    ORDER BY total_amount DESC");
$stmt_cat_sum->execute([$user_id, $start_date, $end_date]);
$category_breakdown = $stmt_cat_sum->fetchAll();

// 4. Data Chart Harian / Periodik untuk Grafik Perkembangan Keuangan
$timeline_data = [];
foreach ($transactions as $t) {
    $d = $t['transaction_date'];
    if (!isset($timeline_data[$d])) {
        $timeline_data[$d] = ['income' => 0, 'expense' => 0];
    }
    if ($t['type'] === 'income') {
        $timeline_data[$d]['income'] += (float)$t['amount'];
    } else {
        $timeline_data[$d]['expense'] += (float)$t['amount'];
    }
}

$chart_dates = array_keys($timeline_data);
$chart_incomes = array_map(function($d) { return $d['income']; }, $timeline_data);
$chart_expenses = array_map(function($d) { return $d['expense']; }, $timeline_data);
?>

<!-- Header Laporan & Preset Tabs -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-file-earmark-bar-graph text-gold me-2"></i>Laporan Keuangan</h3>
        <p class="text-muted small mb-0">Analisis komprehensif pemasukan, pengeluaran, dan neraca kas Anda</p>
    </div>

    <!-- Tombol Cetak & Ekspor -->
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/reports/print.php?period=<?= urlencode($period_type) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>" 
           target="_blank" class="btn btn-burgundy btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak / Unduh PDF
        </a>
        <a href="<?= BASE_URL ?>/import_export/export_excel.php?start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>" 
           class="btn btn-outline-gold btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
        </a>
        <a href="<?= BASE_URL ?>/import_export/export_csv.php?start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>" 
           class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-text me-1"></i> Unduh CSV
        </a>
    </div>
</div>

<!-- Navigasi Periode Filter -->
<div class="card-luxury mb-4">
    <div class="card-luxury-body p-3">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div class="btn-group btn-group-sm">
                <a href="<?= BASE_URL ?>/reports/index.php?period=today" class="btn <?= ($period_type === 'today') ? 'btn-burgundy' : 'btn-outline-secondary' ?>">Harian</a>
                <a href="<?= BASE_URL ?>/reports/index.php?period=this_week" class="btn <?= ($period_type === 'this_week') ? 'btn-burgundy' : 'btn-outline-secondary' ?>">Mingguan</a>
                <a href="<?= BASE_URL ?>/reports/index.php?period=this_month" class="btn <?= ($period_type === 'this_month') ? 'btn-burgundy' : 'btn-outline-secondary' ?>">Bulanan</a>
                <a href="<?= BASE_URL ?>/reports/index.php?period=this_year" class="btn <?= ($period_type === 'this_year') ? 'btn-burgundy' : 'btn-outline-secondary' ?>">Tahunan</a>
            </div>

            <!-- Custom Date Filter Form -->
            <form method="GET" action="" class="d-flex align-items-center gap-2">
                <input type="hidden" name="period" value="custom">
                <span class="small text-muted text-nowrap">Rentang Kustom:</span>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($start_date) ?>" required>
                <span class="text-muted">-</span>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($end_date) ?>" required>
                <button type="submit" class="btn btn-sm btn-gold">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Kartu Ringkasan Hasil Laporan -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card stat-green">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Pemasukan</div>
                    <div class="stat-value text-success" style="font-size: 1.5rem;"><?= format_rupiah($total_inc) ?></div>
                    <span class="small text-muted"><?= $period_label ?></span>
                </div>
                <div class="stat-icon-wrapper" style="color: #2E7D32; background: rgba(46, 125, 50, 0.1);">
                    <i class="bi bi-arrow-down-left-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card stat-burgundy">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Pengeluaran</div>
                    <div class="stat-value text-danger" style="font-size: 1.5rem;"><?= format_rupiah($total_exp) ?></div>
                    <span class="small text-muted"><?= $period_label ?></span>
                </div>
                <div class="stat-icon-wrapper" style="color: var(--color-burgundy); background: var(--color-burgundy-subtle);">
                    <i class="bi bi-arrow-up-right-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Saldo Bersih (Net Cashflow)</div>
                    <div class="stat-value <?= $net_balance >= 0 ? 'text-success' : 'text-danger' ?>" style="font-size: 1.5rem;">
                        <?= format_rupiah($net_balance) ?>
                    </div>
                    <span class="small text-muted"><?= $net_balance >= 0 ? 'Surplus Finansial' : 'Defisit Anggaran' ?></span>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Perkembangan Keuangan -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card-luxury h-100">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-graph-up-arrow text-gold"></i> Grafik Perkembangan Keuangan
                </h5>
                <span class="badge badge-gold"><?= $period_label ?></span>
            </div>
            <div class="card-luxury-body">
                <?php if (empty($timeline_data)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart-line fs-1 text-gold d-block mb-2"></i>
                        Tidak ada data transaksi pada periode ini untuk ditampilkan pada grafik.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="chartReportProgression"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-luxury h-100">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-pie-chart text-gold"></i> Pos Beban Terbesar
                </h5>
            </div>
            <div class="card-luxury-body p-0">
                <?php if (empty($category_breakdown)): ?>
                    <div class="text-center py-5 text-muted">
                        Tidak ada pengeluaran tercatat.
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($category_breakdown as $cb): 
                            $pct = $total_exp > 0 ? round(($cb['total_amount'] / $total_exp) * 100, 1) : 0;
                        ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                <div>
                                    <div class="fw-semibold small" style="color: var(--color-burgundy-dark);"><?= e($cb['name']) ?></div>
                                    <span class="text-muted" style="font-size: 0.75rem;"><?= $cb['item_count'] ?> kali transaksi</span>
                                </div>
                                <div class="text-end">
                                    <span class="fw-bold text-danger small"><?= format_rupiah($cb['total_amount']) ?></span>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= $pct ?>% dari beban</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Rincian Transaksi Laporan -->
<div class="card-luxury">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title">
            <i class="bi bi-table text-gold"></i> Rincian Seluruh Transaksi Periode Ini (<?= count($transactions) ?> Data)
        </h5>
    </div>
    <div class="card-luxury-body p-0">
        <div class="table-responsive">
            <table class="table table-luxury mb-0">
                <thead>
                    <tr>
                        <th style="width: 120px;">Tanggal</th>
                        <th style="width: 130px;">Jenis</th>
                        <th>Kategori</th>
                        <th>Deskripsi</th>
                        <th class="text-end" style="width: 170px;">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                Tidak ada catatan transaksi pada periode yang dipilih.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="fw-medium text-nowrap"><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></td>
                                <td>
                                    <?php if ($t['type'] === 'income'): ?>
                                        <span class="badge-income">Pemasukan</span>
                                    <?php else: ?>
                                        <span class="badge-expense">Pengeluaran</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-semibold"><?= e($t['category_name']) ?></span>
                                </td>
                                <td><?= e($t['description'] ?: '-') ?></td>
                                <td class="text-end fw-bold <?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= ($t['type'] === 'income' ? '+ ' : '- ') . format_rupiah($t['amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="4" class="text-end">TOTAL SURPLUS / DEFISIT BERSIH:</td>
                        <td class="text-end <?= $net_balance >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= format_rupiah($net_balance) ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php
$extra_scripts = '
<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctxReport = document.getElementById("chartReportProgression");
    if (ctxReport && ' . count($chart_dates) . ' > 0) {
        new Chart(ctxReport, {
            type: "line",
            data: {
                labels: ' . json_encode(array_map(function($d) { return date('d M', strtotime($d)); }, $chart_dates)) . ',
                datasets: [
                    {
                        label: "Pemasukan",
                        data: ' . json_encode(array_values($chart_incomes)) . ',
                        borderColor: "#C5A253",
                        backgroundColor: "rgba(197, 162, 83, 0.15)",
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: "Pengeluaran",
                        data: ' . json_encode(array_values($chart_expenses)) . ',
                        borderColor: "#800020",
                        backgroundColor: "rgba(128, 0, 32, 0.1)",
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: "top" }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(v) { return "Rp " + v.toLocaleString("id-ID"); }
                        }
                    }
                }
            }
        });
    }
});
</script>
';
require_once __DIR__ . '/../includes/footer.php';
?>

