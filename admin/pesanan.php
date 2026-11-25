<?php
$title = 'Konfirmasi Booking & Refund';
require_once 'header.php';

// ========== PROSES HANGUSKAN PESANAN OTOMATIS (7 HARI) + KEMBALIKAN STOK ==========
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("
        SELECT id, mobil_id, kode_pesanan 
        FROM pesanan 
        WHERE status = 'menunggu_pembayaran'
        AND tanggal_pesanan < DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute();
    $expired_orders = $stmt->fetchAll();
    
    $hangus_count = 0;
    foreach ($expired_orders as $order) {
        $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?")->execute([$order['id']]);
        $pdo->prepare("UPDATE mobil SET stok = stok + 1, status = 'tersedia' WHERE id = ?")->execute([$order['mobil_id']]);
        $hangus_count++;
    }
    
    $pdo->commit();
    
    if ($hangus_count > 0) {
        echo "<div class='alert alert-warning alert-dismissible fade show border-0 rounded-3 mb-4' role='alert'>
                <i class='bi bi-exclamation-triangle me-2'></i> <strong>$hangus_count booking</strong> hangus otomatis & stok mobil dikembalikan.
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
    }
} catch (Exception $e) {
    $pdo->rollBack();
}

// Handle Hapus Pesanan
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $stmt = $pdo->prepare("SELECT mobil_id, status FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $pesanan_data = $stmt->fetch();
    
    if ($pesanan_data) {
        $pdo->prepare("DELETE FROM pesanan WHERE id = ?")->execute([$id]);
        
        if ($pesanan_data['status'] != 'selesai') {
            $pdo->prepare("UPDATE mobil SET stok = stok + 1, status = 'tersedia' WHERE id = ?")->execute([$pesanan_data['mobil_id']]);
        }
    }
    
    echo '<script>window.location.href = "pesanan.php?notif=deleted";</script>';
    exit();
}

// Handle Konfirmasi / Tolak Booking Awal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("SELECT status, mobil_id, pembeli_id, kode_pesanan FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        echo '<script>window.location.href = "pesanan.php?notif=error";</script>';
        exit();
    }
    
    $old_status = $result['status'];
    $mobil_id = $result['mobil_id'];
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        
        if ($status == 'dikonfirmasi') {
            // Konfirmasi pembayaran booking fee pertama
            $pdo->prepare("
                UPDATE pembayaran 
                SET status = 'dikonfirmasi' 
                WHERE pesanan_id = ? AND status = 'menunggu' 
                ORDER BY id ASC LIMIT 1
            ")->execute([$id]);

            if ($old_status != 'dikonfirmasi' && $old_status != 'selesai') {
                $pdo->prepare("UPDATE mobil SET stok = GREATEST(stok - 1, 0), status = 'dipesan' WHERE id = ?")->execute([$mobil_id]);
            }

            // Kirim notifikasi ke pembeli bahwa booking dikonfirmasi & siap lanjut bayar DP/Lunas
            if (file_exists('../config/function_notifikasi.php')) {
                require_once '../config/function_notifikasi.php';
                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi(
                        $pdo,
                        $result['pembeli_id'],
                        'Booking Dikonfirmasi',
                        'Booking pesanan ' . $result['kode_pesanan'] . ' telah dikonfirmasi. Silakan lanjutkan pembayaran DP / Pelunasan.',
                        '../user/pesanan_saya.php'
                    );
                }
            }
        } elseif (in_array($status, ['hangus', 'ditolak', 'dibatalkan'])) {
            $pdo->prepare("
                UPDATE pembayaran 
                SET status = 'ditolak' 
                WHERE pesanan_id = ? AND status = 'menunggu' 
                ORDER BY id ASC LIMIT 1
            ")->execute([$id]);

            if ($old_status != 'hangus' && $old_status != 'ditolak' && $old_status != 'dibatalkan') {
                $pdo->prepare("UPDATE mobil SET stok = stok + 1, status = 'tersedia' WHERE id = ?")->execute([$mobil_id]);
            }
        }
        
        $pdo->commit();
        echo '<script>window.location.href = "pesanan.php?notif=updated";</script>';
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        echo '<script>window.location.href = "pesanan.php?notif=error";</script>';
        exit();
    }
}

