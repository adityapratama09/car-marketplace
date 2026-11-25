<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

$title = 'Beranda - MobilKu';

// ========== PROSES OTOMATIS: HANGUS LEWAT 7 HARI ==========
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
    // Mencegah crash jika database sedang sibuk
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

// Ambil daftar merek untuk filter
$stmt = $pdo->query("SELECT DISTINCT merek FROM mobil WHERE status = 'tersedia' ORDER BY merek");
$daftar_merek = $stmt->fetchAll();

// ========== STATISTIK DINAMIS ==========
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

// ========== AMBIL DATA ULASAN & RATING (PALING BAWAH) ==========
$daftar_ulasan = [];
try {
    $sqlUlasan = "
        SELECT r.*, u.username, m.merek, m.model 
        FROM rating r
        LEFT JOIN users u ON (
            (CASE WHEN EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'rating' AND column_name = 'user_id') 
                  THEN r.user_id 
                  WHEN EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'rating' AND column_name = 'pembeli_id') 
                  THEN r.pembeli_id 
                  ELSE r.id_user END) = u.user_id
        )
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
    <title><?= $title ?></title>
    
    <!-- BOOTSTRAP 5 & BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #00a884;
            --primary-dark: #008f6b;
            --bg-dark: #0f0f1a;
            --bg-card: #11141a;
            --bg-card-hover: #1a1f2c;
            --bg-input: #0d1015;
            --text-primary: #e0e0e0;
            --text-secondary: #718096;
            --border-color: #1f2633;
            --navbar-bg: linear-gradient(135deg, #0a0a14 0%, #12121f 100%);
            --footer-bg: linear-gradient(135deg, #0a0a14 0%, #12121f 100%);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: linear-gradient(135deg, #0a0a14 0%, #12121f 50%, #1a1a2e 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            color: var(--text-primary);
            transition: background 0.3s ease, color 0.3s ease;
            overflow-x: hidden;
        }

        /* LIGHT MODE TEMA */
        body.light-mode {
            --bg-card: #ffffff;
            --bg-card-hover: #f8f9fa;
            --bg-input: #f8f9fa;
            --text-primary: #1a1a2e;
            --text-secondary: #6c757d;
            --border-color: #e0e0e0;
            --navbar-bg: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            --footer-bg: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 50%, #cbd5e1 100%);
        }
        
        /* NAVBAR MODERN SAMA DENGAN DASHBOARD */
        .navbar-modern {
            background: var(--navbar-bg);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 168, 132, 0.2);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
        }
        
        .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .car-icon { 
            font-size: 28px; 
            color: var(--primary); 
            display: inline-block; 
            filter: drop-shadow(0 0 5px rgba(0, 168, 132, 0.4)); 
            animation: moveCar 3s ease-in-out infinite; 
        }
        
        @keyframes moveCar {
            0% { transform: translateX(0px) scale(1); }
            50% { transform: translateX(6px) scale(1.08); }
            100% { transform: translateX(0px) scale(1); }
        }

        .logo-text { font-size: 24px; font-weight: 800; color: #ffffff; letter-spacing: 0.5px; }
        body.light-mode .logo-text { color: #1a1a2e; }
        .logo-text span { color: var(--primary); text-shadow: 0 0 5px rgba(0, 168, 132, 0.5); }
        
        .nav-menu { display: flex; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .nav-link-custom { display: flex; align-items: center; gap: 8px; padding: 9px 18px; color: var(--text-primary); text-decoration: none; border-radius: 12px; transition: all 0.3s ease; font-weight: 600; font-size: 0.95rem; }
        .nav-link-custom:hover { background: rgba(0, 168, 132, 0.15); color: var(--primary); transform: translateY(-2px); }
        .nav-link-custom.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3); }
        
        .theme-toggle { background: rgba(255, 255, 255, 0.08); border: 1px solid var(--border-color); color: var(--text-primary); padding: 9px 11px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s; }
        .theme-toggle:hover { background: rgba(0, 168, 132, 0.2); border-color: var(--primary); transform: scale(1.08); }

        .btn-login { background: transparent; border: 1px solid var(--primary); color: var(--primary); padding: 8px 22px; border-radius: 30px; text-decoration: none; font-weight: 700; font-size: 0.9rem; transition: all 0.3s ease; }
        .btn-login:hover { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3); }
        
        .btn-register { background: var(--primary); border: none; color: white; padding: 8px 22px; border-radius: 30px; text-decoration: none; font-weight: 700; font-size: 0.9rem; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3); }
        .btn-register:hover { background: var(--primary-dark); transform: translateY(-2px); color: white; }
        
        .main-content { padding: 35px 0; min-height: calc(100vh - 70px); }

        /* HERO BANNER */
        .hero-catalog { background: linear-gradient(135deg, #11141d 0%, #1a1f2c 100%); border-radius: 24px; padding: 60px 40px; margin-bottom: 35px; border: 1px solid var(--border-color); box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3); text-align: center; }
        body.light-mode .hero-catalog { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); }
        .hero-catalog h1 { font-size: 2.6rem; font-weight: 800; margin-bottom: 12px; color: #ffffff; }
        .hero-catalog p { font-size: 1.1rem; color: var(--text-secondary); margin-bottom: 28px; }
        body.light-mode .hero-catalog p { color: rgba(255, 255, 255, 0.9); }
        
        .btn-hero { background: var(--primary); color: white; border: none; padding: 14px 38px; border-radius: 50px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 8px 20px rgba(0, 168, 132, 0.25); }
        .btn-hero:hover { background: var(--primary-dark); color: white; transform: translateY(-3px); }

        /* STATS CARD */
        .stat-card { background: var(--bg-card); border-radius: 20px; padding: 24px 20px; text-align: center; border: 1px solid var(--border-color); transition: all 0.3s ease; height: 100%; }
        .stat-card:hover { transform: translateY(-5px); border-color: var(--primary); }
        .stat-icon { width: 54px; height: 54px; background: rgba(0, 168, 132, 0.12); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; }
        .stat-icon i { font-size: 26px; color: var(--primary); }
        .stat-number { font-size: 28px; font-weight: 800; color: var(--text-primary); }
        .stat-label { color: var(--text-secondary); font-size: 13px; margin-top: 4px; }

        /* SEARCH BAR */
        .search-card { background: var(--bg-card); border-radius: 22px; padding: 18px; margin-bottom: 35px; border: 1px solid var(--border-color); }
        .search-input-group { display: flex; gap: 12px; flex-wrap: wrap; }
        .search-input { flex: 1; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 50px; padding: 12px 22px; color: var(--text-primary); }
        .search-select { min-width: 190px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 50px; padding: 12px 20px; color: var(--text-primary); }
        .btn-search { background: var(--primary); border: none; border-radius: 50px; padding: 12px 30px; color: white; font-weight: 700; }
        .btn-reset { background: rgba(255, 255, 255, 0.08); border: 1px solid var(--border-color); border-radius: 50px; padding: 12px 24px; color: var(--text-primary); text-decoration: none; }

        /* CAR CARD */
        .car-card { background: var(--bg-card); border-radius: 20px; overflow: hidden; transition: all 0.3s ease; border: 1px solid var(--border-color); height: 100%; display: flex; flex-direction: column; }
        .car-card:hover { transform: translateY(-8px); border-color: var(--primary); box-shadow: 0 14px 30px rgba(0, 0, 0, 0.35); }
        .car-image-wrapper { position: relative; overflow: hidden; height: 200px; background: #0d1015; }
        .car-image { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .car-card:hover .car-image { transform: scale(1.06); }
        .status-badge { position: absolute; top: 14px; right: 14px; background: rgba(16, 185, 129, 0.9); color: white; padding: 5px 14px; border-radius: 50px; font-size: 11px; font-weight: 700; }
        .car-info { padding: 20px; display: flex; flex-direction: column; flex-grow: 1; }
        .car-title { font-size: 18px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; }
        .car-price { font-size: 21px; font-weight: 800; color: var(--primary); margin-bottom: 14px; }
        .car-link { text-decoration: none; color: inherit; display: block; height: 100%; }

        .rating-stars { display: inline-flex; gap: 3px; }
        .star-filled { color: #ffc107; }
        .star-empty { color: #323d4d; }

        /* REVIEW CARD */
        .review-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 24px; height: 100%; position: relative; }
        .review-avatar { width: 44px; height: 44px; background: rgba(0, 168, 132, 0.15); color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; }

        @media (max-width: 768px) {
            .nav-menu { flex-wrap: wrap; justify-content: center; }
            .nav-link-custom { padding: 6px 12px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <!-- HEADER NAVBAR -->
    <nav class="navbar-modern">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center w-100">
                <a href="index.php" class="logo">
                    <i class="bi bi-car-front-fill car-icon"></i>
                    <div class="logo-text">Mobil<span>Ku</span></div>
                </a>
                <ul class="nav-menu">
                    <li><a href="index.php" class="nav-link-custom active"><i class="bi bi-grid"></i> Cari Mobil</a></li>
                    <li><a href="#tentang" class="nav-link-custom"><i class="bi bi-info-circle"></i> Tentang</a></li>
                    <li><a href="#kontak" class="nav-link-custom"><i class="bi bi-envelope"></i> Kontak</a></li>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <button class="theme-toggle" id="themeToggle" type="button" title="Ganti Mode Tema">
                        <i class="bi bi-moon-fill"></i>
                    </button>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="user/dashboard.php" class="btn-register"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
                        <a href="logout.php" class="btn-login"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-login"><i class="bi bi-box-arrow-in-right me-1"></i> Login</a>
                        <a href="register.php" class="btn-register"><i class="bi bi-person-plus me-1"></i> Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="container">

            <!-- HERO BANNER SECTION -->
            <div class="hero-catalog">
                <h1><i class="bi bi-car-front-fill me-2"></i>Cari Mobil Impian Anda</h1>
                <p>Temukan mobil bekas berkualitas tinggi dengan harga terbaik dari penjual terpercaya</p>
                <a href="#daftarMobil" class="btn btn-hero">
                    <i class="bi bi-search"></i> Lihat Katalog Mobil
                </a>
            </div>

            <!-- STATISTIK DINAMIS -->
            <div class="stats-row mb-4">
                <div class="row g-3">
                    <div class="col-md-4 col-6">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-car-front"></i></div>
                            <div class="stat-number"><?= number_format($total_mobil) ?></div>
                            <div class="stat-label">Unit Tersedia</div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 col-6">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-star-fill text-warning"></i></div>
                            <div class="stat-number">
                                <?= $avg_rating ?>
                                <div class="rating-stars d-block mt-1">
                                    <?php
                                    $full = floor((float)$avg_rating);
                                    $half = ((float)$avg_rating - $full) >= 0.5;
                                    for($i = 1; $i <= 5; $i++) {
                                        if($i <= $full) {
                                            echo '<i class="bi bi-star-fill star-filled"></i>';
                                        } elseif($half && $i == $full + 1) {
                                            echo '<i class="bi bi-star-half star-filled"></i>';
                                        } else {
                                            echo '<i class="bi bi-star star-empty"></i>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="stat-label mt-1">Rating Pengguna (<?= $total_rating ?> ulasan)</div>
                        </div>
                    </div>

                    <div class="col-md-4 col-12">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                            <div class="stat-number"><?= number_format($total_unit) ?></div>
                            <div class="stat-label">Total Unit Ready</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SEARCH & FILTER SECTION -->
            <div class="search-card mb-4" id="daftarMobil">
                <form method="GET" action="">
                    <div class="search-input-group">
                        <input type="text" name="search" class="search-input" placeholder="🔍 Cari mobil, merek, model..." value="<?= htmlspecialchars($search) ?>">
                        <select name="merek" class="search-select">
                            <option value="">📋 Semua Merek</option>
                            <?php foreach($daftar_merek as $m): ?>
                            <option value="<?= htmlspecialchars($m['merek']) ?>" <?= $merek_filter == $m['merek'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['merek']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-search">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <?php if($search || $merek_filter): ?>
                        <a href="index.php" class="btn-reset">
                            <i class="bi bi-arrow-repeat"></i> Reset
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- MOBIL TERBARU HEADER -->
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                <div>
                    <h4 class="fw-bold m-0"><i class="bi bi-newspaper me-2 text-success"></i> Mobil Terbaru</h4>
                    <p class="text-muted small m-0 mt-1">Pilihan mobil pilihan berkualitas yang siap Anda pesan</p>
                </div>
            </div>

            <!-- DAFTAR KATALOG MOBIL -->
            <?php if(count($mobil) > 0): ?>
                <div class="row g-4 mb-5">
                    <?php foreach($mobil as $m): ?>
                    <div class="col-md-4 col-lg-3">
                        <a href="login.php" class="car-link" title="Login untuk melihat detail">
                            <div class="car-card">
                                <div class="car-image-wrapper">
                                    <span class="status-badge"><i class="bi bi-check-circle-fill me-1"></i>Tersedia</span>
                                    <?php if(!empty($m['foto']) && $m['foto'] != 'no-image.jpg'): ?>
                                        <img src="uploads/<?= htmlspecialchars($m['foto']) ?>" class="car-image" alt="<?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?>">
                                    <?php else: ?>
                                        <div class="car-image d-flex align-items-center justify-content-center">
                                            <i class="bi bi-car-front fs-1 text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="car-info">
                                    <div class="car-title"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                                    <div class="car-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                                    <div class="car-details d-flex justify-content-between text-muted small border-top border-secondary border-opacity-25 pt-2 mt-auto">
                                        <span><i class="bi bi-calendar3 me-1"></i><?= htmlspecialchars($m['tahun']) ?></span>
                                        <span><i class="bi bi-gear-wide me-1"></i><?= htmlspecialchars($m['transmisi'] == 'manual' ? 'Manual' : 'Otomatis') ?></span>
                                    </div>
                                    <div class="seller-name border-top border-secondary border-opacity-10 pt-2 mt-2">
                                        <small class="text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($m['penjual_nama'] ?? 'Admin') ?></small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 bg-card rounded-4 border border-secondary border-opacity-25 mb-5">
                    <i class="bi bi-car-front display-1 text-muted"></i>
                    <h5 class="mt-3 text-white fw-bold">Belum Ada Mobil Tersedia</h5>
                    <p class="text-muted small">Silakan cek kembali secara berkala.</p>
                </div>
            <?php endif; ?>

            <!-- SEKSI ULASAN & RATING PENGGUNA -->
            <hr class="border-secondary opacity-25 my-5">

            <div class="mb-4" id="tentang">
                <h4 class="fw-bold m-0"><i class="bi bi-chat-square-quote-fill me-2 text-warning"></i> Ulasan & Penilaian Pembeli</h4>
                <p class="text-muted small m-0 mt-1">Tanggapan jujur dari pembeli yang telah sukses bertransaksi di MobilKu</p>
            </div>

            <?php if(count($daftar_ulasan) > 0): ?>
                <div class="row g-4 mb-4">
                    <?php foreach($daftar_ulasan as $u): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="review-card">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="review-avatar">
                                    <?= strtoupper(substr($u['username'] ?? 'U', 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-bold text-white small"><?= htmlspecialchars($u['username'] ?? 'Pembeli MobilKu') ?></div>
                                    <div class="text-muted" style="font-size: 11px;">
                                        Unit: <strong><?= htmlspecialchars(($u['merek'] ?? '') . ' ' . ($u['model'] ?? '')) ?></strong>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="rating-stars mb-3">
                                <?php 
                                $starVal = (int)($u['rating'] ?? 5);
                                for($star = 1; $star <= 5; $star++): 
                                ?>
                                    <i class="bi bi-star-fill <?= $star <= $starVal ? 'star-filled' : 'star-empty' ?>"></i>
                                <?php endfor; ?>
                            </div>

                            <p class="text-muted small mb-0 lh-base">
                                <?= !empty($u['ulasan']) ? '"' . htmlspecialchars($u['ulasan']) . '"' : '<em class="opacity-50">Pengguna hanya memberikan penilaian bintang.</em>' ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="p-4 rounded-4 text-center bg-card border border-secondary border-opacity-25 mb-4">
                    <i class="bi bi-chat-left-dots text-muted fs-3"></i>
                    <p class="text-muted small mt-2 mb-0">Belum ada ulasan pembeli yang ditambahkan.</p>
                </div>
            <?php endif; ?>

            <!-- INFORMASI KONTAK -->
            <div id="kontak" class="p-4 rounded-4 bg-card border border-secondary border-opacity-25 mt-5">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="fw-bold text-white mb-2"><i class="bi bi-headset me-2 text-success"></i>Butuh Bantuan Transaksi?</h5>
                        <p class="text-muted small mb-0">Tim MobilKu siap membantu Anda selama jam operasional (09.00 - 18.00 WIB)</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="login.php" class="btn btn-sm btn-success rounded-pill px-4 py-2 fw-bold">Hubungi Kami</a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- FOOTER MODERN -->
    <footer class="footer-modern mt-5 pt-5 border-top border-secondary border-opacity-25" style="background: var(--footer-bg); color: var(--text-secondary);">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 mb-4">
                    <div class="footer-logo fs-4 fw-bold text-white mb-3">
                        <i class="bi bi-car-front-fill text-success"></i> Mobil<span style="color: var(--primary);">Ku</span>
                    </div>
                    <p class="small">Platform jual beli mobil bekas terpercaya di Indonesia. Kami hadir untuk memudahkan Anda menemukan mobil impian dengan transaksi transparan dan aman.</p>
                </div>
                <div class="col-lg-4 mb-4">
                    <h5 class="text-white fw-bold mb-3">Jam Operasional</h5>
                    <ul class="list-unstyled text-muted small">
                        <li class="mb-2"><i class="bi bi-clock me-2 text-success"></i>Senin - Jumat: 09:00 - 18:00 WIB</li>
                        <li class="mb-2"><i class="bi bi-clock me-2 text-success"></i>Sabtu: 09:00 - 15:00 WIB</li>
                        <li><i class="bi bi-x-circle me-2 text-danger"></i>Minggu: Tutup</li>
                    </ul>
                </div>
                <div class="col-lg-4 mb-4">
                    <h5 class="text-white fw-bold mb-3">Kantor Pusat</h5>
                    <p class="text-muted small mb-2"><i class="bi bi-geo-alt-fill me-2 text-success"></i>Jl. Sudirman No. 123, Jakarta Selatan 12190, Indonesia</p>
                    <p class="text-muted small"><i class="bi bi-envelope-fill me-2 text-success"></i>support@mobilku.id</p>
                </div>
            </div>
            <div class="text-center py-3 border-top border-secondary border-opacity-25 text-muted small">
                <p class="mb-0">&copy; <?= date('Y') ?> MobilKu - Platform Jual Beli Mobil Bekas Terpercaya. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // SCRIPT SWITCH LIGHT / DARK MODE
        const themeToggle = document.getElementById('themeToggle');
        const icon = themeToggle.querySelector('i');
        
        function setTheme(theme) {
            if (theme === 'light') {
                document.body.classList.add('light-mode');
                icon.classList.remove('bi-moon-fill');
                icon.classList.add('bi-sun-fill');
                localStorage.setItem('theme', 'light');
            } else {
                document.body.classList.remove('light-mode');
                icon.classList.remove('bi-sun-fill');
                icon.classList.add('bi-moon-fill');
                localStorage.setItem('theme', 'dark');
            }
        }
        
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            setTheme('light');
        } else {
            setTheme('dark');
        }
        
        themeToggle.addEventListener('click', () => {
            if (document.body.classList.contains('light-mode')) {
                setTheme('dark');
            } else {
                setTheme('light');
            }
        });
    </script>
</body>
</html>