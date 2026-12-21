<?php
ob_start();
$title = 'Kelola Pengiriman';
require_once 'header.php';
require_once '../config/function_notifikasi.php';

try {
    $pdo->exec("ALTER TABLE pengiriman ADD COLUMN IF NOT EXISTS foto_bukti VARCHAR(255) NULL");
    $pdo->exec("ALTER TABLE pengiriman MODIFY COLUMN status VARCHAR(30) DEFAULT 'menunggu_kurir'");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS stnk_ready TINYINT(1) DEFAULT 0");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS tgl_stnk_ready DATETIME NULL");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS metode_pengiriman VARCHAR(30) NULL");
} catch (Exception $e) {}

// ========== FUNGSI HELPER: CEK SYARAT LUNAS, STNK JADI & KEPUTUSAN PEMBELI ==========
function cekSyaratKirim($pdo, $pesanan_id) {
    $stmt = $pdo->prepare("SELECT status, total_harga, stnk_ready, metode_pengiriman FROM pesanan WHERE id = ?");
    $stmt->execute([$pesanan_id]);
    $psn = $stmt->fetch();
    if (!$psn || strtolower(trim($psn['status'])) !== 'selesai') {
        return ['ok' => false, 'pesan' => 'Pesanan belum LUNAS. Pengiriman hanya bisa dilakukan setelah pembeli melunasi pembayaran!'];
    }

    // 1. Cek STNK jadi (manual / 14 hari setelah DP)
    $stnk_ok = !empty($psn['stnk_ready']);
    if (!$stnk_ok) {
        $stmtTglDp = $pdo->prepare("
            SELECT MIN(tanggal_bayar) FROM pembayaran 
            WHERE pesanan_id = ? 
              AND id > (SELECT MIN(p_awal.id) FROM pembayaran p_awal WHERE p_awal.pesanan_id = ?)
              AND LOWER(status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas')
        ");
        $stmtTglDp->execute([$pesanan_id, $pesanan_id]);
        $tgl_dp = $stmtTglDp->fetchColumn();

        if (!$tgl_dp || strtotime($tgl_dp . ' +14 days') > time()) {
            $tgl_jadi = $tgl_dp ? date('d/m/Y', strtotime($tgl_dp . ' +14 days')) : '14 hari setelah DP';
            return ['ok' => false, 'pesan' => 'STNK belum jadi! Estimasi STNK selesai pada ' . $tgl_jadi . '. Pengiriman ditahan sementara.'];
        }
    }

    // 2. Wajib menunggu keputusan pembeli (diantar / ambil sendiri)
    $metode = strtolower(trim($psn['metode_pengiriman'] ?? ''));
    if ($metode === '') {
        return ['ok' => false, 'pesan' => 'Pembeli belum memilih metode pengiriman (Diantar Kurir atau Ambil Sendiri di Showroom).'];
    }
    if ($metode === 'ambil_sendiri') {
        return ['ok' => false, 'pesan' => 'Pembeli memilih Ambil Sendiri di Showroom, tidak perlu ditugaskan kurir.'];
    }

    return ['ok' => true, 'pesan' => 'OK'];
}

// ========== TAMBAH KURIR ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kurir'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $no_telp = $_POST['no_telp'];
    $kendaraan = $_POST['kendaraan'];
    $plat_nomor = $_POST['plat_nomor'];
    $password = md5('123456');
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, no_telp) VALUES (?, ?, ?, 'kurir', ?)");
        $stmt->execute([$nama, $email, $password, $no_telp]);
        $user_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("INSERT INTO kurir (user_id, nama_lengkap, no_telepon, kendaraan, plat_nomor, status) VALUES (?, ?, ?, ?, ?, 'aktif')");
        $stmt->execute([$user_id, $nama, $no_telp, $kendaraan, $plat_nomor]);
        
        $pdo->commit();
        $_SESSION['success'] = "Kurir berhasil ditambahkan! Password default: 123456";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal menambah kurir: " . $e->getMessage();
    }
    header("Location: pengiriman.php");
    exit();
}

