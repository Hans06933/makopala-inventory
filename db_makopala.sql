-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 13, 2026 at 03:18 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_makopala`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `nama_lengkap`, `foto`) VALUES
(1, 'baja', '$2y$10$jipc6f.geczKWMn78wrEU.G/hURS4gOx0K7.QuauFxYvqJQLamH5y', 'PERKAP MAKOPALA', 'admin_1792981880.jpg'),
(2, 'asbak', '$2y$10$jipc6f.geczKWMn78wrEU.G/hURS4gOx0K7.QuauFxYvqJQLamH5y', 'KOOR PERKAP', 'admin_1793621836.jpg'),
(3, 'kape', '$2y$10$jipc6f.geczKWMn78wrEU.G/hURS4gOx0K7.QuauFxYvqJQLamH5y', 'PERKAP MAKOPALA', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nomor_peminjaman` varchar(30) NOT NULL,
  `nama_peminjam` varchar(100) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `divisi_kepanitiaan` varchar(100) DEFAULT 'Anggota / Kegiatan UBL',
  `alamat` text DEFAULT NULL,
  `tempat_kegiatan` varchar(255) DEFAULT NULL,
  `file_ktp` varchar(255) DEFAULT NULL,
  `file_surat` varchar(255) DEFAULT NULL,
  `id_alat` int(11) NOT NULL,
  `jumlah_pinjam` int(11) NOT NULL,
  `spesifikasi` text DEFAULT NULL,
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali` date NOT NULL,
  `tgl_kegiatan` date DEFAULT NULL,
  `alasan_pinjam` text NOT NULL,
  `status` enum('Pending','Disetujui','Ditolak','Dikembalikan') DEFAULT 'Pending',
  `nama_koord_perlengkapan` varchar(100) DEFAULT NULL,
  `ttd_koord` varchar(255) DEFAULT NULL,
  `ttd_peminjam` varchar(255) DEFAULT NULL,
  `tgl_pengajuan` timestamp NOT NULL DEFAULT current_timestamp(),
  `jenis_peminjam` enum('Internal','Umum') DEFAULT 'Umum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `user_id`, `nomor_peminjaman`, `nama_peminjam`, `nim`, `no_hp`, `divisi_kepanitiaan`, `alamat`, `tempat_kegiatan`, `file_ktp`, `file_surat`, `id_alat`, `jumlah_pinjam`, `spesifikasi`, `tgl_pinjam`, `tgl_kembali`, `tgl_kegiatan`, `alasan_pinjam`, `status`, `nama_koord_perlengkapan`, `ttd_koord`, `ttd_peminjam`, `tgl_pengajuan`, `jenis_peminjam`) VALUES
(114, 5, 'PINJAM-20261103-5499', 'arsinta zahra', '2472501325@student.b', '085778532163', 'Mountaineering', 'Jl kinayungan', 'Budiluhur', 'KTP_1793702935_606.jpeg', '', 21, 1, NULL, '2026-11-03', '2026-11-07', '2026-11-05', 'Latihan', 'Disetujui', NULL, NULL, NULL, '2026-11-03 10:48:55', 'Internal'),
(115, 5, 'PINJAM-20261103-5499', 'arsinta zahra', '2472501325@student.b', '085778532163', 'Mountaineering', 'Jl kinayungan', 'Budiluhur', 'KTP_1793702935_606.jpeg', '', 38, 6, 'warna merah, item', '2026-11-03', '2026-11-07', '2026-11-05', 'Latihan', 'Disetujui', NULL, NULL, NULL, '2026-11-03 10:48:55', 'Internal'),
(116, 4, 'PINJAM-20261110-8010', 'baja', 'baja@gmail.com', '08989868438', 'Mountaineering', 'Kabupaten tangerang', 'gunung botol', 'KTP_1794306098_120.png', '', 23, 1, NULL, '2026-11-12', '2026-11-14', '2026-11-13', 'pdm', 'Pending', NULL, NULL, NULL, '2026-11-10 10:21:38', 'Internal'),
(117, 6, 'PINJAM-20261113-9933', 'Yuga Prasetyo', 'yugaprasetyo0712@gma', '089', 'Rafting/ORAD', '', 'Bogor', 'KTP_1794535938_998.png', 'SURAT_1794535938_150.png', 31, 7, NULL, '2026-11-14', '2026-11-15', '2026-11-14', 'Buat Kegiatan', 'Disetujui', NULL, NULL, NULL, '2026-11-13 02:12:18', 'Internal'),
(118, 6, 'PINJAM-20261113-9933', 'Yuga Prasetyo', 'yugaprasetyo0712@gma', '089', 'Rafting/ORAD', '', 'Bogor', 'KTP_1794535938_998.png', 'SURAT_1794535938_150.png', 38, 1, NULL, '2026-11-14', '2026-11-15', '2026-11-14', 'Buat Kegiatan', 'Disetujui', NULL, NULL, NULL, '2026-11-13 02:12:18', 'Internal');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL,
  `nama_koord` varchar(100) DEFAULT 'Budi Santoso',
  `nta_koord` varchar(50) DEFAULT 'MKP.21.012',
  `hp_humas` varchar(30) DEFAULT '087872581011',
  `hp_koord` varchar(30) DEFAULT '081234567890',
  `hp_anggota` varchar(30) DEFAULT '089876543210'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`id`, `nama_koord`, `nta_koord`, `hp_humas`, `hp_koord`, `hp_anggota`) VALUES
(1, 'asbak', 'MKP  44-315-SP', '087872581011', '081234567890', '089876543210');

-- --------------------------------------------------------

--
-- Table structure for table `peralatan`
--

CREATE TABLE `peralatan` (
  `id` int(11) NOT NULL,
  `kode_alat` varchar(20) NOT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `kategori` varchar(255) DEFAULT NULL,
  `stok_total` int(11) NOT NULL DEFAULT 0,
  `stok_tersedia` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('Baik','Perlu Perbaikan','Rusak') DEFAULT 'Baik',
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peralatan`
--

