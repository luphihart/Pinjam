-- SQL Dump for database: db_pinjam
-- Ready for import

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for table `roles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_name` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `roles`
INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
(1, 'Administrator', 'Akses penuh ke seluruh sistem.'),
(2, 'Petugas Inventaris', 'Mengelola barang, kategori, lokasi, dan pengembalian.'),
(3, 'Guru', 'Mengajukan peminjaman barang untuk keperluan mengajar.'),
(4, 'Murid', 'Mengajukan peminjaman barang untuk praktikum/kegiatan sekolah.');

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT,
  `role_id` INT NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `users`
INSERT INTO `users` (`id`, `role_id`, `username`, `password`, `name`, `email`, `phone`) VALUES
(1, 1, 'admin', '$2y$10$KfBI7EkIaBcxKoQLpvyYFOvgMtaEkQlMzs0bhpxgh3eeg8U0cygDe', 'Administrator Utama', 'admin@sekolah.sch.id', '081234567890'),
(2, 2, 'petugas', '$2y$10$DgGKc9cUmTg7kwsRBar2BO9zJ7vyDXe4dhEWDS8KfrDRopjaUyp3.', 'Budi Santoso (Petugas)', 'budi@sekolah.sch.id', '081234567891'),
(3, 3, 'guru', '$2y$10$PyeKr5D1paOEzIhhpDC2c..lNvlRJ1n64hpcxKTXALA54dtluN.zS', 'Ahmad Hidayat, S.Pd', 'ahmad@sekolah.sch.id', '081234567892'),
(4, 4, 'murid', '$2y$10$khPUoo4GGvABqLTOxdqZ.ODVEvMMCC7urlNJZ0G3PbjxGaK//fHHi', 'Rian Wijaya', 'rian@sekolah.sch.id', '081234567893');

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL UNIQUE,
  `category_code` VARCHAR(10) NOT NULL UNIQUE,
  `description` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `categories`
INSERT INTO `categories` (`id`, `category_name`, `category_code`, `description`) VALUES
(1, 'Kamera', 'CAM', 'Kamera DSLR, Mirrorless, Handycam, dan aksesorisnya.'),
(2, 'Laptop', 'LAP', 'Laptop guru, laptop siswa, Chromebook.'),
(3, 'Proyektor', 'PRO', 'Proyektor LCD, Proyektor Mini.'),
(4, 'Printer', 'PRN', 'Printer inkjet, laserjet, 3D printer.'),
(5, 'Speaker', 'SPK', 'Speaker portable, sound system mini.');

-- --------------------------------------------------------
-- Table structure for table `locations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `locations`;
CREATE TABLE `locations` (
  `id` INT AUTO_INCREMENT,
  `location_name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `locations`
INSERT INTO `locations` (`id`, `location_name`, `description`) VALUES
(1, 'Gudang Inventaris', 'Penyimpanan pusat barang inventaris sekolah.'),
(2, 'Laboratorium Komputer', 'Laboratorium komputer lantai 2.'),
(3, 'Ruang Multimedia', 'Studio multimedia dan rekaman.'),
(4, 'Ruang Guru', 'Ruang kerja guru utama.');

