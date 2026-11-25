<?php
require_once 'config/database.php';

// ============================================
// RESET PASSWORD ADMIN
// ============================================

$email = 'admin@car.com';
$new_password = 'admin123';
$hashed_password = md5($new_password);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Reset Password Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7fb; padding: 50px; }
        .container { max-width: 600px; margin: auto; background: white; border-radius: 15px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { background: #e8f5e9; padding: 15px; border-radius: 10px; margin: 20px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 8px; margin-top: 10px; }
        .btn:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; }
    </style>
</head>
<body>
<div class='container'>";

// Cek apakah admin ada
$stmt = $pdo->prepare("SELECT user_id, username, email, role FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$email]);
$admin = $stmt->fetch();

if ($admin) {
    // Update password
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    if ($stmt->execute([$hashed_password, $email])) {
        echo "<h2 class='success'>✅ Password admin berhasil direset!</h2>";
        echo "<div class='info'>";
        echo "<p><strong>Email:</strong> " . $admin['email'] . "</p>";
        echo "<p><strong>Username:</strong> " . $admin['username'] . "</p>";
        echo "<p><strong>Password baru:</strong> <code style='background:#f0f0f0;padding:5px 10px;border-radius:5px;'>admin123</code></p>";
        echo "</div>";
        echo "<hr>";
        echo "<a href='login.php' class='btn'>🔐 Login Sekarang</a>";
    } else {
        echo "<h2 class='error'>❌ Gagal reset password!</h2>";
    }
} else {
    // Buat admin baru (tanpa no_teip)
    $username = 'Administrator';
    $email = 'admin@car.com';
    $password = $hashed_password;
    $role = 'admin';
    $alamat = 'Jakarta Pusat';
    
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, role, alamat, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    if ($stmt->execute([$username, $email, $password, $role, $alamat])) {
        echo "<h2 class='success'>✅ Admin berhasil dibuat!</h2>";
        echo "<div class='info'>";
        echo "<p><strong>Email:</strong> admin@car.com</p>";
        echo "<p><strong>Username:</strong> Administrator</p>";
        echo "<p><strong>Password:</strong> <code style='background:#f0f0f0;padding:5px 10px;border-radius:5px;'>admin123</code></p>";
        echo "</div>";
        echo "<hr>";
        echo "<a href='login.php' class='btn'>🔐 Login Sekarang</a>";
    } else {
        echo "<h2 class='error'>❌ Gagal membuat admin!</h2>";
        echo "<pre>";
        print_r($stmt->errorInfo());
        echo "</pre>";
    }
}

// Tampilkan semua user (tanpa no_teip)
echo "<hr>";
echo "<h3>📋 Daftar Semua User</h3>";
$stmt = $pdo->query("SELECT user_id, username, email, role, created_at FROM users ORDER BY user_id");
$all_users = $stmt->fetchAll();

if (count($all_users) > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Tanggal Daftar</th></tr>";
    foreach ($all_users as $user) {
        echo "<tr>";
        echo "<td>" . $user['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "<td>" . $user['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Belum ada user selain admin.</p>";
}

echo "</div></body></html>";
?>