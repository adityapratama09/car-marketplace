<?php
require_once '../config/database.php';

$mobil = $pdo->query("SELECT id, merek, model, status, stok FROM mobil")->fetchAll();

echo "<h2>Data Mobil</h2>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>ID</th><th>Merek</th><th>Model</th><th>Status</th><th>Stok</th></tr>";
foreach($mobil as $m) {
    echo "<tr>";
    echo "<td>{$m['id']}</td>";
    echo "<td>{$m['merek']}</td>";
    echo "<td>{$m['model']}</td>";
    echo "<td>{$m['status']}</td>";
    echo "<td>{$m['stok']}</td>";
    echo "</tr>";
}
echo "</table>";
?>