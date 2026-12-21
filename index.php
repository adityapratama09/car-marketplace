<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

$title = 'Beranda — MobilKu Prestige';
$is_logged_in = isset($_SESSION['user_id']);

// ========== PROSES OTOMATIS 1: HANGUS LEWAT 7 HARI ==========
try {
    $stmt = $pdo->prepare("
        SELECT id, mobil_id 
        FROM pesanan 
        WHERE status = 'menunggu_pembayaran'
        AND tanggal_pesanan < DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute();
    $expired_orders = $stmt->fetchAll();

    foreach ($expired_orders as $order) {
        $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?")->execute([$order['id']]);
        $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$order['mobil_id']]);
    }
} catch (Exception $e) {
    error_log("Error hanguskan pesanan: " . $e->getMessage());
}

// ========== PROSES OTOMATIS 2: PEMULIHAN MOBIL DITOLAK / BATAL ==========
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT mobil_id 
        FROM pesanan 
        WHERE status IN ('ditolak', 'batal')
    ");
    $stmt->execute();
    $rejected_orders = $stmt->fetchAll();

    foreach ($rejected_orders as $rejected) {
        $checkActive = $pdo->prepare("
            SELECT COUNT(*) FROM pesanan 
            WHERE mobil_id = ? AND status IN ('menunggu_pembayaran', 'dibayar', 'selesai')
        ");
        $checkActive->execute([$rejected['mobil_id']]);
        
        if ($checkActive->fetchColumn() == 0) {
            $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$rejected['mobil_id']]);
        }
    }
} catch (Exception $e) {
    error_log("Error pemulihan mobil: " . $e->getMessage());
}

// ========== FILTER DAN SEARCH ==========
$search = $_GET['search'] ?? '';
$merek_filter = $_GET['merek'] ?? '';

$sql = "SELECT m.*, u.username as penjual_nama
        FROM mobil m 
        LEFT JOIN users u ON m.penjual_id = u.user_id 
        WHERE m.status = 'tersedia' AND m.stok > 0";

$params = [];
$conditions = [];

if ($search) {
    $conditions[] = "(m.merek LIKE ? OR m.model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($merek_filter) {
    $conditions[] = "m.merek = ?";
    $params[] = $merek_filter;
}

