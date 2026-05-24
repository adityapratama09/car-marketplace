<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}
require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?= $title ?? 'Dashboard' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: #1e3c72;
        }
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            background: #2a5298;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            background: #2a5298;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .card-stats {
            border-radius: 10px;
            padding: 20px;
            color: white;
        }
        .main-content {
            background: #f8f9fc;
            min-height: 100vh;
        }
        .top-bar {
            background: white;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .swal2-popup {
            font-size: 14px !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar p-0">
                <div class="text-center py-4">
                    <i class="bi bi-car-front fs-1 text-white"></i>
                    <h4 class="text-white mt-2">Admin Panel</h4>
                    <small class="text-white-50">MobilKu System</small>
                </div>
                <hr class="border-light">
                <ul class="nav flex-column px-2">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="mobil.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'mobil.php' ? 'active' : '' ?>">
                            <i class="bi bi-car-front"></i> Data Mobil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pesanan.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pesanan.php' ? 'active' : '' ?>">
                            <i class="bi bi-cart"></i> Data Pesanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="penjualan.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'penjualan.php' ? 'active' : '' ?>">
                            <i class="bi bi-clipboard-check"></i> data Penjualan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="users.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                            <i class="bi bi-people"></i> Data Pengguna
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pembayaran.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pembayaran.php' ? 'active' : '' ?>">
                            <i class="bi bi-credit-card"></i> Pembayaran
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="transaksi.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'transaksi.php' ? 'active' : '' ?>">
                            <i class="bi bi-arrow-repeat"></i> Manajemen Transaksi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="laporan.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : '' ?>">
                            <i class="bi bi-file-text"></i> Laporan
                        </a>
                    </li>
                    <li class="nav-item mt-5">
                        <a href="../logout.php" class="nav-link text-danger">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
            <div class="col-md-10 main-content p-4">
                <div class="top-bar">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><?= $title ?? 'Dashboard' ?></h4>
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?= $_SESSION['nama'] ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>