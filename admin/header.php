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

// Hitung antrean notifikasi untuk badge sidebar & top-bar
// Pesanan Masuk HANYA menghitung booking awal baru & pengajuan refund (BUKAN 'diproses'/'dipesan' setelah DP)
$notif_pesanan = $pdo->query("
    SELECT COUNT(*) FROM pesanan 
    WHERE LOWER(TRIM(COALESCE(status, ''))) IN ('menunggu_pembayaran', 'menunggu_konfirmasi', 'pending', 'booking')
       OR LOWER(TRIM(COALESCE(refund_status, ''))) = 'pending'
")->fetchColumn() ?: 0;

// Pembayaran Pembeli HANYA menghitung pembayaran DP 30% / Pelunasan yang menunggu verifikasi (bukan booking awal)
$notif_pembayaran = $pdo->query("
    SELECT COUNT(*) FROM pembayaran pay
    JOIN pesanan p ON pay.pesanan_id = p.id
    WHERE LOWER(TRIM(COALESCE(pay.status, ''))) IN ('menunggu', 'pending', '')
      AND LOWER(TRIM(COALESCE(p.status, ''))) NOT IN ('menunggu_pembayaran', 'menunggu_konfirmasi', 'pending', 'booking', 'batal', 'ditolak', 'hangus')
      AND pay.id > (
          SELECT MIN(p_awal.id) 
          FROM pembayaran p_awal 
          WHERE p_awal.pesanan_id = pay.pesanan_id
      )
")->fetchColumn() ?: 0;

$notif_pengiriman = $pdo->query("
    SELECT COUNT(*) FROM pengiriman 
    WHERE kurir_id IS NULL OR status = 'menunggu_kurir'
")->fetchColumn() ?: 0;

$notif_verifikasi = $pdo->query("SELECT COUNT(*) FROM penjualan_mobil WHERE status = 'pending'")->fetchColumn() ?: 0;

$notif_pencairan = $pdo->query("
    SELECT COUNT(*) FROM penjualan_mobil 
    WHERE status = 'selesai' AND (status_pembayaran_penjual IS NULL OR status_pembayaran_penjual != 'dibayar')
")->fetchColumn() ?: 0;

$total_notif_topbar = $notif_pesanan + $notif_pembayaran + $notif_pengiriman;
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Dashboard' ?> - MobilKu Prestige</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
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
            padding: 22px 20px 14px;
            display: flex;
            align-items: center;
            gap: 13px;
            text-decoration: none;
            transition: opacity 0.2s ease;
        }

        .sidebar-brand:hover { opacity: 0.92; }

        .brand-crest {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            background: radial-gradient(circle at 25% 20%, rgba(139, 132, 248, 0.26) 0%, rgba(22, 24, 33, 0.95) 75%);
            border: 1px solid rgba(139, 132, 248, 0.38);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            position: relative;
        }

        .brand-wordmark { display: flex; flex-direction: column; line-height: 1; }
        .brand-name {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            background: linear-gradient(135deg, #ffffff 30%, #c4b5fd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .brand-tagline {
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 2.2px;
            text-transform: uppercase;
            color: var(--ex-text-muted);
            margin-top: 5px;
        }

        .store-switcher {
            margin: 6px 18px 14px;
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

        .sidebar-scroll { flex: 1; overflow-y: auto; padding: 4px 18px; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: var(--ex-border); border-radius: 10px; }

        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-section-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            color: var(--ex-text-muted);
            padding: 14px 14px 6px;
            opacity: 0.85;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            color: var(--ex-text-muted);
            text-decoration: none;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 3px;
            transition: all 0.2s ease;
        }

        .sidebar-link-left { display: flex; align-items: center; gap: 10px; }
        .sidebar-link:hover { color: #ffffff; background: rgba(255, 255, 255, 0.04); }
        .sidebar-link.active {
            background: var(--ex-purple);
            color: #0d0e12;
            font-weight: 700;
            box-shadow: 0 4px 16px rgba(139, 132, 248, 0.28);
        }
        .sidebar-link.active i { color: #0d0e12; }

        .notif-dot-red {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.25);
            display: inline-block;
            flex-shrink: 0;
            animation: pulseRed 1.8s infinite;
        }

        @keyframes pulseRed {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.65); }
            70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        .sidebar-badge-red {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 50px;
            background: #ef4444;
            color: #ffffff;
            line-height: 1.2;
        }
        .sidebar-link.active .sidebar-badge-red { background: #0d0e12; color: #ffffff; }

        .sidebar-divider { height: 1px; background: var(--ex-border); margin: 12px 6px; }
        .sidebar-promo-card {
            margin: 12px 18px 20px;
            background: linear-gradient(135deg, #9a94ff 0%, #6c63ff 100%);
            border-radius: 16px;
            padding: 16px;
            color: #0d0e12;
            position: relative;
            overflow: hidden;
        }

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
        .search-bar-ex input::placeholder { color: var(--ex-text-muted); }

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
        .top-action-btn:hover { border-color: var(--ex-purple); color: var(--ex-purple); }

        .badge-count-red {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 50px;
            background: #ef4444;
            color: #ffffff;
        }

        .content-area { padding: 24px 28px; flex: 1; }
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
        .btn-ex-purple:hover { background: var(--ex-purple-hover); color: #0d0e12; }

        @media (max-width: 991.98px) {
            .sidebar { margin-left: -255px; }
            .sidebar.show { margin-left: 0; }
            .main-wrapper { margin-left: 0; }
            .search-bar-ex { width: 190px; }
        }
    </style>
</head>
<body>

<aside class="sidebar" id="adminSidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <div class="brand-crest">
            <svg width="26" height="26" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="mkMetal" x1="4" y1="6" x2="28" y2="26" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="55%" stop-color="#C4B5FD"/>
                        <stop offset="100%" stop-color="#8B84F8"/>
                    </linearGradient>
                    <linearGradient id="mkAccent" x1="6" y1="23" x2="26" y2="23" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#8B84F8" stop-opacity="0.15"/>
                        <stop offset="50%" stop-color="#A78BFA"/>
                        <stop offset="100%" stop-color="#38BDF8"/>
                    </linearGradient>
                </defs>
                <path d="M16 2.5L27.5 9.2V22.8L16 29.5L4.5 22.8V9.2L16 2.5Z" stroke="url(#mkMetal)" stroke-width="1.3" stroke-opacity="0.45"/>
                <path d="M8.5 21V11.2L16 17.4L23.5 11.2V21" stroke="url(#mkMetal)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M7.5 24.2H24.5" stroke="url(#mkAccent)" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="brand-wordmark">
            <span class="brand-name">MOBILKU</span>
            <span class="brand-tagline">Prestige HQ</span>
        </div>
    </a>

    <div class="store-switcher">
        <span class="d-flex align-items-center gap-2"><i class="bi bi-building text-secondary"></i> Showroom Pusat</span>
        <i class="bi bi-chevron-expand text-secondary small"></i>
    </div>

    <div class="sidebar-scroll">
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="sidebar-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left"><i class="bi bi-grid-fill"></i> Dashboard</span>
                </a>
            </li>

            <li class="sidebar-section-label">Pembelian (Customer)</li>
            <li>
                <a href="pesanan.php" class="sidebar-link <?= $current_page == 'pesanan.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left">
                        <i class="bi bi-bag-check"></i> Pesanan Masuk
                        <?php if($notif_pesanan > 0): ?><span class="notif-dot-red"></span><?php endif; ?>
                    </span>
                    <?php if($notif_pesanan > 0): ?>
                        <span class="sidebar-badge-red"><?= $notif_pesanan ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="pembayaran_pembeli.php" class="sidebar-link <?= $current_page == 'pembayaran_pembeli.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left">
                        <i class="bi bi-credit-card-2-back"></i> Pembayaran Pembeli
                        <?php if($notif_pembayaran > 0): ?><span class="notif-dot-red"></span><?php endif; ?>
                    </span>
                    <?php if($notif_pembayaran > 0): ?>
                        <span class="sidebar-badge-red"><?= $notif_pembayaran ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="pengiriman.php" class="sidebar-link <?= $current_page == 'pengiriman.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left">
                        <i class="bi bi-truck"></i> Pengiriman & Kurir
                        <?php if($notif_pengiriman > 0): ?><span class="notif-dot-red"></span><?php endif; ?>
                    </span>
                    <?php if($notif_pengiriman > 0): ?>
                        <span class="sidebar-badge-red"><?= $notif_pengiriman ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="sidebar-section-label">Penjualan (Seller & Unit)</li>
            <li>
                <a href="penjualan.php" class="sidebar-link <?= $current_page == 'penjualan.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left">
                        <i class="bi bi-clipboard-check"></i> Verifikasi Jual Mobil
                        <?php if($notif_verifikasi > 0): ?><span class="notif-dot-red"></span><?php endif; ?>
                    </span>
                    <?php if($notif_verifikasi > 0): ?>
                        <span class="sidebar-badge-red"><?= $notif_verifikasi ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="mobil.php" class="sidebar-link <?= $current_page == 'mobil.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left"><i class="bi bi-car-front"></i> Stok & Katalog Mobil</span>
                </a>
            </li>
            <li>
                <a href="pembayaran_penjual.php" class="sidebar-link <?= $current_page == 'pembayaran_penjual.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left">
                        <i class="bi bi-cash-stack"></i> Pencairan Penjual
                        <?php if($notif_pencairan > 0): ?><span class="notif-dot-red"></span><?php endif; ?>
                    </span>
                    <?php if($notif_pencairan > 0): ?>
                        <span class="sidebar-badge-red"><?= $notif_pencairan ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="sidebar-section-label">Sistem & Laporan</li>
            <li>
                <a href="users.php" class="sidebar-link <?= $current_page == 'users.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left"><i class="bi bi-people"></i> Data Pengguna</span>
                </a>
            </li>
            <li>
                <a href="laporan.php" class="sidebar-link <?= $current_page == 'laporan.php' ? 'active' : '' ?>">
                    <span class="sidebar-link-left"><i class="bi bi-bar-chart-line"></i> Laporan Transaksi</span>
                </a>
            </li>

            <div class="sidebar-divider"></div>

            <li>
                <a href="../logout.php" class="sidebar-link text-danger" onclick="return confirm('Keluar dari sistem Admin?')">
                    <span class="sidebar-link-left"><i class="bi bi-box-arrow-left"></i> Keluar Sistem</span>
                </a>
            </li>
        </ul>
    </div>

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

<div class="main-wrapper">
    <header class="top-bar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-dark d-lg-none border-secondary" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                <i class="bi bi-list fs-5"></i>
            </button>
            <form action="mobil.php" method="GET" class="search-bar-ex d-none d-sm-flex">
                <i class="bi bi-search text-secondary"></i>
                <input type="text" name="search" placeholder="Cari stok unit mobil...">
            </form>
        </div>

        <div class="d-flex align-items-center gap-3">
            <a href="laporan.php" class="text-decoration-none small fw-semibold d-none d-md-inline-flex align-items-center gap-2" style="color: var(--ex-text-muted);">
                <i class="bi bi-download"></i> Export report
            </a>

            <a href="pesanan.php" class="top-action-btn" title="Antrean Pesanan & Booking (<?= $notif_pesanan ?>)">
                <i class="bi bi-bag-check"></i>
                <?php if($notif_pesanan > 0): ?>
                    <span class="badge-count-red"><?= $notif_pesanan ?></span>
                <?php endif; ?>
            </a>

            <a href="penjualan.php" class="top-action-btn" title="Verifikasi Jual Mobil (<?= $notif_verifikasi ?>)">
                <i class="bi bi-clipboard-data"></i>
                <?php if($notif_verifikasi > 0): ?>
                    <span class="badge-count-red"><?= $notif_verifikasi ?></span>
                <?php endif; ?>
            </a>

            <a href="pembayaran_pembeli.php" class="top-action-btn" title="Verifikasi Pembayaran Masuk (<?= $notif_pembayaran ?>)">
                <i class="bi bi-bell"></i>
                <?php if($notif_pembayaran > 0): ?>
                    <span class="badge-count-red"><?= $notif_pembayaran ?></span>
                <?php endif; ?>
            </a>

            <div class="d-flex align-items-center gap-2 ps-2" style="border-left: 1px solid var(--ex-border);">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px; background: var(--ex-purple); color: #0d0e12; font-size: 14px;">
                    <?= strtoupper(substr($admin_user['username'] ?? 'A', 0, 1)) ?>
                </div>
                <div class="d-none d-sm-block" style="line-height: 1.2;">
                    <div class="fw-bold text-white" style="font-size: 13px;"><?= htmlspecialchars($admin_user['username'] ?? 'Admin') ?></div>
                    <small style="color: var(--ex-text-muted); font-size: 11px;">Administrator</small>
                </div>
            </div>
        </div>
    </header>

    <main class="content-area">