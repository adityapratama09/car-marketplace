<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';
require_once '../config/function_notifikasi.php';

// Cek login admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || strtolower(trim($user['role'])) != 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// =========================================================================
// PROSES ACC / TOLAK BOOKING AWAL & REFUND
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi'])) {
    $pesanan_id = (int)($_POST['pesanan_id'] ?? 0);
    $aksi       = $_POST['aksi'];

    $stmtP = $pdo->prepare("SELECT * FROM pesanan WHERE id = ?");
    $stmtP->execute([$pesanan_id]);
    $psn = $stmtP->fetch();

    if ($psn) {
        if ($aksi === 'acc_booking') {
            $pdo->beginTransaction();
            try {
                // Set status pesanan menjadi 'dikonfirmasi' (masuk antrean Menunggu DP 30% di pembayaran_pembeli.php)
                $pdo->prepare("UPDATE pesanan SET status = 'dikonfirmasi' WHERE id = ?")->execute([$pesanan_id]);

                // Konfirmasi baris booking awal saja
                $pdo->prepare("
                    UPDATE pembayaran 
                    SET status = 'dikonfirmasi' 
                    WHERE id = (SELECT min_id FROM (SELECT MIN(id) as min_id FROM pembayaran WHERE pesanan_id = ?) as t)
                ")->execute([$pesanan_id]);

                $pdo->commit();

                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi($pdo, $psn['pembeli_id'],
                        'Booking Disetujui',
                        'Booking pesanan ' . $psn['kode_pesanan'] . ' telah disetujui admin. Silakan lanjutkan pembayaran DP 30% dan upload foto KTP.',
                        '../user/form_pembayaran.php?kode=' . urlencode($psn['kode_pesanan'])
                    );
                }
                $_SESSION['success'] = "Booking #" . $psn['kode_pesanan'] . " berhasil di-ACC. Pembeli sekarang dapat membayar DP 30% di menu Pembayaran Pembeli.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Gagal menyetujui booking: " . $e->getMessage();
            }

        } elseif ($aksi === 'tolak_booking') {
            $alasan = trim($_POST['alasan'] ?? 'Booking ditolak oleh admin.');
            $pdo->prepare("UPDATE pesanan SET status = 'ditolak' WHERE id = ?")->execute([$pesanan_id]);
            $pdo->prepare("
                UPDATE pembayaran 
                SET status = 'ditolak' 
                WHERE id = (SELECT min_id FROM (SELECT MIN(id) as min_id FROM pembayaran WHERE pesanan_id = ?) as t)
            ")->execute([$pesanan_id]);

            if (function_exists('kirimNotifikasi')) {
                kirimNotifikasi($pdo, $psn['pembeli_id'],
                    'Booking Ditolak',
                    'Mohon maaf, booking pesanan ' . $psn['kode_pesanan'] . ' ditolak. Alasan: ' . $alasan,
                    '../user/pesanan_saya.php'
                );
            }
            $_SESSION['success'] = "Booking #" . $psn['kode_pesanan'] . " berhasil ditolak.";

        } elseif ($aksi === 'acc_refund') {
            $pdo->beginTransaction();
            try {
                // Setuju refund -> batalkan pesanan & kembalikan stok mobil
                $pdo->prepare("UPDATE pesanan SET status = 'batal', refund_status = 'disetujui' WHERE id = ?")->execute([$pesanan_id]);
                $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$psn['mobil_id']]);
                $pdo->commit();

                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi($pdo, $psn['pembeli_id'],
                        'Refund Disetujui',
                        'Pengajuan refund untuk pesanan ' . $psn['kode_pesanan'] . ' telah disetujui admin. Pesanan dibatalkan dan dana akan diproses.',
                        '../user/pesanan_saya.php'
                    );
                }
                $_SESSION['success'] = "Refund pesanan #" . $psn['kode_pesanan'] . " berhasil disetujui. Pesanan dibatalkan dan stok mobil telah dikembalikan.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Gagal menyetujui refund: " . $e->getMessage();
            }

        } elseif ($aksi === 'tolak_refund') {
            $alasan = trim($_POST['alasan'] ?? 'Pengajuan refund ditolak oleh admin.');
            $pdo->prepare("UPDATE pesanan SET refund_status = 'ditolak' WHERE id = ?")->execute([$pesanan_id]);

            if (function_exists('kirimNotifikasi')) {
                kirimNotifikasi($pdo, $psn['pembeli_id'],
                    'Refund Ditolak',
                    'Mohon maaf, pengajuan refund untuk pesanan ' . $psn['kode_pesanan'] . ' ditolak. Alasan: ' . $alasan . '. Anda dapat melanjutkan pembayaran DP 30%.',
                    '../user/pesanan_saya.php'
                );
            }
            $_SESSION['success'] = "Pengajuan refund pesanan #" . $psn['kode_pesanan'] . " berhasil ditolak. Pembeli dapat melanjutkan pembayaran.";
        }
    }

    header("Location: pesanan.php");
    exit();
}

