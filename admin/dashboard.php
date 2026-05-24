<?php
$title = 'Dashboard';
require_once 'header.php';

// Hitung statistik
$stmt = $pdo->query("SELECT COUNT(*) as total FROM mobil");
$totalMobil = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(stok) as total FROM mobil");
$totalStok = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM pesanan WHERE status = 'pending'");
$bookingAktif = $stmt->fetch()['total'];

// PERUBAHAN: Deteksi PENJUAL dari tabel penjualan_mobil (user yang pernah menjual)
$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as total FROM penjualan_mobil WHERE status = 'disetujui'");
$totalPenjual = $stmt->fetch()['total'];

// PERUBAHAN: Deteksi PEMBELI dari tabel pesanan (user yang pernah membeli)
$stmt = $pdo->query("SELECT COUNT(DISTINCT pembeli_id) as total FROM pesanan");
$totalPembeli = $stmt->fetch()['total'];

// Total user (role = user)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$totalUser = $stmt->fetch()['total'];

// Tambahan: Total penawaran pending
$stmt = $pdo->query("SELECT COUNT(*) as total FROM penjualan_mobil WHERE status = 'pending'");
$totalPenawaranPending = $stmt->fetch()['total'];
?>

<div class="row">
    <div class="col-md-12">
        <div class="alert alert-success">
            <i class="bi bi-check-circle"></i> Selamat datang, <strong><?= $_SESSION['nama'] ?></strong>! Anda login sebagai Administrator.
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <div class="card-stats bg-primary">
            <h5>Total Mobil</h5>
            <h2><?= $totalMobil ?></h2>
            <small>Unit Mobil</small>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card-stats bg-success">
            <h5>Total Stok</h5>
            <h2><?= $totalStok ?></h2>
            <small>Unit Tersedia</small>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card-stats bg-warning">
            <h5>Booking Aktif</h5>
            <h2><?= $bookingAktif ?></h2>
            <small>Pesanan Pending</small>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card-stats bg-info">
            <h5>Total User</h5>
            <h2><?= $totalUser ?></h2>
            <small>Terdaftar</small>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-4 mb-3">
        <div class="card-stats bg-secondary">
            <h5>Penjual Aktif</h5>
            <h2><?= $totalPenjual ?></h2>
            <small>User yang pernah menjual</small>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card-stats bg-dark">
            <h5>Pembeli Aktif</h5>
            <h2><?= $totalPembeli ?></h2>
            <small>User yang pernah membeli</small>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card-stats bg-danger">
            <h5>Penawaran Pending</h5>
            <h2><?= $totalPenawaranPending ?></h2>
            <small>Menunggu verifikasi</small>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>