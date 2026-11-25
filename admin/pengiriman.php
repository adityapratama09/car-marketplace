<?php
$title = 'Kelola Pengiriman';
require_once 'header.php';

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
        
        $stmt = $pdo->prepare("INSERT INTO kurir (user_id, nama_lengkap, no_telepon, kendaraan, plat_nomor) VALUES (?, ?, ?, ?, ?)");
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
    $id = $_GET['hapus_kurir'];
    
    $stmt = $pdo->prepare("SELECT user_id FROM kurir WHERE id = ?");
    $stmt->execute([$id]);
    $user_id = $stmt->fetchColumn();
    
    $pdo->prepare("DELETE FROM kurir WHERE id = ?")->execute([$id]);
    if ($user_id) {
        $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$user_id]);
    }
    
    $_SESSION['success'] = "Kurir berhasil dihapus!";
    header("Location: pengiriman.php");
    exit();
}

// ========== TUGASKAN KURIR ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tugaskan'])) {
    $pesanan_id = $_POST['pesanan_id'];
    $kurir_id = $_POST['kurir_id'];
    $kode_pengiriman = 'PG-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $stmt = $pdo->prepare("
        SELECT u.alamat, u.username, u.no_telp 
        FROM users u 
        WHERE u.user_id = (SELECT pembeli_id FROM pesanan WHERE id = ?)
    ");
    $stmt->execute([$pesanan_id]);
    $user = $stmt->fetch();
    $alamat = $user['alamat'] ?? 'Alamat tidak tersedia';
    
    $stmt = $pdo->prepare("
        INSERT INTO pengiriman (kode_pengiriman, pesanan_id, kurir_id, alamat_pengiriman, status) 
        VALUES (?, ?, ?, ?, 'menunggu_kurir')
    ");
    $stmt->execute([$kode_pengiriman, $pesanan_id, $kurir_id, $alamat]);
    
    $pdo->prepare("UPDATE kurir SET status = 'sedang_antar' WHERE id = ?")->execute([$kurir_id]);
    
    $_SESSION['success'] = "Kurir berhasil ditugaskan! Kode: " . $kode_pengiriman;
    header("Location: pengiriman.php");
    exit();
}

// ========== BATALKAN PENGIRIMAN ==========
if (isset($_GET['batal'])) {
    $id = $_GET['batal'];
    
    $stmt = $pdo->prepare("SELECT kurir_id FROM pengiriman WHERE id = ?");
    $stmt->execute([$id]);
    $kurir_id = $stmt->fetchColumn();
    
    $pdo->prepare("DELETE FROM pengiriman WHERE id = ?")->execute([$id]);
    
    if ($kurir_id) {
        $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE id = ?")->execute([$kurir_id]);
    }
    
    $_SESSION['success'] = "Pengiriman berhasil dibatalkan!";
    header("Location: pengiriman.php");
    exit();
}

