<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Kelola Kategori Transaksi
 */
$page_title = 'Kelola Kategori Transaksi';
$current_page = 'categories';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Ambil semua kategori milik user
$stmt = $pdo->prepare("SELECT c.*, 
    (SELECT COUNT(*) FROM transactions WHERE category_id = c.id AND user_id = :uid1) as tx_count,
    (SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE category_id = c.id AND user_id = :uid2) as total_amount
    FROM categories c 
    WHERE c.user_id = :uid3 
    ORDER BY c.type ASC, c.name ASC");
$stmt->execute([':uid1' => $user_id, ':uid2' => $user_id, ':uid3' => $user_id]);
$categories = $stmt->fetchAll();

$income_categories = array_filter($categories, function($c) { return $c['type'] === 'income'; });
$expense_categories = array_filter($categories, function($c) { return $c['type'] === 'expense'; });
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-tags text-gold me-2"></i>Kategori Transaksi</h3>
        <p class="text-muted small mb-0">Kelola dan sesuaikan pos pemasukan dan pengeluaran pribadi Anda</p>
    </div>
    <button type="button" class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori Baru
    </button>
</div>

<div class="row g-4">
    <!-- Kategori Pemasukan -->
    <div class="col-lg-6">
        <div class="card-luxury h-100">
            <div class="card-luxury-header" style="border-left: 4px solid #2E7D32;">
                <h5 class="card-luxury-title">
                    <i class="bi bi-arrow-down-left-circle-fill text-success"></i> Kategori Pemasukan
                </h5>
                <span class="badge badge-gold"><?= count($income_categories) ?> Kategori</span>
            </div>
            <div class="card-luxury-body p-0">
                <div class="table-responsive">
                    <table class="table table-luxury mb-0">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-center">Transaksi</th>
                                <th class="text-end">Total Tercatat</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($income_categories)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Belum ada kategori pemasukan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($income_categories as $cat): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-2" 
                                                      style="width: 32px; height: 32px; background: <?= e($cat['color']) ?>20; color: <?= e($cat['color']) ?>;">
                                                    <i class="bi <?= e($cat['icon'] ?: 'bi-tag') ?>"></i>
                                                </span>
                                                <span class="fw-semibold"><?= e($cat['name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border"><?= $cat['tx_count'] ?> kali</span>
                                        </td>
                                        <td class="text-end fw-semibold text-success">
                                            <?= format_rupiah($cat['total_amount']) ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary btn-edit-category" 
                                                        data-id="<?= $cat['id'] ?>" 
                                                        data-name="<?= e($cat['name']) ?>" 
                                                        data-type="<?= $cat['type'] ?>" 
                                                        data-icon="<?= e($cat['icon']) ?>" 
                                                        data-color="<?= e($cat['color']) ?>"
                                                        title="Edit Kategori">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="<?= BASE_URL ?>/categories/delete.php?id=<?= $cat['id'] ?>&token=<?= csrf_token() ?>" 
                                                   class="btn btn-outline-danger btn-confirm-delete" 
                                                   data-message="Hapus kategori '<?= e($cat['name']) ?>'? Kategori hanya dapat dihapus jika belum digunakan pada transaksi."
                                                   title="Hapus Kategori">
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
    </div>

    <!-- Kategori Pengeluaran -->
    <div class="col-lg-6">
        <div class="card-luxury h-100">
            <div class="card-luxury-header" style="border-left: 4px solid var(--color-burgundy);">
                <h5 class="card-luxury-title">
                    <i class="bi bi-arrow-up-right-circle-fill text-danger"></i> Kategori Pengeluaran
                </h5>
                <span class="badge badge-burgundy"><?= count($expense_categories) ?> Kategori</span>
            </div>
            <div class="card-luxury-body p-0">
                <div class="table-responsive">
                    <table class="table table-luxury mb-0">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-center">Transaksi</th>
                                <th class="text-end">Total Tercatat</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($expense_categories)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Belum ada kategori pengeluaran.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($expense_categories as $cat): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-2" 
                                                      style="width: 32px; height: 32px; background: <?= e($cat['color']) ?>20; color: <?= e($cat['color']) ?>;">
                                                    <i class="bi <?= e($cat['icon'] ?: 'bi-tag') ?>"></i>
                                                </span>
                                                <span class="fw-semibold"><?= e($cat['name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border"><?= $cat['tx_count'] ?> kali</span>
                                        </td>
                                        <td class="text-end fw-semibold text-danger">
                                            <?= format_rupiah($cat['total_amount']) ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary btn-edit-category" 
                                                        data-id="<?= $cat['id'] ?>" 
                                                        data-name="<?= e($cat['name']) ?>" 
                                                        data-type="<?= $cat['type'] ?>" 
                                                        data-icon="<?= e($cat['icon']) ?>" 
                                                        data-color="<?= e($cat['color']) ?>"
                                                        title="Edit Kategori">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="<?= BASE_URL ?>/categories/delete.php?id=<?= $cat['id'] ?>&token=<?= csrf_token() ?>" 
                                                   class="btn btn-outline-danger btn-confirm-delete" 
                                                   data-message="Hapus kategori '<?= e($cat['name']) ?>'? Kategori hanya dapat dihapus jika belum digunakan pada transaksi."
                                                   title="Hapus Kategori">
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
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalAddCategory" tabindex="-1" aria-labelledby="modalAddCategoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/categories/create.php">
                <?= csrf_field() ?>
                <div class="modal-header" style="background: var(--color-burgundy-gradient); color: #fff;">
                    <h5 class="modal-title" id="modalAddCategoryLabel"><i class="bi bi-plus-circle text-gold me-2"></i> Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="cat_name">Nama Kategori</label>
                        <input type="text" class="form-control" id="cat_name" name="name" placeholder="Contoh: Skincare & Perawatan" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="cat_type">Jenis Aliran Kas</label>
                        <select class="form-select" id="cat_type" name="type" required>
                            <option value="expense">Pengeluaran (Expense)</option>
                            <option value="income">Pemasukan (Income)</option>
                        </select>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="cat_icon">Pilihan Ikon (Bootstrap Icons)</label>
                            <select class="form-select" id="cat_icon" name="icon">
                                <option value="bi-tag">bi-tag (Umum)</option>
                                <option value="bi-cash-stack">bi-cash-stack (Gaji/Uang)</option>
                                <option value="bi-cup-straw">bi-cup-straw (Makanan)</option>
                                <option value="bi-bag-heart">bi-bag-heart (Belanja)</option>
                                <option value="bi-car-front">bi-car-front (Kendaraan)</option>
                                <option value="bi-receipt">bi-receipt (Tagihan)</option>
                                <option value="bi-controller">bi-controller (Hiburan)</option>
                                <option value="bi-heart-pulse">bi-heart-pulse (Kesehatan)</option>
                                <option value="bi-book">bi-book (Pendidikan)</option>
                                <option value="bi-shop">bi-shop (Bisnis)</option>
                                <option value="bi-gift">bi-gift (Hadiah)</option>
                                <option value="bi-airplane">bi-airplane (Travel)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cat_color">Warna Kategori</label>
                            <input type="color" class="form-control form-control-color w-100" id="cat_color" name="color" value="#C5A253" title="Pilih warna">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="modalEditCategory" tabindex="-1" aria-labelledby="modalEditCategoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/categories/edit.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_cat_id">
                <div class="modal-header" style="background: var(--color-burgundy-dark); color: #fff;">
                    <h5 class="modal-title" id="modalEditCategoryLabel"><i class="bi bi-pencil-square text-gold me-2"></i> Edit Kategori</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="edit_cat_name">Nama Kategori</label>
                        <input type="text" class="form-control" id="edit_cat_name" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="edit_cat_type">Jenis Aliran Kas</label>
                        <select class="form-select" id="edit_cat_type" name="type" required>
                            <option value="expense">Pengeluaran (Expense)</option>
                            <option value="income">Pemasukan (Income)</option>
                        </select>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="edit_cat_icon">Pilihan Ikon</label>
                            <select class="form-select" id="edit_cat_icon" name="icon">
                                <option value="bi-tag">bi-tag (Umum)</option>
                                <option value="bi-cash-stack">bi-cash-stack (Gaji/Uang)</option>
                                <option value="bi-cup-straw">bi-cup-straw (Makanan)</option>
                                <option value="bi-bag-heart">bi-bag-heart (Belanja)</option>
                                <option value="bi-car-front">bi-car-front (Kendaraan)</option>
                                <option value="bi-receipt">bi-receipt (Tagihan)</option>
                                <option value="bi-controller">bi-controller (Hiburan)</option>
                                <option value="bi-heart-pulse">bi-heart-pulse (Kesehatan)</option>
                                <option value="bi-book">bi-book (Pendidikan)</option>
                                <option value="bi-shop">bi-shop (Bisnis)</option>
                                <option value="bi-gift">bi-gift (Hadiah)</option>
                                <option value="bi-airplane">bi-airplane (Travel)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="edit_cat_color">Warna Kategori</label>
                            <input type="color" class="form-control form-control-color w-100" id="edit_cat_color" name="color" value="#C5A253">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Perbarui Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
$extra_scripts = '
<script>
document.querySelectorAll(".btn-edit-category").forEach(btn => {
    btn.addEventListener("click", function() {
        document.getElementById("edit_cat_id").value = this.dataset.id;
        document.getElementById("edit_cat_name").value = this.dataset.name;
        document.getElementById("edit_cat_type").value = this.dataset.type;
        document.getElementById("edit_cat_icon").value = this.dataset.icon;
        document.getElementById("edit_cat_color").value = this.dataset.color;
        
        const modal = new bootstrap.Modal(document.getElementById("modalEditCategory"));
        modal.show();
    });
});
</script>
';
require_once __DIR__ . '/../includes/footer.php'; 
?>

