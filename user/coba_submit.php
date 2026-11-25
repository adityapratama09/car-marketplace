<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Harus login");
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $merek = $_POST['merek'] ?? '';
    $model = $_POST['model'] ?? '';
    $tahun = $_POST['tahun'] ?? '';
    $warna = $_POST['warna'] ?? '';
    $transmisi = $_POST['transmisi'] ?? '';
    $harga = $_POST['harga'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    
    $foto = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $foto = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/" . $foto);
    }
    
    $kode_transaksi = 'PW-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $stmt = $pdo->prepare("INSERT INTO penjualan_mobil (kode_transaksi, penjual_id, merek, model, tahun, warna, transmisi, deskripsi, total_harga, status, tanggal_transaksi, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)");
    
    if ($stmt->execute([$kode_transaksi, $user_id, $merek, $model, $tahun, $warna, $transmisi, $deskripsi, $harga, $foto])) {
        echo "✅ BERHASIL! Kode: " . $kode_transaksi;
    } else {
        echo "❌ GAGAL!<br>";
        echo "Error: " . print_r($stmt->errorInfo(), true);
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Submit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <div class="container">
        <h3>Test Submit Penjualan Mobil</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-2">
                <label>Merek</label>
                <input type="text" name="merek" class="form-control" required>
            </div>
            <div class="mb-2">
                <label>Model</label>
                <input type="text" name="model" class="form-control" required>
            </div>
            <div class="mb-2">
                <label>Tahun</label>
                <input type="number" name="tahun" class="form-control" required>
            </div>
            <div class="mb-2">
                <label>Warna</label>
                <input type="text" name="warna" class="form-control">
            </div>
            <div class="mb-2">
                <label>Transmisi</label>
                <select name="transmisi" class="form-control">
                    <option value="manual">Manual</option>
                    <option value="otomatis">Otomatis</option>
                </select>
            </div>
            <div class="mb-2">
                <label>Harga</label>
                <input type="number" name="harga" class="form-control" required>
            </div>
            <div class="mb-2">
                <label>Deskripsi</label>
                <textarea name="deskripsi" class="form-control"></textarea>
            </div>
            <div class="mb-2">
                <label>Foto</label>
                <input type="file" name="foto" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Submit</button>
        </form>
    </div>
</body>
</html>