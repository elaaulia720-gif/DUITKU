-- =====================================================
-- DATABASE: duitku_db
-- APLIKASI DUITKU - CATATAN KEUANGAN PRIBADI
-- Tema: Luxury Elegant (Gold, Ivory, Burgundy, Silver)
-- =====================================================

CREATE DATABASE IF NOT EXISTS `duitku_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `duitku_db`;

-- 1. TABEL USERS
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) NULL,
    `avatar` VARCHAR(255) DEFAULT 'default-avatar.png',
    `currency` VARCHAR(10) DEFAULT 'IDR',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABEL CATEGORIES
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `type` ENUM('income', 'expense') NOT NULL,
    `icon` VARCHAR(50) DEFAULT 'bi-tag',
    `color` VARCHAR(20) DEFAULT '#C5A253',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cat_user` (`user_id`),
    INDEX `idx_cat_type` (`type`),
    CONSTRAINT `fk_categories_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABEL TRANSACTIONS
CREATE TABLE IF NOT EXISTS `transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `type` ENUM('income', 'expense') NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `transaction_date` DATE NOT NULL,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tr_user` (`user_id`),
    INDEX `idx_tr_date` (`transaction_date`),
    INDEX `idx_tr_type` (`type`),
    INDEX `idx_tr_category` (`category_id`),
    CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transactions_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TABEL BUDGETS (ANGGARAN BULANAN)
CREATE TABLE IF NOT EXISTS `budgets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `month` TINYINT NOT NULL,
    `year` SMALLINT NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_cat_month_year` (`user_id`, `category_id`, `month`, `year`),
    INDEX `idx_budget_user` (`user_id`),
    CONSTRAINT `fk_budgets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_budgets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TABEL SAVINGS_GOALS (TARGET TABUNGAN / IMPIAN)
CREATE TABLE IF NOT EXISTS `savings_goals` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `target_amount` DECIMAL(15, 2) NOT NULL,
    `current_amount` DECIMAL(15, 2) DEFAULT 0.00,
    `target_date` DATE NULL,
    `status` ENUM('active', 'achieved', 'cancelled') DEFAULT 'active',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_savings_user` (`user_id`),
    CONSTRAINT `fk_savings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. TABEL SAVINGS_TRANSACTIONS (SETORAN TABUNGAN)
CREATE TABLE IF NOT EXISTS `savings_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `savings_goal_id` INT NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `transaction_date` DATE NOT NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_st_user` (`user_id`),
    INDEX `idx_st_goal` (`savings_goal_id`),
    CONSTRAINT `fk_savings_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_savings_tx_goal` FOREIGN KEY (`savings_goal_id`) REFERENCES `savings_goals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. TABEL FEEDBACK (SARAN, KRITIK, TANGGAPAN, LAPORAN MASALAH)
CREATE TABLE IF NOT EXISTS `feedback` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `type` ENUM('saran', 'kritik', 'tanggapan', 'masalah') NOT NULL,
    `subject` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
    `admin_response` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_feedback_user` (`user_id`),
    CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. TABEL USER_SETTINGS (PENGATURAN PENGGUNA)
CREATE TABLE IF NOT EXISTS `user_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `currency_symbol` VARCHAR(10) DEFAULT 'Rp',
    `currency_code` VARCHAR(10) DEFAULT 'IDR',
    `alert_threshold_percent` INT DEFAULT 80,
    `date_format` VARCHAR(20) DEFAULT 'd/m/Y',
    `theme` VARCHAR(30) DEFAULT 'luxury_gold',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SEED DEFAULT DATA: USER DEMO & KATEGORI DEFAULT
-- Password default: "admin123" (sudah di-hash bcrypt)
-- =====================================================

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `currency`) VALUES
(1, 'Adinda Saraswati', 'demo@duitku.com', '$2y$10$zqqxvg4Z5g8SsezEWmz6hOl9OpJDIiZso0wpoYxy9QHMrVPx1e7Ay', '081234567890', 'IDR')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

INSERT INTO `user_settings` (`user_id`, `currency_symbol`, `currency_code`, `alert_threshold_percent`) VALUES
(1, 'Rp', 'IDR', 80)
ON DUPLICATE KEY UPDATE `user_id`=VALUES(`user_id`);

-- Kategori Default untuk User 1
INSERT INTO `categories` (`user_id`, `name`, `type`, `icon`, `color`) VALUES
-- Kategori Pemasukan
(1, 'Gaji Utama', 'income', 'bi-cash-stack', '#C5A253'),
(1, 'Bonus & THR', 'income', 'bi-gift', '#800020'),
(1, 'Hasil Investasi', 'income', 'bi-graph-up-arrow', '#2E7D32'),
(1, 'Bisnis / Sampingan', 'income', 'bi-shop', '#C5A253'),
-- Kategori Pengeluaran
(1, 'Makanan & Minuman', 'expense', 'bi-cup-straw', '#800020'),
(1, 'Belanja Kebutuhan', 'expense', 'bi-bag-heart', '#C5A253'),
(1, 'Transportasi', 'expense', 'bi-car-front', '#4A0E1C'),
(1, 'Tagihan & Utilitas', 'expense', 'bi-receipt', '#D32F2F'),
(1, 'Hiburan & Gaya Hidup', 'expense', 'bi-controller', '#6A1B9A'),
(1, 'Kesehatan & Medis', 'expense', 'bi-heart-pulse', '#00897B'),
(1, 'Pendidikan & Kursus', 'expense', 'bi-book', '#1976D2'),
(1, 'Zakat & Donasi', 'expense', 'bi-hand-thumbs-up', '#F57C00')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);
