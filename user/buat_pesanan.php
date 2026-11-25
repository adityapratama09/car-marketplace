<?php
ob_start();
$title = 'Buat Pesanan';
require_once 'header.php';

$id_mobil = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';

if ($id_mobil <= 0) {
    header('Location: dashboard.php');
    exit();
}

// Ambil detail mobil (hanya yang tersedia dan stok > 0)
$stmt = $pdo->prepare("
    SELECT m.*, u.username as penjual_nama 
    FROM mobil m 
    LEFT JOIN users u ON m.penjual_id = u.user_id 
    WHERE m.id = ? AND m.status = 'tersedia' AND m.stok > 0
");
$stmt->execute([$id_mobil]);
$mobil = $stmt->fetch();

if (!$mobil) {
    echo '<script>alert("Mobil tidak ditemukan atau sudah tidak tersedia!"); window.location.href="dashboard.php";</script>';
    exit();
}

$booking_fee = 500000;
$harga_mobil = $mobil['harga'];

// PROSES BOOKING
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking'])) {
    $user_id = $_SESSION['user_id'];
    $kode_pesanan = 'PS-' . date('Ymd') . '-' . rand(1000, 9999);
    $catatan = $_POST['catatan'] ?? '';
    $catatan_bayar = $_POST['catatan_bayar'] ?? '';
    
    // Validasi file upload
    if (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] != 0) {
        $error = "Harap upload bukti pembayaran!";
    } else {
        try {
            $pdo->beginTransaction();
            
            $target_dir = "../uploads/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            
            $ext = pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION);
            $bukti_transfer = 'bukti_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            move_uploaded_file($_FILES['bukti']['tmp_name'], $target_dir . $bukti_transfer);
            
            // Insert ke tabel pesanan
            $stmt = $pdo->prepare("
                INSERT INTO pesanan (kode_pesanan, pembeli_id, mobil_id, total_harga, booking_fee, catatan, status, tanggal_pesanan) 
                VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pembayaran', NOW())
            ");
            
            if ($stmt->execute([$kode_pesanan, $user_id, $id_mobil, $harga_mobil, $booking_fee, $catatan])) {
                $pesanan_id = $pdo->lastInsertId();
                $kode_pembayaran = 'BY-' . date('Ymd') . '-' . rand(1000, 9999);
                
                // Insert ke tabel pembayaran
                $stmt = $pdo->prepare("
                    INSERT INTO pembayaran (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, catatan, status, tanggal_bayar) 
                    VALUES (?, ?, 'transfer', ?, ?, ?, 'menunggu', NOW())
                ");
                $stmt->execute([$pesanan_id, $kode_pembayaran, $booking_fee, $bukti_transfer, $catatan_bayar]);
                
                // Update status mobil jadi 'dipesan'
                $updateMobil = $pdo->prepare("
                    UPDATE mobil 
                    SET status = 'dipesan', 
                        stok = stok - 1 
                    WHERE id = ? AND stok > 0
                ");
                $updateMobil->execute([$id_mobil]);
                
                $pdo->commit();
                
                $_SESSION['notif_umum'] = "Booking berhasil! Unit telah dipesan dan menunggu konfirmasi admin.";
                $_SESSION['notif_umum_type'] = 'success';
                
                // ALIHKAN LANGSUNG KE HALAMAN UTAMA / KATALOG
                header('Location: dashboard.php');
                exit();
            } else {
                $pdo->rollBack();
                $error = "Gagal membuat pesanan!";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Terjadi kesalahan: " . $e->getMessage();
            error_log("Error booking: " . $e->getMessage());
        }
    }
}
?>

<style>
    /* ========== PANEL EDITORIAL ========== */
    .editorial-box {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 22px;
        padding: 26px;
        box-shadow: var(--card-shadow);
    }

    .car-thumb-booking {
        width: 100%;
        height: 230px;
        object-fit: cover;
        border-radius: 16px;
        display: block;
    }

    /* TABEL RINCIAN UNIT */
    .spec-list-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid var(--border-subtle);
        font-size: 13.5px;
    }

    .spec-list-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    /* BOX BIAYA BOOKING */
    .booking-fee-banner {
        background: var(--accent-soft);
        border: 1px solid rgba(249, 115, 22, 0.28);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        margin-bottom: 20px;
    }

    .booking-fee-banner .value {
        font-size: 28px;
        font-weight: 800;
        color: var(--accent);
        letter-spacing: -0.5px;
        line-height: 1.2;
    }

    /* INFO REKENING */
    .bank-box {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        padding: 18px;
        margin-bottom: 22px;
    }

    .bank-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 12px;
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 10px;
        margin-bottom: 8px;
        font-size: 13px;
    }

    .btn-copy-rek {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        color: var(--text-muted);
        border-radius: 8px;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-copy-rek:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    /* WARNING STRIP */
    .warning-strip {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid rgba(239, 68, 68, 0.25);
        border-left: 4px solid #ef4444;
        border-radius: 12px;
        padding: 13px 16px;
        margin-bottom: 20px;
        color: var(--text-main);
        font-size: 13px;
        line-height: 1.5;
    }

    /* INPUT & UPLOAD FILE */
    .input-editorial {
        background-color: var(--bg-input) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 12px;
        padding: 11px 14px;
        font-size: 14px;
    }

    .input-editorial:focus {
        border-color: var(--accent) !important;
        box-shadow: 0 0 0 3px var(--accent-soft) !important;
    }

    .custom-file-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .custom-file-wrapper input[type="file"] {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        padding: 8px 12px;
        color: var(--text-main);
        flex: 1;
        font-size: 13.5px;
    }

    .custom-file-wrapper input[type="file"]::-webkit-file-upload-button {
        background: var(--accent);
        border: none;
        border-radius: 8px;
        padding: 6px 14px;
        color: #ffffff;
        margin-right: 12px;
        cursor: pointer;
        font-weight: 600;
        font-size: 12.5px;
        transition: background 0.2s ease;
    }

    .custom-file-wrapper input[type="file"]::-webkit-file-upload-button:hover {
        background: var(--accent-hover);
    }

    .btn-delete-file {
        background: rgba(239, 68, 68, 0.14);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.3);
        border-radius: 12px;
        padding: 9px 14px;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }

    .btn-delete-file:hover {
        background: #ef4444;
        color: #ffffff;
    }

    /* TOMBOL AKSI */
    .btn-amber-full {
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 99px;
        padding: 14px 26px;
        font-size: 15px;
        font-weight: 700;
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 22px rgba(249, 115, 22, 0.3);
        cursor: pointer;
    }

    .btn-amber-full:hover {
        background: var(--accent-hover);
        color: #ffffff;
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(249, 115, 22, 0.4);
    }

    .btn-back-soft {
        background: var(--bg-surface);
        color: var(--text-main);
        border: 1px solid var(--border-subtle);
        border-radius: 99px;
        padding: 9px 20px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.25s ease;
    }

    .btn-back-soft:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    /* ========== NOTIFIKASI FULLSCREEN MENYELURUH (KUNCI SCROLL & SOLID) ========== */
    .notif-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 999999;
        overflow: hidden;
    }

    .notif-modal-card {
        background: var(--bg-surface);
        color: var(--text-main);
        border: 1px solid var(--border-subtle);
        border-radius: 24px;
        padding: 36px 28px;
        max-width: 420px;
        width: 100%;
        text-align: center;
        box-shadow: 0 25px 65px rgba(0, 0, 0, 0.75);
        position: relative;
        z-index: 1000000;
        animation: popupModal 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }

    @keyframes popupModal {
        from { transform: scale(0.88); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    .notif-icon-box {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 18px;
        font-size: 34px;
    }

    .notif-icon-success {
        background: rgba(34, 197, 94, 0.16);
        color: #22c55e;
        border: 1px solid rgba(34, 197, 94, 0.3);
    }

    .notif-icon-failed {
        background: rgba(239, 68, 68, 0.16);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    .countdown-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--accent-soft);
        color: var(--accent);
        border: 1px solid rgba(249, 115, 22, 0.3);
        padding: 7px 16px;
        border-radius: 99px;
        font-size: 12.5px;
        font-weight: 700;
        margin-bottom: 20px;
    }
</style>

<!-- TOMBOL KEMBALI -->
<div class="d-flex justify-content-between align-items-center mb-4 reveal-up">
    <a href="detail_mobil.php?id=<?= $id_mobil ?>" class="btn-back-soft">
        <i class="bi bi-arrow-left"></i> Kembali ke Detail Unit
    </a>
    <span class="text-muted small fw-semibold">Langkah 1 dari 2 &bull; Pembayaran Booking Fee</span>
</div>

<?php if($error): ?>
    <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- KOLOM KIRI: FOTO & SPESIFIKASI -->
    <div class="col-lg-5 reveal-up">
        <div class="editorial-box p-3 mb-4">
            <?php if(!empty($mobil['foto']) && $mobil['foto'] != 'no-image.jpg' && file_exists('../uploads/' . $mobil['foto'])): ?>
                <img src="../uploads/<?= htmlspecialchars($mobil['foto']) ?>" class="car-thumb-booking" alt="<?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?>">
            <?php else: ?>
                <div style="height: 220px; background: var(--bg-input); display: flex; align-items: center; justify-content: center; border-radius: 16px;">
                    <i class="bi bi-car-front fs-1 text-muted"></i>
                </div>
            <?php endif; ?>
        </div>

        <div class="editorial-box">
            <h6 class="fw-bold mb-3" style="color: var(--text-main);">Rincian Kendaraan</h6>
            
            <div class="spec-list-row">
                <span class="text-muted">Merek & Model</span>
                <span class="fw-bold" style="color: var(--text-main);"><?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?></span>
            </div>
            <div class="spec-list-row">
                <span class="text-muted">Tahun Produksi</span>
                <span class="fw-semibold" style="color: var(--text-main);"><?= htmlspecialchars($mobil['tahun']) ?></span>
            </div>
            <div class="spec-list-row">
                <span class="text-muted">Transmisi</span>
                <span class="fw-semibold" style="color: var(--text-main);"><?= htmlspecialchars(strtolower($mobil['transmisi']) == 'manual' ? 'Manual' : 'Otomatis') ?></span>
            </div>
            <div class="spec-list-row">
                <span class="text-muted">Bahan Bakar</span>
                <span class="fw-semibold" style="color: var(--text-main);"><?= htmlspecialchars(!empty($mobil['bahan_bakar']) ? $mobil['bahan_bakar'] : 'Bensin') ?></span>
            </div>
            <?php if(isset($mobil['kilometer']) && $mobil['kilometer'] > 0): ?>
            <div class="spec-list-row">
                <span class="text-muted">Kilometer</span>
                <span class="fw-semibold" style="color: var(--text-main);"><?= number_format((int)$mobil['kilometer'], 0, ',', '.') ?> km</span>
            </div>
            <?php endif; ?>
            <div class="spec-list-row">
                <span class="text-muted">Warna Unit</span>
                <span class="fw-semibold" style="color: var(--text-main);"><?= htmlspecialchars(!empty($mobil['warna']) ? $mobil['warna'] : '-') ?></span>
            </div>
            <div class="spec-list-row">
                <span class="text-muted">Penjual / Showroom</span>
                <span class="fw-semibold" style="color: var(--text-main);"><?= htmlspecialchars($mobil['penjual_nama'] ?? 'Showroom') ?></span>
            </div>
            <div class="spec-list-row pt-3 mt-1">
                <span class="fw-bold" style="color: var(--text-main);">Harga Total Unit</span>
                <span class="fw-bold fs-6" style="color: var(--accent);">Rp <?= number_format($harga_mobil, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>
    
    <!-- KOLOM KANAN: FORM BOOKING -->
    <div class="col-lg-7 reveal-up" style="transition-delay: 90ms;">
        <div class="editorial-box">
            <h4 class="fw-bold mb-1" style="color: var(--text-main);">Booking <?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?></h4>
            <p class="text-muted small mb-4">Selesaikan transfer booking fee dan unggah bukti transfer untuk mengunci unit</p>
            
            <div class="warning-strip d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-circle-fill text-danger mt-1 flex-shrink-0"></i>
                <div>
                    Anda memiliki batas waktu <strong>7 hari</strong> untuk menyelesaikan pembayaran setelah booking dikonfirmasi. Jika melewati batas waktu, pesanan otomatis hangus dan unit kembali ke katalog.
                </div>
            </div>
            
            <div class="booking-fee-banner">
                <div class="small text-uppercase fw-bold text-muted mb-1" style="letter-spacing: 0.6px;">Nominal Booking Fee</div>
                <div class="value">Rp <?= number_format($booking_fee, 0, ',', '.') ?></div>
                <small class="text-muted d-block mt-1" style="font-size: 11.5px;">*Uang pemesanan untuk mengamankan unit dari pembeli lain</small>
            </div>
            
            <div class="bank-box">
                <div class="fw-bold small mb-2" style="color: var(--text-main);">
                    <i class="bi bi-bank me-1" style="color: var(--accent);"></i> Rekening Resmi Tujuan Transfer (a.n. PT MobilKu)
                </div>

                <div class="bank-row">
                    <div><span class="fw-bold">BCA</span> &mdash; <span class="font-monospace">8880 1234 5678 9012</span></div>
                    <button type="button" class="btn-copy-rek" onclick="salinRek('8880123456789012', this)">Salin</button>
                </div>
                <div class="bank-row">
                    <div><span class="fw-bold">Mandiri</span> &mdash; <span class="font-monospace">8890 1234 5678 9012</span></div>
                    <button type="button" class="btn-copy-rek" onclick="salinRek('8890123456789012', this)">Salin</button>
                </div>
                <div class="bank-row">
                    <div><span class="fw-bold">BNI</span> &mdash; <span class="font-monospace">8860 1234 5678 9012</span></div>
                    <button type="button" class="btn-copy-rek" onclick="salinRek('8860123456789012', this)">Salin</button>
                </div>
                <div class="bank-row mb-0">
                    <div><span class="fw-bold">BRI</span> &mdash; <span class="font-monospace">8881 1234 5678 9012</span></div>
                    <button type="button" class="btn-copy-rek" onclick="salinRek('8881123456789012', this)">Salin</button>
                </div>
            </div>
            
            <form id="bookingForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="booking" value="1">

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Upload Bukti Transfer <span class="text-danger">*</span></label>
                    <div class="custom-file-wrapper">
                        <input type="file" name="bukti" id="buktiInput" accept="image/*" required>
                        <button type="button" class="btn-delete-file" id="btnDeleteFile" title="Hapus File">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size: 11.5px;">Unggah foto struk ATM atau screenshot m-Banking sebesar Rp <?= number_format($booking_fee, 0, ',', '.') ?></small>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Catatan Pembayaran (Opsional)</label>
                    <input type="text" name="catatan_bayar" class="form-control input-editorial" placeholder="Contoh: Transfer via BCA a.n. Budi Santoso">
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-muted">Catatan Pesanan (Opsional)</label>
                    <textarea name="catatan" class="form-control input-editorial" rows="2" placeholder="Permintaan jadwal inspeksi ulang, alamat pengiriman, dll"></textarea>
                </div>
                
                <button type="submit" id="btnBookingSubmit" class="btn-amber-full">
                    <i class="bi bi-bag-check-fill"></i> Booking Sekarang
                </button>
            </form>
        </div>
    </div>
</div>

<!-- MODAL POPUP NOTIFIKASI MENYELURUH (FULLSCREEN VIEWPORT + COUNTDOWN 5 DETIK) -->
<div class="notif-modal-overlay" id="notifModal">
    <div class="notif-modal-card">
        <div class="notif-icon-box" id="notifIconBox">
            <i id="notifIcon" class="bi"></i>
        </div>
        <h4 class="fw-bold mb-2" id="notifTitle" style="color: var(--text-main);"></h4>
        <p class="text-muted small mb-3" id="notifMessage"></p>
        
        <div class="countdown-pill" id="countdownBox" style="display: none;">
            <span class="spinner-border spinner-border-sm" role="status"></span>
            <span>Otomatis ke Katalog dalam <strong id="countdownTimer">5</strong> detik...</span>
        </div>

        <button type="button" class="btn-amber-full py-3" id="notifCloseBtn">Konfirmasi & Ke Katalog</button>
    </div>
</div>

<script>
function salinRek(nomor, btn) {
    navigator.clipboard.writeText(nomor).then(function() {
        const teksAsli = btn.innerText;
        btn.innerText = 'Tersalin!';
        btn.style.borderColor = 'var(--accent)';
        btn.style.color = 'var(--accent)';
        setTimeout(() => {
            btn.innerText = teksAsli;
            btn.style.borderColor = '';
            btn.style.color = '';
        }, 1800);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const bookingForm = document.getElementById('bookingForm');
    const buktiInput = document.getElementById('buktiInput');
    const btnDeleteFile = document.getElementById('btnDeleteFile');
    const notifModal = document.getElementById('notifModal');
    const notifIconBox = document.getElementById('notifIconBox');
    const notifIcon = document.getElementById('notifIcon');
    const notifTitle = document.getElementById('notifTitle');
    const notifMessage = document.getElementById('notifMessage');
    const notifCloseBtn = document.getElementById('notifCloseBtn');
    const countdownBox = document.getElementById('countdownBox');
    const countdownTimer = document.getElementById('countdownTimer');

    // Pindahkan overlay ke <body> paling luar agar tidak terpengaruh posisi scroll/container manapun
    document.body.appendChild(notifModal);

    let isFormValid = false;
    let countdownInterval = null;

    function bukaOverlay() {
        notifModal.style.display = 'flex';
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
    }

    function tutupOverlay() {
        notifModal.style.display = 'none';
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
    }

    function prosesKirimBooking() {
        tutupOverlay();
        isFormValid = true;
        bookingForm.submit();
    }

    buktiInput.addEventListener('change', function() {
        btnDeleteFile.style.display = (this.files && this.files.length > 0) ? 'inline-flex' : 'none';
    });

    btnDeleteFile.addEventListener('click', function() {
        buktiInput.value = '';
        btnDeleteFile.style.display = 'none';
    });

    bookingForm.addEventListener('submit', function(e) {
        if (!isFormValid) {
            e.preventDefault();

            if (!buktiInput.files || buktiInput.files.length === 0) {
                // NOTIFIKASI GAGAL
                countdownBox.style.display = 'none';
                notifIconBox.className = 'notif-icon-box notif-icon-failed';
                notifIcon.className = 'bi bi-x-lg';
                notifTitle.innerText = 'Bukti Transfer Belum Ada';
                notifMessage.innerText = 'Harap unggah foto atau screenshot bukti transfer booking fee terlebih dahulu sebelum melanjutkan.';
                notifCloseBtn.innerText = 'Mengerti';
                bukaOverlay();

                notifCloseBtn.onclick = function() {
                    tutupOverlay();
                    buktiInput.focus();
                };
            } else {
                // NOTIFIKASI BERHASIL + HITUNG MUNDUR 5 DETIK OTOMATIS KE KATALOG
                let sisaDetik = 5;
                countdownTimer.innerText = sisaDetik;
                countdownBox.style.display = 'inline-flex';

                notifIconBox.className = 'notif-icon-box notif-icon-success';
                notifIcon.className = 'bi bi-check-lg';
                notifTitle.innerText = 'Booking Berhasil Diproses!';
                notifMessage.innerText = 'Bukti pembayaran telah diterima. Anda akan otomatis dialihkan kembali ke halaman utama katalog.';
                notifCloseBtn.innerText = 'Konfirmasi & Ke Katalog Sekarang';
                bukaOverlay();

                notifCloseBtn.onclick = function() {
                    prosesKirimBooking();
                };

                countdownInterval = setInterval(function() {
                    sisaDetik--;
                    if (sisaDetik >= 0) {
                        countdownTimer.innerText = sisaDetik;
                    }
                    if (sisaDetik <= 0) {
                        prosesKirimBooking();
                    }
                }, 1000);
            }
        }
    });
});
</script>

<?php require_once 'footer.php'; ?>