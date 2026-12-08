-- ============================================================
-- SmashCourt - Sistem Booking Lapangan Badminton
-- Database Schema & Seed Data (MySQL / MariaDB InnoDB)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `smashcourt`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smashcourt`;

-- Drop tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `booking_fasilitas`;
DROP TABLE IF EXISTS `booking`;
DROP TABLE IF EXISTS `fasilitas`;
DROP TABLE IF EXISTS `jadwal_harga`;
DROP TABLE IF EXISTS `lapangan`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. Roles
-- ------------------------------------------------------------
CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `slug` VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Permissions
-- ------------------------------------------------------------
CREATE TABLE `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` VARCHAR(40) NOT NULL,
  `action` VARCHAR(30) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permissions_name` (`name`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Role Permissions (Pivot)
-- ------------------------------------------------------------
CREATE TABLE `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Users
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `avatar_color` VARCHAR(20) NOT NULL DEFAULT '#0F9D74',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Lapangan
-- ------------------------------------------------------------
CREATE TABLE `lapangan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `tipe_lantai` ENUM('Karpet Vinyl', 'Kayu Parket', 'Semen') NOT NULL DEFAULT 'Karpet Vinyl',
  `deskripsi` TEXT DEFAULT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('aktif', 'maintenance') NOT NULL DEFAULT 'aktif',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_lapangan_kode` (`kode`),
  KEY `idx_lapangan_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Jadwal & Harga
-- ------------------------------------------------------------
CREATE TABLE `jadwal_harga` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lapangan_id` INT UNSIGNED NOT NULL,
  `hari` ENUM('Weekday', 'Weekend', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu') NOT NULL DEFAULT 'Weekday',
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `harga_per_jam` DECIMAL(12,0) NOT NULL,
  `is_prime_time` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `keterangan` VARCHAR(150) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jadwal_lapangan_hari` (`lapangan_id`, `hari`, `status`),
  CONSTRAINT `fk_jadwal_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. Fasilitas / Sewa Alat
-- ------------------------------------------------------------
CREATE TABLE `fasilitas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `kategori` ENUM('Raket', 'Shuttlecock', 'Sepatu', 'Minuman', 'Lainnya') NOT NULL DEFAULT 'Lainnya',
  `harga_sewa` DECIMAL(12,0) NOT NULL,
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'per item',
  `stok` INT NOT NULL DEFAULT 0,
  `deskripsi` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('tersedia', 'habis') NOT NULL DEFAULT 'tersedia',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fasilitas_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. Booking
-- ------------------------------------------------------------
CREATE TABLE `booking` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_booking` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `nama_pemesan` VARCHAR(100) NOT NULL,
  `no_hp_pemesan` VARCHAR(25) DEFAULT NULL,
  `lapangan_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `durasi` TINYINT UNSIGNED NOT NULL,
  `harga_lapangan` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `harga_fasilitas` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `total_harga` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'dikonfirmasi', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
  `catatan` TEXT DEFAULT NULL,
  `expired_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_booking_kode` (`kode_booking`),
  KEY `idx_booking_slot` (`lapangan_id`, `tanggal`, `status`),
  KEY `idx_booking_user` (`user_id`),
  KEY `idx_booking_tanggal` (`tanggal`),
  KEY `idx_booking_status` (`status`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. Booking Fasilitas (Detail Sewa Alat)
-- ------------------------------------------------------------
CREATE TABLE `booking_fasilitas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `fasilitas_id` INT UNSIGNED NOT NULL,
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `harga_satuan` DECIMAL(12,0) NOT NULL,
  `subtotal` DECIMAL(12,0) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bf_booking` (`booking_id`),
  KEY `idx_bf_fasilitas` (`fasilitas_id`),
  CONSTRAINT `fk_bf_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bf_fasilitas` FOREIGN KEY (`fasilitas_id`) REFERENCES `fasilitas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. Pembayaran
-- ------------------------------------------------------------
CREATE TABLE `pembayaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `kode_pembayaran` VARCHAR(30) NOT NULL,
  `metode` ENUM('tunai', 'transfer', 'qris') NOT NULL DEFAULT 'transfer',
  `jumlah` DECIMAL(12,0) NOT NULL,
  `bukti_bayar` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('menunggu', 'lunas', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `verified_by` INT UNSIGNED DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `catatan` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pembayaran_kode` (`kode_pembayaran`),
  KEY `idx_pembayaran_booking` (`booking_id`),
  KEY `idx_pembayaran_status` (`status`),
  CONSTRAINT `fk_pembayaran_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SEED DATA
-- ============================================================

-- Roles
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`) VALUES
(1, 'Super Admin', 'super_admin', 'Akses penuh ke seluruh sistem termasuk manajemen user, role, dan permission RBAC.', 1),
(2, 'Admin GOR', 'admin', 'Pengelola operasional GOR: lapangan, jadwal, harga, fasilitas, verifikasi pembayaran, dan laporan.', 1),
(3, 'Kasir', 'kasir', 'Petugas front-desk: input booking walk-in, terima pembayaran tunai, cek jadwal, dan cetak struk.', 1),
(4, 'Member', 'member', 'Pelanggan terdaftar: cek ketersediaan, booking lapangan online, upload bukti bayar, dan riwayat.', 1);

-- Permissions
INSERT INTO `permissions` (`id`, `module`, `action`, `name`, `description`) VALUES
(1, 'dashboard', 'view', 'dashboard.view', 'Melihat halaman dashboard'),
(2, 'lapangan', 'view', 'lapangan.view', 'Melihat daftar lapangan'),
(3, 'lapangan', 'create', 'lapangan.create', 'Menambah lapangan baru'),
(4, 'lapangan', 'update', 'lapangan.update', 'Mengubah data lapangan'),
(5, 'lapangan', 'delete', 'lapangan.delete', 'Menghapus lapangan'),
(6, 'jadwal', 'view', 'jadwal.view', 'Melihat jadwal & tarif harga'),
(7, 'jadwal', 'create', 'jadwal.create', 'Menambah jadwal & tarif harga'),
(8, 'jadwal', 'update', 'jadwal.update', 'Mengubah jadwal & tarif harga'),
(9, 'jadwal', 'delete', 'jadwal.delete', 'Menghapus jadwal & tarif harga'),
(10, 'booking', 'view', 'booking.view', 'Melihat daftar & jadwal booking'),
(11, 'booking', 'create', 'booking.create', 'Membuat booking baru'),
(12, 'booking', 'update', 'booking.update', 'Mengubah status / membatalkan booking'),
(13, 'booking', 'delete', 'booking.delete', 'Menghapus data booking'),
(14, 'pembayaran', 'view', 'pembayaran.view', 'Melihat daftar pembayaran'),
(15, 'pembayaran', 'create', 'pembayaran.create', 'Mencatat / mengunggah pembayaran'),
(16, 'pembayaran', 'update', 'pembayaran.update', 'Memverifikasi / mengubah status pembayaran'),
(17, 'pembayaran', 'delete', 'pembayaran.delete', 'Menghapus data pembayaran'),
(18, 'fasilitas', 'view', 'fasilitas.view', 'Melihat daftar fasilitas & sewa alat'),
(19, 'fasilitas', 'create', 'fasilitas.create', 'Menambah fasilitas / alat sewa'),
(20, 'fasilitas', 'update', 'fasilitas.update', 'Mengubah fasilitas / alat sewa'),
(21, 'fasilitas', 'delete', 'fasilitas.delete', 'Menghapus fasilitas / alat sewa'),
(22, 'laporan', 'view', 'laporan.view', 'Melihat dan mengekspor laporan keuangan & okupansi'),
(23, 'users', 'view', 'users.view', 'Melihat daftar pengguna'),
(24, 'users', 'create', 'users.create', 'Menambah pengguna baru'),
(25, 'users', 'update', 'users.update', 'Mengubah data pengguna'),
(26, 'users', 'delete', 'users.delete', 'Menghapus pengguna'),
(27, 'roles', 'view', 'roles.view', 'Melihat role & matriks permission'),
(28, 'roles', 'create', 'roles.create', 'Menambah role baru'),
(29, 'roles', 'update', 'roles.update', 'Mengubah hak akses role'),
(30, 'roles', 'delete', 'roles.delete', 'Menghapus role');

-- Role Permissions: Super Admin (1..30)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Role Permissions: Admin GOR (semua operasional & laporan, tanpa users/roles)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions` WHERE `module` IN ('dashboard','lapangan','jadwal','booking','pembayaran','fasilitas','laporan');

-- Role Permissions: Kasir
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1),  -- dashboard.view
(3, 2),  -- lapangan.view
(3, 6),  -- jadwal.view
(3, 10), -- booking.view
(3, 11), -- booking.create
(3, 12), -- booking.update
(3, 14), -- pembayaran.view
(3, 15), -- pembayaran.create
(3, 16), -- pembayaran.update
(3, 18); -- fasilitas.view

-- Role Permissions: Member
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(4, 1),  -- dashboard.view
(4, 2),  -- lapangan.view
(4, 6),  -- jadwal.view
(4, 10), -- booking.view
(4, 11), -- booking.create
(4, 12), -- booking.update (batalkan booking pending milik sendiri)
(4, 14), -- pembayaran.view
(4, 15), -- pembayaran.create
(4, 18); -- fasilitas.view

-- Users (Password untuk semua akun demo: password123)
INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `phone`, `password`, `avatar_color`, `is_active`) VALUES
(1, 1, 'Raka Pratama', 'superadmin@smashcourt.test', '081234567801', '$2y$10$.EKf.5Zob/TnYSNsnxTIJuUkNmvKGaYa3TohcvSYKGuzFaV.qZH5K', '#0F9D74', 1),
(2, 2, 'Nadia Kusuma', 'admin@smashcourt.test', '081234567802', '$2y$10$.EKf.5Zob/TnYSNsnxTIJuUkNmvKGaYa3TohcvSYKGuzFaV.qZH5K', '#2563EB', 1),
(3, 3, 'Dimas Wijaya', 'kasir@smashcourt.test', '081234567803', '$2y$10$.EKf.5Zob/TnYSNsnxTIJuUkNmvKGaYa3TohcvSYKGuzFaV.qZH5K', '#D97706', 1),
(4, 4, 'Andi Saputra', 'member@smashcourt.test', '081234567804', '$2y$10$.EKf.5Zob/TnYSNsnxTIJuUkNmvKGaYa3TohcvSYKGuzFaV.qZH5K', '#7C3AED', 1),
(5, 4, 'Sinta Maharani', 'sinta@smashcourt.test', '081234567805', '$2y$10$.EKf.5Zob/TnYSNsnxTIJuUkNmvKGaYa3TohcvSYKGuzFaV.qZH5K', '#0EA5E9', 1),
(6, 4, 'Budi Santoso', 'budi@smashcourt.test', '081234567806', '$2y$10$.EKf.5Zob/TnYSNsnxTIJuUkNmvKGaYa3TohcvSYKGuzFaV.qZH5K', '#16A34A', 1);

-- Lapangan (4 Lapangan)
INSERT INTO `lapangan` (`id`, `kode`, `nama`, `tipe_lantai`, `deskripsi`, `foto`, `status`) VALUES
(1, 'LP-01', 'Court A - Yonex Pro Vinyl', 'Karpet Vinyl', 'Lapangan standar turnamen BWF dengan karpet vinyl anti-slip 4.5mm, pencahayaan LED 1000 lux bebas silau, dan sirkulasi udara optimal.', NULL, 'aktif'),
(2, 'LP-02', 'Court B - Victor Arena', 'Karpet Vinyl', 'Karpet vinyl premium berwarna hijau emerald dengan bantalan peredam kejut untuk mengurangi risiko cedera lutut saat bermain intens.', NULL, 'aktif'),
(3, 'LP-03', 'Court C - Maple Hardwood', 'Kayu Parket', 'Lantai kayu parket maple pilihan dengan pantulan kokoh dan grip natural, favorit pemain klub dan sparring rutin.', NULL, 'aktif'),
(4, 'LP-04', 'Court D - Community Court', 'Semen', 'Lapangan beton bertekstur halus dengan cat epoxy olahraga berkualitas, cocok untuk latihan santai, komunitas, dan pemula.', NULL, 'aktif');

-- Jadwal & Harga (08:00-22:00 per lapangan: Weekday Reguler, Weekday Prime, Weekend Reguler, Weekend Prime)
INSERT INTO `jadwal_harga` (`lapangan_id`, `hari`, `jam_mulai`, `jam_selesai`, `harga_per_jam`, `is_prime_time`, `status`, `keterangan`) VALUES
-- Court A (Vinyl Pro)
(1, 'Weekday', '08:00:00', '17:00:00', 75000, 0, 'aktif', 'Tarif Reguler Weekday'),
(1, 'Weekday', '17:00:00', '22:00:00', 110000, 1, 'aktif', 'Tarif Prime Time Weekday'),
(1, 'Weekend', '08:00:00', '17:00:00', 95000, 0, 'aktif', 'Tarif Reguler Weekend'),
(1, 'Weekend', '17:00:00', '22:00:00', 130000, 1, 'aktif', 'Tarif Prime Time Weekend'),
-- Court B (Vinyl Arena)
(2, 'Weekday', '08:00:00', '17:00:00', 70000, 0, 'aktif', 'Tarif Reguler Weekday'),
(2, 'Weekday', '17:00:00', '22:00:00', 105000, 1, 'aktif', 'Tarif Prime Time Weekday'),
(2, 'Weekend', '08:00:00', '17:00:00', 90000, 0, 'aktif', 'Tarif Reguler Weekend'),
(2, 'Weekend', '17:00:00', '22:00:00', 125000, 1, 'aktif', 'Tarif Prime Time Weekend'),
-- Court C (Kayu Parket)
(3, 'Weekday', '08:00:00', '17:00:00', 65000, 0, 'aktif', 'Tarif Reguler Weekday'),
(3, 'Weekday', '17:00:00', '22:00:00', 95000, 1, 'aktif', 'Tarif Prime Time Weekday'),
(3, 'Weekend', '08:00:00', '17:00:00', 85000, 0, 'aktif', 'Tarif Reguler Weekend'),
(3, 'Weekend', '17:00:00', '22:00:00', 115000, 1, 'aktif', 'Tarif Prime Time Weekend'),
-- Court D (Semen Epoxy)
(4, 'Weekday', '08:00:00', '17:00:00', 50000, 0, 'aktif', 'Tarif Reguler Weekday'),
(4, 'Weekday', '17:00:00', '22:00:00', 75000, 1, 'aktif', 'Tarif Prime Time Weekday'),
(4, 'Weekend', '08:00:00', '17:00:00', 65000, 0, 'aktif', 'Tarif Reguler Weekend'),
(4, 'Weekend', '17:00:00', '22:00:00', 90000, 1, 'aktif', 'Tarif Prime Time Weekend');

-- Fasilitas / Sewa Alat (6 item)
INSERT INTO `fasilitas` (`id`, `nama`, `kategori`, `harga_sewa`, `satuan`, `stok`, `deskripsi`, `status`) VALUES
(1, 'Raket Yonex Astrox Series', 'Raket', 25000, 'per booking', 12, 'Raket karbon ringan siap pakai dengan senar BG66 Ultimax tarikan 26 lbs.', 'tersedia'),
(2, 'Raket Li-Ning Turbo Charging', 'Raket', 20000, 'per booking', 10, 'Raket all-around nyaman untuk pemula hingga menengah.', 'tersedia'),
(3, 'Shuttlecock Bulu Angsa (1 Slop / 12 pcs)', 'Shuttlecock', 95000, 'per slop', 25, 'Shuttlecock bulu angsa kualitas turnamen, stabilitas terbang tinggi.', 'tersedia'),
(4, 'Shuttlecock Speed 77 (Eceran 3 pcs)', 'Shuttlecock', 28000, 'per paket', 30, 'Paket praktis 3 pcs shuttlecock untuk sesi bermain santai.', 'tersedia'),
(5, 'Sepatu Badminton Non-Marking', 'Sepatu', 30000, 'per booking', 8, 'Sepatu indoor sol karet non-marking tersedia ukuran 39-44.', 'tersedia'),
(6, 'Paket Minuman Isotonik & Handuk Dingin', 'Minuman', 18000, 'per paket', 40, '2 botol minuman isotonik 500ml dingin + 1 handuk olahraga.', 'tersedia');

-- Booking (18 data realistis tersebar 3 minggu terakhir + hari ini + besok)
INSERT INTO `booking` (`id`, `kode_booking`, `user_id`, `created_by`, `nama_pemesan`, `no_hp_pemesan`, `lapangan_id`, `tanggal`, `jam_mulai`, `jam_selesai`, `durasi`, `harga_lapangan`, `harga_fasilitas`, `total_harga`, `status`, `catatan`, `expired_at`, `created_at`) VALUES
(1, 'BK-20261110-0001', 4, 4, 'Andi Saputra', '081234567804', 1, DATE_SUB(CURDATE(), INTERVAL 22 DAY), '18:00:00', '20:00:00', 2, 220000, 95000, 315000, 'selesai', 'Sparring malam minggu klub', NULL, DATE_SUB(NOW(), INTERVAL 23 DAY)),
(2, 'BK-20261112-0002', 5, 5, 'Sinta Maharani', '081234567805', 2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), '19:00:00', '21:00:00', 2, 210000, 25000, 235000, 'selesai', 'Latihan rutin kantor', NULL, DATE_SUB(NOW(), INTERVAL 21 DAY)),
(3, 'BK-20261114-0003', 6, 3, 'Budi Santoso', '081234567806', 3, DATE_SUB(CURDATE(), INTERVAL 18 DAY), '09:00:00', '11:00:00', 2, 170000, 28000, 198000, 'selesai', 'Walk-in pagi weekend', NULL, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(4, 'BK-20261116-0004', 4, 4, 'Andi Saputra', '081234567804', 1, DATE_SUB(CURDATE(), INTERVAL 16 DAY), '17:00:00', '19:00:00', 2, 220000, 0, 220000, 'selesai', 'Latihan ganda putra', NULL, DATE_SUB(NOW(), INTERVAL 17 DAY)),
(5, 'BK-20261118-0005', 5, 5, 'Sinta Maharani', '081234567805', 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY), '15:00:00', '17:00:00', 2, 100000, 40000, 140000, 'dibatalkan', 'Hujan deras batal hadir', NULL, DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6, 'BK-20261120-0006', 6, 6, 'Budi Santoso', '081234567806', 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '20:00:00', '22:00:00', 2, 210000, 95000, 305000, 'selesai', 'Main malam setelah kerja', NULL, DATE_SUB(NOW(), INTERVAL 13 DAY)),
(7, 'BK-20261122-0007', 4, 3, 'Andi Saputra', '081234567804', 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '10:00:00', '13:00:00', 3, 255000, 18000, 273000, 'selesai', 'Turnamen mini komunitas', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(8, 'BK-20261124-0008', 5, 5, 'Sinta Maharani', '081234567805', 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY), '18:00:00', '20:00:00', 2, 220000, 30000, 250000, 'selesai', 'Sewa sepatu ukuran 39', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(9, 'BK-20261126-0009', 6, 6, 'Budi Santoso', '081234567806', 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '16:00:00', '18:00:00', 2, 175000, 0, 175000, 'selesai', 'Transisi sore ke prime time', NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(10, 'BK-20261128-0010', 4, 4, 'Andi Saputra', '081234567804', 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '19:00:00', '21:00:00', 2, 260000, 95000, 355000, 'selesai', 'Weekend prime time', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(11, 'BK-20261130-0011', 5, 3, 'Sinta Maharani', '081234567805', 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '17:00:00', '19:00:00', 2, 190000, 25000, 215000, 'selesai', 'Booking kasir', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(12, 'BK-20261201-0012', 4, 4, 'Andi Saputra', '081234567804', 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '18:00:00', '20:00:00', 2, 220000, 28000, 248000, 'selesai', 'Latihan kemarin sore', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(13, 'BK-20261201-0013', 6, 3, 'Hendra Gunawan (Walk-in)', '081987654321', 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:00:00', '21:00:00', 2, 210000, 36000, 246000, 'selesai', 'Tamu walk-in bayar tunai', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(14, 'BK-20261202-0014', 4, 4, 'Andi Saputra', '081234567804', 1, CURDATE(), '19:00:00', '21:00:00', 2, 220000, 95000, 315000, 'dikonfirmasi', 'Booking malam ini sudah lunas', NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(15, 'BK-20261202-0015', 5, 5, 'Sinta Maharani', '081234567805', 2, CURDATE(), '18:00:00', '20:00:00', 2, 210000, 25000, 235000, 'pending', 'Menunggu verifikasi transfer', DATE_ADD(NOW(), INTERVAL 2 HOUR), NOW()),
(16, 'BK-20261202-0016', 6, 3, 'Reza Mahendra (Walk-in)', '081222333444', 3, CURDATE(), '16:00:00', '18:00:00', 2, 160000, 18000, 178000, 'dikonfirmasi', 'Walk-in sore hari', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(17, 'BK-20261203-0017', 4, 4, 'Andi Saputra', '081234567804', 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '17:00:00', '19:00:00', 2, 220000, 0, 220000, 'pending', 'Belum upload bukti pembayaran', DATE_ADD(NOW(), INTERVAL 2 HOUR), NOW()),
(18, 'BK-20261204-0018', 5, 5, 'Sinta Maharani', '081234567805', 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', '11:00:00', 2, 100000, 20000, 120000, 'dikonfirmasi', 'Main pagi bersama tim', NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR));

-- Booking Fasilitas
INSERT INTO `booking_fasilitas` (`booking_id`, `fasilitas_id`, `qty`, `harga_satuan`, `subtotal`) VALUES
(1, 3, 1, 95000, 95000),
(2, 1, 1, 25000, 25000),
(3, 4, 1, 28000, 28000),
(5, 2, 2, 20000, 40000),
(6, 3, 1, 95000, 95000),
(7, 6, 1, 18000, 18000),
(8, 5, 1, 30000, 30000),
(10, 3, 1, 95000, 95000),
(11, 1, 1, 25000, 25000),
(12, 4, 1, 28000, 28000),
(13, 6, 2, 18000, 36000),
(14, 3, 1, 95000, 95000),
(15, 1, 1, 25000, 25000),
(16, 6, 1, 18000, 18000),
(18, 2, 1, 20000, 20000);

-- Pembayaran
INSERT INTO `pembayaran` (`booking_id`, `kode_pembayaran`, `metode`, `jumlah`, `bukti_bayar`, `status`, `verified_by`, `verified_at`, `catatan`, `created_at`) VALUES
(1, 'PAY-20261110-0001', 'transfer', 315000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 22 DAY), 'Transfer BCA terverifikasi', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(2, 'PAY-20261112-0002', 'qris', 235000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 20 DAY), 'QRIS terverifikasi', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 'PAY-20261114-0003', 'tunai', 198000, NULL, 'lunas', 3, DATE_SUB(NOW(), INTERVAL 18 DAY), 'Diterima kasir tunai', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(4, 'PAY-20261116-0004', 'transfer', 220000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 16 DAY), 'Transfer Mandiri lunas', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(6, 'PAY-20261120-0006', 'qris', 305000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 12 DAY), 'QRIS lunas', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(7, 'PAY-20261122-0007', 'tunai', 273000, NULL, 'lunas', 3, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Tunai di kasir', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(8, 'PAY-20261124-0008', 'transfer', 250000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 8 DAY), 'Transfer BNI lunas', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(9, 'PAY-20261126-0009', 'qris', 175000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 6 DAY), 'QRIS lunas', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(10, 'PAY-20261128-0010', 'transfer', 355000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 4 DAY), 'Transfer BCA lunas', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(11, 'PAY-20261130-0011', 'tunai', 215000, NULL, 'lunas', 3, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Tunai di kasir', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(12, 'PAY-20261201-0012', 'qris', 248000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 1 DAY), 'QRIS terverifikasi', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(13, 'PAY-20261201-0013', 'tunai', 246000, NULL, 'lunas', 3, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Tunai walk-in', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(14, 'PAY-20261202-0014', 'transfer', 315000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Transfer BCA terverifikasi', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(15, 'PAY-20261202-0015', 'transfer', 235000, NULL, 'menunggu', NULL, NULL, 'Bukti transfer BCA dikirim member', NOW()),
(16, 'PAY-20261202-0016', 'tunai', 178000, NULL, 'lunas', 3, DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Dibayar tunai di loket', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(18, 'PAY-20261204-0018', 'qris', 120000, NULL, 'lunas', 2, DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Pembayaran QRIS terverifikasi', DATE_SUB(NOW(), INTERVAL 1 HOUR));

