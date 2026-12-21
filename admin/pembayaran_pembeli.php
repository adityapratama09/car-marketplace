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

// Pastikan kolom stnk_ready & tgl_stnk_ready ada di tabel pesanan
try {
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS stnk_ready TINYINT(1) DEFAULT 0");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS tgl_stnk_ready DATETIME NULL");
} catch (Exception $e) {}

// =========================================================================
// PROSES KONFIRMASI (DP 30% / PELUNASAN), TANDAI STNK SIAP & TOLAK
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi'])) {
    $id     = (int)($_POST['id'] ?? 0);
    $aksi   = $_POST['aksi'];
    $alasan = trim($_POST['alasan'] ?? '');
    
    if ($aksi == 'konfirmasi') {
        $stmt = $pdo->prepare("
            SELECT p.*, pay.jumlah_bayar, pay.pesanan_id, u.user_id as pembeli_id, 
                   p.total_harga, p.booking_fee
            FROM pembayaran pay
            JOIN pesanan p ON pay.pesanan_id = p.id
            JOIN users u ON p.pembeli_id = u.user_id
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if ($data) {
            // 1. Update status pembayaran ini menjadi dikonfirmasi
            $pdo->prepare("UPDATE pembayaran SET status = 'dikonfirmasi' WHERE id = ?")->execute([$id]);

            // 2. Hitung total yang sudah dikonfirmasi untuk pesanan ini
            $stmtTotalPaid = $pdo->prepare("
                SELECT COALESCE(SUM(jumlah_bayar), 0) 
                FROM pembayaran 
                WHERE pesanan_id = ? AND LOWER(status) IN ('dikonfirmasi', 'diterima', 'lunas')
            ");
            $stmtTotalPaid->execute([$data['pesanan_id']]);
            $total_terbayar = (float)$stmtTotalPaid->fetchColumn();
            $harga_unit     = (float)$data['total_harga'];

            $is_lunas = ($total_terbayar >= $harga_unit);

            if (!$is_lunas) {
                // ========== TAHAP 1: DP 30% DIKONFIRMASI ==========
                $pdo->prepare("UPDATE pesanan SET status = 'diproses' WHERE id = ?")
                    ->execute([$data['pesanan_id']]);
                $pdo->prepare("UPDATE mobil SET status = 'terjual' WHERE id = ?")
                    ->execute([$data['mobil_id']]);

                $tgl_est_stnk = date('d/m/Y', strtotime('+14 days'));
                $tgl_est_bpkb = date('d/m/Y', strtotime('+2 months'));
                $sisa_pelunasan = max(0, $harga_unit - $total_terbayar);

                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi($pdo, $data['pembeli_id'],
                        'DP 30% Dikonfirmasi — Silakan Lakukan Pelunasan',
                        'DP 30% untuk pesanan ' . $data['kode_pesanan'] . ' telah dikonfirmasi admin! STNK sedang diurus (estimasi selesai ' . $tgl_est_stnk . ', BPKB estimasi ' . $tgl_est_bpkb . '). Silakan lakukan pelunasan sisa Rp ' . number_format($sisa_pelunasan, 0, ',', '.') . ' sekarang.',
                        '../user/riwayat_pembayaran.php'
                    );
                }

                $_SESSION['success'] = "DP 30% berhasil dikonfirmasi. Notifikasi pelunasan otomatis dikirim ke pembeli & pesanan masuk tahap pengurusan STNK (2 minggu).";
                header("Location: pembayaran_pembeli.php?tab=menunggu_lunas");
                exit();

            } else {
                // ========== TAHAP 2: PELUNASAN DIKONFIRMASI ==========
                $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?")
                    ->execute([$data['pesanan_id']]);
                $pdo->prepare("UPDATE mobil SET status = 'terjual' WHERE id = ?")
                    ->execute([$data['mobil_id']]);

                if (function_exists('kirimNotifikasi')) {
                    kirimNotifikasi($pdo, $data['pembeli_id'],
                        'Pembayaran Lunas Dikonfirmasi',
                        'Unit anda telah dinyatakan lunas. Silahkan melakukan keputusan apakah unit anda ingin di antar atau tidak di menu Pengiriman.',
                        '../user/pengiriman.php'
                    );
                }

                $_SESSION['success'] = "Pelunasan berhasil dikonfirmasi! Notifikasi penentuan pengiriman telah dikirim ke pembeli.";
                header("Location: pembayaran_pembeli.php?tab=riwayat");
                exit();
            }
        }

    } elseif ($aksi == 'tandai_stnk_siap') {
        $pesanan_id = (int)($_POST['pesanan_id'] ?? 0);
        $stmtPsn = $pdo->prepare("
            SELECT p.*, u.user_id as pembeli_id
            FROM pesanan p
            JOIN users u ON p.pembeli_id = u.user_id
            WHERE p.id = ?
        ");
        $stmtPsn->execute([$pesanan_id]);
        $psn = $stmtPsn->fetch();

        if ($psn) {
            $pdo->prepare("UPDATE pesanan SET stnk_ready = 1, tgl_stnk_ready = NOW() WHERE id = ?")->execute([$pesanan_id]);

            if (function_exists('kirimNotifikasi')) {
                kirimNotifikasi($pdo, $psn['pembeli_id'],
                    'STNK Sudah Siap!',
                    'STNK untuk pesanan ' . $psn['kode_pesanan'] . ' sudah selesai & siap! Silakan cek menu Pengiriman untuk memastikan pilihan pengambilan unit Anda.',
                    '../user/pengiriman.php'
                );
            }

            $_SESSION['success'] = "STNK pesanan #" . $psn['kode_pesanan'] . " ditandai SIAP!";
        }
        header("Location: pembayaran_pembeli.php?tab=riwayat");
        exit();

    } elseif ($aksi == 'ingatkan_pelunasan') {
        $pesanan_id     = (int)$_POST['pesanan_id'];
        $sisa_pelunasan = (float)($_POST['sisa_pelunasan'] ?? 0);

        $stmt = $pdo->prepare("SELECT kode_pesanan, pembeli_id FROM pesanan WHERE id = ?");
        $stmt->execute([$pesanan_id]);
        $psn = $stmt->fetch();

        if ($psn && function_exists('kirimNotifikasi')) {
            kirimNotifikasi($pdo, $psn['pembeli_id'],
                'Pengingat Pelunasan Pembelian Mobil',
                'Halo, sisa pelunasan untuk pesanan ' . $psn['kode_pesanan'] . ' sebesar Rp ' . number_format($sisa_pelunasan, 0, ',', '.') . ' dapat segera diselesaikan agar unit mobil bisa langsung diproses pengirimannya.',
                '../user/riwayat_pembayaran.php'
            );
        }
        $_SESSION['success'] = "Pengingat pelunasan untuk pesanan #" . ($psn['kode_pesanan'] ?? '') . " berhasil dikirim ke pembeli.";
        header("Location: pembayaran_pembeli.php?tab=menunggu_lunas");
        exit();

    } elseif ($aksi == 'tolak') {
        $cols_pay = $pdo->query("SHOW COLUMNS FROM pembayaran")->fetchAll(PDO::FETCH_COLUMN);
        $col_catatan = null;
        foreach (['catatan_admin', 'catatan', 'alasan_tolak', 'keterangan'] as $c) {
            if (in_array($c, $cols_pay)) {
                $col_catatan = $c;
                break;
            }
        }

        if ($col_catatan) {
            $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'ditolak', `{$col_catatan}` = ? WHERE id = ?");
            $stmt->execute([$alasan, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE pembayaran SET status = 'ditolak' WHERE id = ?");
            $stmt->execute([$id]);
        }
        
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
                'Pembayaran untuk pesanan ' . $data['kode_pesanan'] . ' ditolak. Alasan: ' . $alasan . '. Silakan kirim ulang bukti pembayaran.',
                '../user/riwayat_pembayaran.php'
            );
        }
        
        $_SESSION['success'] = "Pembayaran berhasil ditolak.";
        header("Location: pembayaran_pembeli.php?tab=riwayat");
        exit();
    }
    
    header("Location: pembayaran_pembeli.php");
    exit();
}

// =========================================================================
// AMBIL PEMBAYARAN LANJUTAN (DP 30% & PELUNASAN SETELAH BOOKING DIKONFIRMASI)
// =========================================================================
$sql = "
    SELECT 
        pay.*,
        p.kode_pesanan,
        p.total_harga as total_harga_pesanan,
        p.booking_fee,
        p.foto_ktp,
        p.status as status_pesanan,
        p.stnk_ready,
        p.tgl_stnk_ready,
        u.username as pembeli_nama,
        u.email as pembeli_email,
        u.no_telp as pembeli_telp,
        m.merek,
        m.model,
        m.tahun,
        pen.username as penjual_nama,
        (SELECT COALESCE(SUM(p2.jumlah_bayar), 0) FROM pembayaran p2 WHERE p2.pesanan_id = p.id AND LOWER(p2.status) IN ('dikonfirmasi', 'diterima', 'lunas')) as total_sudah_dibayar,
        (SELECT MIN(p_dp.tanggal_bayar) FROM pembayaran p_dp WHERE p_dp.pesanan_id = p.id AND LOWER(p_dp.status) IN ('dikonfirmasi', 'diterima', 'lunas') AND p_dp.id > (SELECT MIN(p_a.id) FROM pembayaran p_a WHERE p_a.pesanan_id = p.id)) as tgl_dp_acc
    FROM pembayaran pay
    JOIN pesanan p ON pay.pesanan_id = p.id
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users pen ON m.penjual_id = pen.user_id
    WHERE LOWER(TRIM(COALESCE(p.status, ''))) NOT IN ('menunggu_pembayaran', 'menunggu_konfirmasi', 'pending', 'booking', 'batal', 'ditolak', 'hangus')
      AND pay.id > (
          SELECT MIN(p_awal.id) 
          FROM pembayaran p_awal 
          WHERE p_awal.pesanan_id = pay.pesanan_id
      )
    ORDER BY pay.tanggal_bayar DESC, pay.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$semua_pembayaran = $stmt->fetchAll();

// Booking yang sudah di-ACC admin tapi pembeli BELUM kirim DP 30%
$sql_menunggu_dp = "
    SELECT 
        p.id as pesanan_id,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga as total_harga_pesanan,
        p.booking_fee,
        p.status as status_pesanan,
        u.username as pembeli_nama,
        u.email as pembeli_email,
        m.merek,
        m.model,
        m.tahun,
        (SELECT COALESCE(SUM(p2.jumlah_bayar), 0) FROM pembayaran p2 WHERE p2.pesanan_id = p.id AND LOWER(p2.status) IN ('dikonfirmasi', 'diterima', 'lunas')) as total_sudah_dibayar
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    WHERE LOWER(TRIM(COALESCE(p.status, ''))) = 'dikonfirmasi'
      AND (SELECT COUNT(*) FROM pembayaran p3 WHERE p3.pesanan_id = p.id) <= 1
    ORDER BY p.tanggal_pesanan DESC
";
$menunggu_dp = $pdo->query($sql_menunggu_dp)->fetchAll();

// 1. TAB ANTREAN PEMBAYARAN
$pembayaran_antrean = array_values(array_filter($semua_pembayaran, function($p) {
    $st = strtolower(trim($p['status'] ?? ''));
    return in_array($st, ['menunggu', 'pending', '']);
}));

// 2. TAB MENUNGGU PELUNASAN
$menunggu_pelunasan = array_values(array_filter($semua_pembayaran, function($p) {
    $st = strtolower(trim($p['status'] ?? ''));
    $is_confirmed = in_array($st, ['dikonfirmasi', 'diterima', 'lunas']);
    $sisa = max(0, (float)$p['total_harga_pesanan'] - (float)$p['total_sudah_dibayar']);
    return ($is_confirmed && $sisa > 0 && strtolower(trim($p['status_pesanan'] ?? '')) !== 'selesai');
}));

// 3. TAB RIWAYAT PEMBAYARAN
$riwayat_pembayaran = array_values(array_filter($semua_pembayaran, function($p) {
    $st = strtolower(trim($p['status'] ?? ''));
    if ($st === 'ditolak') return true;
    $is_confirmed = in_array($st, ['dikonfirmasi', 'diterima', 'lunas']);
    $sisa = max(0, (float)$p['total_harga_pesanan'] - (float)$p['total_sudah_dibayar']);
    return ($is_confirmed && ($sisa <= 0 || strtolower(trim($p['status_pesanan'] ?? '')) === 'selesai'));
}));

$count_menunggu       = count($pembayaran_antrean);
$count_menunggu_dp    = count($menunggu_dp);
$count_menunggu_lunas = count($menunggu_pelunasan);
$count_riwayat        = count($riwayat_pembayaran);

$active_tab = $_GET['tab'] ?? 'antrean';
if (!in_array($active_tab, ['antrean', 'menunggu_lunas', 'riwayat'])) {
    $active_tab = 'antrean';
}

$title = "Verifikasi Pembayaran";
require_once 'header.php';
?>

<style>
    .panel-box { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); border-radius: 14px; padding: 20px; }
    .stat-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .stat-box { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); border-radius: 12px; padding: 14px 18px; }
    .stat-box .num { font-size: 22px; font-weight: 700; line-height: 1.2; }
    .stat-box .lbl { font-size: 12px; color: var(--ex-text-muted, #7c8296); margin-top: 4px; }
    .nav-tabs-clean { border-bottom: 1px solid var(--ex-border, #242736); gap: 8px; }
    .nav-tabs-clean .nav-link { color: var(--ex-text-muted, #7c8296); border: none; border-bottom: 2px solid transparent; padding: 10px 18px; font-size: 13.5px; font-weight: 600; background: transparent; display: inline-flex; align-items: center; gap: 6px; }
    .nav-tabs-clean .nav-link:hover { color: #ffffff; }
    .nav-tabs-clean .nav-link.active { color: var(--ex-purple, #8b84f8); border-bottom-color: var(--ex-purple, #8b84f8); background: transparent; }
    .table-clean th { color: var(--ex-text-muted, #7c8296) !important; font-size: 11.5px; text-transform: uppercase; font-weight: 600; border-bottom: 1px solid var(--ex-border, #242736) !important; padding: 12px 10px; }
    .table-clean td { color: #e2e8f0 !important; border-bottom: 1px solid var(--ex-border, #242736) !important; padding: 12px 10px; vertical-align: middle; font-size: 13.5px; }
    .badge-pill-status { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-block; }
    .st-menunggu { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-dikonfirmasi { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-dp { background: rgba(139, 132, 248, 0.18); color: #a5b4fc; }
    .st-ditolak { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    .method-tag { padding: 3px 9px; border-radius: 6px; font-size: 11px; font-weight: 600; background: var(--ex-bg-input, #1d202b); color: #cbd5e1; border: 1px solid var(--ex-border, #242736); display: inline-block; }
    .modal-dark { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); color: #f8fafc; border-radius: 14px; }
    .modal-dark .modal-header { border-bottom: 1px solid var(--ex-border, #242736); padding: 16px 20px; }
    .modal-dark .modal-footer { border-top: 1px solid var(--ex-border, #242736); padding: 14px 20px; }
    .input-dark { background-color: var(--ex-bg-input, #1d202b) !important; border: 1px solid var(--ex-border, #242736) !important; color: #f8fafc !important; border-radius: 8px; padding: 9px 12px; font-size: 13.5px; }
</style>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Verifikasi Pembayaran Pembeli</h5>
        <small style="color: var(--ex-text-muted);">Alur: Booking (Rp500rb) &rarr; DP 30% + KTP &rarr; Pengurusan STNK (2 minggu) &rarr; Pelunasan &rarr; Pembeli Pilih Pengiriman</small>
    </div>
</div>

<!-- NOTIFIKASI ALERT -->
<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-dismissible fade show border-0 rounded-3 mb-4" style="background: rgba(34, 197, 94, 0.18); color: #4ade80;" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<!-- RINGKASAN STATUS -->
<div class="stat-row">
    <div class="stat-box">
        <div class="num" style="color: #fbbf24;"><?= $count_menunggu + $count_menunggu_dp ?></div>
        <div class="lbl">Antrean Pembayaran &amp; Menunggu DP</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: var(--ex-purple, #8b84f8);"><?= $count_menunggu_lunas ?></div>
        <div class="lbl">DP Lunas &bull; Menunggu Pelunasan</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #4ade80;"><?= $count_riwayat ?></div>
        <div class="lbl">Riwayat Pembayaran (Lunas / Selesai)</div>
    </div>
</div>

<!-- NAVIGASI 3 TAB -->
<ul class="nav nav-tabs nav-tabs-clean mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'antrean' ? 'active' : '' ?>" data-bs-toggle="tab" href="#tabAntrean">
            <i class="bi bi-hourglass-split"></i> Pembayaran
            <?php if($count_menunggu > 0): ?>
                <span class="badge rounded-pill bg-danger text-white ms-1"><?= $count_menunggu ?></span>
            <?php else: ?>
                <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1"><?= $count_menunggu_dp ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'menunggu_lunas' ? 'active' : '' ?>" data-bs-toggle="tab" href="#tabMenungguLunas">
            <i class="bi bi-file-earmark-check"></i> Menunggu Pelunasan
            <span class="badge bg-primary bg-opacity-25 text-info ms-1"><?= $count_menunggu_lunas ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $active_tab === 'riwayat' ? 'active' : '' ?>" data-bs-toggle="tab" href="#tabRiwayat">
            <i class="bi bi-patch-check-fill"></i> Riwayat Pembayaran
            <span class="badge bg-success bg-opacity-25 text-success ms-1"><?= $count_riwayat ?></span>
        </a>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: ANTREAN KONFIRMASI -->
    <div class="tab-pane fade <?= $active_tab === 'antrean' ? 'show active' : '' ?>" id="tabAntrean">
        <div class="panel-box">
            <?php if(count($pembayaran_antrean) > 0 || count($menunggu_dp) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableAntrean">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th>Tahap</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-center">Dokumen</th>
                            <th class="text-center" width="190">Konfirmasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pembayaran_antrean as $p): 
                            $harga_unit   = (float)$p['total_harga_pesanan'];
                            $sudah_bayar  = (float)$p['total_sudah_dibayar'];
                            $nominal_ini  = (float)$p['jumlah_bayar'];
                            $akan_lunas   = (($sudah_bayar + $nominal_ini) >= $harga_unit);
                            $tahap_label  = $akan_lunas ? 'PELUNASAN' : 'DP 30%';
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_bayar'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_bayar'])) ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong>
                                <div><span class="badge-pill-status st-menunggu mt-1">Perlu Dicek Admin</span></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary">Harga Unit: Rp <?= number_format($harga_unit, 0, ',', '.') ?></small>
                            </td>
                            <td>
                                <span class="badge-pill-status <?= $akan_lunas ? 'st-dikonfirmasi' : 'st-dp' ?>"><?= $tahap_label ?></span>
                                <div class="mt-1"><span class="method-tag"><?= strtoupper(htmlspecialchars($p['metode_pembayaran'])) ?></span></div>
                            </td>
                            <td class="text-end fw-bold text-warning">Rp <?= number_format($nominal_ini, 0, ',', '.') ?></td>
                            <td class="text-center text-nowrap">
                                <?php 
                                $metode_low = strtolower($p['metode_pembayaran'] ?? '');
                                if($metode_low == 'tunai' || $metode_low == 'cash' || strpos($metode_low, 'tunai') !== false): 
                                ?>
                                    <span class="text-secondary small">Tunai</span>
                                <?php elseif(!empty($p['bukti_transfer'])): 
                                    $file_bukti = ltrim($p['bukti_transfer'], '/');
                                    $bukti_url = file_exists('../uploads/bukti_transfer/' . $file_bukti) ? '../uploads/bukti_transfer/' . $file_bukti : '../uploads/' . $file_bukti;
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-info px-2" onclick="viewBukti('<?= htmlspecialchars($bukti_url, ENT_QUOTES, 'UTF-8') ?>', 'Bukti Transfer Pembeli')">
                                        <i class="bi bi-receipt"></i> Bukti
                                    </button>
                                <?php else: ?>
                                    <span class="text-secondary small">-</span>
                                <?php endif; ?>

                                <?php if(!empty($p['foto_ktp'])): 
                                    $file_ktp = ltrim($p['foto_ktp'], '/');
                                    $ktp_url = '../uploads/' . $file_ktp;
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-warning px-2" onclick="viewBukti('<?= htmlspecialchars($ktp_url, ENT_QUOTES, 'UTF-8') ?>', 'Dokumen e-KTP Pembeli')">
                                        <i class="bi bi-person-vcard"></i> KTP
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-success fw-semibold px-2" onclick="konfirmasi(<?= $p['id'] ?>, '<?= $tahap_label ?>')">
                                    <i class="bi bi-check-lg"></i> Setuju
                                </button>
                                <button class="btn btn-sm btn-outline-danger px-2" onclick="showTolakModal(<?= $p['id'] ?>)">
                                    <i class="bi bi-x-lg"></i> Tolak
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php foreach($menunggu_dp as $d): 
                            $harga_unit = (float)$d['total_harga_pesanan'];
                            $dp_30      = round($harga_unit * 0.30);
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($d['tanggal_pesanan'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($d['tanggal_pesanan'])) ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($d['kode_pesanan']) ?></strong>
                                <div><span class="badge-pill-status st-dp mt-1">Menunggu Bayar DP</span></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($d['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($d['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($d['merek'] . ' ' . $d['model']) ?></div>
                                <small class="text-secondary">Harga Unit: Rp <?= number_format($harga_unit, 0, ',', '.') ?></small>
                            </td>
                            <td>
                                <span class="badge-pill-status st-dp">DP 30%</span>
                            </td>
                            <td class="text-end fw-bold text-info">Rp <?= number_format($dp_30, 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="text-secondary small">Belum upload</span>
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="text-secondary small">Menunggu pembeli</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-check2-all fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Tidak ada antrean pembayaran yang menunggu konfirmasi</p>
                <small>Booking yang sudah di-ACC maupun pembayaran DP 30% / Pelunasan yang masuk akan muncul di sini.</small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 2: MENUNGGU PELUNASAN -->
    <div class="tab-pane fade <?= $active_tab === 'menunggu_lunas' ? 'show active' : '' ?>" id="tabMenungguLunas">
        <div class="panel-box">
            <?php if(count($menunggu_pelunasan) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableMenungguLunas">
                    <thead>
                        <tr>
                            <th>Tgl DP</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th class="text-end">Sudah Dibayar</th>
                            <th class="text-end">Sisa Pelunasan</th>
                            <th class="text-center">Estimasi Dokumen</th>
                            <th class="text-center" width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($menunggu_pelunasan as $p): 
                            $harga_unit    = (float)$p['total_harga_pesanan'];
                            $sudah_dibayar = (float)$p['total_sudah_dibayar'];
                            $sisa_lunas    = max(0, $harga_unit - $sudah_dibayar);
                            $est_stnk      = date('d/m/Y', strtotime($p['tanggal_bayar'] . ' +14 days'));
                            $est_bpkb      = date('d/m/Y', strtotime($p['tanggal_bayar'] . ' +2 months'));
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_bayar'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_bayar'])) ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong>
                                <div><span class="badge-pill-status st-dp mt-1">DP 30% Diterima</span></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary">Total: Rp <?= number_format($harga_unit, 0, ',', '.') ?></small>
                            </td>
                            <td class="text-end fw-semibold text-info">Rp <?= number_format($sudah_dibayar, 0, ',', '.') ?></td>
                            <td class="text-end fw-bold text-warning">Rp <?= number_format($sisa_lunas, 0, ',', '.') ?></td>
                            <td class="text-center">
                                <div class="small text-white">STNK: <strong><?= $est_stnk ?></strong></div>
                                <small class="text-secondary">BPKB: <?= $est_bpkb ?></small>
                            </td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-outline-warning px-2" onclick="ingatkanPelunasan(<?= $p['pesanan_id'] ?>, '<?= htmlspecialchars($p['kode_pesanan'], ENT_QUOTES) ?>', <?= $sisa_lunas ?>)" title="Kirim Pengingat Pelunasan">
                                    <i class="bi bi-bell-fill"></i> Ingatkan
                                </button>
                                <a href="detail_pesanan.php?kode=<?= urlencode($p['kode_pesanan']) ?>" class="btn btn-sm btn-outline-light border-secondary px-2" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-file-earmark-check fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Tidak ada pesanan yang menunggu pelunasan</p>
                <small>Pesanan yang DP 30%-nya telah dikonfirmasi akan tampil di sini selama masa pengurusan STNK (2 minggu).</small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 3: RIWAYAT PEMBAYARAN -->
    <div class="tab-pane fade <?= $active_tab === 'riwayat' ? 'show active' : '' ?>" id="tabRiwayat">
        <div class="panel-box">
            <?php if(count($riwayat_pembayaran) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean" id="tableRiwayat">
                    <thead>
                        <tr>
                            <th>Tgl Bayar</th>
                            <th>Kode Pesanan</th>
                            <th>Pembeli</th>
                            <th>Unit Mobil</th>
                            <th class="text-end">Total Dibayar</th>
                            <th class="text-center">Metode</th>
                            <th class="text-center">Status &amp; STNK</th>
                            <th class="text-center">Bukti</th>
                            <th class="text-center" width="180">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($riwayat_pembayaran as $p): 
                            $st_bayar     = strtolower(trim($p['status'] ?? ''));
                            $is_ditolak   = ($st_bayar === 'ditolak');
                            $is_pelunasan = (stripos($p['metode_pembayaran'] ?? '', 'pelunasan') !== false);
                            $tgl_dp       = $p['tgl_dp_acc'] ?: $p['tanggal_bayar'];
                            $est_stnk     = date('d/m/Y', strtotime($tgl_dp . ' +14 days'));
                            $stnk_siap    = (!empty($p['stnk_ready'])) || (strtotime($tgl_dp . ' +14 days') <= time());
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="text-white small fw-semibold"><?= date('d/m/Y', strtotime($p['tanggal_bayar'])) ?></div>
                                <small class="text-secondary"><?= date('H:i', strtotime($p['tanggal_bayar'])) ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary"><?= $p['tahun'] ?></small>
                            </td>
                            <td class="text-end fw-semibold text-white">Rp <?= number_format($p['jumlah_bayar'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="method-tag"><?= strtoupper(htmlspecialchars($p['metode_pembayaran'])) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if($is_ditolak): ?>
                                    <span class="badge-pill-status st-ditolak">Ditolak</span>
                                <?php elseif(!$is_pelunasan): ?>
                                    <span class="badge-pill-status st-dp">DP 30% Diterima</span>
                                <?php elseif($stnk_siap): ?>
                                    <span class="badge-pill-status st-dikonfirmasi">Lunas &bull; STNK Siap</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-menunggu">Lunas &bull; Proses STNK</span>
                                    <div class="small text-secondary mt-1" style="font-size: 10.5px;">Est. 14 hr: <?= $est_stnk ?></div>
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
                                    <button type="button" class="btn btn-sm btn-outline-info px-2" onclick="viewBukti('<?= htmlspecialchars($bukti_url, ENT_QUOTES, 'UTF-8') ?>', 'Bukti Pembayaran')">
                                        <i class="bi bi-image me-1"></i> Bukti
                                    </button>
                                <?php else: ?>
                                    <span class="text-secondary small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if(!$is_ditolak && $is_pelunasan && !$stnk_siap): ?>
                                    <button type="button" class="btn btn-sm btn-success fw-semibold px-2 me-1" onclick="tandaiStnkSiap(<?= (int)$p['pesanan_id'] ?>, '<?= htmlspecialchars($p['kode_pesanan'], ENT_QUOTES) ?>')" title="Klik jika STNK sudah jadi sebelum 14 hari">
                                        <i class="bi bi-check2-circle"></i> STNK Siap
                                    </button>
                                <?php endif; ?>
                                <a href="detail_pesanan.php?kode=<?= urlencode($p['kode_pesanan']) ?>" class="btn btn-sm btn-outline-light border-secondary px-2">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary">
                <i class="bi bi-patch-check fs-1 d-block mb-2 opacity-75"></i>
                <p class="m-0 fw-semibold text-white">Belum ada riwayat pembayaran yang lunas</p>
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
    if ($('#tableAntrean').length) {
        $('#tableAntrean').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            order: []
        });
    }
    if ($('#tableMenungguLunas').length) {
        $('#tableMenungguLunas').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            order: []
        });
    }
    if ($('#tableRiwayat').length) {
        $('#tableRiwayat').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            order: []
        });
    }
});

function viewBukti(url, titleText) {
    document.getElementById('buktiModalTitle').innerText = titleText || 'Bukti Dokumen';
    document.getElementById('buktiImage').src = url;
    document.getElementById('downloadBukti').href = url;
    new bootstrap.Modal(document.getElementById('buktiModal')).show();
}

function konfirmasi(id, tahapLabel) {
    let pesan = (tahapLabel === 'PELUNASAN')
        ? "Pembayaran akan dinyatakan LUNAS dan notifikasi otomatis dikirim ke pembeli untuk memilih keputusan pengiriman (diantar / ambil di showroom)."
        : "DP 30% akan dikonfirmasi, notifikasi pelunasan langsung dikirim ke pembeli, dan berpindah ke tab Menunggu Pelunasan.";

    Swal.fire({
        title: 'Konfirmasi ' + tahapLabel + '?',
        text: pesan,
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
            submitAksiForm(id, 'konfirmasi', {});
        }
    });
}

function tandaiStnkSiap(pesananId, kode) {
    Swal.fire({
        title: 'Tandai STNK Siap #' + kode + '?',
        text: "Status STNK akan diubah menjadi Siap dan notifikasi akan dikirim ke pembeli.",
        icon: 'question',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, STNK Sudah Siap',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            submitAksiForm(0, 'tandai_stnk_siap', {
                pesanan_id: pesananId
            });
        }
    });
}

function ingatkanPelunasan(pesananId, kode, sisa) {
    Swal.fire({
        title: 'Ingatkan Pelunasan #' + kode + '?',
        text: "Sistem akan mengirim notifikasi pengingat pelunasan sebesar Rp " + Number(sisa).toLocaleString('id-ID') + " ke pembeli.",
        icon: 'info',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Kirim Pengingat',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            submitAksiForm(0, 'ingatkan_pelunasan', {
                pesanan_id: pesananId,
                sisa_pelunasan: sisa
            });
        }
    });
}

function submitAksiForm(id, aksi, extraFields) {
    let form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    let fields = Object.assign({ id: id, aksi: aksi }, extraFields || {});
    for (let key in fields) {
        let inp = document.createElement('input');
        inp.name = key;
        inp.value = fields[key];
        form.appendChild(inp);
    }
    document.body.appendChild(form);
    form.submit();
}

function showTolakModal(id) {
    document.getElementById('tolakId').value = id;
    new bootstrap.Modal(document.getElementById('tolakModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>