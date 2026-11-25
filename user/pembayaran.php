<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$kode_pesanan = $_POST['kode_pesanan'] ?? '';
$jenis_pembayaran = $_POST['jenis_pembayaran'] ?? 'lunas';
$metode_pembayaran = $_POST['metode_pembayaran'] ?? '';
$bank_tujuan = $_POST['bank_tujuan'] ?? '';
$catatan = $_POST['catatan'] ?? '';

if (!$kode_pesanan) {
    $_SESSION['notif_umum'] = "Kode pesanan tidak ditemukan";
    $_SESSION['notif_umum_type'] = "danger";
    header("Location: pesanan_saya.php");
    exit();
}

// Ambil data pesanan (cari id pesanan dari kode_pesanan)
$sql = "SELECT * FROM pesanan WHERE kode_pesanan = ? AND pembeli_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$kode_pesanan, $_SESSION['user_id']]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    $_SESSION['notif_umum'] = "Pesanan tidak ditemukan";
    $_SESSION['notif_umum_type'] = "danger";
    header("Location: pesanan_saya.php");
    exit();
}

$pesanan_id = $pesanan['id'];

// Upload bukti transfer
$bukti_transfer = null;
if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $allowed)) {
        $new_filename = time() . '_' . uniqid() . '.' . $ext;
        $upload_path = '../uploads/bukti_transfer/';
        if (!file_exists($upload_path)) mkdir($upload_path, 0777, true);
        if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $upload_path . $new_filename)) {
            $bukti_transfer = $new_filename;
        }
    }
}

// Upload KTP
$foto_ktp = null;
if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $allowed)) {
        $new_filename = time() . '_ktp_' . uniqid() . '.' . $ext;
        $upload_path = '../uploads/ktp/';
        if (!file_exists($upload_path)) mkdir($upload_path, 0777, true);
        if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $upload_path . $new_filename)) {
            $foto_ktp = $new_filename;
        }
    }
}

// Hitung jumlah dibayar
$jumlah_dibayar = ($jenis_pembayaran == 'lunas') ? $pesanan['total_harga'] : round($pesanan['total_harga'] * 0.3);

// Update status pesanan
$status_baru = ($jenis_pembayaran == 'lunas') ? 'menunggu_konfirmasi' : 'dp_dibayar';
$sql = "UPDATE pesanan SET status = ?, jenis_pembayaran = ? WHERE kode_pesanan = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$status_baru, $jenis_pembayaran, $kode_pesanan]);

// Buat kode pembayaran unik
$kode_pembayaran = 'PY-' . date('Ymd') . '-' . rand(1000, 9999);

// Simpan ke tabel pembayaran (sesuai struktur database)
$sql = "INSERT INTO pembayaran (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, foto_ktp, catatan, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu')";
$stmt = $pdo->prepare($sql);
$stmt->execute([$pesanan_id, $kode_pembayaran, $metode_pembayaran, $jumlah_dibayar, $bukti_transfer, $foto_ktp, $catatan]);

$_SESSION['notif_umum'] = "Pembayaran berhasil dikirim! Menunggu konfirmasi admin.";
$_SESSION['notif_umum_type'] = "success";
header("Location: pesanan_saya.php");
exit();
?>