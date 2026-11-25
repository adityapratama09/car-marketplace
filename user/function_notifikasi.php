<?php
function kirimNotifikasi($pdo, $user_id, $judul, $pesan, $link = null) {
    $stmt = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, link) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$user_id, $judul, $pesan, $link]);
}

function kirimNotifikasiKeAdmin($pdo, $judul, $pesan, $link = null) {
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    foreach ($admins as $admin) {
        kirimNotifikasi($pdo, $admin['user_id'], $judul, $pesan, $link);
    }
}
?>