// Handle Proses Refund
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi_refund'])) {
    $id = (int)$_POST['id'];
    $aksi = $_POST['aksi_refund'];
    $alasan = $_POST['alasan'] ?? '';
    
    if ($aksi == 'terima') {
        $pdo->prepare("UPDATE pesanan SET refund_status = 'approved' WHERE id = ?")->execute([$id]);
        
        require_once '../config/function_notifikasi.php';
        $stmt = $pdo->prepare("SELECT p.*, u.user_id as pembeli_id FROM pesanan p JOIN users u ON p.pembeli_id = u.user_id WHERE p.id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if ($data && function_exists('kirimNotifikasi')) {
            kirimNotifikasi($pdo, $data['pembeli_id'],
                'Refund Disetujui',
                'Refund untuk pesanan ' . $data['kode_pesanan'] . ' telah disetujui.',
                '../user/pesanan_saya.php'
            );
        }
        
        echo '<script>window.location.href = "pesanan.php?notif=refund_approved";</script>';
        exit();
        
    } elseif ($aksi == 'tolak') {
        $pdo->prepare("UPDATE pesanan SET refund_status = 'rejected', alasan_refund_ditolak = ? WHERE id = ?")->execute([$alasan, $id]);
        
        require_once '../config/function_notifikasi.php';
        $stmt = $pdo->prepare("SELECT p.*, u.user_id as pembeli_id FROM pesanan p JOIN users u ON p.pembeli_id = u.user_id WHERE p.id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if ($data && function_exists('kirimNotifikasi')) {
            kirimNotifikasi($pdo, $data['pembeli_id'],
                'Refund Ditolak',
                'Pengajuan refund untuk pesanan ' . $data['kode_pesanan'] . ' ditolak. Alasan: ' . $alasan,
                '../user/pesanan_saya.php'
            );
        }
        
        echo '<script>window.location.href = "pesanan.php?notif=refund_rejected";</script>';
        exit();
    }
}

