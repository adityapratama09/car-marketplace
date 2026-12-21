<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';
require_once '../config/function_notifikasi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$title = "Jual Mobil";

// PROSES AJUKAN PENAWARAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajukan_penawaran'])) {
    $merek = trim($_POST['merek'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $tahun = $_POST['tahun'] ?? '';
    $warna = trim($_POST['warna'] ?? '');
    $transmisi = $_POST['transmisi'] ?? '';
    $bahan_bakar = $_POST['bahan_bakar'] ?? '';
    $kilometer = (int)($_POST['kilometer'] ?? 0);
    $harga = $_POST['harga'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    
    $errors = [];
    if (empty($merek)) $errors[] = "Merek harus dipilih";
    if (empty($model)) $errors[] = "Model harus diisi";
    if (empty($tahun)) $errors[] = "Tahun harus dipilih";
    if (empty($bahan_bakar)) $errors[] = "Jenis bahan bakar harus dipilih";
    if ($kilometer < 0) $errors[] = "Kilometer tidak valid";
    if (empty($harga) || $harga < 1000000) $errors[] = "Harga minimal Rp 1.000.000";
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] == 4) $errors[] = "Foto mobil harus diupload";
    
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: penjualan.php");
        exit();
    }
    
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $foto = time() . '_' . rand(1000, 9999) . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/" . $foto);
    }
    
    // GENERATE KODE TRANSAKSI UNIK
    do {
        $kode = 'PW-' . date('Ymd') . '-' . rand(1000, 9999);
        $stmt_check = $pdo->prepare("SELECT id FROM penjualan_mobil WHERE kode_transaksi = ?");
        $stmt_check->execute([$kode]);
        $exists = $stmt_check->fetch();
    } while ($exists);
    
    $stmt = $pdo->prepare("
        INSERT INTO penjualan_mobil 
        (kode_transaksi, penjual_id, merek, model, tahun, warna, transmisi, bahan_bakar, kilometer, deskripsi, total_harga, status, tanggal_transaksi, foto) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)
    ");
    
    if ($stmt->execute([$kode, $user_id, $merek, $model, $tahun, $warna, $transmisi, $bahan_bakar, $kilometer, $deskripsi, $harga, $foto])) {
        $_SESSION['success_message'] = "Penawaran berhasil diajukan! Kode: " . $kode;
        kirimNotifikasiKeAdmin($pdo,
            'Penawaran Jual Mobil Baru',
            $merek . ' ' . $model . ' (' . number_format($kilometer, 0, ',', '.') . ' km) - Rp ' . number_format($harga, 0, ',', '.'),
            '../admin/penjualan.php'
        );
    } else {
        $_SESSION['error_message'] = "Gagal mengajukan penawaran: " . implode(" | ", $stmt->errorInfo());
    }
    header("Location: penjualan.php");
    exit();
}

// PROSES SIMPAN METODE PENCAIRAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_metode'])) {
    $penjualan_id = $_POST['penjualan_id'];
    $metode = $_POST['metode_pembayaran'];
    $bank = $_POST['bank'] ?? '';
    $no_rekening = $_POST['no_rekening'] ?? '';
    
    $metode_lengkap = $metode;
    if ($metode == 'transfer' && $bank) {
        $metode_lengkap = 'Transfer ' . $bank;
    } elseif ($metode == 'cash') {
        $metode_lengkap = 'Cash / Tunai';
    }
    
    $stmt = $pdo->prepare("UPDATE penjualan_mobil SET metode_pembayaran_penjual = ?, bank_tujuan_penjual = ?, no_rekening_penjual = ? WHERE id = ? AND penjual_id = ?");
    $stmt->execute([$metode_lengkap, $bank, $no_rekening, $penjualan_id, $user_id]);
    
    $_SESSION['swal_success'] = true;
    header("Location: penjualan.php");
    exit();
}

require_once 'header.php';

// Ambil pesan dari session
$message = '';
$messageType = '';
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $messageType = "success";
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $messageType = "danger";
    unset($_SESSION['error_message']);
}
if (isset($_SESSION['errors']) && !empty($_SESSION['errors'])) {
    $message = '<ul class="mb-0">';
    foreach ($_SESSION['errors'] as $err) $message .= "<li>$err</li>";
    $message .= '</ul>';
    $messageType = "danger";
    unset($_SESSION['errors']);
}

// ========== STATISTIK ==========
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penjualan_mobil WHERE penjual_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$total_pending = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penjualan_mobil WHERE penjual_id = ? AND status = 'selesai'");
$stmt->execute([$user_id]);
$total_diterima = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM penjualan_mobil WHERE penjual_id = ? AND status = 'dibatalkan'");
$stmt->execute([$user_id]);
$total_ditolak = $stmt->fetch()['total'];

