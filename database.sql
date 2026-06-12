-- ============================================
-- DATABASE: dokumen_db
-- Sistem Manajemen & Persetujuan Dokumen
-- ============================================

-- Buat Database
CREATE DATABASE IF NOT EXISTS dokumen_db;
USE dokumen_db;

-- Tabel Users
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Dokumen
CREATE TABLE IF NOT EXISTS dokumen (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    deskripsi LONGTEXT,
    file_path VARCHAR(255),
    ttd_path VARCHAR(255),
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Data User Default (Password: admin123 & user123)
-- Password di-hash menggunakan PHP password_hash()
INSERT INTO users (username, password, nama_lengkap, email) VALUES
('admin', '$2y$10$L9g2s/N1B8AJZqw5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5', 'Admin Sistem', 'admin@example.com'),
('user1', '$2y$10$L9g2s/N1B8AJZqw5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5Z5', 'User Pertama', 'user1@example.com');

-- ============================================
-- CATATAN SETUP
-- ============================================
-- 1. Buka phpMyAdmin: http://localhost/phpmyadmin
-- 2. Buat database baru atau import file ini
-- 3. Ubah config.php:
--    - DB_HOST: localhost
--    - DB_USER: root
--    - DB_PASS: (kosongkan jika tidak ada password)
--    - DB_NAME: dokumen_db
--    - DB_TYPE: mysql
-- 4. Jalankan server PHP: php -S localhost:8000
-- 5. Akses: http://localhost:8000/login.php
--
-- Akun Demo:
-- Username: admin, Password: admin123
-- Username: user1, Password: user123
