<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Halaman Pendaftaran (Register)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$error = '';
$name_input = '';
$email_input = '';
$phone_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    $name_input = $name;
    $email_input = $email;
    $phone_input = $phone;

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan kata sandi wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format alamat email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal harus 6 karakter.';
    } elseif ($password !== $password_confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        try {
            $pdo = get_db_connection();

            // Cek apakah email sudah terdaftar
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt_check->execute([$email]);
            if ($stmt_check->fetch()) {
                $error = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
            } else {
                // Simpan user baru dengan password_hash()
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt_insert = $pdo->prepare("INSERT INTO users (name, email, password, phone, currency) VALUES (?, ?, ?, ?, 'IDR')");
                $stmt_insert->execute([$name, $email, $hashed_password, $phone]);
                
                $new_user_id = $pdo->lastInsertId();

                // Otomatis buatkan kategori default untuk user baru
                seed_default_categories($new_user_id, $pdo);

                // Auto login
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                set_flash('success', 'Selamat datang di DUITKU, <strong>' . e($name) . '</strong>! Akun dan kategori awal Anda telah disiapkan.');
                redirect('/index.php');
            }
        } catch (PDOException $e) {
            $error = 'Gagal mendaftar: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun - DUITKU Luxury Finance</title>
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>👑</text></svg>">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-card" style="max-width: 500px;">
    <div class="auth-header">
        <div class="auth-logo">
            <i class="bi bi-person-plus-fill"></i>
        </div>
        <h2 class="brand-title mb-1" style="color: var(--color-burgundy-dark); font-size: 1.8rem;">DUITKU</h2>
        <p class="text-muted small text-uppercase" style="letter-spacing: 1.5px;">Registrasi Pengguna Baru</p>
        <p class="small text-secondary mb-0">Mulai langkah finansial yang rapi, elegan, dan terencana</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div><?= e($error) ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="" autocomplete="off">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="name">Nama Lengkap</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                <input type="text" class="form-control border-start-0" id="name" name="name" value="<?= e($name_input) ?>" placeholder="Contoh: Sarah Anindya" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="email">Alamat Email</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" class="form-control border-start-0" id="email" name="email" value="<?= e($email_input) ?>" placeholder="sarah@email.com" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="phone">Nomor Telepon / WhatsApp <span class="text-muted fw-normal">(Opsional)</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-telephone text-muted"></i></span>
                <input type="text" class="form-control border-start-0" id="phone" name="phone" value="<?= e($phone_input) ?>" placeholder="081234567890">
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="password">Kata Sandi</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="Min. 6 karakter" required>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="password_confirm">Konfirmasi Sandi</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-shield-check text-muted"></i></span>
                    <input type="password" class="form-control border-start-0" id="password_confirm" name="password_confirm" placeholder="Ulangi sandi" required>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-gold w-100 py-2 mt-2 fw-bold text-uppercase" style="letter-spacing: 1px;">
            <i class="bi bi-check2-circle me-1"></i> Buat Akun Sekarang
        </button>
    </form>

    <div class="text-center mt-4 pt-2 border-top">
        <span class="text-muted small">Sudah memiliki akun?</span>
        <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold small ms-1" style="color: var(--color-burgundy);">Masuk di Sini</a>
    </div>
</div>

</body>
</html>