// ========== RIWAYAT PENAWARAN ==========
$stmt = $pdo->prepare("SELECT *, 
    CASE 
        WHEN harga_deal_penjual IS NOT NULL AND harga_deal_penjual > 0 THEN harga_deal_penjual 
        ELSE total_harga 
    END as harga_yang_diterima 
    FROM penjualan_mobil WHERE penjual_id = ? ORDER BY tanggal_transaksi DESC");
$stmt->execute([$user_id]);
$penawaran = $stmt->fetchAll();

// ========== AMBIL DAFTAR KERUSAKAN UNTUK SETIAP PENAWARAN ==========
foreach ($penawaran as $key => $p) {
    if (isset($p['harga_deal_penjual']) && $p['harga_deal_penjual'] < $p['total_harga']) {
        $stmt2 = $pdo->prepare("
            SELECT mk.nama_kerusakan, mk.pengurangan_harga
            FROM detail_checklist_penjualan dcp
            JOIN master_kerusakan mk ON dcp.kerusakan_id = mk.id
            WHERE dcp.penjualan_mobil_id = ?
        ");
        $stmt2->execute([$p['id']]);
        $kerusakan_list = $stmt2->fetchAll();
        $penawaran[$key]['daftar_kerusakan'] = $kerusakan_list;
        
        $total_pengurangan = 0;
        foreach ($kerusakan_list as $k) {
            $total_pengurangan += $k['pengurangan_harga'];
        }
        $penawaran[$key]['total_pengurangan'] = $total_pengurangan;
    } else {
        $penawaran[$key]['daftar_kerusakan'] = [];
        $penawaran[$key]['total_pengurangan'] = 0;
    }
}
?>

<style>
    /* ========== METRIC STRIP ========== */
    .metric-pill-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 18px;
        padding: 20px 22px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: var(--card-shadow);
        transition: transform 0.25s ease, border-color 0.25s ease;
    }

    .metric-pill-card:hover {
        transform: translateY(-3px);
        border-color: var(--accent);
    }

    .metric-pill-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        flex-shrink: 0;
    }

    /* ========== FORM PENGAJUAN EDITORIAL ========== */
    .editorial-panel {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 22px;
        padding: 28px;
        box-shadow: var(--card-shadow);
        margin-bottom: 34px;
    }

    .form-label-clean {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 6px;
    }

    .input-editorial {
        background-color: var(--bg-input) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 12px;
        padding: 11px 14px;
        font-size: 14px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .input-editorial:focus {
        border-color: var(--accent) !important;
        box-shadow: 0 0 0 3px var(--accent-soft) !important;
    }

    input[type="file"].input-editorial {
        padding: 8px 12px;
    }

    input[type="file"].input-editorial::-webkit-file-upload-button {
        background: var(--accent);
        border: none;
        border-radius: 8px;
        padding: 6px 14px;
        color: #ffffff;
        font-weight: 600;
        font-size: 12.5px;
        margin-right: 12px;
        cursor: pointer;
    }

    .btn-amber-pill {
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 99px;
        padding: 12px 28px;
        font-size: 14px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 20px rgba(249, 115, 22, 0.28);
        cursor: pointer;
    }

    .btn-amber-pill:hover {
        background: var(--accent-hover);
        color: #ffffff;
        transform: translateY(-2px);
    }

    /* ========== KARTU RIWAYAT PENAWARAN ========== */
    .offer-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 18px;
        padding: 20px;
        margin-bottom: 16px;
        box-shadow: var(--card-shadow);
        transition: transform 0.25s ease, border-color 0.25s ease;
    }

    .offer-card:hover {
        transform: translateY(-3px);
        border-color: var(--accent);
    }

    .offer-thumb {
        width: 105px;
        height: 78px;
        object-fit: cover;
        border-radius: 12px;
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        flex-shrink: 0;
    }

    .spec-tag {
        background: var(--bg-input);
        color: var(--text-muted);
        border: 1px solid var(--border-subtle);
        padding: 3px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }

    /* BADGE STATUS */
    .pill-status {
        padding: 5px 12px;
        border-radius: 99px;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .st-pending { background: rgba(245, 158, 11, 0.14); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.28); }
    .st-success { background: rgba(34, 197, 94, 0.14); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.28); }
    .st-danger  { background: rgba(239, 68, 68, 0.14); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.28); }

    body.light-mode .st-pending { color: #d97706; }
    body.light-mode .st-success { color: #16a34a; }
    body.light-mode .st-danger  { color: #dc2626; }

    .btn-link-soft {
        background: var(--bg-input);
        color: var(--text-main);
        border: 1px solid var(--border-subtle);
        border-radius: 99px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-link-soft:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    /* ========== MODAL SOLID ANTI PUDAR & ANTI TERTINDIH ========== */
    #modalPencairan,
    #modalDetail,
    #modalDetailLunas,
    #modalAlasan {
        z-index: 999999 !important;
    }

    .modal-editorial {
        background-color: #161821 !important;
        border: 1px solid #2b3042 !important;
        color: #f8fafc !important;
        border-radius: 22px;
        box-shadow: 0 25px 65px rgba(0, 0, 0, 0.85) !important;
        opacity: 1 !important;
        overflow: hidden;
    }

    body.light-mode .modal-editorial {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        color: #0f172a !important;
    }

    .modal-editorial .modal-header {
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        padding: 18px 22px;
    }

    body.light-mode .modal-editorial .modal-header {
        border-bottom: 1px solid #e2e8f0;
    }

    .modal-editorial .modal-footer {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding: 14px 22px;
    }

    body.light-mode .modal-editorial .modal-footer {
        border-top: 1px solid #e2e8f0;
    }

    .method-card {
        border: 1px solid #2b3042;
        background-color: #1d202b;
        color: #f8fafc;
        border-radius: 14px;
        padding: 14px 16px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    body.light-mode .method-card {
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        color: #0f172a;
    }

    .method-card:hover {
        border-color: var(--accent);
    }

    .modal-box-inner {
        background-color: #1d202b;
        border: 1px solid #2b3042;
    }

    body.light-mode .modal-box-inner {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
    }

    .modal-input-solid {
        background-color: #161821 !important;
        border: 1px solid #2f3547 !important;
        color: #f8fafc !important;
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 13.5px;
    }

    body.light-mode .modal-input-solid {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
    }

    body.light-mode .btn-close-white {
        filter: invert(0);
    }

    @media (max-width: 768px) {
        .offer-thumb { width: 100%; height: 165px; }
    }
</style>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 reveal-up">
    <div>
        <h4 class="fw-bold m-0" style="color: var(--text-main);">Titip Jual Mobil</h4>
        <p class="text-muted small m-0 mt-1">Ajukan unit mobil Anda untuk diinspeksi dan dipasarkan di showroom MobilKu</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
        <i class="bi bi-<?= $messageType == 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i> <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- STATISTIK PENAWARAN -->
<div class="row g-3 mb-4 reveal-up">
    <div class="col-md-4">
        <div class="metric-pill-card">
            <div class="metric-pill-icon" style="background: rgba(245, 158, 11, 0.14); color: #f59e0b;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Menunggu Verifikasi</div>
                <div class="fs-4 fw-bold" style="color: var(--text-main);"><?= number_format($total_pending) ?> Unit</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-pill-card">
            <div class="metric-pill-icon" style="background: rgba(34, 197, 94, 0.14); color: #22c55e;">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Penawaran Diterima</div>
                <div class="fs-4 fw-bold" style="color: var(--text-main);"><?= number_format($total_diterima) ?> Unit</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-pill-card">
            <div class="metric-pill-icon" style="background: rgba(239, 68, 68, 0.14); color: #ef4444;">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Penawaran Ditolak</div>
                <div class="fs-4 fw-bold" style="color: var(--text-main);"><?= number_format($total_ditolak) ?> Unit</div>
            </div>
        </div>
    </div>
</div>

<!-- FORM AJUKAN PENAWARAN -->
<div class="editorial-panel reveal-up">
    <div class="mb-4">
        <h5 class="fw-bold m-0" style="color: var(--text-main);">Formulir Pengajuan Unit</h5>
        <small style="color: var(--text-muted);">Lengkapi spesifikasi kendaraan secara akurat untuk mempercepat proses peninjauan</small>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label-clean">Merek Mobil <span class="text-danger">*</span></label>
                <select name="merek" class="form-select input-editorial" required>
                    <option value="">-- Pilih Merek --</option>
                    <option value="Toyota">Toyota</option>
                    <option value="Honda">Honda</option>
                    <option value="Daihatsu">Daihatsu</option>
                    <option value="Suzuki">Suzuki</option>
                    <option value="Mitsubishi">Mitsubishi</option>
                    <option value="Nissan">Nissan</option>
                    <option value="Mazda">Mazda</option>
                    <option value="Hyundai">Hyundai</option>
                    <option value="Wuling">Wuling</option>
                    <option value="BMW">BMW</option>
                    <option value="Mercedes-Benz">Mercedes-Benz</option>
                    <option value="Audi">Audi</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label-clean">Model / Tipe <span class="text-danger">*</span></label>
                <input type="text" name="model" class="form-control input-editorial" placeholder="Contoh: Civic RS / Avanza G" required>
            </div>
            <div class="col-md-4">
                <label class="form-label-clean">Tahun Produksi <span class="text-danger">*</span></label>
                <select name="tahun" class="form-select input-editorial" required>
                    <option value="">-- Pilih Tahun --</option>
                    <?php for($t = date('Y'); $t >= 1990; $t--): ?>
                    <option value="<?= $t ?>"><?= $t ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label-clean">Warna Unit</label>
                <select name="warna" class="form-select input-editorial">
                    <option value="">-- Pilih Warna --</option>
                    <option value="Hitam">Hitam</option>
                    <option value="Putih">Putih</option>
                    <option value="Silver">Silver</option>
                    <option value="Abu-abu">Abu-abu</option>
                    <option value="Merah">Merah</option>
                    <option value="Biru">Biru</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label-clean">Transmisi <span class="text-danger">*</span></label>
                <select name="transmisi" class="form-select input-editorial" required>
                    <option value="manual">Manual</option>
                    <option value="otomatis">Otomatis</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label-clean">Bahan Bakar <span class="text-danger">*</span></label>
                <select name="bahan_bakar" class="form-select input-editorial" required>
                    <option value="Bensin">Bensin</option>
                    <option value="Diesel">Diesel</option>
                    <option value="Hybrid">Hybrid</option>
                    <option value="Listrik">Listrik (EV)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label-clean">Kilometer (Odometer) <span class="text-danger">*</span></label>
                <input type="number" name="kilometer" class="form-control input-editorial" placeholder="Contoh: 45000" min="0" required>
            </div>

            <div class="col-md-6">
                <label class="form-label-clean">Harga Penawaran (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga" class="form-control input-editorial" placeholder="Minimal Rp 1.000.000" min="1000000" required>
            </div>
            <div class="col-md-6">
                <label class="form-label-clean">Foto Mobil Utama <span class="text-danger">*</span></label>
                <input type="file" name="foto" class="form-control input-editorial" accept="image/*" required>
            </div>

            <div class="col-12">
                <label class="form-label-clean">Deskripsi Kondisi & Kelengkapan</label>
                <textarea name="deskripsi" class="form-control input-editorial" rows="3" placeholder="Jelaskan kondisi mesin, riwayat servis, status pajak/STNK/BPKB, dll..."></textarea>
            </div>
        </div>

        <div class="mt-4 text-end">
            <button type="submit" name="ajukan_penawaran" class="btn-amber-pill px-4">
                <i class="bi bi-send"></i> Ajukan Penawaran
            </button>
        </div>
    </form>
</div>

<!-- RIWAYAT PENAWARAN -->
<div class="d-flex justify-content-between align-items-center mb-3 reveal-up">
    <div>
        <h5 class="fw-bold m-0" style="color: var(--text-main);">Riwayat Penawaran Saya</h5>
        <small style="color: var(--text-muted);">Pantau status verifikasi inspeksi dan atur metode pencairan dana Anda</small>
    </div>
</div>

<?php if(count($penawaran) > 0): ?>
    <?php foreach($penawaran as $idx => $p): ?>
    <div class="offer-card reveal-up" style="transition-delay: <?= $idx * 70 ?>ms;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <!-- KIRI: FOTO & SPESIFIKASI -->
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <?php if(!empty($p['foto']) && $p['foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= htmlspecialchars($p['foto']) ?>" class="offer-thumb" alt="<?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?>">
                <?php else: ?>
                    <div class="offer-thumb d-flex align-items-center justify-content-center">
                        <i class="bi bi-car-front text-muted fs-3"></i>
                    </div>
                <?php endif; ?>

                <div>
                    <div class="small text-muted fw-semibold mb-1">
                        #<?= htmlspecialchars($p['kode_transaksi']) ?> &bull; <?= date('d M Y', strtotime($p['tanggal_transaksi'])) ?>
                    </div>
                    <div class="fw-bold fs-6 mb-2" style="color: var(--text-main);">
                        <?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?> (<?= htmlspecialchars($p['tahun']) ?>)
                    </div>
                    <div class="d-flex gap-1 flex-wrap">
                        <span class="spec-tag"><?= htmlspecialchars(ucfirst($p['transmisi'])) ?></span>
                        <?php if(!empty($p['bahan_bakar'])): ?>
                            <span class="spec-tag"><?= htmlspecialchars($p['bahan_bakar']) ?></span>
                        <?php endif; ?>
                        <?php if(isset($p['kilometer']) && $p['kilometer'] > 0): ?>
                            <span class="spec-tag"><?= number_format($p['kilometer'], 0, ',', '.') ?> km</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TENGAH: HARGA DEAL -->
            <div class="text-md-end ms-md-auto me-md-3">
                <div class="small text-muted">Harga Deal</div>
                <div class="fw-bold fs-5" style="color: var(--accent);">
                    Rp <?= number_format($p['harga_yang_diterima'], 0, ',', '.') ?>
                </div>
                <?php if(isset($p['harga_deal_penjual']) && $p['harga_deal_penjual'] < $p['total_harga']): ?>
                    <small class="text-muted text-decoration-line-through d-block">
                        Rp <?= number_format($p['total_harga'], 0, ',', '.') ?>
                    </small>
                    <small class="text-danger" style="font-size: 11px;">
                        <i class="bi bi-info-circle"></i> Penyesuaian hasil inspeksi
                    </small>
                <?php endif; ?>
            </div>

            <!-- KANAN: STATUS & AKSI -->
            <div class="text-end">
                <?php if($p['status'] == 'pending'): ?>
                    <span class="pill-status st-pending"><i class="bi bi-hourglass-split"></i> Menunggu Verifikasi</span>
                <?php elseif($p['status'] == 'selesai'): ?>
                    <?php if(!empty($p['status_pembayaran_penjual']) && $p['status_pembayaran_penjual'] == 'dibayar'): ?>
                        <div class="mb-2"><span class="pill-status st-success"><i class="bi bi-check-circle-fill"></i> Dana Cair</span></div>
                        <button type="button" class="btn-link-soft" onclick='detailLunas(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, "UTF-8") ?>)'>
                            <i class="bi bi-eye"></i> Lihat Bukti Cair
                        </button>
                    <?php elseif(empty($p['metode_pembayaran_penjual'])): ?>
                        <button type="button" class="btn-amber-pill py-2 px-3" style="font-size: 12.5px;" onclick='bukaModal(<?= htmlspecialchars(json_encode([
                            "id" => $p["id"],
                            "kode_transaksi" => $p["kode_transaksi"],
                            "merek" => $p["merek"],
                            "model" => $p["model"],
                            "tahun" => $p["tahun"],
                            "total_harga" => $p["total_harga"],
                            "harga_deal_penjual" => $p["harga_deal_penjual"],
                            "harga_yang_diterima" => $p["harga_yang_diterima"],
                            "daftar_kerusakan" => $p["daftar_kerusakan"] ?? [],
                            "total_pengurangan" => $p["total_pengurangan"] ?? 0
                        ]), ENT_QUOTES, "UTF-8") ?>)'>
                            <i class="bi bi-wallet2"></i> Atur Pencairan Dana
                        </button>
                    <?php else: ?>
                        <div class="mb-1"><span class="pill-status st-pending"><i class="bi bi-clock-history"></i> Menunggu Pencairan</span></div>
                        <div class="small fw-bold mb-2" style="color: var(--text-main);"><?= htmlspecialchars($p['metode_pembayaran_penjual']) ?></div>
                        <button type="button" class="btn-link-soft" onclick='detailPenawaranDiterima(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, "UTF-8") ?>)'>
                            <i class="bi bi-eye"></i> Detail Pencairan
                        </button>
                    <?php endif; ?>
                <?php elseif($p['status'] == 'dibatalkan'): ?>
                    <div class="mb-2"><span class="pill-status st-danger"><i class="bi bi-x-circle-fill"></i> Ditolak</span></div>
                    <?php if(!empty($p['catatan_admin'])): ?>
                        <button type="button" class="btn-link-soft text-danger" onclick='lihatAlasan(<?= htmlspecialchars(json_encode($p["catatan_admin"]), ENT_QUOTES, "UTF-8") ?>)'>
                            <i class="bi bi-chat-left-text"></i> Lihat Alasan
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card p-5 text-center reveal-up">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; border-radius: 18px; background: var(--accent-soft); color: var(--accent); font-size: 28px;">
            <i class="bi bi-tag"></i>
        </div>
        <h6 class="fw-bold" style="color: var(--text-main);">Belum Ada Riwayat Penawaran</h6>
        <p class="text-muted small mb-0">Ajukan penawaran unit mobil Anda melalui formulir di atas.</p>
    </div>
<?php endif; ?>

<!-- MODAL ATUR PENCAIRAN DANA -->
<div class="modal fade" id="modalPencairan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content modal-editorial">
            <div class="modal-header">
                <h6 class="modal-title fw-bold m-0"><i class="bi bi-wallet2 me-2" style="color: var(--accent);"></i>Atur Pencairan Dana</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="modalBody"></div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL PENAWARAN DITERIMA -->
<div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content modal-editorial">
            <div class="modal-header">
                <h6 class="modal-title fw-bold m-0"><i class="bi bi-info-circle-fill me-2" style="color: var(--accent);"></i>Detail Penawaran Diterima</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="modalDetailContent"></div>
            <div class="modal-footer">
                <button type="button" class="btn-link-soft py-2 px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL LUNAS -->
<div class="modal fade" id="modalDetailLunas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content modal-editorial" id="modalDetailLunasContent"></div>
    </div>
</div>

<!-- MODAL ALASAN TOLAK -->
<div class="modal fade" id="modalAlasan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-editorial">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger m-0"><i class="bi bi-chat-dots me-2"></i>Alasan Penolakan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p id="alasanText" class="mb-0 text-muted"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-link-soft py-2 px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (isset($_SESSION['swal_success'])): unset($_SESSION['swal_success']); ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: "success",
        title: "Berhasil!",
        text: "Metode pencairan dana berhasil disimpan",
        background: "#13161f",
        color: "#f3f4f6",
        confirmButtonColor: "#f97316",
        timer: 2000
    });
});
</script>
<?php endif; ?>

