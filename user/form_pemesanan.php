<?php
session_start();
require_once '../config/database.php';

$id_mobil = $_GET['id'] ?? 0;
$error = '';

// Ambil detail mobil
$stmt = $pdo->prepare("SELECT * FROM mobil WHERE id = ?");
$stmt->execute([$id_mobil]);
$mobil = $stmt->fetch();

if (!$mobil) {
    header('Location: dashboard.php');
    exit();
}

$booking_fee = 500000;

// PROSES BOOKING - STATUS AWAL 'pending'
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking'])) {
    $user_id = $_SESSION['user_id'];
    $kode_pesanan = 'PS-' . date('Ymd') . '-' . rand(1000, 9999);
    $catatan = $_POST['catatan'] ?? '';
    $metode = $_POST['metode'] ?? 'transfer';
    $catatan_bayar = $_POST['catatan_bayar'] ?? '';
    
    $target_dir = "../uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    $bukti_transfer = 'bukti_' . time() . '_' . str_replace(' ', '_', $_FILES['bukti']['name']);
    move_uploaded_file($_FILES['bukti']['tmp_name'], $target_dir . $bukti_transfer);
    
    // STATUS = 'pending' (menunggu konfirmasi admin)
    $stmt = $pdo->prepare("
        INSERT INTO pesanan (kode_pesanan, pembeli_id, mobil_id, total_harga, booking_fee, catatan, status, tanggal_pesanan) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    if ($stmt->execute([$kode_pesanan, $user_id, $id_mobil, $mobil['harga'], $booking_fee, $catatan])) {
        $pesanan_id = $pdo->lastInsertId();
        $kode_pembayaran = 'BY-' . date('Ymd') . '-' . rand(1000, 9999);
        
        $stmt = $pdo->prepare("
            INSERT INTO pembayaran (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, catatan, status, tanggal_bayar) 
            VALUES (?, ?, ?, ?, ?, ?, 'menunggu', NOW())
        ");
        $stmt->execute([$pesanan_id, $kode_pembayaran, $metode, $booking_fee, $bukti_transfer, $catatan_bayar]);
        
        // Update status mobil menjadi dipesan
        $pdo->prepare("UPDATE mobil SET status = 'dipesan', stok = stok - 1 WHERE id = ?")->execute([$id_mobil]);
        
        $_SESSION['notif'] = "✅ Booking berhasil! Menunggu konfirmasi admin.";
        $_SESSION['notif_type'] = 'success';
        header('Location: pesanan.php');
        exit();
    } else {
        $error = "Gagal membuat pesanan!";
    }
}

$title = 'Form Pemesanan';
require_once 'header.php';
?>

<style>
    .booking-card {
        border: none;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    .booking-header {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        color: white;
        padding: 25px;
        text-align: center;
    }
    .booking-header h3 {
        margin: 0;
        font-weight: 600;
    }
    .booking-header p {
        margin: 5px 0 0;
        opacity: 0.9;
    }
    .car-summary {
        background: #f8f9fc;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .car-summary h5 {
        color: #1e3c72;
        font-weight: 600;
        margin-bottom: 15px;
    }
    .price-detail {
        background: #fff3cd;
        border-radius: 15px;
        padding: 20px;
        text-align: center;
    }
    .price-detail .label {
        font-size: 14px;
        color: #856404;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .price-detail .value {
        font-size: 28px;
        font-weight: bold;
        color: #e67e22;
    }
    .method-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }
    .method-item {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 15px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    .method-item:hover {
        border-color: #00a884;
        transform: translateY(-2px);
    }
    .method-item.selected {
        border-color: #00a884;
        background: #e8f5e9;
    }
    .method-icon {
        font-size: 28px;
        margin-bottom: 8px;
    }
    .method-name {
        font-weight: 600;
        font-size: 14px;
    }
    .payment-info {
        background: #d4edda;
        border-radius: 12px;
        padding: 15px;
        margin: 20px 0;
        display: none;
    }
    .btn-submit {
        background: linear-gradient(135deg, #00a884 0%, #008f6b 100%);
        color: white;
        padding: 14px;
        border-radius: 12px;
        font-weight: 600;
        width: 100%;
        border: none;
        font-size: 16px;
        transition: all 0.3s;
    }
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    .btn-submit:disabled {
        background: #ccc;
        transform: none;
        cursor: not-allowed;
    }
    .form-label-custom {
        font-weight: 500;
        margin-bottom: 8px;
        color: #1e3c72;
    }
    .form-control-custom {
        border-radius: 10px;
        border: 1px solid #e0e0e0;
        padding: 12px;
    }
    .form-control-custom:focus {
        border-color: #00a884;
        box-shadow: 0 0 0 3px rgba(0,168,132,0.1);
    }
</style>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="booking-card">
                <div class="booking-header">
                    <h3><i class="bi bi-cart-check"></i> Form Pemesanan</h3>
                    <p>Isi data berikut untuk melakukan booking mobil</p>
                </div>
                
                <div class="p-4">
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <!-- Ringkasan Mobil -->
                    <div class="car-summary">
                        <h5><i class="bi bi-car-front"></i> Detail Mobil</h5>
                        <div class="row">
                            <div class="col-6">
                                <strong><?= $mobil['merek'] . ' ' . $mobil['model'] ?></strong><br>
                                <small class="text-muted">Tahun <?= $mobil['tahun'] ?> | <?= $mobil['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></small>
                            </div>
                            <div class="col-6 text-end">
                                <strong>Rp <?= number_format($mobil['harga'], 0, ',', '.') ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Harga Booking -->
                    <div class="price-detail mb-4">
                        <div class="label">Booking Fee</div>
                        <div class="value">Rp <?= number_format($booking_fee, 0, ',', '.') ?></div>
                        <div class="small mt-2">Dibayarkan sekarang untuk melakukan booking</div>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        
                        <!-- Metode Pembayaran -->
                        <label class="form-label-custom"><i class="bi bi-credit-card"></i> Metode Pembayaran</label>
                        <div class="method-grid">
                            <div class="method-item" onclick="pilihMetode('transfer')" id="method_transfer">
                                <div class="method-icon">🏦</div>
                                <div class="method-name">Transfer Bank</div>
                                <small class="text-muted">BCA/Mandiri/BNI/BRI</small>
                            </div>
                            <div class="method-item" onclick="pilihMetode('qris')" id="method_qris">
                                <div class="method-icon">📱</div>
                                <div class="method-name">QRIS</div>
                                <small class="text-muted">Scan QR Code</small>
                            </div>
                            <div class="method-item" onclick="pilihMetode('dana')" id="method_dana">
                                <div class="method-icon">💜</div>
                                <div class="method-name">DANA</div>
                                <small class="text-muted">E-Wallet</small>
                            </div>
                            <div class="method-item" onclick="pilihMetode('gopay')" id="method_gopay">
                                <div class="method-icon">🟢</div>
                                <div class="method-name">GoPay</div>
                                <small class="text-muted">E-Wallet</small>
                            </div>
                        </div>
                        
                        <input type="hidden" name="metode" id="selected_method" required>
                        
                        <!-- Info Transfer Bank -->
                        <div id="transfer_info" class="payment-info">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-bank fs-5"></i>
                                <strong class="flex-grow-1">Transfer ke Virtual Account</strong>
                            </div>
                            <div class="row small">
                                <div class="col-6">BCA: 8880 1234 5678 9012</div>
                                <div class="col-6">Mandiri: 8890 1234 5678 9012</div>
                                <div class="col-6 mt-1">BNI: 8860 1234 5678 9012</div>
                                <div class="col-6 mt-1">BRI: 8881 1234 5678 9012</div>
                            </div>
                            <div class="mt-2 text-success">Atas nama: PT MobilKu</div>
                            <div class="mt-1 fw-bold">Nominal: Rp <?= number_format($booking_fee, 0, ',', '.') ?></div>
                        </div>
                        
                        <!-- Info QRIS -->
                        <div id="qris_info" class="payment-info text-center">
                            <i class="bi bi-qr-code fs-2 mb-2 d-block"></i>
                            <strong>Scan QR Code</strong>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=Bayar%20Booking%20Fee%20Rp<?= $booking_fee ?>" class="my-2">
                            <div class="fw-bold">Nominal: Rp <?= number_format($booking_fee, 0, ',', '.') ?></div>
                        </div>
                        
                        <!-- Info E-Wallet -->
                        <div id="ewallet_info" class="payment-info">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-phone fs-5"></i>
                                <strong>Transfer ke E-Wallet</strong>
                            </div>
                            <div>DANA: 081234567890</div>
                            <div>GoPay: 081234567890</div>
                            <div class="mt-2 text-success">Atas nama: PT MobilKu</div>
                            <div class="mt-1 fw-bold">Nominal: Rp <?= number_format($booking_fee, 0, ',', '.') ?></div>
                        </div>
                        
                        <!-- Upload Bukti -->
                        <div class="mb-3 mt-3">
                            <label class="form-label-custom"><i class="bi bi-image"></i> Upload Bukti Pembayaran</label>
                            <input type="file" name="bukti" class="form-control form-control-custom" accept="image/*" required>
                            <small class="text-muted">Upload screenshot bukti transfer / QRIS scan</small>
                        </div>
                        
                        <!-- Catatan Pembayaran -->
                        <div class="mb-3">
                            <label class="form-label-custom"><i class="bi bi-pencil"></i> Catatan Pembayaran</label>
                            <textarea name="catatan_bayar" class="form-control form-control-custom" rows="2" placeholder="Nama pengirim, bank asal..."></textarea>
                        </div>
                        
                        <!-- Tombol Submit -->
                        <button type="submit" name="booking" class="btn-submit" id="btnBooking" disabled>
                            <i class="bi bi-cart-check"></i> Booking Sekarang - Rp <?= number_format($booking_fee, 0, ',', '.') ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function pilihMetode(method) {
    // Reset semua pilihan
    document.querySelectorAll('.method-item').forEach(item => {
        item.classList.remove('selected');
    });
    document.getElementById('method_' + method).classList.add('selected');
    document.getElementById('selected_method').value = method;
    
    // Sembunyikan semua info
    document.getElementById('transfer_info').style.display = 'none';
    document.getElementById('qris_info').style.display = 'none';
    document.getElementById('ewallet_info').style.display = 'none';
    
    // Tampilkan info sesuai metode
    if (method == 'transfer') {
        document.getElementById('transfer_info').style.display = 'block';
    } else if (method == 'qris') {
        document.getElementById('qris_info').style.display = 'block';
    } else {
        document.getElementById('ewallet_info').style.display = 'block';
    }
    
    // Aktifkan tombol
    document.getElementById('btnBooking').disabled = false;
}

// Sembunyikan semua info awal
document.getElementById('transfer_info').style.display = 'none';
document.getElementById('qris_info').style.display = 'none';
document.getElementById('ewallet_info').style.display = 'none';
</script>

<?php require_once 'footer.php'; ?>