// =========================================================================
// AMBIL DATA PESANAN (BOOKING AWAL, REFUND, & RIWAYAT)
// =========================================================================
$sql = "
    SELECT 
        p.*,
        u.username as pembeli_nama,
        u.email as pembeli_email,
        m.merek,
        m.model,
        m.tahun,
        (SELECT COUNT(*) FROM pembayaran p_cnt WHERE p_cnt.pesanan_id = p.id) as jumlah_bayar_record,
        (SELECT p_awal.bukti_transfer FROM pembayaran p_awal WHERE p_awal.pesanan_id = p.id ORDER BY p_awal.id ASC LIMIT 1) as bukti_booking,
        (SELECT p_awal.metode_pembayaran FROM pembayaran p_awal WHERE p_awal.pesanan_id = p.id ORDER BY p_awal.id ASC LIMIT 1) as metode_booking
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    ORDER BY p.tanggal_pesanan DESC, p.id DESC
";
$semua_pesanan = $pdo->query($sql)->fetchAll();

// TAB 1: BOOKING BARU (HANYA yang belum di-ACC & belum masuk tahap DP)
$booking_baru = array_values(array_filter($semua_pesanan, function($p) {
    $st = strtolower(trim($p['status'] ?? ''));
    return in_array($st, ['menunggu_pembayaran', 'menunggu_konfirmasi', 'pending', 'booking']);
}));

// TAB 2: PENGAJUAN REFUND (refund_status = 'pending')
$refund_list = array_values(array_filter($semua_pesanan, function($p) {
    return strtolower(trim($p['refund_status'] ?? '')) === 'pending';
}));

// TAB 3: SUDAH DI-ACC / BERJALAN / SELESAI (Tanpa tombol ACC lagi!)
$pesanan_lainnya = array_values(array_filter($semua_pesanan, function($p) {
    $st = strtolower(trim($p['status'] ?? ''));
    return !in_array($st, ['menunggu_pembayaran', 'menunggu_konfirmasi', 'pending', 'booking']);
}));

$count_booking = count($booking_baru);
$count_refund  = count($refund_list);
$count_lainnya = count($pesanan_lainnya);

$title = "Pesanan Masuk";
require_once 'header.php';
?>