<script>
// Pindahkan semua modal langsung ke <body> paling luar agar tidak terjebak stacking context / backdrop
document.addEventListener('DOMContentLoaded', function() {
    ['modalPencairan', 'modalDetail', 'modalDetailLunas', 'modalAlasan'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) {
            document.body.appendChild(el);
        }
    });
});

function bukaModal(data) {
    let hargaYangDiterima = data.harga_deal_penjual ? data.harga_deal_penjual : data.total_harga;
    let adaPotongan = data.harga_deal_penjual && data.harga_deal_penjual < data.total_harga;
    let daftarKerusakan = data.daftar_kerusakan || [];
    let totalPengurangan = data.total_pengurangan || 0;
    
    let kerusakanHtml = '';
    if (adaPotongan && daftarKerusakan.length > 0) {
        kerusakanHtml = '<div class="mt-3 p-3 rounded-3" style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444;">';
        kerusakanHtml += '<div class="fw-bold mb-2 text-danger small"><i class="bi bi-exclamation-triangle-fill me-1"></i> Rincian Penyesuaian Kondisi Unit:</div>';
        kerusakanHtml += '<ul class="mb-2 small" style="padding-left: 18px;">';
        for (let i = 0; i < daftarKerusakan.length; i++) {
            let k = daftarKerusakan[i];
            kerusakanHtml += `<li>${k.nama_kerusakan} <span class="text-danger">(-Rp ${new Intl.NumberFormat('id-ID').format(k.pengurangan_harga)})</span></li>`;
        }
        kerusakanHtml += '</ul>';
        kerusakanHtml += `<div class="small pt-2 border-top border-danger border-opacity-25">Total Pengurangan: <strong class="text-danger">-Rp ${new Intl.NumberFormat('id-ID').format(totalPengurangan)}</strong></div>`;
        kerusakanHtml += '</div>';
    } else if (adaPotongan) {
        kerusakanHtml = '<div class="mt-3 p-3 rounded-3" style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444;">';
        kerusakanHtml += '<div class="fw-bold mb-1 text-danger small"><i class="bi bi-exclamation-triangle-fill me-1"></i> Penyesuaian Harga Inspeksi</div>';
        kerusakanHtml += '<p class="mb-0 small text-muted">Terdapat penyesuaian nilai jual berdasarkan hasil pengecekan fisik unit.</p>';
        kerusakanHtml += '</div>';
    }
    
    let html = `
        <div class="mb-3 p-3 rounded-3 modal-box-inner">
            <div class="small text-muted mb-1">Kode Transaksi: <strong>${data.kode_transaksi}</strong></div>
            <div class="small text-muted mb-2">Unit Mobil: <strong>${data.merek} ${data.model} (${data.tahun})</strong></div>
            <div class="small text-muted">Nominal Cair:</div>
            <div class="fw-bold fs-4" style="color: #22c55e;">Rp ${new Intl.NumberFormat('id-ID').format(hargaYangDiterima)}</div>
            ${adaPotongan ? `<small class="text-muted text-decoration-line-through d-block">Pengajuan awal: Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga)}</small>` : ''}
        </div>
        ${kerusakanHtml}
        <div class="mb-3 mt-3">
            <div class="fw-bold small text-uppercase text-muted mb-2">Pilih Metode Pencairan Dana</div>
            <div class="method-card" onclick="pilihMetode('cash')" id="cardCash">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-cash-stack text-success fs-4"></i>
                    <div>
                        <strong class="d-block">Cash / Tunai</strong>
                        <small class="text-muted">Ambil dana tunai langsung di showroom MobilKu</small>
                    </div>
                </div>
            </div>
            <div class="method-card" onclick="pilihMetode('transfer')" id="cardTransfer">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-bank fs-4" style="color: var(--accent);"></i>
                    <div>
                        <strong class="d-block">Transfer Bank</strong>
                        <small class="text-muted">Dana ditransfer langsung ke rekening bank Anda</small>
                    </div>
                </div>
            </div>
        </div>
        <div id="bankForm" style="display:none;" class="mb-3 p-3 rounded-3 modal-box-inner">
            <div class="mb-3">
                <label class="form-label-clean">Pilih Bank Tujuan</label>
                <select id="bankSelect" class="form-select modal-input-solid">
                    <option value="">-- Pilih Bank --</option>
                    <option value="BCA">BCA</option>
                    <option value="Mandiri">Mandiri</option>
                    <option value="BNI">BNI</option>
                    <option value="BRI">BRI</option>
                </select>
            </div>
            <div>
                <label class="form-label-clean">Nomor Rekening</label>
                <input type="text" id="noRekening" class="form-control modal-input-solid" placeholder="Masukkan nomor rekening aktif">
            </div>
        </div>
        <form method="POST" onsubmit="return validasiMetode()">
            <input type="hidden" name="penjualan_id" value="${data.id}">
            <input type="hidden" name="metode_pembayaran" id="metodeValue">
            <input type="hidden" name="bank" id="bankValue">
            <input type="hidden" name="no_rekening" id="rekeningValue">
            <button type="submit" name="simpan_metode" class="btn-amber-pill w-100 mt-2">Simpan Metode Pencairan</button>
        </form>
    `;
    document.getElementById('modalBody').innerHTML = html;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPencairan')).show();
}

