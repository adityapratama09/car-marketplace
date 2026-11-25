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

if (!$user || $user['role'] != 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// =========================================================================
// PROSES KONFIRMASI / TOLAK PEMBAYARAN / PELUNASAN KREDIT
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi'])) {
    $id = (int)$_POST['id'];
    $aksi = $_POST['aksi'];
    $alasan = $_POST['alasan'] ?? '';
    
    if ($aksi == 'konfirmasi') {
        $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'dikonfirmasi' WHERE id = ?");
        $stmt->execute([$id]);
        
        $stmt = $pdo->prepare("
            SELECT p.*, pay.jumlah_bayar, pay.pesanan_id, u.user_id as pembeli_id, p.total_harga, p.jenis_pembayaran
            FROM pembayaran pay
            JOIN pesanan p ON pay.pesanan_id = p.id
            JOIN users u ON p.pembeli_id = u.user_id
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if ($data) {
            // Jika kredit: status pesanan 'diproses' (cicilan aktif, masuk Tab Kredit)
            // Jika lunas: status pesanan 'selesai' (lunas penuh, masuk Tab Lunas)
            $status_pesanan = ($data['jenis_pembayaran'] == 'kredit') ? 'diproses' : 'selesai';
            
            $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
            $stmt->execute([$status_pesanan, $data['pesanan_id']]);

            // Update status unit mobil menjadi terjual
            $pdo->prepare("UPDATE mobil SET status = 'terjual' WHERE id = ?")->execute([$data['mobil_id']]);
            
            if (function_exists('kirimNotifikasi')) {
                $ket_jenis = ($data['jenis_pembayaran'] == 'kredit') ? 'Pembayaran DP 30%' : 'Pelunasan';
                $ket_lanjut = ($data['jenis_pembayaran'] == 'kredit')
                    ? 'Pembayaran DP 30% telah diverifikasi. Status kredit Anda aktif dan unit segera dikirim.'
                    : 'Pelunasan telah dikonfirmasi. Unit Anda akan segera diproses pengiriman.';

                kirimNotifikasi($pdo, $data['pembeli_id'],
                    $ket_jenis . ' Dikonfirmasi',
                    $ket_jenis . ' untuk pesanan ' . $data['kode_pesanan'] . '. ' . $ket_lanjut,
                    '../user/pesanan_saya.php'
                );
            }
            
            // Otomatis buat pengiriman dan arahkan ke kurir (baik DP kredit terverifikasi maupun lunas)
            $stmt = $pdo->prepare("SELECT id FROM pengiriman WHERE pesanan_id = ?");
            $stmt->execute([$data['pesanan_id']]);
            $existing = $stmt->fetch();
            
            if (!$existing) {
                $stmt = $pdo->prepare("SELECT alamat, no_telp FROM users WHERE user_id = ?");
                $stmt->execute([$data['pembeli_id']]);
                $pembeli = $stmt->fetch();
                $alamat = $pembeli['alamat'] ?? 'Alamat tidak tersedia';
                
                $kode_pengiriman = 'PG-' . date('Ymd') . '-' . rand(1000, 9999);
                
                $stmt_kurir = $pdo->prepare("SELECT user_id FROM users WHERE role = 'kurir' LIMIT 1");
                $stmt_kurir->execute();
                $kurir = $stmt_kurir->fetch();
                
                $assigned_kurir_id = $kurir ? $kurir['user_id'] : $_SESSION['user_id'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO pengiriman (kode_pengiriman, pesanan_id, alamat_pengiriman, status, kurir_id) 
                    VALUES (?, ?, ?, 'menunggu_kurir', ?)
                ");
                $stmt->execute([$kode_pengiriman, $data['pesanan_id'], $alamat, $assigned_kurir_id]);
                
                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi($pdo, $assigned_kurir_id,
                        'Ada Tugas Pengiriman Baru',
                        'Pesanan ' . $data['kode_pesanan'] . ' telah dikonfirmasi dan siap untuk dikirim. Silakan cek menu tugas kurir Anda.',
                        '../kurir/tugas_pengiriman.php'
                    );
                }
            }
        }
        
        $_SESSION['success'] = "Pembayaran berhasil dikonfirmasi dan tugas pengiriman diteruskan ke kurir.";
        
    } elseif ($aksi == 'lunaskan_kredit') {
        // Tandai cicilan kredit sudah lunas sepenuhnya -> otomatis pindah ke Tab Lunas
        $stmt = $pdo->prepare("
            SELECT p.id as pesanan_id, p.kode_pesanan, p.pembeli_id, p.total_harga, p.booking_fee, pay.jumlah_bayar
            FROM pembayaran pay
            JOIN pesanan p ON pay.pesanan_id = p.id
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        if ($data) {
            $pdo->beginTransaction();
            try {
                // Ubah status pesanan menjadi 'selesai' (lunas)
                $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?")->execute([$data['pesanan_id']]);
                // Pastikan status pembayaran juga 'dikonfirmasi'
                $pdo->prepare("UPDATE pembayaran SET status = 'dikonfirmasi' WHERE id = ?")->execute([$id]);

                $pdo->commit();

                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi($pdo, $data['pembeli_id'],
                        'Cicilan Kredit Lunas',
                        'Selamat! Seluruh cicilan kredit untuk pesanan ' . $data['kode_pesanan'] . ' telah dinyatakan LUNAS.',
                        '../user/riwayat_pembayaran.php'
                    );
                }

                $_SESSION['success'] = "Kredit pesanan #" . $data['kode_pesanan'] . " berhasil dilunasi dan dipindahkan ke daftar Lunas.";
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }

    } elseif ($aksi == 'tolak') {
        $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'ditolak', catatan_admin = ? WHERE id = ?");
        $stmt->execute([$alasan, $id]);
        
        // Kembalikan status pesanan ke 'dikonfirmasi' agar pembeli dapat mengulang pembayaran DP/Pelunasan
        $stmt = $pdo->prepare("
            UPDATE pesanan p 
            JOIN pembayaran pay ON p.id = pay.pesanan_id 
            SET p.status = 'dikonfirmasi' 
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        
        $stmt = $pdo->prepare("
            SELECT u.user_id as pembeli_id, p.kode_pesanan
            FROM pembayaran pay
            JOIN pesanan p ON pay.pesanan_id = p.id
            JOIN users u ON p.pembeli_id = u.user_id
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if ($data && function_exists('kirimNotifikasi')) {
            kirimNotifikasi($pdo, $data['pembeli_id'],
                'Pembayaran Ditolak',
                'Pembayaran lanjutan untuk pesanan ' . $data['kode_pesanan'] . ' ditolak. Alasan: ' . $alasan . '. Silakan kirim ulang bukti pembayaran.',
                '../user/pesanan_saya.php'
            );
        }
        
        $_SESSION['success'] = "Pembayaran berhasil ditolak.";
    }
    
    header("Location: pembayaran_pembeli.php");
    exit();
}

// =========================================================================
// AMBIL PEMBAYARAN LANJUTAN (KECUALIKAN BOOKING FEE AWAL)
// =========================================================================
$sql = "
    SELECT 
        pay.*,
        p.kode_pesanan,
        p.total_harga as total_harga_pesanan,
        p.booking_fee,
        p.jenis_pembayaran,
        p.tenor,
        p.foto_ktp,
        p.status as status_pesanan,
        u.username as pembeli_nama,
        u.email as pembeli_email,
        u.no_telp as pembeli_telp,
        m.merek,
        m.model,
        m.tahun,
        pen.username as penjual_nama
    FROM pembayaran pay
    JOIN pesanan p ON pay.pesanan_id = p.id
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users pen ON m.penjual_id = pen.user_id
    WHERE pay.id > (
        SELECT MIN(p_awal.id) 
        FROM pembayaran p_awal 
        WHERE p_awal.pesanan_id = pay.pesanan_id
    )
    ORDER BY pay.tanggal_bayar DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$semua_pembayaran = $stmt->fetchAll();

// PISAHKAN DATA:
// 1. KREDIT BERJALAN: jenis_pembayaran == 'kredit' DAN status_pesanan != 'selesai' (masih ada sisa cicilan)
$pembayaran_kredit = array_values(array_filter($semua_pembayaran, function($p) {
    return ($p['jenis_pembayaran'] === 'kredit' && $p['status_pesanan'] !== 'selesai');
}));

// 2. LUNAS: jenis_pembayaran == 'lunas' ATAU kredit yang sudah lunas (status_pesanan == 'selesai')
$pembayaran_lunas = array_values(array_filter($semua_pembayaran, function($p) {
    return ($p['jenis_pembayaran'] !== 'kredit' || $p['status_pesanan'] === 'selesai');
}));

// Hitung statistik
$count_menunggu = count(array_filter($semua_pembayaran, function($p) { return $p['status'] == 'menunggu'; }));
$count_kredit_aktif = count($pembayaran_kredit);
$count_lunas_total = count($pembayaran_lunas);

$title = "Verifikasi Pembayaran";
require_once 'header.php';
?>

<style>
    /* PANEL & TABEL TEMA EXPT DARK */
    .panel-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        padding: 20px;
    }

    .stat-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .stat-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 12px;
        padding: 14px 18px;
    }

    .stat-box .num {
        font-size: 22px;
        font-weight: 700;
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
        gap: 8px;
    }

    .nav-tabs-clean .nav-link {
        color: var(--ex-text-muted, #7c8296);
        border: none;
        border-bottom: 2px solid transparent;
        padding: 10px 18px;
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
    .st-menunggu { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-dikonfirmasi { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-kredit { background: rgba(139, 132, 248, 0.18); color: #a5b4fc; }
    .st-ditolak { background: rgba(239, 68, 68, 0.15); color: #f87171; }

    .method-tag {
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        background: var(--ex-bg-input, #1d202b);
        color: #cbd5e1;
        border: 1px solid var(--ex-border, #242736);
        display: inline-block;
    }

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
</style>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Verifikasi Pembayaran Pembeli</h5>
        <small style="color: var(--ex-text-muted);">Pemisahan antara transaksi cicilan kredit berjalan dengan pembayaran lunas</small>
    </div>
</div>

<!-- NOTIFIKASI ALERT -->
<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-dismissible fade show border-0 rounded-3 mb-4" style="background: rgba(34, 197, 94, 0.18); color: #4ade80;" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= $_SESSION['success'] ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<!-- RINGKASAN STATUS -->
<div class="stat-row">
    <div class="stat-box">
        <div class="num" style="color: #fbbf24;"><?= $count_menunggu ?></div>
        <div class="lbl">Menunggu Verifikasi</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: var(--ex-purple, #8b84f8);"><?= $count_kredit_aktif ?></div>
        <div class="lbl">Kredit Berjalan (Belum Lunas)</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #4ade80;"><?= $count_lunas_total ?></div>
        <div class="lbl">Pembayaran Lunas</div>
    </div>
</div>

<!-- NAVIGASI TAB: KREDIT VS LUNAS -->
<ul class="nav nav-tabs nav-tabs-clean mb-3">
    <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#tabKredit">
            <i class="bi bi-calendar-range me-1"></i> Pembayaran Kredit
            <span class="badge bg-primary bg-opacity-25 text-info ms-1"><?= $count_kredit_aktif ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabLunas">
            <i class="bi bi-patch-check-fill me-1"></i> Pembayaran Lunas
            <span class="badge bg-success bg-opacity-25 text-success ms-1"><?= $count_lunas_total ?></span>
        </a>
    </li>
</ul>

<div class="tab-content">
    <!-- =========================================================================
         TAB 1: PEMBAYARAN KREDIT (BELUM LUNAS / MASIH ADA SISA CICILAN)
         ========================================================================= -->
    <div class="tab-pane fade show active" id="tabKredit">
        <div class="panel-box">
            <?php if(count($pembayaran_kredit) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableKredit">
                    <thead>
                        <tr>
                            <th>Tgl Bayar</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit & Tenor</th>
                            <th class="text-end">DP 30% Dibayar</th>
                            <th class="text-end">Sisa Cicilan</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Dokumen</th>
                            <th class="text-center" width="180">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pembayaran_kredit as $p): 
                            $booking_fee = (float)($p['booking_fee'] ?? 500000);
                            $dp_bayar = (float)$p['jumlah_bayar'];
                            $harga_unit = (float)$p['total_harga_pesanan'];
                            // Sisa pokok cicilan = Harga Unit - DP 30% - Booking Fee
                            $sisa_cicilan = max(0, $harga_unit - $dp_bayar - $booking_fee);
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_bayar'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_bayar'])) ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong>
                                <div><span class="badge-pill-status st-kredit mt-1">Kredit &bull; Tenor <?= (int)$p['tenor'] ?> Bln</span></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary">Harga: Rp <?= number_format($harga_unit, 0, ',', '.') ?></small>
                            </td>
                            <td class="text-end fw-semibold text-info">Rp <?= number_format($dp_bayar, 0, ',', '.') ?></td>
                            <td class="text-end">
                                <div class="fw-bold text-warning">Rp <?= number_format($sisa_cicilan, 0, ',', '.') ?></div>
                                <small class="text-secondary" style="font-size: 10.5px;">Belum lunas</small>
                            </td>
                            <td class="text-center">
                                <?php if($p['status'] == 'menunggu'): ?>
                                    <span class="badge-pill-status st-menunggu">Menunggu Verifikasi DP</span>
                                <?php elseif($p['status'] == 'dikonfirmasi'): ?>
                                    <span class="badge-pill-status st-kredit">Cicilan Berjalan</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-ditolak">Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if(!empty($p['bukti_transfer'])): 
                                    $file_bukti = ltrim($p['bukti_transfer'], '/');
                                    $bukti_url = file_exists('../uploads/bukti_transfer/' . $file_bukti) ? '../uploads/bukti_transfer/' . $file_bukti : '../uploads/' . $file_bukti;
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-info px-2" onclick="viewBukti('<?= htmlspecialchars($bukti_url, ENT_QUOTES, 'UTF-8') ?>', 'Bukti Transfer DP 30%')" title="Bukti DP">
                                        <i class="bi bi-receipt"></i> DP
                                    </button>
                                <?php endif; ?>

                                <?php if(!empty($p['foto_ktp'])): 
                                    $file_ktp = ltrim($p['foto_ktp'], '/');
                                    $ktp_url = '../uploads/' . $file_ktp;
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-warning px-2" onclick="viewBukti('<?= htmlspecialchars($ktp_url, ENT_QUOTES, 'UTF-8') ?>', 'Dokumen e-KTP Pemohon')" title="Lihat KTP">
                                        <i class="bi bi-person-vcard"></i> KTP
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if($p['status'] == 'menunggu'): ?>
                                    <button class="btn btn-sm btn-outline-success px-2" onclick="konfirmasi(<?= $p['id'] ?>)" title="Konfirmasi DP 30%">
                                        <i class="bi bi-check-lg"></i> Setuju DP
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger px-2" onclick="showTolakModal(<?= $p['id'] ?>)" title="Tolak Pembayaran">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                <?php elseif($p['status'] == 'dikonfirmasi'): ?>
                                    <button class="btn btn-sm btn-outline-success px-2" onclick="lunaskanKredit(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pesanan'], ENT_QUOTES) ?>')" title="Tandai Cicilan Sudah Lunas">
                                        <i class="bi bi-patch-check"></i> Tandai Lunas
                                    </button>
                                    <a href="detail_pesanan.php?kode=<?= urlencode($p['kode_pesanan']) ?>" class="btn btn-sm btn-outline-light border-secondary px-2" title="Detail">
                                        <i class="bi bi-eye"></i>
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
                <i class="bi bi-calendar-check fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Tidak ada transaksi kredit yang sedang berjalan</p>
                <small>Kredit yang sudah dilunasi otomatis berpindah ke tab Pembayaran Lunas.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- =========================================================================
         TAB 2: PEMBAYARAN LUNAS (PELUNASAN PENUH & KREDIT YANG SUDAH LUNAS)
         ========================================================================= -->
    <div class="tab-pane fade" id="tabLunas">
        <div class="panel-box">
            <?php if(count($pembayaran_lunas) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableLunas">
                    <thead>
                        <tr>
                            <th>Tgl Bayar</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th class="text-end">Total Harga Unit</th>
                            <th class="text-center">Skema / Metode</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Bukti</th>
                            <th class="text-center" width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pembayaran_lunas as $p): ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_bayar'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_bayar'])) ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong>
                                <?php if($p['jenis_pembayaran'] === 'kredit'): ?>
                                    <div><span class="badge bg-info bg-opacity-10 text-info" style="font-size: 10px;">Eks Kredit (Lunas)</span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary"><?= $p['tahun'] ?></small>
                            </td>
                            <td class="text-end fw-semibold text-white">Rp <?= number_format($p['total_harga_pesanan'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="method-tag"><?= strtoupper(htmlspecialchars($p['metode_pembayaran'])) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if($p['status'] == 'menunggu'): ?>
                                    <span class="badge-pill-status st-menunggu">Menunggu</span>
                                <?php elseif($p['status'] == 'dikonfirmasi' || $p['status'] == 'diterima'): ?>
                                    <span class="badge-pill-status st-dikonfirmasi">Lunas & Terkonfirmasi</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-ditolak">Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php 
                                $metode_low = strtolower($p['metode_pembayaran'] ?? '');
                                if($metode_low == 'tunai' || $metode_low == 'cash' || strpos($metode_low, 'tunai') !== false): 
                                ?>
                                    <span class="text-secondary small">Tunai</span>
                                <?php elseif(!empty($p['bukti_transfer'])): 
                                    $file_bukti = ltrim($p['bukti_transfer'], '/');
                                    $bukti_url = file_exists('../uploads/bukti_transfer/' . $file_bukti) ? '../uploads/bukti_transfer/' . $file_bukti : '../uploads/' . $file_bukti;
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-info px-2" onclick="viewBukti('<?= htmlspecialchars($bukti_url, ENT_QUOTES, 'UTF-8') ?>', 'Bukti Pembayaran Lunas')">
                                        <i class="bi bi-image me-1"></i> Bukti
                                    </button>
                                <?php else: ?>
                                    <span class="text-secondary small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if($p['status'] == 'menunggu'): ?>
                                    <button class="btn btn-sm btn-outline-success px-2" onclick="konfirmasi(<?= $p['id'] ?>)" title="Konfirmasi Pembayaran">
                                        <i class="bi bi-check-lg"></i> Setuju
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger px-2" onclick="showTolakModal(<?= $p['id'] ?>)" title="Tolak Pembayaran">
                                        <i class="bi bi-x-lg"></i> Tolak
                                    </button>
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
                <i class="bi bi-patch-check fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Belum ada data pembayaran lunas</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW BUKTI TRANSFER / KTP -->
<div class="modal fade" id="buktiModal" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white" id="buktiModalTitle">Bukti Dokumen</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="buktiImage" src="" alt="Preview Dokumen" style="max-width: 100%; max-height: 420px; border-radius: 8px; border: 1px solid var(--ex-border);">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="downloadBukti" class="btn-ex-purple btn-sm px-3 text-decoration-none" download>Download File</a>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TOLAK PEMBAYARAN -->
<div class="modal fade" id="tolakModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tolak Pembayaran</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="tolakId">
                    <input type="hidden" name="aksi" value="tolak">
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control input-dark" rows="3" required placeholder="Tuliskan alasan penolakan pembayaran..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4">Tolak Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    if ($('#tableKredit').length) {
        $('#tableKredit').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            order: [[0, 'desc']]
        });
    }
    if ($('#tableLunas').length) {
        $('#tableLunas').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            order: [[0, 'desc']]
        });
    }
});

