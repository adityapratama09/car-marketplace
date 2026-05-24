<?php
// Mulai output buffering untuk mencegah error headers already sent
ob_start();

$title = 'Jual Mobil';
require_once 'header.php';

$user_id = $_SESSION['user_id'];
$error = '';
$kode_penawaran = 'PW-' . date('Ymd') . '-' . rand(1000, 9999);

// PROSES AJUKAN PENAWARAN (DILAKUKAN SEBELUM ADA OUTPUT APAPUN)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajukan_penawaran'])) {
    $merek = $_POST['merek'];
    $model = $_POST['model'];
    $tahun = $_POST['tahun'];
    $warna = $_POST['warna'];
    $transmisi = $_POST['transmisi'];
    $harga_diajukan = $_POST['harga_diajukan'];
    $deskripsi = $_POST['deskripsi'];
    
    $foto_unit = 'no-image.jpg';
    if ($_FILES['foto_unit']['name']) {
        $target_dir = "../uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $foto_unit = 'mobil_' . time() . '_' . str_replace(' ', '_', $_FILES['foto_unit']['name']);
        move_uploaded_file($_FILES['foto_unit']['tmp_name'], $target_dir . $foto_unit);
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO penjualan_mobil (user_id, kode_penawaran, merek, model, tahun, warna, transmisi, 
        harga_diajukan, deskripsi, foto_unit, status, tanggal_pengajuan) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    if ($stmt->execute([$user_id, $kode_penawaran, $merek, $model, $tahun, $warna, $transmisi, 
        $harga_diajukan, $deskripsi, $foto_unit])) {
        $_SESSION['notif'] = "✅ Penawaran berhasil diajukan! Menunggu verifikasi admin.";
        $_SESSION['notif_type'] = 'success';
        header('Location: penjualan.php');
        exit();
    } else {
        $_SESSION['error'] = "Gagal mengajukan penawaran!";
        header('Location: penjualan.php');
        exit();
    }
}

