<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$kode_pesanan = $_GET['kode'] ?? '';

if (!$kode_pesanan) {
    header("Location: pesanan_saya.php");
    exit();
}

// Ambil detail pesanan
$sql = "SELECT p.*, m.merek, m.model, m.tahun, m.transmisi, m.warna, m.foto as mobil_foto, u.username as penjual_nama
        FROM pesanan p 
        JOIN mobil m ON p.mobil_id = m.id 
        JOIN users u ON m.penjual_id = u.user_id
        WHERE p.kode_pesanan = ? AND p.pembeli_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$kode_pesanan, $user_id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit();
}

// Ambil data pembayaran
$sql = "SELECT * FROM pembayaran WHERE pesanan_id = ? ORDER BY tanggal_bayar DESC LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$pesanan['id']]);
$pembayaran = $stmt->fetch();

// Hitung batas waktu pembayaran (7 hari dari tanggal pesanan)
$tanggal_pesanan = strtotime($pesanan['tanggal_pesanan']);
$batas_waktu = $tanggal_pesanan + (7 * 24 * 60 * 60);
$sekarang = time();
$sisa_waktu = $batas_waktu - $sekarang;
$is_expired = ($sisa_waktu <= 0 && $pesanan['status'] == 'diproses');

// Jika expired dan status masih diproses, update status jadi hangus
if ($is_expired) {
    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?");
    $stmt->execute([$pesanan['id']]);
    $pesanan['status'] = 'hangus';
}

$title = "Detail Pesanan";
require_once 'header.php';
?>