function validasiMetode() {
    let metode = document.getElementById('metodeValue').value;
    if (!metode) {
        alert('Silakan pilih metode pencairan (Cash atau Transfer Bank) terlebih dahulu!');
        return false;
    }
    if (metode === 'transfer') {
        let bank = document.getElementById('bankSelect').value;
        let rek = document.getElementById('noRekening').value.trim();
        if (!bank || !rek) {
            alert('Silakan pilih bank tujuan dan masukkan nomor rekening Anda!');
            return false;
        }
        document.getElementById('bankValue').value = bank;
        document.getElementById('rekeningValue').value = rek;
    }
    return true;
}

function pilihMetode(metode) {
    let bankForm = document.getElementById('bankForm');
    let metodeValue = document.getElementById('metodeValue');
    const isLight = document.body.classList.contains('light-mode');
    const defaultBg = isLight ? '#f8fafc' : '#1d202b';
    const defaultBorder = isLight ? '#cbd5e1' : '#2b3042';

    document.getElementById('cardCash').style.borderColor = defaultBorder;
    document.getElementById('cardTransfer').style.borderColor = defaultBorder;
    document.getElementById('cardCash').style.backgroundColor = defaultBg;
    document.getElementById('cardTransfer').style.backgroundColor = defaultBg;

    if (metode == 'transfer') {
        bankForm.style.display = 'block';
        metodeValue.value = 'transfer';
        document.getElementById('cardTransfer').style.borderColor = '#f97316';
        document.getElementById('cardTransfer').style.backgroundColor = 'rgba(249, 115, 22, 0.14)';
    } else {
        bankForm.style.display = 'none';
        metodeValue.value = 'cash';
        document.getElementById('cardCash').style.borderColor = '#f97316';
        document.getElementById('cardCash').style.backgroundColor = 'rgba(249, 115, 22, 0.14)';
    }
}

