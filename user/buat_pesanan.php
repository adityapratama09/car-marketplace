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

$booking_fee = 500000;
$harga_mobil = $mobil['harga'];

// PROSES BOOKING
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking'])) {
    $user_id = $_SESSION['user_id'];
    $kode_pesanan = 'PS-' . date('Ymd') . '-' . rand(1000, 9999);
    $catatan = $_POST['catatan'] ?? '';
    $catatan_bayar = $_POST['catatan_bayar'] ?? '';
    
    // Upload bukti transfer
    $target_dir = "../uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    $bukti_transfer = 'bukti_' . time() . '_' . str_replace(' ', '_', $_FILES['bukti']['name']);
    move_uploaded_file($_FILES['bukti']['tmp_name'], $target_dir . $bukti_transfer);
    
    // Insert ke pesanan
    $stmt = $pdo->prepare("
        INSERT INTO pesanan (kode_pesanan, pembeli_id, mobil_id, total_harga, booking_fee, catatan, status, tanggal_pesanan) 
        VALUES (?, ?, ?, ?, ?, ?, 'booking', NOW())
    ");
    
    if ($stmt->execute([$kode_pesanan, $user_id, $id_mobil, $harga_mobil, $booking_fee, $catatan])) {
        $pesanan_id = $pdo->lastInsertId();
        $kode_pembayaran = 'BY-' . date('Ymd') . '-' . rand(1000, 9999);
        
        $stmt = $pdo->prepare("
            INSERT INTO pembayaran (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, catatan, status, tanggal_bayar) 
            VALUES (?, ?, 'transfer', ?, ?, ?, 'menunggu', NOW())
        ");
        $stmt->execute([$pesanan_id, $kode_pembayaran, $booking_fee, $bukti_transfer, $catatan_bayar]);
        
        // Update status mobil
        $pdo->prepare("UPDATE mobil SET status = 'dipesan', stok = stok - 1 WHERE id = ?")->execute([$id_mobil]);
        
        $_SESSION['notif'] = "✅ Booking berhasil!";
        $_SESSION['notif_type'] = 'success';
        header('Location: pesanan.php');
        exit();
    } else {
        $error = "Gagal membuat pesanan!";
    }
}
?>

<style>
    .detail-image { width: 100%; max-height: 300px; object-fit: cover; border-radius: 12px; }
    .booking-box { background: #fff3cd; border: 1px solid #ffc107; border-radius: 12px; padding: 15px; text-align: center; margin-bottom: 20px; }
    .booking-box .value { font-size: 28px; font-weight: bold; color: #e67e22; }
    .btn-booking { background: #00a884; color: white; padding: 12px; border-radius: 8px; font-weight: bold; width: 100%; border: none; font-size: 16px; }
    .btn-booking:hover { background: #008f6b; }
</style>

<div class="d-flex justify-content-between mb-4">
    <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Katalog</a>
</div>

<?php if($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body text-center">
                <?php if($mobil['foto'] && $mobil['foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= $mobil['foto'] ?>" class="detail-image">
                <?php else: ?>
                    <div style="height: 250px; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-car-front fs-1 text-muted"></i>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body">
                <h6><i class="bi bi-info-circle"></i> Spesifikasi</h6>
                <table class="table table-sm">
                    <tr><th>Merek</th><td><?= $mobil['merek'] ?></td></tr>
                    <tr><th>Model</th><td><?= $mobil['model'] ?></td></tr>
                    <tr><th>Tahun</th><td><?= $mobil['tahun'] ?></td></tr>
                    <tr><th>Warna</th><td><?= $mobil['warna'] ?? '-' ?></td></tr>
                    <tr><th>Transmisi</th><td><?= $mobil['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></td></tr>
                    <tr><th>Penjual</th><td><?= $mobil['penjual_nama'] ?? 'Admin' ?></td></tr>
                    <tr><th>Harga</th><td class="fw-bold">Rp <?= number_format($harga_mobil, 0, ',', '.') ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h2><?= $mobil['merek'] . ' ' . $mobil['model'] ?></h2>
                <hr>
                
                <div class="booking-box">
                    <div class="value">Rp <?= number_format($booking_fee, 0, ',', '.') ?></div>
                    <div>Booking Fee</div>
                    <small>Dibayarkan sekarang untuk melakukan booking</small>
                </div>
                
                <div class="alert alert-info">
                    <strong>Informasi Transfer:</strong><br>
                    Bank BCA: 8880 1234 5678 9012<br>
                    Bank Mandiri: 8890 1234 5678 9012<br>
                    Bank BNI: 8860 1234 5678 9012<br>
                    Bank BRI: 8881 1234 5678 9012<br>
                    Atas nama: <strong>PT MobilKu</strong>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label>Catatan Pesanan (Opsional)</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Alamat pengiriman, dll"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Upload Bukti Pembayaran</label>
                        <input type="file" name="bukti" class="form-control" accept="image/*" required>
                        <small>Upload screenshot bukti transfer</small>
                    </div>
                    
                    <div class="mb-3">
                        <label>Catatan Pembayaran (Opsional)</label>
                        <textarea name="catatan_bayar" class="form-control" rows="2" placeholder="Contoh: Nama pengirim"></textarea>
                    </div>
                    
                    <button type="submit" name="booking" class="btn-booking">
                        <i class="bi bi-cart-check"></i> Booking Sekarang (Rp <?= number_format($booking_fee, 0, ',', '.') ?>)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>