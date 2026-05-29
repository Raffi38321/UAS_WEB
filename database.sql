-- ============================================
-- SISTEM PELAPORAN SAMPAH LIAR
-- Database: sampah_liar
-- ============================================

CREATE DATABASE IF NOT EXISTS sampah_liar 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE sampah_liar;

-- Tabel Admin
CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Laporan Sampah
CREATE TABLE IF NOT EXISTS laporan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_laporan VARCHAR(20) NOT NULL UNIQUE,
  nama_pelapor VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20),
  email_pelapor VARCHAR(100),
  jenis_sampah ENUM('organik','anorganik','b3','campuran','bangkai') NOT NULL DEFAULT 'campuran',
  tingkat_keparahan ENUM('ringan','sedang','berat','darurat') NOT NULL DEFAULT 'sedang',
  deskripsi TEXT NOT NULL,
  alamat TEXT NOT NULL,
  latitude DECIMAL(10,8),
  longitude DECIMAL(11,8),
  kelurahan VARCHAR(100),
  kecamatan VARCHAR(100),
  foto_laporan VARCHAR(255),
  status ENUM('menunggu','diproses','selesai','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_admin TEXT,
  foto_penanganan VARCHAR(255),
  petugas_id INT,
  tanggal_laporan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  tanggal_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  tanggal_selesai DATETIME,
  ip_address VARCHAR(45)
) ENGINE=InnoDB;

-- Tabel Tracking Pekerjaan
CREATE TABLE IF NOT EXISTS tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT NOT NULL,
  status_baru ENUM('menunggu','diproses','selesai','ditolak') NOT NULL,
  keterangan TEXT,
  foto VARCHAR(255),
  diubah_oleh VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (laporan_id) REFERENCES laporan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel Petugas
CREATE TABLE IF NOT EXISTS petugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  jabatan VARCHAR(100),
  no_hp VARCHAR(20),
  wilayah VARCHAR(100),
  aktif TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert Admin Default
INSERT INTO admin (username, password, nama, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@pemkot.go.id')
ON DUPLICATE KEY UPDATE username=username;
-- Default password: password

-- Insert Petugas Sample
INSERT INTO petugas (nama, jabatan, no_hp, wilayah) VALUES
('Budi Santoso', 'Koordinator Kebersihan', '081234567890', 'Kecamatan Kejaksan'),
('Siti Rahayu', 'Petugas Lapangan', '081234567891', 'Kecamatan Lemahwungkuk'),
('Ahmad Fauzi', 'Petugas Lapangan', '081234567892', 'Kecamatan Pekalipan'),
('Dewi Lestari', 'Supervisor', '081234567893', 'Kecamatan Harjamukti');

-- Insert Sample Data Laporan
INSERT INTO laporan (kode_laporan, nama_pelapor, no_hp, jenis_sampah, tingkat_keparahan, deskripsi, alamat, latitude, longitude, kelurahan, kecamatan, status) VALUES
('RPT-2026-0001', 'Hendra Wijaya', '08123456789', 'campuran', 'berat', 'Tumpukan sampah besar di pinggir sungai, sudah berhari-hari tidak diangkut', 'Jl. Siliwangi No. 45, dekat jembatan', -6.7320, 108.5523, 'Lemahwungkuk', 'Lemahwungkuk', 'selesai'),
('RPT-2026-0002', 'Rina Susanti', '08198765432', 'anorganik', 'sedang', 'Sampah plastik berserakan di taman kota', 'Taman Kota Kejaksan', -6.7280, 108.5570, 'Kejaksan', 'Kejaksan', 'diproses'),
('RPT-2026-0003', 'Dedi Kurniawan', '08156789012', 'b3', 'darurat', 'Limbah oli bekas dibuang sembarangan di lahan kosong', 'Jl. Cipto No. 12', -6.7350, 108.5490, 'Pekalipan', 'Pekalipan', 'menunggu'),
('RPT-2026-0004', 'Sari Indah', '08145678901', 'organik', 'ringan', 'Sampah dapur dibuang di got depan rumah warga', 'Gang Melati RT 03', -6.7310, 108.5610, 'Harjamukti', 'Harjamukti', 'menunggu'),
('RPT-2026-0005', 'Bambang Purnomo', '08134567890', 'campuran', 'berat', 'TPS ilegal baru di belakang pasar, makin hari makin besar', 'Belakang Pasar Pagi', -6.7295, 108.5545, 'Kejaksan', 'Kejaksan', 'diproses');

-- Insert Tracking Sample
INSERT INTO tracking (laporan_id, status_baru, keterangan, diubah_oleh) VALUES
(1, 'menunggu', 'Laporan diterima sistem', 'Sistem'),
(1, 'diproses', 'Tim petugas dikirim ke lokasi', 'Admin'),
(1, 'selesai', 'Sampah telah dibersihkan oleh petugas', 'Admin'),
(2, 'menunggu', 'Laporan diterima sistem', 'Sistem'),
(2, 'diproses', 'Sedang dalam penanganan petugas lapangan', 'Admin');
