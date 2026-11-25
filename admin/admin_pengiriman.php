<?php
$title = 'Kelola Pengiriman';
require_once 'header.php';

// Ambil pesanan yang sudah selesai pembayaran dan belum ada pengiriman
$stmt = $pdo->prepare("
    SELECT p.*, u.username as pembeli_nama, u.alamat, m.merek, m.model
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.status = 'selesai' 
    AND NOT EXISTS (SELECT 1 FROM pengiriman WHERE pesanan_id = p.id)
    ORDER BY p.id DESC
");
$stmt->execute();
$pesanan_ready = $stmt->fetchAll();

// Ambil semua kurir aktif
$stmt = $pdo->prepare("SELECT k.*, u.username FROM kurir k JOIN users u ON k.user_id = u.user_id WHERE k.status = 'aktif'");
$stmt->execute();
$kurir = $stmt->fetchAll();

// Proses tugaskan kurir
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tugaskan'])) {
    $pesanan_id = $_POST['pesanan_id'];
    $kurir_id = $_POST['kurir_id'];
    $kode_pengiriman = 'PG-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // Ambil alamat dari pesanan
    $stmt = $pdo->prepare("SELECT alamat FROM users WHERE user_id = (SELECT pembeli_id FROM pesanan WHERE id = ?)");
    $stmt->execute([$pesanan_id]);
    $alamat = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("INSERT INTO pengiriman (kode_pengiriman, pesanan_id, kurir_id, alamat_pengiriman, status) VALUES (?, ?, ?, ?, 'menunggu_kurir')");
    $stmt->execute([$kode_pengiriman, $pesanan_id, $kurir_id, $alamat]);
    
    // Update status kurir menjadi sedang_antar
    $pdo->prepare("UPDATE kurir SET status = 'sedang_antar' WHERE id = ?")->execute([$kurir_id]);
    
    $_SESSION['success'] = "Kurir berhasil ditugaskan!";
    header("Location: pengiriman.php");
    exit();
}
?>

<style>
    .table-pengiriman th {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        color: white;
    }
</style>

<div class="row">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-white">
                <h5><i class="bi bi-box-seam"></i> Pesanan Siap Kirim</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead>
                            <tr><th>Kode</th><th>Mobil</th><th>Pembeli</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($pesanan_ready as $p): ?>
                            <tr>
                                <td><?= $p['kode_pesanan'] ?></td>
                                <td><?= $p['merek'] . ' ' . $p['model'] ?></td>
                                <td><?= $p['pembeli_nama'] ?></td>
                                <td>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#tugaskanModal" 
                                            data-id="<?= $p['id'] ?>" 
                                            data-kode="<?= $p['kode_pesanan'] ?>"
                                            data-pembeli="<?= $p['pembeli_nama'] ?>"
                                            data-alamat="<?= $p['alamat'] ?>">
                                        <i class="bi bi-truck"></i> Tugaskan
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-white">
                <h5><i class="bi bi-list-check"></i> Daftar Pengiriman</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-pengiriman mb-0">
                        <thead>
                            <tr>
                                <th>Kode Kirim</th>
                                <th>Kode Pesanan</th>
                                <th>Kurir</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare("
                                SELECT p.*, ps.kode_pesanan, k.nama_lengkap as kurir_nama
                                FROM pengiriman p
                                JOIN pesanan ps ON p.pesanan_id = ps.id
                                LEFT JOIN kurir k ON p.kurir_id = k.id
                                ORDER BY p.id DESC
                            ");
                            $stmt->execute();
                            $pengiriman = $stmt->fetchAll();
                            ?>
                            <?php foreach($pengiriman as $p): ?>
                            <tr>
                                <td><?= $p['kode_pengiriman'] ?></td>
                                <td><?= $p['kode_pesanan'] ?></td>
                                <td><?= $p['kurir_nama'] ?? '-' ?></td>
                                <td>
                                    <?php if($p['status'] == 'menunggu_kurir'): ?>
                                        <span class="badge bg-warning">Menunggu Kurir</span>
                                    <?php elseif($p['status'] == 'dalam_perjalanan'): ?>
                                        <span class="badge bg-primary">Dalam Perjalanan</span>
                                    <?php elseif($p['status'] == 'selesai'): ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php endif; ?>
                                 </td>
                             </tr>
                            <?php endforeach; ?>
                        </tbody>
                     </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tugaskan Kurir -->
<div class="modal fade" id="tugaskanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-truck"></i> Tugaskan Kurir</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="pesanan_id" id="pesanan_id">
                    <div class="mb-2">
                        <label>Kode Pesanan</label>
                        <input type="text" id="kode_pesanan" class="form-control" readonly>
                    </div>
                    <div class="mb-2">
                        <label>Pembeli</label>
                        <input type="text" id="pembeli_nama" class="form-control" readonly>
                    </div>
                    <div class="mb-2">
                        <label>Alamat Pengiriman</label>
                        <textarea id="alamat" class="form-control" rows="2" readonly></textarea>
                    </div>
                    <div class="mb-2">
                        <label>Pilih Kurir</label>
                        <select name="kurir_id" class="form-control" required>
                            <option value="">-- Pilih Kurir --</option>
                            <?php foreach($kurir as $k): ?>
                            <option value="<?= $k['id'] ?>"><?= $k['nama_lengkap'] ?> (<?= $k['kendaraan'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tugaskan" class="btn btn-primary">Tugaskan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('tugaskanModal').addEventListener('show.bs.modal', function(event) {
    var button = event.relatedTarget;
    document.getElementById('pesanan_id').value = button.getAttribute('data-id');
    document.getElementById('kode_pesanan').value = button.getAttribute('data-kode');
    document.getElementById('pembeli_nama').value = button.getAttribute('data-pembeli');
    document.getElementById('alamat').value = button.getAttribute('data-alamat');
});
</script>

<?php require_once 'footer.php'; ?>