function detailPenawaranDiterima(data) {
    let hargaYangDiterima = data.harga_deal_penjual ? data.harga_deal_penjual : data.total_harga;
    let adaPotongan = data.harga_deal_penjual && data.harga_deal_penjual < data.total_harga;
    
    let html = `
        <div class="row g-3 mb-3">
            <div class="col-6">
                <div class="small text-muted">Kode Transaksi</div>
                <div class="fw-bold" style="color: var(--accent);">${data.kode_transaksi}</div>
            </div>
            <div class="col-6">
                <div class="small text-muted">Tanggal Pengajuan</div>
                <div class="fw-bold">${data.tanggal_transaksi ? new Date(data.tanggal_transaksi).toLocaleDateString('id-ID') : '-'}</div>
            </div>
            <div class="col-12">
                <div class="small text-muted">Unit Mobil</div>
                <div class="fw-bold">${data.merek} ${data.model} (${data.tahun})</div>
            </div>
            <div class="col-6">
                <div class="small text-muted">Harga Diajukan</div>
                <div class="text-muted text-decoration-line-through">Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga)}</div>
            </div>
            <div class="col-6">
                <div class="small text-muted">Harga Deal</div>
                <div class="fw-bold fs-5" style="color: #22c55e;">Rp ${new Intl.NumberFormat('id-ID').format(hargaYangDiterima)}</div>
                ${adaPotongan ? '<small class="text-danger">(Setelah penyesuaian kondisi)</small>' : ''}
            </div>
        </div>
        <div class="pt-3" style="border-top: 1px solid rgba(255,255,255,0.1);">
            <div class="small text-muted">Metode Pencairan Dana</div>
            <div class="fw-bold">${data.metode_pembayaran_penjual || 'Belum diatur'}</div>
        </div>
        ${data.bank_tujuan_penjual ? `
        <div class="mt-2">
            <div class="small text-muted">Rekening Tujuan</div>
            <div class="fw-semibold">${data.bank_tujuan_penjual} - ${data.no_rekening_penjual}</div>
        </div>
        ` : ''}
        <div class="mt-3 p-3 rounded-3 small" style="background: rgba(249, 115, 22, 0.14);">
            <i class="bi bi-info-circle me-1" style="color: #f97316;"></i> Dana sedang dalam antrean pencairan oleh admin showroom.
        </div>
    `;
    document.getElementById('modalDetailContent').innerHTML = html;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetail')).show();
}

