<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Pemroses Import Data (Unggah, Validasi, Pratinjau & Simpan)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/simple_xlsx.php';

require_login();
$user_id = current_user_id();
$pdo = get_db_connection();

$action = $_GET['action'] ?? '';

// 1. Aksi Batalkan Pratinjau
if ($action === 'cancel') {
    unset($_SESSION['import_preview']);
    unset($_SESSION['import_stats']);
    unset($_SESSION['import_auto_create']);
    set_flash('info', 'Pratinjau import data telah dibatalkan.');
    redirect('/import_export/index.php');
}

// 2. Aksi Simpan Data dari Pratinjau ke Database
if ($action === 'commit') {
    $preview_rows = $_SESSION['import_preview'] ?? [];
    $auto_create = $_SESSION['import_auto_create'] ?? true;

    if (empty($preview_rows)) {
        set_flash('warning', 'Tidak ada data pratinjau yang dapat disimpan.');
        redirect('/import_export/index.php');
    }

    $valid_rows = array_filter($preview_rows, function($r) {
        return !empty($r['is_valid']);
    });

    if (empty($valid_rows)) {
        set_flash('danger', 'Tidak ada data valid yang memenuhi kriteria untuk disimpan.');
        redirect('/import_export/index.php');
    }

    try {
        $pdo->beginTransaction();

        // Siapkan cache kategori user
        $stmt_cats = $pdo->prepare("SELECT id, LOWER(name) as lower_name, type FROM categories WHERE user_id = ?");
        $stmt_cats->execute([$user_id]);
        $existing_cats = [];
        foreach ($stmt_cats->fetchAll() as $c) {
            $existing_cats[$c['lower_name'] . '_' . $c['type']] = $c['id'];
        }

        $stmt_add_cat = $pdo->prepare("INSERT INTO categories (user_id, name, type, icon, color) VALUES (?, ?, ?, 'bi-tag', '#C5A253')");
        $stmt_insert_tx = $pdo->prepare("INSERT INTO transactions (user_id, category_id, type, amount, transaction_date, description) VALUES (?, ?, ?, ?, ?, ?)");

        $saved_count = 0;

        foreach ($valid_rows as $row) {
            $cat_name = trim($row['kategori']);
            $cat_lower = strtolower($cat_name);
            $type = $row['jenis_transaksi'];
            $key = $cat_lower . '_' . $type;

            $cat_id = $existing_cats[$key] ?? null;

            if (!$cat_id) {
                // Buat kategori otomatis jika belum ada
                $stmt_add_cat->execute([$user_id, $cat_name, $type]);
                $cat_id = $pdo->lastInsertId();
                $existing_cats[$key] = $cat_id;
            }

            $stmt_insert_tx->execute([
                $user_id,
                $cat_id,
                $type,
                $row['nominal'],
                $row['tanggal'],
                $row['keterangan']
            ]);

            $saved_count++;
        }

        $pdo->commit();

        unset($_SESSION['import_preview']);
        unset($_SESSION['import_stats']);
        unset($_SESSION['import_auto_create']);

        set_flash('success', "🎉 <strong>Berhasil!</strong> Sebanyak <strong>$saved_count transaksi</strong> telah berhasil diimpor dan disimpan ke database.");
        redirect('/transactions/index.php');

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Terjadi kesalahan saat menyimpan data import: ' . $e->getMessage());
        redirect('/import_export/index.php');
    }
}