-- --------------------------------------------------------
-- Table structure for table `items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `items`;
CREATE TABLE `items` (
  `id` INT AUTO_INCREMENT,
  `item_code` VARCHAR(50) NOT NULL UNIQUE,
  `item_name` VARCHAR(150) NOT NULL,
  `category_id` INT NOT NULL,
  `brand` VARCHAR(100) DEFAULT NULL,
  `model` VARCHAR(100) DEFAULT NULL,
  `serial_number` VARCHAR(100) DEFAULT NULL,
  `location_id` INT NOT NULL,
  `condition_status` ENUM('Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang') DEFAULT 'Baik',
  `total_qty` INT NOT NULL DEFAULT 1,
  `available_qty` INT NOT NULL DEFAULT 1,
  `description` TEXT,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE RESTRICT,
  INDEX `idx_item_search` (`item_code`, `item_name`, `brand`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `items`
INSERT INTO `items` (`id`, `item_code`, `item_name`, `category_id`, `brand`, `model`, `serial_number`, `location_id`, `condition_status`, `total_qty`, `available_qty`, `description`) VALUES
(1, 'CAM-001', 'Canon EOS 1500D Kit 18-55mm', 1, 'Canon', 'EOS 1500D', 'DSLR1500D9981', 3, 'Baik', 3, 3, 'Kamera DSLR pemula untuk praktik multimedia siswa.'),
(2, 'CAM-002', 'Sony Alpha a6400 Mirrorless', 1, 'Sony', 'A6400', 'SONYA64001122', 3, 'Baik', 2, 2, 'Kamera mirrorless professional untuk dokumentasi sekolah.'),
(3, 'LAP-001', 'Lenovo ThinkPad L14 Gen 2', 2, 'Lenovo', 'ThinkPad L14', 'THINKL14G2X0', 2, 'Baik', 10, 10, 'Laptop operasional untuk guru dan keperluan ujian/praktik.'),
(4, 'PRO-001', 'Epson EB-X06 XGA 3600 Lumens', 3, 'Epson', 'EB-X06', 'EPSONX063600', 1, 'Baik', 5, 5, 'Proyektor portable lengkap dengan kabel HDMI dan VGA.'),
(5, 'SPK-001', 'Polytron PAS 8B22 Active Speaker', 5, 'Polytron', 'PAS 8B22', 'PAS8B22POLY', 1, 'Baik', 2, 2, 'Speaker aktif berdaya besar untuk keperluan rapat/upacara indoor.');

-- --------------------------------------------------------
-- Table structure for table `loans`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `loans`;
CREATE TABLE `loans` (
  `id` INT AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `loan_code` VARCHAR(50) NOT NULL UNIQUE,
  `request_date` DATE NOT NULL,
  `loan_date` DATE NOT NULL,
  `return_date` DATE NOT NULL,
  `actual_return_date` DATE DEFAULT NULL,
  `purpose` TEXT NOT NULL,
  `status` ENUM('Menunggu Persetujuan', 'Disetujui', 'Ditolak', 'Dipinjam', 'Selesai') DEFAULT 'Menunggu Persetujuan',
  `admin_notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `loan_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `loan_items`;
CREATE TABLE `loan_items` (
  `id` INT AUTO_INCREMENT,
  `loan_id` INT NOT NULL,
  `item_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES `items`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `returns`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `returns`;
CREATE TABLE `returns` (
  `id` INT AUTO_INCREMENT,
  `loan_id` INT NOT NULL UNIQUE,
  `return_code` VARCHAR(50) NOT NULL UNIQUE,
  `return_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `processed_by` INT NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`loan_id`) REFERENCES `loans`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`processed_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `return_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `return_items`;
CREATE TABLE `return_items` (
  `id` INT AUTO_INCREMENT,
  `return_id` INT NOT NULL,
  `item_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `condition_status` ENUM('Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang') NOT NULL DEFAULT 'Baik',
  `notes` TEXT,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`return_id`) REFERENCES `returns`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES `items`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `activity_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` INT AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `activity` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `key_name` VARCHAR(100) NOT NULL,
  `value_text` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `settings`
INSERT INTO `settings` (`key_name`, `value_text`) VALUES
('school_name', 'SMK Negeri Konoha'),
('school_address', 'Jl. Merdeka Raya No. 12, Kota Baru'),
('school_phone', '021-5551234'),
('school_email', 'sdn01pinjam@sekolah.sch.id'),
('footer_text', 'SMK Negeri Konoha - Sistem Inventaris & Peminjaman Barang Sekolah');

SET FOREIGN_KEY_CHECKS = 1;