function detailLunas(data) {
    let hargaYangDiterima = data.harga_deal_penjual ? data.harga_deal_penjual : data.total_harga;
    let adaPotongan = data.harga_deal_penjual && data.harga_deal_penjual < data.total_harga;
    let metodePencairan = data.metode_pembayaran_penjual || 'Belum diatur';
    
    let html = `
        <div class="modal-header">
            <h6 class="modal-title fw-bold m-0"><i class="bi bi-check-circle-fill text-success me-2"></i>Detail Pencairan Dana</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
            <div class="text-center mb-4">
                <div class="mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; border-radius: 50%; background: rgba(34, 197, 94, 0.15); color: #22c55e; font-size: 28px;">
                    <i class="bi bi-check-lg"></i>
                </div>
                <h5 class="fw-bold mb-1">Dana Sudah Cair!</h5>
                <p class="text-muted small mb-0">Pembayaran unit telah diselesaikan oleh admin MobilKu</p>
            </div>
            
            <div class="p-3 rounded-3 mb-3 modal-box-inner">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="small text-muted">Kode Transaksi</div>
                        <div class="fw-bold">${data.kode_transaksi}</div>
                    </div>
                    <div class="col-6">
                        <div class="small text-muted">Tanggal Cair</div>
                        <div class="fw-bold">${data.tgl_pembayaran_penjual ? new Date(data.tgl_pembayaran_penjual).toLocaleString('id-ID') : '-'}</div>
                    </div>
                </div>
            </div>
            
            <div class="p-3 rounded-3 mb-3" style="background: rgba(34, 197, 94, 0.12); border: 1px solid rgba(34, 197, 94, 0.25);">
                <div class="row align-items-center">
                    <div class="col-7">
                        <div class="small text-muted">Unit Mobil</div>
                        <div class="fw-bold">${data.merek} ${data.model} (${data.tahun})</div>
                    </div>
                    <div class="col-5 text-end">
                        <div class="small text-muted">Total Diterima</div>
                        <div class="fw-bold fs-5" style="color: #22c55e;">Rp ${new Intl.NumberFormat('id-ID').format(hargaYangDiterima)}</div>
                        ${adaPotongan ? `<small class="text-muted text-decoration-line-through">Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga)}</small>` : ''}
                    </div>
                </div>
            </div>
            
            <div class="p-3 rounded-3 modal-box-inner">
                <div class="small text-muted mb-1">Metode Pencairan</div>
                <div class="fw-bold">${metodePencairan}</div>
                ${data.bank_tujuan_penjual ? `<div class="small text-muted mt-2">Rekening Tujuan</div><div class="fw-semibold">${data.bank_tujuan_penjual} - ${data.no_rekening_penjual}</div>` : ''}
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-amber-pill py-2 px-4" data-bs-dismiss="modal">Selesai</button>
        </div>
    `;
    document.getElementById('modalDetailLunasContent').innerHTML = html;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailLunas')).show();
}

function lihatAlasan(alasan) {
    document.getElementById('alasanText').textContent = alasan;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAlasan')).show();
}
</script>

<?php require_once 'footer.php'; ?>