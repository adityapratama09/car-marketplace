<?php
// pesanan_saya.php
$title = "Pesanan Saya";
require_once 'header.php';
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// =========================================================================
// CRON SIMULATOR: CEK DAN HANGUSKAN OTOMATIS JIKA LEWAT 7 HARI TANPA DP/LUNAS
// =========================================================================
try {
    $stmtCheck = $pdo->prepare("
        SELECT p.id, p.mobil_id 
        FROM pesanan p
        WHERE p.pembeli_id = ? 
        AND p.status NOT IN ('hangus', 'selesai', 'batal', 'diproses')
        AND p.tanggal_pesanan < DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmtCheck->execute([$user_id]);
    $hangus_list = $stmtCheck->fetchAll();

    if (count($hangus_list) > 0) {
        foreach ($hangus_list as $h) {
            $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?")->execute([$h['id']]);
            $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$h['mobil_id']]);
        }
    }
} catch (Exception $e) {
    // Mencegah crash jika database sedang sibuk
}

// =========================================================================
// PROSES AJUKAN REFUND
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajukan_refund'])) {
    $pesanan_id = (int)$_POST['pesanan_id'];
    $alasan = trim($_POST['alasan']);
    
    $stmtCekHangus = $pdo->prepare("SELECT status FROM pesanan WHERE id = ?");
    $stmtCekHangus->execute([$pesanan_id]);
    $status_skrg = $stmtCekHangus->fetchColumn();

    if ($status_skrg === 'hangus') {
        echo "<div class='alert alert-danger rounded-3 border-0 shadow-sm mb-4'>
                <i class='bi bi-x-circle-fill me-2'></i> Gagal! Pesanan ini telah hangus karena melewati batas waktu 7 hari. Dana tidak dapat di-refund.
              </div>";
    } elseif (!empty($alasan)) {
        $stmt = $pdo->prepare("
            UPDATE pesanan 
            SET refund_status = 'pending', 
                alasan_refund = ?, 
                tanggal_refund = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$alasan, $pesanan_id]);
        echo "<div class='alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4' role='alert'>
                <i class='bi bi-check-circle-fill me-2'></i> Pengajuan refund berhasil dikirim! Menunggu peninjauan admin.
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
    } else {
        echo "<div class='alert alert-danger rounded-3 border-0 shadow-sm mb-4'>
                <i class='bi bi-exclamation-triangle-fill me-2'></i> Alasan klaim refund wajib diisi!
              </div>";
    }
}

// =========================================================================
// LOGIKA UTAMA: HANYA TAMPILKAN PESANAN BOOKING YANG BELUM DIKONFIRMASI DP/LUNAS
// Jika DP atau Pelunasan sudah dikonfirmasi admin ('diproses' atau 'selesai'),
// pesanan otomatis pindah ke halaman Riwayat Pembayaran.
// =========================================================================
$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model, m.tahun, m.transmisi, m.foto,
           COALESCE(SUM(bayar.jumlah_bayar), 0) as total_terbayar,
           (SELECT status FROM pembayaran WHERE pesanan_id = p.id ORDER BY id DESC LIMIT 1) as status_pembayaran_terakhir,
           (SELECT COUNT(*) FROM pembayaran WHERE pesanan_id = p.id) as jumlah_transaksi
    FROM pesanan p 
    JOIN mobil m ON p.mobil_id = m.id 
    LEFT JOIN pembayaran bayar ON p.id = bayar.pesanan_id
    WHERE p.pembeli_id = ?
    AND p.status NOT IN ('hangus', 'batal', 'dibatalkan', 'selesai', 'diproses')
    GROUP BY p.id
    ORDER BY p.tanggal_pesanan DESC
");
$stmt->execute([$user_id]);
$pesanan = $stmt->fetchAll();
?>

