<?php
// ==================== PALING ATAS, SEBELUM APAPUN ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Inisialisasi notifikasi
if (!isset($_SESSION['daftar_notif'])) {
    $_SESSION['daftar_notif'] = [];
}
if (!isset($_SESSION['total_notif'])) {
    $_SESSION['total_notif'] = 0;
}

// Hapus notifikasi
if (isset($_GET['hapus_notif'])) {
    $_SESSION['daftar_notif'] = [];
    $_SESSION['total_notif'] = 0;
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit();
}

require_once '../config/database.php';

$title = $title ?? 'Dashboard';
$current_page = basename($_SERVER['PHP_SELF']);
$user_id = $_SESSION['user_id'];

// Hitung notifikasi
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penjualan_mobil WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$notif_penawaran = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pesanan WHERE pembeli_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$notif_pesanan = $stmt->fetch()['total'];

// ==================== AKHIR KODE PHP, MULAI HTML ====================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - MobilKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{background:#f3f4f6;font-family:'Segoe UI',sans-serif}
        .navbar-custom{background:white;box-shadow:0 2px 10px rgba(0,0,0,0.1);padding:12px 0;position:sticky;top:0;z-index:1000}
        .logo{font-size:24px;font-weight:bold;color:#00a884;text-decoration:none}
        .sidebar{background:white;min-height:calc(100vh - 70px);box-shadow:2px 0 10px rgba(0,0,0,0.05);padding:20px 0}
        .sidebar-section{margin-bottom:25px}
        .sidebar-title{font-size:12px;font-weight:bold;color:#9ca3af;text-transform:uppercase;padding:0 20px;margin-bottom:10px}
        .sidebar-menu{list-style:none;padding:0;margin:0}
        .sidebar-menu a{display:flex;align-items:center;padding:10px 20px;color:#4a5568;text-decoration:none;border-radius:10px;margin:0 10px}
        .sidebar-menu a:hover{background:#e8f5e9;color:#00a884}
        .sidebar-menu .active{background:#00a884;color:white}
        .sidebar-menu a i{width:25px;margin-right:10px}
        .badge-notif{background:#ef4444;color:white;border-radius:20px;padding:2px 8px;font-size:11px;margin-left:auto}
        .badge-notif-warning{background:#f59e0b;color:white;border-radius:20px;padding:2px 8px;font-size:11px;margin-left:auto}
        .main-content{padding:20px}
        .footer{background:white;padding:20px 0;margin-top:30px;border-top:1px solid #e0e0e0}
        hr{margin:15px 20px;border-color:#e5e7eb}
    </style>
</head>
<body>
<nav class="navbar-custom">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <a href="dashboard.php" class="logo"><i class="bi bi-car-front"></i> MobilKu</a>
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if(isset($_SESSION['total_notif']) && $_SESSION['total_notif'] > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $_SESSION['total_notif'] ?></span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="width:320px">
                        <?php if(!empty($_SESSION['daftar_notif'])): ?>
                            <?php foreach($_SESSION['daftar_notif'] as $notif): ?>
                            <li><a class="dropdown-item" href="<?= $notif['link'] ?>"><div class="d-flex justify-content-between"><small class="fw-bold"><?= $notif['judul'] ?></small><small class="text-muted"><?= $notif['waktu'] ?></small></div><div class="small"><?= $notif['pesan'] ?></div></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endforeach; ?>
                            <li><a class="dropdown-item text-center text-primary" href="?hapus_notif=1">Hapus Semua</a></li>
                        <?php else: ?>
                            <li><a class="dropdown-item text-center text-muted" href="#">Tidak ada notifikasi</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['nama']) ?></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar">
            <div class="sidebar-section">
                <div class="sidebar-title"><i class="bi bi-cart"></i> MEMBELI</div>
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>"><i class="bi bi-grid"></i> Cari Mobil</a></li>
                    <li><a href="pesanan.php" class="<?= $current_page == 'pesanan.php' ? 'active' : '' ?>"><i class="bi bi-receipt"></i> Pesanan Saya<?php if($notif_pesanan > 0): ?><span class="badge-notif"><?= $notif_pesanan ?></span><?php endif; ?></a></li>
                    <li><a href="pembayaran.php" class="<?= $current_page == 'pembayaran.php' ? 'active' : '' ?>"><i class="bi bi-credit-card"></i> Riwayat Pembayaran</a></li>
                </ul>
            </div>
            <hr>
            <div class="sidebar-section">
                <div class="sidebar-title"><i class="bi bi-shop"></i> MENJUAL</div>
                <ul class="sidebar-menu">
                    <li><a href="penjualan.php" class="<?= $current_page == 'penjualan.php' ? 'active' : '' ?>"><i class="bi bi-plus-circle"></i> Jual Mobil</a></li>
                </ul>
            </div>
        </div>
        <div class="col-md-10 main-content">