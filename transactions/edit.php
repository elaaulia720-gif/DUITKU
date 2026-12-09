<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Form Edit Transaksi
 */
$page_title = 'Edit Transaksi';
$current_page = 'transactions';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect('/transactions/index.php');
}

// Ambil transaksi milik user
$stmt_t = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
$stmt_t->execute([$id, $user_id]);
$tx = $stmt_t->fetch();

if (!$tx) {
    set_flash('danger', 'Transaksi tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('/transactions/index.php');
}

// Ambil kategori user
$stmt_c = $pdo->prepare("SELECT id, name, type, icon, color FROM categories WHERE user_id = ? ORDER BY name ASC");
$stmt_c->execute([$user_id]);
$categories = $stmt_c->fetchAll();

$error = '';
$selected_type = $tx['type'];
$amount_val = format_rupiah($tx['amount'], false);
$date_val = $tx['transaction_date'];
$cat_val = $tx['category_id'];
$desc_val = $tx['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $type = $_POST['type'] ?? 'expense';
    $amount_raw = $_POST['amount'] ?? '0';
    $amount = (float)str_replace(['.', ',', 'Rp', ' '], '', $amount_raw);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $transaction_date = trim($_POST['transaction_date'] ?? date('Y-m-d'));
    $description = trim($_POST['description'] ?? '');

    $selected_type = $type;
    $amount_val = $amount_raw;
    $date_val = $transaction_date;
    $cat_val = $category_id;
    $desc_val = $description;

    if (!in_array($type, ['income', 'expense'])) {
        $error = 'Jenis transaksi tidak valid.';
    } elseif ($amount <= 0) {
        $error = 'Nominal transaksi harus lebih besar dari 0.';
    } elseif ($category_id <= 0) {
        $error = 'Silakan pilih kategori transaksi.';
    } elseif (empty($transaction_date)) {
        $error = 'Tanggal transaksi wajib diisi.';
    } else {
        // Validasi kepemilikan kategori
        $stmt_cv = $pdo->prepare("SELECT id, name FROM categories WHERE id = ? AND user_id = ?");
        $stmt_cv->execute([$category_id, $user_id]);
        $cat_info = $stmt_cv->fetch();

        if (!$cat_info) {
            $error = 'Kategori yang dipilih tidak valid.';
        } else {
            try {
                $stmt_up = $pdo->prepare("UPDATE transactions SET category_id = ?, type = ?, amount = ?, transaction_date = ?, description = ? WHERE id = ? AND user_id = ?");
                $stmt_up->execute([$category_id, $type, $amount, $transaction_date, $description, $id, $user_id]);

                set_flash('success', 'Transaksi <strong>' . e($cat_info['name']) . '</strong> berhasil diperbarui.');
                redirect('/transactions/index.php');
            } catch (PDOException $e) {
                $error = 'Gagal memperbarui transaksi: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-luxury">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-pencil-square text-gold"></i> Edit Transaksi #<?= $tx['id'] ?>
                </h5>
                <a href="<?= BASE_URL ?>/transactions/index.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar
                </a>
            </div>
            <div class="card-luxury-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <div class="mb-4">
                        <label class="form-label d-block text-center mb-2">Jenis Aliran Keuangan</label>
                        <div class="d-flex justify-content-center gap-3">
                            <div class="form-check form-check-inline m-0">
                                <input class="btn-check" type="radio" name="type" id="type_expense" value="expense" <?= ($selected_type === 'expense') ? 'checked' : '' ?> onchange="filterCategories()">
                                <label class="btn btn-outline-danger px-4 py-2 fw-semibold d-flex align-items-center gap-2" for="type_expense">
                                    <i class="bi bi-arrow-up-right-circle"></i> Pengeluaran (Expense)
                                </label>
                            </div>
                            <div class="form-check form-check-inline m-0">
                                <input class="btn-check" type="radio" name="type" id="type_income" value="income" <?= ($selected_type === 'income') ? 'checked' : '' ?> onchange="filterCategories()">
                                <label class="btn btn-outline-success px-4 py-2 fw-semibold d-flex align-items-center gap-2" for="type_income">
                                    <i class="bi bi-arrow-down-left-circle"></i> Pemasukan (Income)
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="amount">Nominal Transaksi (Rp)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold text-gold bg-light">Rp</span>
                            <input type="text" class="form-control input-rupiah fw-bold" id="amount" name="amount" value="<?= e($amount_val) ?>" placeholder="0" required style="font-size: 1.5rem; color: var(--color-burgundy-dark);">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="transaction_date">Tanggal Transaksi</label>
                            <input type="date" class="form-control" id="transaction_date" name="transaction_date" value="<?= e($date_val) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Kategori Pos</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>" <?= ($cat_val == $cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="description">Keterangan / Catatan Transaksi</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= e($desc_val) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/transactions/index.php" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-gold px-4">
                            <i class="bi bi-check-lg me-1"></i> Perbarui Transaksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extra_scripts = '
<script>
function filterCategories() {
    const isExpense = document.getElementById("type_expense").checked;
    const currentType = isExpense ? "expense" : "income";
    const select = document.getElementById("category_id");
    const options = select.querySelectorAll("option");
    
    options.forEach(opt => {
        if (!opt.value) return;
        if (opt.dataset.type === currentType) {
            opt.style.display = "";
        } else {
            opt.style.display = "none";
            if (select.value === opt.value) {
                select.value = "";
            }
        }
    });
}
document.addEventListener("DOMContentLoaded", filterCategories);
</script>
';
require_once __DIR__ . '/../includes/footer.php';
?>