// 3. Aksi Unggah Berkas Baru & Parse ke Pratinjau
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Gagal mengunggah file. Silakan pilih berkas yang valid.');
        redirect('/import_export/index.php');
    }

    $file = $_FILES['import_file'];
    $filename = $file['name'];
    $tmp_path = $file['tmp_name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, ['xlsx', 'csv'])) {
        set_flash('danger', 'Format file tidak didukung. Harap unggah file berekstensi .xlsx atau .csv.');
        redirect('/import_export/index.php');
    }

    // Baca data menggunakan DuitkuSpreadsheet
    $raw_rows = DuitkuSpreadsheet::readFile($tmp_path, $ext);

    if ($raw_rows === false || empty($raw_rows)) {
        set_flash('danger', 'Gagal membaca isi berkas atau file kosong. Pastikan format file sesuai template.');
        redirect('/import_export/index.php');
    }

    // Validasi Baris Header
    $headers = array_map(function($h) {
        return strtolower(trim(str_replace([' ', '_', '-'], '', (string)$h)));
    }, $raw_rows[0]);

    // Cari letak kolom
    $col_tanggal = false;
    $col_jenis = false;
    $col_kategori = false;
    $col_nominal = false;
    $col_keterangan = false;

    foreach ($headers as $idx => $h) {
        if (strpos($h, 'tanggal') !== false || strpos($h, 'date') !== false) $col_tanggal = $idx;
        elseif (strpos($h, 'jenis') !== false || strpos($h, 'type') !== false) $col_jenis = $idx;
        elseif (strpos($h, 'kategori') !== false || strpos($h, 'category') !== false) $col_kategori = $idx;
        elseif (strpos($h, 'nominal') !== false || strpos($h, 'jumlah') !== false || strpos($h, 'amount') !== false) $col_nominal = $idx;
        elseif (strpos($h, 'keterangan') !== false || strpos($h, 'deskripsi') !== false || strpos($h, 'desc') !== false || strpos($h, 'catatan') !== false) $col_keterangan = $idx;
    }

    if ($col_tanggal === false || $col_jenis === false || $col_kategori === false || $col_nominal === false) {
        set_flash('danger', 'Format kolom file tidak sesuai template resmi! Pastikan file memiliki kolom: <code>tanggal, jenis_transaksi, kategori, nominal, keterangan</code>.');
        redirect('/import_export/index.php');
    }

    // Parse setiap baris
    $parsed_rows = [];
    $valid_count = 0;
    $invalid_count = 0;

    for ($i = 1; $i < count($raw_rows); $i++) {
        $row = $raw_rows[$i];
        if (empty(array_filter($row))) continue; // Lewati baris kosong

        $tanggal_raw = $row[$col_tanggal] ?? '';
        $jenis_raw = strtolower(trim($row[$col_jenis] ?? ''));
        $kategori_raw = trim($row[$col_kategori] ?? '');
        $nominal_raw = $row[$col_nominal] ?? '';
        $keterangan_raw = $col_keterangan !== false ? trim($row[$col_keterangan] ?? '') : '';

        $error_msg = '';
        $is_valid = true;

        // 1. Validasi Tanggal
        $timestamp = strtotime(str_replace('/', '-', $tanggal_raw));
        if (!$timestamp) {
            $is_valid = false;
            $error_msg = 'Tanggal tidak valid';
            $tanggal = date('Y-m-d');
        } else {
            $tanggal = date('Y-m-d', $timestamp);
        }

        // 2. Validasi Jenis Transaksi
        if (in_array($jenis_raw, ['pemasukan', 'income', 'masuk', '+', 'in'])) {
            $jenis = 'income';
        } elseif (in_array($jenis_raw, ['pengeluaran', 'expense', 'keluar', '-', 'out'])) {
            $jenis = 'expense';
        } else {
            $is_valid = false;
            $error_msg = 'Jenis transaksi harus pemasukan/pengeluaran';
            $jenis = 'expense';
        }

        // 3. Validasi Kategori
        if (empty($kategori_raw)) {
            $is_valid = false;
            $error_msg = 'Kategori kosong';
            $kategori_raw = 'Umum';
        }

        // 4. Validasi Nominal
        $nominal_clean = (float)str_replace(['.', ',', 'Rp', 'rp', ' '], '', (string)$nominal_raw);
        if ($nominal_clean <= 0) {
            $is_valid = false;
            $error_msg = 'Nominal harus lebih dari 0';
        }

        if ($is_valid) {
            $valid_count++;
        } else {
            $invalid_count++;
        }

        $parsed_rows[] = [
            'tanggal' => $tanggal,
            'jenis_transaksi' => $jenis,
            'kategori' => $kategori_raw,
            'nominal' => $nominal_clean,
            'keterangan' => $keterangan_raw,
            'is_valid' => $is_valid,
            'error' => $error_msg
        ];
    }

    if (empty($parsed_rows)) {
        set_flash('warning', 'Berkas tidak memuat baris data transaksi untuk diimpor.');
        redirect('/import_export/index.php');
    }

    $_SESSION['import_preview'] = $parsed_rows;
    $_SESSION['import_stats'] = [
        'total_count' => count($parsed_rows),
        'valid_count' => $valid_count,
        'invalid_count' => $invalid_count
    ];
    $_SESSION['import_auto_create'] = !empty($_POST['auto_create_category']);

    set_flash('info', "Pratinjau berhasil dibuat. Ditemukan <strong>$valid_count baris valid</strong> dan <strong>$invalid_count baris tidak valid</strong>. Silakan periksa tabel pratinjau di bawah.");
    redirect('/import_export/index.php');
}

redirect('/import_export/index.php');

