<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Pusat Import & Export Data Keuangan
 */
$page_title = 'Import & Export Data';
$current_page = 'import_export';

require_once __DIR__ . '/../includes/header.php';
$pdo = get_db_connection();
$user_id = current_user_id();

// Periksa apakah ada pratinjau import di session
$preview_rows = $_SESSION['import_preview'] ?? null;
$preview_stats = $_SESSION['import_stats'] ?? null;
?>

<!-- Header Halaman -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);"><i class="bi bi-cloud-arrow-up-down text-gold me-2"></i>Pusat Import & Export Data</h3>
        <p class="text-muted small mb-0">Impor transaksi massal dari file Excel / CSV dan ekspor riwayat pembukuan Anda</p>
    </div>
</div>

<!-- JIKA ADA DATA PRATINJAU IMPORT -->
<?php if (!empty($preview_rows)): ?>
    <div class="card-luxury mb-4 border-primary">
        <div class="card-luxury-header" style="background: rgba(197, 162, 83, 0.1);">
            <div>
                <h5 class="card-luxury-title mb-0">
                    <i class="bi bi-eye-fill text-gold"></i> Pratinjau Data Sebelum Disimpan
                </h5>
                <small class="text-muted">Periksa kembali data dari file yang Anda unggah sebelum menyimpannya ke database.</small>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/import_export/import.php?action=cancel" class="btn btn-sm btn-outline-secondary">
                    Batalkan Pratinjau
                </a>
                <a href="<?= BASE_URL ?>/import_export/import.php?action=commit" class="btn btn-sm btn-gold">
                    <i class="bi bi-check2-all me-1"></i> Konfirmasi & Simpan (<?= $preview_stats['valid_count'] ?? 0 ?> Baris)
                </a>
            </div>
        </div>
        <div class="card-luxury-body">
            <!-- Ringkasan Pratinjau -->
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="p-2 bg-light border rounded text-center small">
                        Total Baris Dibaca: <strong><?= $preview_stats['total_count'] ?? 0 ?></strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-2 bg-success-subtle border border-success rounded text-center text-success small">
                        Baris Siap Diimpor: <strong><?= $preview_stats['valid_count'] ?? 0 ?></strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-2 bg-danger-subtle border border-danger rounded text-center text-danger small">
                        Baris Tidak Valid: <strong><?= $preview_stats['invalid_count'] ?? 0 ?></strong>
                    </div>
                </div>
            </div>

            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-sm table-luxury mb-0">
                    <thead style="position: sticky; top: 0; z-index: 2;">
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th class="text-end">Nominal</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($preview_rows as $row): ?>
                            <tr class="<?= $row['is_valid'] ? '' : 'table-danger' ?>">
                                <td><?= $no++ ?></td>
                                <td>
                                    <?php if ($row['is_valid']): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle"></i> Valid</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger" title="<?= e($row['error']) ?>">
                                            <i class="bi bi-x-circle"></i> <?= e($row['error']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['tanggal']) ?></td>
                                <td>
                                    <span class="badge <?= $row['jenis_transaksi'] === 'income' ? 'badge-income' : 'badge-expense' ?>">
                                        <?= $row['jenis_transaksi'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?>
                                    </span>
                                </td>
                                <td><?= e($row['kategori']) ?></td>
                                <td class="text-end fw-bold">
                                    <?= format_rupiah($row['nominal']) ?>
                                </td>
                                <td><?= e($row['keterangan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- PANEL IMPORT DATA (KIRI) -->
    <div class="col-lg-6">
        <div class="card-luxury h-100">
            <div class="card-luxury-header" style="border-left: 4px solid var(--color-gold);">
                <h5 class="card-luxury-title">
                    <i class="bi bi-cloud-arrow-up-fill text-gold"></i> Import Transaksi (Excel & CSV)
                </h5>
            </div>
            <div class="card-luxury-body">
                <p class="text-muted small">
                    Unggah catatan pembukuan lama atau data transaksi dari aplikasi lain. Sistem akan otomatis memvalidasi format dan memetakan kategori yang sesuai.
                </p>

                <!-- Box Download Template -->
                <div class="p-3 mb-4 rounded-3" style="background: var(--color-ivory-soft); border: 1px dashed var(--color-gold-border);">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold small" style="color: var(--color-burgundy-dark);">
                            <i class="bi bi-file-earmark-spreadsheet text-gold me-1"></i> Unduh Format Template Resmi:
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= BASE_URL ?>/import_export/download_template.php?type=xlsx" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-file-earmark-excel me-1"></i> Template Excel (.xlsx)
                        </a>
                        <a href="<?= BASE_URL ?>/import_export/download_template.php?type=csv" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-file-earmark-text me-1"></i> Template CSV (.csv)
                        </a>
                    </div>
                    <div class="mt-2 text-muted" style="font-size: 0.78rem;">
                        Format kolom wajib: <code>tanggal, jenis_transaksi, kategori, nominal, keterangan</code>
                    </div>
                </div>

                <!-- Form Upload File -->
                <form method="POST" action="<?= BASE_URL ?>/import_export/import.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="import_file">Pilih Berkas Excel (.xlsx) atau CSV (.csv)</label>
                        <input type="file" class="form-control" id="import_file" name="import_file" accept=".xlsx, .csv" required>
                        <div class="form-text text-muted">Ukuran maksimal file: 5 MB.</div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="auto_create_category" name="auto_create_category" value="1" checked>
                            <label class="form-check-label small" for="auto_create_category">
                                Buat kategori baru secara otomatis jika kategori pada file belum terdaftar di akun saya
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold w-100">
                        <i class="bi bi-search me-1"></i> Unggah & Pratinjau Data
                    </button>
                </form>

                <!-- Petunjuk Pengisian Template -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold small mb-2" style="color: var(--color-burgundy-dark);"><i class="bi bi-info-circle text-gold me-1"></i> Petunjuk Pengisian Berkas:</h6>
                    <ul class="small text-muted ps-3 mb-0" style="line-height: 1.6;">
                        <li><strong>tanggal:</strong> Format tahun-bulan-tanggal (contoh: <code>2026-11-01</code>) atau tanggal/bulan/tahun (contoh: <code>01/11/2026</code>).</li>
                        <li><strong>jenis_transaksi:</strong> Isi dengan <code>pemasukan</code> atau <code>pengeluaran</code>.</li>
                        <li><strong>kategori:</strong> Nama pos keuangan (contoh: <em>Gaji Utama</em>, <em>Makanan & Minuman</em>).</li>
                        <li><strong>nominal:</strong> Angka murni tanpa titik atau simbol mata uang (contoh: <code>150000</code>).</li>
                        <li><strong>keterangan:</strong> Catatan transaksi (bebas).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL EXPORT DATA (KANAN) -->
    <div class="col-lg-6">
        <div class="card-luxury h-100">
            <div class="card-luxury-header" style="border-left: 4px solid var(--color-burgundy);">
                <h5 class="card-luxury-title">
                    <i class="bi bi-cloud-arrow-down-fill text-burgundy"></i> Ekspor Riwayat Transaksi
                </h5>
            </div>
            <div class="card-luxury-body">
                <p class="text-muted small">
                    Unduh salinan data pembukuan Anda ke perangkat lokal untuk arsip pribadi, akuntansi eksternal, atau analisis mendalam.
                </p>

                <!-- Form Filter Ekspor -->
                <div class="p-4 rounded-3 mb-4" style="background: var(--color-ivory-soft); border: 1px solid var(--color-silver-border);">
                    <h6 class="fw-bold mb-3" style="color: var(--color-burgundy-dark);">
                        <i class="bi bi-funnel text-gold me-1"></i> Kriteria Data yang Ingin Diekspor
                    </h6>
                    <form id="exportForm" method="GET" action="<?= BASE_URL ?>/import_export/export_excel.php">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small mb-1" for="export_start_date">Dari Tanggal</label>
                                <input type="date" class="form-control form-control-sm" id="export_start_date" name="start_date" value="<?= date('Y-01-01') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1" for="export_end_date">Sampai Tanggal</label>
                                <input type="date" class="form-control form-control-sm" id="export_end_date" name="end_date" value="<?= date('Y-m-t') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1" for="export_type">Jenis Aliran Kas</label>
                                <select class="form-select form-select-sm" id="export_type" name="type">
                                    <option value="">Semua Transaksi (Pemasukan & Pengeluaran)</option>
                                    <option value="income">Hanya Pemasukan</option>
                                    <option value="expense">Hanya Pengeluaran</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-burgundy text-start d-flex align-items-center justify-content-between">
                                <span><i class="bi bi-file-earmark-excel me-2"></i> Ekspor ke Format Excel (.xlsx)</span>
                                <i class="bi bi-arrow-right"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary text-start d-flex align-items-center justify-content-between" onclick="exportAsCSV()">
                                <span><i class="bi bi-file-earmark-text me-2"></i> Ekspor ke Format CSV (.csv)</span>
                                <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Box Cetak Laporan PDF -->
                <div class="p-3 rounded-3" style="background: #FFFFFF; border: 1px solid var(--color-gold-border);">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="mb-1 fw-bold" style="color: var(--color-burgundy-dark);">
                                <i class="bi bi-file-earmark-pdf text-danger me-1"></i> Laporan Keuangan Cetak / PDF
                            </h6>
                            <p class="small text-muted mb-0">Format invoice resmi yang siap dicetak atau disimpan ke PDF.</p>
                        </div>
                        <a href="<?= BASE_URL ?>/reports/print.php" target="_blank" class="btn btn-sm btn-gold text-nowrap">
                            Buka Laporan PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extra_scripts = '
<script>
function exportAsCSV() {
    const form = document.getElementById("exportForm");
    const prevAction = form.action;
    form.action = "' . BASE_URL . '/import_export/export_csv.php";
    form.submit();
    form.action = prevAction;
}
</script>
';
require_once __DIR__ . '/../includes/footer.php';
?>

