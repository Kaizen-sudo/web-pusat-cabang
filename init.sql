-- ============================================
-- PORTAL KARYAWAN INTERNAL - DATABASE SCHEMA
-- ============================================

-- Buat database
CREATE DATABASE IF NOT EXISTS cabang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cabang;

-- ============================================
-- TABEL USERS (DATA KARYAWAN)
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    jabatan VARCHAR(50),
    departemen VARCHAR(50),
    no_hp VARCHAR(20),
    foto VARCHAR(255),
    bio TEXT,
    status ENUM('online', 'offline', 'away') DEFAULT 'offline',
    last_login DATETIME,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL MESSAGES (CHAT INTERNAL)
-- ============================================
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_from_user (from_user_id),
    INDEX idx_to_user (to_user_id),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL ANNOUNCEMENTS (PENGUMUMAN)
-- ============================================
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL EVENTS (KALENDER)
-- ============================================
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    start_date DATETIME NOT NULL,
    end_date DATETIME,
    location VARCHAR(200),
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL REPORTS (LAPORAN KERJA)
-- ============================================
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    category ENUM('daily', 'weekly', 'monthly', 'project', 'other') DEFAULT 'other',
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT,
    approved_at DATETIME,
    rejection_reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DATA DUMMY UNTUK TESTING
-- ============================================

-- Users (password: 123456 di-hash dengan MD5)
INSERT INTO users (nama, email, password, jabatan, departemen, no_hp, bio, role) VALUES
('Budi Santoso', 'budi@cabang.local', MD5('123456'), 'Manager', 'Manajemen', '081234567890', 'Manager cabang dengan pengalaman 10 tahun', 'admin'),
('Siti Aminah', 'siti@cabang.local', MD5('123456'), 'Staff IT', 'Teknologi', '081234567891', 'Staff IT yang bertanggung jawab untuk maintenance sistem', 'user'),
('Dewi Lestari', 'dewi@cabang.local', MD5('123456'), 'HRD', 'SDM', '081234567892', 'HRD yang menangani rekrutmen dan pengembangan karyawan', 'user'),
('Andi Pratama', 'andi@cabang.local', MD5('123456'), 'Staff Marketing', 'Pemasaran', '081234567893', 'Staff marketing yang kreatif dan inovatif', 'user'),
('Rina Wijaya', 'rina@cabang.local', MD5('123456'), 'Staff Finance', 'Keuangan', '081234567894', 'Staff finance yang teliti dan detail', 'user');

-- Pengumuman dummy
INSERT INTO announcements (title, content, created_by) VALUES
('Selamat Datang di Portal', 'Portal internal perusahaan telah diluncurkan. Silakan gunakan portal ini untuk berkomunikasi dengan rekan kerja dan mendapatkan informasi terbaru.', 1),
('Libur Nasional', 'Tanggal 25 Desember 2024 adalah libur nasional. Kantor akan ditutup dan operasional kembali normal pada tanggal 26 Desember 2024.', 1),
('Training Karyawan Baru', 'Akan diadakan training untuk karyawan baru pada tanggal 18 Desember 2024 di Ruang Meeting 1. Harap hadir tepat waktu.', 3);

-- Event dummy
INSERT INTO events (title, description, start_date, end_date, location, created_by) VALUES
('Meeting Tahunan', 'Meeting tahunan semua karyawan untuk evaluasi kinerja dan perencanaan tahun depan', '2024-12-20 09:00:00', '2024-12-20 12:00:00', 'Aula Utama', 1),
('Training Keamanan Data', 'Training tentang keamanan data dan privasi informasi', '2024-12-22 14:00:00', '2024-12-22 16:00:00', 'Ruang Meeting 1', 2),
('Gathering Karyawan', 'Acara gathering dan makan malam bersama seluruh karyawan', '2024-12-28 18:00:00', '2024-12-28 21:00:00', 'Restaurant Garden', 3);

-- Chat dummy
INSERT INTO messages (from_user_id, to_user_id, message, is_read) VALUES
(1, 2, 'Halo Siti, apa kabar?', FALSE),
(2, 1, 'Baik Pak Budi, terima kasih. Ada yang bisa saya bantu?', TRUE),
(1, 3, 'Dewi, tolong siapkan dokumen untuk meeting besok', FALSE),
(3, 1, 'Baik Pak, akan saya siapkan', TRUE),
(2, 4, 'Andi, laporan marketing sudah selesai?', FALSE),
(4, 2, 'Hampir selesai Bu, tinggal finalisasi', FALSE);

-- Reports dummy (laporan kerja)
INSERT INTO reports (user_id, title, description, file_name, file_path, file_type, file_size, category, status) VALUES
(2, 'Laporan Harian - Maintenance Server', 'Melakukan maintenance rutin server dan backup data', 'laporan_harian_1.pdf', 'uploads/reports/2/laporan_harian_1.pdf', 'pdf', 245000, 'daily', 'approved'),
(3, 'Laporan Mingguan - Rekrutmen', 'Progress rekrutmen karyawan baru untuk posisi IT Staff', 'laporan_mingguan.pdf', 'uploads/reports/3/laporan_mingguan.pdf', 'pdf', 180000, 'weekly', 'approved'),
(4, 'Laporan Campaign Marketing Q4', 'Hasil campaign marketing Q4 2024', 'marketing_q4.pptx', 'uploads/reports/4/marketing_q4.pptx', 'pptx', 2500000, 'project', 'pending'),
(5, 'Laporan Keuangan November', 'Laporan arus kas dan neraca November 2024', 'keuangan_nov.xlsx', 'uploads/reports/5/keuangan_nov.xlsx', 'xlsx', 450000, 'monthly', 'pending'),
(2, 'Dokumentasi Sistem', 'Dokumentasi teknis sistem informasi perusahaan', 'dokumentasi.zip', 'uploads/reports/2/dokumentasi.zip', 'zip', 15000000, 'other', 'approved');

