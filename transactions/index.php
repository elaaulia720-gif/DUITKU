<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Daftar & Riwayat Transaksi (Pencarian & Filter)
 */
$page_title = 'Daftar Transaksi';
$current_page = 'transactions';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Ambil list kategori untuk dropdown filter
$stmt_cat = $pdo->prepare("SELECT id, name, type, icon, color FROM categories WHERE user_id = ? ORDER BY type, name");
$stmt_cat->execute([$user_id]);
$all_categories = $stmt_cat->fetchAll();

// Parameter Filter & Pencarian
$filter_type = trim($_GET['type'] ?? '');
$filter_category = (int)($_GET['category_id'] ?? 0);
$start_date = trim($_GET['start_date'] ?? date('Y-m-01')); // Default awal bulan ini
$end_date = trim($_GET['end_date'] ?? date('Y-m-t'));     // Default akhir bulan ini
$search = trim($_GET['search'] ?? '');

// Susun Query Dinamis
$where = ["t.user_id = :user_id"];
$params = [':user_id' => $user_id];

if (!empty($filter_type) && in_array($filter_type, ['income', 'expense'])) {
    $where[] = "t.type = :type";
    $params[':type'] = $filter_type;
}

if ($filter_category > 0) {
    $where[] = "t.category_id = :cat_id";
    $params[':cat_id'] = $filter_category;
}

if (!empty($start_date)) {
    $where[] = "t.transaction_date >= :start_date";
    $params[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $where[] = "t.transaction_date <= :end_date";
    $params[':end_date'] = $end_date;
}

if (!empty($search)) {
    $where[] = "(t.description LIKE :search OR c.name LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$where_clause = implode(' AND ', $where);

// Ambil Total Ringkasan berdasarkan Filter Saat Ini
$stmt_sum = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END), 0) as filter_income,
    COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) as filter_expense,
    COUNT(t.id) as filter_count
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE $where_clause");
$stmt_sum->execute($params);
$sum_stats = $stmt_sum->fetch();

$filter_income = (float)$sum_stats['filter_income'];
$filter_expense = (float)$sum_stats['filter_expense'];
$filter_net = $filter_income - $filter_expense;

// Ambil Data Transaksi
$query = "SELECT t.*, c.name as category_name, c.icon as category_icon, c.color as category_color 
          FROM transactions t
          LEFT JOIN categories c ON t.category_id = c.id
          WHERE $where_clause
          ORDER BY t.transaction_date DESC, t.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();
?>

<!-- Header Halaman & Aksi -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-receipt-cutoff text-gold me-2"></i>Catatan Transaksi Keuangan</h3>
        <p class="text-muted small mb-0">Pantau dan kelola seluruh rekaman pemasukan dan pengeluaran Anda</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/import_export/index.php" class="btn btn-outline-burgundy">
            <i class="bi bi-cloud-arrow-up me-1"></i> Import / Export
        </a>
        <a href="<?= BASE_URL ?>/transactions/create.php" class="btn btn-gold">
            <i class="bi bi-plus-circle-fill me-1"></i> Catat Transaksi
        </a>
    </div>
</div>

<!-- Ringkasan Filter Card -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card stat-green">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Pemasukan Periode Ini</div>
                    <div class="stat-value text-success" style="font-size: 1.35rem;"><?= format_rupiah($filter_income) ?></div>
                </div>
                <div class="stat-icon-wrapper" style="color: #2E7D32; background: rgba(46, 125, 50, 0.1);">
                    <i class="bi bi-arrow-down-left"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card stat-burgundy">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Pengeluaran Periode Ini</div>
                    <div class="stat-value text-danger" style="font-size: 1.35rem;"><?= format_rupiah($filter_expense) ?></div>
                </div>
                <div class="stat-icon-wrapper" style="color: var(--color-burgundy); background: var(--color-burgundy-subtle);">
                    <i class="bi bi-arrow-up-right"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-luxury p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Selisih Kas (Net)</div>
                    <div class="stat-value <?= $filter_net >= 0 ? 'text-success' : 'text-danger' ?>" style="font-size: 1.35rem;">
                        <?= format_rupiah($filter_net) ?>
                    </div>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Form Filter & Pencarian -->
