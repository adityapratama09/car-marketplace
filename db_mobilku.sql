-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 22 Des 2026 pada 10.00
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
(8, 129, 7, NULL, '2026-12-22 08:23:24');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kurir`
--

CREATE TABLE `kurir` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `kendaraan` varchar(50) DEFAULT 'Motor',
  `plat_nomor` varchar(20) DEFAULT NULL,
  `status` enum('aktif','sedang_antar','offline') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `kurir`
--

INSERT INTO `kurir` (`id`, `user_id`, `nama_lengkap`, `no_telepon`, `kendaraan`, `plat_nomor`, `status`, `created_at`) VALUES
(1, 10, 'Budi Santoso', '081298765432', 'Pickup', 'B 9876 TWI', 'aktif', '2026-10-28 09:29:05'),
(2, 11, 'Dodi Wijaya', '085712345678', 'Mobil', 'B 1234 CAR', 'aktif', '2026-10-28 09:29:05'),
(3, 16, 'Budi Kurir', '081234567890', 'Mobil Towing', '-', 'aktif', '2026-12-08 02:13:10'),
(4, 0, 'Budi Kurir', '081234567890', 'Mobil Towing', 'B 1234 KRR', 'aktif', '2026-12-08 02:15:43');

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
  `bahan_bakar` varchar(50) DEFAULT NULL,
  `kilometer` int(11) DEFAULT 0,
  `harga` decimal(15,0) NOT NULL,
  `stok` int(11) DEFAULT 1,
  `deskripsi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'menunggu_pembayaran',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `mobil`
--

