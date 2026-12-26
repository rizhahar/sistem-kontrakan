-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 26, 2026 at 05:34 AM
-- Server version: 8.0.30
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_kontrakan`
--

-- --------------------------------------------------------

--
-- Table structure for table `alokasi_pembayaran`
--

CREATE TABLE `alokasi_pembayaran` (
  `id_alokasi` int NOT NULL,
  `id_tagihan` int DEFAULT NULL,
  `id_transaksi` int DEFAULT NULL,
  `nominal_alokasi` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alokasi_pembayaran`
--

INSERT INTO `alokasi_pembayaran` (`id_alokasi`, `id_tagihan`, `id_transaksi`, `nominal_alokasi`) VALUES
(16, 5, 16, '2200000.00'),
(27, 56, 27, '709677.42');

-- --------------------------------------------------------

--
-- Table structure for table `kontrakan`
--

CREATE TABLE `kontrakan` (
  `id_kontrakan` int NOT NULL,
  `id_user_pemilik` int DEFAULT NULL,
  `nama_unit` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskrip` text COLLATE utf8mb4_unicode_ci,
  `harga_sewa` decimal(12,2) DEFAULT NULL,
  `fasilitas` text COLLATE utf8mb4_unicode_ci,
  `status_unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kontrakan`
--

INSERT INTO `kontrakan` (`id_kontrakan`, `id_user_pemilik`, `nama_unit`, `alamat`, `deskrip`, `harga_sewa`, `fasilitas`, `status_unit`) VALUES
(1, 1, 'Kontrakan Melati Unit A1', 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang', 'Kontrakan 2 petak bersih dan nyaman dekat kawasan industri', '1500000.00', '1 Kamar Tidur, Kamar Mandi Dalam, Dapur, Parkir Motor, Token Listrik 1300W', 'tersedia'),
(2, 1, 'Kontrakan Melati Unit A2', 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang', 'Kontrakan 2 petak strategis akses jalan utama', '1500000.00', '1 Kamar Tidur, Kamar Mandi Dalam, Dapur, Parkir Motor, Token Listrik 1300W', 'tersedia'),
(3, 1, 'Kontrakan Mawar Blok B1', 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang', 'Rumah petak modern cocok untuk keluarga kecil', '2000000.00', '2 Kamar Tidur, Ruang Tamu, Dapur, Carport, Air PDAM', 'tersedia'),
(4, 1, 'Kontrakan Mawar Blok B2', 'Jl. Galuh Mas Raya No. 45, Telukjambe Timur, Karawang', 'Unit sudut dengan sirkulasi udara bagus dan halaman luas', '2200000.00', '2 Kamar Tidur, Ruang Tamu, Dapur, Carport, AC, Air PDAM', 'disewa'),
(5, 1, 'Kontrakan pak rasum A4', 'Jl Sukaluyu', 'blblblb', '2100000.00', 'Kamar tidur, ruang tamu, wc, dapur', 'tersedia'),
(6, 1, 'Kontrakan pak rasum A2', 'Jl Sukaluyu', 'blbalblb', '2200000.00', 'Kamar tidur, wc, ruang tamu, dapur', 'tersedia'),
(7, 1, 'Kontrakan pak rasum A7', 'Jl Sukaluyu', 'blblb', '2000000.00', 'Kamar tidur, wc, dapur', 'tersedia'),
(8, 1, 'Kontrakan pak rasum B1', 'Jl Sukaluyu', 'blabala', '2200000.00', 'Kamar tidur, wc, dapur, ruang tamu', 'tersedia'),
(9, 1, 'Kontrakan pak rasum C1', 'Jl Sukaluyu', 'blblblbl', '2000000.00', 'Kamar tidur, ruang tamu, wc, dapur', 'disewa'),
(10, 1, 'Kontrakan pak rasum B3', 'Jl Sukaluyu', 'Rumah petak modern cocok untuk keluarga kecil', '1800000.00', 'kamar tidur, wc,dapur', 'tersedia'),
(11, 1, 'Kontrakan pak rasum B2', 'Jl Sukaluyu', 'blblbb', '1400000.00', 'Kamar tidur, wc, dapur', 'tersedia'),
(12, 1, 'Kontrakan pak rasum B4', 'Jl Sukaluyu', 'blblblbl', '1200000.00', 'Kamar tidur, wc, dapur', 'tersedia'),
(13, 1, 'Kontrakan Maul A1', 'Gg. Kalijaya 9, Puseurjaya, Telukjambe Timur, Karawang, Jawa Barat', 'Ukuran 1x2', '5000000.00', 'Kamat tidur', 'disewa'),
(14, 1, 'Kontrakan Maul A2', 'Gg. Kalijaya 9, Puseurjaya, Telukjambe Timur, Karawang, Jawa Barat', 'Ukuran 1x2', '2000000.00', 'Kamar Tidur', 'tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int NOT NULL,
  `id_user_pemilik` int DEFAULT NULL,
  `id_user_penyewa` int DEFAULT NULL,
  `judul` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pesan` text COLLATE utf8mb4_unicode_ci,
  `keterangan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_baca` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_dibuat` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_user_pemilik`, `id_user_penyewa`, `judul`, `pesan`, `keterangan`, `status_baca`, `tanggal_dibuat`) VALUES
