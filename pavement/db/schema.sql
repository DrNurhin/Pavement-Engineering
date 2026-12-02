-- ============================================
-- Pavement Engineering Dashboard v2 — Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS pavement_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pavement_db;

-- Jadual pengguna
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('pensyarah','pelajar') NOT NULL DEFAULT 'pelajar',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Jadual topik kuliah
CREATE TABLE IF NOT EXISTS topik (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tajuk VARCHAR(200) NOT NULL,
    kategori VARCHAR(100) DEFAULT 'Umum',
    urutan INT DEFAULT 0
);

-- Jadual nota / fail kuliah (dengan soft-delete)
CREATE TABLE IF NOT EXISTS nota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topik_id INT NOT NULL,
    nama_fail VARCHAR(255) NOT NULL,
    path_fail VARCHAR(500) NOT NULL,
    saiz_fail INT DEFAULT 0,
    uploaded_by INT NOT NULL,
    tarikh_upload DATETIME DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME DEFAULT NULL,
    FOREIGN KEY (topik_id) REFERENCES topik(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- Jadual status baca nota oleh pelajar
CREATE TABLE IF NOT EXISTS nota_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelajar_id INT NOT NULL,
    nota_id INT NOT NULL,
    sudah_baca TINYINT DEFAULT 0,
    tarikh_baca DATETIME,
    UNIQUE KEY unique_status (pelajar_id, nota_id),
    FOREIGN KEY (pelajar_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (nota_id) REFERENCES nota(id) ON DELETE CASCADE
);

-- Jadual brute-force throttle login
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    attempt_count INT DEFAULT 1,
    last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP,
    locked_until DATETIME DEFAULT NULL,
    INDEX idx_email (email)
);

-- Jadual log pengiraan Marshall Mix Design
CREATE TABLE IF NOT EXISTS marshall_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelajar_id INT NOT NULL,
    -- Input
    gmm DECIMAL(6,4) NOT NULL,
    gmb DECIMAL(6,4) NOT NULL,
    gsb DECIMAL(6,4) NOT NULL,
    pb DECIMAL(5,2) NOT NULL,
    stability DECIMAL(6,2) NOT NULL,
    flow DECIMAL(5,2) NOT NULL,
    -- Output dikira
    va DECIMAL(6,3) NOT NULL,
    vma DECIMAL(6,3) NOT NULL,
    vfa DECIMAL(6,3) NOT NULL,
    -- Keputusan keseluruhan
    keputusan ENUM('LULUS','GAGAL') NOT NULL,
    tarikh DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pelajar_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- Data awal: Topik default
-- ============================================
INSERT IGNORE INTO topik (id, tajuk, kategori, urutan) VALUES
(1, 'Pengenalan Pavement Engineering', 'Asas', 1),
(2, 'Jenis-jenis Turapan (Flexible & Rigid)', 'Asas', 2),
(3, 'Bahan Turapan: Asphalt & Agregat', 'Bahan', 3),
(4, 'Marshall Mix Design', 'Reka Bentuk Campuran', 4),
(5, 'Flexible Pavement Design (AASHTO)', 'Reka Bentuk Turapan', 5),
(6, 'Rigid Pavement Design', 'Reka Bentuk Turapan', 6),
(7, 'Ujian Makmal Turapan', 'Makmal', 7);

-- ============================================
-- Akaun test (untuk pembangunan sahaja)
-- PADAM baris INSERT ini sebelum deploy ke produksi!
-- Password: password
-- ============================================
-- INSERT INTO users (nama, email, password_hash, role) VALUES
-- ('Prof. Ahmad', 'pensyarah@politeknik.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pensyarah'),
-- ('Ali bin Abu', 'pelajar@politeknik.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pelajar');
