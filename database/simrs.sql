-- =====================================================================
-- SIMRS SEDERHANA - Skema Database
-- Database: simrs
-- Engine: MySQL 5.7+ / MariaDB 10.3+
-- Catatan: semua query aplikasi memakai PDO prepared statement.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS simrs
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE simrs;

-- ---------------------------------------------------------------------
-- Tabel: users  (akun petugas)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama_lengkap  VARCHAR(120) NOT NULL,
  role          ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default: username=admin / password=admin123
-- Hash di bawah adalah hasil bcrypt cost=10 untuk string 'admin123'.
-- PHP password_verify() kompatibel dengan prefix $2b$ maupun $2y$.
-- Ganti password setelah login pertama melalui menu ubah password (jika ditambahkan).
INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES
('admin', '$2b$10$7x7/GD/QfggS8ha19Mssq.KJAlzroCRPY5kPbrdjdtLzFYZAvVQyG', 'Administrator SIMRS', 'admin');

-- ---------------------------------------------------------------------
-- Tabel: poliklinik
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS poliklinik;
CREATE TABLE poliklinik (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode      VARCHAR(10)  NOT NULL UNIQUE,
  nama      VARCHAR(100) NOT NULL,
  lokasi    VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO poliklinik (kode, nama, lokasi) VALUES
('PL.U',  'Poliklinik Umum',            'Lantai 1 - Ruang 101'),
('PL.G',  'Poliklinik Gigi',            'Lantai 1 - Ruang 103'),
('PL.A',  'Poliklinik Anak',            'Lantai 2 - Ruang 205'),
('PL.PI', 'Poliklinik Penyakit Dalam',  'Lantai 2 - Ruang 207');

-- ---------------------------------------------------------------------
-- Tabel: dokter
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS dokter;
CREATE TABLE dokter (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nip            VARCHAR(20)  NOT NULL UNIQUE,
  nama_lengkap   VARCHAR(120) NOT NULL,
  spesialisasi   VARCHAR(80)  DEFAULT NULL,
  no_telepon     VARCHAR(20)  DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO dokter (nip, nama_lengkap, spesialisasi, no_telepon) VALUES
('DOK-001', 'dr. Budi Santoso, Sp.PD',  'Penyakit Dalam', '081234567001'),
('DOK-002', 'drg. Siti Aminah',         'Gigi',           '081234567002'),
('DOK-003', 'dr. Andi Wijaya, Sp.A',    'Anak',           '081234567003'),
('DOK-004', 'dr. Maria Lestari',        'Umum',           '081234567004');

-- ---------------------------------------------------------------------
-- Tabel: jadwal  (jadwal praktek dokter per poliklinik & hari)
-- kolom kuota = jumlah pasien maks per jadwal
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS jadwal;
CREATE TABLE jadwal (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dokter_id     INT UNSIGNED NOT NULL,
  poliklinik_id INT UNSIGNED NOT NULL,
  hari          ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  jam_mulai     TIME NOT NULL,
  jam_selesai   TIME NOT NULL,
  kuota         INT UNSIGNED NOT NULL DEFAULT 20,
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_jadwal_dokter (dokter_id),
  KEY idx_jadwal_poli   (poliklinik_id),
  KEY idx_jadwal_hari   (hari),
  CONSTRAINT fk_jadwal_dokter  FOREIGN KEY (dokter_id)     REFERENCES dokter(id)     ON DELETE CASCADE,
  CONSTRAINT fk_jadwal_poli    FOREIGN KEY (poliklinik_id) REFERENCES poliklinik(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO jadwal (dokter_id, poliklinik_id, hari, jam_mulai, jam_selesai, kuota) VALUES
(1, 4, 'Senin', '08:00:00', '12:00:00', 20),
(1, 4, 'Rabu',  '08:00:00', '12:00:00', 20),
(1, 4, 'Jumat', '13:00:00', '16:00:00', 15),
(2, 2, 'Selasa','09:00:00', '13:00:00', 10),
(2, 2, 'Kamis', '09:00:00', '13:00:00', 10),
(3, 3, 'Senin', '10:00:00', '14:00:00', 15),
(3, 3, 'Kamis', '10:00:00', '14:00:00', 15),
(4, 1, 'Senin', '08:00:00', '12:00:00', 25),
(4, 1, 'Selasa','08:00:00', '12:00:00', 25),
(4, 1, 'Rabu',  '08:00:00', '12:00:00', 25);

-- ---------------------------------------------------------------------
-- Tabel: pasien
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS pasien;
CREATE TABLE pasien (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_rm           VARCHAR(15)  NOT NULL UNIQUE,
  nik             VARCHAR(20)  DEFAULT NULL,
  nama_lengkap    VARCHAR(120) NOT NULL,
  jenis_kelamin   ENUM('L','P') NOT NULL,
  tanggal_lahir   DATE DEFAULT NULL,
  alamat          VARCHAR(255) DEFAULT NULL,
  no_telepon      VARCHAR(20)  DEFAULT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pasien_nik  (nik),
  KEY idx_pasien_nama (nama_lengkap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Tabel: pendaftaran  (registrasi pasien ke jadwal -> antrian)
-- status: menunggu / dipanggil / selesai / batal
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS pendaftaran;
CREATE TABLE pendaftaran (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_antrian  VARCHAR(20)  NOT NULL UNIQUE,
  pasien_id     INT UNSIGNED NOT NULL,
  jadwal_id     INT UNSIGNED NOT NULL,
  tanggal       DATE NOT NULL,
  no_antrian    INT UNSIGNED NOT NULL,
  keluhan       VARCHAR(255) DEFAULT NULL,
  status        ENUM('menunggu','dipanggil','selesai','batal') NOT NULL DEFAULT 'menunggu',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pendaftaran_tanggal (tanggal),
  KEY idx_pendaftaran_jadwal  (jadwal_id),
  KEY idx_pendaftaran_status  (status),
  UNIQUE KEY uq_antrian_hari (jadwal_id, tanggal, no_antrian),
  CONSTRAINT fk_pendaftaran_pasien FOREIGN KEY (pasien_id) REFERENCES pasien(id) ON DELETE CASCADE,
  CONSTRAINT fk_pendaftaran_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
