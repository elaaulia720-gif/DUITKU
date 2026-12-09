<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Profil & Pengaturan Akun
 */
$page_title = 'Profil & Pengaturan Akun';
$current_page = 'profile';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Ambil settings user
$stmt_set = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
$stmt_set->execute([$user_id]);
$settings = $stmt_set->fetch();
if (!$settings) {
    $settings = ['currency_symbol' => 'Rp', 'currency_code' => 'IDR', 'alert_threshold_percent' => 80];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $threshold = (int)($_POST['alert_threshold_percent'] ?? 80);

        if (empty($name)) {
            $error = 'Nama lengkap tidak boleh kosong.';
        } else {
            $stmt_u = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $stmt_u->execute([$name, $phone, $user_id]);

            // Update settings
            $stmt_s = $pdo->prepare("INSERT INTO user_settings (user_id, alert_threshold_percent) VALUES (?, ?) 
                                      ON DUPLICATE KEY UPDATE alert_threshold_percent = VALUES(alert_threshold_percent)");
            $stmt_s->execute([$user_id, $threshold]);

            $_SESSION['user_name'] = $name;
            set_flash('success', 'Profil dan preferensi berhasil diperbarui.');
            redirect('/auth/profile.php');
        }
    } elseif ($action === 'change_password') {
        $old_pass = $_POST['old_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        $stmt_p = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt_p->execute([$user_id]);
        $current_hash = $stmt_p->fetchColumn();

        if (!password_verify($old_pass, $current_hash)) {
            $error = 'Kata sandi saat ini tidak sesuai.';
        } elseif (strlen($new_pass) < 6) {
            $error = 'Kata sandi baru minimal harus 6 karakter.';
        } elseif ($new_pass !== $confirm_pass) {
            $error = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $stmt_up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt_up->execute([$new_hash, $user_id]);

            set_flash('success', 'Kata sandi berhasil diperbarui dengan aman.');
            redirect('/auth/profile.php');
        }
    }
}
?>

<div class="row g-4">
    <!-- Kolom Kiri: Profil & Avatar -->
    <div class="col-lg-4">
        <div class="card-luxury text-center p-4">
            <div class="user-avatar-circle mx-auto mb-3" style="width: 80px; height: 80px; font-size: 32px; border-width: 3px;">
                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            </div>
            <h4 class="mb-1" style="color: var(--color-burgundy-dark);"><?= e($user['name']) ?></h4>
            <p class="text-muted small mb-3"><?= e($user['email']) ?></p>

            <div class="p-3 rounded-3 text-start small mb-3" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">ID Pengguna:</span>
                    <strong style="color: var(--color-burgundy-dark);">#<?= str_pad($user['id'], 5, '0', STR_PAD_LEFT) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Mata Uang:</span>
                    <strong><?= e($settings['currency_code'] ?? 'IDR') ?> (<?= e($settings['currency_symbol'] ?? 'Rp') ?>)</strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Terdaftar Sejak:</span>
                    <span><?= format_date_id($user['created_at']) ?></span>
                </div>
            </div>

            <div class="alert alert-light border small text-muted text-start mb-0">
                <i class="bi bi-shield-lock-fill text-gold me-1"></i> Data keuangan Anda dilindungi enkripsi session & PDO prepared statements.
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Edit Profil & Ganti Password -->
    <div class="col-lg-8">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <!-- Form Edit Data Diri -->
        <div class="card-luxury mb-4">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title"><i class="bi bi-person-lines-fill"></i> Informasi Data Diri</h5>
            </div>
            <div class="card-luxury-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Nama Lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= e($user['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Alamat Email (Permanen)</label>
                            <input type="email" class="form-control bg-light" id="email" value="<?= e($user['email']) ?>" readonly disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Nomor Telepon / WhatsApp</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="081234567890">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="alert_threshold_percent">Ambang Peringatan Anggaran (%)</label>
                            <select class="form-select" id="alert_threshold_percent" name="alert_threshold_percent">
                                <option value="70" <?= ($settings['alert_threshold_percent'] == 70) ? 'selected' : '' ?>>70% dari Anggaran</option>
                                <option value="80" <?= ($settings['alert_threshold_percent'] == 80) ? 'selected' : '' ?>>80% dari Anggaran (Standar)</option>
                                <option value="90" <?= ($settings['alert_threshold_percent'] == 90) ? 'selected' : '' ?>>90% dari Anggaran</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-gold">
                            <i class="bi bi-check-lg me-1"></i> Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Form Ganti Kata Sandi -->
        <div class="card-luxury">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title"><i class="bi bi-key-fill"></i> Keamanan & Kata Sandi</h5>
            </div>
            <div class="card-luxury-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label" for="old_password">Kata Sandi Saat Ini</label>
                            <input type="password" class="form-control" id="old_password" name="old_password" placeholder="••••••••" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new_password">Kata Sandi Baru</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Min. 6 karakter" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="confirm_password">Konfirmasi Sandi Baru</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Ulangi sandi baru" required>
                        </div>
                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-outline-burgundy">
                            <i class="bi bi-shield-lock me-1"></i> Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

