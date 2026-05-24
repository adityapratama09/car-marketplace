<?php
$title = 'Detail Mobil';
require_once 'header.php';

$id_mobil = $_GET['id'] ?? 0;
$error = '';

// Ambil detail mobil
$stmt = $pdo->prepare("
    SELECT m.*, u.nama as penjual_nama 
    FROM mobil m 
    LEFT JOIN users u ON m.penjual_id = u.id 
    WHERE m.id = ?
");
$stmt->execute([$id_mobil]);
$mobil = $stmt->fetch();

if (!$mobil) {
    echo '<script>alert("Mobil tidak ditemukan!"); window.location.href="dashboard.php";</script>';
    exit();
}

$harga_mobil = $mobil['harga'];
$is_available = ($mobil['status'] == 'tersedia' && $mobil['stok'] > 0);
?>

<style>
    .detail-image { width: 100%; max-height: 350px; object-fit: cover; border-radius: 12px; }
    .spec-card { background: #f8f9fc; border-radius: 12px; padding: 20px; margin-bottom: 15px; }
    .harga-mobil { font-size: 28px; font-weight: bold; color: #00a884; }
    .btn-booking { background: linear-gradient(135deg, #00a884 0%, #008f6b 100%); color: white; padding: 14px; border-radius: 10px; font-weight: bold; width: 100%; border: none; font-size: 16px; margin-top: 20px; }
    .btn-booking:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
    .btn-disabled { background: #ccc; cursor: not-allowed; }
</style>

<div class="d-flex justify-content-between mb-4">
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Katalog
    </a>
</div>

<?php if($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="row">
    <!-- Kolom Kiri: Foto -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <?php if($mobil['foto'] && $mobil['foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= $mobil['foto'] ?>" class="detail-image">
                <?php else: ?>
                    <div style="height: 300px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; border-radius: 12px;">
                        <i class="bi bi-car-front fs-1 text-white"></i>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Kolom Kanan: Spesifikasi + Harga + Tombol Booking -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="mb-2"><?= $mobil['merek'] . ' ' . $mobil['model'] ?></h2>
                <div class="harga-mobil">Rp <?= number_format($harga_mobil, 0, ',', '.') ?></div>
                <hr>
                
                <div class="spec-card">
                    <h6><i class="bi bi-info-circle"></i> Spesifikasi</h6>
                    <table class="table table-sm mt-2">
                        <tr><th width="35%">Tahun</th><td><?= $mobil['tahun'] ?></td></tr>
                        <tr><th>Warna</th><td><?= $mobil['warna'] ?? '-' ?></td></tr>
                        <tr><th>Transmisi</th><td><?= $mobil['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></td></tr>
                        <tr><th>Stok</th><td><?= $mobil['stok'] ?> unit</th></tr>
                        <td><th>Penjual</th><td><?= $mobil['penjual_nama'] ?? 'Admin' ?></th></tr>
                    </table>
                </div>
                
                <div class="spec-card">
                    <h6><i class="bi bi-card-text"></i> Deskripsi</h6>
                    <p><?= nl2br(htmlspecialchars($mobil['deskripsi'] ?? '-')) ?></p>
                </div>
                
                <?php if(!$is_available): ?>
                    <div class="alert alert-warning text-center">
                        <i class="bi bi-info-circle"></i> Mobil sedang dipesan oleh pembeli lain.
                    </div>
                <?php else: ?>
                    <a href="form_pemesanan.php?id=<?= $mobil['id'] ?>" class="btn-booking btn">
    <i class="bi bi-cart-check"></i> Booking Sekarang
</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>