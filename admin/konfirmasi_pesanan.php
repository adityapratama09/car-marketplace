<?php
require_once '../config/database.php';
session_start();

if ($_SESSION['role'] != 'admin') {
    header("Location: ../user/login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$aksi = $_GET['aksi'] ?? '';

if ($aksi == 'konfirmasi') {
    $stmt = $pdo->prepare("
        UPDATE pesanan 
        SET status_konfirmasi = 'dikonfirmasi', 
            tanggal_konfirmasi = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$id]);
    header("Location: pesanan_masuk.php?msg=confirmed");
} elseif ($aksi == 'tolak') {
    $stmt = $pdo->prepare("
        UPDATE pesanan 
        SET status_konfirmasi = 'ditolak' 
        WHERE id = ?
    ");
    $stmt->execute([$id]);
    header("Location: pesanan_masuk.php?msg=rejected");
} else {
    header("Location: pesanan_masuk.php");
}
?>