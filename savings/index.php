<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Kelola Target Tabungan & Setoran Tabungan
 */
$page_title = 'Target Tabungan';
$current_page = 'savings';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Ambil semua target tabungan user
$stmt_g = $pdo->prepare("SELECT g.*, 
    (SELECT COALESCE(SUM(amount), 0) FROM savings_transactions WHERE savings_goal_id = g.id AND user_id = :uid1) as total_deposited,
    (SELECT COUNT(*) FROM savings_transactions WHERE savings_goal_id = g.id AND user_id = :uid2) as deposit_count
    FROM savings_goals g
    WHERE g.user_id = :uid3
    ORDER BY g.status ASC, g.id DESC");
$stmt_g->execute([':uid1' => $user_id, ':uid2' => $user_id, ':uid3' => $user_id]);
$goals = $stmt_g->fetchAll();

// Total Metrik Tabungan
$total_target_all = 0;
$total_saved_all = 0;
$active_goals = 0;
$achieved_goals = 0;

foreach ($goals as $g) {
    $total_target_all += (float)$g['target_amount'];
    $total_saved_all += (float)$g['total_deposited'];
    if ($g['status'] === 'achieved') {
        $achieved_goals++;
    } else {
        $active_goals++;
    }
}

// Ambil riwayat setoran terbaru
$stmt_hist = $pdo->prepare("SELECT st.*, sg.name as goal_name 
    FROM savings_transactions st 
    JOIN savings_goals sg ON st.savings_goal_id = sg.id 
    WHERE st.user_id = ? 
    ORDER BY st.transaction_date DESC, st.id DESC LIMIT 5");
$stmt_hist->execute([$user_id]);
$recent_deposits = $stmt_hist->fetchAll();
?>

<!-- Header & Aksi -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-piggy-bank text-gold me-2"></i>Target Tabungan & Impian</h3>
        <p class="text-muted small mb-0">Wujudkan rencana finansial masa depan dengan pencatatan setoran yang disiplin</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/savings/history.php" class="btn btn-outline-burgundy">
            <i class="bi bi-clock-history me-1"></i> Riwayat Semua Setoran
        </a>
        <button type="button" class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#modalAddGoal">
            <i class="bi bi-plus-circle-fill me-1"></i> Buat Target Tabungan
        </button>
    </div>
</div>

<!-- Kartu Ringkasan Metrik Tabungan -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card-luxury p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Dana Terkumpul</div>
                    <div class="stat-value text-success" style="font-size: 1.35rem;"><?= format_rupiah($total_saved_all) ?></div>
                    <span class="small text-muted">Aset tabungan aktif</span>
                </div>
                <div class="stat-icon-wrapper" style="color: #2E7D32; background: rgba(46, 125, 50, 0.1);">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-luxury p-3 stat-card stat-burgundy">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Total Target Impian</div>
                    <div class="stat-value" style="font-size: 1.35rem;"><?= format_rupiah($total_target_all) ?></div>
                    <span class="small text-muted">Akumulasi seluruh target</span>
                </div>
                <div class="stat-icon-wrapper" style="color: var(--color-burgundy); background: var(--color-burgundy-subtle);">
                    <i class="bi bi-flag"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-luxury p-3 stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Target Aktif Berjalan</div>
                    <div class="stat-value" style="font-size: 1.35rem;"><?= $active_goals ?> Target</div>
                    <span class="small text-muted">Dalam proses pengumpulan</span>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-luxury p-3 stat-card stat-green">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">Target Selesai / Tercapai</div>
                    <div class="stat-value text-success" style="font-size: 1.35rem;"><?= $achieved_goals ?> Impian</div>
                    <span class="small text-muted">Pencapaian berhasil</span>
                </div>
                <div class="stat-icon-wrapper" style="color: #2E7D32; background: rgba(46, 125, 50, 0.1);">
                    <i class="bi bi-trophy"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Kartu Target Tabungan -->
<div class="row g-4 mb-4">
    <?php if (empty($goals)): ?>
        <div class="col-12">
            <div class="card-luxury text-center py-5">
                <i class="bi bi-piggy-bank text-gold fs-1 d-block mb-3"></i>
                <h5 class="fw-bold" style="color: var(--color-burgundy-dark);">Belum Ada Target Tabungan</h5>
                <p class="text-muted small mb-3">Mulailah menentukan impian finansial Anda seperti Dana Darurat, Liburan, atau Kendaraan Impian.</p>
                <div>
                    <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddGoal">
                        <i class="bi bi-plus-lg me-1"></i> Buat Target Pertama Sekarang
                    </button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($goals as $g): 
            $deposited = (float)$g['total_deposited'];
            $target = (float)$g['target_amount'];
            $remaining = max(0, $target - $deposited);
            $percent = $target > 0 ? round(($deposited / $target) * 100, 1) : 0;
            $is_achieved = $percent >= 100 || $g['status'] === 'achieved';
        ?>
            <div class="col-lg-6">
                <div class="card-luxury h-100 <?= $is_achieved ? 'border-success' : '' ?>">
                    <div class="card-luxury-header" style="background: <?= $is_achieved ? 'rgba(46, 125, 50, 0.05)' : '#FFF' ?>;">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="card-luxury-title mb-0">
                                    <i class="bi <?= $is_achieved ? 'bi-check-circle-fill text-success' : 'bi-piggy-bank-fill text-gold' ?>"></i>
                                    <?= e($g['name']) ?>
                                </h5>
                                <?php if ($is_achieved): ?>
                                    <span class="badge bg-success">Tercapai 100%</span>
                                <?php else: ?>
                                    <span class="badge badge-gold"><?= $percent ?>% Tercapai</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($g['target_date'])): ?>
                                <small class="text-muted d-block mt-1">
                                    <i class="bi bi-calendar-event me-1"></i> Target Selesai: <?= format_date_id($g['target_date']) ?>
                                </small>
                            <?php endif; ?>
                        </div>

                        <!-- Dropdown Aksi Goal -->
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <button class="dropdown-item small btn-edit-goal" 
                                            data-id="<?= $g['id'] ?>"
                                            data-name="<?= e($g['name']) ?>"
                                            data-target="<?= format_rupiah($g['target_amount'], false) ?>"
                                            data-date="<?= e($g['target_date'] ?? '') ?>"
                                            data-status="<?= $g['status'] ?>"
                                            data-notes="<?= e($g['notes'] ?? '') ?>">
                                        <i class="bi bi-pencil me-2 text-primary"></i> Edit Target
                                    </button>
                                </li>
                                <li>
                                    <a class="dropdown-item small text-danger btn-confirm-delete" 
                                       href="<?= BASE_URL ?>/savings/delete.php?id=<?= $g['id'] ?>&token=<?= csrf_token() ?>"
                                       data-message="Hapus target tabungan '<?= e($g['name']) ?>' beserta seluruh riwayat setorannya?">
                                        <i class="bi bi-trash me-2"></i> Hapus Target
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="card-luxury-body">
                        <!-- Progress Bar Pencapaian -->
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Progres Terkumpul:</span>
                            <strong class="text-success"><?= format_rupiah($deposited) ?> dari <?= format_rupiah($target) ?></strong>
                        </div>
                        <div class="progress progress-luxury mb-3" style="height: 12px;">
                            <div class="progress-bar <?= $is_achieved ? 'bg-success' : '' ?>" role="progressbar" 
                                 style="width: <?= min(100, $percent) ?>%;" 
                                 aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>

                        <div class="row g-2 p-2 rounded-2 mb-3 small" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                            <div class="col-6">
                                <span class="text-muted d-block">Sisa Kekurangan:</span>
                                <strong class="<?= $remaining > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= $remaining > 0 ? format_rupiah($remaining) : 'Lunas / Tercapai' ?>
                                </strong>
                            </div>
                            <div class="col-6 text-end">
                                <span class="text-muted d-block">Total Setoran:</span>
                                <strong><?= $g['deposit_count'] ?> kali transaksi</strong>
                            </div>
                        </div>

                        <?php if (!empty($g['notes'])): ?>
                            <p class="text-muted small mb-3 fst-italic">
                                <i class="bi bi-chat-left-text me-1"></i> <?= e($g['notes']) ?>
                            </p>
                        <?php endif; ?>

                        <!-- Tombol Setor Tabungan -->
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <a href="<?= BASE_URL ?>/savings/history.php?goal_id=<?= $g['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-list-check me-1"></i> Riwayat Setoran
                            </a>
                            <button type="button" class="btn btn-sm btn-gold btn-open-deposit" 
                                    data-id="<?= $g['id'] ?>" 
                                    data-name="<?= e($g['name']) ?>"
                                    data-remaining="<?= format_rupiah($remaining) ?>">
                                <i class="bi bi-coin me-1"></i> Setor Tabungan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Buat Target Tabungan Baru -->
<div class="modal fade" id="modalAddGoal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/savings/create.php">
                <?= csrf_field() ?>
                <div class="modal-header" style="background: var(--color-burgundy-gradient); color: #fff;">
                    <h5 class="modal-title"><i class="bi bi-piggy-bank text-gold me-2"></i> Buat Target Tabungan Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="goal_name">Nama Impian / Target</label>
                        <input type="text" class="form-control" id="goal_name" name="name" placeholder="Contoh: Dana Darurat, DP Rumah, Liburan Paris..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="target_amount">Nominal Target Tabungan (Rp)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold text-gold bg-light">Rp</span>
                            <input type="text" class="form-control input-rupiah fw-bold" id="target_amount" name="target_amount" placeholder="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="target_date">Target Waktu Tercapai <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="date" class="form-control" id="target_date" name="target_date">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="notes">Catatan Tambahan <span class="text-muted fw-normal">(Opsional)</span></label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Tujuan atau motivasi tabungan ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Simpan Target Impian</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Setor Tabungan -->
<div class="modal fade" id="modalDeposit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/savings/deposit.php">
                <?= csrf_field() ?>
                <input type="hidden" name="savings_goal_id" id="deposit_goal_id">
                
                <div class="modal-header" style="background: var(--color-burgundy-dark); color: #fff;">
                    <h5 class="modal-title"><i class="bi bi-coin text-gold me-2"></i> Setor ke Tabungan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 mb-3 text-start small" style="background: var(--color-ivory-soft); border: 1px dashed var(--color-gold-border);">
                        <div class="text-muted">Target Tabungan:</div>
                        <h6 class="fw-bold mb-1" id="deposit_goal_name" style="color: var(--color-burgundy-dark);">-</h6>
                        <div class="text-muted">Sisa kekurangan: <span class="fw-bold text-danger" id="deposit_goal_remaining">-</span></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="deposit_amount">Jumlah Setoran (Rp)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold text-gold bg-light">Rp</span>
                            <input type="text" class="form-control input-rupiah fw-bold" id="deposit_amount" name="amount" placeholder="0" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="deposit_date">Tanggal Setoran</label>
                        <input type="date" class="form-control" id="deposit_date" name="transaction_date" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="deposit_notes">Catatan Setoran <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" class="form-control" id="deposit_notes" name="notes" placeholder="Contoh: Sisihan gaji bulanan, bonus sampingan...">
                    </div>

                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-shield-check text-gold me-1"></i> Setoran akan dipindahkan dari saldo kas bebas ke tabungan tanpa pencatatan ganda.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Konfirmasi Setoran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Target Tabungan -->
<div class="modal fade" id="modalEditGoal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/savings/edit.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_goal_id">
                
                <div class="modal-header" style="background: var(--color-burgundy-dark); color: #fff;">
                    <h5 class="modal-title"><i class="bi bi-pencil-square text-gold me-2"></i> Edit Target Tabungan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="edit_goal_name">Nama Target</label>
                        <input type="text" class="form-control" id="edit_goal_name" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="edit_goal_target">Nominal Target (Rp)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold text-gold bg-light">Rp</span>
                            <input type="text" class="form-control input-rupiah fw-bold" id="edit_goal_target" name="target_amount" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="edit_goal_date">Target Waktu</label>
                            <input type="date" class="form-control" id="edit_goal_date" name="target_date">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="edit_goal_status">Status Target</label>
                            <select class="form-select" id="edit_goal_status" name="status">
                                <option value="active">Aktif (Berjalan)</option>
                                <option value="achieved">Tercapai (Selesai)</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="edit_goal_notes">Catatan</label>
                        <textarea class="form-control" id="edit_goal_notes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Perbarui Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra_scripts = '
<script>
// Modal Setor Tabungan
document.querySelectorAll(".btn-open-deposit").forEach(btn => {
    btn.addEventListener("click", function() {
        document.getElementById("deposit_goal_id").value = this.dataset.id;
        document.getElementById("deposit_goal_name").textContent = this.dataset.name;
        document.getElementById("deposit_goal_remaining").textContent = this.dataset.remaining;
        
        const modal = new bootstrap.Modal(document.getElementById("modalDeposit"));
        modal.show();
    });
});

// Modal Edit Goal
document.querySelectorAll(".btn-edit-goal").forEach(btn => {
    btn.addEventListener("click", function() {
        document.getElementById("edit_goal_id").value = this.dataset.id;
        document.getElementById("edit_goal_name").value = this.dataset.name;
        document.getElementById("edit_goal_target").value = this.dataset.target;
        document.getElementById("edit_goal_date").value = this.dataset.date;
        document.getElementById("edit_goal_status").value = this.dataset.status;
        document.getElementById("edit_goal_notes").value = this.dataset.notes;

        const modal = new bootstrap.Modal(document.getElementById("modalEditGoal"));
        modal.show();
    });
});
</script>
';
require_once __DIR__ . '/../includes/footer.php';
?>

