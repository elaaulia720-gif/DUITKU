-- =====================================================
-- SEED DATA TRANSAKSI, ANGGARAN & TABUNGAN CONTOH
-- =====================================================
USE `duitku_db`;

-- Transaksi Bulan Ini
INSERT INTO `transactions` (`user_id`, `category_id`, `type`, `amount`, `transaction_date`, `description`) VALUES
-- Pemasukan
(1, 1, 'income', 12500000.00, CURDATE() - INTERVAL 10 DAY, 'Gaji Pokok Eksekutif Butik'),
(1, 2, 'income', 2500000.00, CURDATE() - INTERVAL 7 DAY, 'Bonus Kinerja Penjualan Bulan Ini'),
(1, 4, 'income', 1850000.00, CURDATE() - INTERVAL 3 DAY, 'Hasil Penjualan Aksesoris Online'),
-- Pengeluaran
(1, 5, 'expense', 450000.00, CURDATE() - INTERVAL 9 DAY, 'Makan Siang & Fine Dining Meeting'),
(1, 6, 'expense', 1200000.00, CURDATE() - INTERVAL 8 DAY, 'Belanja Kain Sutra & Perlengkapan'),
(1, 7, 'expense', 350000.00, CURDATE() - INTERVAL 7 DAY, 'Pengisian BBM Shell V-Power & Tol'),
(1, 8, 'expense', 750000.00, CURDATE() - INTERVAL 6 DAY, 'Pembayaran Listrik & Internet Fiber'),
(1, 5, 'expense', 280000.00, CURDATE() - INTERVAL 5 DAY, 'Belanja Bahan Makanan Organik'),
(1, 9, 'expense', 400000.00, CURDATE() - INTERVAL 4 DAY, 'Langganan Streaming & Nonton Bioskop'),
(1, 10, 'expense', 350000.00, CURDATE() - INTERVAL 3 DAY, 'Vitamin, Skincare & Suplemen Kesehatan'),
(1, 6, 'expense', 850000.00, CURDATE() - INTERVAL 2 DAY, 'Belanja Busana Modis'),
(1, 5, 'expense', 150000.00, CURDATE() - INTERVAL 1 DAY, 'Coffee Shop & Pastry Sore')
ON DUPLICATE KEY UPDATE `amount`=VALUES(`amount`);

-- Anggaran Kategori Bulan Berjalan
INSERT INTO `budgets` (`user_id`, `category_id`, `month`, `year`, `amount`) VALUES
(1, 5, MONTH(CURDATE()), YEAR(CURDATE()), 1500000.00), -- Makanan
(1, 6, MONTH(CURDATE()), YEAR(CURDATE()), 2500000.00), -- Belanja
(1, 7, MONTH(CURDATE()), YEAR(CURDATE()), 800000.00),  -- Transportasi
(1, 8, MONTH(CURDATE()), YEAR(CURDATE()), 1000000.00), -- Tagihan
(1, 9, MONTH(CURDATE()), YEAR(CURDATE()), 600000.00)   -- Hiburan
ON DUPLICATE KEY UPDATE `amount`=VALUES(`amount`);

-- Target Tabungan
INSERT INTO `savings_goals` (`id`, `user_id`, `name`, `target_amount`, `current_amount`, `target_date`, `status`, `notes`) VALUES
(1, 1, 'Dana Darurat 6 Bulan', 30000000.00, 15000000.00, DATE_ADD(CURDATE(), INTERVAL 6 MONTH), 'active', 'Simpanan darurat aman di reksadana pasar uang'),
(2, 1, 'Liburan Eksklusif ke Paris', 45000000.00, 18500000.00, DATE_ADD(CURDATE(), INTERVAL 12 MONTH), 'active', 'Tiket penerbangan, hotel luxury, & shopping'),
(3, 1, 'Upgrade Laptop MacBook Pro M3', 28000000.00, 28000000.00, DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'achieved', 'Target tercapai! Siap dibeli untuk butik')
ON DUPLICATE KEY UPDATE `target_amount`=VALUES(`target_amount`);

-- Riwayat Setoran Tabungan
INSERT INTO `savings_transactions` (`user_id`, `savings_goal_id`, `amount`, `transaction_date`, `notes`) VALUES
(1, 1, 5000000.00, CURDATE() - INTERVAL 25 DAY, 'Setoran awal dana darurat'),
(1, 1, 10000000.00, CURDATE() - INTERVAL 10 DAY, 'Tambahan dari bonus kerja'),
(1, 2, 10000000.00, CURDATE() - INTERVAL 20 DAY, 'Alokasi liburan dari pendapatan'),
(1, 2, 8500000.00, CURDATE() - INTERVAL 5 DAY, 'Setoran kedua liburan'),
(1, 3, 28000000.00, CURDATE() - INTERVAL 2 DAY, 'Pelunasan target laptop impian')
ON DUPLICATE KEY UPDATE `amount`=VALUES(`amount`);

-- Feedback / Masukan Contoh
INSERT INTO `feedback` (`user_id`, `type`, `subject`, `message`, `status`, `admin_response`) VALUES
(1, 'saran', 'Tambahkan Fitur Notifikasi WhatsApp', 'Akan sangat memudahkan jika laporan keuangan bulanan dapat dikirimkan otomatis ke WhatsApp.', 'reviewed', 'Terima kasih atas saran Anda. Tim pengembang sedang merancang integrasi gateway WhatsApp.'),
(1, 'tanggapan', 'Desain Sangat Mewah dan Elegan', 'Kombinasi warna Burgundy dan Gold sangat memanjakan mata, membuat pencatatan keuangan terasa berkelas.', 'resolved', 'Terima kasih atas apresiasinya! Kami senang Anda menyukai tema Luxury Elegant kami.')
ON DUPLICATE KEY UPDATE `subject`=VALUES(`subject`);