INSERT INTO `mobil` (`id`, `penjual_id`, `merek`, `model`, `tahun`, `warna`, `transmisi`, `bahan_bakar`, `kilometer`, `harga`, `stok`, `deskripsi`, `foto`, `status`, `created_at`) VALUES
(17, 9, 'toyota', 'mobilio', 2022, 'hitam', 'manual', NULL, 0, '250000000', 0, NULL, 'mobil_1793175491_8137.jpeg', 'terjual', '2026-10-28 08:18:11'),
(18, 9, 'BMW', 'M5', 2025, 'Hitam', NULL, 'Bensin', 0, '55003000000', 1, 'Mobil Sport', '1794224463_5547.webp', 'pending', '2026-11-23 11:06:33'),
(19, 1, 'Daihatsu', 'avanza', 2023, 'hitam', '', 'Bensin', 12000, '120000000', 1, '', 'mobil_1795433215_531.jpeg', 'tersedia', '2026-11-23 11:26:55'),
(21, 1, 'toyota', 'rush', 2023, 'hitam', 'manual', 'Bensin', 200000, '200000000', 1, '', 'mobil_1795433376_217.jpeg', 'tersedia', '2026-11-23 11:29:36'),
(22, 9, 'BMW', 'BMW M3', 2025, 'Hitam', 'manual', NULL, 0, '1503000000', 0, '', '1796634817_6551.webp', 'terjual', '2026-12-07 09:14:56'),
(24, 1, 'Honda', 'Civic RS Turbo', 2023, 'Merah', 'manual', 'Bensin', 14200, '545000000', 0, 'Full original, low kilometer, interior kulit mulus tanpa cacat, buku servis dan kunci cadangan lengkap.', 'mobil_1796642715_261.jpeg', 'terjual', '2026-12-07 11:23:08'),
(25, 1, 'Toyota', 'Kijang Innova Zenix V Hybrid', 2023, 'Putih', 'manual', 'Hybrid', 19800, '485000000', 0, 'Tipe V Hybrid Modellista, sangat irit BBM, kabin senyap, siap pakai luar kota, dokumen lengkap.', 'mobil_1796642781_422.jpeg', 'terjual', '2026-12-07 11:23:08'),
(26, 1, 'Mitsubishi', 'Pajero Sport Dakar 4x2', 2021, 'Abu-abu', 'manual', 'Diesel', 48000, '468000000', 0, 'Mesin diesel bertenaga, sunroof aktif, ban tebal 90%, kaki-kaki senyap, perawatan rutin.', 'mobil_1796642839_117.jpeg', 'dipesan', '2026-12-07 11:23:08'),
(27, 1, 'Honda', 'HR-V SE CVT', 2022, 'Putih', '', 'Bensin', 26400, '338000000', 0, 'Honda Sensing aktif, panoramic glass roof, kondisi mulus luar dalam, siap inspeksi.', 'mobil_1796642878_923.jpeg', 'dipesan', '2026-12-07 11:23:08'),
(28, 1, 'Hyundai', 'Ioniq 5 Signature Long Range', 2023, 'Silver', '', 'Listrik', 11500, '625000000', 0, 'Mobil listrik jarak tempuh hingga 481 km, garansi baterai resmi Hyundai masih panjang, charger lengkap.', 'mobil_1796642914_977.jpeg', 'dipesan', '2026-12-07 11:23:08'),
(29, 1, 'Suzuki', 'Ertiga Hybrid GX', 2022, 'Silver', 'manual', 'Hybrid', 35100, '198000000', 0, 'Transmisi manual responsif, konsumsi BBM sangat hemat, AC double blower dingin, siap pakai.', 'mobil_1796642966_460.jpeg', 'dipesan', '2026-12-07 11:23:08'),
(30, 1, 'Daihatsu', 'Rocky 1.0 R TC ASA', 2022, 'Merah', 'manual', 'Bensin', 28900, '208000000', 0, 'Fitur keselamatan aktif ASA, turbo responsif, pajak hidup, ban serep belum turun.', 'mobil_1796643018_440.jpeg', 'terjual', '2026-12-07 11:23:08'),
(31, 1, 'Mazda', 'CX-5 Elite', 2021, 'Merah', NULL, 'Bensin', 39200, '415000000', 0, 'Soul Red Crystal, audio Bose, sunroof, head-up display, record servis resmi Mazda.', 'mobil_1796643063_466.jpeg', 'dipesan', '2026-12-07 11:23:08'),
(32, 1, 'BMW', '320i M Sport', 2022, 'Hitam', 'manual', 'Bensin', 18700, '765000000', 0, 'Paket M Sport original, BRI/BSI aktif, kondisi showroom seperti baru, bebas insiden.', 'mobil_1796643106_790.jpeg', 'dipesan', '2026-12-07 11:23:08'),
(33, 9, 'BMW', '320i M Sport', 2022, 'Hitam', 'manual', NULL, 0, '803000000', 0, '', '1797395255_4218.jpeg', 'dipesan', '2026-12-16 04:28:31'),
(34, 1, 'Toyota', 'Avanza 1.5 G', 2022, 'Hitam', 'manual', 'Bensin', 28500, '215000000', 1, 'Tangan pertama dari baru, servis rutin bengkel resmi, pajak hidup panjang, interior bersih terawat, bebas tabrak dan banjir.', 'mobil_1797585983_613.webp', 'tersedia', '2026-12-18 09:22:38'),
(35, 1, 'Honda', 'Civic RS Turbo', 2023, 'Putih', 'manual', 'Bensin', 12400, '520000000', 1, 'Kondisi seperti baru, kilometer rendah, fitur Honda Sensing aktif, cat orisinil mulus tanpa baret, surat lengkap.', 'mobil_1797586078_644.jpeg', 'tersedia', '2026-12-18 09:22:38'),
(36, 1, 'Suzuki', 'Ertiga GX', 2021, 'Silver', '', 'Bensin', 36000, '198000000', 0, 'AC dingin double blower, kaki-kaki senyap, ban masih tebal 85%, cocok untuk keluarga harian, siap pakai jarak jauh.', 'mobil_1797586112_529.jpeg', 'terjual', '2026-12-18 09:22:38'),
(37, 1, 'Mitsubishi', 'Xpander Ultimate', 2022, 'Abu-abu', 'manual', 'Bensin', 24000, '255000000', 1, 'Body mulus, interior rapi wangi, kamera mundur dan sensor parkir aktif, kunci serep dan buku servis lengkap.', 'mobil_1797586216_182.jpeg', 'tersedia', '2026-12-18 09:22:38'),
(38, 1, 'Daihatsu', 'Terios R Deluxe', 2020, 'Merah', 'manual', 'Bensin', 45000, '185000000', 0, 'Ground clearance tinggi, suspensi nyaman, pajak panjang, audio layar sentuh, siap jalan tanpa PR.', 'mobil_1797586276_425.jpeg', 'terjual', '2026-12-18 09:22:38'),
(39, 1, 'Toyota', 'Innova Reborn 2.4 G', 2021, 'Hitam', 'manual', 'Diesel', 42000, '345000000', 0, 'Mesin diesel irit dan bertenaga, perawatan rutin Auto2000, interior luas nyaman, dokumen BPKB dan STNK lengkap.', 'mobil_1797586381_521.jpeg', 'terjual', '2026-12-18 09:22:38'),
(40, 1, 'Honda', 'Brio RS', 2023, 'Kuning', 'manual', 'Bensin', 15000, '192000000', 1, 'Mobil lincah dan hemat BBM, pemakaian dalam kota, body full orisinil, velg racing bawaan pabrik, kondisi istimewa.', 'mobil_1797586513_649.jpeg', 'terjual', '2026-12-18 09:22:38'),
(41, 1, 'Honda', 'HR-V 1.5 SE', 2022, 'Putih', '', 'Bensin', 21000, '368000000', 0, 'Panoramic roof, jok kulit bersih, fitur keselamatan lengkap, garansi mesin masih berjalan, bebas banjir.', 'mobil_1797586549_437.jpeg', 'terjual', '2026-12-18 09:22:38'),
(42, 1, 'Hyundai', 'Creta Prime', 2023, 'Abu-abu', '', 'Bensin', 11000, '335000000', 0, 'Sunroof, audio Bose premium, ventilated seat, service record Hyundai resmi, kondisi mint siap pakai.', 'mobil_1797586643_756.jpeg', 'terjual', '2026-12-18 09:22:38'),
(43, 1, 'Toyota', 'Fortuner 2.8 VRZ', 2022, 'Hitam', 'manual', 'Diesel', 31000, '540000000', 0, 'Mesin 2800cc tangguh, interior mewah bebas rokok, ban tebal, kaki-kaki kokoh, pajak hidup dan surat terjamin.', 'mobil_1797586733_580.webp', 'terjual', '2026-12-18 09:22:38'),
(44, 17, 'Honda', 'Civic RS Turbo', 2023, 'Putih', 'manual', NULL, 0, '1503000000', 1, 'kondisi baik dokumen lengkap', '1797927757_7101.jpeg', 'tersedia', '2026-12-22 08:23:51');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_dibaca` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `is_read`, `judul`, `pesan`, `link`, `is_dibaca`, `created_at`) VALUES
(27, 1, 0, '🆕 Penawaran Jual Mobil Baru', 'BMW M5 - Rp 55.000.000.000', '../admin/penjualan.php', 0, '2026-11-09 11:41:03'),
(28, 9, 1, 'Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20261123-9978 telah dikonfirmasi. Pesanan Anda sedang diproses.', '../user/pesanan_saya.php', 0, '2026-11-23 16:11:00'),
(29, 9, 1, 'Pembayaran Dikonfirmasi', 'Pembayaran untuk pesanan PS-20261123-9978 telah dikonfirmasi. Pesanan Anda sedang diproses.', '../user/pesanan_saya.php', 0, '2026-11-23 16:38:58'),
(30, 9, 1, 'Pembayaran DP 30% Dikonfirmasi', 'Pembayaran DP 30% untuk pesanan PS-20261123-6376. Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.', '../user/pesanan_saya.php', 0, '2026-11-23 17:03:11'),
(31, 10, 0, 'Ada Tugas Pengiriman Baru', 'Pesanan PS-20261123-6376 telah dikonfirmasi dan siap untuk dikirim. Silakan cek menu tugas kurir Anda.', '../kurir/tugas_pengiriman.php', 0, '2026-11-23 17:03:11'),
(32, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261123-6376 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-07 08:42:09'),
(33, 1, 0, 'Penawaran Jual Mobil Baru', 'BMW BMW M3 (10.000 km) - Rp 1.500.000.000', '../admin/penjualan.php', 0, '2026-12-07 09:13:37'),
(34, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261207-2333 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-07 11:07:11'),
(35, 9, 1, 'Pelunasan Dikonfirmasi', 'Pelunasan untuk pesanan PS-20261207-2333. Pelunasan telah dikonfirmasi. Unit Anda akan segera diproses pengiriman.', '../user/pesanan_saya.php', 0, '2026-12-07 11:16:10'),
(36, 10, 0, 'Ada Tugas Pengiriman Baru', 'Pesanan PS-20261207-2333 telah dikonfirmasi dan siap untuk dikirim. Silakan cek menu tugas kurir Anda.', '../kurir/tugas_pengiriman.php', 0, '2026-12-07 11:16:10'),
(37, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-3428 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 03:45:56'),
(38, 1, 0, 'Penawaran Jual Mobil Baru', 'BMW 320i M Sport (30.000 km) - Rp 800.000.000', '../admin/penjualan.php', 0, '2026-12-16 04:27:35'),
(39, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-6681 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 04:35:55'),
(40, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-2752 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 04:42:18'),
(41, 9, 1, 'Pembayaran DP 30% Dikonfirmasi', 'Pembayaran DP 30% untuk pesanan PS-20261216-6681. Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.', '../user/pesanan_saya.php', 0, '2026-12-16 04:43:02'),
(42, 9, 1, 'Pembayaran DP 30% Dikonfirmasi', 'Pembayaran DP 30% untuk pesanan PS-20261216-6681. Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.', '../user/pesanan_saya.php', 0, '2026-12-16 04:45:34'),
(43, 9, 1, 'Pembayaran DP 30% Dikonfirmasi', 'Pembayaran DP 30% untuk pesanan PS-20261216-6681. Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.', '../user/pesanan_saya.php', 0, '2026-12-16 04:48:57'),
(44, 16, 0, 'Ada Tugas Pengiriman Baru', 'Pesanan PS-20261216-6681 telah dikonfirmasi dan otomatis ditugaskan kepada Anda. Silakan cek menu tugas kurir.', '../kurir/tugas_pengiriman.php', 0, '2026-12-16 04:48:57'),
(45, 9, 1, 'Pembayaran DP 30% Dikonfirmasi', 'Pembayaran DP 30% untuk pesanan PS-20261216-6681. Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.', '../user/pesanan_saya.php', 0, '2026-12-16 04:57:23'),
(46, 9, 1, 'Pembayaran DP 30% Dikonfirmasi', 'Pembayaran DP 30% untuk pesanan PS-20261216-6681. Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.', '../user/pesanan_saya.php', 0, '2026-12-16 05:01:21'),
(47, 9, 1, 'Cicilan Kredit Lunas', 'Selamat! Seluruh cicilan kredit untuk pesanan PS-20261216-6681 telah dinyatakan LUNAS.', '../user/riwayat_pembayaran.php', 0, '2026-12-16 05:01:39'),
(48, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-8270 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 05:12:44'),
(49, 9, 1, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-3101 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 05:45:52'),
(50, 9, 1, 'Pengingat Tagihan Cicilan Kredit', 'Halo, cicilan kredit untuk pesanan PS-20261123-6376 sebesar Rp 11.666.667 (sisa Rp 139.500.000) sudah memasuki jatuh tempo. Silakan lakukan pembayaran di menu Riwayat Pembelian.', '../user/riwayat_pembelian.php', 0, '2026-12-16 06:13:50'),
(51, 9, 0, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-2792 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 06:31:53'),
(52, 9, 0, 'Pembayaran Ditolak', 'Pembayaran untuk pesanan PS-20261207-1299 ditolak. Alasan: gada. Silakan kirim ulang bukti pembayaran.', '../user/riwayat_pembelian.php', 0, '2026-12-16 06:58:21'),
(53, 9, 0, 'Pembayaran Ditolak', 'Pembayaran untuk pesanan PS-20261123-4246 ditolak. Alasan: gada\r\n. Silakan kirim ulang bukti pembayaran.', '../user/riwayat_pembelian.php', 0, '2026-12-16 06:58:39'),
(54, 9, 0, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261216-4444 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-16 08:05:05'),
(55, 9, 0, 'Pembayaran DP / Angsuran Kredit Dikonfirmasi', 'Pembayaran DP / Angsuran Kredit untuk pesanan PS-20261216-4444. Pembayaran kredit telah diverifikasi. Unit mobil segera diproses pengirimannya.', '../user/pesanan_saya.php', 0, '2026-12-16 12:49:24'),
(56, 11, 0, 'Ada Tugas Pengiriman Baru', 'Pesanan PS-20261216-4444 telah dikonfirmasi dan otomatis ditugaskan kepada Anda. Silakan cek menu tugas kurir.', '../kurir/tugas_pengiriman.php', 0, '2026-12-16 12:49:24'),
(57, 9, 0, 'Booking Dikonfirmasi', 'Booking pesanan PS-20261218-7828 telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.', '../user/pesanan_saya.php', 0, '2026-12-18 09:40:54'),
(58, 9, 0, 'DP 30% Dikonfirmasi & STNK Diproses', 'DP 30% untuk pesanan PS-20261218-7828 telah dikonfirmasi. STNK sedang diurus (estimasi selesai 01/01/2027, BPKB estimasi 18/02/2027). Silakan lakukan pelunasan sisa Rp 174.500.000 sebelum unit diambil/dikirim.', '../user/riwayat_pembelian.php', 0, '2026-12-18 10:56:40'),
(59, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Selamat! Pembayaran untuk pesanan PS-20261218-7828 telah LUNAS. (Pengiriman ditahan sementara menunggu STNK selesai — Estimasi: 01/01/2027). BPKB akan diserahkan setelah selesai (±2 bulan).', '../user/riwayat_pembayaran.php', 0, '2026-12-18 14:42:14'),
(60, 10, 0, 'Ada Tugas Pengiriman Baru', 'Pesanan PS-20261218-7828 sudah LUNAS & STNK SIAP. Silakan cek menu tugas kurir.', '../kurir/tugas_pengiriman.php', 0, '2026-12-18 14:58:38'),
(61, 9, 0, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261218-7828 sudah selesai & siap! Unit otomatis diteruskan ke kurir (Budi Santoso).', '../user/riwayat_pembayaran.php', 0, '2026-12-18 14:58:38'),
(62, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261218-2558 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261218-2558', 0, '2026-12-18 15:06:02'),
(63, 9, 0, 'DP 30% Dikonfirmasi — Kwitansi Tersedia', 'DP 30% untuk pesanan PS-20261218-2558 telah dikonfirmasi admin! Klik notifikasi ini untuk melihat/cetak kwitansi DP Anda. STNK sedang diurus (estimasi selesai 01/01/2027, BPKB estimasi 18/02/2027). Sisa pelunasan: Rp 377.500.000.', '../user/kwitansi.php?id=53', 0, '2026-12-18 15:19:25'),
(64, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Selamat! Pembayaran untuk pesanan PS-20261218-2558 telah LUNAS. (Pengiriman ditahan sementara menunggu STNK selesai — Estimasi: 01/01/2027. Klik \'STNK Siap\' di Riwayat Pembayaran jika STNK jadi lebih cepat). BPKB akan diserahkan setelah selesai (±2 bulan).', '../user/kwitansi.php?id=54', 0, '2026-12-18 15:21:52'),
(65, 16, 0, 'Ada Tugas Pengiriman Baru', 'Pesanan PS-20261218-2558 sudah LUNAS & STNK SIAP. Silakan cek menu tugas kurir.', '../kurir/tugas_pengiriman.php', 0, '2026-12-18 15:25:22'),
(66, 9, 1, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261218-2558 sudah selesai & siap! Unit otomatis diteruskan ke kurir (Budi Kurir).', '../user/riwayat_pembayaran.php', 0, '2026-12-18 15:25:22'),
(67, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261218-4112 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261218-4112', 0, '2026-12-18 16:24:22'),
(68, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261219-1410 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261219-1410', 0, '2026-12-19 07:09:29'),
(69, 9, 0, 'Refund Disetujui', 'Pengajuan refund untuk pesanan PS-20261219-1410 telah disetujui admin. Pesanan dibatalkan dan dana akan diproses.', '../user/pesanan_saya.php', 0, '2026-12-19 07:40:55'),
(70, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261219-1370 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261219-1370', 0, '2026-12-19 07:45:47'),
(71, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261219-1370 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 02/01/2027, BPKB estimasi 19/02/2027). Silakan lakukan pelunasan sisa Rp 257.100.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-19 07:55:04'),
(72, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261219-1370 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 02/01/2027, BPKB estimasi 19/02/2027). Silakan lakukan pelunasan sisa Rp 146.700.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-19 07:57:58'),
(73, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261219-1370 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 02/01/2027, BPKB estimasi 19/02/2027). Silakan lakukan pelunasan sisa Rp 36.300.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-19 07:58:39'),
(74, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.', '../user/pengiriman.php', 0, '2026-12-19 08:00:03'),
(75, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261220-7558 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261220-7558', 0, '2026-12-20 05:35:36'),
(76, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261220-7558 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 03/01/2027, BPKB estimasi 20/02/2027). Silakan lakukan pelunasan sisa Rp 241.000.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-20 05:36:22'),
(77, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.', '../user/pengiriman.php', 0, '2026-12-20 05:37:10'),
(78, 9, 0, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261220-7558 sudah selesai & siap! Silakan cek menu Pengiriman untuk memastikan pilihan pengambilan unit Anda.', '../user/pengiriman.php', 0, '2026-12-20 05:38:40'),
(79, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261221-2102 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261221-2102', 0, '2026-12-21 06:00:38'),
(80, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261221-2102 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 04/01/2027, BPKB estimasi 21/02/2027). Silakan lakukan pelunasan sisa Rp 133.900.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-21 06:08:13'),
(81, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.', '../user/pengiriman.php', 0, '2026-12-21 06:20:17'),
(82, 1, 0, 'Pengiriman Selesai (PG-20261221-4562)', 'Kurir telah menyelesaikan pengiriman unit PG-20261221-4562 dan mengunggah foto bukti serah terima.', 'pengiriman.php', 0, '2026-12-21 06:50:36'),
(83, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261218-4112 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 04/01/2027, BPKB estimasi 21/02/2027). Silakan lakukan pelunasan sisa Rp 234.000.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-21 06:51:36'),
(84, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.', '../user/pengiriman.php', 0, '2026-12-21 06:52:44'),
(85, 9, 0, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261218-4112 sudah selesai & siap! Silakan cek menu Pengiriman untuk memastikan pilihan pengambilan unit Anda.', '../user/pengiriman.php', 0, '2026-12-21 06:53:07'),
(86, 16, 0, 'Tugas Pengiriman Unit', 'Anda ditugaskan untuk pengiriman PG-20261221-1883. Silakan cek menu tugas pengiriman.', '../kurir/tugas_pengiriman.php', 0, '2026-12-21 06:53:18'),
(87, 1, 0, 'Pengiriman Selesai (PG-20261221-1883)', 'Kurir telah menyelesaikan pengiriman unit PG-20261221-1883 dan mengunggah foto bukti serah terima.', 'pengiriman.php', 0, '2026-12-21 07:02:17'),
(88, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261221-8184 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261221-8184', 0, '2026-12-21 07:13:28'),
(89, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261221-8184 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 04/01/2027, BPKB estimasi 21/02/2027). Silakan lakukan pelunasan sisa Rp 129.000.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-21 07:14:21'),
(90, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.', '../user/pengiriman.php', 0, '2026-12-21 07:15:13'),
(91, 9, 0, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261221-8184 sudah selesai & siap! Silakan cek menu Pengiriman untuk memastikan pilihan pengambilan unit Anda.', '../user/pengiriman.php', 0, '2026-12-21 07:15:27'),
(92, 9, 0, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261221-2102 sudah selesai & siap! Silakan cek menu Pengiriman untuk memastikan pilihan pengambilan unit Anda.', '../user/pengiriman.php', 0, '2026-12-21 07:31:50'),
(93, 16, 0, 'Tugas Pengiriman Unit', 'Anda ditugaskan untuk pengiriman PG-20261221-8766. Silakan ambil unit dan dokumen terlebih dahulu, lalu klik Mulai Antar.', '../kurir/dashboard.php', 0, '2026-12-21 07:35:03'),
(94, 16, 0, 'Tugas Pengiriman Unit', 'Anda ditugaskan untuk pengiriman PG-20261221-8766. Silakan ambil unit dan dokumen terlebih dahulu, lalu klik Mulai Antar.', '../kurir/dashboard.php', 0, '2026-12-21 07:35:16'),
(95, 1, 0, 'Pengiriman Selesai (PG-20261221-8766)', 'Kurir telah menyelesaikan pengiriman unit PG-20261221-8766 dan mengunggah foto bukti serah terima.', 'pengiriman.php', 0, '2026-12-21 07:55:48'),
(96, 9, 0, 'Booking Disetujui', 'Booking pesanan PS-20261222-2245 telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.', '../user/form_pembayaran.php?kode=PS-20261222-2245', 0, '2026-12-22 03:20:52'),
(97, 9, 0, 'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan', 'DP 30% untuk pesanan PS-20261222-2245 telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai 05/01/2027, BPKB estimasi 22/02/2027). Silakan lakukan pelunasan sisa Rp 138.100.000 sekarang.', '../user/riwayat_pembayaran.php', 0, '2026-12-22 03:23:53'),
(98, 9, 0, 'Pembayaran Lunas Dikonfirmasi', 'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.', '../user/pengiriman.php', 0, '2026-12-22 03:25:00'),
(99, 9, 0, 'STNK Sudah Siap!', 'STNK untuk pesanan PS-20261222-2245 sudah selesai & siap! Silakan cek menu Pengiriman untuk memastikan pilihan pengambilan unit Anda.', '../user/pengiriman.php', 0, '2026-12-22 03:25:57'),
(100, 10, 0, 'Tugas Pengiriman Unit', 'Anda ditugaskan untuk pengiriman PG-20261222-1353. Silakan ambil unit dan dokumen terlebih dahulu, lalu klik Mulai Antar.', '../kurir/dashboard.php', 0, '2026-12-22 03:27:13'),
(101, 16, 0, 'Tugas Pengiriman Unit', 'Anda ditugaskan untuk pengiriman PG-20261222-1353. Silakan ambil unit dan dokumen terlebih dahulu, lalu klik Mulai Antar.', '../kurir/dashboard.php', 0, '2026-12-22 03:35:35'),
(102, 1, 0, 'Pengiriman Selesai (PG-20261222-1353)', 'Kurir telah menyelesaikan pengiriman unit PG-20261222-1353 dan mengunggah foto bukti serah terima.', 'pengiriman.php', 0, '2026-12-22 03:36:32'),
(103, 1, 0, 'Penawaran Jual Mobil Baru', 'Honda Civic RS Turbo (200.000 km) - Rp 1.500.000.000', '../admin/penjualan.php', 0, '2026-12-22 08:22:37'),
(107, 16, 0, 'Tugas Pengiriman Unit', 'Anda ditugaskan untuk pengiriman PG-20270116-1374. Silakan ambil unit dan dokumen terlebih dahulu, lalu klik Mulai Antar.', '../kurir/dashboard.php', 0, '2027-01-16 08:33:47'),
(108, 1, 0, 'Pengiriman Selesai (PG-20270116-1374)', 'Kurir telah menyelesaikan pengiriman unit PG-20270116-1374 dan mengunggah foto bukti serah terima.', 'pengiriman.php', 0, '2027-01-16 08:34:41');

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
  `catatan` text DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'menunggu',
  `catatan_admin` text DEFAULT NULL,
  `tanggal_bayar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `pesanan_id`, `kode_pembayaran`, `metode_pembayaran`, `jumlah_bayar`, `bukti_transfer`, `foto_ktp`, `catatan`, `status`, `catatan_admin`, `tanggal_bayar`) VALUES