// TAMPILKAN NOTIFIKASI (JIKA ADA)
if (isset($_SESSION['notif'])) {
    $notif = $_SESSION['notif'];
    $type = $_SESSION['notif_type'] ?? 'info';
    unset($_SESSION['notif'], $_SESSION['notif_type']);
    echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
            <i class='bi bi-" . ($type == 'success' ? 'check-circle' : 'exclamation-triangle') . "'></i> 
            {$notif}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

if (isset($_SESSION['error'])) {
    echo "<div class='alert alert-danger'>{$_SESSION['error']}</div>";
    unset($_SESSION['error']);
}

// Ambil riwayat penawaran
$stmt = $pdo->prepare("
    SELECT * FROM penjualan_mobil 
    WHERE user_id = ? 
    ORDER BY tanggal_pengajuan DESC
");
$stmt->execute([$user_id]);
$penawaran = $stmt->fetchAll();

$total_pending = 0;
$total_disetujui = 0;
$total_ditolak = 0;
foreach($penawaran as $p) {
    if($p['status'] == 'pending') $total_pending++;
    if($p['status'] == 'disetujui') $total_disetujui++;
    if($p['status'] == 'ditolak') $total_ditolak++;
}
?>

<style>
    .stat-card { background: white; border-radius: 12px; padding: 15px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
    .stat-number { font-size: 28px; font-weight: bold; }
    .status-disetujui { background: #28a745; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
    .status-ditolak { background: #dc3545; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
    .status-pending { background: #ffc107; color: #000; padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
    .btn-bayar-penjual { background: #00a884; color: white; border: none; border-radius: 8px; padding: 8px 20px; text-decoration: none; display: inline-block; font-size: 13px; }
    .btn-bayar-penjual:hover { background: #008f6b; color: white; }
    .foto-preview-small { width: 80px; height: 60px; object-fit: cover; border-radius: 8px; }
</style>

<!-- Statistik Ringkasan -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-number text-warning"><?= $total_pending ?></div>
            <div class="stat-label">Menunggu Verifikasi</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-number text-success"><?= $total_disetujui ?></div>
            <div class="stat-label">Penawaran Diterima</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-number text-danger"><?= $total_ditolak ?></div>
            <div class="stat-label">Penawaran Ditolak</div>
        </div>
    </div>
</div>

<!-- Form Ajukan Penawaran -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Ajukan Penawaran Jual Mobil</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Kode Penawaran</label>
                    <input type="text" class="form-control" value="<?= $kode_penawaran ?>" disabled>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Merek <span class="text-danger">*</span></label>
                    <select name="merek" class="form-control" required>
                        <option value="">Pilih Merek</option>
                        <option value="Toyota">Toyota</option>
                        <option value="Honda">Honda</option>
                        <option value="Daihatsu">Daihatsu</option>
                        <option value="Suzuki">Suzuki</option>
                        <option value="Mitsubishi">Mitsubishi</option>
                        <option value="Nissan">Nissan</option>
                        <option value="Hyundai">Hyundai</option>
                        <option value="Mazda">Mazda</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Model <span class="text-danger">*</span></label>
                    <input type="text" name="model" class="form-control" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label>Tahun <span class="text-danger">*</span></label>
                    <input type="number" name="tahun" class="form-control" required min="1990" max="2025">
                </div>
                <div class="col-md-3 mb-3">
                    <label>Warna</label>
                    <input type="text" name="warna" class="form-control">
                </div>
                <div class="col-md-3 mb-3">
                    <label>Transmisi</label>
                    <select name="transmisi" class="form-control">
                        <option value="manual">Manual</option>
                        <option value="otomatis">Otomatis</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label>Harga Diajukan <span class="text-danger">*</span></label>
                    <input type="number" name="harga_diajukan" class="form-control" required placeholder="Rp">
                </div>
                
                <div class="col-md-12 mb-3">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="2" placeholder="Kondisi mobil, kelengkapan, dll"></textarea>
                </div>
                
                <div class="col-md-12 mb-3">
                    <label>Foto Mobil <span class="text-danger">*</span></label>
                    <input type="file" name="foto_unit" class="form-control" accept="image/*" required>
                    <small class="text-muted">Upload foto mobil (jpg, png, jpeg)</small>
                </div>
            </div>
            <button type="submit" name="ajukan_penawaran" class="btn btn-primary">
                <i class="bi bi-send"></i> Ajukan Penawaran
            </button>
        </form>
    </div>
</div>

<!-- Riwayat Penawaran -->
<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Riwayat Penawaran</h5>
    </div>
    <div class="card-body">
        <?php if(count($penawaran) > 0): ?>
            <?php foreach($penawaran as $p): ?>
            <div class="card mb-3 border">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2">
                            <?php if($p['foto_unit'] && $p['foto_unit'] != 'no-image.jpg'): ?>
                                <img src="../uploads/<?= $p['foto_unit'] ?>" class="foto-preview-small">
                            <?php else: ?>
                                <div class="foto-preview-small d-flex align-items-center justify-content-center bg-light">
                                    <i class="bi bi-car-front text-muted fs-3"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <h6 class="mb-1"><?= $p['merek'] . ' ' . $p['model'] ?> (<?= $p['tahun'] ?>)</h6>
                            <small class="text-muted">Kode: <?= $p['kode_penawaran'] ?></small><br>
                            <small class="text-muted">Diajukan: <?= date('d/m/Y H:i', strtotime($p['tanggal_pengajuan'])) ?></small>
                        </div>
                        <div class="col-md-2">
                            <div class="fw-bold text-primary">Rp <?= number_format($p['harga_diajukan'], 0, ',', '.') ?></div>
                            <?php if($p['harga_setelah_verifikasi']): ?>
                                <small class="text-success">Final: Rp <?= number_format($p['harga_setelah_verifikasi'], 0, ',', '.') ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-2">
                            <?php if($p['status'] == 'pending'): ?>
                                <span class="status-pending"><i class="bi bi-hourglass-split"></i> Menunggu</span>
                            <?php elseif($p['status'] == 'disetujui'): ?>
                                <span class="status-disetujui"><i class="bi bi-check-circle"></i> Diterima</span>
                            <?php else: ?>
                                <span class="status-ditolak"><i class="bi bi-x-circle"></i> Ditolak</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3 text-end">
                            <?php if($p['status'] == 'disetujui' && ($p['status_pembayaran_penjual'] ?? 'belum') == 'belum'): ?>
                                <a href="pembayaran_penjual.php?id=<?= $p['id'] ?>" class="btn-bayar-penjual btn-sm">
                                    <i class="bi bi-cash-stack"></i> Proses Pembayaran
                                </a>
                            <?php elseif($p['status'] == 'disetujui' && ($p['status_pembayaran_penjual'] ?? '') == 'sudah'): ?>
                                <span class="text-success"><i class="bi bi-check-circle"></i> Dana sudah dicairkan</span>
                            <?php elseif($p['status'] == 'ditolak' && $p['catatan_admin']): ?>
                                <small class="text-danger d-block">Alasan: <?= htmlspecialchars($p['catatan_admin']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Belum ada penawaran yang diajukan.<br>
                <small>Silakan ajukan penawaran jual mobil Anda di form di atas.</small>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; 
// End output buffering dan kirim output
ob_end_flush();
?>