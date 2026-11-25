-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 20 Jun 2026 pada 05.29
-- Versi server: 10.4.21-MariaDB
-- Versi PHP: 7.3.31

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_mobilku`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `cicilan_kredit`
--

CREATE TABLE `cicilan_kredit` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `cicilan_ke` int(11) NOT NULL,
  `jumlah_cicilan` decimal(15,0) NOT NULL,
  `sisa_pokok` decimal(15,0) NOT NULL,
  `status` enum('belum_bayar','lunas','terlambat') DEFAULT 'belum_bayar',
  `tgl_jatuh_tempo` date NOT NULL,
  `tgl_dibayar` datetime DEFAULT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_checklist_penjualan`
--

CREATE TABLE `detail_checklist_penjualan` (
  `id` int(11) NOT NULL,
  `penjualan_mobil_id` int(11) NOT NULL,
  `kerusakan_id` int(11) NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `detail_checklist_penjualan`
--

INSERT INTO `detail_checklist_penjualan` (`id`, `penjualan_mobil_id`, `kerusakan_id`, `catatan`, `created_at`) VALUES
(16, 140, 1, NULL, '2026-06-20 02:02:33'),
(17, 142, 1, NULL, '2026-06-20 03:21:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kurir`
--

CREATE TABLE `kurir` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `kendaraan` varchar(50) DEFAULT 'Motor',
  `plat_nomor` varchar(20) DEFAULT NULL,
  `status` enum('aktif','offline','sedang_antar') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `kurir`
--

INSERT INTO `kurir` (`id`, `user_id`, `nama_lengkap`, `no_telepon`, `alamat`, `kendaraan`, `plat_nomor`, `status`, `created_at`) VALUES
(3, 12, 'Budi Kurir', '08123456789', NULL, 'Motor', 'B 1234 ABC', 'aktif', '2026-06-08 13:11:34');

-- --------------------------------------------------------

--
-- Struktur dari tabel `master_kerusakan`
--

CREATE TABLE `master_kerusakan` (
  `id` int(11) NOT NULL,
  `kode_kerusakan` varchar(20) NOT NULL,
  `nama_kerusakan` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `pengurangan_harga` decimal(15,0) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `master_kerusakan`
--

INSERT INTO `master_kerusakan` (`id`, `kode_kerusakan`, `nama_kerusakan`, `kategori`, `pengurangan_harga`, `created_at`) VALUES
(1, 'LCT-001', 'Lecet / Goresan pada cat', 'Eksterior', '500000', '2026-06-02 08:34:58'),
(2, 'PEN-001', 'Penyok pada body', 'Eksterior', '1000000', '2026-06-02 08:34:58'),
(3, 'GAR-001', 'Goresan dalam (tembus cat)', 'Eksterior', '750000', '2026-06-02 08:34:58'),
(4, 'KAC-001', 'Kerusakan pada kaca', 'Eksterior', '1500000', '2026-06-02 08:34:58'),
(5, 'LMP-001', 'Kerusakan pada lampu', 'Eksterior', '1000000', '2026-06-02 08:34:58'),
(6, 'INT-001', 'Kerusakan interior (jok, dashboard)', 'Interior', '1000000', '2026-06-02 08:34:58'),
(7, 'MES-001', 'Kerusakan mesin ringan', 'Mesin', '3000000', '2026-06-02 08:34:58'),
(8, 'MES-002', 'Kerusakan mesin berat', 'Mesin', '7000000', '2026-06-02 08:34:58'),
(9, 'BAN-001', 'Kerusakan ban / velg', 'Ban', '1500000', '2026-06-02 08:34:58'),
(10, 'ELE-001', 'Kerusakan elektrikal', 'Elektrik', '1500000', '2026-06-02 08:34:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mobil`
--

CREATE TABLE `mobil` (
  `id` int(11) NOT NULL,
  `penjual_id` int(11) NOT NULL,
  `merek` varchar(50) NOT NULL,
  `model` varchar(100) NOT NULL,
  `tahun` int(11) NOT NULL,
  `warna` varchar(30) DEFAULT NULL,
  `transmisi` enum('manual','otomatis') DEFAULT 'manual',
  `harga` decimal(15,0) NOT NULL,
  `stok` int(11) DEFAULT 1,
  `deskripsi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('tersedia','dipesan','terjual') DEFAULT 'tersedia',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `mobil`
--

INSERT INTO `mobil` (`id`, `penjual_id`, `merek`, `model`, `tahun`, `warna`, `transmisi`, `harga`, `stok`, `deskripsi`, `foto`, `status`, `created_at`) VALUES
(18, 2, 'Toyota', '86', 2020, 'Putih', 'manual', '1203000000', 2, '', '1780696314_7910.avif', 'dipesan', '2026-06-05 21:52:26'),
(20, 2, 'Daihatsu', 'sigra', 2025, 'Hitam', 'manual', '153000000', 3, '', '1781736810_4532.webp', NULL, '2026-06-17 22:53:57'),
(22, 2, 'Toyota', '86', 2021, 'Putih', 'manual', '100003000000', 0, '', '1781914597_4172.avif', 'dipesan', '2026-06-20 00:17:16'),
(25, 2, 'Toyota', '86', 2024, 'Hitam', 'manual', '100003000000', 0, '', '1781920925_4253.avif', 'dipesan', '2026-06-20 02:02:38'),
(26, 2, 'Toyota', '86', 2020, 'Putih', 'manual', '9003000000', 1, '', '1781925608_1272.avif', 'tersedia', '2026-06-20 03:21:26');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_dibaca` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `pesan`, `link`, `is_dibaca`, `created_at`, `is_read`) VALUES
(1, 2, '✅ Selamat Datang!', 'Selamat datang di MobilKu. Yuk cari mobil impian Anda!', 'dashboard.php', 1, '2026-06-03 12:38:47', 1),
(2, 2, '✅ Selamat Datang!', 'Selamat datang di MobilKu. Yuk cari mobil impian Anda!', 'dashboard.php', 1, '2026-06-03 12:48:56', 1),
(3, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:25:34', 0),
(4, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:27:52', 0),
(5, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:27:56', 0),
(6, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 900.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:29:03', 0),
(7, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 900.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:29:53', 0),
(8, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 900.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:41:38', 0),
(9, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 13:47:25', 0),
(10, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 14:03:22', 0),
(11, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 14:07:28', 0),
(12, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-03 14:09:18', 0),
(13, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-07 08:09:26', 0),
(14, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota alphard - Rp 900.000.000', '../admin/penjualan.php', 0, '2026-06-07 08:15:36', 0),
(15, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-07 08:23:54', 0),
(16, 1, '🆕 Penawaran Jual Mobil Baru', 'Daihatsu sigra - Rp 150.000.000', '../admin/penjualan.php', 0, '2026-06-07 08:30:57', 0),
(17, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-07 12:19:29', 0),
(18, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-07 23:31:58', 0),
(19, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-08 01:28:21', 0),
(20, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic type R - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-08 02:23:26', 0),
(21, 1, '🆕 Penawaran Jual Mobil Baru', 'Daihatsu sigra - Rp 150.000.000', '../admin/penjualan.php', 0, '2026-06-08 03:09:28', 0),
(22, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260608-6806 sebesar Rp 45.900.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-08 05:49:53', 1),
(23, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260608-6806 sebesar Rp 45.900.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-08 05:49:53', 0),
(24, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-08 11:31:04', 0),
(25, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-08 12:04:01', 0),
(26, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260608-5579 sebesar Rp 1.203.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-08 12:07:28', 1),
(27, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260608-5579 sebesar Rp 1.203.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-08 12:07:28', 0),
(28, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda Civic  - Rp 1.000.000.000', '../admin/penjualan.php', 0, '2026-06-08 12:28:09', 0),
(29, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260608-5579 sebesar Rp 1.203.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-08 12:38:29', 1),
(30, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260608-5579 sebesar Rp 1.203.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-08 12:38:29', 0),
(31, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260608-9696 sebesar Rp 1.003.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-08 13:53:01', 1),
(32, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260608-9696 sebesar Rp 1.003.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-08 13:53:01', 0),
(33, 2, '✅ Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20260608-9696 telah dikonfirmasi.', '../user/pesanan_saya.php', 0, '2026-06-08 13:55:06', 1),
(34, 1, '🆕 Penawaran Jual Mobil Baru', 'BMW M3 - Rp 2.500.000.000', '../admin/penjualan.php', 0, '2026-06-08 14:19:57', 0),
(35, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260608-8788 sebesar Rp 750.900.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-08 14:29:06', 1),
(36, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260608-8788 sebesar Rp 750.900.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-08 14:29:06', 0),
(37, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260608-6806 sebesar Rp 153.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-08 16:36:25', 1),
(38, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260608-6806 sebesar Rp 153.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-08 16:36:25', 0),
(39, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-08 19:47:38', 0),
(40, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-22 21:21:16', 0),
(41, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-05 21:51:54', 0),
(42, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 1.200.000.000', '../admin/penjualan.php', 0, '2026-06-08 22:12:23', 0),
(43, 1, '🆕 Penawaran Jual Mobil Baru', 'Daihatsu sigra - Rp 150.000.000', '../admin/penjualan.php', 0, '2026-06-17 22:53:30', 0),
(44, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-7637 sebesar Rp 45.900.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-19 23:29:10', 0),
(45, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-7637 sebesar Rp 45.900.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-19 23:29:10', 0),
(46, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-7637 sebesar Rp 153.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-19 23:29:40', 0),
(47, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-7637 sebesar Rp 153.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-19 23:29:40', 0),
(48, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-7637 sebesar Rp 45.900.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-19 23:33:27', 0),
(49, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-7637 sebesar Rp 45.900.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-19 23:33:27', 0),
(50, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-7637 sebesar Rp 153.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-19 23:34:05', 0),
(51, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-7637 sebesar Rp 153.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-19 23:34:05', 0),
(52, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-9891 sebesar Rp 153.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-19 23:54:59', 0),
(53, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-9891 sebesar Rp 153.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-19 23:54:59', 0),
(54, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-9891 sebesar Rp 153.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-19 23:58:17', 0),
(55, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-9891 sebesar Rp 153.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-19 23:58:17', 0),
(56, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-9891 sebesar Rp 153.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-20 00:00:06', 0),
(57, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-9891 sebesar Rp 153.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-20 00:00:06', 0),
(58, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 100.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 00:06:01', 0),
(59, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-6740 sebesar Rp 100.003.000.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-20 00:09:27', 0),
(60, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-6740 sebesar Rp 100.003.000.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-20 00:09:27', 0),
(61, 2, '💰 Pembayaran Dikirim', 'Pembayaran untuk pesanan PS-20260620-4445 sebesar Rp 45.900.000 berhasil dikirim. Menunggu konfirmasi admin.', 'pesanan_saya.php', 0, '2026-06-20 00:10:05', 0),
(62, 1, '🆕 Pembayaran Baru', 'Pembayaran dari Andi untuk pesanan PS-20260620-4445 sebesar Rp 45.900.000 menunggu konfirmasi.', '../admin/pembayaran.php', 0, '2026-06-20 00:10:05', 0),
(63, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 100.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 00:16:37', 0),
(64, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 100.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 01:31:03', 0),
(65, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 100.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 01:47:44', 0),
(66, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 100.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 02:02:05', 0),
(67, 1, '🆕 Penawaran Jual Mobil Baru', 'Honda civiv type r - Rp 120.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 02:54:53', 0),
(68, 2, '✅ Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20260620-7960 telah dikonfirmasi. Pesanan Anda akan segera diproses pengiriman.', '../user/pesanan_saya.php', 0, '2026-06-20 02:56:22', 0),
(69, 2, '✅ Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20260620-7960 telah dikonfirmasi. Pesanan Anda akan segera diproses pengiriman.', '../user/pesanan_saya.php', 0, '2026-06-20 02:59:40', 0),
(70, 2, '✅ Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20260620-7960 telah dikonfirmasi. Pesanan Anda akan segera diproses pengiriman.', '../user/pesanan_saya.php', 0, '2026-06-20 03:00:40', 0),
(71, 1, '📦 Pesanan Siap Dikirim', 'Pesanan PS-20260620-7960 sudah siap untuk ditugaskan ke kurir.', '../admin/pengiriman.php', 0, '2026-06-20 03:00:40', 0),
(72, 2, '✅ Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20260620-7960 telah dikonfirmasi. Pesanan Anda sedang diproses.', '../user/pesanan_saya.php', 0, '2026-06-20 03:02:05', 0),
(73, 1, '🆕 Penawaran Jual Mobil Baru', 'Toyota 86 - Rp 9.000.000.000', '../admin/penjualan.php', 0, '2026-06-20 03:20:09', 0);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `kode_pembayaran` varchar(50) NOT NULL,
  `metode_pembayaran` varchar(50) NOT NULL,
  `jumlah_bayar` decimal(15,0) NOT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `foto_ktp` varchar(255) DEFAULT NULL,
  `bank` varchar(50) NOT NULL DEFAULT 'NULL',
  `catatan` text DEFAULT NULL,
  `status` enum('menunggu','dikonfirmasi','ditolak') DEFAULT 'menunggu',
  `tanggal_bayar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `pesanan_id`, `kode_pembayaran`, `metode_pembayaran`, `jumlah_bayar`, `bukti_transfer`, `foto_ktp`, `bank`, `catatan`, `status`, `tanggal_bayar`) VALUES
(54, 31, 'BY-20260620-9347', 'transfer', '500000', 'bukti_1781920999_7546.avif', NULL, 'NULL', '', 'dikonfirmasi', '2026-06-20 02:03:19'),
(55, 31, 'INV-20260620-6A35F4FB97CFF', 'Tunai di Kantor', '100003000000', 'cash.jpg', NULL, 'NULL', NULL, 'dikonfirmasi', '2026-06-20 02:03:39'),
(56, 32, 'BY-20260620-5099', 'transfer', '500000', 'bukti_1781925251_1416.webp', NULL, 'NULL', 'cecep', 'menunggu', '2026-06-20 03:14:11'),
(57, 32, 'INV-20260620-6A3605AD7EACB', 'Tunai di Kantor', '100003000000', 'cash.jpg', NULL, 'NULL', NULL, '', '2026-06-20 03:14:53');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengiriman`
--

CREATE TABLE `pengiriman` (
  `id` int(11) NOT NULL,
  `kode_pengiriman` varchar(50) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `kurir_id` int(11) DEFAULT NULL,
  `alamat_pengiriman` text NOT NULL,
  `latitude_penerima` decimal(10,8) DEFAULT NULL,
  `longitude_penerima` decimal(11,8) DEFAULT NULL,
  `status` enum('menunggu','diproses','dalam_perjalanan','sampai_tujuan','selesai','batal') DEFAULT 'menunggu',
  `bukti_foto` varchar(255) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `estimasi_sampai` datetime DEFAULT NULL,
  `tgl_ambil` datetime DEFAULT NULL,
  `tgl_sampai` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `pengiriman`
--

INSERT INTO `pengiriman` (`id`, `kode_pengiriman`, `pesanan_id`, `kurir_id`, `alamat_pengiriman`, `latitude_penerima`, `longitude_penerima`, `status`, `bukti_foto`, `catatan`, `estimasi_sampai`, `tgl_ambil`, `tgl_sampai`, `created_at`) VALUES
(2, 'PG-20260620-3774', 31, 1, 'rajeg city', NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, '2026-06-20 03:00:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `penjualan_mobil`
--

CREATE TABLE `penjualan_mobil` (
  `id` int(11) NOT NULL,
  `kode_transaksi` varchar(50) NOT NULL,
  `merek` varchar(50) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `tahun` int(11) DEFAULT NULL,
  `warna` varchar(30) DEFAULT NULL,
  `transmisi` varchar(20) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `mobil_id` int(11) DEFAULT NULL,
  `pembeli_id` int(11) DEFAULT NULL,
  `penjual_id` int(11) NOT NULL,
  `total_harga` decimal(15,0) NOT NULL,
  `harga_deal_penjual` decimal(15,0) DEFAULT NULL,
  `status` enum('pending','selesai','dibatalkan') DEFAULT 'pending',
  `tanggal_transaksi` timestamp NOT NULL DEFAULT current_timestamp(),
  `foto` varchar(255) DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `metode_pembayaran_penjual` varchar(50) DEFAULT NULL,
  `bank_tujuan_penjual` varchar(50) DEFAULT NULL,
  `no_rekening_penjual` varchar(100) DEFAULT NULL,
  `status_pembayaran_penjual` enum('belum','dibayar') DEFAULT 'belum',
  `tgl_pembayaran_penjual` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `penjualan_mobil`
--

INSERT INTO `penjualan_mobil` (`id`, `kode_transaksi`, `merek`, `model`, `tahun`, `warna`, `transmisi`, `deskripsi`, `mobil_id`, `pembeli_id`, `penjual_id`, `total_harga`, `harga_deal_penjual`, `status`, `tanggal_transaksi`, `foto`, `catatan_admin`, `metode_pembayaran_penjual`, `bank_tujuan_penjual`, `no_rekening_penjual`, `status_pembayaran_penjual`, `tgl_pembayaran_penjual`) VALUES
(140, 'PW-20260620-5783', 'Toyota', '86', 2024, 'Hitam', 'manual', '', 25, NULL, 2, '100003000000', '99999500000', 'selesai', '2026-06-20 02:02:05', '1781920925_4253.avif', NULL, 'Cash / Tunai', '', '', 'belum', NULL),
(141, 'PW-20260620-6254', 'Honda', 'civiv type r', 2020, 'Merah', 'manual', '', NULL, NULL, 2, '120000000000', NULL, 'pending', '2026-06-20 02:54:53', '1781924093_1075.webp', NULL, NULL, NULL, NULL, 'belum', NULL),
(142, 'PW-20260620-3395', 'Toyota', '86', 2020, 'Putih', 'manual', '', 26, NULL, 2, '9003000000', '8999500000', 'selesai', '2026-06-20 03:20:08', '1781925608_1272.avif', NULL, 'Transfer BCA', 'BCA', '123534', 'dibayar', '2026-06-20 10:23:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id` int(11) NOT NULL,
  `kode_pesanan` varchar(50) NOT NULL,
  `pembeli_id` int(11) NOT NULL,
  `mobil_id` int(11) NOT NULL,
  `total_harga` decimal(15,0) NOT NULL,
  `booking_fee` decimal(15,0) DEFAULT 500000,
  `status` enum('diproses','dikonfirmasi','ditolak','selesai','hangus') DEFAULT 'diproses',
  `catatan` text DEFAULT NULL,
  `alamat_pengiriman` text DEFAULT NULL,
  `no_resi` varchar(50) DEFAULT NULL,
  `tanggal_pesanan` timestamp NOT NULL DEFAULT current_timestamp(),
  `jenis_pembayaran` enum('lunas','kredit') DEFAULT 'lunas',
  `tenor` int(11) DEFAULT 0,
  `refund_status` enum('none','pending','approved','rejected') DEFAULT 'none',
  `alasan_refund` text DEFAULT NULL,
  `no_rekening_refund` varchar(100) DEFAULT NULL,
  `tanggal_refund` datetime DEFAULT NULL,
  `alasan_refund_ditolak` text DEFAULT NULL,
  `dp_dibayar` decimal(15,0) DEFAULT 0,
  `sisa_tagihan` decimal(15,0) DEFAULT 0,
  `bunga_persen` decimal(5,2) DEFAULT 8.00,
  `cicilan_per_bulan` decimal(15,0) DEFAULT 0,
  `status_konfirmasi` enum('pending','dikonfirmasi','ditolak') DEFAULT 'pending',
  `tanggal_konfirmasi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id`, `kode_pesanan`, `pembeli_id`, `mobil_id`, `total_harga`, `booking_fee`, `status`, `catatan`, `alamat_pengiriman`, `no_resi`, `tanggal_pesanan`, `jenis_pembayaran`, `tenor`, `refund_status`, `alasan_refund`, `no_rekening_refund`, `tanggal_refund`, `alasan_refund_ditolak`, `dp_dibayar`, `sisa_tagihan`, `bunga_persen`, `cicilan_per_bulan`, `status_konfirmasi`, `tanggal_konfirmasi`) VALUES
(31, 'PS-20260620-7960', 2, 25, '100003000000', '500000', 'selesai', '', NULL, NULL, '2026-06-20 02:03:19', 'lunas', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', 'pending', NULL),
(32, 'PS-20260620-2690', 2, 22, '100003000000', '500000', 'dikonfirmasi', 'rajeg', NULL, NULL, '2026-06-20 03:14:11', 'lunas', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', 'pending', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `rating`
--

CREATE TABLE `rating` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `pembeli_id` int(11) NOT NULL,
  `penjual_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `komentar` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struktur dari tabel `refund`
--

CREATE TABLE `refund` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `alasan_refund` text NOT NULL,
  `no_rekening` varchar(100) DEFAULT NULL,
  `status` enum('pending','diterima','ditolak') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tracking_pengiriman`
--

CREATE TABLE `tracking_pengiriman` (
  `id` int(11) NOT NULL,
  `pengiriman_id` int(11) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `kode_transaksi` varchar(50) NOT NULL,
  `total_harga` decimal(15,0) NOT NULL,
  `status` enum('pending','sukses','gagal') DEFAULT 'pending',
  `tanggal_transaksi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_telp` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `role` enum('admin','user','kurir') DEFAULT 'user',
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status_kurir` enum('online','offline','sedang_antar') DEFAULT 'offline',
  `no_kendaraan` varchar(50) DEFAULT NULL,
  `jenis_kendaraan` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `no_telp`, `alamat`, `role`, `foto`, `created_at`, `latitude`, `longitude`, `status_kurir`, `no_kendaraan`, `jenis_kendaraan`) VALUES
(1, 'Admin', 'admin@car.com', '0192023a7bbd73250516f069df18b500', NULL, NULL, 'admin', NULL, '2026-06-02 04:40:13', NULL, NULL, 'offline', NULL, NULL),
(2, 'Andi', 'andi@gmail.com', '482c811da5d5b4bc6d497ffa98491e38', '', 'rajeg city', 'user', NULL, '2026-06-02 04:40:13', NULL, NULL, 'offline', NULL, NULL),
(3, 'Budi', 'budi@gmail.com', '482c811da5d5b4bc6d497ffa98491e38', NULL, NULL, 'user', NULL, '2026-06-02 04:40:13', NULL, NULL, 'offline', NULL, NULL),
(12, 'Kurir MobilKu', 'kurir@mobilku.com', 'e10adc3949ba59abbe56e057f20f883e', '08123456789', NULL, 'kurir', NULL, '2026-06-08 13:11:34', NULL, NULL, 'offline', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `cicilan_kredit`
--
ALTER TABLE `cicilan_kredit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`);

--
-- Indeks untuk tabel `detail_checklist_penjualan`
--
ALTER TABLE `detail_checklist_penjualan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penjualan_mobil_id` (`penjualan_mobil_id`),
  ADD KEY `kerusakan_id` (`kerusakan_id`);

--
-- Indeks untuk tabel `kurir`
--
ALTER TABLE `kurir`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `master_kerusakan`
--
ALTER TABLE `master_kerusakan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_kerusakan` (`kode_kerusakan`);

--
-- Indeks untuk tabel `mobil`
--
ALTER TABLE `mobil`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penjual_id` (`penjual_id`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_pembayaran` (`kode_pembayaran`),
  ADD KEY `pesanan_id` (`pesanan_id`);

--
-- Indeks untuk tabel `pengiriman`
--
ALTER TABLE `pengiriman`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_pengiriman` (`kode_pengiriman`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `kurir_id` (`kurir_id`);

--
-- Indeks untuk tabel `penjualan_mobil`
--
ALTER TABLE `penjualan_mobil`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD UNIQUE KEY `unique_kode_transaksi` (`kode_transaksi`),
  ADD KEY `pembeli_id` (`pembeli_id`),
  ADD KEY `penjual_id` (`penjual_id`),
  ADD KEY `fk_penjualan_mobil` (`mobil_id`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `pembeli_id` (`pembeli_id`),
  ADD KEY `mobil_id` (`mobil_id`);

--
-- Indeks untuk tabel `rating`
--
ALTER TABLE `rating`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `pembeli_id` (`pembeli_id`),
  ADD KEY `penjual_id` (`penjual_id`);

--
-- Indeks untuk tabel `refund`
--
ALTER TABLE `refund`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `tracking_pengiriman`
--
ALTER TABLE `tracking_pengiriman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pengiriman_id` (`pengiriman_id`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `pesanan_id` (`pesanan_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `cicilan_kredit`
--
ALTER TABLE `cicilan_kredit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `detail_checklist_penjualan`
--
ALTER TABLE `detail_checklist_penjualan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `kurir`
--
ALTER TABLE `kurir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `master_kerusakan`
--
ALTER TABLE `master_kerusakan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `mobil`
--
ALTER TABLE `mobil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT untuk tabel `pengiriman`
--
ALTER TABLE `pengiriman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `penjualan_mobil`
--
ALTER TABLE `penjualan_mobil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=143;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT untuk tabel `rating`
--
ALTER TABLE `rating`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `refund`
--
ALTER TABLE `refund`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tracking_pengiriman`
--
ALTER TABLE `tracking_pengiriman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `cicilan_kredit`
--
ALTER TABLE `cicilan_kredit`
  ADD CONSTRAINT `cicilan_kredit_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`);

--
-- Ketidakleluasaan untuk tabel `detail_checklist_penjualan`
--
ALTER TABLE `detail_checklist_penjualan`
  ADD CONSTRAINT `detail_checklist_penjualan_ibfk_1` FOREIGN KEY (`penjualan_mobil_id`) REFERENCES `penjualan_mobil` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_checklist_penjualan_ibfk_2` FOREIGN KEY (`kerusakan_id`) REFERENCES `master_kerusakan` (`id`);

--
-- Ketidakleluasaan untuk tabel `kurir`
--
ALTER TABLE `kurir`
  ADD CONSTRAINT `kurir_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `mobil`
--
ALTER TABLE `mobil`
  ADD CONSTRAINT `mobil_ibfk_1` FOREIGN KEY (`penjual_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengiriman`
--
ALTER TABLE `pengiriman`
  ADD CONSTRAINT `pengiriman_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `pengiriman_ibfk_2` FOREIGN KEY (`kurir_id`) REFERENCES `users` (`user_id`);

--
-- Ketidakleluasaan untuk tabel `penjualan_mobil`
--
ALTER TABLE `penjualan_mobil`
  ADD CONSTRAINT `fk_penjualan_mobil` FOREIGN KEY (`mobil_id`) REFERENCES `mobil` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `penjualan_mobil_ibfk_2` FOREIGN KEY (`pembeli_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `penjualan_mobil_ibfk_3` FOREIGN KEY (`penjual_id`) REFERENCES `users` (`user_id`);

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`pembeli_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `pesanan_ibfk_2` FOREIGN KEY (`mobil_id`) REFERENCES `mobil` (`id`);

--
-- Ketidakleluasaan untuk tabel `rating`
--
ALTER TABLE `rating`
  ADD CONSTRAINT `rating_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rating_ibfk_2` FOREIGN KEY (`pembeli_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rating_ibfk_3` FOREIGN KEY (`penjual_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `refund`
--
ALTER TABLE `refund`
  ADD CONSTRAINT `refund_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `refund_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tracking_pengiriman`
--
ALTER TABLE `tracking_pengiriman`
  ADD CONSTRAINT `tracking_pengiriman_ibfk_1` FOREIGN KEY (`pengiriman_id`) REFERENCES `pengiriman` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
