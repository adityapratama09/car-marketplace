<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Harus login terlebih dahulu. <a href='../login.php'>Login</a>");
}

$user_id = $_SESSION['user_id'];
echo "<h3>User ID: $user_id</h3>";

// Ambil mobil
$stmt = $pdo->query("SELECT id, merek, model, harga FROM mobil WHERE status = 'tersedia' LIMIT 1");
$mobil = $stmt->fetch();

if (!$mobil) {
    die("Tidak ada mobil tersedia. Silakan tambah mobil melalui admin.");
}

echo "<h3>Mobil: {$mobil['merek']} {$mobil['model']} - Rp " . number_format($mobil['harga'], 0, ',', '.') . "</h3>";

// Buat pesanan
$kode_pesanan = 'PS-' . date('Ymd') . '-' . rand(1000, 9999);

$stmt = $pdo->prepare("
    INSERT INTO pesanan (kode_pesanan, pembeli_id, mobil_id, total_harga, status, tanggal_pesanan) 
    VALUES (?, ?, ?, ?, 'pending', NOW())
");

if ($stmt->execute([$kode_pesanan, $user_id, $mobil['id'], $mobil['harga']])) {
    $id_pesanan = $pdo->lastInsertId();
    echo "<h2 style='color:green'>✅ Pesanan BERHASIL dibuat!</h2>";
    echo "<p>ID Pesanan: <strong>$id_pesanan</strong></p>";
    echo "<p>Kode Pesanan: <strong>$kode_pesanan</strong></p>";
    echo "<a href='detail_pesanan.php?id=$id_pesanan' class='btn btn-primary'>Lihat Detail Pesanan</a>";
    
    // Update status mobil
    $stmt = $pdo->prepare("UPDATE mobil SET status_booking = 'dipesan' WHERE id = ?");
    $stmt->execute([$mobil['id']]);
    
} else {
    echo "<h2 style='color:red'>❌ Gagal membuat pesanan!</h2>";
    print_r($stmt->errorInfo());
}
?>