<style>
    /* ========== KARTU PESANAN EDITORIAL ========== */
    .order-card-modern {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 22px;
        box-shadow: var(--card-shadow);
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.3s ease;
    }

    .order-card-modern:hover {
        border-color: var(--accent);
        transform: translateY(-3px);
    }

    .car-thumb-order {
        width: 115px;
        height: 85px;
        object-fit: cover;
        border-radius: 14px;
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        flex-shrink: 0;
    }

    .order-title {
        font-size: 19px;
        font-weight: 800;
        color: var(--text-main);
        letter-spacing: -0.3px;
    }

    .order-code {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
    }

    /* BADGE STATUS */
    .pill-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 13px;
        border-radius: 99px;
        font-size: 12px;
        font-weight: 700;
    }

    .pill-verified {
        background: rgba(34, 197, 94, 0.14);
        color: #4ade80;
        border: 1px solid rgba(34, 197, 94, 0.28);
    }

    .pill-pending {
        background: rgba(245, 158, 11, 0.14);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.28);
    }

    .pill-rejected {
        background: rgba(239, 68, 68, 0.14);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.28);
    }

    body.light-mode .pill-verified { color: #16a34a; }
    body.light-mode .pill-pending  { color: #d97706; }
    body.light-mode .pill-rejected { color: #dc2626; }

    /* MINI STAT HARGA */
    .price-pill-box {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        padding: 10px 16px;
        border-radius: 14px;
        min-width: 145px;
    }

    .price-pill-lbl {
        font-size: 11px;
        color: var(--text-muted);
        text-transform: uppercase;
        font-weight: 600;
        display: block;
        margin-bottom: 2px;
    }

    .price-pill-val {
        font-size: 15px;
        font-weight: 800;
        color: var(--text-main);
    }

    /* TIMER & INFO VERIFIKASI */
    .timer-strip {
        background: var(--accent-soft);
        border: 1px solid rgba(249, 115, 22, 0.25);
        border-left: 4px solid var(--accent);
        border-radius: 12px;
        padding: 12px 16px;
        margin: 18px 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .timer-strip-lbl {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-main);
    }

    .timer-strip-val {
        font-size: 13.5px;
        font-weight: 800;
        color: var(--accent);
        font-variant-numeric: tabular-nums;
    }

    .verify-strip {
        background: rgba(245, 158, 11, 0.1);
        border: 1px solid rgba(245, 158, 11, 0.25);
        border-left: 4px solid #f59e0b;
        border-radius: 12px;
        padding: 14px 16px;
        margin: 18px 0;
        color: var(--text-main);
        font-size: 13px;
    }

    /* RINGKASAN FINANSIAL */
    .finance-grid {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 16px 20px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    .fin-lbl {
        font-size: 11px;
        color: var(--text-muted);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.4px;
        margin-bottom: 4px;
    }

    .fin-val-paid {
        font-size: 18px;
        font-weight: 800;
        color: #22c55e;
    }

    .fin-val-remain {
        font-size: 18px;
        font-weight: 800;
        color: var(--accent);
    }

    /* TOMBOL AKSI */
    .btn-amber-pill {
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 99px;
        padding: 9px 22px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.25s ease;
        box-shadow: 0 6px 16px rgba(249, 115, 22, 0.25);
    }

    .btn-amber-pill:hover {
        background: var(--accent-hover);
        color: #ffffff;
        transform: translateY(-2px);
    }

    .btn-outline-soft {
        background: var(--bg-input);
        color: var(--text-main);
        border: 1px solid var(--border-subtle);
        border-radius: 99px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.25s ease;
        cursor: pointer;
    }

    .btn-outline-soft:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    .btn-outline-refund {
        background: rgba(239, 68, 68, 0.08);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.25);
        border-radius: 99px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.25s ease;
        cursor: pointer;
    }

    .btn-outline-refund:hover {
        background: rgba(239, 68, 68, 0.16);
        color: #ef4444;
    }

    /* MODAL EDITORIAL */
    .modal-editorial {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        color: var(--text-main);
        border-radius: 20px;
    }

    .modal-editorial .modal-header {
        border-bottom: 1px solid var(--border-subtle);
        padding: 18px 22px;
    }

    .modal-editorial .modal-footer {
        border-top: 1px solid var(--border-subtle);
        padding: 14px 22px;
    }

    @media (max-width: 768px) {
        .car-thumb-order { width: 100%; height: 170px; }
        .price-pill-box { flex: 1; }
    }
</style>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 reveal-up">
    <div>
        <h4 class="fw-bold m-0" style="color: var(--text-main);">Status Pesanan Saya</h4>
        <p class="text-muted small m-0 mt-1">Pantau proses konfirmasi booking awal sebelum melanjutkan pembayaran DP / Pelunasan</p>
    </div>
    <a href="riwayat_pembayaran.php" class="btn-outline-soft">
        <i class="bi bi-receipt"></i> Riwayat & Cicilan Pembayaran &rarr;
    </a>
</div>

<?php if(count($pesanan) > 0): ?>
    <?php foreach($pesanan as $idx => $p): 
        $total_dibayar = $p['total_terbayar']; 
        $sisa_pembayaran = max(0, $p['total_harga'] - $total_dibayar);
        $target_dp = $p['total_harga'] * 0.30;
        $batas_timestamp = strtotime($p['tanggal_pesanan']) + (7 * 24 * 60 * 60);

        $is_booking_verified = ($p['status'] == 'dikonfirmasi');
        $is_dp_pending = ($p['status'] == 'dipesan' && $p['status_pembayaran_terakhir'] == 'menunggu');
        $is_rejected = ($p['status'] == 'ditolak');
    ?>
    
    <div class="order-card-modern reveal-up" style="transition-delay: <?= $idx * 80 ?>ms;">
        <!-- BAGIAN ATAS: UNIT & HARGA -->
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <?php if(!empty($p['foto']) && $p['foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= htmlspecialchars($p['foto']) ?>" class="car-thumb-order" alt="<?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?>">
                <?php else: ?>
                    <div class="car-thumb-order d-flex align-items-center justify-content-center">
                        <i class="bi bi-car-front fs-3 text-muted"></i>
                    </div>
                <?php endif; ?>

                <div>
                    <div class="order-code mb-1">#<?= htmlspecialchars($p['kode_pesanan'] ?? ('ORD-' . $p['id'])) ?> &bull; <?= date('d M Y', strtotime($p['tanggal_pesanan'])) ?></div>
                    <div class="order-title"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                    <div class="mt-2">
                        <?php if ($is_rejected): ?>
                            <span class="pill-status pill-rejected">
                                <i class="bi bi-x-circle-fill"></i> Booking Ditolak Admin
                            </span>
                        <?php elseif ($is_dp_pending): ?>
                            <span class="pill-status pill-pending">
                                <i class="bi bi-hourglass-split"></i> Menunggu Verifikasi DP / Pelunasan
                            </span>
                        <?php elseif ($is_booking_verified): ?>
                            <span class="pill-status pill-verified">
                                <i class="bi bi-check-circle-fill"></i> Booking Dikonfirmasi Admin
                            </span>
                        <?php else: ?>
                            <span class="pill-status pill-pending">
                                <i class="bi bi-hourglass-split"></i> Menunggu Verifikasi Booking
                            </span>
                        <?php endif; ?>

                        <?php if (!empty($p['refund_status']) && $p['refund_status'] == 'pending'): ?>
                            <span class="pill-status pill-pending ms-1">
                                <i class="bi bi-arrow-repeat"></i> Refund Diproses
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <div class="price-pill-box">
                    <span class="price-pill-lbl">Harga Unit</span>
                    <span class="price-pill-val">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="price-pill-box">
                    <span class="price-pill-lbl">Syarat DP (30%)</span>
                    <span class="price-pill-val" style="color: var(--accent);">Rp <?= number_format($target_dp, 0, ',', '.') ?></span>
                </div>
            </div>
        </div>

        <!-- BANNER STATUS / HITUNG MUNDUR -->
        <?php if ($is_dp_pending): ?>
            <div class="verify-strip d-flex align-items-start gap-3">
                <i class="bi bi-shield-check fs-4 text-warning flex-shrink-0"></i>
                <div>
                    <div class="fw-bold mb-1">Bukti Pembayaran DP / Pelunasan Sedang Diverifikasi Admin</div>
                    <div class="text-muted">Setelah disetujui admin, pesanan ini otomatis berpindah ke menu <strong>Riwayat Pembayaran</strong> untuk memantau cicilan atau status lunas Anda.</div>
                </div>
            </div>
        <?php elseif (!$is_booking_verified && !$is_rejected): ?>
            <div class="verify-strip d-flex align-items-start gap-3">
                <i class="bi bi-shield-exclamation fs-4 text-warning flex-shrink-0"></i>
                <div>
                    <div class="fw-bold mb-1">Bukti Transfer Booking Fee Sedang Ditinjau</div>
                    <div class="text-muted">Admin sedang memeriksa bukti transfer booking fee Anda. Tombol pembayaran lanjutan akan terbuka otomatis setelah disetujui.</div>
                </div>
            </div>
        <?php elseif ($is_booking_verified): ?>
            <div class="timer-strip">
                <span class="timer-strip-lbl"><i class="bi bi-clock-history me-1" style="color: var(--accent);"></i> Batas Waktu Penyelesaian Pembayaran (7 Hari)</span>
                <span class="timer-strip-val countdown" data-batas="<?= $batas_timestamp ?>">Menghitung waktu...</span>
            </div>
        <?php else: ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border-danger border-opacity-25 text-danger rounded-3 my-3 small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Pengajuan booking Anda ditolak oleh Admin. Silakan pilih unit lain di katalog atau hubungi layanan pelanggan.
            </div>
        <?php endif; ?>

        <!-- RINGKASAN PEMBAYARAN -->
        <div class="finance-grid">
            <div>
                <div class="fin-lbl">Dana Masuk Terverifikasi</div>
                <div class="fin-val-paid">Rp <?= number_format($total_dibayar, 0, ',', '.') ?></div>
            </div>
            <div class="text-md-end">
                <div class="fin-lbl">Sisa Harga Unit</div>
                <div class="fin-val-remain">Rp <?= number_format($sisa_pembayaran, 0, ',', '.') ?></div>
            </div>
        </div>

        <!-- TOMBOL AKSI (AKTIF SETELAH BOOKING DIVERIFIKASI ADMIN) -->
        <?php if ($is_booking_verified): ?>
            <div class="d-flex justify-content-end align-items-center flex-wrap gap-2">
                <a href="detail_pesanan.php?kode=<?= urlencode($p['kode_pesanan']) ?>&id=<?= $p['id'] ?>" class="btn-outline-soft">
                    <i class="bi bi-eye"></i> Detail Pesanan
                </a>

                <button type="button" class="btn-outline-refund" data-bs-toggle="modal" data-bs-target="#refundModal" data-id="<?= $p['id'] ?>">
                    <i class="bi bi-arrow-left-right"></i> Ajukan Refund
                </button>

                <a href="form_pembayaran.php?kode=<?= urlencode($p['kode_pesanan']) ?>&id=<?= $p['id'] ?>" class="btn-amber-pill">
                    <i class="bi bi-credit-card"></i> Bayar Lanjutan
                </a>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card p-5 text-center reveal-up">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; border-radius: 18px; background: var(--accent-soft); color: var(--accent); font-size: 28px;">
            <i class="bi bi-bag-check"></i>
        </div>
        <h5 class="fw-bold" style="color: var(--text-main);">Tidak Ada Booking Menunggu Pembayaran</h5>
        <p class="text-muted small mx-auto mb-4" style="max-width: 440px;">
            Pesanan yang DP atau Pelunasannya sudah dikonfirmasi admin otomatis berpindah ke halaman <strong>Riwayat Pembayaran</strong>.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="riwayat_pembayaran.php" class="btn-amber-pill">
                <i class="bi bi-receipt"></i> Lihat Riwayat & Cicilan
            </a>
            <a href="dashboard.php" class="btn-outline-soft">
                <i class="bi bi-compass"></i> Jelajahi Katalog
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL POPUP REFUND -->
<div class="modal fade" id="refundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-editorial">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Pengajuan Pengembalian Dana</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="modal_pesanan_id">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-muted">Alasan Membatalkan Booking Unit <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control" rows="4" required placeholder="Jelaskan alasan pembatalan pesanan Anda secara singkat..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-soft py-2 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="ajukan_refund" class="btn-amber-pill py-2 px-4">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('refundModal')?.addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    document.getElementById('modal_pesanan_id').value = button.getAttribute('data-id');
});

function hitungMundurSistem() {
    var waktuSekarang = Math.floor(Date.now() / 1000);
    document.querySelectorAll('.countdown').forEach(function(item) {
        var batasWaktu = parseInt(item.getAttribute('data-batas'));
        if (isNaN(batasWaktu)) return;
        var sisaDetik = batasWaktu - waktuSekarang;
        if (sisaDetik <= 0) {
            item.innerHTML = 'WAKTU HABIS';
            setTimeout(function() { location.reload(); }, 1000);
            return;
        }
        var d = Math.floor(sisaDetik / (24 * 60 * 60));
        var h = Math.floor((sisaDetik % (24 * 60 * 60)) / (60 * 60));
        var m = Math.floor((sisaDetik % (60 * 60)) / 60);
        var s = sisaDetik % 60;
        item.innerHTML = d + ' hari ' + h + ' jam ' + m + ' menit ' + s + ' detik';
    });
}
setInterval(hitungMundurSistem, 1000);
hitungMundurSistem();
</script>

<?php require_once 'footer.php'; ?>