// ========== HANYA AMBIL BOOKING BARU YANG BELUM DIKONFIRMASI ==========
// Begitu status berubah menjadi 'dikonfirmasi', 'dipesan', 'selesai', 'ditolak', atau 'hangus',
// pesanan otomatis hilang dari daftar konfirmasi booking ini.
$stmt = $pdo->prepare("
    SELECT * FROM pesanan 
    WHERE status IN ('menunggu_pembayaran', 'diproses')
    ORDER BY id DESC
");
$stmt->execute();
$pesanan = $stmt->fetchAll();

foreach ($pesanan as $key => $p) {
    $stmt = $pdo->prepare("SELECT username, email, no_telp, alamat FROM users WHERE user_id = ?");
    $stmt->execute([$p['pembeli_id']]);
    $pembeli = $stmt->fetch();
    $pesanan[$key]['pembeli_nama'] = $pembeli['username'] ?? '-';
    $pesanan[$key]['pembeli_email'] = $pembeli['email'] ?? '-';
    $pesanan[$key]['pembeli_telp'] = $pembeli['no_telp'] ?? '-';
    $pesanan[$key]['pembeli_alamat'] = $pembeli['alamat'] ?? '-';
    
    $stmt = $pdo->prepare("SELECT merek, model, tahun, warna, transmisi, harga, foto, penjual_id FROM mobil WHERE id = ?");
    $stmt->execute([$p['mobil_id']]);
    $mobil = $stmt->fetch();
    $pesanan[$key]['merek'] = $mobil['merek'] ?? '-';
    $pesanan[$key]['model'] = $mobil['model'] ?? '-';
    $pesanan[$key]['tahun'] = $mobil['tahun'] ?? '-';
    $pesanan[$key]['warna'] = $mobil['warna'] ?? '-';
    $pesanan[$key]['transmisi'] = $mobil['transmisi'] ?? '-';
    $pesanan[$key]['harga_mobil'] = $mobil['harga'] ?? 0;
    $pesanan[$key]['foto_mobil'] = $mobil['foto'] ?? '';
    
    $stmt = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
    $stmt->execute([$mobil['penjual_id'] ?? 0]);
    $penjual = $stmt->fetch();
    $pesanan[$key]['penjual_nama'] = $penjual['username'] ?? '-';
    
    // Ambil HANYA pembayaran pertama (Booking Fee) dengan ASC LIMIT 1
    $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE pesanan_id = ? ORDER BY id ASC LIMIT 1");
    $stmt->execute([$p['id']]);
    $bayar = $stmt->fetch();
    $pesanan[$key]['pembayaran_id'] = $bayar['id'] ?? null;
    $pesanan[$key]['metode_pembayaran'] = $bayar['metode_pembayaran'] ?? null;
    $pesanan[$key]['jumlah_bayar'] = $bayar['jumlah_bayar'] ?? null;
    $pesanan[$key]['status_pembayaran'] = $bayar['status'] ?? null;
    $pesanan[$key]['bukti_transfer'] = $bayar['bukti_transfer'] ?? null;
    $pesanan[$key]['tanggal_bayar'] = $bayar['tanggal_bayar'] ?? null;
    $pesanan[$key]['catatan_pembayaran'] = $bayar['catatan'] ?? null;

    // Deteksi otomatis lokasi file bukti transfer booking
    $bukti_url = '';
    if (!empty($bayar['bukti_transfer'])) {
        $file_bukti = ltrim($bayar['bukti_transfer'], '/');
        if (file_exists('../uploads/bukti_transfer/' . $file_bukti)) {
            $bukti_url = '../uploads/bukti_transfer/' . $file_bukti;
        } elseif (file_exists('../uploads/' . $file_bukti)) {
            $bukti_url = '../uploads/' . $file_bukti;
        } elseif (file_exists('../' . $file_bukti)) {
            $bukti_url = '../' . $file_bukti;
        } else {
            $bukti_url = '../uploads/' . $file_bukti;
        }
    }
    $pesanan[$key]['bukti_url'] = $bukti_url;
}

// Hitung statistik ringkas
$menunggu = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status IN ('menunggu_pembayaran', 'diproses')")->fetchColumn() ?: 0;
$dikonfirmasi = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status IN ('dikonfirmasi', 'dipesan')")->fetchColumn() ?: 0;
$selesai = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'selesai'")->fetchColumn() ?: 0;
$hangus = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status IN ('hangus', 'ditolak', 'dibatalkan')")->fetchColumn() ?: 0;
?>

<style>
    /* PANEL & KARTU SEDERHANA SESUAI TEMA EXPT DARK */
    .panel-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        padding: 20px;
    }

    .stat-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .stat-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 12px;
        padding: 14px 16px;
    }

    .stat-box .num {
        font-size: 22px;
        font-weight: 700;
        color: #ffffff;
        line-height: 1.2;
    }

    .stat-box .lbl {
        font-size: 12px;
        color: var(--ex-text-muted, #7c8296);
        margin-top: 4px;
    }

    /* NAV TABS BERSIH */
    .nav-tabs-clean {
        border-bottom: 1px solid var(--ex-border, #242736);
        gap: 6px;
    }

    .nav-tabs-clean .nav-link {
        color: var(--ex-text-muted, #7c8296);
        border: none;
        border-bottom: 2px solid transparent;
        padding: 10px 16px;
        font-size: 13.5px;
        font-weight: 600;
        background: transparent;
    }

    .nav-tabs-clean .nav-link:hover {
        color: #ffffff;
    }

    .nav-tabs-clean .nav-link.active {
        color: var(--ex-purple, #8b84f8);
        border-bottom-color: var(--ex-purple, #8b84f8);
        background: transparent;
    }

    /* TABEL DATA */
    .table-clean th {
        color: var(--ex-text-muted, #7c8296) !important;
        font-size: 11.5px;
        text-transform: uppercase;
        font-weight: 600;
        border-bottom: 1px solid var(--ex-border, #242736) !important;
        padding: 12px 10px;
    }

    .table-clean td {
        color: #e2e8f0 !important;
        border-bottom: 1px solid var(--ex-border, #242736) !important;
        padding: 12px 10px;
        vertical-align: middle;
        font-size: 13.5px;
    }

    /* BADGE STATUS */
    .badge-pill-status {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .st-selesai { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-diproses { background: rgba(59, 130, 246, 0.15); color: #60a5fa; }
    .st-menunggu { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-ditolak { background: rgba(239, 68, 68, 0.15); color: #f87171; }

    /* MODAL & FORM */
    .modal-dark {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        color: #f8fafc;
        border-radius: 14px;
    }

    .modal-dark .modal-header {
        border-bottom: 1px solid var(--ex-border, #242736);
        padding: 16px 20px;
    }

    .modal-dark .modal-footer {
        border-top: 1px solid var(--ex-border, #242736);
        padding: 14px 20px;
    }

    .input-dark {
        background-color: var(--ex-bg-input, #1d202b) !important;
        border: 1px solid var(--ex-border, #242736) !important;
        color: #f8fafc !important;
        border-radius: 8px;
        padding: 9px 12px;
        font-size: 13.5px;
    }

    .info-section {
        background-color: var(--ex-bg-input, #1d202b);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 10px;
        padding: 16px;
    }

    .lbl-muted { font-size: 11px; color: #94a3b8; margin-bottom: 2px; }
    .val-light { font-size: 13.5px; font-weight: 600; color: #f8fafc; margin-bottom: 10px; }
</style>

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Konfirmasi Booking & Refund</h5>
        <small style="color: var(--ex-text-muted);">Verifikasi bukti transfer booking fee awal sebelum pembeli melanjutkan pembayaran DP / pelunasan</small>
    </div>
</div>

<!-- RINGKASAN STATUS -->
<div class="stat-row">
    <div class="stat-box">
        <div class="num" style="color: #fbbf24;"><?= $menunggu ?></div>
        <div class="lbl">Antrean Konfirmasi Booking</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: var(--ex-purple, #8b84f8);"><?= $dikonfirmasi ?></div>
        <div class="lbl">Booking Terkonfirmasi</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #4ade80;"><?= $selesai ?></div>
        <div class="lbl">Transaksi Selesai</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #94a3b8;"><?= $hangus ?></div>
        <div class="lbl">Hangus / Dibatalkan</div>
    </div>
</div>

<!-- TABS NAVIGASI -->
<ul class="nav nav-tabs nav-tabs-clean mb-3">
    <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#tabPesanan">
            Antrean Booking Baru <?php if($menunggu > 0): ?><span class="badge bg-warning text-dark ms-1"><?= $menunggu ?></span><?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabRefund">Pengajuan Refund</a>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: ANTREAN BOOKING BARU -->
    <div class="tab-pane fade show active" id="tabPesanan">
        <div class="panel-box">
            <?php if(count($pesanan) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="pesananTable">
                    <thead>
                        <tr>
                            <th width="6%">ID</th>
                            <th width="15%">Kode Pesanan</th>
                            <th width="20%">Pembeli</th>
                            <th width="20%">Mobil</th>
                            <th class="text-end" width="14%">Booking Fee</th>
                            <th class="text-center" width="13%">Status</th>
                            <th class="text-center" width="12%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pesanan as $p): ?>
                        <tr>
                            <td class="text-secondary">#<?= $p['id'] ?></td>
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($p['kode_pesanan']) ?></strong>
                                <?php if(!empty($p['bukti_transfer'])): ?>
                                    <div><span class="badge bg-info bg-opacity-10 text-info" style="font-size: 10px;">Ada Bukti Booking</span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary"><?= $p['tahun'] ?> &bull; Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></small>
                            </td>
                            <td class="text-end fw-semibold text-warning">Rp <?= number_format($p['booking_fee'] ?? 500000, 0, ',', '.') ?></td>
                            <td class="text-center">
                                <?php 
                                $status = strtolower(trim($p['status'] ?? ''));
                                if($status == 'diproses') echo '<span class="badge-pill-status st-diproses">Diproses</span>';
                                else echo '<span class="badge-pill-status st-menunggu">Menunggu Konfirmasi</span>';
                                ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-outline-light border-secondary px-2" onclick='viewDetail(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, "UTF-8") ?>)' title="Detail & Cek Bukti Booking">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-success px-2" onclick="konfirmasiBookingCepat(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pesanan'], ENT_QUOTES) ?>')" title="Konfirmasi Booking">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-warning px-2" onclick="openStatusModal(<?= $p['id'] ?>, '<?= $p['status'] ?>')" title="Ubah Status Booking">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger px-2" onclick="deletePesanan(<?= $p['id'] ?>)" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-check2-circle fs-1 d-block mb-2 text-success opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Semua booking baru telah dikonfirmasi</p>
                <small>Tidak ada antrean konfirmasi booking saat ini.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- TAB 2: PENGAJUAN REFUND -->
    <div class="tab-pane fade" id="tabRefund">
        <div class="panel-box">
            <?php
            $stmt = $pdo->prepare("
                SELECT p.*, u.username as pembeli_nama, u.email as pembeli_email, pay.jumlah_bayar 
                FROM pesanan p 
                JOIN users u ON p.pembeli_id = u.user_id 
                LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id 
                WHERE p.refund_status IS NOT NULL AND p.refund_status != 'none' 
                ORDER BY p.tanggal_refund DESC
            ");
            $stmt->execute();
            $refunds = $stmt->fetchAll();
            ?>
            
            <?php if(count($refunds) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="refundTable">
                    <thead>
                        <tr>
                            <th>Tgl Pengajuan</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th class="text-end">Jumlah Dibayar</th>
                            <th>Alasan</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($refunds as $r): ?>
                        <tr>
                            <td class="text-secondary small"><?= date('d/m/Y H:i', strtotime($r['tanggal_refund'])) ?></td>
                            <td><strong class="text-white"><?= htmlspecialchars($r['kode_pesanan']) ?></strong></td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($r['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($r['pembeli_email']) ?></small>
                            </td>
                            <td class="text-end fw-semibold text-white">Rp <?= number_format($r['jumlah_bayar'] ?? 0, 0, ',', '.') ?></td>
                            <td class="text-secondary small"><?= htmlspecialchars(substr($r['alasan_refund'], 0, 50)) ?>...</td>
                            <td class="text-center">
                                <?php if($r['refund_status'] == 'pending'): ?>
                                    <span class="badge-pill-status st-menunggu">Menunggu</span>
                                <?php elseif($r['refund_status'] == 'approved'): ?>
                                    <span class="badge-pill-status st-selesai">Disetujui</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-ditolak">Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if($r['refund_status'] == 'pending'): ?>
                                    <button class="btn btn-outline-success btn-sm px-2" onclick="terimaRefund(<?= $r['id'] ?>)">Setuju</button>
                                    <button class="btn btn-outline-danger btn-sm px-2" onclick="showTolakRefundModal(<?= $r['id'] ?>)">Tolak</button>
                                <?php else: ?>
                                    <button class="btn btn-outline-light border-secondary btn-sm px-2" onclick='detailRefund(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, "UTF-8") ?>)'>Detail</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <p class="m-0">Belum ada pengajuan refund dari pembeli saat ini.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Detail Pesanan & Bukti Booking -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Detail Booking & Bukti Transfer Awal</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailContent"></div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-success btn-sm px-4 fw-semibold" id="btnKonfirmasiDariDetail">
                    <i class="bi bi-check-circle me-1"></i> Konfirmasi Booking Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Status Booking -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Keputusan Konfirmasi Booking</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="pesanan_id">
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Pilih Status Booking</label>
                        <select name="status" id="status_select" class="form-control input-dark">
                            <option value="menunggu_pembayaran">Menunggu Konfirmasi</option>
                            <option value="diproses">Sedang Dicek (Diproses)</option>
                            <option value="dikonfirmasi">Konfirmasi Booking (Selesai dari antrean ini)</option>
                            <option value="ditolak">Tolak Booking</option>
                            <option value="dibatalkan">Batalkan Booking</option>
                            <option value="hangus">Hangus</option>
                        </select>
                        <small class="text-secondary d-block mt-2" style="font-size: 11.5px;">
                            *Jika dipilih <strong>Konfirmasi Booking</strong>, pesanan akan hilang dari daftar ini dan pembeli dapat melanjutkan pembayaran DP / Pelunasan.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_status" class="btn-ex-purple btn-sm px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tolak Refund -->
<div class="modal fade" id="tolakRefundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tolak Pengajuan Refund</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="tolakRefundId">
                    <input type="hidden" name="aksi_refund" value="tolak">
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control input-dark" rows="3" required placeholder="Tuliskan alasan penolakan..."></textarea>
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

<!-- Modal Preview Bukti Transfer -->
<div class="modal fade" id="buktiModal" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Bukti Transfer Booking Fee</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="buktiImage" src="" alt="Bukti Transfer" style="max-width: 100%; max-height: 420px; border-radius: 8px; border: 1px solid var(--ex-border);">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="downloadBukti" class="btn-ex-purple btn-sm px-3 text-decoration-none" download>Download Bukti</a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    if ($('#pesananTable').length) {
        $('#pesananTable').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            scrollX: true,
            pageLength: 25,
            order: []
        });
    }
    if ($('#refundTable').length) {
        $('#refundTable').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            pageLength: 25,
            order: []
        });
    }
});

function konfirmasiBookingCepat(id, kode) {
    Swal.fire({
        title: 'Konfirmasi Booking ' + kode + '?',
        text: 'Booking akan disetujui dan langsung dihapus dari daftar antrean ini.',
        icon: 'question',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Konfirmasi Booking',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            var form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="id" value="' + id + '"><input type="hidden" name="status" value="dikonfirmasi"><input type="hidden" name="update_status" value="1">';
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function openStatusModal(id, currentStatus) {
    document.getElementById('pesanan_id').value = id;
    document.getElementById('status_select').value = currentStatus;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}

function deletePesanan(id) {
    Swal.fire({
        title: 'Hapus booking ini?',
        text: "Data yang dihapus tidak dapat dikembalikan dan stok mobil akan dikembalikan.",
        icon: 'warning',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?delete=' + id;
        }
    });
}

function viewBukti(url) {
    document.getElementById('buktiImage').src = url;
    document.getElementById('downloadBukti').href = url;
    new bootstrap.Modal(document.getElementById('buktiModal')).show();
}

function terimaRefund(id) {
    Swal.fire({
        title: 'Setujui Refund?',
        text: "Status refund akan diubah menjadi Disetujui.",
        icon: 'question',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            var form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="id" value="' + id + '"><input type="hidden" name="aksi_refund" value="terima">';
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function showTolakRefundModal(id) {
    document.getElementById('tolakRefundId').value = id;
    new bootstrap.Modal(document.getElementById('tolakRefundModal')).show();
}

function detailRefund(data) {
    Swal.fire({
        title: 'Detail Refund #' + data.kode_pesanan,
        background: '#161821',
        color: '#f8fafc',
        html: `
            <div class="text-start small p-2">
                <p><strong>Pembeli:</strong> ${data.pembeli_nama} (${data.pembeli_email})</p>
                <p><strong>Alasan Refund:</strong><br>${data.alasan_refund || '-'}</p>
                <p><strong>Status:</strong> ${data.refund_status}</p>
                ${data.alasan_refund_ditolak ? `<p><strong>Alasan Ditolak:</strong><br>${data.alasan_refund_ditolak}</p>` : ''}
            </div>
        `,
        confirmButtonColor: '#8b84f8'
    });
}

function viewDetail(data) {
    var statusText = data.status ? data.status.toUpperCase() : 'MENUNGGU';
    var paymentMethod = '-', paymentAmount = 0, paymentDate = '-', paymentStatusText = 'Belum ada bukti booking';
    var buktiHtml = '<span class="text-secondary">-</span>';
    
    if (data.pembayaran_id && data.pembayaran_id > 0) {
        paymentMethod = data.metode_pembayaran || '-';
        paymentAmount = data.jumlah_bayar || 0;
        paymentDate = data.tanggal_bayar ? new Date(data.tanggal_bayar).toLocaleString('id-ID') : '-';
        paymentStatusText = data.status_pembayaran || 'menunggu';
        
        if (paymentMethod.toLowerCase() == 'tunai' || paymentMethod.toLowerCase() == 'cash') {
            buktiHtml = '<span class="text-secondary">Pembayaran Tunai</span>';
        } else if (data.bukti_url) {
            buktiHtml = '<button type="button" class="btn btn-sm btn-outline-info px-3" onclick="viewBukti(\'' + data.bukti_url + '\')"><i class="bi bi-image me-1"></i> Lihat Bukti Booking</button>';
        }
    }
    
    var html = `
        <div class="info-section">
            <div class="row">
                <div class="col-md-4"><div class="lbl-muted">Kode Pesanan</div><div class="val-light">${data.kode_pesanan}</div></div>
                <div class="col-md-4"><div class="lbl-muted">Tanggal Booking</div><div class="val-light">${new Date(data.tanggal_pesanan).toLocaleString('id-ID')}</div></div>
                <div class="col-md-4"><div class="lbl-muted">Status Booking</div><div class="val-light">${statusText}</div></div>
            </div>
            <hr class="border-secondary my-2">
            <div class="row mt-2">
                <div class="col-md-6"><div class="lbl-muted">Pembeli</div><div class="val-light">${data.pembeli_nama || '-'} (${data.pembeli_telp || '-'})</div></div>
                <div class="col-md-6"><div class="lbl-muted">Email</div><div class="val-light">${data.pembeli_email || '-'}</div></div>
                <div class="col-md-12"><div class="lbl-muted">Alamat</div><div class="val-light">${data.pembeli_alamat || '-'}</div></div>
            </div>
            <hr class="border-secondary my-2">
            <div class="row mt-2">
                <div class="col-md-6"><div class="lbl-muted">Unit Mobil</div><div class="val-light">${data.merek} ${data.model} (${data.tahun || '-'})</div></div>
                <div class="col-md-6"><div class="lbl-muted">Warna / Transmisi</div><div class="val-light">${data.warna || '-'} / ${data.transmisi || '-'}</div></div>
                <div class="col-md-6"><div class="lbl-muted">Penjual</div><div class="val-light">${data.penjual_nama || '-'}</div></div>
                <div class="col-md-6"><div class="lbl-muted">Harga Unit</div><div class="val-light text-white">Rp ${Number(data.total_harga).toLocaleString('id-ID')}</div></div>
            </div>
            <hr class="border-secondary my-2">
            <div class="row mt-2">
                <div class="col-md-6"><div class="lbl-muted">Metode Booking</div><div class="val-light">${paymentMethod}</div></div>
                <div class="col-md-6"><div class="lbl-muted">Nominal Booking Fee</div><div class="val-light text-warning">Rp ${Number(paymentAmount).toLocaleString('id-ID')}</div></div>
                <div class="col-md-6"><div class="lbl-muted">Tanggal Transfer</div><div class="val-light">${paymentDate}</div></div>
                <div class="col-md-6"><div class="lbl-muted">Status Booking Fee</div><div class="val-light">${paymentStatusText}</div></div>
                <div class="col-md-12 mt-1"><div class="lbl-muted">Bukti Transfer Booking</div><div class="mt-1">${buktiHtml}</div></div>
            </div>
        </div>
    `;
    
    document.getElementById('detailContent').innerHTML = html;
    document.getElementById('btnKonfirmasiDariDetail').onclick = function() {
        bootstrap.Modal.getInstance(document.getElementById('detailModal')).hide();
        konfirmasiBookingCepat(data.id, data.kode_pesanan);
    };
    new bootstrap.Modal(document.getElementById('detailModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>