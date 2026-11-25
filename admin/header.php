<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

// Cek autentikasi admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$stmt = $pdo->prepare("SELECT username, role, email FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin_user = $stmt->fetch();

if (!$admin_user || strtolower(trim($admin_user['role'])) != 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// Hitung notifikasi pending untuk badge top-bar
$notif_verifikasi = $pdo->query("SELECT COUNT(*) FROM penjualan_mobil WHERE status = 'pending'")->fetchColumn() ?: 0;
$notif_pembayaran = $pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status = 'menunggu'")->fetchColumn() ?: 0;

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Dashboard' ?> - EXPT Auto HQ</title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables, SweetAlert2 & Chart.js -->
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --ex-bg-main: #0d0e12;
            --ex-bg-sidebar: #12141a;
            --ex-bg-card: #161821;
            --ex-bg-input: #1d202b;
            --ex-border: #242736;
            --ex-purple: #8b84f8;
            --ex-purple-hover: #776ff2;
            --ex-purple-soft: rgba(139, 132, 248, 0.14);
            --ex-green: #22c55e;
            --ex-orange: #f59e0b;
            --ex-red: #ef4444;
            --ex-text-light: #f8fafc;
            --ex-text-muted: #7c8296;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--ex-bg-main);
            color: var(--ex-text-light);
            overflow-x: hidden;
        }

        /* SIDEBAR MATTE OBSIDIAN ALA EXPT */
        .sidebar {
            width: 255px;
            height: 100vh;
            background-color: var(--ex-bg-sidebar);
            border-right: 1px solid var(--ex-border);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-brand {
            padding: 24px 22px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo-box {
            width: 34px;
            height: 34px;
            background: var(--ex-purple);
            color: #0d0e12;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
        }

        /* STORE SWITCHER BOX */
        .store-switcher {
            margin: 6px 18px 16px;
            background: var(--ex-bg-input);
            border: 1px solid var(--ex-border);
            border-radius: 12px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--ex-text-light);
            font-size: 12.5px;
            font-weight: 600;
        }

        .sidebar-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 4px 18px;
        }

        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: var(--ex-border); border-radius: 10px; }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 11px 16px;
            color: var(--ex-text-muted);
            text-decoration: none;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 4px;
            transition: all 0.2s ease;
        }

        .sidebar-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.03);
        }

        /* MENU AKTIF: ROUNDED LAVENDER SOLID */
        .sidebar-link.active {
            background: var(--ex-purple);
            color: #0d0e12;
            font-weight: 700;
            box-shadow: 0 4px 16px rgba(139, 132, 248, 0.28);
        }

        .sidebar-link.active i {
            color: #0d0e12;
        }

        .sidebar-divider {
            height: 1px;
            background: var(--ex-border);
            margin: 14px 6px;
        }

        /* KARTU BANNER BAWAH SIDEBAR */
        .sidebar-promo-card {
            margin: 12px 18px 20px;
            background: linear-gradient(135deg, #9a94ff 0%, #6c63ff 100%);
            border-radius: 16px;
            padding: 16px;
            color: #0d0e12;
            position: relative;
            overflow: hidden;
        }

        /* MAIN WRAPPER & TOPBAR */
        .main-wrapper {
            margin-left: 255px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .top-bar {
            background-color: var(--ex-bg-main);
            border-bottom: 1px solid var(--ex-border);
            padding: 16px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .search-bar-ex {
            background: var(--ex-bg-card);
            border: 1px solid var(--ex-border);
            border-radius: 12px;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            width: 320px;
            max-width: 100%;
        }

        .search-bar-ex input {
            background: transparent;
            border: none;
            color: var(--ex-text-light);
            font-size: 13px;
            width: 100%;
            outline: none;
        }

        .search-bar-ex input::placeholder {
            color: var(--ex-text-muted);
        }

        .top-action-btn {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: var(--ex-bg-card);
            border: 1px solid var(--ex-border);
            color: var(--ex-text-light);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            position: relative;
            transition: all 0.2s;
        }

        .top-action-btn:hover {
            border-color: var(--ex-purple);
            color: var(--ex-purple);
        }

        .badge-count {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 50px;
            color: #0d0e12;
        }

        .content-area {
            padding: 24px 28px;
            flex: 1;
        }

        /* TOMBOL AKSI GLOBAL */
        .btn-ex-purple {
            background: var(--ex-purple);
            color: #0d0e12;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            padding: 8px 16px;
            font-size: 13px;
            transition: all 0.2s;
        }

        .btn-ex-purple:hover {
            background: var(--ex-purple-hover);
            color: #0d0e12;
        }

        @media (max-width: 991.98px) {
            .sidebar { margin-left: -255px; }
            .sidebar.show { margin-left: 0; }
            .main-wrapper { margin-left: 0; }
            .search-bar-ex { width: 190px; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <div class="brand-logo-box"><i class="bi bi-car-front-fill"></i></div>
        <span class="fw-bold fs-5 text-white" style="letter-spacing: 0.5px;">EXPT <span style="color: var(--ex-purple); font-size: 12px;">AUTO</span></span>
    </div>

    <!-- CABANG / SHOWROOM SELECTOR -->
    <div class="store-switcher">
        <span class="d-flex align-items-center gap-2"><i class="bi bi-building text-secondary"></i> MobilKu HQ</span>
        <i class="bi bi-chevron-expand text-secondary small"></i>
    </div>

    <div class="sidebar-scroll">
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="sidebar-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-grid-fill"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="mobil.php" class="sidebar-link <?= $current_page == 'mobil.php' ? 'active' : '' ?>">
                    <i class="bi bi-bag-fill"></i> Products / Mobil
                </a>
            </li>
            <li>
                <a href="pesanan.php" class="sidebar-link <?= $current_page == 'pesanan.php' ? 'active' : '' ?>">
                    <i class="bi bi-receipt"></i> Data Pesanan
                </a>
            </li>
            <li>
                <a href="penjualan.php" class="sidebar-link <?= $current_page == 'penjualan.php' ? 'active' : '' ?>">
                    <i class="bi bi-clipboard-check"></i> Verifikasi Unit
                </a>
            </li>
            <li>
                <a href="pembayaran_pembeli.php" class="sidebar-link <?= $current_page == 'pembayaran_pembeli.php' ? 'active' : '' ?>">
                    <i class="bi bi-credit-card-2-back"></i> Billing / Pembeli
                </a>
            </li>
            <li>
                <a href="pembayaran_penjual.php" class="sidebar-link <?= $current_page == 'pembayaran_penjual.php' ? 'active' : '' ?>">
                    <i class="bi bi-cash-stack"></i> Bayar Penjual
                </a>
            </li>
            <li>
                <a href="pengiriman.php" class="sidebar-link <?= $current_page == 'pengiriman.php' ? 'active' : '' ?>">
                    <i class="bi bi-truck"></i> Pengiriman
                </a>
            </li>
            <li>
                <a href="users.php" class="sidebar-link <?= $current_page == 'users.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i> Audience / Users
                </a>
            </li>

            <div class="sidebar-divider"></div>

            <li>
                <a href="laporan.php" class="sidebar-link <?= $current_page == 'laporan.php' ? 'active' : '' ?>">
                    <i class="bi bi-bar-chart-line"></i> Analytics Report
                </a>
            </li>
            <li>
                <a href="../logout.php" class="sidebar-link text-danger" onclick="return confirm('Keluar dari sistem Admin?')">
                    <i class="bi bi-box-arrow-left"></i> Keluar Sistem
                </a>
            </li>
        </ul>
    </div>

    <!-- KARTU SHOWROOM PROMO DI BAWAH SIDEBAR -->
    <div class="sidebar-promo-card">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-bold small" style="line-height: 1.2;">Live Showroom</div>
                <div style="font-size: 11px; opacity: 0.85;" class="mt-1">Lihat tampilan katalog publik</div>
            </div>
            <i class="bi bi-megaphone-fill fs-4"></i>
        </div>
        <a href="../index.php" target="_blank" class="btn btn-dark btn-sm w-100 rounded-pill mt-3 fw-bold" style="font-size: 11.5px;">
            Buka Website &rarr;
        </a>
    </div>
</aside>

<!-- MAIN WRAPPER -->
<div class="main-wrapper">
    <!-- TOP NAVBAR -->
    <header class="top-bar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-dark d-lg-none border-secondary" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                <i class="bi bi-list fs-5"></i>
            </button>
            <form action="mobil.php" method="GET" class="search-bar-ex d-none sm-flex">
                <i class="bi bi-search text-secondary"></i>
                <input type="text" name="search" placeholder="Search your needs...">
            </form>
        </div>

        <div class="d-flex align-items-center gap-3">
            <a href="laporan.php" class="text-decoration-none small fw-semibold d-none md-inline-flex align-items-center gap-2" style="color: var(--ex-text-muted);">
                <i class="bi bi-download"></i> Export report
            </a>

            <a href="penjualan.php" class="top-action-btn" title="Inspeksi Unit Pending">
                <i class="bi bi-clipboard-data"></i>
                <?php if($notif_verifikasi > 0): ?>
                    <span class="badge-count" style="background: var(--ex-green);"><?= $notif_verifikasi ?></span>
                <?php endif; ?>
            </a>

            <a href="pembayaran_pembeli.php" class="top-action-btn" title="Verifikasi Pembayaran">
                <i class="bi bi-bell"></i>
                <?php if($notif_pembayaran > 0): ?>
                    <span class="badge-count" style="background: var(--ex-orange);"><?= $notif_pembayaran ?></span>
                <?php endif; ?>
            </a>

            <!-- PROFIL ADMIN KANAN ATAS -->
            <div class="d-flex align-items-center gap-2 ps-2" style="border-left: 1px solid var(--ex-border);">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px; background: var(--ex-purple); color: #0d0e12; font-size: 14px;">
                    <?= strtoupper(substr($admin_user['username'] ?? 'A', 0, 1)) ?>
                </div>
                <div class="d-none sm-block" style="line-height: 1.2;">
                    <div class="fw-bold text-white" style="font-size: 13px;"><?= htmlspecialchars($admin_user['username'] ?? 'Admin') ?></div>
                    <small style="color: var(--ex-text-muted); font-size: 11px;">Administrator</small>
                </div>
            </div>
        </div>
    </header>

    <!-- CONTENT START -->
    <main class="content-area">