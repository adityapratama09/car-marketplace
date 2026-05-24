<?php
// Mulai output buffering
ob_start();

$title = 'Pencairan Dana';
require_once 'header.php';

// TAMPILKAN NOTIFIKASI JIKA ADA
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

$user_id = $_SESSION['user_id'];
$penawaran_id = $_GET['id'] ?? 0;

// Ambil data penawaran yang disetujui
$stmt = $pdo->prepare("
    SELECT p.*, 
           CASE 
               WHEN p.harga_setelah_verifikasi IS NOT NULL AND p.harga_setelah_verifikasi > 0 
               THEN p.harga_setelah_verifikasi 
               ELSE p.harga_diajukan 
           END as harga_final
    FROM penjualan_mobil p
    WHERE p.id = ? AND p.user_id = ? AND p.status = 'disetujui' AND (p.status_pembayaran_penjual IS NULL OR p.status_pembayaran_penjual = 'belum')
");
$stmt->execute([$penawaran_id, $user_id]);
$penawaran = $stmt->fetch();

if (!$penawaran) {
    $_SESSION['notif'] = "❌ Penawaran tidak ditemukan atau sudah diproses!";
    $_SESSION['notif_type'] = 'danger';
    header('Location: penjualan.php');
    exit();
}

$komisi = $penawaran['harga_final'] * 0.1;
$pendapatan_bersih = $penawaran['harga_final'] - $komisi;

// Proses pengajuan pencairan dana
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajukan_pencairan'])) {
    $metode = $_POST['metode'];
    $nomor_rekening = $_POST['nomor_rekening'] ?? '';
    
    $stmt = $pdo->prepare("
        UPDATE penjualan_mobil 
        SET status_pembayaran_penjual = 'sudah', 
            metode_pembayaran = ?, 
            nomor_rekening = ?,
            tanggal_pencairan = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$metode, $nomor_rekening, $penawaran_id]);
    
    $_SESSION['notif'] = "✅ Pengajuan pencairan dana berhasil! Dana akan ditransfer dalam 1x24 jam.";
    $_SESSION['notif_type'] = 'success';
    header('Location: penjualan.php');
    exit();
}
?>

<div class="card">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Pencairan Dana Penjualan</h5>
    </div>
    <div class="card-body">
        <div class="alert alert-success">
            <i class="bi bi-check-circle"></i> Selamat! Penawaran Anda telah <strong>DISETUJUI</strong> oleh admin.
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6><i class="bi bi-car-front"></i> Detail Mobil</h6>
                        <table class="table table-sm">
                            <tr><th>Mobil</th><td><?= $penawaran['merek'] . ' ' . $penawaran['model'] ?> (<?= $penawaran['tahun'] ?>)</th></tr>
                            <tr><th>Kode Penawaran</th><td><?= $penawaran['kode_penawaran'] ?></th></tr>
                            <tr><th>Tanggal Disetujui</th><td><?= date('d/m/Y', strtotime($penawaran['tanggal_verifikasi'])) ?></th></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6><i class="bi bi-cash"></i> Rincian Dana</h6>
                        <table class="table table-sm">
                            <tr><th>Harga Mobil</th><td>Rp <?= number_format($penawaran['harga_final'], 0, ',', '.') ?></th></tr>
                            <tr><th>Komisi (10%)</th><td class="text-danger">- Rp <?= number_format($komisi, 0, ',', '.') ?> <small>(Biaya platform)</small>倍</td></tr>
                            <tr><th class="text-success">Dana Diterima</th><td class="text-success fw-bold">Rp <?= number_format($pendapatan_bersih, 0, ',', '.') ?>倍</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <h6><i class="bi bi-bank"></i> Form Pencairan Dana</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label>Metode Pencairan</label>
                        <select name="metode" class="form-control" required id="metode_cair">
                            <option value="">-- Pilih Metode --</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="cash">Ambil Tunai di Showroom</option>
                        </select>
                    </div>
                    <div class="mb-3" id="form_rekening" style="display: none;">
                        <label>Nomor Rekening</label>
                        <input type="text" name="nomor_rekening" class="form-control" placeholder="Contoh: BCA 1234567890 a.n <?= $_SESSION['nama'] ?>">
                    </div>
                    <button type="submit" name="ajukan_pencairan" class="btn btn-success w-100">
                        <i class="bi bi-check-circle"></i> Ajukan Pencairan Dana
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('metode_cair')?.addEventListener('change', function() {
    let formRekening = document.getElementById('form_rekening');
    formRekening.style.display = this.value == 'transfer' ? 'block' : 'none';
});
</script>

<?php require_once 'footer.php';
ob_end_flush();
?>