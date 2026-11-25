<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
require_once '../config/database.php';
$title =$title ?? 'Dashboard';
$current_page = basename($_SERVER['PHP_SELF']);
$user_id =$_SESSION['user_id'];

$stmt =$pdo->prepare("SELECT username FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$username =$stmt->fetch()['username'] ?? 'User';

// ========== AMBIL NOTIFIKASI ==========
$stmt =$pdo->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$notifikasi = $stmt->fetchAll();

$stmt =$pdo->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_count =$stmt->fetch()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> — MobilKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --accent: #f97316;
            --accent-hover: #ea580c;
            --accent-soft: rgba(249, 115, 22, 0.14);
            --accent-glow: rgba(249, 115, 22, 0.28);
            --bg-base: #090b10;
            --bg-elevated: #11141d;
            --bg-card: #141824;
            --bg-card-hover: #191e2d;
            --bg-input: #0d1017;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --border-subtle: rgba(255, 255, 255, 0.08);
            --nav-glass: rgba(9, 11, 16, 0.82);
        }

        body.light-mode {
            --bg-base: #f4f5f7;
            --bg-elevated: #ffffff;
            --bg-card: #ffffff;
            --bg-card-hover: #f9fafb;
            --bg-input: #f3f4f6;
            --text-main: #111827;
            --text-muted: #6b7280;
            --border-subtle: rgba(0, 0, 0, 0.08);
            --nav-glass: rgba(255, 255, 255, 0.85);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--bg-base);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        /* ========== PAGE ENTRANCE & REVEAL ANIMATIONS ========== */
        @keyframes pageSlideUp {
            0% { opacity: 0; transform: translateY(18px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .page-stage {
            animation: pageSlideUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .reveal-item {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1), transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .reveal-item.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ========== FLOATING GLASS NAVBAR ========== */
        .navbar-shell {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: var(--nav-glass);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 14px 0;
            transition: all 0.3s ease;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
        }

        .brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: linear-gradient(135deg, #f97316 0%, #c2410c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 18px;
            box-shadow: 0 6px 16px var(--accent-glow);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .brand-mark:hover .brand-badge {
            transform: rotate(-6deg) scale(1.06);
        }

        .brand-name {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: var(--text-main);
        }

        .brand-name span {
            color: var(--accent);
        }

        /* PILL NAVIGATION */
        .nav-pill-group {
            display: flex;
            align-items: center;
            gap: 4px;
            background: var(--bg-elevated);
            padding: 5px;
            border-radius: 999px;
            border: 1px solid var(--border-subtle);
            list-style: none;
            margin: 0;
        }

        .nav-pill-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 18px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.25s ease;
        }

        .nav-pill-link:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.04);
        }

        body.light-mode .nav-pill-link:hover {
            background: rgba(0, 0, 0, 0.04);
        }

        .nav-pill-link.active {
            background: var(--accent);
            color: #ffffff;
            box-shadow: 0 4px 14px var(--accent-glow);
        }

        /* ACTION BUTTONS (THEME, NOTIF, USER) */
        .icon-circle-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--bg-elevated);
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .icon-circle-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-2px);
        }

        .notif-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            background: var(--accent);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--bg-base);
        }

        .notif-dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 340px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
            z-index: 1050;
            display: none;
            overflow: hidden;
        }

        .notif-dropdown-menu.show {
            display: block;
            animation: pageSlideUp 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .notif-header {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-subtle);
            font-weight: 700;
            font-size: 13.5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notif-list {
            max-height: 320px;
            overflow-y: auto;
        }

        .notif-item {
            display: block;
            padding: 13px 18px;
            border-bottom: 1px solid var(--border-subtle);
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .notif-item:hover {
            background: var(--bg-card-hover);
        }

        .notif-item.unread {
            background: var(--accent-soft);
            border-left: 3px solid var(--accent);
        }

        .notif-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 3px;
        }

        .notif-message {
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.4;
            margin-bottom: 4px;
        }

        .notif-time {
            font-size: 10.5px;
            color: var(--text-muted);
            opacity: 0.75;
        }

        .notif-footer {
            padding: 10px;
            text-align: center;
            background: var(--bg-elevated);
        }

        .notif-footer a {
            color: var(--accent);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .user-pill-btn {
            background: var(--bg-elevated);
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            padding: 6px 14px 6px 7px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 13.5px;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .user-pill-btn:hover {
            border-color: var(--accent);
        }

        .user-avatar-dot {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: var(--accent-soft);
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
        }

        .dropdown-menu-modern {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 6px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.4);
            margin-top: 10px !important;
        }

        .dropdown-menu-modern .dropdown-item {
            color: var(--text-main);
            border-radius: 9px;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .dropdown-menu-modern .dropdown-item:hover {
            background: var(--accent-soft);
            color: var(--accent);
        }

        /* SHARED COMPONENTOVERRIDES FOR INNER PAGES */
        .main-content {
            padding: 28px 0 40px;
            min-height: calc(100vh - 140px);
        }

        .card, .order-card, .stat-card, .search-card, .form-card, .penawaran-card, .riwayat-card, .profile-card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 18px;
            color: var(--text-main);
        }

        .form-control, .form-select {
            background-color: var(--bg-input);
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            border-radius: 12px;
        }

        .form-control:focus, .form-select:focus {
            background-color: var(--bg-card);
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
            color: var(--text-main);
        }

        .btn-primary {
            background-color: var(--accent);
            border-color: var(--accent);
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: var(--accent-hover);
            border-color: var(--accent-hover);
        }

        .text-muted {
            color: var(--text-muted) !important;
        }

        @media (max-width: 991px) {
            .nav-pill-group {
                order: 3;
                width: 100%;
                justify-content: space-between;
                margin-top: 12px;
                overflow-x: auto;
            }
            .nav-pill-link {
                padding: 7px 13px;
                font-size: 12.5px;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    <header class="navbar-shell">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <a href="dashboard.php" class="brand-mark">
                    <div class="brand-badge"><i class="bi bi-car-front-fill"></i></div>
                    <div class="brand-name">Mobil<span>Ku</span></div>
                </a>

                <ul class="nav-pill-group">
                    <li>
                        <a href="dashboard.php" class="nav-pill-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                            <i class="bi bi-compass"></i> Katalog
                        </a>
                    </li>
                    <li>
                        <a href="pesanan_saya.php" class="nav-pill-link <?= $current_page == 'pesanan_saya.php' ? 'active' : '' ?>">
                            <i class="bi bi-bag-check"></i> Pesanan
                        </a>
                    </li>
                    <li>
                        <a href="riwayat_pembayaran.php" class="nav-pill-link <?= $current_page == 'riwayat_pembayaran.php' ? 'active' : '' ?>">
                            <i class="bi bi-wallet2"></i> Pembayaran
                        </a>
                    </li>
                    <li>
                        <a href="penjualan.php" class="nav-pill-link <?= $current_page == 'penjualan.php' ? 'active' : '' ?>">
                            <i class="bi bi-tag"></i> Jual Mobil
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button class="icon-circle-btn" id="themeToggle" type="button" title="Ganti Tema">
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>

                    <!-- NOTIFIKASI -->
                    <div style="position: relative;">
                        <button class="icon-circle-btn" id="notifButton" type="button" title="Notifikasi">
                            <i class="bi bi-bell"></i>
                            <?php if($unread_count > 0): ?>
                                <span class="notif-badge"><?= $unread_count ?></span>
                            <?php endif; ?>
                        </button>

                        <div class="notif-dropdown-menu" id="notifDropdown">
                            <div class="notif-header">
                                <span>Notifikasi</span>
                                <?php if($unread_count > 0): ?>
                                    <span class="badge rounded-pill" style="background: var(--accent-soft); color: var(--accent); font-size: 11px;"><?= $unread_count ?> Baru</span>
                                <?php endif; ?>
                            </div>
                            <div class="notif-list">
                                <?php if(count($notifikasi) > 0): ?>
                                    <?php foreach($notifikasi as $notif): ?>
                                    <a href="<?= htmlspecialchars($notif['link'] ?? '#') ?>" class="notif-item <?= ($notif['is_read'] ?? 0) == 0 ? 'unread' : '' ?>" data-id="<?= $notif['id'] ?>">
                                        <div class="notif-title"><?= htmlspecialchars($notif['title'] ?? 'Notifikasi') ?></div>
                                        <div class="notif-message"><?= htmlspecialchars($notif['message'] ?? '') ?></div>
                                        <div class="notif-time"><?= date('d M Y, H:i', strtotime($notif['created_at'] ?? date('Y-m-d H:i:s'))) ?></div>
                                    </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="py-4 text-center text-muted small">
                                        <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                        Belum ada notifikasi
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if(count($notifikasi) > 0): ?>
                            <div class="notif-footer">
                                <a href="notifikasi.php">Lihat Semua Aktivitas</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- PROFIL DROPDOWN -->
                    <div class="dropdown">
                        <button class="user-pill-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <span class="user-avatar-dot"><?= strtoupper(substr($username, 0, 1)) ?></span>
                            <span class="d-none d-sm-inline"><?= htmlspecialchars($username) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-modern">
                            <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person"></i> Profil Saya</a></li>
                            <li><a class="dropdown-item" href="notifikasi.php"><i class="bi bi-bell"></i> Notifikasi</a></li>
                            <li><hr class="dropdown-divider opacity-25"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="main-content page-stage">
        <div class="container">