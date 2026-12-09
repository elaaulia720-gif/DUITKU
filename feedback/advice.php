<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Sistem Saran Keuangan Cerdas (Automated Financial Insights)
 */
$page_title = 'Saran Keuangan Cerdas';
$current_page = 'advice';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

$current_month = (int)date('n');
$current_year = (int)date('Y');

// Hitung bulan sebelumnya
$last_month_time = strtotime('first day of last month');
$last_month = (int)date('n', $last_month_time);
$last_year = (int)date('Y', $last_month_time);

// 1. Ambil Pengeluaran & Pemasukan Bulan Ini
$stmt_curr = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as inc,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as exp
    FROM transactions 
    WHERE user_id = ? AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
$stmt_curr->execute([$user_id, $current_month, $current_year]);
$curr_data = $stmt_curr->fetch();
$this_income = (float)$curr_data['inc'];
$this_expense = (float)$curr_data['exp'];

// 2. Ambil Pengeluaran & Pemasukan Bulan Lalu
$stmt_last = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as inc,
    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as exp
    FROM transactions 
    WHERE user_id = ? AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
$stmt_last->execute([$user_id, $last_month, $last_year]);
$last_data = $stmt_last->fetch();
$last_expense = (float)$last_data['exp'];
$last_income = (float)$last_data['inc'];

// Perhitungan Peningkatan / Penurunan Pengeluaran
$expense_diff = $this_expense - $last_expense;
$expense_pct_change = 0;
if ($last_expense > 0) {
    $expense_pct_change = round(($expense_diff / $last_expense) * 100, 1);
}

