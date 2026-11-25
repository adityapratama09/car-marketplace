<?php
// Fungsi kirim notifikasi ke user tertentu
function kirimNotifikasi($pdo, $user_id, $judul, $pesan, $link = null) {
    $stmt = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, link) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$user_id, $judul, $pesan, $link]);
}

// Fungsi kirim notifikasi ke semua admin
function kirimNotifikasiKeAdmin($pdo, $judul, $pesan, $link = null) {
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    foreach ($admins as $admin) {
        kirimNotifikasi($pdo, $admin['user_id'], $judul, $pesan, $link);
    }
}

// Fungsi kirim notifikasi ke penjual
function kirimNotifikasiKePenjual($pdo, $mobil_id, $judul, $pesan, $link = null) {
    $stmt = $pdo->prepare("SELECT penjual_id FROM mobil WHERE id = ?");
    $stmt->execute([$mobil_id]);
    $penjual = $stmt->fetch();
    
    if ($penjual) {
        kirimNotifikasi($pdo, $penjual['penjual_id'], $judul, $pesan, $link);
    }
}
?>