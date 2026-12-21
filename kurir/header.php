<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['kurir_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once '../config/database.php';

$kurir_id = $_SESSION['kurir_id'];
$stmt = $pdo->prepare("SELECT k.*, u.username, u.email FROM kurir k JOIN users u ON k.user_id = u.user_id WHERE k.id = ?");
$stmt->execute([$kurir_id]);
$kurir = $stmt->fetch();

$title = $title ?? 'Dashboard Kurir';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - Kurir MobilKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #f59e0b;
            --primary-dark: #d97706;
        }
        body {
            background: #fef3c7;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            z-index: 100;
        }
        .sidebar-brand {
            padding: 20px;
            text-align: center;
            color: white;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar-brand i {
            font-size: 40px;
        }
        .sidebar-brand h5 {
            margin-top: 10px;
            font-weight: bold;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 12px 20px;
            margin: 5px 10px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.2);
            color: white;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            background: white;
            color: #d97706;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        .top-bar {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .card-stats {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        .card-stats:hover {
            transform: translateY(-5px);
        }
        .card-stats .number {
            font-size: 32px;
            font-weight: bold;
            color: var(--primary);
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar-brand h5, .sidebar span {
                display: none;
            }
            .main-content {
                margin-left: 70px;
            }
            .sidebar .nav-link i {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-truck"></i>
            <h5>Kurir<br>MobilKu</h5>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
            </a>
            <a href="pengiriman.php" class="nav-link <?= $current_page == 'pengiriman.php' ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i> <span>Pengiriman</span>
            </a>
            <a href="riwayat.php" class="nav-link <?= $current_page == 'riwayat.php' ? 'active' : '' ?>">
                <i class="bi bi-clock-history"></i> <span>Riwayat</span>
            </a>
            <a href="profil.php" class="nav-link <?= $current_page == 'profil.php' ? 'active' : '' ?>">
                <i class="bi bi-person"></i> <span>Profil</span>
            </a>
            <a href="../logout.php" class="nav-link text-white">
                <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h5 class="mb-0"><i class="bi bi-truck"></i> <?= $title ?></h5>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($kurir['nama_lengkap'] ?? $kurir['username']) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person"></i> Profil</a></li>
                    <li><a class="dropdown-item" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                </ul>
            </div>
        </div>