<style>
    .detail-card {
        background: var(--bg-card);
        border-radius: 20px;
        padding: 25px;
        margin-bottom: 20px;
        border: 1px solid var(--border-color);
        transition: all 0.3s ease;
    }
    .detail-card:hover {
        transform: translateY(-3px);
        border-color: var(--primary);
    }
    .status-badge {
        display: inline-block;
        padding: 6px 15px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: bold;
    }
    .status-dikonfirmasi { background: rgba(40, 167, 69, 0.2); color: #28a745; }
    .status-diproses { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
    .status-selesai { background: rgba(23, 162, 184, 0.2); color: #17a2b8; }
    .status-menunggu { background: rgba(253, 126, 20, 0.2); color: #fd7e14; }
    .status-hangus { background: rgba(220, 53, 69, 0.2); color: #dc3545; }
    .status-dibatalkan { background: rgba(220, 53, 69, 0.2); color: #dc3545; }
    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid var(--border-color);
    }
    .info-row:last-child { border-bottom: none; }
    .info-label {
        font-weight: 600;
        color: var(--text-secondary);
    }
    .info-value {
        font-weight: 500;
        color: var(--text-primary);
    }
    .car-image-detail {
        width: 100%;
        max-height: 250px;
        object-fit: cover;
        border-radius: 12px;
    }
    .btn-kembali {
        background: #2a2a3e;
        color: var(--text-primary);
        border: none;
        padding: 10px 25px;
        border-radius: 30px;
        transition: all 0.3s;
    }
    body.light-mode .btn-kembali { background: #6c757d; color: white; }
    .btn-kembali:hover { background: var(--primary); color: white; transform: translateY(-2px); }
    .btn-refund {
        background: #dc3545;
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 30px;
        transition: all 0.3s;
        width: 100%;
    }
    .btn-refund:hover { background: #c82333; transform: translateY(-2px); color: white; }
    .timer-box {
        background: rgba(0,168,132,0.1);
        border: 1px solid var(--primary);
        border-radius: 12px;
        padding: 15px;
        text-align: center;
        margin-top: 15px;
    }
    .timer-number {
        font-size: 28px;
        font-weight: bold;
        color: var(--primary);
    }
    .timer-label {
        font-size: 12px;
        color: var(--text-secondary);
    }
    .expired-box {
        background: rgba(220, 53, 69, 0.2);
        border: 1px solid #dc3545;
        border-radius: 12px;
        padding: 15px;
        text-align: center;
    }
    .expired-text {
        color: #dc3545;
        font-weight: bold;
    }
    h4, h6 { color: var(--text-primary); }
    hr { border-color: var(--border-color); }
    .bg-light { background: var(--bg-input) !important; }
    .text-muted { color: var(--text-secondary) !important; }
    .form-check-label { color: var(--text-primary); }
    .alert-warning { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid rgba(255, 193, 7, 0.3); }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="section-title"><i class="bi bi-receipt"></i> Detail Pesanan</h4>
        <a href="pesanan_saya.php" class="btn btn-kembali">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="detail-card">
                <h6><i class="bi bi-car-front"></i> Informasi Mobil</h6>
                <hr>
                <?php if(!empty($pesanan['mobil_foto']) && $pesanan['mobil_foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= htmlspecialchars($pesanan['mobil_foto']) ?>" class="car-image-detail mb-3">
                <?php else: ?>
                    <div class="car-image-detail d-flex align-items-center justify-content-center mb-3" style="height: 200px; background: var(--bg-input); border-radius: 12px;">
                        <i class="bi bi-car-front fs-1 text-muted"></i>
                    </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <span class="info-label">Merek & Model</span>
                    <span class="info-value"><?= htmlspecialchars($pesanan['merek'] . ' ' . $pesanan['model']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tahun</span>
                    <span class="info-value"><?= $pesanan['tahun'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Transmisi</span>
                    <span class="info-value"><?= $pesanan['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Warna</span>
                    <span class="info-value"><?= htmlspecialchars($pesanan['warna'] ?? '-') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Penjual</span>
                    <span class="info-value"><?= htmlspecialchars($pesanan['penjual_nama']) ?></span>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="detail-card">
                <h6><i class="bi bi-info-circle"></i> Informasi Pesanan</h6>
                <hr>
                <div class="info-row">
                    <span class="info-label">Kode Pesanan</span>
                    <span class="info-value"><?= $pesanan['kode_pesanan'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal Pesanan</span>
                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($pesanan['tanggal_pesanan'])) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status Pesanan</span>
                    <span class="info-value">
                        <span class="status-badge status-<?= $pesanan['status'] ?>">
                            <?php
                            if($pesanan['status'] == 'diproses') echo 'Menunggu Pembayaran';
                            elseif($pesanan['status'] == 'dikonfirmasi') echo 'Dikonfirmasi';
                            elseif($pesanan['status'] == 'selesai') echo 'Selesai';
                            elseif($pesanan['status'] == 'hangus') echo 'Hangus';
                            elseif($pesanan['status'] == 'dibatalkan') echo 'Dibatalkan';
                            else echo ucfirst($pesanan['status']);
                            ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Harga</span>
                    <span class="info-value">Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Booking Fee</span>
                    <span class="info-value">Rp <?= number_format($pesanan['booking_fee'], 0, ',', '.') ?></span>
                </div>
                <?php if($pesanan['catatan']): ?>
                <div class="info-row">
                    <span class="info-label">Catatan</span>
                    <span class="info-value"><?= htmlspecialchars($pesanan['catatan']) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- TIMER / BATAS WAKTU PEMBAYARAN -->
            <?php if($pesanan['status'] == 'diproses' && !$is_expired): ?>
            <div class="detail-card">
                <h6><i class="bi bi-clock"></i> Batas Waktu Pembayaran</h6>
                <hr>
                <div class="timer-box">
                    <div class="timer-number" id="countdownTimer"></div>
                    <div class="timer-label">Sisa waktu untuk melakukan pembayaran</div>
                    <div class="text-muted mt-2">Jika melewati batas waktu, pesanan akan hangus otomatis</div>
                </div>
            </div>
            
            <!-- PESANAN HANGUS (TIDAK BISA REFUND) -->
            <?php elseif($pesanan['status'] == 'hangus'): ?>
            <div class="detail-card">
                <h6><i class="bi bi-exclamation-triangle"></i> Pesanan Hangus</h6>
                <hr>
                <div class="expired-box">
                    <div class="expired-text"><i class="bi bi-x-circle"></i> Pesanan telah hangus!</div>
                    <div class="text-muted mt-2">Pesanan tidak dibayar dalam waktu 7 hari sejak pemesanan.</div>
                    <div class="text-muted mt-1 small">❌ Tidak dapat melakukan refund atau pembayaran ulang.</div>
                </div>
            </div>
            
            <!-- PESANAN DIBATALKAN (BISA REFUND) -->
            <?php elseif($pesanan['status'] == 'dibatalkan' && $pesanan['refund_status'] == 'none'): ?>
            <div class="detail-card">
                <h6><i class="bi bi-arrow-return-left"></i> Pesanan Dibatalkan</h6>
                <hr>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> Pesanan ini dibatalkan oleh admin. Anda dapat mengajukan refund.
                </div>
                
                <form method="POST" action="proses_refund.php" id="formRefund">
                    <input type="hidden" name="pesanan_id" value="<?= $pesanan['id'] ?>">
                    <input type="hidden" name="kode_pesanan" value="<?= $pesanan['kode_pesanan'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Pilih Alasan Refund:</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="alasan_refund" value="Dana tidak cukup" id="alasan1" required>
                            <label class="form-check-label" for="alasan1">💰 Dana tidak cukup</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="alasan_refund" value="Mobil sudah tidak tersedia" id="alasan2">
                            <label class="form-check-label" for="alasan2">🚗 Mobil sudah tidak tersedia</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="alasan_refund" value="Menemukan harga lebih murah di tempat lain" id="alasan3">
                            <label class="form-check-label" for="alasan3">🏷️ Harga lebih murah di tempat lain</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="alasan_refund" value="Perubahan rencana" id="alasan4">
                            <label class="form-check-label" for="alasan4">📅 Perubahan rencana</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="alasan_refund" value="Lainnya" id="alasan5">
                            <label class="form-check-label" for="alasan5">📝 Lainnya</label>
                        </div>
                        <div id="alasanLainnyaDiv" style="display: none; margin-top: 10px;">
                            <input type="text" name="alasan_lainnya" class="form-control" placeholder="Tulis alasan lainnya...">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nomor Rekening (Untuk Pengembalian Dana)</label>
                        <input type="text" name="no_rekening" class="form-control" placeholder="Contoh: BCA 1234567890 a.n Andi">
                    </div>
                    
                    <button type="submit" name="ajukan_refund" class="btn-refund">
                        <i class="bi bi-arrow-return-left"></i> Ajukan Refund
                    </button>
                </form>
            </div>
            
            <!-- REFUND SUDAH DIAJUKAN / DIPROSES -->
            <?php elseif($pesanan['status'] == 'dibatalkan' && $pesanan['refund_status'] == 'pending'): ?>
            <div class="detail-card">
                <h6><i class="bi bi-clock-history"></i> Status Refund</h6>
                <hr>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Pengajuan refund sedang diproses oleh admin.
                </div>
                <div class="text-muted">Alasan: <?= htmlspecialchars($pesanan['alasan_refund']) ?></div>
            </div>
            
            <?php elseif($pesanan['status'] == 'dibatalkan' && $pesanan['refund_status'] == 'approved'): ?>
            <div class="detail-card">
                <h6><i class="bi bi-check-circle"></i> Refund Disetujui</h6>
                <hr>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill"></i> Refund telah disetujui! Dana akan dikirim ke rekening Anda.
                </div>
            </div>
            
            <?php elseif($pesanan['status'] == 'dibatalkan' && $pesanan['refund_status'] == 'rejected'): ?>
            <div class="detail-card">
                <h6><i class="bi bi-x-circle"></i> Refund Ditolak</h6>
                <hr>
                <div class="alert alert-danger">
                    <i class="bi bi-x-circle-fill"></i> Pengajuan refund ditolak.<br>
                    Alasan: <?= htmlspecialchars($pesanan['alasan_refund_ditolak'] ?? '-') ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- INFORMASI PEMBAYARAN -->
            <?php if($pembayaran): ?>
            <div class="detail-card">
                <h6><i class="bi bi-credit-card"></i> Informasi Pembayaran</h6>
                <hr>
                <div class="info-row">
                    <span class="info-label">Metode Pembayaran</span>
                    <span class="info-value"><?= ucfirst($pembayaran['metode_pembayaran'] ?? '-') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Jumlah Dibayar</span>
                    <span class="info-value">Rp <?= number_format($pembayaran['jumlah_bayar'] ?? 0, 0, ',', '.') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status Pembayaran</span>
                    <span class="info-value">
                        <span class="status-badge <?= $pembayaran['status'] == 'dikonfirmasi' ? 'status-dikonfirmasi' : 'status-menunggu' ?>">
                            <?= ucfirst($pembayaran['status'] ?? 'Menunggu') ?>
                        </span>
                    </span>
                </div>
                <?php if($pembayaran['tanggal_bayar']): ?>
                <div class="info-row">
                    <span class="info-label">Tanggal Bayar</span>
                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($pembayaran['tanggal_bayar'])) ?></span>
                </div>
                <?php endif; ?>
                <?php if($pembayaran['bukti_transfer']): ?>
                <div class="info-row">
                    <span class="info-label">Bukti Transfer</span>
                    <span class="info-value">
                        <a href="../uploads/bukti_transfer/<?= $pembayaran['bukti_transfer'] ?>" target="_blank" class="btn btn-sm btn-primary" style="background: var(--primary); border: none;">Lihat Bukti</a>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Timer countdown
    const batasWaktu = <?= $batas_waktu * 1000 ?>;
    const sekarang = <?= $sekarang * 1000 ?>;
    const statusPesanan = "<?= $pesanan['status'] ?>";
    
    if (statusPesanan === 'diproses' && batasWaktu > sekarang) {
        const timerElement = document.getElementById('countdownTimer');
        
        function updateTimer() {
            const now = new Date().getTime();
            const distance = batasWaktu - now;
            
            if (distance <= 0) {
                timerElement.innerHTML = "00 : 00 : 00";
                location.reload();
                return;
            }
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            if (days > 0) {
                timerElement.innerHTML = days + " hari " + hours + " jam " + minutes + " menit";
            } else {
                timerElement.innerHTML = String(hours).padStart(2, '0') + " : " + 
                                         String(minutes).padStart(2, '0') + " : " + 
                                         String(seconds).padStart(2, '0');
            }
        }
        
        updateTimer();
        setInterval(updateTimer, 1000);
    }
    
    // Show/hide alasan lainnya input
    const alasanLainnya = document.getElementById('alasan5');
    const alasanLainnyaDiv = document.getElementById('alasanLainnyaDiv');
    
    if (alasanLainnya) {
        alasanLainnya.addEventListener('change', function() {
            if (this.checked) {
                alasanLainnyaDiv.style.display = 'block';
            } else {
                alasanLainnyaDiv.style.display = 'none';
            }
        });
    }
    
    // Handle form submit untuk refund
    const formRefund = document.getElementById('formRefund');
    if (formRefund) {
        formRefund.addEventListener('submit', function(e) {
            const alasanTerpilih = document.querySelector('input[name="alasan_refund"]:checked');
            if (!alasanTerpilih) {
                e.preventDefault();
                Swal.fire('Error', 'Pilih alasan refund terlebih dahulu!', 'error');
                return;
            }
            
            // Jika alasan "Lainnya", gunakan nilai dari input text
            if (alasanTerpilih.value === 'Lainnya') {
                const alasanLainnyaInput = document.querySelector('input[name="alasan_lainnya"]');
                if (alasanLainnyaInput && alasanLainnyaInput.value.trim() === '') {
                    e.preventDefault();
                    Swal.fire('Error', 'Silakan tulis alasan lainnya!', 'error');
                    return;
                }
                // Ganti value radio dengan input text
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'alasan_refund';
                hiddenInput.value = alasanLainnyaInput.value.trim();
                formRefund.appendChild(hiddenInput);
                alasanTerpilih.disabled = true;
            }
        });
    }
</script>

<?php require_once 'footer.php'; ?>