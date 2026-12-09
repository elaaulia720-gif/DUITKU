<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Halaman Dashboard Utama
 */
$page_title = 'Dashboard Keuangan';
$current_page = 'dashboard';

require_once __DIR__ . '/includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

$current_month = (int)date('n');
$current_year = (int)date('Y');

// 1. Ambil Ringkasan Finansial All-Time & Bulan Berjalan
$summary = get_financial_summary($user_id, $current_month, $current_year);
$total_income = $summary['total_income'];
$total_expense = $summary['total_expense'];
$total_savings = $summary['total_savings'];
$free_balance = $summary['free_balance'];
$net_worth = $summary['net_worth'];

$m_income = (float)($summary['monthly']['month_income'] ?? 0);
$m_expense = (float)($summary['monthly']['month_expense'] ?? 0);
$m_savings = (float)($summary['monthly']['month_savings'] ?? 0);
$m_net = $m_income - $m_expense;

// 2. Evaluasi Kondisi Kesehatan Keuangan Bulanan
$savings_rate = $m_income > 0 ? round((($m_income - $m_expense) / $m_income) * 100, 1) : 0;
$expense_ratio = $m_income > 0 ? round(($m_expense / $m_income) * 100, 1) : 0;

$health_status = 'Stabil';
$health_color = 'text-success';
$health_bg = 'bg-success-subtle border-success';
$health_msg = 'Pengeluaran Anda terkendali dengan baik bulan ini.';

if ($m_income == 0 && $m_expense == 0) {
    $health_status = 'Belum Ada Transaksi';
    $health_color = 'text-muted';
    $health_bg = 'bg-light border-secondary';
    $health_msg = 'Silakan mulai mencatat pemasukan dan pengeluaran bulan ini.';
} elseif ($m_expense > $m_income) {
    $health_status = 'Defisit / Waspada';
    $health_color = 'text-danger';
    $health_bg = 'bg-danger-subtle border-danger';
    $health_msg = 'Pengeluaran bulan ini melebihi pemasukan Anda! Disarankan menekan pengeluaran tersier.';
} elseif ($savings_rate >= 30) {
    $health_status = 'Sangat Sehat (Prima)';
    $health_color = 'text-success';
    $health_bg = 'bg-success-subtle border-success';
    $health_msg = 'Luar biasa! Rasio tabungan/surplus Anda mencapai ' . $savings_rate . '%, melampaui standar ideal 20%.';
} elseif ($savings_rate >= 15) {
    $health_status = 'Sehat & Terkendali';
    $health_color = 'text-success';
    $health_bg = 'bg-success-subtle border-success';
    $health_msg = 'Kondisi keuangan tergolong stabil dan berada pada batas aman.';
} else {
    $health_status = 'Mendekati Batas Aman';
    $health_color = 'text-warning';
    $health_bg = 'bg-warning-subtle border-warning';
    $health_msg = 'Surplus kas Anda di bawah 15%. Perhatikan pos anggaran agar tidak defisit.';
}