// 3. Ambil Kategori Pengeluaran Terbesar Bulan Ini
$stmt_top_cat = $pdo->prepare("SELECT c.name, c.icon, c.color, SUM(t.amount) as total_amount
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.type = 'expense' 
    AND MONTH(t.transaction_date) = ? AND YEAR(t.transaction_date) = ?
    GROUP BY c.id, c.name, c.icon, c.color
    ORDER BY total_amount DESC
    LIMIT 3");
$stmt_top_cat->execute([$user_id, $current_month, $current_year]);
$top_categories = $stmt_top_cat->fetchAll();

// 4. Ambil Target Tabungan yang Sedang Aktif
$stmt_goals = $pdo->prepare("SELECT *, 
    (SELECT COALESCE(SUM(amount), 0) FROM savings_transactions WHERE savings_goal_id = savings_goals.id AND user_id = :uid1) as total_saved
    FROM savings_goals 
    WHERE user_id = :uid2 AND status = 'active'
    ORDER BY id ASC");
$stmt_goals->execute([':uid1' => $user_id, ':uid2' => $user_id]);
$active_goals = $stmt_goals->fetchAll();

// 5. Cek Kategori yang Mendekati atau Melebihi Anggaran Bulan Ini
$stmt_budgets = $pdo->prepare("SELECT b.*, c.name as category_name,
    (SELECT COALESCE(SUM(amount), 0) FROM transactions 
     WHERE user_id = :uid1 AND category_id = b.category_id AND type = 'expense' 
     AND MONTH(transaction_date) = :m1 AND YEAR(transaction_date) = :y1) as spent
    FROM budgets b
    JOIN categories c ON b.category_id = c.id
    WHERE b.user_id = :uid2 AND b.month = :m2 AND b.year = :y2");
$stmt_budgets->execute([
    ':uid1' => $user_id, ':m1' => $current_month, ':y1' => $current_year,
    ':uid2' => $user_id, ':m2' => $current_month, ':y2' => $current_year
]);
$budget_eval = $stmt_budgets->fetchAll();
?>

<!-- Header Wawasan Finansial -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-stars text-gold me-2"></i>Saran Keuangan Cerdas</h3>
        <p class="text-muted small mb-0">Analisis cerdas pola pengeluaran, perbandingan bulanan, dan rekomendasi optimalisasi aset</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/reports/index.php" class="btn btn-outline-burgundy btn-sm">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Buka Laporan
        </a>
        <a href="<?= BASE_URL ?>/savings/index.php" class="btn btn-gold btn-sm">
            <i class="bi bi-piggy-bank me-1"></i> Setor Tabungan
        </a>
    </div>
</div>

<!-- 1. KARTU ANALISIS TREN PENGELUARAN (Bulan Ini vs Bulan Lalu) -->
<div class="card-luxury mb-4" style="border-left: 5px solid <?= $expense_diff > 0 ? '#C62828' : '#2E7D32' ?>;">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title">
            <i class="bi <?= $expense_diff > 0 ? 'bi-graph-up-arrow text-danger' : 'bi-graph-down-arrow text-success' ?>"></i>
            Analisis Peningkatan Pengeluaran (Bulan Ini vs Bulan Lalu)
        </h5>
        <span class="badge <?= $expense_diff > 0 ? 'bg-danger' : 'bg-success' ?>">
            <?= $expense_diff > 0 ? "+$expense_pct_change% Naik" : "$expense_pct_change% Lebih Hemat" ?>
        </span>
    </div>
    <div class="card-luxury-body">
        <div class="row align-items-center g-3">
            <div class="col-md-7">
                <?php if ($last_expense == 0 && $this_expense == 0): ?>
                    <p class="text-muted mb-0">Belum ada cukup data transaksi pada dua bulan terakhir untuk menghitung tren komparasi pengeluaran.</p>
                <?php elseif ($expense_diff > 0): ?>
                    <h5 class="fw-bold text-danger mb-2">Pengeluaran Anda Meningkat Sebesar <?= format_rupiah($expense_diff) ?> (+<?= $expense_pct_change ?>%)</h5>
                    <p class="small text-muted mb-0">
                        Total belanja bulan ini (<strong><?= format_rupiah($this_expense) ?></strong>) lebih tinggi daripada bulan lalu (<strong><?= format_rupiah($last_expense) ?></strong>). 
                        Jika tren ini berlanjut tanpa kenaikan pemasukan yang sepadan, kemampuan Anda dalam mencapai target tabungan akan terhambat. Pertimbangkan untuk membatasi pengeluaran non-pokok.
                    </p>
                <?php else: ?>
                    <h5 class="fw-bold text-success mb-2">Hebat! Pengeluaran Anda Terkendali dan Berkurang Sebesar <?= format_rupiah(abs($expense_diff)) ?> (<?= abs($expense_pct_change) ?>%)</h5>
                    <p class="small text-muted mb-0">
                        Anda berhasil menekan laju pengeluaran bulan ini (<strong><?= format_rupiah($this_expense) ?></strong>) dibandingkan bulan lalu (<strong><?= format_rupiah($last_expense) ?></strong>). 
                        Selisih dana ini sangat ideal jika dialihkan ke instrumen tabungan atau pos dana darurat Anda!
                    </p>
                <?php endif; ?>
            </div>
            <div class="col-md-5">
                <div class="p-3 rounded-3" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Bulan Lalu (<?= format_month_id($last_month, $last_year) ?>):</span>
                        <strong><?= format_rupiah($last_expense) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Bulan Ini (<?= format_month_id($current_month, $current_year) ?>):</span>
                        <strong class="<?= $expense_diff > 0 ? 'text-danger' : 'text-success' ?>"><?= format_rupiah($this_expense) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between pt-2 border-top small fw-bold">
                        <span>Selisih Beban:</span>
                        <span class="<?= $expense_diff > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= ($expense_diff >= 0 ? '+' : '') . format_rupiah($expense_diff) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- 2. KATEGORI PENGELUARAN TERBESAR (KIRI) -->
    <div class="col-lg-6">
        <div class="card-luxury h-100">
            <div class="card-luxury-header" style="border-left: 4px solid var(--color-gold);">
                <h5 class="card-luxury-title">
                    <i class="bi bi-pie-chart-fill text-gold"></i> Kategori Pengeluaran Terbesar
                </h5>
                <span class="badge badge-gold">Bulan Ini</span>
            </div>
            <div class="card-luxury-body">
                <?php if (empty($top_categories)): ?>
                    <div class="text-center py-4 text-muted">
                        Belum ada pengeluaran tercatat bulan ini.
                    </div>
                <?php else: 
                    $main_cat = $top_categories[0];
                    $main_pct = $this_expense > 0 ? round(($main_cat['total_amount'] / $this_expense) * 100, 1) : 0;
                ?>
                    <div class="alert alert-light border d-flex align-items-center gap-3 p-3 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fs-3 p-3" 
                              style="background: <?= e($main_cat['color'] ?: '#C5A253') ?>20; color: <?= e($main_cat['color'] ?: '#C5A253') ?>; width: 50px; height: 50px;">
                            <i class="bi <?= e($main_cat['icon'] ?: 'bi-tag') ?>"></i>
                        </span>
                        <div>
                            <div class="small text-muted text-uppercase fw-semibold">Penyerap Dana Tertinggi:</div>
                            <h5 class="mb-0 fw-bold" style="color: var(--color-burgundy-dark);"><?= e($main_cat['name']) ?></h5>
                            <span class="small text-danger fw-bold"><?= format_rupiah($main_cat['total_amount']) ?> (<?= $main_pct ?>% dari total beban)</span>
                        </div>
                    </div>

                    <p class="small text-muted mb-3">
                        Kategori <strong><?= e($main_cat['name']) ?></strong> menyerap porsi terbesar dari seluruh anggaran belanja Anda bulan ini. 
                        <?php if ($main_pct > 40): ?>
                            Pos ini menyerap lebih dari 40% pengeluaran. Disarankan membuat plafon anggaran ketat pada menu <a href="<?= BASE_URL ?>/budgets/index.php" class="fw-bold">Anggaran Bulanan</a>.
                        <?php else: ?>
                            Porsi ini masih wajar, namun tetap pantau agar tidak melebihi anggaran yang telah direncanakan.
                        <?php endif; ?>
                    </p>

                    <h6 class="small fw-bold text-muted text-uppercase mb-2">Peringkat 3 Besar Pengeluaran:</h6>
                    <div class="list-group list-group-flush border rounded-2 mb-0">
                        <?php foreach ($top_categories as $idx => $tc): 
                            $pct = $this_expense > 0 ? round(($tc['total_amount'] / $this_expense) * 100, 1) : 0;
                        ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-light text-dark border"><?= $idx + 1 ?></span>
                                    <span class="fw-semibold small"><?= e($tc['name']) ?></span>
                                </div>
                                <div class="text-end">
                                    <span class="small fw-bold text-danger"><?= format_rupiah($tc['total_amount']) ?></span>
                                    <span class="text-muted small ps-1">(<?= $pct ?>%)</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3. REKOMENDASI PENGHEMATAN FINANSIAL (KANAN) -->
    <div class="col-lg-6">
        <div class="card-luxury h-100">
            <div class="card-luxury-header" style="border-left: 4px solid var(--color-burgundy);">
                <h5 class="card-luxury-title">
                    <i class="bi bi-lightbulb-fill text-gold"></i> Rekomendasi Penghematan & Alokasi 50/30/20
                </h5>
            </div>
            <div class="card-luxury-body">
                <p class="small text-muted mb-3">
                    Berdasarkan kaidah alokasi keuangan klasik <strong>50/30/20</strong> dari total pemasukan bulan ini (<strong><?= format_rupiah($this_income) ?></strong>):
                </p>

                <?php
                $target_needs = $this_income * 0.50; // 50%
                $target_wants = $this_income * 0.30; // 30%
                $target_savings = $this_income * 0.20; // 20%
                ?>

                <div class="p-3 rounded-3 mb-3" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                    <div class="row g-2 text-center small">
                        <div class="col-4 border-end">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Kebutuhan Pokok (50%)</span>
                            <strong class="text-dark"><?= format_rupiah($target_needs) ?></strong>
                        </div>
                        <div class="col-4 border-end">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Keinginan / Gaya Hidup (30%)</span>
                            <strong class="text-primary"><?= format_rupiah($target_wants) ?></strong>
                        </div>
                        <div class="col-4">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Tabungan & Investasi (20%)</span>
                            <strong class="text-success"><?= format_rupiah($target_savings) ?></strong>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold small mb-2" style="color: var(--color-burgundy-dark);"><i class="bi bi-check-circle-fill text-gold me-1"></i> Aksi Finansial yang Disarankan:</h6>
                <ul class="small text-muted ps-3 mb-0" style="line-height: 1.6;">
                    <li><strong>Alokasi Langsung di Awal Bulan:</strong> Sisihkan minimal <strong><?= format_rupiah($target_savings) ?></strong> (20%) ke pos tabungan sebelum membelanjakan sisa pendapatan.</li>
                    <li><strong>Evaluasi Pengeluaran Impulsif:</strong> Cermati kategori hiburan, kopi, dan pesan antar makanan yang berpotensi menyerap porsi pos keinginan melebihi 30%.</li>
                    <li><strong>Amankan Dana Darurat:</strong> Pertahankan saldo kas bebas setara minimal 3 sampai 6 kali pengeluaran bulanan Anda untuk menghadapi situasi tak terduga.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- 4. PENGINGAT TARGET TABUNGAN & PROYEKSI PENCAPAIAN -->
<div class="card-luxury mb-4">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title">
            <i class="bi bi-flag-fill text-gold"></i> Pengingat & Rekomendasi Target Tabungan
        </h5>
        <span class="badge badge-gold"><?= count($active_goals) ?> Target Berjalan</span>
    </div>
    <div class="card-luxury-body">
        <?php if (empty($active_goals)): ?>
            <div class="text-center py-4 text-muted">
                Belum ada target tabungan aktif. <a href="<?= BASE_URL ?>/savings/index.php" class="fw-bold">Buat target baru</a> untuk memulai perencanaan impian Anda.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($active_goals as $ag): 
                    $target = (float)$ag['target_amount'];
                    $saved = (float)$ag['total_saved'];
                    $rem = max(0, $target - $saved);
                    $pct = $target > 0 ? round(($saved / $target) * 100, 1) : 0;

                    // Hitung estimasi waktu
                    $advice_text = "Sisihkan setoran berkala untuk mempercepat pencapaian target ini.";
                    if (!empty($ag['target_date'])) {
                        $diff_months = max(1, round((strtotime($ag['target_date']) - time()) / (30 * 86400)));
                        $monthly_need = ceil($rem / $diff_months);
                        $advice_text = "Target selesai dalam <strong>$diff_months bulan</strong> (" . format_date_id($ag['target_date']) . "). Anda disarankan menabung <strong>" . format_rupiah($monthly_need) . "/bulan</strong>.";
                    }
                ?>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="fw-bold mb-0" style="color: var(--color-burgundy-dark);"><?= e($ag['name']) ?></h6>
                                <span class="badge badge-gold"><?= $pct ?>%</span>
                            </div>
                            <div class="progress progress-luxury my-2" style="height: 8px;">
                                <div class="progress-bar" style="width: <?= min(100, $pct) ?>%;"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-2">
                                <span>Terkumpul: <strong class="text-success"><?= format_rupiah($saved) ?></strong></span>
                                <span>Target: <strong><?= format_rupiah($target) ?></strong></span>
                            </div>
                            <div class="p-2 rounded bg-white border small text-secondary">
                                <i class="bi bi-info-circle text-gold me-1"></i> <?= $advice_text ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