function viewBukti(url, titleText) {
    document.getElementById('buktiModalTitle').innerText = titleText || 'Bukti Dokumen';
    document.getElementById('buktiImage').src = url;
    document.getElementById('downloadBukti').href = url;
    new bootstrap.Modal(document.getElementById('buktiModal')).show();
}

function konfirmasi(id) {
    Swal.fire({
        title: 'Konfirmasi Pembayaran?',
        text: "Status pembayaran akan diverifikasi dan pengiriman diteruskan ke kurir.",
        icon: 'question',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Konfirmasi',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            submitAksiForm(id, 'konfirmasi');
        }
    });
}

function lunaskanKredit(id, kode) {
    Swal.fire({
        title: 'Tandai Kredit #' + kode + ' Lunas?',
        text: "Data ini akan otomatis dipindahkan dari daftar Kredit ke daftar Pembayaran Lunas.",
        icon: 'question',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Sudah Lunas',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            submitAksiForm(id, 'lunaskan_kredit');
        }
    });
}

function submitAksiForm(id, aksi) {
    let form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    let inputId = document.createElement('input');
    inputId.name = 'id';
    inputId.value = id;
    let inputAksi = document.createElement('input');
    inputAksi.name = 'aksi';
    inputAksi.value = aksi;
    form.appendChild(inputId);
    form.appendChild(inputAksi);
    document.body.appendChild(form);
    form.submit();
}

function showTolakModal(id) {
    document.getElementById('tolakId').value = id;
    new bootstrap.Modal(document.getElementById('tolakModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>