// ========== AMBIL DATA ==========
// Semua kurir
$stmt = $pdo->prepare("
    SELECT k.*, u.username, u.email 
    FROM kurir k 
    JOIN users u ON k.user_id = u.user_id 
    ORDER BY k.status DESC, k.nama_lengkap ASC
");
$stmt->execute();
$kurir_list = $stmt->fetchAll();

// Pesanan siap kirim
$stmt = $pdo->prepare("
    SELECT p.*, u.username as pembeli_nama, u.alamat, u.email, u.no_telp, m.merek, m.model, m.tahun
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.status = 'selesai' 
    AND NOT EXISTS (SELECT 1 FROM pengiriman WHERE pesanan_id = p.id)
    ORDER BY p.id DESC
");
$stmt->execute();
$pesanan_ready = $stmt->fetchAll();

// Pengiriman aktif
$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, u.username as pembeli_nama,
           k.nama_lengkap as kurir_nama, k.kendaraan, k.no_telepon as kurir_telp
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    LEFT JOIN kurir k ON p.kurir_id = k.id
    WHERE p.status IN ('menunggu_kurir', 'dalam_perjalanan')
    ORDER BY 
        CASE WHEN p.status = 'menunggu_kurir' THEN 1 ELSE 2 END,
        p.created_at DESC
");
$stmt->execute();
$pengiriman_aktif = $stmt->fetchAll();

// Pengiriman selesai
$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, u.username as pembeli_nama,
           k.nama_lengkap as kurir_nama
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    LEFT JOIN kurir k ON p.kurir_id = k.id
    WHERE p.status = 'selesai'
    ORDER BY p.tgl_sampai DESC
    LIMIT 30
");
$stmt->execute();
$pengiriman_selesai = $stmt->fetchAll();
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
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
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
    .st-menunggu { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-perjalanan { background: rgba(139, 132, 248, 0.18); color: #a5b4fc; }
    .st-selesai { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-offline { background: rgba(148, 163, 184, 0.15); color: #94a3b8; }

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

    .input-dark[readonly] {
        background-color: rgba(255, 255, 255, 0.03) !important;
        color: #94a3b8 !important;
    }
</style>

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Kelola Pengiriman Mobil</h5>
        <small style="color: var(--ex-text-muted);">Manajemen armada kurir, penugasan pengiriman pesanan, dan pemantauan riwayat logistik</small>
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
        <div class="lbl">Siap Dikirim</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: var(--ex-purple, #8b84f8);"><?= count($pengiriman_aktif) ?></div>
        <div class="lbl">Pengiriman Aktif</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #4ade80;"><?= count($pengiriman_selesai) ?></div>
        <div class="lbl">Terkirim Selesai</div>
    </div>
    <div class="stat-box">
        <div class="num" style="color: #ffffff;"><?= count($kurir_list) ?></div>
        <div class="lbl">Total Kurir</div>
    </div>
</div>

<!-- TABS NAVIGASI -->
<ul class="nav nav-tabs nav-tabs-clean mb-3">
    <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#tabTugaskan">
            Tugaskan Kurir <span class="badge bg-secondary ms-1"><?= count($pesanan_ready) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabKurir">
            Daftar Kurir <span class="badge bg-secondary ms-1"><?= count($kurir_list) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabAktif">
            Pengiriman Aktif
            <?php if(count($pengiriman_aktif) > 0): ?>
                <span class="badge bg-danger ms-1"><?= count($pengiriman_aktif) ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tabSelesai">Riwayat</a>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: TUGASKAN KURIR -->
    <div class="tab-pane fade show active" id="tabTugaskan">
        <div class="panel-box">
            <div class="mb-3">
                <h6 class="fw-bold text-white m-0">Pesanan Siap Kirim</h6>
                <small style="color: var(--ex-text-muted);">Daftar transaksi yang pelunasannya dikonfirmasi dan siap untuk dikirimkan</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Mobil</th>
                            <th>Pembeli</th>
                            <th>Total Transaksi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pesanan_ready as $p): ?>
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
                            <td class="fw-semibold text-white">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <button class="btn-ex-purple btn-sm px-3" data-bs-toggle="modal" data-bs-target="#tugaskanModal" 
                                        data-id="<?= $p['id'] ?>" 
                                        data-kode="<?= htmlspecialchars($p['kode_pesanan']) ?>"
                                        data-pembeli="<?= htmlspecialchars($p['pembeli_nama']) ?>"
                                        data-alamat="<?= htmlspecialchars($p['alamat']) ?>"
                                        data-telp="<?= htmlspecialchars($p['no_telp']) ?>"
                                        data-mobil="<?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?>">
                                    <i class="bi bi-truck me-1"></i> Tugaskan
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- TAB 2: DAFTAR KURIR -->
    <div class="tab-pane fade" id="tabKurir">
        <div class="panel-box">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold text-white m-0">Daftar Kurir Sistem</h6>
                    <small style="color: var(--ex-text-muted);">Kelola data petugas pengirim kendaraan</small>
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
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($kurir_list as $k): ?>
                        <tr>
                            <td class="text-center text-secondary">#<?= $k['id'] ?></td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($k['nama_lengkap']) ?></span></td>
                            <td><small class="text-secondary"><?= htmlspecialchars($k['email']) ?></small></td>
                            <td class="text-white"><?= htmlspecialchars($k['no_telepon']) ?></td>
                            <td class="text-white"><?= htmlspecialchars($k['kendaraan']) ?></td>
                            <td><strong style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($k['plat_nomor']) ?></strong></td>
                            <td class="text-center">
                                <?php if($k['status'] == 'aktif'): ?>
                                    <span class="badge-pill-status st-selesai">Aktif</span>
                                <?php elseif($k['status'] == 'sedang_antar'): ?>
                                    <span class="badge-pill-status st-menunggu">Sedang Antar</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-offline">Offline</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="?hapus_kurir=<?= $k['id'] ?>" class="btn btn-sm btn-outline-danger px-2" onclick="return confirm('Apakah Anda yakin ingin menghapus kurir ini?')">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- TAB 3: PENGIRIMAN AKTIF -->
    <div class="tab-pane fade" id="tabAktif">
        <div class="panel-box">
            <div class="mb-3">
                <h6 class="fw-bold text-white m-0">Pengiriman Dalam Proses</h6>
                <small style="color: var(--ex-text-muted);">Status real-time pengiriman yang sedang diselesaikan oleh kurir</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th>Kode Kirim</th>
                            <th>Kode Pesanan</th>
                            <th>Kurir</th>
                            <th>Pembeli</th>
                            <th>Alamat Pengiriman</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pengiriman_aktif as $p): ?>
                        <tr>
                            <td><strong style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($p['kode_pengiriman']) ?></strong></td>
                            <td><span class="fw-semibold text-white">#<?= htmlspecialchars($p['kode_pesanan']) ?></span></td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($p['kurir_nama'] ?? '-') ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($p['kendaraan'] ?? '') ?></small>
                            </td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></span></td>
                            <td><small class="text-secondary"><?= htmlspecialchars(substr($p['alamat_pengiriman'], 0, 40)) ?>...</small></td>
                            <td class="text-center">
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <span class="badge-pill-status st-menunggu">Menunggu Kurir</span>
                                <?php else: ?>
                                    <span class="badge-pill-status st-perjalanan">Dalam Perjalanan</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="../kurir/cetak_surat_jalan.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-info px-2 me-1">
                                    <i class="bi bi-receipt me-1"></i> Surat Jalan
                                </a>
                                <a href="?batal=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger px-2" onclick="return confirm('Apakah Anda yakin ingin membatalkan tugas pengiriman ini?')">
                                    <i class="bi bi-x-circle me-1"></i> Batal
                                </a>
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
                <h6 class="fw-bold text-white m-0">Riwayat Pengiriman Selesai</h6>
                <small style="color: var(--ex-text-muted);">Arsip pengiriman pesanan yang telah sukses diterima oleh konsumen</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-clean data-table-init">
                    <thead>
                        <tr>
                            <th>Kode Kirim</th>
                            <th>Kode Pesanan</th>
                            <th>Kurir</th>
                            <th>Pembeli</th>
                            <th>Tgl Diambil</th>
                            <th>Tgl Sampai</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pengiriman_selesai as $p): ?>
                        <tr>
                            <td><strong style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($p['kode_pengiriman']) ?></strong></td>
                            <td><span class="fw-semibold text-white">#<?= htmlspecialchars($p['kode_pesanan']) ?></span></td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($p['kurir_nama'] ?? '-') ?></span></td>
                            <td><span class="fw-semibold text-white"><?= htmlspecialchars($p['pembeli_nama']) ?></span></td>
                            <td><small class="text-secondary"><?= $p['tgl_diambil'] ? date('d/m/Y H:i', strtotime($p['tgl_diambil'])) : '-' ?></small></td>
                            <td><small class="text-success"><?= $p['tgl_sampai'] ? date('d/m/Y H:i', strtotime($p['tgl_sampai'])) : '-' ?></small></td>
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

<!-- MODAL TUGASKAN KURIR -->
<div class="modal fade" id="tugaskanModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tugaskan Kurir Pengiriman</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="pesanan_id">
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
                        <label class="form-label text-secondary small">Pilih Kurir Bertugas <span class="text-danger">*</span></label>
                        <select name="kurir_id" class="form-control input-dark" required>
                            <option value="">-- Pilih Kurir --</option>
                            <?php foreach($kurir_list as $k): ?>
                            <option value="<?= $k['id'] ?>">
                                <?= htmlspecialchars($k['nama_lengkap']) ?> - <?= htmlspecialchars($k['kendaraan']) ?> (<?= htmlspecialchars($k['plat_nomor']) ?>) <?= $k['status'] == 'sedang_antar' ? ' - Sedang Mengantar' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tugaskan" class="btn-ex-purple btn-sm px-4">Tugaskan Kurir</button>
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

<script>
document.getElementById('tugaskanModal').addEventListener('show.bs.modal', function(event) {
    var button = event.relatedTarget;
    document.getElementById('pesanan_id').value = button.getAttribute('data-id');
    document.getElementById('kode_pesanan').value = button.getAttribute('data-kode');
    document.getElementById('pembeli_nama').value = button.getAttribute('data-pembeli');
    document.getElementById('pembeli_telp').value = button.getAttribute('data-telp') || '-';
    document.getElementById('alamat').value = button.getAttribute('data-alamat') || 'Alamat tidak tersedia';
    document.getElementById('mobil').value = button.getAttribute('data-mobil') || '-';
});

$(document).ready(function() {
    $('.data-table-init').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
        pageLength: 10,
        order: [[0, 'desc']]
    });
});
</script>

<?php require_once 'footer.php'; ?>