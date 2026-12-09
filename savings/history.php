<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Riwayat Transaksi Setoran Tabungan
 */
$page_title = 'Riwayat Setoran Tabungan';
$current_page = 'savings';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

$goal_id = (int)($_GET['goal_id'] ?? 0);

// Ambil list semua target tabungan user untuk dropdown filter
$stmt_all_g = $pdo->prepare("SELECT id, name FROM savings_goals WHERE user_id = ? ORDER BY name ASC");
$stmt_all_g->execute([$user_id]);
$all_goals = $stmt_all_g->fetchAll();

// Query riwayat setoran
$where = ["st.user_id = :uid"];
$params = [':uid' => $user_id];

if ($goal_id > 0) {
    $where[] = "st.savings_goal_id = :gid";
    $params[':gid'] = $goal_id;
}

$where_clause = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT st.*, sg.name as goal_name, sg.target_amount 
    FROM savings_transactions st 
    JOIN savings_goals sg ON st.savings_goal_id = sg.id 
    WHERE $where_clause 
    ORDER BY st.transaction_date DESC, st.id DESC");
$stmt->execute($params);
$deposits = $stmt->fetchAll();

// Total deposit dalam filter
$total_filtered_deposit = array_sum(array_column($deposits, 'amount'));
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-clock-history text-gold me-2"></i>Riwayat Setoran Tabungan</h3>
        <p class="text-muted small mb-0">Rincian mutasi dana yang telah dialokasikan ke pos target impian</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/savings/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Target
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card-luxury mb-4">
    <div class="card-luxury-body p-3">
        <form method="GET" action="" class="row g-3 align-items-center">
            <div class="col-md-5">
                <label class="form-label small mb-1" for="goal_id">Filter Target Impian</label>
                <select class="form-select form-select-sm" id="goal_id" name="goal_id" onchange="this.form.submit()">
                    <option value="0">-- Semua Target Impian --</option>
                    <?php foreach ($all_goals as $g): ?>
                        <option value="<?= $g['id'] ?>" <?= ($goal_id == $g['id']) ? 'selected' : '' ?>>
                            <?= e($g['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7 text-md-end pt-3 pt-md-0">
                <span class="text-muted small">Total Mutasi Setoran:</span>
                <h4 class="mb-0 fw-bold text-success" style="font-family: var(--font-serif);"><?= format_rupiah($total_filtered_deposit) ?></h4>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Riwayat -->
<div class="card-luxury">
    <div class="card-luxury-header">
        <h5 class="card-luxury-title"><i class="bi bi-list-check"></i> Daftar Mutasi Setoran (<?= count($deposits) ?> Catatan)</h5>
    </div>
    <div class="card-luxury-body p-0">
        <div class="table-responsive">
            <table class="table table-luxury mb-0">
                <thead>
                    <tr>
                        <th style="width: 140px;">Tanggal Setor</th>
                        <th>Target Impian</th>
                        <th>Catatan / Keterangan</th>
                        <th class="text-end" style="width: 180px;">Jumlah Setor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($deposits)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-gold"></i>
                                Belum ada riwayat setoran tabungan untuk filter ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($deposits as $d): ?>
                            <tr>
                                <td class="fw-medium text-nowrap">
                                    <i class="bi bi-calendar-check text-gold me-1"></i> <?= date('d/m/Y', strtotime($d['transaction_date'])) ?>
                                </td>
                                <td>
                                    <span class="badge badge-gold me-1"><i class="bi bi-piggy-bank"></i></span>
                                    <span class="fw-semibold" style="color: var(--color-burgundy-dark);"><?= e($d['goal_name']) ?></span>
                                </td>
                                <td>
                                    <span class="text-muted small"><?= e($d['notes'] ?: 'Setoran tunai / transfer') ?></span>
                                </td>
                                <td class="text-end fw-bold text-success">
                                    + <?= format_rupiah($d['amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