// 3. Ambil Transaksi Terbaru (Latest 7)
$stmt_latest = $pdo->prepare("SELECT t.*, c.name as category_name, c.icon as category_icon, c.color as category_color 
    FROM transactions t 
    LEFT JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = ? 
    ORDER BY t.transaction_date DESC, t.id DESC 
    LIMIT 7");
$stmt_latest->execute([$user_id]);
$recent_transactions = $stmt_latest->fetchAll();

// 4. Data untuk Grafik Pengeluaran Berdasarkan Kategori (Bulan Ini)
$stmt_cat_chart = $pdo->prepare("SELECT c.name, c.color, SUM(t.amount) as total
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.type = 'expense' 
    AND MONTH(t.transaction_date) = ? AND YEAR(t.transaction_date) = ?
    GROUP BY c.id, c.name, c.color
    ORDER BY total DESC");
$stmt_cat_chart->execute([$user_id, $current_month, $current_year]);
$expense_by_category = $stmt_cat_chart->fetchAll();

$cat_labels = [];
$cat_values = [];
$cat_colors = [];
foreach ($expense_by_category as $row) {
    $cat_labels[] = $row['name'];
    $cat_values[] = (float)$row['total'];
    $cat_colors[] = $row['color'] ?: '#C5A253';
}

// 5. Data untuk Grafik Tren 6 Bulan Terakhir (Pemasukan vs Pengeluaran)
$monthly_trends = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTime("first day of -$i month");
    $m = (int)$dt->format('n');
    $y = (int)$dt->format('Y');
    $label = $dt->format('M Y');

    $stmt_trend = $pdo->prepare("SELECT 
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as inc,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as exp
        FROM transactions 
        WHERE user_id = ? AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
    $stmt_trend->execute([$user_id, $m, $y]);
    $res = $stmt_trend->fetch();

    $monthly_trends[] = [
        'label' => $label,
        'income' => (float)$res['inc'],
        'expense' => (float)$res['exp']
    ];
}

$trend_labels = array_column($monthly_trends, 'label');
$trend_incomes = array_column($monthly_trends, 'income');
$trend_expenses = array_column($monthly_trends, 'expense');

// 6. Cek Peringatan Anggaran Bulan Berjalan
$stmt_b_alert = $pdo->prepare("SELECT b.*, c.name as category_name,
    (SELECT COALESCE(SUM(amount), 0) FROM transactions 
     WHERE user_id = :uid1 AND category_id = b.category_id AND type = 'expense' 
     AND MONTH(transaction_date) = :m1 AND YEAR(transaction_date) = :y1) as spent
    FROM budgets b
    JOIN categories c ON b.category_id = c.id
    WHERE b.user_id = :uid2 AND b.month = :m2 AND b.year = :y2");
$stmt_b_alert->execute([
    ':uid1' => $user_id, ':m1' => $current_month, ':y1' => $current_year,
    ':uid2' => $user_id, ':m2' => $current_month, ':y2' => $current_year
]);
$active_budgets = $stmt_b_alert->fetchAll();

$budget_alerts = [];
foreach ($active_budgets as $ab) {
    $pct = $ab['amount'] > 0 ? ($ab['spent'] / $ab['amount']) * 100 : 0;
    if ($pct >= 80) {
        $budget_alerts[] = [
            'name' => $ab['category_name'],
            'spent' => $ab['spent'],
            'limit' => $ab['amount'],
            'percent' => round($pct, 1),
            'is_over' => $pct >= 100
        ];
    }
}
?>

<!-- Header Dashboard & Welcome Banner -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark); font-family: var(--font-serif);">
            Ringkasan Keuangan Pribadi
        </h2>
        <p class="text-muted small mb-0">
            <i class="bi bi-calendar4-week text-gold me-1"></i> Periode Berjalan: <strong><?= format_month_id($current_month, $current_year) ?></strong> &bull; Pembaruan Real-Time
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/savings/index.php" class="btn btn-outline-burgundy btn-sm">
            <i class="bi bi-piggy-bank me-1"></i> Setor Tabungan
        </a>
        <a href="<?= BASE_URL ?>/transactions/create.php" class="btn btn-gold btn-sm">
            <i class="bi bi-plus-circle-fill me-1"></i> Tambah Transaksi
        </a>
    </div>
</div>

<!-- Banner Peringatan Anggaran (Jika ada kategori >= 80%) -->
<?php if (!empty($budget_alerts)): ?>
    <div class="alert alert-warning border-warning shadow-sm d-flex align-items-center gap-3 mb-4" style="border-radius: 12px;">
        <i class="bi bi-bell-fill fs-3 text-warning"></i>
        <div class="flex-grow-1">
            <h6 class="fw-bold mb-1 text-dark">Perhatian: <?= count($budget_alerts) ?> Anggaran Kategori Mendekati atau Melebihi Batas!</h6>
            <div class="small">
                <?php foreach ($budget_alerts as $ba): ?>
                    <span class="badge <?= $ba['is_over'] ? 'bg-danger' : 'bg-warning text-dark' ?> me-1 mb-1">
                        <?= e($ba['name']) ?>: <?= $ba['percent'] ?>% (<?= format_rupiah($ba['spent']) ?> / <?= format_rupiah($ba['limit']) ?>)
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/budgets/index.php" class="btn btn-sm btn-outline-dark text-nowrap">Lihat Anggaran</a>
    </div>
<?php endif; ?>

<!-- 4 KARTU METRIK UTAMA (Saldo, Pemasukan, Pengeluaran, Tabungan) -->
<div class="row g-3 mb-4">
    <!-- Total Saldo Kas Bebas -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-luxury p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Saldo Kas Bebas</div>
                    <div class="stat-value <?= $free_balance >= 0 ? 'text-dark' : 'text-danger' ?>">
                        <?= format_rupiah($free_balance) ?>
                    </div>
                    <div class="small text-muted">Kas cair siap dibelanjakan</div>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Pemasukan -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-luxury p-3 stat-card stat-green">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Pemasukan</div>
                    <div class="stat-value text-success">
                        <?= format_rupiah($total_income) ?>
                    </div>
                    <div class="small text-success">Bulan ini: +<?= format_rupiah($m_income) ?></div>
                </div>
                <div class="stat-icon-wrapper" style="color: #2E7D32; background: rgba(46, 125, 50, 0.1);">
                    <i class="bi bi-arrow-down-left-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Pengeluaran -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-luxury p-3 stat-card stat-burgundy">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Pengeluaran</div>
                    <div class="stat-value text-danger">
                        <?= format_rupiah($total_expense) ?>
                    </div>
                    <div class="small text-danger">Bulan ini: -<?= format_rupiah($m_expense) ?></div>
                </div>
                <div class="stat-icon-wrapper" style="color: var(--color-burgundy); background: var(--color-burgundy-subtle);">
                    <i class="bi bi-arrow-up-right-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Tabungan -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-luxury p-3 stat-card" style="border-left-color: #C5A253;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Tabungan Tersimpan</div>
                    <div class="stat-value" style="color: var(--color-gold-hover);">
                        <?= format_rupiah($total_savings) ?>
                    </div>
                    <div class="small text-muted">Total Aset Bersih: <?= format_rupiah($net_worth) ?></div>
                </div>
                <div class="stat-icon-wrapper" style="color: var(--color-gold); background: var(--color-gold-subtle);">
                    <i class="bi bi-piggy-bank"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Kondisi Keuangan Bulanan -->
<div class="card-luxury mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #FFFDF8 0%, #F5F0E4 100%); border: 1px solid var(--color-gold-border) !important;">
    <div class="card-luxury-body p-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-gold text-uppercase px-2 py-1"><i class="bi bi-speedometer text-gold me-1"></i> Financial Health Check</span>
                    <span class="badge border <?= $health_bg ?> <?= $health_color ?> fw-bold">Status: <?= $health_status ?></span>
                </div>
                <h4 class="fw-bold mb-2" style="color: var(--color-burgundy-dark);">
                    <?= $health_msg ?>
                </h4>
                <p class="text-muted small mb-0">
                    Bulan ini Anda menerima pemasukan <strong><?= format_rupiah($m_income) ?></strong> dan membelanjakan <strong><?= format_rupiah($m_expense) ?></strong>. 
                    Tersisa surplus operasional sebesar <strong class="<?= $m_net >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($m_net) ?></strong> (<?= $savings_rate ?>% dari pendapatan).
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= BASE_URL ?>/feedback/advice.php" class="btn btn-burgundy btn-sm shadow-sm">
                    <i class="bi bi-stars text-gold me-1"></i> Buka Rekomendasi Cerdas
                </a>
            </div>
        </div>
    </div>
</div>

<!-- BARIS DUA GRAFIK CHART.JS (Pemasukan vs Pengeluaran & Pengeluaran Per Kategori) -->
<div class="row g-4 mb-4">
    <!-- Grafik 1: Tren Pemasukan & Pengeluaran (Bar Chart) -->
    <div class="col-lg-8">
        <div class="card-luxury h-100">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-bar-chart-fill text-gold"></i> Tren Pemasukan vs Pengeluaran (6 Bulan Terakhir)
                </h5>
                <span class="badge bg-light text-muted border">Komparasi Bulanan</span>
            </div>
            <div class="card-luxury-body">
                <div style="position: relative; height: 310px; width: 100%;">
                    <canvas id="chartTrend"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik 2: Pengeluaran Berdasarkan Kategori (Doughnut Chart) -->
    <div class="col-lg-4">
        <div class="card-luxury h-100">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-pie-chart-fill text-gold"></i> Kategori Pengeluaran
                </h5>
                <span class="badge badge-gold">Bulan Ini</span>
            </div>
            <div class="card-luxury-body d-flex flex-column justify-content-center">
                <?php if (empty($expense_by_category)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-pie-chart fs-1 text-gold d-block mb-2"></i>
                        Belum ada pengeluaran pada bulan <?= format_month_id($current_month, $current_year) ?>.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 260px; width: 100%;">
                        <canvas id="chartCategory"></canvas>
                    </div>
                    <div class="text-center mt-3">
                        <small class="text-muted">Total Belanja Bulan Ini: <strong><?= format_rupiah($m_expense) ?></strong></small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- RIWAYAT TRANSAKSI TERBARU -->
<div class="card-luxury">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title">
            <i class="bi bi-clock-history text-gold"></i> Riwayat Transaksi Terbaru
        </h5>
        <a href="<?= BASE_URL ?>/transactions/index.php" class="btn btn-sm btn-outline-burgundy">
            Lihat Semua Transaksi <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-luxury-body p-0">
        <div class="table-responsive">
            <table class="table table-luxury mb-0">
                <thead>
                    <tr>
                        <th style="width: 130px;">Tanggal</th>
                        <th style="width: 140px;">Jenis</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th class="text-end" style="width: 180px;">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_transactions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Belum ada riwayat transaksi yang tercatat. Silakan catat transaksi pertama Anda!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_transactions as $rt): ?>
                            <tr>
                                <td class="fw-medium text-nowrap">
                                    <i class="bi bi-calendar-event text-muted me-1 small"></i> <?= date('d/m/Y', strtotime($rt['transaction_date'])) ?>
                                </td>
                                <td>
                                    <?php if ($rt['type'] === 'income'): ?>
                                        <span class="badge-income"><i class="bi bi-arrow-down-left me-1"></i> Pemasukan</span>
                                    <?php else: ?>
                                        <span class="badge-expense"><i class="bi bi-arrow-up-right me-1"></i> Pengeluaran</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-2" 
                                              style="width: 28px; height: 28px; background: <?= e($rt['category_color'] ?: '#C5A253') ?>20; color: <?= e($rt['category_color'] ?: '#C5A253') ?>;">
                                            <i class="bi <?= e($rt['category_icon'] ?: 'bi-tag') ?>"></i>
                                        </span>
                                        <span class="fw-semibold"><?= e($rt['category_name'] ?: 'Umum') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 320px;">
                                        <?= e($rt['description'] ?: '-') ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold <?= $rt['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= ($rt['type'] === 'income' ? '+ ' : '- ') . format_rupiah($rt['amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Skrip Chart.js
$extra_scripts = '
<script>
document.addEventListener("DOMContentLoaded", function () {
    // 1. Chart Tren Pemasukan vs Pengeluaran 6 Bulan Terakhir
    const ctxTrend = document.getElementById("chartTrend");
    if (ctxTrend) {
        new Chart(ctxTrend, {
            type: "bar",
            data: {
                labels: ' . json_encode($trend_labels) . ',
                datasets: [
                    {
                        label: "Pemasukan",
                        data: ' . json_encode($trend_incomes) . ',
                        backgroundColor: "rgba(197, 162, 83, 0.85)",
                        borderColor: "#C5A253",
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: "Pengeluaran",
                        data: ' . json_encode($trend_expenses) . ',
                        backgroundColor: "rgba(128, 0, 32, 0.85)",
                        borderColor: "#800020",
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "top",
                        labels: {
                            font: { family: "Plus Jakarta Sans", size: 12 },
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let val = context.parsed.y || 0;
                                return context.dataset.label + ": Rp " + val.toLocaleString("id-ID");
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                if (value >= 1000000) {
                                    return "Rp " + (value / 1000000) + " Jt";
                                }
                                return "Rp " + value.toLocaleString("id-ID");
                            }
                        },
                        grid: { color: "rgba(0, 0, 0, 0.05)" }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 2. Chart Pengeluaran Per Kategori (Doughnut)
    const ctxCategory = document.getElementById("chartCategory");
    if (ctxCategory && ' . count($cat_values) . ' > 0) {
        new Chart(ctxCategory, {
            type: "doughnut",
            data: {
                labels: ' . json_encode($cat_labels) . ',
                datasets: [{
                    data: ' . json_encode($cat_values) . ',
                    backgroundColor: ' . json_encode($cat_colors) . ',
                    borderWidth: 2,
                    borderColor: "#FFFFFF"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            boxWidth: 12,
                            font: { family: "Plus Jakarta Sans", size: 11 },
                            padding: 12
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let val = context.parsed || 0;
                                return context.label + ": Rp " + val.toLocaleString("id-ID");
                            }
                        }
                    }
                },
                cutout: "68%"
            }
        });
    }
});
</script>
';
require_once __DIR__ . '/includes/footer.php';
?>