INSERT INTO `peralatan` (`id`, `kode_alat`, `nama_alat`, `gambar`, `kategori`, `stok_total`, `stok_tersedia`, `kondisi`, `keterangan`) VALUES
(21, 'BR-02', 'Bendera Makopala', '', 'Lainnya', 8, 7, 'Baik', 'Warna Kuning dan Putih'),
(22, 'BR-01', 'Bendera Budi Luhur', '', 'Lainnya', 4, 4, 'Baik', 'Beda\" warna'),
(23, 'BR-03', 'Bendera Indonesia', 'uploads/alat_1793953062_132.jpg', 'Lainnya', 9, 9, 'Baik', 'Merah Putih'),
(24, 'PD-01', 'Peding', '', 'Lainnya', 6, 6, 'Baik', 'Merah, Biru, Orange'),
(25, 'AB-01', 'Croll', 'uploads/alat_1793953573_721.jpg', 'Caving, RC/Climbing', 9, 9, 'Baik', ''),
(26, 'AB-02', 'Jummar Kanan', 'uploads/alat_1793954023_915.jpg', 'Caving, RC/Climbing', 4, 4, 'Baik', ''),
(27, 'AB-03', 'Jummar Kiri', 'uploads/alat_1793954039_566.jpg', 'Caving, RC/Climbing', 3, 3, 'Baik', ''),
(28, 'TAS-01', 'Bulsak', 'uploads/alat_1793953744_257.jpg', 'Lainnya', 2, 2, 'Baik', 'Warna Orange'),
(29, 'AB-04', 'Figur Of Eight', 'uploads/alat_1793953558_855.jpg', 'Caving, RC/Climbing', 11, 11, 'Baik', ''),
(30, 'AB-05', 'Friend', '', 'Caving, RC/Climbing', 2, 2, 'Baik', ''),
(31, 'AB-06', 'Carabiner Screw', 'uploads/alat_1793954058_579.jpg', 'Caving, RC/Climbing, Rafting/ORAD', 35, 28, 'Baik', ''),
(32, 'AB-07', 'Carabiner Non Screw', 'uploads/alat_1793954070_289.jpg', 'Caving, RC/Climbing', 23, 23, 'Baik', ''),
(34, 'AB-08', 'Pulley Fix', 'uploads/alat_1793955251_215.jpg', 'Caving, RC/Climbing', 3, 3, 'Baik', ''),
(35, 'AB-09', 'Pulley Resque', 'uploads/alat_1793955091_924.jpg', 'Caving, RC/Climbing', 2, 2, 'Baik', ''),
(36, 'AB-10', 'Protaxion', 'uploads/alat_1793955522_257.jpg', 'Caving', 1, 1, 'Baik', ''),
(38, 'TL-01', 'Webbing', 'uploads/alat_1793953649_218.jpg', 'Mountaineering, Caving, RC/Climbing, Rafting/ORAD', 42, 32, 'Baik', ''),
(39, 'TL-02', 'Chest Harnest', '', 'Caving', 4, 4, 'Baik', ''),
(40, 'TL-03', 'Sit Harness', '', 'Caving', 8, 8, 'Baik', ''),
(41, 'AB-11', 'Chock Stopper', 'uploads/alat_1793954568_765.jpg', 'RC/Climbing', 18, 18, 'Baik', ''),
(42, 'AB-12', 'Chock Hexa', 'uploads/alat_1793953908_232.jpg', 'RC/Climbing', 30, 30, 'Baik', ''),
(43, 'AB-13', 'Runer', 'uploads/alat_1793955106_225.jpg', 'Caving, RC/Climbing', 20, 20, 'Baik', ''),
(44, 'AB-14', 'MR Delta', 'uploads/alat_1793954863_441.jpg', 'RC/Climbing', 4, 4, 'Baik', ''),
(45, 'AB-15', 'MR Oval', 'uploads/alat_1793954803_439.jpg', 'Caving, RC/Climbing', 9, 9, 'Baik', ''),
(47, 'AB-16', 'HMS', '', 'Caving, RC/Climbing', 3, 3, 'Baik', ''),
(48, 'TL-04', 'Harnest RC', 'uploads/alat_1793953596_845.jpg', 'RC/Climbing', 9, 9, 'Baik', ''),
(49, 'AB-17', 'HMS Faders', 'uploads/alat_1793954311_738.jpg', '', 1, 1, 'Baik', ''),
(50, 'MKP-18', 'HMS Petzl', 'uploads/alat_1793954408_571.jpg', 'Caving', 3, 3, 'Baik', ''),
(51, 'TL-05', 'Carmantel Statis', 'uploads/alat_1793954184_988.jpg', '', 3, 3, 'Baik', ''),
(52, 'TL-06', 'Carmantel Dinamis', 'uploads/alat_1793953805_821.jpg', 'Caving, RC/Climbing', 6, 6, 'Baik', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `instansi` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tipe_user` enum('Umum','Internal') DEFAULT 'Umum',
  `nta` varchar(50) DEFAULT NULL,
  `divisi` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password`, `foto`, `no_hp`, `instansi`, `alamat`, `created_at`, `tipe_user`, `nta`, `divisi`) VALUES
