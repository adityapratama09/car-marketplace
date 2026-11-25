<?php
session_start();
require_once '../config/database.php';
require_once '../config/function_notifikasi.php';

// Cek login admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Cek role admin
$stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] != 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// Ambil ID pembayaran
$id = $_GET['id'] ?? 0;
if (!$id) {
    header("Location: pembayaran.php");
    exit();
}

// Ambil data pembayaran
$sql = "SELECT p.*, ps.kode_pesanan, ps.pembeli_id, ps.total_harga, ps.jenis_pembayaran,
        u.username as pembeli_nama, u.email as pembeli_email
        FROM pembayaran p
        JOIN pesanan ps ON p.pesanan_id = ps.id
        JOIN users u ON ps.pembeli_id = u.user_id
        WHERE p.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$pembayaran = $stmt->fetch();

if (!$pembayaran) {
    header("Location: pembayaran.php");
    exit();
}

// Proses konfirmasi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'konfirmasi') {
        // Update status pembayaran
        $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'dikonfirmasi', tanggal_bayar = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        // Update status pesanan berdasarkan jenis pembayaran
        if ($pembayaran['jenis_pembayaran'] == 'lunas') {
            // Jika lunas, pesanan selesai
            $status_pesanan = 'selesai';
        } else {
            // Jika DP, pesanan diproses
            $status_pesanan = 'diproses';
        }
        
        $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
        $stmt->execute([$status_pesanan, $pembayaran['pesanan_id']]);
        
        // Notifikasi ke pembeli
        kirimNotifikasi($pdo, $pembayaran['pembeli_id'],
            '✅ Pembayaran Dikonfirmasi',
            'Pembayaran untuk pesanan ' . $pembayaran['kode_pesanan'] . ' telah dikonfirmasi.',
            '../user/pesanan_saya.php'
        );
        
        $_SESSION['success'] = "Pembayaran berhasil dikonfirmasi!";
        
    } elseif ($action == 'tolak') {
        $alasan = $_POST['alasan'] ?? '';
        
        // Update status pembayaran
        $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'ditolak', catatan_admin = ? WHERE id = ?");
        $stmt->execute([$alasan, $id]);
        
        // Update status pesanan
        $stmt = $pdo->prepare("UPDATE pesanan SET status = 'ditolak' WHERE id = ?");
        $stmt->execute([$pembayaran['pesanan_id']]);
        
        // Notifikasi ke pembeli
        kirimNotifikasi($pdo, $pembayaran['pembeli_id'],
            '❌ Pembayaran Ditolak',
            'Pembayaran untuk pesanan ' . $pembayaran['kode_pesanan'] . ' ditolak. Alasan: ' . $alasan,
            '../user/pesanan_saya.php'
        );
        
        $_SESSION['success'] = "Pembayaran ditolak!";
    }
    
    header("Location: pembayaran.php");
    exit();
}

$title = "Konfirmasi Pembayaran";
require_once 'header.php';
?>