(52, 31, 'BY-20261218-9150', 'transfer', '500000', 'bukti_1797606312_4613.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-18 15:05:12'),
(53, 31, 'INV-20261218-6B254C29F02C6', 'DP 30% - Tunai di Kantor (Cash)', '162000000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-18 15:07:21'),
(54, 31, 'INV-20261218-6B254F50B027E', 'Pelunasan - Tunai', '378000000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-18 15:20:48'),
(55, 32, 'BY-20261218-7444', 'transfer', '500000', 'bukti_1797611017_7723.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-18 16:23:37'),
(56, 33, 'BY-20261219-8265', 'transfer', '500000', 'bukti_1797664140_8927.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-19 07:09:00'),
(57, 34, 'BY-20261219-3628', 'transfer', '500000', 'bukti_1797666300_8685.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-19 07:45:00'),
(58, 34, 'INV-20261219-6B263651EC3DA', 'DP 30% - Tunai di Kantor (Cash)', '110400000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-19 07:46:25'),
(59, 34, 'INV-20261219-6B26368BA34BA', 'DP 30% - Tunai di Kantor (Cash)', '110400000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-19 07:47:23'),
(60, 34, 'INV-20261219-6B263809A2B71', 'DP 30% - Tunai di Kantor (Cash)', '110400000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-19 07:53:45'),
(61, 34, 'INV-20261219-6B263970814A5', 'Pelunasan - Tunai', '36800000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-19 07:59:44'),
(62, 35, 'BY-20261220-4067', 'transfer', '500000', 'bukti_1797744919_8593.png', NULL, '', 'dikonfirmasi', NULL, '2026-12-20 05:35:19'),
(63, 35, 'INV-20261220-6B2769414C114', 'DP 30% - Tunai di Kantor (Cash)', '103500000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-20 05:36:01'),
(64, 35, 'INV-20261220-6B2769740DE94', 'Pelunasan - Tunai', '241500000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-20 05:36:52'),
(65, 36, 'BY-20261221-1361', 'transfer', '500000', 'bukti_1797832790_8834.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-21 05:59:50'),
(66, 36, 'INV-20261221-6B28C0C39352D', 'DP 30% - Transfer MANDIRI', '57600000', 'bukti_dp_1797832899_6b28c0c393114.jpeg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-21 06:01:39'),
(67, 36, 'INV-20261221-6B28C4FB97AF8', 'Pelunasan - Tunai', '134400000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-21 06:19:39'),
(68, 32, 'INV-20261221-6B28CC63D623F', 'DP 30% - Tunai di Kantor (Cash)', '100500000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-21 06:51:15'),
(69, 32, 'INV-20261221-6B28CC9F7C2A2', 'Pelunasan - Transfer BCA', '234500000', 'pelunasan_1797835935_6b28cc9f7bf59.jpeg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-21 06:52:15'),
(70, 37, 'BY-20261221-4456', 'transfer', '500000', 'bukti_1797837082_3273.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-21 07:11:22'),
(71, 37, 'INV-20261221-6B28D1BAB4FE8', 'DP 30% - Tunai di Kantor (Cash)', '55500000', 'cash.jpg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-21 07:14:02'),
(72, 37, 'INV-20261221-6B28D1E8ECE6F', 'Pelunasan - Tunai', '129500000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-21 07:14:48'),
(73, 38, 'BY-20261222-5472', 'transfer', '500000', 'bukti_1797909623_4212.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-22 03:20:23'),
(74, 38, 'INV-20261222-6B29ECCEBD015', 'DP 30% - Transfer BCA', '59400000', 'bukti_dp_1797909710_6b29eccebcaf6.jpeg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-22 03:21:50'),
(75, 38, 'INV-20261222-6B29ED625E9FB', 'Pelunasan - Tunai', '138600000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-22 03:24:18'),
(76, 39, 'BY-20261222-7019', 'transfer', '500000', 'bukti_1797928062_5814.jpeg', NULL, '', 'dikonfirmasi', NULL, '2026-12-22 08:27:42'),
(77, 39, 'INV-20261222-6B2A34ED3BCEF', 'DP 30% - Transfer BCA', '163500000', 'bukti_dp_1797928173_6b2a34ed3b997.jpeg', NULL, NULL, 'dikonfirmasi', NULL, '2026-12-22 08:29:33'),
(78, 39, 'INV-20261222-6B2A3540CE5FC', 'Pelunasan - Tunai', '381500000', NULL, NULL, NULL, 'dikonfirmasi', NULL, '2026-12-22 08:30:56'),
(79, 40, 'BY-20270116-2873', 'transfer', '500000', 'bukti_1800088596_1079.png', NULL, '', 'dikonfirmasi', NULL, '2027-01-16 08:36:36'),
(80, 41, 'BY-20270116-7190', 'transfer', '500000', 'bukti_1800088778_7688.png', NULL, '', 'dikonfirmasi', NULL, '2027-01-16 08:39:38');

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
  `status` varchar(30) DEFAULT 'menunggu_kurir',
  `catatan` text DEFAULT NULL,
  `estimasi_sampai` datetime DEFAULT NULL,
  `tgl_ambil` datetime DEFAULT NULL,
  `tgl_sampai` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `foto_bukti` varchar(255) DEFAULT NULL,
  `tgl_diambil` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `pengiriman`
