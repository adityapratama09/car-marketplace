<?php
$title = 'Riwayat Pembayaran';
require_once 'header.php';

$user_id = $_SESSION['user_id'];

// Hanya tampilkan pembayaran booking fee yang sudah dikonfirmasi admin
$stmt = $pdo->prepare("
    SELECT pay.*, p.kode_pesanan, m.merek, m.model
    FROM pembayaran pay
    JOIN pesanan p ON pay.pesanan_id = p.id
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.pembeli_id = ? 
    AND pay.jumlah_bayar <= 500000 
    AND pay.status = 'dikonfirmasi'
    ORDER BY pay.tanggal_bayar DESC
");
$stmt->execute([$user_id]);
$pembayaran = $stmt->fetchAll();
?>

<style>
    .status-dikonfirmasi { background: #28a745; color: #fff; padding: 4px 10px; border-radius: 15px; font-size: 11px; display: inline-block; }
</style>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-credit-card"></i> Riwayat Pembayaran Booking Fee</h5>
    </div>
    <div class="card-body">
        <?php if(count($pembayaran) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Mobil</th>
                            <th>Jumlah</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pembayaran as $pay): ?>
                        <tr>
                            <td><?= $pay['kode_pesanan'] ?></td>
                            <td><?= $pay['merek'] . ' ' . $pay['model'] ?></td>
                            <td>Rp <?= number_format($pay['jumlah_bayar'], 0, ',', '.') ?></td>
                            <td><?= strtoupper($pay['metode_pembayaran']) ?></td>
                            <td><span class="status-dikonfirmasi">Dikonfirmasi</span></td>
                            <td><?= date('d/m/Y', strtotime($pay['tanggal_bayar'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Belum ada riwayat pembayaran
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>