<style>
    .detail-card {
        background: var(--bg-card);
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 20px;
        border: 1px solid var(--border-color);
    }
    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid var(--border-color);
    }
    .info-label {
        color: var(--text-secondary);
        font-weight: 500;
    }
    .info-value {
        color: var(--text-primary);
        font-weight: bold;
    }
    .bukti-img {
        max-width: 100%;
        max-height: 300px;
        border-radius: 10px;
        margin-top: 10px;
    }
    .btn-konfirmasi {
        background: #28a745;
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 30px;
    }
    .btn-tolak {
        background: #dc3545;
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 30px;
    }
    textarea {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        color: var(--text-primary);
        border-radius: 10px;
        padding: 10px;
        width: 100%;
    }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-credit-card"></i> Konfirmasi Pembayaran</h4>
        <a href="pembayaran.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="detail-card">
                <h6><i class="bi bi-receipt"></i> Informasi Pesanan</h6>
                <hr>
                <div class="info-row">
                    <span class="info-label">Kode Pesanan</span>
                    <span class="info-value"><?= $pembayaran['kode_pesanan'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Pembeli</span>
                    <span class="info-value"><?= htmlspecialchars($pembayaran['pembeli_nama']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?= $pembayaran['pembeli_email'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Harga</span>
                    <span class="info-value">Rp <?= number_format($pembayaran['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Jenis Pembayaran</span>
                    <span class="info-value"><?= $pembayaran['jenis_pembayaran'] == 'lunas' ? 'Lunas' : 'DP 30%' ?></span>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="detail-card">
                <h6><i class="bi bi-calculator"></i> Informasi Pembayaran</h6>
                <hr>
                <div class="info-row">
                    <span class="info-label">Kode Pembayaran</span>
                    <span class="info-value"><?= $pembayaran['kode_pembayaran'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Metode</span>
                    <span class="info-value"><?= ucfirst($pembayaran['metode_pembayaran']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Jumlah Dibayar</span>
                    <span class="info-value text-success">Rp <?= number_format($pembayaran['jumlah_bayar'], 0, ',', '.') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal Bayar</span>
                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($pembayaran['tanggal_bayar'])) ?></span>
                </div>
                <?php if($pembayaran['bank_tujuan']): ?>
                <div class="info-row">
                    <span class="info-label">Bank Tujuan</span>
                    <span class="info-value"><?= $pembayaran['bank_tujuan'] ?></span>
                </div>
                <?php endif; ?>
                <?php if($pembayaran['catatan']): ?>
                <div class="info-row">
                    <span class="info-label">Catatan</span>
                    <span class="info-value"><?= htmlspecialchars($pembayaran['catatan']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bukti Transfer -->
    <?php if($pembayaran['bukti_transfer']): ?>
    <div class="detail-card">
        <h6><i class="bi bi-image"></i> Bukti Transfer</h6>
        <hr>
        <div class="text-center">
            <img src="../uploads/bukti_transfer/<?= $pembayaran['bukti_transfer'] ?>" class="bukti-img">
            <br>
            <a href="../uploads/bukti_transfer/<?= $pembayaran['bukti_transfer'] ?>" target="_blank" class="btn btn-sm btn-primary mt-2">
                <i class="bi bi-eye"></i> Lihat Full Size
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Form Konfirmasi / Tolak -->
    <div class="detail-card">
        <h6><i class="bi bi-check-circle"></i> Aksi</h6>
        <hr>
        
        <form method="POST" id="formKonfirmasi">
            <input type="hidden" name="action" id="action">
            
            <div id="alasanDiv" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea name="alasan" rows="3" placeholder="Masukkan alasan penolakan..."></textarea>
                </div>
            </div>
            
            <div class="d-flex gap-3">
                <button type="button" class="btn-konfirmasi" onclick="konfirmasi()">
                    <i class="bi bi-check-circle"></i> Konfirmasi Pembayaran
                </button>
                <button type="button" class="btn-tolak" onclick="tolak()">
                    <i class="bi bi-x-circle"></i> Tolak Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function konfirmasi() {
        if (confirm('Yakin ingin mengkonfirmasi pembayaran ini?')) {
            document.getElementById('action').value = 'konfirmasi';
            document.getElementById('formKonfirmasi').submit();
        }
    }
    
    function tolak() {
        document.getElementById('alasanDiv').style.display = 'block';
        document.getElementById('action').value = 'tolak';
        
        // Scroll ke alasan
        document.getElementById('alasanDiv').scrollIntoView({ behavior: 'smooth' });
        
        // Tampilkan tombol submit tolak
        let btnTolak = document.querySelector('.btn-tolak');
        if (!document.getElementById('submitTolak')) {
            let submitBtn = document.createElement('button');
            submitBtn.type = 'submit';
            submitBtn.id = 'submitTolak';
            submitBtn.className = 'btn-danger btn mt-2';
            submitBtn.style.background = '#dc3545';
            submitBtn.style.color = 'white';
            submitBtn.style.border = 'none';
            submitBtn.style.padding = '10px 20px';
            submitBtn.style.borderRadius = '30px';
            submitBtn.innerHTML = '<i class="bi bi-send"></i> Kirim Penolakan';
            document.getElementById('alasanDiv').appendChild(submitBtn);
        }
    }
</script>

<?php require_once 'footer.php'; ?>