<?php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Akses ditolak!");
}

$id = (int)$_GET['id'];
$mobil_id = (int)$_GET['mobil_id'];

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?")->execute([$id]);
    $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$mobil_id]);
    $pdo->commit();
    header("Location: pesanan_saya.php?msg=hangus");
} catch (Exception $e) {
    $pdo->rollBack();
    header("Location: pesanan_saya.php?msg=error");
}
?>