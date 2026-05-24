<?php
require_once 'config/database.php';

// Get featured cars
$stmt = $pdo->query("SELECT * FROM mobil WHERE status = 'tersedia' AND stok > 0 ORDER BY id DESC LIMIT 6");
$mobil = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jual Beli Mobil - Cari Mobil Impian Anda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0;
        }
        .car-card {
            transition: transform 0.3s;
        }
        .car-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-car-front"></i> MobilKu
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#mobil">Mobil</a></li>
                    <li class="nav-item"><a class="nav-link" href="#tentang">Tentang</a></li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item"><a class="nav-link" href="user/dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link btn btn-primary text-white ms-2" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero text-center">
        <div class="container">
            <h1 class="display-4">Cari Mobil Impian Anda</h1>
            <p class="lead">Temukan mobil bekas berkualitas dengan harga terbaik</p>
            <a href="#mobil" class="btn btn-light btn-lg">Lihat Mobil</a>
        </div>
    </section>
    
    <!-- Mobil Section -->
    <section id="mobil" class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Mobil Terbaru</h2>
            <div class="row">
                <?php foreach($mobil as $m): ?>
                <div class="col-md-4 mb-4">
                    <div class="card car-card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></h5>
                            <p class="card-text">
                                <strong>Tahun:</strong> <?= $m['tahun'] ?><br>
                                <strong>Transmisi:</strong> <?= $m['transmisi'] ?><br>
                                <strong>Warna:</strong> <?= htmlspecialchars($m['warna'] ?? '-') ?><br>
                                <strong>Harga:</strong> <span class="text-primary">Rp <?= number_format($m['harga'], 0, ',', '.') ?></span><br>
                                <strong>Stok:</strong> <?= $m['stok'] ?> unit
                            </p>
                            <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'pembeli'): ?>
                                <a href="#" class="btn btn-primary btn-sm">Booking Sekarang</a>
                            <?php elseif(!isset($_SESSION['user_id'])): ?>
                                <a href="login.php" class="btn btn-secondary btn-sm">Login untuk Booking</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- Tentang Section -->
    <section id="tentang" class="bg-light py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h3>Tentang MobilKu</h3>
                    <p>MobilKu adalah platform jual beli mobil terpercaya yang menghubungkan penjual dan pembeli dengan aman dan nyaman.</p>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-check-circle-fill text-success"></i> 1000+ Mobil Terjual</li>
                        <li><i class="bi bi-check-circle-fill text-success"></i> 500+ Penjual Terpercaya</li>
                        <li><i class="bi bi-check-circle-fill text-success"></i> Garansi Keaslian Dokumen</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h3>Hubungi Kami</h3>
                    <p>
                        <i class="bi bi-envelope"></i> info@mobilku.com<br>
                        <i class="bi bi-telephone"></i> (021) 12345678<br>
                        <i class="bi bi-whatsapp"></i> 08123456789
                    </p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3">
        <p class="mb-0">&copy; 2024 MobilKu - All Rights Reserved</p>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>