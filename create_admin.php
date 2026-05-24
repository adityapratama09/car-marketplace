<?php
require_once 'config/database.php';

// Data admin
$nama = 'Administrator';
$username = 'admin';
$email = 'admin@mobilku.com';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$role = 'admin';
$status = 'aktif';

// Cek apakah admin sudah ada
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
$stmt->execute([$email]);
$count = $stmt->fetchColumn();

if ($count == 0) {
    $sql = "INSERT INTO users (nama, username, email, password, role, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$nama, $username, $email, $password, $role, $status])) {
        echo "<h2 style='color:green'>✅ Admin berhasil dibuat!</h2>";
        echo "<p><strong>Email:</strong> admin@mobilku.com</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<a href='login.php' class='btn btn-primary'>Login Sekarang</a>";
    } else {
        echo "<h2 style='color:red'>❌ Gagal membuat admin!</h2>";
    }
} else {
    echo "<h2 style='color:orange'>⚠️ Admin sudah ada!</h2>";
    echo "<a href='login.php' class='btn btn-primary'>Login Sekarang</a>";
}
?>