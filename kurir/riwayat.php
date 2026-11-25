<?php
$title = 'Riwayat Pengiriman';
require_once 'header.php';

$kurir_id = $_SESSION['kurir_id'];

// Ambil semua pengiriman yang sudah selesai
$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, ps.total_harga, 
           u.username as pembeli_nama, u.alamat, u.no_telp
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    WHERE p.kurir_id = ? AND p.status = 'selesai'
    ORDER BY p.tgl_sampai DESC
");
$stmt->execute([$kurir_id]);
$riwayat = $stmt->fetchAll();

// Statistik
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'selesai'");
$stmt->execute([$kurir_id]);
$total_selesai = $stmt->fetchColumn();
?>

<style>
    .riwayat-card {
        background: white;
        border-radius: 12px;
        padding: 15px;
        margin-bottom: 15px;
        border-left: 4px solid #28a745;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }
    .riwayat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .stats-box {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        margin-bottom: 20px;
    }
    .stats-number {
        font-size: 36px;
        font-weight: bold;
    }
</style>

<div class="stats-box mb-4">
    <div class="stats-number"><?= $total_selesai ?></div>
    <div>Total Pengiriman Selesai</div>
    <small><i class="bi bi-trophy"></i> Selamat! Terus pertahankan</small>
</div>

<div class="card">
    <div class="card-header bg-white">
        <h5><i class="bi bi-clock-history"></i> Riwayat Pengiriman</h5>
    </div>
    <div class="card-body">
        <?php if(count($riwayat) > 0): ?>
            <?php foreach($riwayat as $r): ?>
            <div class="riwayat-card">
                <div class="row">
                    <div class="col-md-3">
                        <div class="fw-bold"><?= $r['kode_pengiriman'] ?></div>
                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($r['tgl_sampai'])) ?></small>
                    </div>
                    <div class="col-md-3">
                        <div><strong>Pesanan:</strong> <?= $r['kode_pesanan'] ?></div>
                        <div><strong>Pembeli:</strong> <?= htmlspecialchars($r['pembeli_nama']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div><strong>Alamat:</strong></div>
                        <small><?= htmlspecialchars(substr($r['alamat_pengiriman'], 0, 60)) ?>...</small>
                    </div>
                    <div class="col-md-2 text-end">
                        <span class="badge bg-success"><i class="bi bi-check-circle"></i> Selesai</span>
                        <div><small class="text-muted">Telp: <?= $r['no_telp'] ?></small></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <h5 class="mt-3">Belum Ada Riwayat</h5>
                <p class="text-muted">Anda belum menyelesaikan pengiriman apapun.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>