if (count($conditions) > 0) {
    $sql .= " AND " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY m.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mobil = $stmt->fetchAll();

// Unit unggulan untuk Hero Showcase
$featured_car = count($mobil) > 0 ? $mobil[0] : null;

// Ambil daftar merek
$stmt = $pdo->query("SELECT DISTINCT merek FROM mobil WHERE status = 'tersedia' ORDER BY merek");
$daftar_merek = $stmt->fetchAll();

// ========== STATISTIK RATING DINAMIS ==========
$total_mobil = count($mobil);
$stmt = $pdo->query("SELECT COUNT(*) as total FROM mobil WHERE status = 'tersedia' AND stok > 0");
$total_unit = $stmt->fetch()['total'];

$avg_rating = '0';
$total_rating = 0;
try {
    $stmt = $pdo->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM rating");
    $rating_data = $stmt->fetch();
    $avg_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : '0';
    $total_rating = $rating_data['total'] ?? 0;
} catch (Exception $e) {
    $avg_rating = '0';
    $total_rating = 0;
}

// ========== AMBIL DATA ULASAN & RATING ==========
$daftar_ulasan = [];
try {
    $cols = $pdo->query("SHOW COLUMNS FROM rating")->fetchAll(PDO::FETCH_COLUMN);
    $userCol = in_array('user_id', $cols) ? 'user_id' : (in_array('pembeli_id', $cols) ? 'pembeli_id' : 'id_user');

    $sqlUlasan = "
        SELECT r.*, u.username, m.merek, m.model 
        FROM rating r
        LEFT JOIN users u ON r.`{$userCol}` = u.user_id
        LEFT JOIN mobil m ON r.mobil_id = m.id
        ORDER BY r.id DESC
        LIMIT 6
    ";
    $stmtUlasan = $pdo->query($sqlUlasan);
    $daftar_ulasan = $stmtUlasan->fetchAll();
} catch (Exception $e) {
    $daftar_ulasan = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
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
            --bg-surface: #141824;
            --bg-card: #141824;
            --bg-card-hover: #191e2d;
            --bg-input: #0d1017;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --border-subtle: rgba(255, 255, 255, 0.08);
            --nav-glass: rgba(9, 11, 16, 0.82);
            --card-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
        }

        body.light-mode {
            --bg-base: #f4f5f7;
            --bg-elevated: #ffffff;
            --bg-surface: #ffffff;
            --bg-card: #ffffff;
            --bg-card-hover: #f9fafb;
            --bg-input: #f3f4f6;
            --text-main: #111827;
            --text-muted: #6b7280;
            --border-subtle: rgba(0, 0, 0, 0.08);
            --nav-glass: rgba(255, 255, 255, 0.85);
            --card-shadow: 0 12px 30px rgba(15, 23, 42, 0.07);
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

        .page-stage { animation: pageSlideUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .reveal-up {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1), transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .reveal-up.is-visible { opacity: 1; transform: translateY(0); }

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

        .brand-mark { display: inline-flex; align-items: center; gap: 12px; text-decoration: none; transition: opacity 0.2s ease; }
        .brand-mark:hover { opacity: 0.92; }
        .brand-crest {
            width: 42px; height: 42px; border-radius: 12px;
            background: radial-gradient(circle at 25% 20%, rgba(249, 115, 22, 0.26) 0%, rgba(20, 24, 36, 0.96) 78%);
            border: 1px solid rgba(249, 115, 22, 0.42);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.14);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        body.light-mode .brand-crest {
            background: radial-gradient(circle at 25% 20%, #fff7ed 0%, #ffedd5 100%);
            border: 1px solid rgba(249, 115, 22, 0.35);
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.14);
        }
        .brand-mark:hover .brand-crest { transform: scale(1.04); }
        .brand-wordmark { display: flex; flex-direction: column; line-height: 1; }
        .brand-name {
            font-size: 18px; font-weight: 800; letter-spacing: 1.8px; text-transform: uppercase;
            background: linear-gradient(135deg, #ffffff 30%, #fdba74 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        body.light-mode .brand-name {
            background: linear-gradient(135deg, #111827 30%, #ea580c 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .brand-tagline {
            font-size: 9px; font-weight: 700; letter-spacing: 2.2px; text-transform: uppercase;
            color: var(--text-muted); margin-top: 4px;
        }

        .nav-pill-group {
            display: flex; align-items: center; gap: 4px; background: var(--bg-elevated);
            padding: 5px; border-radius: 999px; border: 1px solid var(--border-subtle); list-style: none; margin: 0;
        }
        .nav-pill-link {
            display: inline-flex; align-items: center; gap: 7px; padding: 8px 16px; border-radius: 999px;
            font-size: 13.5px; font-weight: 600; color: var(--text-muted); text-decoration: none;
            border: none; background: transparent; transition: all 0.25s ease;
        }
        .nav-pill-link:hover { color: var(--text-main); background: rgba(255, 255, 255, 0.04); }
        body.light-mode .nav-pill-link:hover { background: rgba(0, 0, 0, 0.04); }
        .nav-pill-link.active { background: var(--accent); color: #ffffff; box-shadow: 0 4px 14px var(--accent-glow); }
        .nav-sep { width: 1px; height: 18px; background: var(--border-subtle); margin: 0 3px; }

        .icon-circle-btn {
            width: 40px; height: 40px; border-radius: 50%; background: var(--bg-elevated);
            border: 1px solid var(--border-subtle); color: var(--text-main);
            display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.25s ease;
        }
        .icon-circle-btn:hover { border-color: var(--accent); color: var(--accent); transform: translateY(-2px); }

        .btn-nav-outline {
            background: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--text-main);
            padding: 8px 18px; border-radius: 999px; font-size: 13.5px; font-weight: 600;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.25s ease;
        }
        .btn-nav-outline:hover { border-color: var(--accent); color: var(--accent); }

        .btn-nav-accent {
            background: var(--accent); border: 1px solid var(--accent); color: #ffffff;
            padding: 8px 20px; border-radius: 999px; font-size: 13.5px; font-weight: 700;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            box-shadow: 0 4px 14px var(--accent-glow); transition: all 0.25s ease;
        }
        .btn-nav-accent:hover { background: var(--accent-hover); color: #ffffff; transform: translateY(-1px); }

        .main-content { padding: 28px 0 40px; min-height: calc(100vh - 140px); }

        .hero-showcase {
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 24px;
            overflow: hidden; margin-bottom: 28px; box-shadow: var(--card-shadow);
        }
        .hero-left { background: #0e1118; padding: 46px 42px; display: flex; flex-direction: column; justify-content: center; position: relative; }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 1.2px; color: var(--accent); margin-bottom: 14px;
        }
        .hero-eyebrow::before { content: ''; width: 22px; height: 2px; background: var(--accent); border-radius: 2px; }
        .hero-title { font-size: 2.35rem; font-weight: 800; color: #ffffff; line-height: 1.18; letter-spacing: -0.7px; margin-bottom: 14px; }
        .hero-subtitle { font-size: 0.96rem; color: #9ca3af; line-height: 1.6; margin-bottom: 28px; max-width: 440px; }

        .btn-accent-pill {
            background: var(--accent); color: #ffffff; border: none; padding: 13px 28px; border-radius: 99px;
            font-weight: 700; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center;
            gap: 8px; transition: all 0.25s ease; box-shadow: 0 8px 20px rgba(249, 115, 22, 0.28);
        }
        .btn-accent-pill:hover { background: var(--accent-hover); color: #ffffff; transform: translateY(-2px); box-shadow: 0 12px 24px rgba(249, 115, 22, 0.38); }

        .btn-ghost-pill {
            background: rgba(255, 255, 255, 0.06); color: #f3f4f6; border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 13px 24px; border-radius: 99px; font-weight: 600; font-size: 14px;
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.25s ease;
        }
        .btn-ghost-pill:hover { background: rgba(255, 255, 255, 0.12); color: #ffffff; }

        .hero-right {
            position: relative; min-height: 340px;
            background: linear-gradient(145deg, #161b26 0%, #0b0d12 100%);
            display: flex; align-items: center; justify-content: center; overflow: hidden;
        }
        .hero-right img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1); }
        .hero-showcase:hover .hero-right img { transform: scale(1.04); }
        .featured-tag {
            position: absolute; bottom: 18px; left: 18px; right: 18px;
            background: rgba(11, 13, 18, 0.82); backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 14px;
            padding: 12px 16px; display: flex; justify-content: space-between; align-items: center;
            color: #ffffff; transition: border-color 0.25s ease;
        }
        .featured-tag:hover { border-color: var(--accent); }

        .metric-box {
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 16px;
            padding: 18px 20px; display: flex; align-items: center; gap: 15px; transition: border-color 0.25s ease, transform 0.25s ease;
        }
        .metric-box:hover { border-color: var(--accent); transform: translateY(-3px); }
        .metric-icon {
            width: 46px; height: 46px; border-radius: 12px; background: var(--accent-soft);
            color: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;
        }
        .metric-val { font-size: 22px; font-weight: 800; color: var(--text-main); line-height: 1.2; }
        .metric-lbl { font-size: 12.5px; color: var(--text-muted); font-weight: 500; }

        .filter-bar {
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 18px;
            padding: 14px; margin-bottom: 32px; box-shadow: var(--card-shadow);
        }
        .filter-input {
            background: var(--bg-input); border: 1px solid var(--border-subtle); color: var(--text-main);
            border-radius: 12px; padding: 11px 16px; font-size: 14px;
        }
        .filter-input:focus {
            background: var(--bg-input); color: var(--text-main); border-color: var(--accent);
            outline: none; box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .car-link { text-decoration: none; color: inherit; display: block; height: 100%; }
        .car-card {
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 18px;
            overflow: hidden; height: 100%; display: flex; flex-direction: column;
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .car-card:hover { transform: translateY(-6px); border-color: var(--accent); box-shadow: var(--card-shadow); }
        .car-thumb { position: relative; height: 195px; background: var(--bg-input); overflow: hidden; }
        .car-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .car-card:hover .car-thumb img { transform: scale(1.06); }
        .car-badge-ready {
            position: absolute; top: 12px; left: 12px; background: rgba(11, 13, 18, 0.78);
            backdrop-filter: blur(6px); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.3);
            padding: 4px 11px; border-radius: 99px; font-size: 11px; font-weight: 700;
        }
        .car-body { padding: 18px; display: flex; flex-direction: column; flex: 1; }
        .car-name { font-size: 16.5px; font-weight: 700; color: var(--text-main); margin-bottom: 4px; }
        .car-price { font-size: 19px; font-weight: 800; color: var(--accent); margin-bottom: 14px; }
        .car-specs { display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto; padding-top: 12px; border-top: 1px solid var(--border-subtle); }
        .spec-chip { background: var(--bg-input); color: var(--text-muted); padding: 4px 10px; border-radius: 8px; font-size: 11.5px; font-weight: 600; }
        .car-cta-bar {
            margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--border-subtle);
            display: flex; justify-content: space-between; align-items: center;
            font-size: 12px; font-weight: 700; color: var(--accent);
        }

        .review-card {
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 18px;
            padding: 22px; height: 100%; transition: border-color 0.25s ease, transform 0.25s ease;
        }
        .review-card:hover { border-color: var(--accent); transform: translateY(-4px); }
        .review-avatar {
            width: 42px; height: 42px; border-radius: 12px; background: var(--accent-soft);
            color: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px;
        }
        .star-filled { color: #f59e0b; }
        .star-empty { color: var(--border-subtle); }

        .card { background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 18px; color: var(--text-main); }
        .text-muted { color: var(--text-muted) !important; }

        .footer-shell { background: var(--bg-elevated); border-top: 1px solid var(--border-subtle); padding: 44px 0 24px; margin-top: 40px; }
        .social-pill {
            width: 36px; height: 36px; border-radius: 50%; background: var(--bg-card);
            border: 1px solid var(--border-subtle); color: var(--text-muted);
            display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.25s ease;
        }
        .social-pill:hover { background: var(--accent); border-color: var(--accent); color: #fff; transform: translateY(-2px); }
        .footer-nav-link { color: var(--text-muted); text-decoration: none; transition: color 0.2s ease; }
        .footer-nav-link:hover { color: var(--accent); }

        @media (max-width: 991px) {
            .nav-pill-group { order: 3; width: 100%; justify-content: center; margin-top: 12px; }
            .nav-pill-link { padding: 7px 14px; font-size: 12.5px; }
        }
        @media (max-width: 768px) {
            .hero-left { padding: 32px 24px; }
            .hero-title { font-size: 1.8rem; }
            .hero-right { min-height: 230px; }
        }
    </style>
</head>
<body>
    <header class="navbar-shell">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <a href="index.php" class="brand-mark">
                    <div class="brand-crest">
                        <svg width="25" height="25" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="mkPublicMetal" x1="4" y1="6" x2="28" y2="26" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#FFFFFF"/>
                                    <stop offset="55%" stop-color="#FDBA74"/>
                                    <stop offset="100%" stop-color="#F97316"/>
                                </linearGradient>
                                <linearGradient id="mkPublicAccent" x1="6" y1="23" x2="26" y2="23" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#F97316" stop-opacity="0.2"/>
                                    <stop offset="50%" stop-color="#FB923C"/>
                                    <stop offset="100%" stop-color="#FDE047"/>
                                </linearGradient>
                            </defs>
                            <path d="M16 2.5L27.5 9.2V22.8L16 29.5L4.5 22.8V9.2L16 2.5Z" stroke="url(#mkPublicMetal)" stroke-width="1.35" stroke-opacity="0.55"/>
                            <path d="M8.5 21V11.2L16 17.4L23.5 11.2V21" stroke="url(#mkPublicMetal)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M7.5 24.2H24.5" stroke="url(#mkPublicAccent)" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="brand-wordmark">
                        <span class="brand-name">MOBILKU</span>
                        <span class="brand-tagline">Prestige Showroom</span>
                    </div>
                </a>

                <ul class="nav-pill-group">
                    <li><a href="#daftarMobil" class="nav-pill-link active"><i class="bi bi-compass"></i> Katalog</a></li>
                    <li class="nav-sep"></li>
                    <li><a href="#ulasanPembeli" class="nav-pill-link"><i class="bi bi-chat-square-quote"></i> Ulasan</a></li>
                    <li class="nav-sep"></li>
                    <li><a href="<?= $is_logged_in ? 'user/penjualan.php' : 'login.php' ?>" class="nav-pill-link"><i class="bi bi-tag"></i> Titip Jual</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <button class="icon-circle-btn" id="themeToggle" type="button" title="Ganti Tema">
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>

                    <?php if($is_logged_in): ?>
                        <a href="user/dashboard.php" class="btn-nav-accent"><i class="bi bi-speedometer2"></i> Dashboard</a>
                        <a href="logout.php" class="btn-nav-outline"><i class="bi bi-box-arrow-right"></i> Keluar</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-nav-outline"><i class="bi bi-box-arrow-in-right"></i> Masuk</a>
                        <a href="register.php" class="btn-nav-accent"><i class="bi bi-person-plus"></i> Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main class="main-content page-stage">
        <div class="container">

            <!-- HERO SPLIT SHOWCASE -->
            <div class="hero-showcase reveal-up">
                <div class="row g-0">
                    <div class="col-lg-6 hero-left">
                        <div class="hero-eyebrow">Showroom Terverifikasi</div>
                        <h1 class="hero-title">Temukan Mobil Bekas Berkualitas Tanpa Ragu.</h1>
                        <p class="hero-subtitle">Setiap unit telah melalui inspeksi fisik menyeluruh dengan harga transparan dan proses transaksi yang aman dan terpercaya.</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="#daftarMobil" class="btn-accent-pill"><i class="bi bi-search"></i> Jelajahi Katalog</a>
                            <a href="<?= $is_logged_in ? 'user/penjualan.php' : 'login.php' ?>" class="btn-ghost-pill"><i class="bi bi-plus-lg"></i> Titip Jual Mobil</a>
                        </div>
                    </div>
                    <div class="col-lg-6 hero-right">
                        <?php if($featured_car && !empty($featured_car['foto']) && $featured_car['foto'] != 'no-image.jpg'): ?>
                            <img src="uploads/<?= htmlspecialchars($featured_car['foto']) ?>" alt="<?= htmlspecialchars($featured_car['merek'] . ' ' . $featured_car['model']) ?>">
                            <a href="detail_mobil.php?id=<?= (int)$featured_car['id'] ?>" class="featured-tag text-decoration-none">
                                <div>
                                    <small style="color: var(--accent); font-weight: 700; font-size: 11px;">UNIT TERBARU</small>
                                    <div class="fw-bold"><?= htmlspecialchars($featured_car['merek'] . ' ' . $featured_car['model']) ?> (<?= htmlspecialchars($featured_car['tahun']) ?>)</div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold" style="color: var(--accent);">Rp <?= number_format($featured_car['harga'], 0, ',', '.') ?></div>
                                    <small class="text-white-50" style="font-size: 11px;">Lihat Detail &rarr;</small>
                                </div>
                            </a>
                        <?php else: ?>
                            <div class="text-center p-5 text-white-50">
                                <i class="bi bi-car-front display-3 d-block mb-2" style="color: var(--accent);"></i>
                                <span class="small">Koleksi unit pilihan siap menemani perjalanan Anda</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- METRIC STRIP -->
            <div class="row g-3 mb-4 reveal-up">
                <div class="col-md-4">
                    <div class="metric-box">
                        <div class="metric-icon"><i class="bi bi-car-front-fill"></i></div>
                        <div>
                            <div class="metric-val"><?= number_format($total_mobil) ?> Unit</div>
                            <div class="metric-lbl">Tersedia di Katalog</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box">
                        <div class="metric-icon"><i class="bi bi-star-fill"></i></div>
                        <div>
                            <div class="metric-val"><?= $avg_rating ?> / 5.0</div>
                            <div class="metric-lbl">Rating Pembeli (<?= $total_rating ?> ulasan)</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-box">
                        <div class="metric-icon"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <div class="metric-val"><?= number_format($total_unit) ?> Ready</div>
                            <div class="metric-lbl">Lolos Inspeksi Fisik</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SEARCH & FILTER BAR -->
            <div class="filter-bar reveal-up" id="daftarMobil">
                <form method="GET" action="#daftarMobil" class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <div class="position-relative">
                            <input type="text" name="search" class="form-control filter-input ps-4" placeholder="Cari merek atau tipe mobil (misal: Civic, Avanza)..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="merek" class="form-select filter-input">
                            <option value="">Semua Merek</option>
                            <?php foreach($daftar_merek as $m): ?>
                            <option value="<?= htmlspecialchars($m['merek']) ?>" <?= $merek_filter == $m['merek'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['merek']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn-accent-pill w-100 justify-content-center py-2"><i class="bi bi-search"></i> Cari</button>
                        <?php if($search || $merek_filter): ?>
                        <a href="index.php#daftarMobil" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center px-3" style="border-radius: 99px;" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- HEADER DAFTAR MOBIL -->
            <div class="d-flex justify-content-between align-items-end mb-3 reveal-up">
                <div>
                    <h5 class="fw-bold m-0" style="color: var(--text-main);">Unit Siap Dipinang</h5>
                    <small style="color: var(--text-muted);">Klik unit untuk melihat detail spesifikasi &amp; melakukan booking</small>
                </div>
                <span class="small fw-semibold" style="color: var(--accent);"><?= count($mobil) ?> Mobil ditemukan</span>
            </div>

            <!-- GRID KATALOG MOBIL -->
            <?php if(count($mobil) > 0): ?>
                <div class="row g-4 mb-5">
                    <?php foreach($mobil as $idx => $m): ?>
                    <div class="col-sm-6 col-lg-3 reveal-up" style="transition-delay: <?= ($idx % 4) * 70 ?>ms;">
                        <a href="detail_mobil.php?id=<?= (int)$m['id'] ?>" class="car-link" title="Lihat detail unit">
                            <div class="car-card">
                                <div class="car-thumb">
                                    <span class="car-badge-ready">Tersedia</span>
                                    <?php if(!empty($m['foto']) && $m['foto'] != 'no-image.jpg'): ?>
                                        <img src="uploads/<?= htmlspecialchars($m['foto']) ?>" alt="<?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?>">
                                    <?php else: ?>
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center">
                                            <i class="bi bi-car-front fs-1 text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="car-body">
                                    <div class="car-name"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                                    <div class="car-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                                    <div class="car-specs">
                                        <span class="spec-chip"><i class="bi bi-calendar3 me-1"></i><?= htmlspecialchars($m['tahun']) ?></span>
                                        <span class="spec-chip"><i class="bi bi-gear me-1"></i><?= htmlspecialchars(ucfirst($m['transmisi'])) ?></span>
                                        <span class="spec-chip"><i class="bi bi-person me-1"></i><?= htmlspecialchars($m['penjual_nama'] ?? 'Showroom') ?></span>
                                    </div>
                                    <div class="car-cta-bar">
                                        <span><?= $is_logged_in ? 'Detail & Booking' : 'Lihat Detail Unit' ?></span>
                                        <i class="bi bi-arrow-right"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card p-5 text-center mb-5 reveal-up">
                    <i class="bi bi-car-front display-4 text-muted mb-2"></i>
                    <h6 class="fw-bold" style="color: var(--text-main);">Belum Ada Unit yang Cocok</h6>
                    <p class="text-muted small mb-0">Coba ubah kata kunci pencarian atau pilih merek lain.</p>
                </div>
            <?php endif; ?>

            <!-- SEKSI ULASAN & PENILAIAN PEMBELI -->
            <div class="mt-5 pt-3 reveal-up" id="ulasanPembeli">
                <div class="mb-4">
                    <h5 class="fw-bold m-0" style="color: var(--text-main);">Pengalaman Pembeli</h5>
                    <small style="color: var(--text-muted);">Ulasan asli dari pelanggan yang telah bertransaksi di MobilKu</small>
                </div>

                <?php if(count($daftar_ulasan) > 0): ?>
                    <div class="row g-3">
                        <?php foreach($daftar_ulasan as $idx => $u): ?>
                        <div class="col-md-6 col-lg-4 reveal-up" style="transition-delay: <?= ($idx % 3) * 80 ?>ms;">
                            <div class="review-card">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="review-avatar">
                                            <?= strtoupper(substr($u['username'] ?? 'U', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold small" style="color: var(--text-main);"><?= htmlspecialchars($u['username'] ?? 'Pembeli') ?></div>
                                            <div class="text-muted" style="font-size: 11.5px;">
                                                <?= htmlspecialchars(($u['merek'] ?? '') . ' ' . ($u['model'] ?? '')) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="small">
                                        <?php 
                                        $starVal = (int)($u['rating'] ?? 5);
                                        for($star = 1; $star <= 5; $star++): 
                                        ?>
                                            <i class="bi bi-star-fill <?= $star <= $starVal ? 'star-filled' : 'star-empty' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                                <p class="text-muted small mb-0 lh-base">
                                    <?= !empty($u['ulasan']) ? '"' . htmlspecialchars($u['ulasan']) . '"' : 'Memberikan penilaian ' . $starVal . ' bintang untuk unit ini.' ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card p-4 text-center">
                        <p class="text-muted small mb-0">Belum ada ulasan pembeli saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <footer class="footer-shell">
        <div class="container">
            <div class="row g-4 pb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="brand-crest" style="width: 34px; height: 34px; border-radius: 10px;">
                            <i class="bi bi-car-front-fill" style="color: var(--accent);"></i>
                        </div>
                        <span class="brand-name" style="font-size: 18px;">MOBILKU</span>
                    </div>
                    <p class="text-muted small lh-base pe-lg-4 mb-3">
                        Kurasi mobil bekas berkualitas tinggi dengan inspeksi menyeluruh, transparansi kondisi unit, dan proses transaksi aman.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="#" class="social-pill"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-pill"><i class="bi bi-whatsapp"></i></a>
                        <a href="#" class="social-pill"><i class="bi bi-youtube"></i></a>
                        <a href="#" class="social-pill"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.8px; color: var(--text-main);">Showroom & Operasional</h6>
                    <ul class="list-unstyled small text-muted mb-0">
                        <li class="mb-2"><i class="bi bi-geo-alt me-2" style="color: var(--accent);"></i> Jl. Raya Mobil No. 123, Jakarta Selatan</li>
                        <li class="mb-2"><i class="bi bi-clock me-2" style="color: var(--accent);"></i> Senin – Sabtu: 09.00 – 18.00 WIB</li>
                        <li class="mb-0"><i class="bi bi-telephone me-2" style="color: var(--accent);"></i> +62 812 3456 7890</li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-12">
                    <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.8px; color: var(--text-main);">Akses Akun</h6>
                    <div class="row g-2 small">
                        <div class="col-6">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><a href="#daftarMobil" class="footer-nav-link">Katalog Unit</a></li>
                                <li><a href="<?= $is_logged_in ? 'user/pesanan_saya.php' : 'login.php' ?>" class="footer-nav-link">Pesanan Saya</a></li>
                            </ul>
                        </div>
                        <div class="col-6">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><a href="<?= $is_logged_in ? 'user/penjualan.php' : 'login.php' ?>" class="footer-nav-link">Titip / Jual Mobil</a></li>
                                <li><a href="<?= $is_logged_in ? 'user/dashboard.php' : 'login.php' ?>" class="footer-nav-link"><?= $is_logged_in ? 'Dashboard Akun' : 'Masuk / Daftar' ?></a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-top d-flex flex-wrap justify-content-between align-items-center small text-muted" style="border-color: var(--border-subtle) !important;">
                <span>&copy; <?= date('Y') ?> MobilKu Indonesia. Seluruh hak cipta dilindungi.</span>
                <span>Inspeksi Terverifikasi &bull; Transaksi Aman</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggle = document.getElementById('themeToggle');
            const savedTheme = localStorage.getItem('theme') || 'dark';

            function applyTheme(mode) {
                if (mode === 'light') {
                    document.body.classList.add('light-mode');
                    if (themeToggle) themeToggle.innerHTML = '<i class="bi bi-sun-fill"></i>';
                } else {
                    document.body.classList.remove('light-mode');
                    if (themeToggle) themeToggle.innerHTML = '<i class="bi bi-moon-stars-fill"></i>';
                }
            }
            applyTheme(savedTheme);

            if (themeToggle) {
                themeToggle.addEventListener('click', function() {
                    const nextMode = document.body.classList.contains('light-mode') ? 'dark' : 'light';
                    localStorage.setItem('theme', nextMode);
                    applyTheme(nextMode);
                });
            }

            const revealElements = document.querySelectorAll('.reveal-up');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.08 });
                revealElements.forEach((el) => observer.observe(el));
            } else {
                revealElements.forEach((el) => el.classList.add('is-visible'));
            }
        });
    </script>
</body>
</html>