(2, 1, NULL, 'Tagihan Melewati Jatuh Tempo', 'Tagihan sewa bulan November untuk Unit A2 telah melewati tanggal jatuh tempo.', 'tagihan_4', 'dibaca', '2026-11-08'),
(3, 1, 5, 'Pengajuan Pengakhiran Disetujui', 'Pengajuan berhenti sewa untuk Unit B2 pada 2026-12-01 telah disetujui pemilik.', 'pengakhiran_1', 'dibaca', '2026-11-11'),
(4, 1, NULL, 'Pengajuan Sewa Ditolak', 'Pengajuan sewa untuk Unit B1 ditolak karena masih terdapat kontrak aktif.', 'pengajuan_4', 'dibaca', '2026-09-26'),
(5, 1, NULL, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan Mawar Blok B2 telah melewati jatuh tempo.', 'tagihan_5', 'dibaca', '2026-12-20'),
(6, NULL, 5, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan Mawar Blok B2 telah melewati jatuh tempo. Tidak ada denda.', 'tagihan_5', 'belum_dibaca', '2026-12-20'),
(7, NULL, 5, 'Pengajuan Sewa Ditolak', 'Pengajuan sewa untuk Unit B1 ditolak karena masih terdapat kontrak aktif.', 'pengajuan_4', 'belum_dibaca', '2026-09-26'),
(10, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan pak rasum B2.', 'pengajuan_12_diajukan', 'dibaca', '2026-12-20'),
(12, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan pak rasum B4.', 'pengajuan_13_diajukan', 'dibaca', '2026-12-20'),
(14, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan pak rasum B2.', 'transaksi_10_diajukan', 'dibaca', '2026-12-20'),
(15, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan pak rasum B4.', 'transaksi_11_diajukan', 'dibaca', '2026-12-20'),
(18, 1, NULL, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan pak rasum B4 telah melewati jatuh tempo.', 'tagihan_20', 'dibaca', '2026-12-20'),
(20, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A1.', 'pengajuan_14_diajukan', 'dibaca', '2026-12-20'),
(22, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan Maul A1.', 'transaksi_12_diajukan', 'dibaca', '2026-12-20'),
(24, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan pak rasum B4.', 'transaksi_13_diajukan', 'dibaca', '2026-12-20'),
(25, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A2.', 'pengajuan_15_diajukan', 'dibaca', '2026-12-20'),
(27, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A2.', 'pengajuan_16_diajukan', 'dibaca', '2026-12-20'),
(29, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A2.', 'pengajuan_17_diajukan', 'dibaca', '2026-12-20'),
(31, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A2.', 'pengajuan_18_diajukan', 'dibaca', '2026-12-20'),
(33, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A2.', 'pengajuan_19_diajukan', 'dibaca', '2026-12-20'),
(35, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A2.', 'pengajuan_20_diajukan', 'dibaca', '2026-12-20'),
(38, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan pak rasum B4.', 'pengajuan_21_diajukan', 'dibaca', '2026-12-20'),
(40, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan pak rasum B4.', 'transaksi_14_diajukan', 'dibaca', '2026-12-20'),
(42, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan Melati Unit A2.', 'transaksi_15_diajukan', 'dibaca', '2026-12-20'),
(44, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan Mawar Blok B2.', 'transaksi_16_diajukan', 'dibaca', '2026-12-20'),
(45, NULL, 5, 'Pembayaran berhasil diverifikasi', 'Pembayaran untuk tagihan unit Kontrakan Mawar Blok B2 telah diverifikasi.', 'transaksi_16_diterima', 'belum_dibaca', '2026-12-20'),
(46, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Maul A1.', 'pengajuan_22_diajukan', 'dibaca', '2026-12-20'),
(47, NULL, 28, 'Pengajuan sewa disetujui', 'Pengajuan sewa unit Kontrakan Maul A1 disetujui. Kontrak dan jadwal tagihan telah dibuat.', 'pengajuan_22_disetujui', 'belum_dibaca', '2026-12-20'),
(48, 1, NULL, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan Maul A1 telah melewati jatuh tempo.', 'tagihan_50', 'dibaca', '2026-12-21'),
(49, NULL, 28, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan Maul A1 telah melewati jatuh tempo. Tidak ada denda.', 'tagihan_50', 'belum_dibaca', '2026-12-21'),
(50, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan pak rasum B4.', 'pengajuan_23_diajukan', 'dibaca', '2026-12-21'),
(51, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan pak rasum C1.', 'pengajuan_24_diajukan', 'dibaca', '2026-12-21'),
(52, NULL, 30, 'Pengajuan sewa disetujui', 'Pengajuan sewa unit Kontrakan pak rasum C1 disetujui. Kontrak dan jadwal tagihan telah dibuat.', 'pengajuan_24_disetujui', 'belum_dibaca', '2026-12-21'),
(54, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan pak rasum B1.', 'pengajuan_25_diajukan', 'dibaca', '2026-12-21'),
(66, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan pak rasum C1.', 'transaksi_27_diajukan', 'dibaca', '2026-12-21'),
(67, 1, NULL, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan pak rasum C1 telah melewati jatuh tempo.', 'tagihan_56', 'dibaca', '2026-12-22'),
(68, NULL, 30, 'Tagihan Melewati Jatuh Tempo', 'Tagihan unit Kontrakan pak rasum C1 telah melewati jatuh tempo. Tidak ada denda.', 'tagihan_56', 'belum_dibaca', '2026-12-22'),
(69, 1, NULL, 'Pengajuan sewa baru', 'Ada pengajuan sewa baru untuk unit Kontrakan Mawar Blok B1.', 'pengajuan_26_diajukan', 'belum_dibaca', '2026-12-24'),
(71, 1, NULL, 'Pembayaran menunggu verifikasi', 'Penyewa mengirim bukti pembayaran untuk tagihan unit Kontrakan Mawar Blok B1.', 'transaksi_28_diajukan', 'belum_dibaca', '2026-12-24');

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_sewa`
--

CREATE TABLE `pengajuan_sewa` (
  `id_pengajuan` int NOT NULL,
  `id_user_penyewa` int DEFAULT NULL,
  `id_kontrakan` int DEFAULT NULL,
  `jenis_pengajuan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `durasi` int DEFAULT NULL,
  `status_pengajuan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alasan_penolakan` text COLLATE utf8mb4_unicode_ci,
  `tanggal_pengajuan` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengajuan_sewa`
--

INSERT INTO `pengajuan_sewa` (`id_pengajuan`, `id_user_penyewa`, `id_kontrakan`, `jenis_pengajuan`, `tanggal_mulai`, `durasi`, `status_pengajuan`, `alasan_penolakan`, `tanggal_pengajuan`) VALUES
(3, 5, 4, 'sewa_baru', '2026-09-01', 3, 'disetujui', NULL, '2026-08-26'),
(4, 5, 3, 'sewa_baru', '2026-10-01', 6, 'ditolak', 'Penyewa masih memiliki kontrak aktif di unit lain', '2026-09-25'),
(22, 28, 13, 'sewa baru', '2026-12-20', 5, 'disetujui', NULL, '2026-12-20'),
(24, 30, 9, 'sewa baru', '2026-12-21', 60, 'disetujui', NULL, '2026-12-21');

-- --------------------------------------------------------

--
-- Table structure for table `pengakhiran_sewa`
--

CREATE TABLE `pengakhiran_sewa` (
  `id_pengakhiran` int NOT NULL,
  `id_kontrak_sewa` int DEFAULT NULL,
  `tanggal_pengajuan` date DEFAULT NULL,
  `tanggal_rencana_keluar` date DEFAULT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci,
  `total_kewajiban` decimal(12,2) DEFAULT NULL,
  `status_pengakhiran` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_pemilik` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengakhiran_sewa`
--

INSERT INTO `pengakhiran_sewa` (`id_pengakhiran`, `id_kontrak_sewa`, `tanggal_pengajuan`, `tanggal_rencana_keluar`, `alasan`, `total_kewajiban`, `status_pengakhiran`, `catatan_pemilik`) VALUES
(1, 3, '2026-11-10', '2026-12-01', 'Pindah penugasan kerja ke luar kota', '0.00', 'disetujui', 'Pastikan kunci dan token listrik diserahkan saat serah terima unit');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_tunggakan`
--

CREATE TABLE `riwayat_tunggakan` (
  `id_tunggakan` int NOT NULL,
  `id_user_pemilik` int DEFAULT NULL,
  `id_tagihan` int DEFAULT NULL,
  `tanggal_tindakan` date DEFAULT NULL,
  `jenis_tindakan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_tunggakan`
--

INSERT INTO `riwayat_tunggakan` (`id_tunggakan`, `id_user_pemilik`, `id_tagihan`, `tanggal_tindakan`, `jenis_tindakan`, `catatan`) VALUES
(3, 1, 5, '2026-12-20', 'otomatis_menunggak', 'Tagihan ditandai menunggak setelah melewati jatuh tempo. Tidak ada denda.'),
(5, 1, 50, '2026-12-21', 'otomatis_menunggak', 'Tagihan ditandai menunggak setelah melewati jatuh tempo. Tidak ada denda.'),
(6, 1, 56, '2026-12-22', 'otomatis_menunggak', 'Tagihan ditandai menunggak setelah melewati jatuh tempo. Tidak ada denda.');

-- --------------------------------------------------------

--
-- Table structure for table `sewa`
--

CREATE TABLE `sewa` (
  `id_kontrak_sewa` int NOT NULL,
  `id_pengajuan` int DEFAULT NULL,
  `id_kontrakan` int DEFAULT NULL,
  `id_user_penyewa` int DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_berakhir` date DEFAULT NULL,
  `harga_sewa` decimal(12,2) DEFAULT NULL,
  `metode_tagihan_awal` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jadwal_tagihan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `status_kontrak` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sewa`
--

INSERT INTO `sewa` (`id_kontrak_sewa`, `id_pengajuan`, `id_kontrakan`, `id_user_penyewa`, `tanggal_mulai`, `tanggal_berakhir`, `harga_sewa`, `metode_tagihan_awal`, `jadwal_tagihan`, `tanggal_jatuh_tempo`, `status_kontrak`) VALUES
(3, 3, 4, 5, '2026-09-01', '2026-12-01', '2200000.00', 'bayar_di_awal', 'bulanan', '2026-11-05', 'pengajuan_berhenti'),
(20, 22, 13, 28, '2026-12-20', '2027-05-20', '5000000.00', 'bayar_di_awal', 'bulanan', '2026-12-20', 'aktif'),
(21, 24, 9, 30, '2026-12-21', '2031-12-21', '2000000.00', 'bayar_di_awal', 'bulanan', '2026-12-21', 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `tagihan`
--

CREATE TABLE `tagihan` (
  `id_tagihan` int NOT NULL,
  `id_kontrak_sewa` int DEFAULT NULL,
  `periode_mulai` date DEFAULT NULL,
  `periode_akhir` date DEFAULT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `total_tagihan` decimal(12,2) DEFAULT NULL,
  `status_tagihan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tagihan`
--

INSERT INTO `tagihan` (`id_tagihan`, `id_kontrak_sewa`, `periode_mulai`, `periode_akhir`, `tanggal_jatuh_tempo`, `total_tagihan`, `status_tagihan`) VALUES
(5, 3, '2026-11-01', '2026-11-30', '2026-11-05', '2200000.00', 'lunas'),
(50, 20, '2026-12-20', '2026-12-31', '2026-12-20', '1935483.87', 'menunggak'),
(51, 20, '2027-01-01', '2027-01-31', '2027-01-20', '5000000.00', 'belum_bayar'),
(52, 20, '2027-02-01', '2027-02-28', '2027-02-20', '5000000.00', 'belum_bayar'),
(53, 20, '2027-03-01', '2027-03-31', '2027-03-20', '5000000.00', 'belum_bayar'),
(54, 20, '2027-04-01', '2027-04-30', '2027-04-20', '5000000.00', 'belum_bayar'),
(55, 20, '2027-05-01', '2027-05-19', '2027-05-20', '3064516.13', 'belum_bayar'),
(56, 21, '2026-12-21', '2026-12-31', '2026-12-21', '709677.42', 'menunggak'),
(57, 21, '2027-01-01', '2027-01-31', '2027-01-21', '2000000.00', 'belum_bayar'),
(58, 21, '2027-02-01', '2027-02-28', '2027-02-21', '2000000.00', 'belum_bayar'),
(59, 21, '2027-03-01', '2027-03-31', '2027-03-21', '2000000.00', 'belum_bayar'),
(60, 21, '2027-04-01', '2027-04-30', '2027-04-21', '2000000.00', 'belum_bayar'),
(61, 21, '2027-05-01', '2027-05-31', '2027-05-21', '2000000.00', 'belum_bayar'),
(62, 21, '2027-06-01', '2027-06-30', '2027-06-21', '2000000.00', 'belum_bayar'),
(63, 21, '2027-07-01', '2027-07-31', '2027-07-21', '2000000.00', 'belum_bayar'),
(64, 21, '2027-08-01', '2027-08-31', '2027-08-21', '2000000.00', 'belum_bayar'),
(65, 21, '2027-09-01', '2027-09-30', '2027-09-21', '2000000.00', 'belum_bayar'),
(66, 21, '2027-10-01', '2027-10-31', '2027-10-21', '2000000.00', 'belum_bayar'),
(67, 21, '2027-11-01', '2027-11-30', '2027-11-21', '2000000.00', 'belum_bayar'),
(68, 21, '2027-12-01', '2027-12-31', '2027-12-21', '2000000.00', 'belum_bayar'),
(69, 21, '2028-01-01', '2028-01-31', '2028-01-21', '2000000.00', 'belum_bayar'),
(70, 21, '2028-02-01', '2028-02-29', '2028-02-21', '2000000.00', 'belum_bayar'),
(71, 21, '2028-03-01', '2028-03-31', '2028-03-21', '2000000.00', 'belum_bayar'),
(72, 21, '2028-04-01', '2028-04-30', '2028-04-21', '2000000.00', 'belum_bayar'),
(73, 21, '2028-05-01', '2028-05-31', '2028-05-21', '2000000.00', 'belum_bayar'),
(74, 21, '2028-06-01', '2028-06-30', '2028-06-21', '2000000.00', 'belum_bayar'),
(75, 21, '2028-07-01', '2028-07-31', '2028-07-21', '2000000.00', 'belum_bayar'),
(76, 21, '2028-08-01', '2028-08-31', '2028-08-21', '2000000.00', 'belum_bayar'),
(77, 21, '2028-09-01', '2028-09-30', '2028-09-21', '2000000.00', 'belum_bayar'),
(78, 21, '2028-10-01', '2028-10-31', '2028-10-21', '2000000.00', 'belum_bayar'),
(79, 21, '2028-11-01', '2028-11-30', '2028-11-21', '2000000.00', 'belum_bayar'),
(80, 21, '2028-12-01', '2028-12-31', '2028-12-21', '2000000.00', 'belum_bayar'),
(81, 21, '2029-01-01', '2029-01-31', '2029-01-21', '2000000.00', 'belum_bayar'),
(82, 21, '2029-02-01', '2029-02-28', '2029-02-21', '2000000.00', 'belum_bayar'),
(83, 21, '2029-03-01', '2029-03-31', '2029-03-21', '2000000.00', 'belum_bayar'),
(84, 21, '2029-04-01', '2029-04-30', '2029-04-21', '2000000.00', 'belum_bayar'),
(85, 21, '2029-05-01', '2029-05-31', '2029-05-21', '2000000.00', 'belum_bayar'),
(86, 21, '2029-06-01', '2029-06-30', '2029-06-21', '2000000.00', 'belum_bayar'),
(87, 21, '2029-07-01', '2029-07-31', '2029-07-21', '2000000.00', 'belum_bayar'),
(88, 21, '2029-08-01', '2029-08-31', '2029-08-21', '2000000.00', 'belum_bayar'),
(89, 21, '2029-09-01', '2029-09-30', '2029-09-21', '2000000.00', 'belum_bayar'),
(90, 21, '2029-10-01', '2029-10-31', '2029-10-21', '2000000.00', 'belum_bayar'),
(91, 21, '2029-11-01', '2029-11-30', '2029-11-21', '2000000.00', 'belum_bayar'),
(92, 21, '2029-12-01', '2029-12-31', '2029-12-21', '2000000.00', 'belum_bayar'),
(93, 21, '2030-01-01', '2030-01-31', '2030-01-21', '2000000.00', 'belum_bayar'),
(94, 21, '2030-02-01', '2030-02-28', '2030-02-21', '2000000.00', 'belum_bayar'),
(95, 21, '2030-03-01', '2030-03-31', '2030-03-21', '2000000.00', 'belum_bayar'),
(96, 21, '2030-04-01', '2030-04-30', '2030-04-21', '2000000.00', 'belum_bayar'),
(97, 21, '2030-05-01', '2030-05-31', '2030-05-21', '2000000.00', 'belum_bayar'),
(98, 21, '2030-06-01', '2030-06-30', '2030-06-21', '2000000.00', 'belum_bayar'),
(99, 21, '2030-07-01', '2030-07-31', '2030-07-21', '2000000.00', 'belum_bayar'),
(100, 21, '2030-08-01', '2030-08-31', '2030-08-21', '2000000.00', 'belum_bayar'),
(101, 21, '2030-09-01', '2030-09-30', '2030-09-21', '2000000.00', 'belum_bayar'),
(102, 21, '2030-10-01', '2030-10-31', '2030-10-21', '2000000.00', 'belum_bayar'),
(103, 21, '2030-11-01', '2030-11-30', '2030-11-21', '2000000.00', 'belum_bayar'),
(104, 21, '2030-12-01', '2030-12-31', '2030-12-21', '2000000.00', 'belum_bayar'),
(105, 21, '2031-01-01', '2031-01-31', '2031-01-21', '2000000.00', 'belum_bayar'),
(106, 21, '2031-02-01', '2031-02-28', '2031-02-21', '2000000.00', 'belum_bayar'),
(107, 21, '2031-03-01', '2031-03-31', '2031-03-21', '2000000.00', 'belum_bayar'),
(108, 21, '2031-04-01', '2031-04-30', '2031-04-21', '2000000.00', 'belum_bayar'),
(109, 21, '2031-05-01', '2031-05-31', '2031-05-21', '2000000.00', 'belum_bayar'),
(110, 21, '2031-06-01', '2031-06-30', '2031-06-21', '2000000.00', 'belum_bayar'),
(111, 21, '2031-07-01', '2031-07-31', '2031-07-21', '2000000.00', 'belum_bayar'),
(112, 21, '2031-08-01', '2031-08-31', '2031-08-21', '2000000.00', 'belum_bayar'),
(113, 21, '2031-09-01', '2031-09-30', '2031-09-21', '2000000.00', 'belum_bayar'),
(114, 21, '2031-10-01', '2031-10-31', '2031-10-21', '2000000.00', 'belum_bayar'),
(115, 21, '2031-11-01', '2031-11-30', '2031-11-21', '2000000.00', 'belum_bayar'),
(116, 21, '2031-12-01', '2031-12-20', '2031-12-21', '1290322.58', 'belum_bayar');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int NOT NULL,
  `id_user_penyewa` int DEFAULT NULL,
  `id_user_pemilik` int DEFAULT NULL,
  `tanggal_bayar` date DEFAULT NULL,
  `nominal` decimal(12,2) DEFAULT NULL,
  `metode_pembayaran` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bukti_pembayaran` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_transaksi` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_user_penyewa`, `id_user_pemilik`, `tanggal_bayar`, `nominal`, `metode_pembayaran`, `bukti_pembayaran`, `status_transaksi`) VALUES
(16, 5, 1, '2026-12-20', '2200000.00', 'qris', 'storage/payment-proofs/e9f10d8a8e41265132072ae5d8a87b62.png', 'terverifikasi'),
(27, 30, 1, '2026-12-21', '709677.42', 'qris', 'storage/payment-proofs/4a3eb14851c3fd236ffe277316e27f25.jpg', 'menunggu_verifikasi');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pw` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('pemilik','penyewa') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_expired` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `no_hp`, `pw`, `role`, `reset_token`, `reset_expired`) VALUES
(1, 'rizha', 'zha.pemilik@gmail.com', '081234567801', '$2y$10$T/sgKeWN0UpCELKwbGqVtefmHib1dkBmqvza9CoT/zJe2ifEQbxo2', 'pemilik', NULL, NULL),
(5, 'Rizky Ramadhan', 'rizky.penyewa@gmail.com', '085611223303', '$2y$10$Hh8B/myuAVctIVYHb3aaJ.liV/4oHoMLB8K2BcDb74Sz1cCDwBxaS', 'penyewa', NULL, NULL),
(28, 'ade', 'ahmadsyafruddin987@gmail.com', '0895320318298', '$2y$10$k8mzj5.i/1oipfLaAgkBOe8taYaX4WgDZM8lB9kFE12e2wJzFelfG', 'penyewa', NULL, NULL),
(30, 'cecep', 'cecep@gmail.com', '08754215880', '$2y$10$FcxcZ9NgKV5IMkLVDnpDIeJIQYSGhI6.FF8W9YqXVG7f16k675Xy2', 'penyewa', NULL, NULL),
(32, 'Lukman Nul Hakim', 'lukman@gmail.com', '087722992341', '$2y$10$tiMcJxE./w044I5VgUA/R.3dJWFNhxqv1n9KkBrMTVrkO9D9K9CMS', 'penyewa', NULL, NULL),
(33, 'Udin', 'udin44@gmail.com', '089577883344', '$2y$10$M.t137p364Zvb5wnOjFFMumUhqOLoyt2JR.znh.U.AaKcUAaU7t1.', 'penyewa', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alokasi_pembayaran`
--
ALTER TABLE `alokasi_pembayaran`
  ADD PRIMARY KEY (`id_alokasi`),
  ADD KEY `fk_alokasi_tagihan` (`id_tagihan`),
  ADD KEY `fk_alokasi_transaksi` (`id_transaksi`);

--
-- Indexes for table `kontrakan`
--
ALTER TABLE `kontrakan`
  ADD PRIMARY KEY (`id_kontrakan`),
  ADD KEY `fk_kontrakan_pemilik` (`id_user_pemilik`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `fk_notifikasi_pemilik` (`id_user_pemilik`),
  ADD KEY `fk_notifikasi_penyewa` (`id_user_penyewa`);

--
-- Indexes for table `pengajuan_sewa`
--
ALTER TABLE `pengajuan_sewa`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD KEY `fk_pengajuan_penyewa` (`id_user_penyewa`),
  ADD KEY `fk_pengajuan_kontrakan` (`id_kontrakan`);

--
-- Indexes for table `pengakhiran_sewa`
--
ALTER TABLE `pengakhiran_sewa`
  ADD PRIMARY KEY (`id_pengakhiran`),
  ADD KEY `fk_pengakhiran_kontrak` (`id_kontrak_sewa`);

--
-- Indexes for table `riwayat_tunggakan`
--
ALTER TABLE `riwayat_tunggakan`
  ADD PRIMARY KEY (`id_tunggakan`),
  ADD KEY `fk_tunggakan_pemilik` (`id_user_pemilik`),
  ADD KEY `fk_tunggakan_tagihan` (`id_tagihan`);

--
-- Indexes for table `sewa`
--
ALTER TABLE `sewa`
  ADD PRIMARY KEY (`id_kontrak_sewa`),
  ADD KEY `fk_kontrak_pengajuan` (`id_pengajuan`),
  ADD KEY `fk_kontrak_kontrakan` (`id_kontrakan`),
  ADD KEY `fk_kontrak_penyewa` (`id_user_penyewa`);

--
-- Indexes for table `tagihan`
--
ALTER TABLE `tagihan`
  ADD PRIMARY KEY (`id_tagihan`),
  ADD KEY `fk_tagihan_kontrak` (`id_kontrak_sewa`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `fk_transaksi_penyewa` (`id_user_penyewa`),
  ADD KEY `fk_transaksi_pemilik` (`id_user_pemilik`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alokasi_pembayaran`
--
ALTER TABLE `alokasi_pembayaran`
  MODIFY `id_alokasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `kontrakan`
--
ALTER TABLE `kontrakan`
  MODIFY `id_kontrakan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `pengajuan_sewa`
--
ALTER TABLE `pengajuan_sewa`
  MODIFY `id_pengajuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `pengakhiran_sewa`
--
ALTER TABLE `pengakhiran_sewa`
  MODIFY `id_pengakhiran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `riwayat_tunggakan`
--
ALTER TABLE `riwayat_tunggakan`
  MODIFY `id_tunggakan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sewa`
--
ALTER TABLE `sewa`
  MODIFY `id_kontrak_sewa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `tagihan`
--
ALTER TABLE `tagihan`
  MODIFY `id_tagihan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alokasi_pembayaran`
--
ALTER TABLE `alokasi_pembayaran`
  ADD CONSTRAINT `fk_alokasi_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_alokasi_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kontrakan`
--
ALTER TABLE `kontrakan`
  ADD CONSTRAINT `fk_kontrakan_pemilik` FOREIGN KEY (`id_user_pemilik`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_pemilik` FOREIGN KEY (`id_user_pemilik`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifikasi_penyewa` FOREIGN KEY (`id_user_penyewa`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengajuan_sewa`
--
ALTER TABLE `pengajuan_sewa`
  ADD CONSTRAINT `fk_pengajuan_kontrakan` FOREIGN KEY (`id_kontrakan`) REFERENCES `kontrakan` (`id_kontrakan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengajuan_penyewa` FOREIGN KEY (`id_user_penyewa`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengakhiran_sewa`
--
ALTER TABLE `pengakhiran_sewa`
  ADD CONSTRAINT `fk_pengakhiran_kontrak` FOREIGN KEY (`id_kontrak_sewa`) REFERENCES `sewa` (`id_kontrak_sewa`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_tunggakan`
--
ALTER TABLE `riwayat_tunggakan`
  ADD CONSTRAINT `fk_tunggakan_pemilik` FOREIGN KEY (`id_user_pemilik`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tunggakan_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sewa`
--
ALTER TABLE `sewa`
  ADD CONSTRAINT `fk_kontrak_kontrakan` FOREIGN KEY (`id_kontrakan`) REFERENCES `kontrakan` (`id_kontrakan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kontrak_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_sewa` (`id_pengajuan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kontrak_penyewa` FOREIGN KEY (`id_user_penyewa`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tagihan`
--
ALTER TABLE `tagihan`
  ADD CONSTRAINT `fk_tagihan_kontrak` FOREIGN KEY (`id_kontrak_sewa`) REFERENCES `sewa` (`id_kontrak_sewa`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_pemilik` FOREIGN KEY (`id_user_pemilik`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_penyewa` FOREIGN KEY (`id_user_penyewa`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
