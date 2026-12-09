<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Kelola Anggaran Bulanan & Peringatan Batas
 */
$page_title = 'Anggaran Bulanan';
$current_page = 'budgets';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Ambil bulan & tahun terpilih
$selected_month = (int)($_GET['month'] ?? date('n'));
$selected_year = (int)($_GET['year'] ?? date('Y'));

// Ambil threshold peringatan user (default 80%)
$stmt_set = $pdo->prepare("SELECT alert_threshold_percent FROM user_settings WHERE user_id = ?");
$stmt_set->execute([$user_id]);
$alert_threshold = (int)($stmt_set->fetchColumn() ?: 80);

// Ambil semua kategori pengeluaran milik user
$stmt_c = $pdo->prepare("SELECT id, name, icon, color FROM categories WHERE user_id = ? AND type = 'expense' ORDER BY name ASC");
$stmt_c->execute([$user_id]);
$expense_categories = $stmt_c->fetchAll();

// Ambil anggaran yang sudah diset untuk bulan dan tahun ini
$stmt_b = $pdo->prepare("SELECT b.*, c.name as category_name, c.icon as category_icon, c.color as category_color,
    (SELECT COALESCE(SUM(amount), 0) FROM transactions 
     WHERE user_id = :uid1 AND category_id = b.category_id AND type = 'expense' 
     AND MONTH(transaction_date) = :m1 AND YEAR(transaction_date) = :y1) as spent_amount
    FROM budgets b
    JOIN categories c ON b.category_id = c.id
    WHERE b.user_id = :uid2 AND b.month = :m2 AND b.year = :y2
    ORDER BY c.name ASC");

$stmt_b->execute([
    ':uid1' => $user_id, ':m1' => $selected_month, ':y1' => $selected_year,
    ':uid2' => $user_id, ':m2' => $selected_month, ':y2' => $selected_year
]);
$budgets = $stmt_b->fetchAll();

// Hitung total anggaran dan total terpakai
$total_budget = 0;
$total_spent = 0;
$warning_count = 0;
$exceeded_count = 0;

foreach ($budgets as $b) {
    $total_budget += (float)$b['amount'];
    $total_spent += (float)$b['spent_amount'];
    $percentage = $b['amount'] > 0 ? ($b['spent_amount'] / $b['amount']) * 100 : 0;
    if ($percentage >= 100) {
        $exceeded_count++;
    } elseif ($percentage >= $alert_threshold) {
        $warning_count++;
    }
}
$remaining_budget = $total_budget - $total_spent;
$overall_percent = $total_budget > 0 ? min(100, round(($total_spent / $total_budget) * 100)) : 0;
?>

<!-- Header & Periode Selector -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-pie-chart text-gold me-2"></i>Anggaran Bulanan</h3>
        <p class="text-muted small mb-0">Rencanakan batas pengeluaran untuk menjaga stabilitas finansial Anda</p>
    </div>
    
    <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="" class="d-flex align-items-center gap-2">
            <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ($m == $selected_month) ? 'selected' : '' ?>>
                        <?= format_month_id($m, '') ?>
                    </option>
                <?php endfor; ?>
            </select>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
                    <option value="<?= $y ?>" <?= ($y == $selected_year) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </form>

        <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddBudget">
            <i class="bi bi-plus-circle me-1"></i> Atur Anggaran Kategori
        </button>
    </div>
</div>

<!-- Notifikasi Peringatan Anggaran 80% & Overbudget -->
<?php if ($exceeded_count > 0 || $warning_count > 0): ?>
    <div class="alert <?= $exceeded_count > 0 ? 'alert-danger border-danger' : 'alert-warning border-warning' ?> d-flex align-items-center gap-3 mb-4 shadow-sm" style="border-radius: 12px;">
        <i class="bi bi-exclamation-octagon-fill fs-3 <?= $exceeded_count > 0 ? 'text-danger' : 'text-warning' ?>"></i>
        <div>
            <h6 class="mb-1 fw-bold <?= $exceeded_count > 0 ? 'text-danger' : 'text-dark' ?>">
                <?= $exceeded_count > 0 ? 'Peringatan: Anggaran Melampaui Batas!' : 'Perhatian: Anggaran Mendekati Batas (' . $alert_threshold . '%)!' ?>
            </h6>
            <p class="small mb-0">
                <?= $exceeded_count > 0 ? "Terdapat <strong>$exceeded_count kategori</strong> yang telah melebihi batas 100% anggaran Anda. " : "" ?>
                <?= $warning_count > 0 ? "Terdapat <strong>$warning_count kategori</strong> yang telah mencapai {$alert_threshold}% atau lebih dari plafon yang ditentukan." : "" ?>
                Harap tinjau pengeluaran Anda.
            </p>
        </div>
    </div>
<?php endif; ?>

<!-- Summary Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Plafon Anggaran</div>
                    <div class="stat-value" style="font-size: 1.45rem;"><?= format_rupiah($total_budget) ?></div>
                    <span class="small text-muted"><?= count($budgets) ?> kategori dianggarkan</span>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="bi bi-wallet"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card stat-burgundy">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Terpakai</div>
                    <div class="stat-value text-danger" style="font-size: 1.45rem;"><?= format_rupiah($total_spent) ?></div>
                    <span class="small text-muted"><?= $overall_percent ?>% dari total plafon</span>
                </div>
                <div class="stat-icon-wrapper" style="color: var(--color-burgundy); background: var(--color-burgundy-subtle);">
                    <i class="bi bi-cart-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card stat-green">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Sisa Anggaran Tersedia</div>
                    <div class="stat-value <?= $remaining_budget >= 0 ? 'text-success' : 'text-danger' ?>" style="font-size: 1.45rem;">
                        <?= format_rupiah($remaining_budget) ?>
                    </div>
                    <span class="small text-muted"><?= $remaining_budget >= 0 ? 'Batas aman pengeluaran' : 'Overbudget sebesar ' . format_rupiah(abs($remaining_budget)) ?></span>
                </div>
                <div class="stat-icon-wrapper" style="color: #2E7D32; background: rgba(46, 125, 50, 0.1);">
                    <i class="bi bi-shield-check"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Anggaran Per Kategori -->
<div class="card-luxury">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title">
            <i class="bi bi-sliders text-gold"></i> Rincian Anggaran: <?= format_month_id($selected_month, $selected_year) ?>
        </h5>
        <span class="badge badge-gold">Peringatan aktif pada &ge; <?= $alert_threshold ?>%</span>
    </div>
    <div class="card-luxury-body">
        <?php if (empty($budgets)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-clipboard2-plus text-gold fs-1 d-block mb-2"></i>
                Belum ada anggaran yang diatur untuk bulan <strong><?= format_month_id($selected_month, $selected_year) ?></strong>.<br>
                <button type="button" class="btn btn-gold btn-sm mt-3" data-bs-toggle="modal" data-bs-target="#modalAddBudget">
                    <i class="bi bi-plus-lg me-1"></i> Buat Anggaran Sekarang
                </button>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($budgets as $b): 
                    $spent = (float)$b['spent_amount'];
                    $limit = (float)$b['amount'];
                    $diff = $limit - $spent;
                    $percent = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0;

                    // Tentukan kelas status & warna progress
                    $bar_class = 'bg-success';
                    $status_badge = '<span class="badge bg-success-subtle text-success border border-success">Aman (' . $percent . '%)</span>';

                    if ($percent >= 100) {
                        $bar_class = 'bg-danger';
                        $status_badge = '<span class="badge bg-danger-subtle text-danger border border-danger"><i class="bi bi-exclamation-triangle-fill"></i> Melebihi Batas (' . $percent . '%)</span>';
                    } elseif ($percent >= $alert_threshold) {
                        $bar_class = 'bg-warning text-dark';
                        $status_badge = '<span class="badge bg-warning-subtle text-warning border border-warning"><i class="bi bi-bell-fill"></i> Waspada &ge; ' . $alert_threshold . '% (' . $percent . '%)</span>';
                    } elseif ($percent >= 60) {
                        $bar_class = 'bg-info text-dark';
                    }
                ?>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-2" 
                                          style="width: 34px; height: 34px; background: <?= e($b['category_color']) ?>25; color: <?= e($b['category_color']) ?>;">
                                        <i class="bi <?= e($b['category_icon']) ?>"></i>
                                    </span>
                                    <div>
                                        <h6 class="mb-0 fw-bold" style="color: var(--color-burgundy-dark);"><?= e($b['category_name']) ?></h6>
                                        <small class="text-muted">Plafon: <?= format_rupiah($limit) ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <?= $status_badge ?>
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div class="progress progress-luxury my-2" style="height: 10px;">
                                <div class="progress-bar <?= $bar_class ?>" role="progressbar" style="width: <?= min(100, $percent) ?>%;" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center small mt-2">
                                <div>
                                    <span class="text-muted">Terpakai:</span>
                                    <strong class="text-danger"><?= format_rupiah($spent) ?></strong>
                                </div>
                                <div>
                                    <span class="text-muted">Sisa:</span>
                                    <strong class="<?= $diff >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($diff) ?></strong>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-budget py-0 px-2" 
                                            data-id="<?= $b['id'] ?>"
                                            data-category-id="<?= $b['category_id'] ?>"
                                            data-category-name="<?= e($b['category_name']) ?>"
                                            data-amount="<?= format_rupiah($b['amount'], false) ?>"
                                            title="Edit Plafon Anggaran">
                                        <i class="bi bi-pencil small"></i>
                                    </button>
                                    <a href="<?= BASE_URL ?>/budgets/delete.php?id=<?= $b['id'] ?>&token=<?= csrf_token() ?>" 
                                       class="btn btn-sm btn-outline-danger btn-confirm-delete py-0 px-2"
                                       data-message="Hapus anggaran kategori '<?= e($b['category_name']) ?>' untuk bulan ini?"
                                       title="Hapus Anggaran">
                                        <i class="bi bi-trash small"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah Anggaran -->
<div class="modal fade" id="modalAddBudget" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/budgets/create.php">
                <?= csrf_field() ?>
                <input type="hidden" name="month" value="<?= $selected_month ?>">
                <input type="hidden" name="year" value="<?= $selected_year ?>">

                <div class="modal-header" style="background: var(--color-burgundy-gradient); color: #fff;">
                    <h5 class="modal-title"><i class="bi bi-plus-circle text-gold me-2"></i> Atur Anggaran Kategori</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border small mb-3">
                        Mengatur batas pengeluaran untuk periode <strong><?= format_month_id($selected_month, $selected_year) ?></strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="category_id">Kategori Pengeluaran</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">-- Pilih Kategori Pengeluaran --</option>
                            <?php foreach ($expense_categories as $ec): ?>
                                <option value="<?= $ec['id'] ?>"><?= e($ec['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="budget_amount">Nominal Plafon Batas (Rp)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold text-gold bg-light">Rp</span>
                            <input type="text" class="form-control input-rupiah fw-bold" id="budget_amount" name="amount" placeholder="0" required>
                        </div>
                        <div class="form-text text-muted">Aplikasi akan memberi peringatan saat pengeluaran pos ini mencapai <?= $alert_threshold ?>%.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Simpan Anggaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Anggaran -->
<div class="modal fade" id="modalEditBudget" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/budgets/edit.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_budget_id">
                <input type="hidden" name="month" value="<?= $selected_month ?>">
                <input type="hidden" name="year" value="<?= $selected_year ?>">

                <div class="modal-header" style="background: var(--color-burgundy-dark); color: #fff;">
                    <h5 class="modal-title"><i class="bi bi-pencil-square text-gold me-2"></i> Edit Plafon Anggaran</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" class="form-control bg-light" id="edit_budget_cat_name" readonly disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="edit_budget_amount">Nominal Plafon Baru (Rp)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold text-gold bg-light">Rp</span>
                            <input type="text" class="form-control input-rupiah fw-bold" id="edit_budget_amount" name="amount" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Perbarui Anggaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_scripts = '
<script>
document.querySelectorAll(".btn-edit-budget").forEach(btn => {
    btn.addEventListener("click", function() {
        document.getElementById("edit_budget_id").value = this.dataset.id;
        document.getElementById("edit_budget_cat_name").value = this.dataset.categoryName;
        document.getElementById("edit_budget_amount").value = this.dataset.amount;
        
        const modal = new bootstrap.Modal(document.getElementById("modalEditBudget"));
        modal.show();
    });
});
</script>
';
require_once __DIR__ . '/../includes/footer.php';
?>