// ========== HAPUS KURIR ==========
if (isset($_GET['hapus_kurir'])) {
    $id = (int)$_GET['hapus_kurir'];
    
    $stmt = $pdo->prepare("SELECT user_id FROM kurir WHERE id = ?");
    $stmt->execute([$id]);
    $user_id = $stmt->fetchColumn();

    if ($user_id) {
        $stmt_cek = $pdo->prepare("
            SELECT COUNT(*) FROM pengiriman 
            WHERE (kurir_id = ? OR kurir_id = ?)
              AND (status IN ('menunggu_kurir', 'dalam_perjalanan') OR (status = 'selesai' AND (foto_bukti IS NULL OR foto_bukti = '')))
        ");
        $stmt_cek->execute([$user_id, $id]);
        if ($stmt_cek->fetchColumn() > 0) {
            $_SESSION['error'] = "Kurir tidak dapat dihapus karena masih memiliki tugas pengiriman aktif!";
            header("Location: pengiriman.php");
            exit();
        }
    }
    
    $pdo->prepare("DELETE FROM kurir WHERE id = ?")->execute([$id]);
    if ($user_id) {
        $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$user_id]);
    }
    
    $_SESSION['success'] = "Kurir berhasil dihapus!";
    header("Location: pengiriman.php");
    exit();
}

