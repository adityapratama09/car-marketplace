<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajukan_refund'])) {
    $pesanan_id = $_POST['pesanan_id'];
    $alasan_refund = $_POST['alasan_refund'];
    $no_rekening = $_POST['no_rekening'];
    $user_id = $_SESSION['user_id'];
    
    // Cek apakah pesanan milik user
    $stmt = $pdo->prepare("SELECT * FROM pesanan WHERE id = ? AND pembeli_id = ?");
    $stmt->execute([$pesanan_id, $user_id]);
    $pesanan = $stmt->fetch();
    
    if (!$pesanan) {
        $_SESSION['notif_umum'] = "Pesanan tidak ditemukan";
        $_SESSION['notif_umum_type'] = "danger";
        header("Location: pesanan_saya.php");
        exit();
    }
    
    // Simpan refund
    $stmt = $pdo->prepare("INSERT INTO refund (pesanan_id, user_id, alasan_refund, no_rekening, status) VALUES (?, ?, ?, ?, 'pending')");
    
    if ($stmt->execute([$pesanan_id, $user_id, $alasan_refund, $no_rekening])) {
        $_SESSION['notif_umum'] = "Refund berhasil diajukan! Menunggu verifikasi admin.";
        $_SESSION['notif_umum_type'] = "success";
    } else {
        $_SESSION['notif_umum'] = "Gagal mengajukan refund";
        $_SESSION['notif_umum_type'] = "danger";
    }
    
    header("Location: pesanan_saya.php");
    exit();
}
?>