--

INSERT INTO `pengiriman` (`id`, `kode_pengiriman`, `pesanan_id`, `kurir_id`, `alamat_pengiriman`, `latitude_penerima`, `longitude_penerima`, `status`, `catatan`, `estimasi_sampai`, `tgl_ambil`, `tgl_sampai`, `created_at`, `foto_bukti`, `tgl_diambil`) VALUES
(8, 'PG-20261218-5305', 31, 16, 'earth city\r\n', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-18 23:20:43', '2026-12-18 15:25:22', 'bukti_8_1797610843_185.webp', NULL),
(9, 'PG-20261219-5738', 34, 16, 'earth city', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-19 15:14:35', '2026-12-19 08:00:43', 'bukti_9_1797668075_440.webp', NULL),
(10, 'PG-20261220-8656', 35, 16, 'earth city', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-20 12:39:42', '2026-12-20 05:37:36', 'bukti_10_1797745182_415.jpeg', NULL),
(11, 'PG-20261221-4562', 36, 16, 'earth city', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-21 13:50:36', '2026-12-21 06:40:54', 'bukti_11_1797835836.jpg', NULL),
(12, 'PG-20261221-1883', 32, 16, 'earth city\r\n', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-21 14:02:17', '2026-12-21 06:53:18', 'bukti_12_1797836537.png', NULL),
(13, 'PG-20261221-8766', 37, 16, 'earth city', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-21 14:55:48', '2026-12-21 07:34:40', 'bukti_13_1797839748.jpeg', '2026-12-21 14:49:09'),
(14, 'PG-20261222-1353', 38, 16, 'earth city', NULL, NULL, 'selesai', NULL, NULL, NULL, '2026-12-22 10:36:32', '2026-12-22 03:26:34', 'bukti_14_1797910592.png', '2026-12-22 10:36:17'),
(15, 'PG-20270116-1374', 39, 16, 'baper', NULL, NULL, 'selesai', NULL, NULL, NULL, '2027-01-16 15:34:41', '2027-01-16 08:33:10', 'bukti_15_1800088481.png', '2027-01-16 15:34:28');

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
  `bahan_bakar` varchar(50) DEFAULT NULL,
  `kilometer` int(11) DEFAULT 0,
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

INSERT INTO `penjualan_mobil` (`id`, `kode_transaksi`, `merek`, `model`, `tahun`, `warna`, `transmisi`, `bahan_bakar`, `kilometer`, `deskripsi`, `mobil_id`, `pembeli_id`, `penjual_id`, `total_harga`, `harga_deal_penjual`, `status`, `tanggal_transaksi`, `foto`, `catatan_admin`, `metode_pembayaran_penjual`, `bank_tujuan_penjual`, `no_rekening_penjual`, `status_pembayaran_penjual`, `tgl_pembayaran_penjual`) VALUES
(129, 'PW-20261222-6081', 'Honda', 'Civic RS Turbo', 2023, 'Putih', 'manual', 'Bensin', 200000, 'kondisi baik dokumen lengkap', 44, NULL, 17, '1503000000', '1497000000', 'selesai', '2026-12-22 08:22:37', '1797927757_7101.jpeg', NULL, 'Cash / Tunai', '', '', 'dibayar', '2026-12-22 15:25:32');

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
  `status` varchar(50) NOT NULL DEFAULT 'menunggu_pembayaran',
  `catatan` text DEFAULT NULL,
  `tanggal_pesanan` timestamp NOT NULL DEFAULT current_timestamp(),
  `jenis_pembayaran` enum('lunas','kredit') DEFAULT 'lunas',
  `foto_ktp` varchar(255) DEFAULT NULL,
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
  `alasan_tolak` text DEFAULT NULL,
  `stnk_ready` tinyint(1) DEFAULT 0,
  `tgl_stnk_ready` datetime DEFAULT NULL,
  `metode_pengiriman` varchar(30) DEFAULT NULL,
  `status_stnk` varchar(30) DEFAULT 'proses'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id`, `kode_pesanan`, `pembeli_id`, `mobil_id`, `total_harga`, `booking_fee`, `status`, `catatan`, `tanggal_pesanan`, `jenis_pembayaran`, `foto_ktp`, `tenor`, `refund_status`, `alasan_refund`, `no_rekening_refund`, `tanggal_refund`, `alasan_refund_ditolak`, `dp_dibayar`, `sisa_tagihan`, `bunga_persen`, `cicilan_per_bulan`, `alasan_tolak`, `stnk_ready`, `tgl_stnk_ready`, `metode_pengiriman`, `status_stnk`) VALUES
(31, 'PS-20261218-2558', 9, 43, '540000000', '500000', 'selesai', '', '2026-12-18 15:05:12', 'lunas', 'ktp_9_1797606441_6b254c29efece.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, '2026-12-18 22:25:22', 'diantar', 'selesai'),
(32, 'PS-20261218-4112', 9, 42, '335000000', '500000', 'selesai', '', '2026-12-18 16:23:37', 'lunas', 'ktp_9_1797835875_6b28cc63d605d.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, '2026-12-21 13:53:07', 'ambil_showroom', 'selesai'),
(33, 'PS-20261219-1410', 9, 40, '192000000', '500000', 'batal', '', '2026-12-19 07:09:00', 'lunas', NULL, 0, '', 'Kendala dana / finansial', NULL, '2026-12-19 14:27:02', NULL, '0', '0', '8.00', '0', NULL, 0, NULL, NULL, 'proses'),
(34, 'PS-20261219-1370', 9, 41, '368000000', '500000', 'selesai', '', '2026-12-19 07:45:00', 'lunas', 'ktp_9_1797666385_6b263651ebc87.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, NULL, 'diantar', 'selesai'),
(35, 'PS-20261220-7558', 9, 39, '345000000', '500000', 'selesai', '', '2026-12-20 05:35:19', 'lunas', 'ktp_9_1797744961_6b2769414bce9.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, '2026-12-20 12:38:40', 'diantar', 'selesai'),
(36, 'PS-20261221-2102', 9, 40, '192000000', '500000', 'selesai', '', '2026-12-21 05:59:50', 'lunas', 'ktp_9_1797832899_6b28c0c392d37.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, '2026-12-21 14:31:50', 'diantar', 'selesai'),
(37, 'PS-20261221-8184', 9, 38, '185000000', '500000', 'selesai', '', '2026-12-21 07:11:22', 'lunas', 'ktp_9_1797837242_6b28d1bab4c20.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, '2026-12-21 14:15:27', 'diantar', 'selesai'),
(38, 'PS-20261222-2245', 9, 36, '198000000', '500000', 'selesai', '', '2026-12-22 03:20:23', 'lunas', 'ktp_9_1797909710_6b29eccebc795.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, '2026-12-22 10:25:57', 'diantar', 'selesai'),
(39, 'PS-20261222-2575', 17, 24, '545000000', '500000', 'selesai', '', '2026-12-22 08:27:42', 'lunas', 'ktp_17_1797928173_6b2a34ed3b585.jpeg', 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 1, NULL, 'diantar', 'selesai'),
(40, 'PS-20270116-1378', 17, 37, '255000000', '500000', 'batal', '', '2027-01-16 08:36:36', 'lunas', NULL, 0, '', 'Berubah pikiran', NULL, '2027-01-16 15:38:09', NULL, '0', '0', '8.00', '0', NULL, 0, NULL, NULL, 'proses'),
(41, 'PS-20270116-7576', 17, 37, '255000000', '500000', 'hangus', '', '2027-01-16 08:39:38', 'lunas', NULL, 0, 'none', NULL, NULL, NULL, NULL, '0', '0', '8.00', '0', NULL, 0, NULL, NULL, 'proses');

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
  `nama` varchar(255) DEFAULT NULL,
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
  `jenis_kendaraan` varchar(50) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`user_id`, `nama`, `username`, `email`, `password`, `no_telp`, `alamat`, `role`, `foto`, `created_at`, `latitude`, `longitude`, `status_kurir`, `no_kendaraan`, `jenis_kendaraan`, `status`) VALUES
(1, 'admin', 'admin', 'admin@car.com', '0192023a7bbd73250516f069df18b500', '08123456789', 'kotbum', 'admin', NULL, '2026-10-28 08:58:22', NULL, NULL, 'offline', NULL, NULL, 'aktif'),
(9, NULL, 'ditzz', 'thedit06@gmail.com', '202cb962ac59075b964b07152d234b70', '081284408300', 'earth city\r\n', 'user', NULL, '2026-10-28 08:06:27', NULL, NULL, 'offline', NULL, NULL, 'aktif'),
(10, NULL, 'budi_towing', 'budi@mobilku.com', 'e10adc3949ba59abbe56e057f20f883e', '081298765432', NULL, 'kurir', NULL, '2026-10-28 09:29:05', NULL, NULL, 'offline', NULL, NULL, 'aktif'),
(11, NULL, 'dodi_carrier', 'dodi@mobilku.com', 'e10adc3949ba59abbe56e057f20f883e', '085712345678', NULL, 'kurir', NULL, '2026-10-28 09:29:05', NULL, NULL, 'offline', NULL, NULL, 'aktif'),
(14, 'agus', 'agus', 'agus@car.com', '$2y$10$VtSQsHDu3KScqU3xgsdT1O9R7fJYco6PFpVSsOy8Q6FK/qo3XjlKG', '08123456789', 'jakarta', 'kurir', NULL, '2026-11-25 08:09:30', NULL, NULL, 'offline', NULL, NULL, 'aktif'),
(16, NULL, 'Budi Kurir', 'kurir1@mobilku.com', '202cb962ac59075b964b07152d234b70', '081234567890', NULL, 'kurir', NULL, '2026-12-08 02:12:19', NULL, NULL, 'offline', NULL, NULL, 'aktif'),
(17, 'cindi setio ramdhani', 'cindi', 'cindi18@gmail.com', '$2y$10$9Xu/giU4/xAPQGPPhsJkIOeB3m93L5cLmwUKqJVShoKTu9KyYdEqq', '083819471640', 'baper', 'user', NULL, '2026-12-22 08:19:48', NULL, NULL, 'offline', NULL, NULL, 'aktif');

--
-- Indexes for dumped tables
--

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
  ADD KEY `pengiriman_ibfk_2` (`kurir_id`);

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
-- AUTO_INCREMENT untuk tabel `detail_checklist_penjualan`
--
ALTER TABLE `detail_checklist_penjualan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `kurir`
--
ALTER TABLE `kurir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `master_kerusakan`
--
ALTER TABLE `master_kerusakan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `mobil`
--
ALTER TABLE `mobil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT untuk tabel `pengiriman`
--
ALTER TABLE `pengiriman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `penjualan_mobil`
--
ALTER TABLE `penjualan_mobil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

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
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_checklist_penjualan`
--
ALTER TABLE `detail_checklist_penjualan`
  ADD CONSTRAINT `detail_checklist_penjualan_ibfk_1` FOREIGN KEY (`penjualan_mobil_id`) REFERENCES `penjualan_mobil` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_checklist_penjualan_ibfk_2` FOREIGN KEY (`kerusakan_id`) REFERENCES `master_kerusakan` (`id`);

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
  ADD CONSTRAINT `pengiriman_ibfk_2` FOREIGN KEY (`kurir_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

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
