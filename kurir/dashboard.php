<?php
$title = 'Dashboard Kurir';
require_once 'header.php';

// Update status kurir menjadi aktif saat login
$pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE id = ?")->execute([$_SESSION['kurir_id']]);

// Statistik
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'menunggu_kurir'");
$stmt->execute([$_SESSION['kurir_id']]);
$menunggu = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'dalam_perjalanan'");
$stmt->execute([$_SESSION['kurir_id']]);
$perjalanan = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'selesai'");
$stmt->execute([$_SESSION['kurir_id']]);
$selesai = $stmt->fetchColumn();

// Pengiriman aktif
$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, ps.total_harga, u.username as pembeli_nama, u.alamat, u.no_telp as pembeli_telp
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    WHERE p.kurir_id = ? AND p.status IN ('menunggu_kurir', 'dalam_perjalanan')
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['kurir_id']]);
$pengiriman = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card-stats">
            <i class="bi bi-clock-history fs-1 text-warning"></i>
            <div class="number"><?= $menunggu ?></div>
            <div class="text-muted">Menunggu Diambil</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stats">
            <i class="bi bi-truck fs-1 text-primary"></i>
            <div class="number"><?= $perjalanan ?></div>
            <div class="text-muted">Dalam Perjalanan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stats">
            <i class="bi bi-check-circle fs-1 text-success"></i>
            <div class="number"><?= $selesai ?></div>
            <div class="text-muted">Selesai Dikirim</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <h5><i class="bi bi-box-seam"></i> Pengiriman Aktif</h5>
    </div>
    <div class="card-body p-0">
        <?php if(count($pengiriman) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Pengiriman</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Alamat</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pengiriman as $p): ?>
                        <tr>
                            <td><strong><?= $p['kode_pengiriman'] ?></strong></td>
                            <td><?= $p['kode_pesanan'] ?></td>
                            <td>
                                <?= htmlspecialchars($p['pembeli_nama']) ?><br>
                                <small class="text-muted"><?= $p['pembeli_telp'] ?></small>
                            </td>
                            <td><small><?= htmlspecialchars(substr($p['alamat_pengiriman'], 0, 40)) ?>...</small></td>
                            <td>
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <span class="badge bg-warning text-dark">Menunggu Diambil</span>
                                <?php elseif($p['status'] == 'dalam_perjalanan'): ?>
                                    <span class="badge bg-primary">Dalam Perjalanan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <button class="btn btn-sm btn-success" onclick="ambilPengiriman(<?= $p['id'] ?>, '<?= $p['kode_pengiriman'] ?>')">
                                        <i class="bi bi-box-arrow-right"></i> Ambil
                                    </button>
                                <?php elseif($p['status'] == 'dalam_perjalanan'): ?>
                                    <button class="btn btn-sm btn-info" onclick="selesaikanPengiriman(<?= $p['id'] ?>, '<?= $p['kode_pengiriman'] ?>')">
                                        <i class="bi bi-check-circle"></i> Sampai Tujuan
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <h5 class="mt-3">Tidak Ada Pengiriman Aktif</h5>
                <p class="text-muted">Belum ada pengiriman yang ditugaskan.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function ambilPengiriman(id, kode) {
    Swal.fire({
        title: 'Ambil Pengiriman?',
        text: 'Anda akan mengambil pengiriman ' + kode,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Ya, Ambil!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=dalam_perjalanan'
            }).then(() => location.reload());
        }
    });
}

function selesaikanPengiriman(id, kode) {
    Swal.fire({
        title: 'Selesaikan Pengiriman?',
        text: 'Konfirmasi bahwa paket ' + kode + ' sudah sampai tujuan?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#17a2b8',
        confirmButtonText: 'Ya, Selesai!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=sampai_tujuan'
            }).then(() => location.reload());
        }
    });
}
</script>

<?php require_once 'footer.php'; ?>