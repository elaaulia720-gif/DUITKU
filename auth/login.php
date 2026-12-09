<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Halaman Masuk (Login)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

// Jika sudah login, langsung ke dashboard
if (is_logged_in()) {
    redirect('/index.php');
}

$error = '';
$email_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $email_input = $email;

    if (empty($email) || empty($password)) {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare("SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerasi session ID untuk keamanan
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                set_flash('success', 'Selamat datang kembali, <strong>' . e($user['name']) . '</strong>!');
                redirect('/index.php');
            } else {
                $error = 'Email atau kata sandi yang Anda masukkan salah.';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi gangguan sistem koneksi: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Akun - DUITKU Luxury Finance</title>
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>👑</text></svg>">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-card">
    <div class="auth-header">
        <div class="auth-logo">
            <i class="bi bi-gem"></i>
        </div>
        <h2 class="brand-title mb-1" style="color: var(--color-burgundy-dark); font-size: 1.8rem;">DUITKU</h2>
        <p class="text-muted small text-uppercase" style="letter-spacing: 1.5px;">Catatan Keuangan Pribadi</p>
        <p class="small text-secondary mb-0">Masuk untuk mengelola dan memantau kekayaan Anda</p>
    </div>

    <?php require_once __DIR__ . '/../includes/alert.php'; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div><?= e($error) ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="" autocomplete="off">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="email">Alamat Email</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0" style="border-color: var(--color-silver-border);"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" class="form-control border-start-0" id="email" name="email" value="<?= e($email_input) ?>" placeholder="nama@email.com" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label mb-0" for="password">Kata Sandi</label>
            </div>
            <div class="input-group mt-1">
                <span class="input-group-text bg-light border-end-0" style="border-color: var(--color-silver-border);"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="••••••••" required>
            </div>
        </div>

        <button type="submit" class="btn btn-gold w-100 py-2 mt-2 fw-bold text-uppercase" style="letter-spacing: 1px;">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
        </button>
    </form>

    <!-- Quick Demo Box -->
    <div class="p-3 mt-4 rounded-3 text-start small" style="background: var(--color-ivory-soft); border: 1px dashed var(--color-gold-border);">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-info-circle text-gold me-1"></i> Akun Demo Tersedia:</span>
            <button type="button" class="btn btn-sm btn-outline-gold py-0 px-2" style="font-size: 0.72rem;" onclick="fillDemo()">Gunakan Demo</button>
        </div>
        <div class="text-muted" style="font-size: 0.8rem;">
            Email: <code>demo@duitku.com</code><br>
            Password: <code>admin123</code>
        </div>
    </div>

    <div class="text-center mt-4 pt-2 border-top">
        <span class="text-muted small">Belum memiliki akun?</span>
        <a href="<?= BASE_URL ?>/auth/register.php" class="fw-bold small ms-1" style="color: var(--color-burgundy);">Daftar Akun Baru</a>
    </div>
</div>

<script>
function fillDemo() {
    document.getElementById('email').value = 'demo@duitku.com';
    document.getElementById('password').value = 'admin123';
}
</script>

</body>
</html>

