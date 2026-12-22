<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
require_once '../config/database.php';
$title = $title ?? 'Dashboard';
$current_page = basename($_SERVER['PHP_SELF']);
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$username = $stmt->fetch()['username'] ?? 'User';

// ========== AMBIL NOTIFIKASI ==========
$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$notifikasi = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetch()['total'] ?? 0;

// ========== 1. CEK PESANAN YANG DP 30%-NYA SUDAH DI-ACC (PERLU PELUNASAN) ==========
$perlu_pelunasan = null;
$sisa_tagihan_notif = 0;

$stmt_notif_lunas = $pdo->prepare("
    SELECT 
        p.id,
        p.kode_pesanan,
        p.total_harga,
        m.merek,
        m.model,
        (SELECT COALESCE(SUM(pay.jumlah_bayar), 0) 
         FROM pembayaran pay 
         WHERE pay.pesanan_id = p.id 
           AND LOWER(TRIM(pay.status)) IN ('dikonfirmasi', 'diterima', 'lunas')) AS sudah_dibayar
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.pembeli_id = ?
      AND LOWER(TRIM(p.status)) = 'diproses'
    ORDER BY p.id DESC
    LIMIT 1
");
$stmt_notif_lunas->execute([$user_id]);
$row_lunas = $stmt_notif_lunas->fetch();

if ($row_lunas) {
    $sisa_tagihan_notif = max(0, (float)$row_lunas['total_harga'] - (float)$row_lunas['sudah_dibayar']);
    // Hanya tampil 1x per sesi login (tidak muncul lagi jika sudah pernah tampil / klik Nanti Saja)
    if ($sisa_tagihan_notif > 0 && empty($_SESSION['popup_lunas_shown_' . $row_lunas['id']])) {
        $perlu_pelunasan = $row_lunas;
        $_SESSION['popup_lunas_shown_' . $row_lunas['id']] = true;
    }
}

// ========== 2. CEK PESANAN YANG SUDAH LUNAS & BELUM PILIH PENGIRIMAN ==========
$perlu_pilih_pengiriman = null;

try {
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS metode_pengiriman VARCHAR(30) NULL");
} catch (Exception $e) {}

$stmt_pilih_kirim = $pdo->prepare("
    SELECT 
        p.id,
        p.kode_pesanan,
        m.merek,
        m.model
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.pembeli_id = ?
      AND LOWER(TRIM(p.status)) = 'selesai'
      AND (p.metode_pengiriman IS NULL OR p.metode_pengiriman = '')
    ORDER BY p.id DESC
    LIMIT 1
");
$stmt_pilih_kirim->execute([$user_id]);
$row_kirim = $stmt_pilih_kirim->fetch();

if ($row_kirim && $current_page !== 'pengiriman.php' && empty($_SESSION['popup_kirim_shown_' . $row_kirim['id']])) {
    $perlu_pilih_pengiriman = $row_kirim;
    $_SESSION['popup_kirim_shown_' . $row_kirim['id']] = true;
}

// ========== 3. CEK PESANAN YANG HANGUS (HANYA TAMPIL 1X PERMANEN) ==========
try {
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS notif_hangus_dilihat TINYINT(1) DEFAULT 0");
} catch (Exception $e) {}

$pesanan_hangus_notif = null;

$stmt_hangus_notif = $pdo->prepare("
    SELECT 
        p.id,
        p.kode_pesanan,
        m.merek,
        m.model
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.pembeli_id = ?
      AND LOWER(TRIM(p.status)) = 'hangus'
      AND (p.notif_hangus_dilihat IS NULL OR p.notif_hangus_dilihat = 0)
    ORDER BY p.id DESC
    LIMIT 1
");
$stmt_hangus_notif->execute([$user_id]);
$row_hangus = $stmt_hangus_notif->fetch();

if ($row_hangus) {
    $pesanan_hangus_notif = $row_hangus;
    // Langsung tandai sudah dilihat di database,
    // sehingga jika logout & login lagi popup ini tidak akan muncul kembali
    $pdo->prepare("UPDATE pesanan SET notif_hangus_dilihat = 1 WHERE id = ?")
        ->execute([$row_hangus['id']]);
}

// Cek apakah halaman aktif termasuk grup Pembelian
$is_pembelian_active = in_array($current_page, ['pesanan_saya.php', 'riwayat_pembayaran.php', 'pengiriman.php']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> — MobilKu Prestige</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        .navbar-shell {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: var(--nav-glass);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 13px 0;
            transition: all 0.3s ease;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            transition: opacity 0.2s ease;
        }

        .brand-mark:hover { opacity: 0.92; }

        .brand-crest {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: radial-gradient(circle at 25% 20%, rgba(249, 115, 22, 0.26) 0%, rgba(20, 24, 36, 0.96) 78%);
            border: 1px solid rgba(249, 115, 22, 0.42);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        body.light-mode .brand-crest {
            background: radial-gradient(circle at 25% 20%, #fff7ed 0%, #ffedd5 100%);
            border: 1px solid rgba(249, 115, 22, 0.35);
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.14);
        }

        .brand-mark:hover .brand-crest { transform: scale(1.04); }

        .brand-wordmark {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        .brand-name {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            background: linear-gradient(135deg, #ffffff 30%, #fdba74 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        body.light-mode .brand-name {
            background: linear-gradient(135deg, #111827 30%, #ea580c 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-tagline {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2.2px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-top: 4px;
        }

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
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-muted);
            text-decoration: none;
            border: none;
            background: transparent;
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

        .nav-sep {
            width: 1px;
            height: 18px;
            background: var(--border-subtle);
            margin: 0 3px;
        }

        .dropdown-section-header {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            padding: 6px 14px 4px;
        }

        .dropdown-item.active-sub {
            background: var(--accent-soft);
            color: var(--accent);
            font-weight: 700;
        }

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

        .notif-item:hover { background: var(--bg-card-hover); }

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

        .user-pill-btn:hover { border-color: var(--accent); }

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
                overflow-x: visible;
            }
            .nav-pill-link {
                padding: 7px 12px;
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
                    <div class="brand-crest">
                        <svg width="25" height="25" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="mkUserMetal" x1="4" y1="6" x2="28" y2="26" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#FFFFFF"/>
                                    <stop offset="55%" stop-color="#FDBA74"/>
                                    <stop offset="100%" stop-color="#F97316"/>
                                </linearGradient>
                                <linearGradient id="mkUserAccent" x1="6" y1="23" x2="26" y2="23" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#F97316" stop-opacity="0.2"/>
                                    <stop offset="50%" stop-color="#FB923C"/>
                                    <stop offset="100%" stop-color="#FDE047"/>
                                </linearGradient>
                            </defs>
                            <path d="M16 2.5L27.5 9.2V22.8L16 29.5L4.5 22.8V9.2L16 2.5Z" stroke="url(#mkUserMetal)" stroke-width="1.35" stroke-opacity="0.55"/>
                            <path d="M8.5 21V11.2L16 17.4L23.5 11.2V21" stroke="url(#mkUserMetal)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M7.5 24.2H24.5" stroke="url(#mkUserAccent)" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="brand-wordmark">
                        <span class="brand-name">MOBILKU</span>
                        <span class="brand-tagline">Prestige Showroom</span>
                    </div>
                </a>

                <ul class="nav-pill-group">
                    <li>
                        <a href="dashboard.php" class="nav-pill-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                            <i class="bi bi-compass"></i> Katalog
                        </a>
                    </li>

                    <li class="nav-sep"></li>

                    <li class="dropdown">
                        <button type="button" class="nav-pill-link dropdown-toggle <?= $is_pembelian_active ? 'active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bag-check"></i> Pembelian
                        </button>
                        <ul class="dropdown-menu dropdown-menu-modern">
                            <li class="dropdown-section-header">Aktivitas Beli Mobil</li>
                            <li>
                                <a class="dropdown-item <?= $current_page == 'pesanan_saya.php' ? 'active-sub' : '' ?>" href="pesanan_saya.php">
                                    <i class="bi bi-receipt"></i> Pesanan Saya
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= $current_page == 'riwayat_pembayaran.php' ? 'active-sub' : '' ?>" href="riwayat_pembayaran.php">
                                    <i class="bi bi-wallet2"></i> Riwayat Pembayaran
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= $current_page == 'pengiriman.php' ? 'active-sub' : '' ?>" href="pengiriman.php">
                                    <i class="bi bi-truck"></i> Pengiriman
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-sep"></li>

                    <li>
                        <a href="penjualan.php" class="nav-pill-link <?= $current_page == 'penjualan.php' ? 'active' : '' ?>">
                            <i class="bi bi-tag"></i> Penjualan (Jual Mobil)
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button class="icon-circle-btn" id="themeToggle" type="button" title="Ganti Tema">
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>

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
                                        <div class="notif-title"><?= htmlspecialchars($notif['judul'] ?? 'Notifikasi') ?></div>
                                        <div class="notif-message"><?= htmlspecialchars($notif['pesan'] ?? '') ?></div>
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

    <?php if ($perlu_pelunasan): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'DP 30% Dikonfirmasi!',
                html: 'Unit <b><?= htmlspecialchars($perlu_pelunasan['merek'] . ' ' . $perlu_pelunasan['model']) ?></b> (#<?= htmlspecialchars($perlu_pelunasan['kode_pesanan']) ?>)<br>Silakan lakukan pelunasan sisa sebesar <br><b style="color:#f97316; font-size:20px;">Rp <?= number_format($sisa_tagihan_notif, 0, ',', '.') ?></b> sekarang.',
                icon: 'info',
                background: '#141824',
                color: '#f3f4f6',
                confirmButtonColor: '#f97316',
                confirmButtonText: 'Bayar Pelunasan Sekarang',
                showCancelButton: true,
                cancelButtonColor: '#374151',
                cancelButtonText: 'Nanti Saja',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'riwayat_pembayaran.php';
                }
            });
        });
        </script>
    <?php elseif ($perlu_pilih_pengiriman): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Pembayaran Lunas! 🎉',
                html: 'Unit <b><?= htmlspecialchars($perlu_pilih_pengiriman['merek'] . ' ' . $perlu_pilih_pengiriman['model']) ?></b> (#<?= htmlspecialchars($perlu_pilih_pengiriman['kode_pesanan']) ?>) telah dinyatakan lunas.<br>Silakan lakukan keputusan apakah unit Anda ingin <b>diantar</b> atau <b>diambil di showroom</b>.',
                icon: 'success',
                background: '#141824',
                color: '#f3f4f6',
                confirmButtonColor: '#f97316',
                confirmButtonText: 'Ke Menu Pengiriman',
                showCancelButton: true,
                cancelButtonColor: '#374151',
                cancelButtonText: 'Nanti Saja',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'pengiriman.php';
                }
            });
        });
        </script>
    <?php elseif ($pesanan_hangus_notif): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Pesanan Anda Hangus!',
                html: 'Unit <b><?= htmlspecialchars($pesanan_hangus_notif['merek'] . ' ' . $pesanan_hangus_notif['model']) ?></b> (#<?= htmlspecialchars($pesanan_hangus_notif['kode_pesanan']) ?>) telah <b>hangus otomatis</b> karena melewati batas waktu 7 hari tanpa pembayaran DP 30%.<br><small style="color:#9ca3af;">Unit kembali tersedia di katalog.</small>',
                icon: 'error',
                background: '#141824',
                color: '#f3f4f6',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Oke, Mengerti',
                showCancelButton: true,
                cancelButtonColor: '#374151',
                cancelButtonText: 'Lihat Katalog',
                allowOutsideClick: false
            }).then((result) => {
                if (result.dismiss === Swal.DismissReason.cancel) {
                    window.location.href = 'dashboard.php';
                }
            });
        });
        </script>
    <?php endif; ?>

    <main class="main-content page-stage">
        <div class="container">