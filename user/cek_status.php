<?php
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, kode_pesanan, status, tanggal_konfirmasi 
    FROM pesanan 
    WHERE pembeli_id = ?
");
$stmt->execute([$user_id]);
$data = $stmt->fetchAll();

echo "<h2>Data Pesanan dari Database</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>ID</th><th>Kode</th><th>Status</th><th>Tanggal Konfirmasi</th></tr>";
foreach($data as $row) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['kode_pesanan']}</td>";
    echo "<td><strong>{$row['status']}</strong></td>";
    echo "<td>{$row['tanggal_konfirmasi']}</td>";
    echo "</tr>";
}
echo "</table>";
?>