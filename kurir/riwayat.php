<?php
$title = 'Riwayat Pengiriman';
require_once 'header.php';

$kurir_user_id = (int)$_SESSION['user_id'];

// Ambil semua pengiriman yang sudah selesai dan sudah memiliki foto bukti
$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, ps.total_harga, 
           u.username as pembeli_nama, u.alamat, u.no_telp,
           m.merek, m.model, m.tahun
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    JOIN mobil m ON ps.mobil_id = m.id
    WHERE p.kurir_id = ? 
      AND p.status = 'selesai'
      AND p.foto_bukti IS NOT NULL 
      AND p.foto_bukti != ''
    ORDER BY p.tgl_sampai DESC
");
$stmt->execute([$kurir_user_id]);
$riwayat = $stmt->fetchAll();

$total_selesai = count($riwayat);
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
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <div class="fw-bold"><?= htmlspecialchars($r['kode_pengiriman']) ?></div>
                        <small class="text-muted"><?= $r['tgl_sampai'] ? date('d/m/Y H:i', strtotime($r['tgl_sampai'])) : '-' ?></small>
                    </div>
                    <div class="col-md-3">
                        <div><strong>Pesanan:</strong> <?= htmlspecialchars($r['kode_pesanan']) ?></div>
                        <div><strong>Unit:</strong> <?= htmlspecialchars($r['merek'] . ' ' . $r['model']) ?></div>
                        <div><strong>Pembeli:</strong> <?= htmlspecialchars($r['pembeli_nama']) ?></div>
                    </div>
                    <div class="col-md-3">
                        <div><strong>Alamat:</strong></div>
                        <small><?= htmlspecialchars(substr($r['alamat_pengiriman'], 0, 60)) ?>...</small>
                    </div>
                    <div class="col-md-3 text-end">
                        <div class="mb-1">
                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Selesai</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="lihatFotoBukti('../uploads/bukti_pengiriman/<?= htmlspecialchars($r['foto_bukti'], ENT_QUOTES) ?>', '<?= htmlspecialchars($r['kode_pengiriman'], ENT_QUOTES) ?>')">
                            <i class="bi bi-image"></i> Foto Bukti
                        </button>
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

<!-- MODAL LIHAT FOTO BUKTI -->
<div class="modal fade" id="modalLihatBukti" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="judulLihatBukti">Foto Bukti Pengiriman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="imgLihatBukti" src="" alt="Foto Bukti" class="img-fluid rounded border" style="max-height: 380px;">
            </div>
        </div>
    </div>
</div>

<script>
function lihatFotoBukti(url, kode) {
    document.getElementById('judulLihatBukti').innerText = 'Foto Bukti - ' + kode;
    document.getElementById('imgLihatBukti').src = url;
    new bootstrap.Modal(document.getElementById('modalLihatBukti')).show();
}
</script>

<?php require_once 'footer.php'; ?>