<div class="card-luxury mb-4">
    <div class="card-luxury-body p-3">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="start_date">Dari Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" value="<?= e($start_date) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="end_date">Sampai Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" value="<?= e($end_date) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="type">Jenis Aliran</label>
                <select class="form-select form-select-sm" id="type" name="type">
                    <option value="">Semua Jenis</option>
                    <option value="income" <?= ($filter_type === 'income') ? 'selected' : '' ?>>Pemasukan</option>
                    <option value="expense" <?= ($filter_type === 'expense') ? 'selected' : '' ?>>Pengeluaran</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="category_id">Kategori</label>
                <select class="form-select form-select-sm" id="category_id" name="category_id">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($all_categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($filter_category == $c['id']) ? 'selected' : '' ?>>
                            [<?= $c['type'] === 'income' ? '+' : '-' ?>] <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="search">Cari Deskripsi</label>
                <input type="text" class="form-control form-control-sm" id="search" name="search" value="<?= e($search) ?>" placeholder="Kata kunci...">
            </div>
            <div class="col-12 d-flex justify-content-end gap-2 pt-2 border-top">
                <a href="<?= BASE_URL ?>/transactions/index.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset Filter
                </a>
                <button type="submit" class="btn btn-sm btn-burgundy">
                    <i class="bi bi-funnel-fill me-1"></i> Terapkan Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Transaksi -->
<div class="card-luxury">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title">
            <i class="bi bi-list-stars"></i> Riwayat Transaksi (<?= count($transactions) ?> Data Ditemukan)
        </h5>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-gold dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i> Unduh Transaksi
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><a class="dropdown-item small" href="<?= BASE_URL ?>/import_export/export_excel.php?start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&type=<?= urlencode($filter_type) ?>"><i class="bi bi-file-earmark-excel text-success me-2"></i> Ekspor ke Excel (.xlsx)</a></li>
                <li><a class="dropdown-item small" href="<?= BASE_URL ?>/import_export/export_csv.php?start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&type=<?= urlencode($filter_type) ?>"><i class="bi bi-file-earmark-text text-primary me-2"></i> Ekspor ke CSV</a></li>
            </ul>
        </div>
    </div>
    <div class="card-luxury-body p-0">
        <div class="table-responsive">
            <table class="table table-luxury mb-0">
                <thead>
                    <tr>
                        <th style="width: 130px;">Tanggal</th>
                        <th style="width: 140px;">Jenis</th>
                        <th>Kategori</th>
                        <th>Keterangan / Catatan</th>
                        <th class="text-end" style="width: 160px;">Nominal</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-gold"></i>
                                Tidak ada transaksi yang sesuai dengan kriteria filter saat ini.<br>
                                <a href="<?= BASE_URL ?>/transactions/create.php" class="btn btn-sm btn-gold mt-2">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Transaksi Sekarang
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="fw-medium text-nowrap">
                                    <i class="bi bi-calendar3 text-muted me-1 small"></i> <?= date('d/m/Y', strtotime($t->transaction_date ?? $t['transaction_date'])) ?>
                                </td>
                                <td>
                                    <?php if ($t['type'] === 'income'): ?>
                                        <span class="badge-income"><i class="bi bi-arrow-down-left me-1"></i> Pemasukan</span>
                                    <?php else: ?>
                                        <span class="badge-expense"><i class="bi bi-arrow-up-right me-1"></i> Pengeluaran</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-2" 
                                              style="width: 28px; height: 28px; background: <?= e($t['category_color'] ?? '#C5A253') ?>20; color: <?= e($t['category_color'] ?? '#C5A253') ?>;">
                                            <i class="bi <?= e($t['category_icon'] ?? 'bi-tag') ?>"></i>
                                        </span>
                                        <span class="fw-semibold"><?= e($t['category_name'] ?? 'Tanpa Kategori') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 280px;" title="<?= e($t['description']) ?>">
                                        <?= e($t['description'] ?: '-') ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold <?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= ($t['type'] === 'income' ? '+ ' : '- ') . format_rupiah($t['amount']) ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-detail-tx" 
                                                data-id="<?= $t['id'] ?>"
                                                data-date="<?= format_date_id($t['transaction_date']) ?>"
                                                data-type="<?= $t['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?>"
                                                data-type-raw="<?= $t['type'] ?>"
                                                data-category="<?= e($t['category_name']) ?>"
                                                data-amount="<?= format_rupiah($t['amount']) ?>"
                                                data-desc="<?= e($t['description'] ?: 'Tidak ada keterangan') ?>"
                                                title="Lihat Rincian">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <a href="<?= BASE_URL ?>/transactions/edit.php?id=<?= $t['id'] ?>" class="btn btn-outline-secondary" title="Edit Transaksi">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/transactions/delete.php?id=<?= $t['id'] ?>&token=<?= csrf_token() ?>" 
                                           class="btn btn-outline-danger btn-confirm-delete" 
                                           data-message="Apakah Anda yakin ingin menghapus transaksi ini sebesar <?= format_rupiah($t['amount']) ?>?"
                                           title="Hapus Transaksi">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Rincian Transaksi -->
<div class="modal fade" id="modalTxDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background: var(--color-burgundy-gradient); color: #fff;">
                <h5 class="modal-title"><i class="bi bi-receipt text-gold me-2"></i> Rincian Transaksi Keuangan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center p-3 mb-3 rounded-3" style="background: var(--color-ivory-soft); border: 1px dashed var(--color-gold-border);">
                    <div class="small text-muted mb-1">Nominal Transaksi</div>
                    <h2 class="mb-0 fw-bold" id="detailAmount" style="font-family: var(--font-serif);">Rp 0</h2>
                </div>
                <div class="list-group list-group-flush border-top border-bottom mb-3">
                    <div class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Tanggal:</span>
                        <strong id="detailDate">-</strong>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Jenis Transaksi:</span>
                        <span id="detailType" class="badge badge-gold">-</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Kategori:</span>
                        <strong id="detailCategory" style="color: var(--color-burgundy-dark);">-</strong>
                    </div>
                </div>
                <div class="p-3 bg-light rounded-3">
                    <div class="small fw-bold text-muted mb-1">Keterangan / Catatan:</div>
                    <p class="mb-0 text-dark small" id="detailDesc">-</p>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php
$extra_scripts = '
<script>
document.querySelectorAll(".btn-detail-tx").forEach(btn => {
    btn.addEventListener("click", function() {
        const amountEl = document.getElementById("detailAmount");
        amountEl.textContent = this.dataset.amount;
        if (this.dataset.typeRaw === "income") {
            amountEl.className = "mb-0 fw-bold text-success";
        } else {
            amountEl.className = "mb-0 fw-bold text-danger";
        }
        document.getElementById("detailDate").textContent = this.dataset.date;
        document.getElementById("detailType").textContent = this.dataset.type;
        document.getElementById("detailCategory").textContent = this.dataset.category;
        document.getElementById("detailDesc").textContent = this.dataset.desc;

        const modal = new bootstrap.Modal(document.getElementById("modalTxDetail"));
        modal.show();
    });
});
</script>
';
require_once __DIR__ . '/../includes/footer.php';
?>

