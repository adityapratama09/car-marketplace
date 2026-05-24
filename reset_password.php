<?php
require_once 'config/database.php';

// Reset password admin
$email = 'admin@mobilku.com';
$new_password = 'admin123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Cek apakah admin ada
$stmt = $pdo->prepare("SELECT id, nama, email FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$email]);
$admin = $stmt->fetch();

if ($admin) {
    // Update password
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    if ($stmt->execute([$hashed_password, $email])) {
        echo "<h2 style='color:green'>✅ Password admin berhasil direset!</h2>";
        echo "<p><strong>Email:</strong> {$admin['email']}</p>";
        echo "<p><strong>Nama:</strong> {$admin['nama']}</p>";
        echo "<p><strong>Password baru:</strong> admin123</p>";
        echo "<hr>";
        echo "<a href='login.php' class='btn btn-primary'>🔐 Login Sekarang</a>";
    } else {
        echo "<h2 style='color:red'>❌ Gagal reset password!</h2>";
    }
} else {
    // Jika admin tidak ada, buat admin baru
    $nama = 'Administrator';
    $username = 'admin';
    $email = 'admin@mobilku.com';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $role = 'admin';
    $status = 'aktif';
    
    $stmt = $pdo->prepare("
        INSERT INTO users (nama, username, email, password, role, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    if ($stmt->execute([$nama, $username, $email, $password, $role, $status])) {
        echo "<h2 style='color:green'>✅ Admin berhasil dibuat!</h2>";
        echo "<p><strong>Email:</strong> admin@mobilku.com</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<hr>";
        echo "<a href='login.php' class='btn btn-primary'>🔐 Login Sekarang</a>";
    } else {
        echo "<h2 style='color:red'>❌ Gagal membuat admin!</h2>";
    }
}
?>