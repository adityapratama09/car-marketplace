<?php
$title = "Ajukan Refund";
require_once 'header.php';
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data pesanan
$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model 
    FROM pesanan p 
    JOIN mobil m ON p.mobil_id = m.id 
    WHERE p.id = ? AND p.pembeli_id = ?
");
$stmt->execute([$pesanan_id, $user_id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    echo "<div class='alert alert-danger'>Pesanan tidak ditemukan!</div>";
    require_once 'footer.php';
    exit;
}

// Proses ajukan refund
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $alasan = $_POST['alasan'] ?? '';
    
    if (empty($alasan)) {
        $error = "Alasan refund harus diisi!";
    } else {
        $stmt = $pdo->prepare("
            UPDATE pesanan 
            SET refund_status = 'pending', 
                alasan_refund = ?, 
                tanggal_refund = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$alasan, $pesanan_id]);
        
        echo "<div class='alert alert-success'>✅ Pengajuan refund berhasil! Admin akan memproses dalam 1x24 jam.</div>";
        echo "<meta http-equiv='refresh' content='2;url=pesanan_saya.php'>";
    }
}
?>

<style>
.card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; }
.card-body { padding: 25px; }
.form-control { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 12px; }
.form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(0,168,132,0.1); }
.btn-submit { background: var(--primary); color: white; border: none; padding: 12px 30px; border-radius: 30px; font-weight: bold; }
.btn-submit:hover { background: var(--primary-dark); transform: translateY(-2px); }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-arrow-return-left"></i> Ajukan Refund</h4>
        <a href="pesanan_saya.php" class="btn btn-outline-secondary">Kembali</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="alert alert-warning">
                <i class="bi bi-info-circle"></i> Refund hanya dapat diajukan jika pesanan sudah <strong>HANGUS</strong> atau <strong>SELESAI</strong>.
            </div>
            
            <h5>Detail Pesanan</h5>
            <table class="table">
                <tr><th>Kode Pesanan</th><td><strong><?= $pesanan['kode_pesanan'] ?></strong></td></tr>
                <tr><th>Mobil</th><td><?= $pesanan['merek'] . ' ' . $pesanan['model'] ?></td></tr>
                <tr><th>Total Harga</th><td>Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></td></tr>
                <tr><th>Booking Fee</th><td>Rp <?= number_format($pesanan['booking_fee'], 0, ',', '.') ?></td></tr>
            </table>
            
            <hr>
            
            <?php if($pesanan['refund_status'] == 'pending'): ?>
                <div class='alert alert-info'>⏳ Pengajuan refund sedang diproses admin.</div>
            <?php elseif($pesanan['refund_status'] == 'approved'): ?>
                <div class='alert alert-success'>✅ Refund telah disetujui! Dana akan dikembalikan dalam 3-7 hari kerja.</div>
            <?php elseif($pesanan['refund_status'] == 'rejected'): ?>
                <div class='alert alert-danger'>❌ Refund ditolak. Alasan: <?= $pesanan['alasan_refund_ditolak'] ?></div>
            <?php else: ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Alasan Refund <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control" rows="4" required 
                                  placeholder="Contoh: Mobil tidak sesuai deskripsi, Kendala teknis, dll"></textarea>
                    </div>
                    <button type="submit" class="btn-submit" onclick="return confirm('Yakin ingin mengajukan refund? Data akan diproses admin.')">
                        <i class="bi bi-send"></i> Ajukan Refund
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>