<style>
    .panel-box { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); border-radius: 14px; padding: 20px; }
    .nav-tabs-clean { border-bottom: 1px solid var(--ex-border, #242736); gap: 8px; }
    .nav-tabs-clean .nav-link { color: var(--ex-text-muted, #7c8296); border: none; border-bottom: 2px solid transparent; padding: 10px 18px; font-size: 13.5px; font-weight: 600; background: transparent; display: inline-flex; align-items: center; gap: 6px; }
    .nav-tabs-clean .nav-link:hover { color: #ffffff; }
    .nav-tabs-clean .nav-link.active { color: var(--ex-purple, #8b84f8); border-bottom-color: var(--ex-purple, #8b84f8); background: transparent; }
    .table-clean th { color: var(--ex-text-muted, #7c8296) !important; font-size: 11.5px; text-transform: uppercase; font-weight: 600; border-bottom: 1px solid var(--ex-border, #242736) !important; padding: 12px 10px; }
    .table-clean td { color: #e2e8f0 !important; border-bottom: 1px solid var(--ex-border, #242736) !important; padding: 12px 10px; vertical-align: middle; font-size: 13.5px; }
    .badge-pill-status { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-block; }
    .st-menunggu { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-dikonfirmasi { background: rgba(139, 132, 248, 0.18); color: #a5b4fc; }
    .st-selesai { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-ditolak { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    .modal-dark { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); color: #f8fafc; border-radius: 14px; }
    .modal-dark .modal-header { border-bottom: 1px solid var(--ex-border, #242736); padding: 16px 20px; }
    .modal-dark .modal-footer { border-top: 1px solid var(--ex-border, #242736); padding: 14px 20px; }
    .input-dark { background-color: var(--ex-bg-input, #1d202b) !important; border: 1px solid var(--ex-border, #242736) !important; color: #f8fafc !important; border-radius: 8px; padding: 9px 12px; font-size: 13.5px; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Pesanan Masuk (Booking Awal &amp; Refund)</h5>
        <small style="color: var(--ex-text-muted);">Setujui booking awal dan kelola pengajuan refund pembeli di sini. Verifikasi DP 30% &amp; Pelunasan dilakukan di menu <strong>Pembayaran Pembeli</strong>.</small>
    </div>
</div>

<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-dismissible fade show border-0 rounded-3 mb-4" style="background: rgba(34, 197, 94, 0.18); color: #4ade80;" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
    <div class="alert alert-dismissible fade show border-0 rounded-3 mb-4" style="background: rgba(239, 68, 68, 0.18); color: #f87171;" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($_SESSION['error']) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<ul class="nav nav-tabs nav-tabs-clean mb-3">
    <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#tabBooking">
            <i class="bi bi-hourglass-split"></i> Booking Baru
            <?php if($count_booking > 0): ?>
                <span class="badge rounded-pill bg-danger text-white ms-1"><?= $count_booking ?></span>
            <?php else: ?>
                <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1">0</span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabRefund">
            <i class="bi bi-arrow-left-right"></i> Pengajuan Refund
            <?php if($count_refund > 0): ?>
                <span class="badge rounded-pill bg-warning text-dark ms-1"><?= $count_refund ?></span>
            <?php else: ?>
                <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1">0</span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabRiwayatPesanan">
            <i class="bi bi-list-check"></i> Semua Pesanan
            <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1"><?= $count_lainnya ?></span>
        </a>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: BOOKING BARU (ADA TOMBOL ACC / TOLAK) -->
    <div class="tab-pane fade show active" id="tabBooking">
        <div class="panel-box">
            <?php if($count_booking > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableBooking">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th class="text-end">Booking Fee</th>
                            <th class="text-center">Bukti</th>
                            <th class="text-center" width="180">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($booking_baru as $p): ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_pesanan'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_pesanan'])) ?></small>
                            </td>
                            <td><strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong></td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></small>
                            </td>
                            <td class="text-end fw-bold text-warning">Rp <?= number_format($p['booking_fee'] ?? 500000, 0, ',', '.') ?></td>
                            <td class="text-center">
                                <?php if(!empty($p['bukti_booking'])): 
                                    $file_b = ltrim($p['bukti_booking'], '/');
                                    $url_b = file_exists('../uploads/bukti_transfer/' . $file_b) ? '../uploads/bukti_transfer/' . $file_b : '../uploads/' . $file_b;
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-info px-2" onclick="viewBukti('<?= htmlspecialchars($url_b, ENT_QUOTES, 'UTF-8') ?>')">
                                        <i class="bi bi-image"></i> Bukti
                                    </button>
                                <?php else: ?>
                                    <span class="text-secondary small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-success fw-semibold px-2" onclick="accBooking(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pesanan'], ENT_QUOTES) ?>')">
                                    <i class="bi bi-check-lg"></i> ACC
                                </button>
                                <button class="btn btn-sm btn-outline-danger px-2" onclick="showTolakBooking(<?= $p['id'] ?>)">
                                    <i class="bi bi-x-lg"></i> Tolak
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-check2-all fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Tidak ada booking baru yang menunggu ACC</p>
                <small>Pembayaran DP 30% atau Pelunasan bisa langsung dicek di menu <strong>Pembayaran Pembeli</strong>.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 2: PENGAJUAN REFUND -->
    <div class="tab-pane fade" id="tabRefund">
        <div class="panel-box">
            <?php if($count_refund > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableRefund">
                    <thead>
                        <tr>
                            <th>Tgl Pengajuan</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th>Alasan Refund</th>
                            <th class="text-center" width="190">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($refund_list as $p): ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= !empty($p['tanggal_refund']) ? date('d/m/Y', strtotime($p['tanggal_refund'])) : '-' ?></div>
                                <small class="text-secondary"><?= !empty($p['tanggal_refund']) ? date('H:i', strtotime($p['tanggal_refund'])) : '' ?></small>
                            </td>
                            <td><strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong></td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></small>
                            </td>
                            <td>
                                <span class="badge-pill-status st-menunggu mb-1">Menunggu</span><br>
                                <small class="text-light"><?= htmlspecialchars($p['alasan_refund'] ?? '-') ?></small>
                            </td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-success fw-semibold px-2" onclick="accRefund(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pesanan'], ENT_QUOTES) ?>')">
                                    <i class="bi bi-check-lg"></i> Setujui
                                </button>
                                <button class="btn btn-sm btn-outline-danger px-2" onclick="showTolakRefund(<?= $p['id'] ?>)">
                                    <i class="bi bi-x-lg"></i> Tolak
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-arrow-left-right fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Tidak ada pengajuan refund saat ini</p>
                <small>Pengajuan pembatalan/refund dari pembeli akan muncul di tab ini.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 3: SEMUA PESANAN LAINNYA (TIDAK ADA TOMBOL ACC LAGI) -->
    <div class="tab-pane fade" id="tabRiwayatPesanan">
        <div class="panel-box">
            <?php if($count_lainnya > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableRiwayatPesanan">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pesanan_lainnya as $p): 
                            $st = strtolower(trim($p['status'] ?? ''));
                            $rf = strtolower(trim($p['refund_status'] ?? ''));
                            $badge_class = 'st-dikonfirmasi';
                            $badge_text  = strtoupper(str_replace('_', ' ', $st));
                            if ($rf === 'pending') { $badge_class = 'st-menunggu'; $badge_text = 'Refund Diproses'; }
                            elseif ($st === 'dikonfirmasi') { $badge_text = 'Menunggu DP 30%'; }
                            elseif ($st === 'dipesan') { $badge_class = 'st-menunggu'; $badge_text = 'Cek di Pembayaran'; }
                            elseif ($st === 'diproses') { $badge_class = 'st-dikonfirmasi'; $badge_text = 'DP Lunas / STNK'; }
                            elseif ($st === 'selesai') { $badge_class = 'st-selesai'; $badge_text = 'Lunas / Selesai'; }
                            elseif (in_array($st, ['ditolak', 'batal', 'hangus'])) { $badge_class = 'st-ditolak'; }
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_pesanan'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_pesanan'])) ?></small>
                            </td>
                            <td><strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong></td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge-pill-status <?= $badge_class ?>"><?= $badge_text ?></span>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if(in_array($st, ['dikonfirmasi', 'dipesan', 'diproses'])): ?>
                                    <a href="pembayaran_pembeli.php" class="btn btn-sm btn-outline-info px-2" title="Buka di Pembayaran Pembeli">
                                        <i class="bi bi-credit-card-2-back"></i> Cek Bayar
                                    </a>
                                <?php else: ?>
                                    <a href="detail_pesanan.php?kode=<?= urlencode($p['kode_pesanan']) ?>" class="btn btn-sm btn-outline-light border-secondary px-2">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Belum ada riwayat pesanan</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW BUKTI BOOKING -->
<div class="modal fade" id="buktiBookingModal" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Bukti Transfer Booking</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="imgBuktiBooking" src="" alt="Bukti Booking" style="max-width: 100%; max-height: 420px; border-radius: 8px; border: 1px solid var(--ex-border);">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TOLAK BOOKING -->
<div class="modal fade" id="tolakBookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tolak Booking</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="tolakBookingId">
                    <input type="hidden" name="aksi" value="tolak_booking">
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control input-dark" rows="3" required placeholder="Tuliskan alasan penolakan booking..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4">Tolak Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TOLAK REFUND -->
<div class="modal fade" id="tolakRefundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tolak Pengajuan Refund</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="tolakRefundId">
                    <input type="hidden" name="aksi" value="tolak_refund">
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Alasan Penolakan Refund <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control input-dark" rows="3" required placeholder="Tuliskan alasan penolakan refund..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4">Tolak Refund</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    if ($('#tableBooking').length) {
        $('#tableBooking').DataTable({ language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' }, order: [] });
    }
    if ($('#tableRefund').length) {
        $('#tableRefund').DataTable({ language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' }, order: [] });
    }
    if ($('#tableRiwayatPesanan').length) {
        $('#tableRiwayatPesanan').DataTable({ language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' }, order: [] });
    }
});

function viewBukti(url) {
    document.getElementById('imgBuktiBooking').src = url;
    new bootstrap.Modal(document.getElementById('buktiBookingModal')).show();
}

function accBooking(id, kode) {
    Swal.fire({
        title: 'ACC Booking #' + kode + '?',
        text: "Setelah di-ACC, pembeli bisa lanjut bayar DP 30% & upload KTP di menu Pembayaran Pembeli.",
        icon: 'question',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, ACC Booking',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `<input name="pesanan_id" value="${id}"><input name="aksi" value="acc_booking">`;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function showTolakBooking(id) {
    document.getElementById('tolakBookingId').value = id;
    new bootstrap.Modal(document.getElementById('tolakBookingModal')).show();
}

function accRefund(id, kode) {
    Swal.fire({
        title: 'Setujui Refund #' + kode + '?',
        text: "Pesanan akan dibatalkan dan stok mobil otomatis dikembalikan menjadi tersedia.",
        icon: 'warning',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Setujui Refund',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `<input name="pesanan_id" value="${id}"><input name="aksi" value="acc_refund">`;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function showTolakRefund(id) {
    document.getElementById('tolakRefundId').value = id;
    new bootstrap.Modal(document.getElementById('tolakRefundModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>