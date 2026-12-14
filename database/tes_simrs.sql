-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 14 Des 2026 pada 06.39
-- Versi server: 10.11.19-MariaDB
-- Versi PHP: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `tes_simrs`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `dokter`
--

CREATE TABLE `dokter` (
  `id` int(10) UNSIGNED NOT NULL,
  `nip` varchar(20) NOT NULL,
  `nama_lengkap` varchar(120) NOT NULL,
  `spesialisasi` varchar(80) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `dokter`
--

INSERT INTO `dokter` (`id`, `nip`, `nama_lengkap`, `spesialisasi`, `no_telepon`, `created_at`) VALUES
(1, 'DOK-001', 'dr. Budi Santoso, Sp.PD', 'Penyakit Dalam', '081234567001', '2026-12-14 03:18:57'),
(2, 'DOK-002', 'drg. Siti Aminah', 'Gigi', '081234567002', '2026-12-14 03:18:57'),
(3, 'DOK-003', 'dr. Andi Wijaya, Sp.A', 'Anak', '081234567003', '2026-12-14 03:18:57'),
(4, 'DOK-004', 'dr. Maria Lestari', 'Umum', '081234567004', '2026-12-14 03:18:57'),
(5, 'DOK-005', 'dr. Dermawan, Sp.OG', 'Kandungan', '08990094194', '2026-12-14 03:38:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal`
--

CREATE TABLE `jadwal` (
  `id` int(10) UNSIGNED NOT NULL,
  `dokter_id` int(10) UNSIGNED NOT NULL,
  `poliklinik_id` int(10) UNSIGNED NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `kuota` int(10) UNSIGNED NOT NULL DEFAULT 20,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jadwal`
--

INSERT INTO `jadwal` (`id`, `dokter_id`, `poliklinik_id`, `hari`, `jam_mulai`, `jam_selesai`, `kuota`, `aktif`, `created_at`) VALUES
(1, 1, 4, 'Senin', '08:00:00', '12:00:00', 20, 1, '2026-12-14 03:18:57'),
(2, 1, 4, 'Rabu', '08:00:00', '12:00:00', 20, 1, '2026-12-14 03:18:57'),
(3, 1, 4, 'Jumat', '13:00:00', '16:00:00', 15, 1, '2026-12-14 03:18:57'),
(4, 2, 2, 'Selasa', '09:00:00', '13:00:00', 10, 1, '2026-12-14 03:18:57'),
(5, 2, 2, 'Kamis', '09:00:00', '13:00:00', 10, 1, '2026-12-14 03:18:57'),
(6, 3, 3, 'Senin', '10:00:00', '14:00:00', 15, 1, '2026-12-14 03:18:57'),
(7, 3, 3, 'Kamis', '10:00:00', '14:00:00', 15, 1, '2026-12-14 03:18:57'),
(8, 4, 1, 'Senin', '08:00:00', '12:00:00', 25, 1, '2026-12-14 03:18:57'),
(9, 4, 1, 'Selasa', '08:00:00', '12:00:00', 25, 1, '2026-12-14 03:18:57'),
(10, 4, 1, 'Rabu', '08:00:00', '12:00:00', 25, 1, '2026-12-14 03:18:57'),
(11, 5, 5, 'Senin', '08:00:00', '11:30:00', 20, 1, '2026-12-14 03:39:22');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pasien`
--

CREATE TABLE `pasien` (
  `id` int(10) UNSIGNED NOT NULL,
  `no_rm` varchar(15) NOT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `nama_lengkap` varchar(120) NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pasien`
--

INSERT INTO `pasien` (`id`, `no_rm`, `nik`, `nama_lengkap`, `jenis_kelamin`, `tanggal_lahir`, `alamat`, `no_telepon`, `created_at`) VALUES
(1, 'RM-202612-0001', '1371042906980003', 'Andeska mawardi', 'L', '1998-06-29', 'jln.belibis gang samudra no.6a', '08990094194', '2026-12-14 03:24:51'),
(2, '0000001', '1371042906980004', 'tes_nama_dummy', 'L', '2026-12-01', 'jln. perjuangan', '08990094196', '2026-12-14 04:04:50'),
(3, '0000002', '1371042906980005', 'andeska', 'L', '2026-12-03', 'jln.merdeka 01', '08990094194', '2026-12-14 04:05:49');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode_antrian` varchar(20) NOT NULL,
  `pasien_id` int(10) UNSIGNED NOT NULL,
  `jadwal_id` int(10) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `no_antrian` int(10) UNSIGNED NOT NULL,
  `keluhan` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','dipanggil','selesai','batal') NOT NULL DEFAULT 'menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pendaftaran`
--

INSERT INTO `pendaftaran` (`id`, `kode_antrian`, `pasien_id`, `jadwal_id`, `tanggal`, `no_antrian`, `keluhan`, `status`, `created_at`, `updated_at`) VALUES
(1, 'PL.U-20261214-001', 1, 8, '2026-12-14', 1, 'demam', 'selesai', '2026-12-14 03:34:03', '2026-12-14 03:49:45'),
(2, 'PL.PI-20261214-001', 1, 1, '2026-12-14', 1, 'demam', 'batal', '2026-12-14 03:51:51', '2026-12-14 03:52:29'),
(3, 'PL.U-20261214-002', 3, 8, '2026-12-14', 2, 'cek mata', 'menunggu', '2026-12-14 04:06:28', '2026-12-14 04:06:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `poliklinik`
--

CREATE TABLE `poliklinik` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `lokasi` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `poliklinik`
--

INSERT INTO `poliklinik` (`id`, `kode`, `nama`, `lokasi`, `created_at`) VALUES
(1, 'PL.U', 'Poliklinik Umum', 'Lantai 1 - Ruang 101', '2026-12-14 03:18:56'),
(2, 'PL.G', 'Poliklinik Gigi', 'Lantai 1 - Ruang 103', '2026-12-14 03:18:56'),
(3, 'PL.A', 'Poliklinik Anak', 'Lantai 2 - Ruang 205', '2026-12-14 03:18:56'),
(4, 'PL.PI', 'Poliklinik Penyakit Dalam', 'Lantai 2 - Ruang 207', '2026-12-14 03:18:56'),
(5, 'PL.BG', 'Poliklinik Kandungan', 'Ruangan Poli Kandungan 01', '2026-12-14 03:36:26');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama_lengkap` varchar(120) NOT NULL,
  `role` enum('admin','petugas') NOT NULL DEFAULT 'petugas',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `nama_lengkap`, `role`, `created_at`) VALUES
(1, 'admin', '$2b$10$7x7/GD/QfggS8ha19Mssq.KJAlzroCRPY5kPbrdjdtLzFYZAvVQyG', 'Administrator SIMRS', 'admin', '2026-12-14 03:18:56');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `dokter`
--
ALTER TABLE `dokter`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`);

--
-- Indeks untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_jadwal_dokter` (`dokter_id`),
  ADD KEY `idx_jadwal_poli` (`poliklinik_id`),
  ADD KEY `idx_jadwal_hari` (`hari`);

--
-- Indeks untuk tabel `pasien`
--
ALTER TABLE `pasien`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_rm` (`no_rm`),
  ADD KEY `idx_pasien_nik` (`nik`),
  ADD KEY `idx_pasien_nama` (`nama_lengkap`);

--
-- Indeks untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_antrian` (`kode_antrian`),
  ADD UNIQUE KEY `uq_antrian_hari` (`jadwal_id`,`tanggal`,`no_antrian`),
  ADD KEY `idx_pendaftaran_tanggal` (`tanggal`),
  ADD KEY `idx_pendaftaran_jadwal` (`jadwal_id`),
  ADD KEY `idx_pendaftaran_status` (`status`),
  ADD KEY `fk_pendaftaran_pasien` (`pasien_id`);

--
-- Indeks untuk tabel `poliklinik`
--
ALTER TABLE `poliklinik`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `dokter`
--
ALTER TABLE `dokter`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `pasien`
--
ALTER TABLE `pasien`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `poliklinik`
--
ALTER TABLE `poliklinik`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `jadwal`
--
ALTER TABLE `jadwal`
  ADD CONSTRAINT `fk_jadwal_dokter` FOREIGN KEY (`dokter_id`) REFERENCES `dokter` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_jadwal_poli` FOREIGN KEY (`poliklinik_id`) REFERENCES `poliklinik` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_jadwal` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pendaftaran_pasien` FOREIGN KEY (`pasien_id`) REFERENCES `pasien` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
