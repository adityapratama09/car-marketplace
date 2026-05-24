<?php
$title = 'Pembayaran DP';
require_once 'header.php';

$id_pesanan = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model 
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.id = ? AND p.pembeli_id = ?
");
$stmt->execute([$id_pesanan, $user_id]);
$pesanan = $stmt->fetch();

if (!$pesanan || $pesanan['status'] != 'booking') {
    header('Location: pesanan.php');
    exit();
}

$dp_30 = $pesanan['total_harga'] * 0.3;
$booking_fee = $pesanan['booking_fee'] ?? 500000;
$sisa_dp = $dp_30;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar_dp'])) {
    $metode = $_POST['metode'];
    $catatan = $_POST['catatan'] ?? '';
    
    $target_dir = "../uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    $bukti_transfer = 'dp_' . time() . '_' . $_FILES['bukti']['name'];
    move_uploaded_file($_FILES['bukti']['tmp_name'], $target_dir . $bukti_transfer);
    
    $kode_pembayaran = 'DP-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $stmt = $pdo->prepare("
        INSERT INTO pembayaran (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, catatan, status, tanggal_bayar) 
        VALUES (?, ?, ?, ?, ?, ?, 'menunggu', NOW())
    ");
    $stmt->execute([$id_pesanan, $kode_pembayaran, $metode, $sisa_dp, $bukti_transfer, $catatan]);
    
    $pdo->prepare("UPDATE pesanan SET status = 'menunggu_pembayaran' WHERE id = ?")->execute([$id_pesanan]);
    
    $_SESSION['notif'] = "✅ Pembayaran DP berhasil dikirim! Menunggu konfirmasi admin.";
    $_SESSION['notif_type'] = 'success';
    header('Location: pesanan.php');
    exit();
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Pembayaran DP 30%</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong><?= $pesanan['merek'] . ' ' . $pesanan['model'] ?></strong><br>
                    Kode Pesanan: <?= $pesanan['kode_pesanan'] ?><br>
                    <span class="fw-bold">DP: Rp <?= number_format($sisa_dp, 0, ',', '.') ?></span>
                </div>
                
                <div class="alert alert-warning">
                    <strong>Transfer ke Virtual Account:</strong><br>
                    BCA: 8880 1234 5678 9012<br>
                    Mandiri: 8890 1234 5678 9012<br>
                    BNI: 8860 1234 5678 9012<br>
                    BRI: 8881 1234 5678 9012<br>
                    Atas nama: PT MobilKu
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label>Metode Pembayaran</label>
                        <select name="metode" class="form-control">
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Upload Bukti Transfer</label>
                        <input type="file" name="bukti" class="form-control" accept="image/*" required>
                    </div>
                    <div class="mb-3">
                        <label>Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" name="bayar_dp" class="btn btn-success w-100">Bayar DP Sekarang</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>