// ========== TUGASKAN / GANTI KURIR ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tugaskan'])) {
    $pesanan_id = (int)$_POST['pesanan_id'];
    $pengiriman_id = isset($_POST['pengiriman_id']) ? (int)$_POST['pengiriman_id'] : 0;
    $kurir_pilihan = $_POST['kurir_id'];

    if ($pengiriman_id === 0) {
        $cek = cekSyaratKirim($pdo, $pesanan_id);
        if (!$cek['ok']) {
            $_SESSION['error'] = $cek['pesan'];
            header("Location: pengiriman.php");
            exit();
        }
    } else {
        // Validasi di sisi server: tolak jika sudah dalam perjalanan atau selesai
        $stmtCekSt = $pdo->prepare("SELECT status FROM pengiriman WHERE id = ?");
        $stmtCekSt->execute([$pengiriman_id]);
        $cekStatus = strtolower(trim($stmtCekSt->fetchColumn() ?? ''));
        if (in_array($cekStatus, ['dalam_perjalanan', 'selesai'])) {
            $_SESSION['error'] = "Kurir tidak dapat diganti karena pengiriman sudah dalam perjalanan atau selesai!";
            header("Location: pengiriman.php");
            exit();
        }
    }
    
    $stmt_idle = $pdo->prepare("
        SELECT k.id, k.user_id, k.nama_lengkap 
        FROM kurir k
        INNER JOIN users u ON k.user_id = u.user_id
        WHERE k.status = 'aktif'
          AND NOT EXISTS (
              SELECT 1 FROM pengiriman pg 
              WHERE (pg.kurir_id = k.user_id OR pg.kurir_id = k.id)
                AND (
                    pg.status IN ('menunggu_kurir', 'dalam_perjalanan')
                    OR (pg.status = 'selesai' AND (pg.foto_bukti IS NULL OR pg.foto_bukti = ''))
                )
          )
    ");
    $stmt_idle->execute();
    $kurir_nganggur_list = $stmt_idle->fetchAll();

    if (empty($kurir_nganggur_list)) {
        $_SESSION['error'] = "Semua kurir sedang bertugas mengantar unit. Tunggu hingga ada kurir yang selesai mengirim foto bukti!";
        header("Location: pengiriman.php");
        exit();
    }

    $selected_kurir = null;
    if ($kurir_pilihan === 'random') {
        $selected_kurir = $kurir_nganggur_list[array_rand($kurir_nganggur_list)];
    } else {
        $kurir_uid_int = (int)$kurir_pilihan;
        foreach ($kurir_nganggur_list as $kn) {
            if ((int)$kn['user_id'] === $kurir_uid_int) {
                $selected_kurir = $kn;
                break;
            }
        }
        if (!$selected_kurir) {
            $_SESSION['error'] = "Kurir yang dipilih sedang bertugas!";
            header("Location: pengiriman.php");
            exit();
        }
    }

    $kurir_user_id = $selected_kurir['user_id'];

    if ($pengiriman_id > 0) {
        $stmtOld = $pdo->prepare("SELECT kurir_id, kode_pengiriman FROM pengiriman WHERE id = ?");
        $stmtOld->execute([$pengiriman_id]);
        $oldPg = $stmtOld->fetch();
        if ($oldPg && !empty($oldPg['kurir_id'])) {
            $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE user_id = ? OR id = ?")->execute([$oldPg['kurir_id'], $oldPg['kurir_id']]);
        }

        // Status tetap 'menunggu_kurir' sampai kurir klik "Mulai Antar"
        $stmt = $pdo->prepare("UPDATE pengiriman SET kurir_id = ?, status = 'menunggu_kurir' WHERE id = ?");
        $stmt->execute([$kurir_user_id, $pengiriman_id]);
        $kode_pengiriman = $oldPg['kode_pengiriman'] ?? '';
    } else {
        $kode_pengiriman = 'PG-' . date('Ymd') . '-' . rand(1000, 9999);
        
        $stmt = $pdo->prepare("SELECT u.alamat FROM users u WHERE u.user_id = (SELECT pembeli_id FROM pesanan WHERE id = ?)");
        $stmt->execute([$pesanan_id]);
        $alamat = $stmt->fetchColumn() ?: 'Alamat tidak tersedia';
        
        $stmt = $pdo->prepare("
            INSERT INTO pengiriman (kode_pengiriman, pesanan_id, kurir_id, alamat_pengiriman, status) 
            VALUES (?, ?, ?, ?, 'menunggu_kurir')
        ");
        $stmt->execute([$kode_pengiriman, $pesanan_id, $kurir_user_id, $alamat]);
    }

    // Status kurir TETAP 'aktif' sampai kurir mengambil unit & dokumen lalu klik "Mulai Antar"
    $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE id = ?")->execute([$selected_kurir['id']]);
    
    if (function_exists('kirimNotifikasi')) {
        kirimNotifikasi($pdo, $kurir_user_id,
            'Tugas Pengiriman Unit',
            'Anda ditugaskan untuk pengiriman ' . $kode_pengiriman . '. Silakan ambil unit dan dokumen terlebih dahulu, lalu klik Mulai Antar.',
            '../kurir/dashboard.php'
        );
    }
    
    $_SESSION['success'] = "Kurir (" . htmlspecialchars($selected_kurir['nama_lengkap']) . ") berhasil ditugaskan untuk pengiriman " . $kode_pengiriman . ". Menunggu kurir mengambil unit & dokumen.";
    header("Location: pengiriman.php");
    exit();
}

// ========== BATALKAN PENGIRIMAN ==========
if (isset($_GET['batal'])) {
    $id = (int)$_GET['batal'];
    
    $stmt = $pdo->prepare("SELECT kurir_id, status FROM pengiriman WHERE id = ?");
    $stmt->execute([$id]);
    $pg = $stmt->fetch();

    if ($pg && in_array(strtolower(trim($pg['status'] ?? '')), ['dalam_perjalanan', 'selesai'])) {
        $_SESSION['error'] = "Pengiriman tidak dapat dibatalkan karena sudah dalam perjalanan atau selesai!";
        header("Location: pengiriman.php");
        exit();
    }
    
    $pdo->prepare("DELETE FROM pengiriman WHERE id = ?")->execute([$id]);
    
    if ($pg && !empty($pg['kurir_id'])) {
        $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE user_id = ? OR id = ?")->execute([$pg['kurir_id'], $pg['kurir_id']]);
    }
    
    $_SESSION['success'] = "Pengiriman berhasil dibatalkan dan status kurir kembali nganggur (aktif)!";
    header("Location: pengiriman.php");
    exit();
}

// ========== AMBIL DATA ==========
$stmt = $pdo->prepare("
    SELECT k.*, u.username, u.email,
           (
               SELECT COUNT(*) FROM pengiriman pg 
               WHERE (pg.kurir_id = k.user_id OR pg.kurir_id = k.id)
                 AND (
                     pg.status IN ('menunggu_kurir', 'dalam_perjalanan')
                     OR (pg.status = 'selesai' AND (pg.foto_bukti IS NULL OR pg.foto_bukti = ''))
                 )
           ) as tugas_aktif
    FROM kurir k 
    JOIN users u ON k.user_id = u.user_id 
    ORDER BY tugas_aktif ASC, k.status ASC, k.nama_lengkap ASC
");
$stmt->execute();
$kurir_list = $stmt->fetchAll();

$kurir_nganggur = array_values(array_filter($kurir_list, function($k) {
    return ($k['status'] === 'aktif' && (int)$k['tugas_aktif'] === 0);
}));

$stmt = $pdo->prepare("
    SELECT p.*, u.username as pembeli_nama, u.alamat, u.email, u.no_telp, m.merek, m.model, m.tahun,
           (
               SELECT MIN(pay.tanggal_bayar) 
               FROM pembayaran pay 
               WHERE pay.pesanan_id = p.id 
                 AND LOWER(pay.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas')
                 AND pay.id > (SELECT MIN(p_awal.id) FROM pembayaran p_awal WHERE p_awal.pesanan_id = p.id)
           ) AS tgl_dp_acc
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    WHERE LOWER(TRIM(p.status)) = 'selesai'
      AND NOT EXISTS (SELECT 1 FROM pengiriman WHERE pesanan_id = p.id)
    ORDER BY p.id DESC
");
$stmt->execute();
$pesanan_ready = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, ps.jenis_pembayaran, ps.metode_pengiriman,
           u.username as pembeli_nama, u.no_telp as pembeli_telp,
           m.merek, m.model,
           k.nama_lengkap as kurir_nama, k.kendaraan, k.no_telepon as kurir_telp
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    JOIN mobil m ON ps.mobil_id = m.id
    LEFT JOIN kurir k ON (p.kurir_id = k.user_id OR p.kurir_id = k.id)
    WHERE p.status IN ('menunggu_kurir', 'dalam_perjalanan', 'ambil_sendiri', 'pending', '')
       OR (p.status = 'selesai' AND (p.foto_bukti IS NULL OR p.foto_bukti = ''))
    ORDER BY 
        CASE WHEN p.kurir_id IS NULL AND p.status != 'ambil_sendiri' THEN 0 
             WHEN p.status = 'menunggu_kurir' THEN 1 
             WHEN p.status = 'ambil_sendiri' THEN 2
             ELSE 3 END,
        p.id DESC
");
$stmt->execute();
$pengiriman_aktif = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, u.username as pembeli_nama,
           m.merek, m.model,
           k.nama_lengkap as kurir_nama
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    JOIN mobil m ON ps.mobil_id = m.id
    LEFT JOIN kurir k ON (p.kurir_id = k.user_id OR p.kurir_id = k.id)
    WHERE p.status = 'selesai' 
      AND p.foto_bukti IS NOT NULL 
      AND p.foto_bukti != ''
    ORDER BY p.tgl_sampai DESC
    LIMIT 30
");
$stmt->execute();
$pengiriman_selesai = $stmt->fetchAll();
?>

<style>
    .panel-box { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); border-radius: 14px; padding: 20px; }
    .stat-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .stat-box { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); border-radius: 12px; padding: 14px 18px; }
    .stat-box .num { font-size: 22px; font-weight: 700; line-height: 1.2; }
    .stat-box .lbl { font-size: 12px; color: var(--ex-text-muted, #7c8296); margin-top: 4px; }
    .nav-tabs-clean { border-bottom: 1px solid var(--ex-border, #242736); gap: 6px; }
    .nav-tabs-clean .nav-link { color: var(--ex-text-muted, #7c8296); border: none; border-bottom: 2px solid transparent; padding: 10px 16px; font-size: 13.5px; font-weight: 600; background: transparent; }
    .nav-tabs-clean .nav-link:hover { color: #ffffff; }
    .nav-tabs-clean .nav-link.active { color: var(--ex-purple, #8b84f8); border-bottom-color: var(--ex-purple, #8b84f8); background: transparent; }
    .table-clean th { color: var(--ex-text-muted, #7c8296) !important; font-size: 11.5px; text-transform: uppercase; font-weight: 600; border-bottom: 1px solid var(--ex-border, #242736) !important; padding: 12px 10px; }
    .table-clean td { color: #e2e8f0 !important; border-bottom: 1px solid var(--ex-border, #242736) !important; padding: 12px 10px; vertical-align: middle; font-size: 13.5px; }
    .badge-pill-status { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; display: inline-block; }
    .st-menunggu { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-perjalanan { background: rgba(139, 132, 248, 0.18); color: #a5b4fc; }
    .st-selesai { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-offline { background: rgba(148, 163, 184, 0.15); color: #94a3b8; }
    .st-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    .st-showroom { background: rgba(56, 189, 248, 0.15); color: #38bdf8; }
    .modal-dark { background-color: var(--ex-bg-card, #161821); border: 1px solid var(--ex-border, #242736); color: #f8fafc; border-radius: 14px; }
    .modal-dark .modal-header { border-bottom: 1px solid var(--ex-border, #242736); padding: 16px 20px; }
    .modal-dark .modal-footer { border-top: 1px solid var(--ex-border, #242736); padding: 14px 20px; }
    .input-dark { background-color: var(--ex-bg-input, #1d202b) !important; border: 1px solid var(--ex-border, #242736) !important; color: #f8fafc !important; border-radius: 8px; padding: 9px 12px; font-size: 13.5px; }
    .input-dark[readonly] { background-color: rgba(255, 255, 255, 0.03) !important; color: #94a3b8 !important; }
</style>

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Kelola Pengiriman Mobil</h5>
        <small style="color: var(--ex-text-muted);">Menampilkan semua keputusan pembeli (Diantar Kurir &amp; Ambil Sendiri di Showroom)</small>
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

<?php if(isset($_SESSION['error'])): ?>
    <div class="alert alert-dismissible fade show border-0 rounded-3 mb-4" style="background: rgba(239, 68, 68, 0.18); color: #f87171;" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= $_SESSION['error'] ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<!-- RINGKASAN STATUS -->
<div class="stat-row">
    <div class="stat-box">
        <div class="num" style="color: #fbbf24;"><?= count($pesanan_ready) ?></div>
        <div class="lbl">Siap Dikirim (Lunas)</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: var(--ex-purple, #8b84f8);"><?= count($pengiriman_aktif) ?></div>
        <div class="lbl">Pengiriman Aktif</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #4ade80;"><?= count($pengiriman_selesai) ?></div>
        <div class="lbl">Sampai &amp; Terbukti Foto</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #38bdf8;"><?= count($kurir_nganggur) ?> <span class="fs-6 fw-normal text-secondary">/ <?= count($kurir_list) ?></span></div>
        <div class="lbl">Kurir Nganggur (Siap Tugas)</div>
    </div>
</div>

<!-- TABS NAVIGASI -->
<ul class="nav nav-tabs nav-tabs-clean mb-3">
    <li class="nav-item">
        <a class="nav-link <?= count($pengiriman_aktif) > 0 || count($pesanan_ready) == 0 ? 'active' : '' ?>" data-bs-toggle="tab" href="#tabAktif">
            Pengiriman Aktif
            <?php if(count($pengiriman_aktif) > 0): ?>
                <span class="badge bg-danger ms-1"><?= count($pengiriman_aktif) ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= count($pengiriman_aktif) == 0 && count($pesanan_ready) > 0 ? 'active' : '' ?>" data-bs-toggle="tab" href="#tabTugaskan">
            Siap Dikirim <span class="badge bg-secondary ms-1"><?= count($pesanan_ready) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabKurir">
            Daftar Kurir <span class="badge bg-secondary ms-1"><?= count($kurir_list) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabSelesai">Riwayat Sampai</a>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: PENGIRIMAN AKTIF -->
    <div class="tab-pane fade <?= count($pengiriman_aktif) > 0 || count($pesanan_ready) == 0 ? 'show active' : '' ?>" id="tabAktif">
        <div class="panel-box">
            <div class="mb-3">
                <h6 class="fw-bold text-white m-0">Pengiriman &amp; Pengambilan Unit</h6>
                <small style="color: var(--ex-text-muted);">Semua pesanan yang sudah dipilih pembeli (<strong>Diantar Kurir</strong> maupun <strong>Ambil Sendiri</strong>) tampil di sini.</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th>Kode Kirim</th>
                            <th>Kode Pesanan</th>
                            <th>Unit &amp; Pembeli</th>
                            <th>Kurir Bertugas</th>
                            <th>Alamat Pengiriman</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pengiriman_aktif as $p): 
                            $st = strtolower(trim($p['status'] ?? ''));
                            $is_ambil = ($st === 'ambil_sendiri');
                            $bisa_ubah = (empty($p['kurir_id']) || in_array($st, ['menunggu_kurir', 'pending', '']));
                        ?>
                        <tr>
                            <td><strong style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($p['kode_pengiriman']) ?></strong></td>
                            <td>
                                <div class="fw-semibold text-white">#<?= htmlspecialchars($p['kode_pesanan']) ?></div>
                                <small class="text-secondary">Lunas</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['pembeli_nama']) ?></small>
                            </td>
                            <td>
                                <?php if($is_ambil): ?>
                                    <span class="badge-pill-status st-showroom">Ambil di Showroom</span>
                                <?php elseif(!empty($p['kurir_nama'])): ?>
                                    <div class="fw-semibold text-white"><?= htmlspecialchars($p['kurir_nama']) ?></div>
                                    <small class="text-secondary"><?= htmlspecialchars($p['kendaraan'] ?? '') ?></small>
                                <?php else: ?>
                                    <span class="badge-pill-status st-danger">Belum Ada Kurir</span>
                                <?php endif; ?>
                            </td>
                            <td><small class="text-secondary"><?= htmlspecialchars(substr($p['alamat_pengiriman'], 0, 40)) ?><?= strlen($p['alamat_pengiriman']) > 40 ? '...' : '' ?></small></td>
                            <td class="text-center">
                                <?php if($is_ambil): ?>
                                    <span class="badge-pill-status st-showroom">Ambil Sendiri</span>
                                <?php elseif(empty($p['kurir_id'])): ?>
                                    <span class="badge-pill-status st-danger">Menunggu Penugasan</span>
                                <?php elseif(in_array($st, ['menunggu_kurir', 'pending', ''])): ?>
                                    <span class="badge-pill-status st-menunggu">Menunggu Kurir</span>
                                <?php elseif($st === 'selesai' && empty($p['foto_bukti'])): ?>
                                    <span class="badge-pill-status st-menunggu">Menunggu Foto Bukti</span>
                                <?php elseif($st === 'dalam_perjalanan'): ?>
                                    <span class="badge-pill-status st-perjalanan">Dalam Perjalanan</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-menunggu"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $st))) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if(!$is_ambil): ?>
                                    <?php if($bisa_ubah): ?>
                                        <button class="btn btn-sm btn-outline-warning px-2 me-1" data-bs-toggle="modal" data-bs-target="#tugaskanModal"
                                                data-id="<?= $p['pesanan_id'] ?>"
                                                data-pengiriman-id="<?= $p['id'] ?>"
                                                data-kode="<?= htmlspecialchars($p['kode_pesanan']) ?>"
                                                data-pembeli="<?= htmlspecialchars($p['pembeli_nama']) ?>"
                                                data-alamat="<?= htmlspecialchars($p['alamat_pengiriman']) ?>"
                                                data-telp="<?= htmlspecialchars($p['pembeli_telp'] ?? '-') ?>"
                                                data-mobil="<?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?>">
                                            <i class="bi bi-arrow-repeat me-1"></i> <?= empty($p['kurir_id']) ? 'Pilih Kurir' : 'Ganti Kurir' ?>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary px-2 me-1" disabled title="Tidak dapat ganti kurir saat sudah dalam perjalanan">
                                            <i class="bi bi-lock-fill me-1"></i> Sedang Diantar
                                        </button>
                                    <?php endif; ?>

                                    <?php if(!empty($p['kurir_id'])): ?>
                                        <a href="../kurir/cetak_surat_jalan.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-info px-2 me-1" title="Cetak Surat Jalan">
                                            <i class="bi bi-receipt"></i>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if($is_ambil || $bisa_ubah): ?>
                                    <a href="?batal=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger px-2" onclick="return confirm('Apakah Anda yakin ingin membatalkan data pengiriman ini?')" title="Batalkan">
                                        <i class="bi bi-x-circle"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: TUGASKAN KURIR -->
    <div class="tab-pane fade <?= count($pengiriman_aktif) == 0 && count($pesanan_ready) > 0 ? 'show active' : '' ?>" id="tabTugaskan">
        <div class="panel-box">
            <div class="mb-3">
                <h6 class="fw-bold text-white m-0">Pesanan Lunas (Belum Memilih Pengiriman)</h6>
                <small style="color: var(--ex-text-muted);">Hanya pesanan yang sudah <strong>Lunas</strong>, <strong>STNK Siap</strong>, dan <strong>pembeli sudah memilih Diantar Kurir</strong> yang tombol penugasannya aktif.</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Mobil</th>
                            <th>Pembeli</th>
                            <th>Status STNK</th>
                            <th>Total Transaksi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pesanan_ready as $p): 
                            $tgl_dp = $p['tgl_dp_acc'];
                            $stnk_jadi = (!empty($p['stnk_ready'])) || ($tgl_dp && (strtotime($tgl_dp . ' +14 days') <= time()));
                            $tgl_est_stnk = $tgl_dp ? date('d/m/Y', strtotime($tgl_dp . ' +14 days')) : '-';
                            $metode_kirim = strtolower(trim($p['metode_pengiriman'] ?? ''));
                        ?>
                        <tr>
                            <td><strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($p['kode_pesanan']) ?></strong></td>
                            <td>
                                <span class="fw-semibold text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></span>
                                <small class="text-secondary ms-1">(<?= $p['tahun'] ?>)</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['no_telp']) ?></small>
                            </td>
                            <td>
                                <?php if($stnk_jadi): ?>
                                    <span class="badge-pill-status st-selesai">STNK Siap</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-menunggu">Proses STNK (Est: <?= $tgl_est_stnk ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold text-white">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <?php if(!$stnk_jadi): ?>
                                    <button class="btn btn-sm btn-secondary px-3" disabled title="Menunggu STNK selesai">
                                        <i class="bi bi-lock me-1"></i> Menunggu STNK
                                    </button>
                                <?php elseif($metode_kirim === ''): ?>
                                    <button class="btn btn-sm btn-secondary px-3" disabled title="Pembeli belum memilih diantar atau ambil sendiri">
                                        <i class="bi bi-hourglass-split me-1"></i> Menunggu Keputusan Pembeli
                                    </button>
                                <?php elseif($metode_kirim === 'ambil_sendiri'): ?>
                                    <span class="badge-pill-status st-showroom">Ambil Sendiri di Showroom</span>
                                <?php else: ?>
                                    <button class="btn-ex-purple btn-sm px-3" data-bs-toggle="modal" data-bs-target="#tugaskanModal" 
                                            data-id="<?= $p['id'] ?>" 
                                            data-pengiriman-id="0"
                                            data-kode="<?= htmlspecialchars($p['kode_pesanan']) ?>"
                                            data-pembeli="<?= htmlspecialchars($p['pembeli_nama']) ?>"
                                            data-alamat="<?= htmlspecialchars($p['alamat']) ?>"
                                            data-telp="<?= htmlspecialchars($p['no_telp']) ?>"
                                            data-mobil="<?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?>">
                                        <i class="bi bi-truck me-1"></i> Tugaskan Kurir
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: DAFTAR KURIR -->
    <div class="tab-pane fade" id="tabKurir">
        <div class="panel-box">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold text-white m-0">Daftar Kurir Sistem</h6>
                    <small style="color: var(--ex-text-muted);">Hanya kurir berstatus Nganggur (Aktif tanpa tugas) yang dapat dipilih atau terpilih otomatis</small>
                </div>
                <button class="btn-ex-purple btn-sm px-3" data-bs-toggle="modal" data-bs-target="#tambahKurirModal">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Kurir
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th class="text-center" width="6%">ID</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Kendaraan</th>
                            <th>Plat Nomor</th>
                            <th class="text-center">Ketersediaan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($kurir_list as $k): 
                            $is_nganggur = ($k['status'] == 'aktif' && (int)$k['tugas_aktif'] === 0);
                        ?>
                        <tr>
                            <td class="text-center text-secondary">#<?= $k['id'] ?></td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($k['nama_lengkap']) ?></span></td>
                            <td><small class="text-secondary"><?= htmlspecialchars($k['email']) ?></small></td>
                            <td class="text-white"><?= htmlspecialchars($k['no_telepon']) ?></td>
                            <td class="text-white"><?= htmlspecialchars($k['kendaraan']) ?></td>
                            <td><strong style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($k['plat_nomor']) ?></strong></td>
                            <td class="text-center">
                                <?php if($is_nganggur): ?>
                                    <span class="badge-pill-status st-selesai">Nganggur (Siap Tugas)</span>
                                <?php elseif($k['status'] == 'sedang_antar' || (int)$k['tugas_aktif'] > 0): ?>
                                    <span class="badge-pill-status st-menunggu">Sedang Bertugas</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-offline">Offline</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($is_nganggur): ?>
                                    <a href="?hapus_kurir=<?= $k['id'] ?>" class="btn btn-sm btn-outline-danger px-2" onclick="return confirm('Apakah Anda yakin ingin menghapus kurir ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary small">Sedang Antar</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- TAB 4: RIWAYAT PENGIRIMAN -->
    <div class="tab-pane fade" id="tabSelesai">
        <div class="panel-box">
            <div class="mb-3">
                <h6 class="fw-bold text-white m-0">Riwayat Pengiriman Sampai (Terverifikasi Foto Bukti)</h6>
                <small style="color: var(--ex-text-muted);">Daftar pengiriman yang telah selesai dan dikonfirmasi dengan unggahan foto bukti dari kurir</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th>Kode Kirim</th>
                            <th>Kode Pesanan</th>
                            <th>Unit Mobil</th>
                            <th>Kurir</th>
                            <th>Pembeli</th>
                            <th>Tgl Sampai</th>
                            <th class="text-center">Bukti Sampai</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pengiriman_selesai as $p): 
                            $file_bukti = ltrim($p['foto_bukti'], '/');
                            $bukti_url = file_exists('../uploads/bukti_pengiriman/' . $file_bukti) ? '../uploads/bukti_pengiriman/' . $file_bukti : '../uploads/' . $file_bukti;
                        ?>
                        <tr>
                            <td><strong style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($p['kode_pengiriman']) ?></strong></td>
                            <td><span class="fw-semibold text-white">#<?= htmlspecialchars($p['kode_pesanan']) ?></span></td>
                            <td><span class="text-white"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></span></td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($p['kurir_nama'] ?? '-') ?></span></td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></span></td>
                            <td><small class="text-success"><?= $p['tgl_sampai'] ? date('d/m/Y H:i', strtotime($p['tgl_sampai'])) : '-' ?></small></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-success px-2" onclick="lihatFotoBukti('<?= htmlspecialchars($bukti_url, ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES, 'UTF-8') ?>')">
                                    <i class="bi bi-image me-1"></i> Foto Bukti
                                </button>
                            </td>
                            <td class="text-center">
                                <a href="../kurir/cetak_surat_jalan.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-info px-2">
                                    <i class="bi bi-receipt me-1"></i> Surat Jalan
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TUGASKAN / GANTI KURIR -->
<div class="modal fade" id="tugaskanModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tugaskan / Ganti Kurir Pengiriman</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="pesanan_id">
                    <input type="hidden" name="pengiriman_id" id="pengiriman_id" value="0">
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Kode Pesanan</label>
                        <input type="text" id="kode_pesanan" class="form-control input-dark" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Kendaraan / Mobil</label>
                        <input type="text" id="mobil" class="form-control input-dark" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary small">Nama Pembeli</label>
                            <input type="text" id="pembeli_nama" class="form-control input-dark" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary small">No. Telepon</label>
                            <input type="text" id="pembeli_telp" class="form-control input-dark" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Alamat Pengiriman</label>
                        <textarea id="alamat" class="form-control input-dark" rows="2" readonly></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Pilih Kurir Nganggur (Tersedia: <?= count($kurir_nganggur) ?>) <span class="text-danger">*</span></label>
                        <?php if(count($kurir_nganggur) > 0): ?>
                            <select name="kurir_id" class="form-control input-dark" required>
                                <option value="random">Pilih Otomatis / Random (Kurir Nganggur)</option>
                                <optgroup label="Pilih Manual Kurir Pengganti">
                                    <?php foreach($kurir_nganggur as $k): ?>
                                    <option value="<?= $k['user_id'] ?>">
                                        <?= htmlspecialchars($k['nama_lengkap']) ?> - <?= htmlspecialchars($k['kendaraan']) ?> (<?= htmlspecialchars($k['plat_nomor']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                            <small class="text-secondary d-block mt-1" style="font-size: 11.5px;">Jika mengganti kurir, kurir sebelumnya otomatis dikembalikan ke status Nganggur (Aktif).</small>
                        <?php else: ?>
                            <div class="alert alert-warning py-2 px-3 small mb-0 border-0" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24;">
                                <i class="bi bi-exclamation-circle me-1"></i> Saat ini tidak ada kurir nganggur lainnya.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <?php if(count($kurir_nganggur) > 0): ?>
                        <button type="submit" name="tugaskan" class="btn-ex-purple btn-sm px-4">Simpan Kurir</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH KURIR -->
<div class="modal fade" id="tambahKurirModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tambah Kurir Baru</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control input-dark" required placeholder="Masukkan nama kurir">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary small">Email Account</label>
                            <input type="email" name="email" class="form-control input-dark" required placeholder="email@domain.com">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary small">No. Telepon / WhatsApp</label>
                            <input type="text" name="no_telp" class="form-control input-dark" required placeholder="08xxxx">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary small">Tipe Kendaraan</label>
                            <select name="kendaraan" class="form-control input-dark">
                                <option value="Motor">Motor</option>
                                <option value="Mobil">Mobil Towing</option>
                                <option value="Pickup">Pickup Carrier</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary small">Plat Nomor</label>
                            <input type="text" name="plat_nomor" class="form-control input-dark" placeholder="B 1234 ABC">
                        </div>
                    </div>
                    <small class="text-secondary">Password bawaan untuk kurir baru: <strong style="color: var(--ex-purple, #8b84f8);">123456</strong></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_kurir" class="btn-ex-purple btn-sm px-4">Simpan Kurir</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW FOTO BUKTI SAMPAI -->
<div class="modal fade" id="fotoBuktiModal" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white" id="fotoBuktiTitle">Foto Bukti Pengiriman</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <img id="fotoBuktiImg" src="" alt="Foto Bukti Sampai" style="max-width: 100%; max-height: 420px; border-radius: 10px; border: 1px solid var(--ex-border);">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('tugaskanModal').addEventListener('show.bs.modal', function(event) {
    var button = event.relatedTarget;
    document.getElementById('pesanan_id').value = button.getAttribute('data-id');
    document.getElementById('pengiriman_id').value = button.getAttribute('data-pengiriman-id') || '0';
    document.getElementById('kode_pesanan').value = button.getAttribute('data-kode');
    document.getElementById('pembeli_nama').value = button.getAttribute('data-pembeli');
    document.getElementById('pembeli_telp').value = button.getAttribute('data-telp') || '-';
    document.getElementById('alamat').value = button.getAttribute('data-alamat') || 'Alamat tidak tersedia';
    document.getElementById('mobil').value = button.getAttribute('data-mobil') || '-';
});

function lihatFotoBukti(url, kode) {
    document.getElementById('fotoBuktiTitle').innerText = 'Foto Bukti Sampai - ' + kode;
    document.getElementById('fotoBuktiImg').src = url;
    new bootstrap.Modal(document.getElementById('fotoBuktiModal')).show();
}

$(document).ready(function() {
    $('.data-table-init').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
        pageLength: 10,
        order: []
    });
});
</script>

<?php require_once 'footer.php'; ?>