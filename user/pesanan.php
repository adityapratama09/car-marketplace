<?php
$title = 'Pesanan Saya';
require_once 'header.php';

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model, m.foto 
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.pembeli_id = ?
    ORDER BY p.tanggal_pesanan DESC
");
$stmt->execute([$user_id]);
$pesanan = $stmt->fetchAll();
?>

<style>
    .status-pending { background: #ffc107; color: #000; padding: 5px 10px; border-radius: 15px; font-size: 11px; display: inline-block; }
    .status-dikonfirmasi { background: #17a2b8; color: #fff; padding: 5px 10px; border-radius: 15px; font-size: 11px; display: inline-block; }
    .status-diproses { background: #28a745; color: #fff; padding: 5px 10px; border-radius: 15px; font-size: 11px; display: inline-block; }
    .status-ditolak { background: #dc3545; color: #fff; padding: 5px 10px; border-radius: 15px; font-size: 11px; display: inline-block; }
    
    .btn-bayar {
        background: #00a884;
        color: white;
        border: none;
        padding: 5px 12px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 12px;
    }
    .btn-bayar:hover {
        background: #008f6b;
        color: white;
    }
</style>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-receipt"></i> Pesanan Saya</h5>
    </div>
    <div class="card-body">
        <?php if(count($pesanan) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Mobil</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pesanan as $p): ?>
                        <tr>
                            <td><strong><?= $p['kode_pesanan'] ?></strong></td>
                            <td><?= $p['merek'] . ' ' . $p['model'] ?></td>
                            <td>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                            <td>
                                <?php if($p['status'] == 'pending'): ?>
                                    <span class="status-pending">Menunggu Konfirmasi</span>
                                <?php elseif($p['status'] == 'dikonfirmasi'): ?>
                                    <span class="status-dikonfirmasi">Dikonfirmasi</span>
                                <?php elseif($p['status'] == 'diproses'): ?>
                                    <span class="status-diproses">Diproses</span>
                                <?php elseif($p['status'] == 'ditolak'): ?>
                                    <span class="status-ditolak">Ditolak</span>
                                <?php else: ?>
                                    <span class="status-pending">Menunggu Konfirmasi</span>
                                <?php endif; ?>
                             </div>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($p['tanggal_pesanan'])) ?></td>
                            <td>
                                <?php if($p['status'] == 'dikonfirmasi'): ?>
                                    <a href="form_pembayaran.php?id=<?= $p['id'] ?>" class="btn-bayar">
                                        <i class="bi bi-credit-card"></i> Bayar
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                             </div>
                            </tr>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">Belum ada pesanan</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>