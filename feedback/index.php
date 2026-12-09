<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Menu Saran, Kritik, Tanggapan & Laporan Masalah
 */
$page_title = 'Saran & Tanggapan';
$current_page = 'feedback';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $type = $_POST['type'] ?? 'saran';
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!in_array($type, ['saran', 'kritik', 'tanggapan', 'masalah'])) {
        $error = 'Jenis masukan tidak valid.';
    } elseif (empty($subject) || empty($message)) {
        $error = 'Judul subjek dan pesan masukan wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO feedback (user_id, type, subject, message, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $type, $subject, $message]);

            set_flash('success', 'Terima kasih! Masukan Anda telah berhasil dikirim dan tersimpan di sistem kami.');
            redirect('/feedback/index.php');
        } catch (PDOException $e) {
            $error = 'Gagal mengirim masukan: ' . $e->getMessage();
        }
    }
}

// Ambil riwayat masukan milik user
$stmt_fb = $pdo->prepare("SELECT * FROM feedback WHERE user_id = ? ORDER BY id DESC");
$stmt_fb->execute([$user_id]);
$feedback_list = $stmt_fb->fetchAll();
?>

<!-- Header Halaman -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-chat-square-quote text-gold me-2"></i>Saran & Tanggapan</h3>
        <p class="text-muted small mb-0">Sampaikan kritik, saran, tanggapan, atau laporkan kendala aplikasi demi penyempurnaan layanan</p>
    </div>
    <a href="<?= BASE_URL ?>/feedback/advice.php" class="btn btn-gold">
        <i class="bi bi-stars me-1"></i> Buka Saran Keuangan Cerdas
    </a>
</div>

<div class="row g-4">
    <!-- Form Kirim Masukan (Kiri) -->
    <div class="col-lg-5">
        <div class="card-luxury">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-send-fill text-gold"></i> Kirim Masukan Baru
                </h5>
            </div>
            <div class="card-luxury-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="fb_type">Jenis Masukan</label>
                        <select class="form-select" id="fb_type" name="type" required>
                            <option value="saran">💡 Saran Pengembangan Fitur</option>
                            <option value="kritik">✍️ Kritik Membangun</option>
                            <option value="tanggapan">💬 Tanggapan & Ulasan Pengalaman</option>
                            <option value="masalah">⚠️ Laporan Kendala / Bug Aplikasi</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="fb_subject">Judul / Subjek</label>
                        <input type="text" class="form-control" id="fb_subject" name="subject" placeholder="Contoh: Usulan grafik baru, kendala cetak laporan..." required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="fb_message">Uraian Detail</label>
                        <textarea class="form-control" id="fb_message" name="message" rows="5" placeholder="Tuliskan pengalaman, masukan atau kendala teknis yang Anda jumpai secara lengkap..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-burgundy w-100 py-2">
                        <i class="bi bi-send me-1"></i> Kirim Masukan Saya
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Riwayat Masukan yang Dikirim (Kanan) -->
    <div class="col-lg-7">
        <div class="card-luxury h-100">
            <div class="card-luxury-header">
                <h5 class="card-luxury-title">
                    <i class="bi bi-clock-history text-gold"></i> Riwayat Masukan Anda (<?= count($feedback_list) ?> Terkirim)
                </h5>
            </div>
            <div class="card-luxury-body p-0">
                <?php if (empty($feedback_list)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-chat-heart fs-1 text-gold d-block mb-2"></i>
                        Anda belum pernah mengirimkan saran atau tanggapan.<br>
                        Suara dan ide Anda sangat berharga bagi kami!
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($feedback_list as $fb): 
                            $badge_type = 'bg-secondary';
                            $type_label = 'Tanggapan';
                            if ($fb['type'] === 'saran') {
                                $badge_type = 'bg-primary';
                                $type_label = 'Saran';
                            } elseif ($fb['type'] === 'kritik') {
                                $badge_type = 'bg-warning text-dark';
                                $type_label = 'Kritik';
                            } elseif ($fb['type'] === 'masalah') {
                                $badge_type = 'bg-danger';
                                $type_label = 'Laporan Kendala';
                            }

                            $status_badge = '<span class="badge bg-secondary-subtle text-secondary border">Terkirim</span>';
                            if ($fb['status'] === 'reviewed') {
                                $status_badge = '<span class="badge bg-info-subtle text-info border border-info">Sedang Ditinjau</span>';
                            } elseif ($fb['status'] === 'resolved') {
                                $status_badge = '<span class="badge bg-success-subtle text-success border border-success">Telah Direspons</span>';
                            }
                        ?>
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div>
                                        <span class="badge <?= $badge_type ?> me-1"><?= $type_label ?></span>
                                        <strong class="text-dark"><?= e($fb['subject']) ?></strong>
                                    </div>
                                    <div><?= $status_badge ?></div>
                                </div>
                                <p class="small text-muted mb-2"><?= nl2br(e($fb['message'])) ?></p>

                                <?php if (!empty($fb['admin_response'])): ?>
                                    <div class="p-2 rounded bg-light border border-start-0 border-end-0 border-top-0 border-bottom-0 border-gold border-3 ps-3 mb-2 small">
                                        <span class="fw-bold text-burgundy"><i class="bi bi-reply-fill me-1"></i> Tanggapan Tim DUITKU:</span><br>
                                        <span class="text-secondary"><?= nl2br(e($fb['admin_response'])) ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <i class="bi bi-clock me-1"></i> Dikirim pada <?= format_date_id($fb['created_at']) ?> &bull; <?= date('H:i', strtotime($fb['created_at'])) ?> WIB
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

