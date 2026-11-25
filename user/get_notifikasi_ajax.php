<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['notifikasi' => [], 'unread_count' => 0]);
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil 5 notifikasi terbaru
$stmt = $pdo->prepare("
    SELECT * FROM notifikasi 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$notifikasi = $stmt->fetchAll();

// Hitung belum dibaca
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND is_dibaca = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetch()['total'];

echo json_encode([
    'notifikasi' => $notifikasi,
    'unread_count' => $unread_count
]);
?>