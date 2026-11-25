<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Harus login");
}

$user_id = $_SESSION['user_id'];
echo "User ID: " . $user_id . "<br><br>";

// Cek apakah user_id ada di tabel users
$stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    die("User ID tidak ditemukan di database!");
} else {
    echo "User ditemukan: " . $user['username'] . "<br><br>";
}

// Data test
$kode = 'TEST-' . date('Ymd') . '-' . rand(1000, 9999);
$merek = "Toyota";
$model = "Camry";
$tahun = 2022;
$warna = "Hitam";
$transmisi = "manual";
$deskripsi = "Test deskripsi";
$harga = 500000000;

echo "Mencoba INSERT dengan query:<br>";
echo "INSERT INTO penjualan_mobil (kode_transaksi, penjual_id, merek, model, tahun, warna, transmisi, deskripsi, total_harga, status, tanggal_transaksi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())<br><br>";

$stmt = $pdo->prepare("INSERT INTO penjualan_mobil (kode_transaksi, penjual_id, merek, model, tahun, warna, transmisi, deskripsi, total_harga, status, tanggal_transaksi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");

if ($stmt->execute([$kode, $user_id, $merek, $model, $tahun, $warna, $transmisi, $deskripsi, $harga])) {
    echo "<span style='color:green'>✅ BERHASIL! ID: " . $pdo->lastInsertId() . "</span><br>";
    echo "Kode: " . $kode;
} else {
    echo "<span style='color:red'>❌ GAGAL!</span><br>";
    echo "Error: <pre>";
    print_r($stmt->errorInfo());
    echo "</pre>";
}
?>