(1, 'Farhan Syaakir', 'muhammadfarhansyaakir@gmail.com', '$2y$10$ExK1zuKQp5t2fTjukq.I1.MOeyBAiic2N6e/oJ02Av9KiP/GhMgem', 'user_1793554233_264.jpg', NULL, NULL, NULL, '2026-11-01 17:23:09', 'Umum', NULL, NULL),
(3, 'STACIA UMJ', 'staciaumj@gmail.com', '$2y$10$zlqr3cmMYLsfYlvYwx8l1uxg06sIxY.CIz14V0LJSzSd9K7sGuKPK', NULL, NULL, NULL, NULL, '2026-11-02 12:21:00', 'Umum', NULL, NULL),
(4, 'baja', 'baja@gmail.com', '$2y$10$dzEPhW9E9vs1DN6RK.c51uGaU1SmnDGd7AXjPhYomDnqhDE/0ouLO', NULL, NULL, NULL, NULL, '2026-11-02 13:41:41', 'Internal', 'MKP.44-632-SP', 'Mountaineering'),
(5, 'arsinta zahra', '2472501325@student.budiluhur.ac.id', '$2y$10$ddN92f0Q2RVMUf3qm2HXROfbW1qnf3/AveVJOP1Vr8iMFhDi2MbVW', NULL, NULL, NULL, NULL, '2026-11-03 10:44:01', 'Internal', 'MKP.45-645-LA', 'Mountaineering'),
(6, 'Yuga Prasetyo', 'yugaprasetyo0712@gmail.com', '$2y$10$YInxsHO7uOQqj01dAmdYye6TsDUfSl7Gy2a40qISOXLyhXVgbYRJm', NULL, NULL, NULL, NULL, '2026-11-13 02:07:56', 'Internal', 'MKP.38.038', 'Rafting/ORAD');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_alat` (`id_alat`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `peralatan`
--
ALTER TABLE `peralatan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_alat` (`kode_alat`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=119;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `peralatan`
--
ALTER TABLE `peralatan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_alat`) REFERENCES `peralatan` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
