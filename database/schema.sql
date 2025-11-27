-- ============================================================================
-- SI AKADEMIK - COMPLETE DATABASE SCHEMA
-- ============================================================================
-- Database: database_universitas
-- Purpose: Complete database setup untuk sistem absensi berbasis foto
-- Last Updated: November 26, 2025
-- ============================================================================

-- ============================================================================
-- 1. USERS TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'dosen', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username),
  INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. MATAKULIAH TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS `matakuliah` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kodemk` INT NOT NULL UNIQUE,
  `namamk` VARCHAR(255) NOT NULL,
  `sks` INT NOT NULL CHECK (sks >= 1 AND sks <= 10),
  `dosen_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (dosen_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_kodemk (kodemk),
  INDEX idx_namamk (namamk),
  INDEX idx_dosen_id (dosen_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. ENROLLMENTS TABLE
-- ============================================================================
CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `matakuliah_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (matakuliah_id) REFERENCES matakuliah(id) ON DELETE CASCADE,
  UNIQUE KEY unique_enrollment (user_id, matakuliah_id),
  INDEX idx_user_id (user_id),
  INDEX idx_matakuliah_id (matakuliah_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. JADWAL TABLE (Schedule/Class Timetable)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `jadwal` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matakuliah_id` INT NOT NULL,
  `dosen_id` INT DEFAULT NULL,
  `day_of_week` TINYINT NOT NULL CHECK (day_of_week >= 1 AND day_of_week <= 7),
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (matakuliah_id) REFERENCES matakuliah(id) ON DELETE CASCADE,
  FOREIGN KEY (dosen_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_matakuliah_id (matakuliah_id),
  INDEX idx_dosen_id (dosen_id),
  INDEX idx_day_of_week (day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. ABSENSI TABLE (Attendance/Absence Records with Photos)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `date` DATE NOT NULL,
  `matakuliah_id` INT DEFAULT NULL,
  `check_in` TIME DEFAULT NULL,
  `check_in_image` VARCHAR(255) DEFAULT NULL,
  `check_out` TIME DEFAULT NULL,
  `check_out_image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (matakuliah_id) REFERENCES matakuliah(id) ON DELETE SET NULL,
  INDEX idx_user_id (user_id),
  INDEX idx_date (date),
  INDEX idx_matakuliah_id (matakuliah_id),
  INDEX idx_user_date (user_id, date),
  UNIQUE KEY unique_daily_checkin (user_id, date, matakuliah_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. BUKU TABLE (Materials/Books for Class)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `buku` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(255) NOT NULL,
  `penulis` VARCHAR(255) DEFAULT NULL,
  `matakuliah_id` INT DEFAULT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `file_name` VARCHAR(255) DEFAULT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (matakuliah_id) REFERENCES matakuliah(id) ON DELETE SET NULL,
  INDEX idx_matakuliah_id (matakuliah_id),
  INDEX idx_judul (judul)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA INSERTION - TEST DATA
-- ============================================================================

-- Insert Test Users (passwords are SHA256 hashed)
-- admin@Admin@123, dosen@Dosen@123, mhs@Mhs@123456

-- Insert Matakuliah (Course/Subject)
INSERT IGNORE INTO `matakuliah` (`kodemk`, `namamk`, `sks`, `dosen_id`) VALUES
(101, 'Pemrograman Web', 3, 2),
(102, 'Basis Data', 2, 2),
(103, 'Struktur Data', 3, 3),
(104, 'Algoritma', 2, 3);

-- Insert Enrollments (Student Course Registration)
INSERT IGNORE INTO `enrollments` (`user_id`, `matakuliah_id`) VALUES
(4, 1),  -- mhs1 enrolled in Pemrograman Web
(4, 2),  -- mhs1 enrolled in Basis Data
(5, 2),  -- mhs2 enrolled in Basis Data
(5, 3),  -- mhs2 enrolled in Struktur Data
(6, 1),  -- mhs3 enrolled in Pemrograman Web
(6, 4);  -- mhs3 enrolled in Algoritma

-- Insert Jadwal (Schedule/Timetable)
INSERT IGNORE INTO `jadwal` (`matakuliah_id`, `dosen_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(1, 2, 1, '08:00:00', '10:00:00'),  -- Pemrograman Web - Monday 08:00-10:00 by dosen1
(2, 2, 3, '13:00:00', '15:00:00'),  -- Basis Data - Wednesday 13:00-15:00 by dosen1
(3, 3, 2, '09:00:00', '11:00:00'),  -- Struktur Data - Tuesday 09:00-11:00 by dosen2
(4, 3, 4, '14:00:00', '16:00:00');  -- Algoritma - Thursday 14:00-16:00 by dosen2

-- ============================================================================
-- REFERENCE INFORMATION
-- ============================================================================

-- Day of Week Reference (day_of_week in jadwal table):
-- 1 = Monday (Senin)
-- 2 = Tuesday (Selasa)
-- 3 = Wednesday (Rabu)
-- 4 = Thursday (Kamis)
-- 5 = Friday (Jumat)
-- 6 = Saturday (Sabtu)
-- 7 = Sunday (Minggu)

-- SKS to Duration Mapping (used in matakuliah/index.php):
-- 1 SKS = 50 minutes
-- 2 SKS = 100 minutes (1 jam 40 menit)
-- 3 SKS = 150 minutes (2 jam 30 menit)

-- ============================================================================
-- USEFUL QUERIES FOR TESTING
-- ============================================================================

-- Get all users by role
-- SELECT * FROM users WHERE role = 'mahasiswa';
-- SELECT * FROM users WHERE role = 'dosen';

-- Get matakuliah with assigned dosen
-- SELECT m.*, u.username as dosen_nama FROM matakuliah m LEFT JOIN users u ON m.dosen_id = u.id;

-- Get student enrollments
-- SELECT e.*, m.namamk, u.username as student_name FROM enrollments e 
-- JOIN matakuliah m ON e.matakuliah_id = m.id 
-- JOIN users u ON e.user_id = u.id 
-- WHERE e.user_id = 4;

-- Get attendance records
-- SELECT a.*, u.username, m.namamk FROM absensi a 
-- LEFT JOIN users u ON a.user_id = u.id 
-- LEFT JOIN matakuliah m ON a.matakuliah_id = m.id 
-- ORDER BY a.date DESC, a.id DESC LIMIT 50;

-- Get today's attendance by student
-- SELECT * FROM absensi WHERE user_id = 4 AND date = CURDATE();

-- Get class schedule for a dosen
-- SELECT j.*, m.namamk FROM jadwal j 
-- JOIN matakuliah m ON j.matakuliah_id = m.id 
-- WHERE j.dosen_id = 2 
-- ORDER BY j.day_of_week, j.start_time;

-- Get enrolled students for a course
-- SELECT u.*, e.matakuliah_id FROM users u 
-- JOIN enrollments e ON u.id = e.user_id 
-- WHERE e.matakuliah_id = 1 AND u.role = 'mahasiswa';

-- ============================================================================
-- END OF DATABASE SCHEMA
-- ============================================================================
