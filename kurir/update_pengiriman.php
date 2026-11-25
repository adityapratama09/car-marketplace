<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['kurir_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id = $_POST['id'] ?? 0;
$status = $_POST['status'] ?? '';

if ($id && $status) {
    if ($status == 'dalam_perjalanan') {
        $stmt = $pdo->prepare("UPDATE pengiriman SET status = ?, tgl_diambil = NOW() WHERE id = ? AND kurir_id = ?");
        $stmt->execute([$status, $id, $_SESSION['kurir_id']]);
        
        // Update status kurir menjadi sedang_antar
        $pdo->prepare("UPDATE kurir SET status = 'sedang_antar' WHERE id = ?")->execute([$_SESSION['kurir_id']]);
        
    } elseif ($status == 'sampai_tujuan') {
        $stmt = $pdo->prepare("UPDATE pengiriman SET status = 'selesai', tgl_sampai = NOW() WHERE id = ? AND kurir_id = ?");
        $stmt->execute([$id, $_SESSION['kurir_id']]);
        
        // Update status kurir kembali ke aktif
        $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE id = ?")->execute([$_SESSION['kurir_id']]);
        
        // Update status pesanan menjadi selesai
        $stmt = $pdo->prepare("SELECT pesanan_id FROM pengiriman WHERE id = ?");
        $stmt->execute([$id]);
        $pesanan_id = $stmt->fetchColumn();
        $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?")->execute([$pesanan_id]);
    }
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>