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
// CRON SIMULATOR: CEK DAN HANGUSKAN OTOMATIS JIKA LEWAT 7 HARI TANPA DP
// =========================================================================
try {
    $stmtCheck = $pdo->prepare("
        SELECT p.id, p.mobil_id 
        FROM pesanan p
        WHERE p.pembeli_id = ? 
        AND p.status NOT IN ('hangus', 'selesai', 'batal', 'diproses', 'dipesan')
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
    $pesanan_id     = (int)$_POST['pesanan_id'];
    $alasan_pilihan = trim($_POST['alasan_pilihan'] ?? '');
    $alasan_lainnya = trim($_POST['alasan_lainnya'] ?? '');

    $alasan = ($alasan_pilihan === 'Lainnya') ? $alasan_lainnya : $alasan_pilihan;
    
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
                <i class='bi bi-exclamation-triangle-fill me-2'></i> Alasan klaim refund wajib dipilih atau diisi!
              </div>";
    }
}

// =========================================================================
// AMBIL PESANAN BOOKING YANG BELUM SELESAI DP/PELUNASAN
// =========================================================================
$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model, m.tahun, m.transmisi, m.foto,
           COALESCE(SUM(CASE WHEN LOWER(bayar.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas') THEN bayar.jumlah_bayar ELSE 0 END), 0) as total_terbayar,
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
    .order-card-modern {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 22px;
        box-shadow: var(--card-shadow);
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.3s ease;
    }
    .order-card-modern:hover { border-color: var(--accent); transform: translateY(-3px); }
    .car-thumb-order {
        width: 115px;
        height: 85px;
        object-fit: cover;
        border-radius: 14px;
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        flex-shrink: 0;
    }
    .order-title { font-size: 19px; font-weight: 800; color: var(--text-main); letter-spacing: -0.3px; }
    .order-code { font-size: 12px; font-weight: 600; color: var(--text-muted); }

    .pill-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 13px;
        border-radius: 99px;
        font-size: 12px;
        font-weight: 700;
    }
    .pill-verified { background: rgba(34, 197, 94, 0.14); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.28); }
    .pill-pending  { background: rgba(245, 158, 11, 0.14); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.28); }
    .pill-rejected { background: rgba(239, 68, 68, 0.14); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.28); }
    body.light-mode .pill-verified { color: #16a34a; }
    body.light-mode .pill-pending  { color: #d97706; }
    body.light-mode .pill-rejected { color: #dc2626; }

    .price-pill-box {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        padding: 10px 16px;
        border-radius: 14px;
        min-width: 145px;
    }
    .price-pill-lbl { font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 600; display: block; margin-bottom: 2px; }
    .price-pill-val { font-size: 15px; font-weight: 800; color: var(--text-main); }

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
    .timer-strip-lbl { font-size: 13px; font-weight: 600; color: var(--text-main); }
    .timer-strip-val { font-size: 13.5px; font-weight: 800; color: var(--accent); font-variant-numeric: tabular-nums; }
    .timer-deadline-date { font-size: 11.5px; color: var(--text-muted); display: block; margin-top: 2px; }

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
    .fin-lbl { font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px; margin-bottom: 4px; }
    .fin-val-paid { font-size: 18px; font-weight: 800; color: #22c55e; }
    .fin-val-remain { font-size: 18px; font-weight: 800; color: var(--accent); }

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
    .btn-amber-pill:hover { background: var(--accent-hover); color: #ffffff; transform: translateY(-2px); }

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
    .btn-outline-soft:hover { border-color: var(--accent); color: var(--accent); }

    .btn-disabled-gray {
        background: rgba(148, 163, 184, 0.14);
        color: var(--text-muted);
        border: 1px solid rgba(148, 163, 184, 0.25);
        border-radius: 99px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        opacity: 0.65;
        cursor: not-allowed;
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
    .btn-outline-refund:hover { background: rgba(239, 68, 68, 0.16); color: #ef4444; }

    .modal-editorial { background: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-main); border-radius: 20px; }
    .modal-editorial .modal-header { border-bottom: 1px solid var(--border-subtle); padding: 18px 22px; }
    .modal-editorial .modal-footer { border-top: 1px solid var(--border-subtle); padding: 14px 22px; }

    /* Pastikan modal refund selalu di atas backdrop & input/radio bisa diklik */
    .modal-backdrop { z-index: 1050 !important; }
    #refundModal { z-index: 1060 !important; }
    #refundModal .modal-content,
    #refundModal textarea,
    #refundModal input[type="radio"] {
        pointer-events: auto !important;
        position: relative;
        z-index: 1061 !important;
    }
    #refundModal textarea {
        background: var(--bg-input) !important;
        color: var(--text-main) !important;
        border: 1px solid var(--border-subtle) !important;
    }
    #refundModal textarea:focus {
        border-color: var(--accent) !important;
        box-shadow: 0 0 0 0.2rem rgba(249, 115, 22, 0.2) !important;
    }

    /* Styling Pilihan Radio Alasan Refund */
    .refund-option {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 12px;
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        color: var(--text-main);
        font-size: 13.5px;
        cursor: pointer;
        transition: border-color 0.2s ease, background 0.2s ease;
        pointer-events: auto !important;
    }
    .refund-option:hover { border-color: var(--accent); }
    .refund-option input[type="radio"] {
        accent-color: var(--accent);
        width: 16px;
        height: 16px;
        cursor: pointer;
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
        <p class="text-muted small m-0 mt-1">Pantau verifikasi booking awal sebelum melanjutkan pembayaran DP 30% + KTP &amp; Pelunasan</p>
    </div>
    <a href="riwayat_pembayaran.php" class="btn-outline-soft">
        <i class="bi bi-receipt"></i> Riwayat &amp; Pelunasan Pembayaran &rarr;
    </a>
</div>

<?php if(count($pesanan) > 0): ?>
    <?php foreach($pesanan as $idx => $p): 
        $total_dibayar   = $p['total_terbayar']; 
        $sisa_pembayaran = max(0, $p['total_harga'] - $total_dibayar);
        $target_dp       = $p['total_harga'] * 0.30;

        // Format ISO agar dibaca akurat oleh kalender/jam perangkat (laptop/HP)
        $tgl_pesanan_iso = date('Y-m-d\TH:i:s', strtotime($p['tanggal_pesanan']));

        $is_booking_verified = ($p['status'] == 'dikonfirmasi');
        $is_dp_pending       = ($p['status'] == 'dipesan' && $p['status_pembayaran_terakhir'] == 'menunggu');
        $is_rejected         = ($p['status'] == 'ditolak');
        $is_refund_pending   = (!empty($p['refund_status']) && strtolower($p['refund_status']) === 'pending');
        $is_refund_rejected  = (!empty($p['refund_status']) && strtolower($p['refund_status']) === 'ditolak');
    ?>
    
    <div class="order-card-modern reveal-up" style="transition-delay: <?= $idx * 80 ?>ms;">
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
                                <i class="bi bi-hourglass-split"></i> Menunggu Verifikasi DP 30%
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

                        <?php if ($is_refund_pending): ?>
                            <span class="pill-status pill-pending ms-1">
                                <i class="bi bi-arrow-repeat"></i> Refund Diproses
                            </span>
                        <?php elseif ($is_refund_rejected): ?>
                            <span class="pill-status pill-rejected ms-1">
                                <i class="bi bi-x-circle"></i> Refund Ditolak Admin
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

        <?php if ($is_refund_pending): ?>
            <div class="verify-strip d-flex align-items-start gap-3">
                <i class="bi bi-arrow-repeat fs-4 text-warning flex-shrink-0"></i>
                <div>
                    <div class="fw-bold mb-1">Pengajuan Refund Sedang Ditinjau Admin</div>
                    <div class="text-muted">Alasan: <strong><?= htmlspecialchars($p['alasan_refund'] ?? '-') ?></strong>. Tombol pembayaran DP 30% sementara dikunci hingga admin menyetujui atau menolak pengajuan refund Anda.</div>
                </div>
            </div>
        <?php elseif ($is_dp_pending): ?>
            <div class="verify-strip d-flex align-items-start gap-3">
                <i class="bi bi-shield-check fs-4 text-warning flex-shrink-0"></i>
                <div>
                    <div class="fw-bold mb-1">Bukti Pembayaran DP 30% Sedang Diverifikasi Admin</div>
                    <div class="text-muted">Setelah disetujui admin, pengurusan STNK (2 minggu) &amp; BPKB (2 bulan) dimulai dan pesanan berpindah ke menu <strong>Riwayat Pembayaran</strong> untuk tahap pelunasan.</div>
                </div>
            </div>
        <?php elseif (!$is_booking_verified && !$is_rejected): ?>
            <div class="verify-strip d-flex align-items-start gap-3">
                <i class="bi bi-shield-exclamation fs-4 text-warning flex-shrink-0"></i>
                <div>
                    <div class="fw-bold mb-1">Bukti Transfer Booking Fee Sedang Ditinjau</div>
                    <div class="text-muted">Admin sedang memeriksa bukti transfer booking fee Anda. Tombol pembayaran DP 30% + upload KTP akan terbuka otomatis setelah disetujui.</div>
                </div>
            </div>
        <?php elseif ($is_booking_verified): ?>
            <div class="timer-strip">
                <div>
                    <span class="timer-strip-lbl"><i class="bi bi-clock-history me-1" style="color: var(--accent);"></i> Batas Waktu Pembayaran DP 30% + KTP (7 Hari)</span>
                    <span class="timer-deadline-date" data-tgl-pesanan="<?= $tgl_pesanan_iso ?>">Menyesuaikan kalender perangkat...</span>
                </div>
                <span class="timer-strip-val countdown" data-tgl-pesanan="<?= $tgl_pesanan_iso ?>">Menghitung waktu...</span>
            </div>
        <?php else: ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border-danger border-opacity-25 text-danger rounded-3 my-3 small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Pengajuan booking Anda ditolak oleh Admin. Silakan pilih unit lain di katalog atau hubungi layanan pelanggan.
            </div>
        <?php endif; ?>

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

        <?php if ($is_booking_verified): ?>
            <div class="d-flex justify-content-end align-items-center flex-wrap gap-2">
                <a href="detail_pesanan.php?kode=<?= urlencode($p['kode_pesanan']) ?>&id=<?= $p['id'] ?>" class="btn-outline-soft">
                    <i class="bi bi-eye"></i> Detail Pesanan
                </a>

                <?php if ($is_refund_pending): ?>
                    <button type="button" class="btn-disabled-gray" disabled>
                        <i class="bi bi-hourglass-split"></i> Refund Diproses
                    </button>
                    <button type="button" class="btn-disabled-gray" disabled>
                        <i class="bi bi-lock"></i> Bayar DP 30% + KTP
                    </button>
                <?php else: ?>
                    <button type="button" class="btn-outline-refund" data-bs-toggle="modal" data-bs-target="#refundModal" data-id="<?= $p['id'] ?>">
                        <i class="bi bi-arrow-left-right"></i> Ajukan Refund
                    </button>

                    <a href="form_pembayaran.php?kode=<?= urlencode($p['kode_pesanan']) ?>" class="btn-amber-pill">
                        <i class="bi bi-credit-card"></i> Bayar DP 30% + KTP
                    </a>
                <?php endif; ?>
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
            Pesanan yang DP 30% atau Pelunasannya sudah dikonfirmasi admin otomatis berpindah ke halaman <strong>Riwayat &amp; Pelunasan Pembayaran</strong>.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="riwayat_pembayaran.php" class="btn-amber-pill">
                <i class="bi bi-receipt"></i> Lihat Riwayat &amp; Pelunasan
            </a>
            <a href="dashboard.php" class="btn-outline-soft">
                <i class="bi bi-compass"></i> Jelajahi Katalog
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL POPUP REFUND -->
<div class="modal fade" id="refundModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-editorial">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Pengajuan Pengembalian Dana</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="modal_pesanan_id">
                    <label class="form-label small fw-semibold text-muted mb-2">
                        Pilih alasan pembatalan booking unit <span class="text-danger">*</span>
                    </label>

                    <div class="d-flex flex-column gap-2 mb-3">
                        <label class="refund-option">
                            <input type="radio" name="alasan_pilihan" value="Berubah pikiran" required>
                            <span>Berubah pikiran</span>
                        </label>
                        <label class="refund-option">
                            <input type="radio" name="alasan_pilihan" value="Kendala dana / finansial">
                            <span>Kendala dana / finansial</span>
                        </label>
                        <label class="refund-option">
                            <input type="radio" name="alasan_pilihan" value="Ingin mengganti unit / tipe mobil lain">
                            <span>Ingin mengganti unit / tipe mobil lain</span>
                        </label>
                        <label class="refund-option">
                            <input type="radio" name="alasan_pilihan" value="Menemukan penawaran lain">
                            <span>Menemukan penawaran lain</span>
                        </label>
                        <label class="refund-option">
                            <input type="radio" name="alasan_pilihan" value="Lainnya" id="radio_alasan_lainnya">
                            <span>Lainnya (tulis alasan sendiri)</span>
                        </label>
                    </div>

                    <div id="box_alasan_lainnya" style="display: none;">
                        <label for="input_alasan_refund" class="form-label small fw-semibold text-muted">
                            Tuliskan alasan Anda <span class="text-danger">*</span>
                        </label>
                        <textarea id="input_alasan_refund" name="alasan_lainnya" class="form-control" rows="3" placeholder="Jelaskan alasan pembatalan pesanan Anda secara singkat..."></textarea>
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
document.addEventListener('DOMContentLoaded', function() {
    const refundModalEl = document.getElementById('refundModal');
    if (refundModalEl) {
        // Pindahkan modal ke body agar tidak ketutup backdrop / terhalang transform parent
        document.body.appendChild(refundModalEl);

        const boxLainnya   = document.getElementById('box_alasan_lainnya');
        const inputLainnya = document.getElementById('input_alasan_refund');
        const radioList    = refundModalEl.querySelectorAll('input[name="alasan_pilihan"]');

        function toggleLainnya() {
            const isLainnya = document.getElementById('radio_alasan_lainnya').checked;
            boxLainnya.style.display = isLainnya ? 'block' : 'none';
            inputLainnya.required = isLainnya;
            if (isLainnya) {
                inputLainnya.focus();
            } else {
                inputLainnya.value = '';
            }
        }

        radioList.forEach(function(radio) {
            radio.addEventListener('change', toggleLainnya);
        });

        refundModalEl.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (button) {
                document.getElementById('modal_pesanan_id').value = button.getAttribute('data-id');
            }
            // Reset pilihan setiap kali modal dibuka
            radioList.forEach(r => r.checked = false);
            boxLainnya.style.display = 'none';
            inputLainnya.required = false;
            inputLainnya.value = '';
        });
    }
});

function formatTanggalPerangkat(dateObj) {
    return dateObj.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    }) + ' • ' + dateObj.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

function hitungMundurKalenderPerangkat() {
    const sekarang = new Date().getTime();

    // Tampilkan tanggal jatuh tempo (7 hari dari tanggal pesanan) sesuai kalender perangkat
    document.querySelectorAll('.timer-deadline-date').forEach(function(el) {
        const tglIso = el.getAttribute('data-tgl-pesanan');
        if (!tglIso) return;
        const tglPesanan = new Date(tglIso);
        const batasDate = new Date(tglPesanan.getTime() + (7 * 24 * 60 * 60 * 1000));
        el.textContent = 'Jatuh tempo: ' + formatTanggalPerangkat(batasDate);
    });

    // Hitung mundur real-time berdasarkan jam perangkat
    document.querySelectorAll('.countdown').forEach(function(item) {
        const tglIso = item.getAttribute('data-tgl-pesanan');
        if (!tglIso) return;

        const batasWaktu = new Date(tglIso).getTime() + (7 * 24 * 60 * 60 * 1000);
        const sisaMs = batasWaktu - sekarang;

        if (sisaMs <= 0) {
            item.innerHTML = 'WAKTU HABIS';
            return;
        }

        const totalDetik = Math.floor(sisaMs / 1000);
        const d = Math.floor(totalDetik / (24 * 60 * 60));
        const h = Math.floor((totalDetik % (24 * 60 * 60)) / (60 * 60));
        const m = Math.floor((totalDetik % (60 * 60)) / 60);
        const s = totalDetik % 60;

        item.innerHTML = d + ' hari ' + h + ' jam ' + m + ' menit ' + s + ' detik';
    });
}

hitungMundurKalenderPerangkat();
setInterval(hitungMundurKalenderPerangkat, 1000);
</script>

<?php require_once 'footer.php'; ?>