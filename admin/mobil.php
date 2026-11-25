<?php
ob_start();
$title = 'Products / Data Mobil';
require_once 'header.php';

// ========== PROSES TAMBAH MOBIL ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_mobil'])) {
    $merek = $_POST['merek'];
    $model = $_POST['model'];
    $tahun = $_POST['tahun'];
    $harga = $_POST['harga'];
    $transmisi = $_POST['transmisi'];
    $bahan_bakar = $_POST['bahan_bakar'] ?? 'Bensin';
    $kilometer = $_POST['kilometer'] ?? 0;
    $warna = $_POST['warna'] ?? '-';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $status = $_POST['status'] ?? 'tersedia';
    $penjual_id = $_SESSION['user_id'];

    // Upload Foto
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto = 'mobil_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $target_dir = '../uploads/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        move_uploaded_file($_FILES['foto']['tmp_name'], $target_dir . $foto);
    }

    $stmt = $pdo->prepare("
        INSERT INTO mobil (penjual_id, merek, model, tahun, harga, transmisi, bahan_bakar, kilometer, warna, deskripsi, foto, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$penjual_id, $merek, $model, $tahun, $harga, $transmisi, $bahan_bakar, $kilometer, $warna, $deskripsi, $foto, $status]);

    $_SESSION['success'] = "Unit mobil berhasil ditambahkan ke katalog!";
    header("Location: mobil.php");
    exit();
}

// ========== PROSES EDIT MOBIL ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_mobil'])) {
    $id = $_POST['id'];
    $merek = $_POST['merek'];
    $model = $_POST['model'];
    $tahun = $_POST['tahun'];
    $harga = $_POST['harga'];
    $transmisi = $_POST['transmisi'];
    $bahan_bakar = $_POST['bahan_bakar'] ?? 'Bensin';
    $kilometer = $_POST['kilometer'] ?? 0;
    $warna = $_POST['warna'] ?? '-';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $status = $_POST['status'];

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        // Hapus foto lama
        $stmt_old = $pdo->prepare("SELECT foto FROM mobil WHERE id = ?");
        $stmt_old->execute([$id]);
        $old_foto = $stmt_old->fetchColumn();
        if ($old_foto && file_exists('../uploads/' . $old_foto)) {
            unlink('../uploads/' . $old_foto);
        }

        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto = 'mobil_' . time() . '_' . rand(100, 999) . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], '../uploads/' . $foto);

        $stmt = $pdo->prepare("
            UPDATE mobil SET merek=?, model=?, tahun=?, harga=?, transmisi=?, bahan_bakar=?, kilometer=?, warna=?, deskripsi=?, foto=?, status=? 
            WHERE id=?
        ");
        $stmt->execute([$merek, $model, $tahun, $harga, $transmisi, $bahan_bakar, $kilometer, $warna, $deskripsi, $foto, $status, $id]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE mobil SET merek=?, model=?, tahun=?, harga=?, transmisi=?, bahan_bakar=?, kilometer=?, warna=?, deskripsi=?, status=? 
            WHERE id=?
        ");
        $stmt->execute([$merek, $model, $tahun, $harga, $transmisi, $bahan_bakar, $kilometer, $warna, $deskripsi, $status, $id]);
    }

    $_SESSION['success'] = "Data unit mobil berhasil diperbarui!";
    header("Location: mobil.php");
    exit();
}

// ========== PROSES HAPUS MOBIL ==========
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $stmt_old = $pdo->prepare("SELECT foto FROM mobil WHERE id = ?");
    $stmt_old->execute([$id]);
    $old_foto = $stmt_old->fetchColumn();
    if ($old_foto && file_exists('../uploads/' . $old_foto)) {
        unlink('../uploads/' . $old_foto);
    }

    $pdo->prepare("DELETE FROM mobil WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "Unit mobil berhasil dihapus!";
    header("Location: mobil.php");
    exit();
}

// ========== FILTER & QUERY DATA MOBIL ==========
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? 'all';

$sql = "SELECT m.*, u.username as pemilik_nama FROM mobil m LEFT JOIN users u ON m.penjual_id = u.user_id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (m.merek LIKE ? OR m.model LIKE ? OR m.tahun LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter_status != 'all') {
    $sql .= " AND m.status = ?";
    $params[] = $filter_status;
}

$sql .= " ORDER BY m.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mobil_list = $stmt->fetchAll();

// Statistik ringkas
$stat_total = $pdo->query("SELECT COUNT(*) FROM mobil")->fetchColumn() ?: 0;
$stat_tersedia = $pdo->query("SELECT COUNT(*) FROM mobil WHERE status = 'tersedia'")->fetchColumn() ?: 0;
$stat_terjual = $pdo->query("SELECT COUNT(*) FROM mobil WHERE status != 'tersedia'")->fetchColumn() ?: 0;
?>

<style>
    /* STYLING KHUSUS EXPT DARK THEME */
    .ex-card {
        background-color: var(--ex-bg-card);
        border: 1px solid var(--ex-border);
        border-radius: 18px;
        padding: 20px 22px;
        margin-bottom: 20px;
    }

    .ex-stat-mini {
        background-color: var(--ex-bg-card);
        border: 1px solid var(--ex-border);
        border-radius: 16px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .ex-icon-badge {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--ex-purple-soft);
        color: var(--ex-purple);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    /* PILL FILTER TABS */
    .ex-filter-pill {
        background: var(--ex-bg-input);
        color: var(--ex-text-muted);
        border: 1px solid var(--ex-border);
        border-radius: 10px;
        padding: 7px 16px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
    }

    .ex-filter-pill:hover, .ex-filter-pill.active {
        background: var(--ex-purple);
        color: #0d0e12;
        border-color: var(--ex-purple);
    }

    /* TABEL EXPT DARK */
    .table-ex th {
        color: var(--ex-text-muted) !important;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 700;
        background: rgba(255, 255, 255, 0.02);
        border-bottom: 1px solid var(--ex-border) !important;
        padding: 14px 12px;
    }

    .table-ex td {
        color: var(--ex-text-light) !important;
        border-bottom: 1px solid var(--ex-border) !important;
        padding: 14px 12px;
        vertical-align: middle;
        font-size: 13.5px;
    }

    .car-thumb {
        width: 68px;
        height: 48px;
        border-radius: 10px;
        object-fit: cover;
        border: 1px solid var(--ex-border);
        background: var(--ex-bg-input);
    }

    /* STATUS BADGES */
    .badge-ex-available {
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        border: 1px solid rgba(74, 222, 128, 0.3);
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 600;
    }

    .badge-ex-sold {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
        border: 1px solid rgba(248, 113, 113, 0.3);
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 600;
    }

    .badge-ex-pending {
        background: rgba(245, 158, 11, 0.15);
        color: #fbbf24;
        border: 1px solid rgba(251, 191, 36, 0.3);
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 600;
    }

    /* MODAL & FORM INPUTS DARK */
    .modal-content-ex {
        background-color: var(--ex-bg-card);
        border: 1px solid var(--ex-border);
        color: var(--ex-text-light);
        border-radius: 20px;
    }

    .modal-header-ex {
        border-bottom: 1px solid var(--ex-border);
        padding: 18px 24px;
    }

    .modal-footer-ex {
        border-top: 1px solid var(--ex-border);
        padding: 16px 24px;
    }

    .form-control-ex {
        background-color: var(--ex-bg-input) !important;
        border: 1px solid var(--ex-border) !important;
        color: var(--ex-text-light) !important;
        border-radius: 11px;
        padding: 9px 14px;
        font-size: 13.5px;
    }

    .form-control-ex:focus {
        border-color: var(--ex-purple) !important;
        box-shadow: 0 0 0 3px rgba(139, 132, 248, 0.15) !important;
    }
</style>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-bold text-white m-0">Products / Inventory Mobil</h4>
        <small style="color: var(--ex-text-muted);">Kelola katalog unit kendaraan, harga jual, dan ketersediaan stok</small>
    </div>
    <button class="btn-ex-purple d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#tambahMobilModal">
        <i class="bi bi-plus-lg"></i> Tambah Unit Mobil
    </button>
</div>

<!-- NOTIFIKASI ALERT -->
<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-dismissible fade show rounded-4 border-0 mb-4" style="background: rgba(34, 197, 94, 0.18); color: #4ade80;" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<!-- BARIS METRIK MINI -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="ex-stat-mini">
            <div>
                <small style="color: var(--ex-text-muted); font-size: 12px;">Total Unit Terdaftar</small>
                <h4 class="fw-bold text-white m-0 mt-1"><?= number_format($stat_total) ?> <span class="fs-6 fw-normal text-secondary">Unit</span></h4>
            </div>
            <div class="ex-icon-badge"><i class="bi bi-car-front-fill"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ex-stat-mini">
            <div>
                <small style="color: var(--ex-text-muted); font-size: 12px;">Tersedia di Katalog</small>
                <h4 class="fw-bold m-0 mt-1" style="color: #4ade80;"><?= number_format($stat_tersedia) ?> <span class="fs-6 fw-normal text-secondary">Available</span></h4>
            </div>
            <div class="ex-icon-badge" style="background: rgba(34, 197, 94, 0.15); color: #4ade80;"><i class="bi bi-check-circle-fill"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ex-stat-mini">
            <div>
                <small style="color: var(--ex-text-muted); font-size: 12px;">Terjual / Non-Aktif</small>
                <h4 class="fw-bold m-0 mt-1" style="color: var(--ex-purple);"><?= number_format($stat_terjual) ?> <span class="fs-6 fw-normal text-secondary">Unit</span></h4>
            </div>
            <div class="ex-icon-badge"><i class="bi bi-bag-check-fill"></i></div>
        </div>
    </div>
</div>

<!-- TABEL INVENTARIS MOBIL -->
<div class="ex-card">
    <!-- Filter Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div class="d-flex gap-2 flex-wrap">
            <a href="?status=all<?= !empty($search) ? '&search='.urlencode($search) : '' ?>" class="ex-filter-pill <?= $filter_status == 'all' ? 'active' : '' ?>">All Units</a>
            <a href="?status=tersedia<?= !empty($search) ? '&search='.urlencode($search) : '' ?>" class="ex-filter-pill <?= $filter_status == 'tersedia' ? 'active' : '' ?>">Available</a>
            <a href="?status=terjual<?= !empty($search) ? '&search='.urlencode($search) : '' ?>" class="ex-filter-pill <?= $filter_status == 'terjual' ? 'active' : '' ?>">Sold / Booked</a>
        </div>

        <?php if(!empty($search)): ?>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-secondary">Hasil pencarian: <strong class="text-white">"<?= htmlspecialchars($search) ?>"</strong></span>
                <a href="mobil.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Reset</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-ex" id="mobilTable">
            <thead>
                <tr>
                    <th width="80">Foto</th>
                    <th>Unit Kendaraan</th>
                    <th>Spesifikasi</th>
                    <th>Pemilik / Seller</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" width="130">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($mobil_list as $m): ?>
                <tr>
                    <td>
                        <img src="../uploads/<?= !empty($m['foto']) ? $m['foto'] : 'no-image.jpg' ?>" alt="Mobil" class="car-thumb">
                    </td>
                    <td>
                        <div class="fw-bold text-white"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                        <small style="color: var(--ex-text-muted);">Tahun <?= $m['tahun'] ?> &bull; Warna <?= htmlspecialchars($m['warna'] ?? '-') ?></small>
                    </td>
                    <td>
                        <span class="badge rounded-pill" style="background: var(--ex-bg-input); color: var(--ex-purple); font-weight: 600;">
                            <?= htmlspecialchars($m['transmisi']) ?>
                        </span>
                        <div class="small mt-1" style="color: var(--ex-text-muted);">
                            <?= number_format($m['kilometer'] ?? 0) ?> km &bull; <?= htmlspecialchars($m['bahan_bakar'] ?? 'Bensin') ?>
                        </div>
                    </td>
                    <td>
                        <span class="text-white small fw-semibold"><?= htmlspecialchars($m['pemilik_nama'] ?? 'Showroom HQ') ?></span>
                    </td>
                    <td class="text-end fw-bold" style="color: var(--ex-purple); font-size: 14px;">
                        Rp <?= number_format($m['harga'], 0, ',', '.') ?>
                    </td>
                    <td class="text-center">
                        <?php if($m['status'] == 'tersedia'): ?>
                            <span class="badge-ex-available">Available</span>
                        <?php elseif($m['status'] == 'pending'): ?>
                            <span class="badge-ex-pending">Pending</span>
                        <?php else: ?>
                            <span class="badge-ex-sold"><?= ucfirst($m['status']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <button class="btn btn-sm rounded-3 me-1" style="background: var(--ex-bg-input); color: var(--ex-purple); border: 1px solid var(--ex-border);" 
                                onclick='openEditModal(<?= htmlspecialchars(json_encode($m), ENT_QUOTES, "UTF-8") ?>)' title="Edit Unit">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button class="btn btn-sm rounded-3" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.25);" 
                                onclick="confirmHapus(<?= $m['id'] ?>, '<?= addslashes($m['merek'] . ' ' . $m['model']) ?>')" title="Hapus Unit">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH MOBIL -->
<div class="modal fade" id="tambahMobilModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content modal-content-ex">
            <div class="modal-header modal-header-ex">
                <h5 class="modal-title fw-bold text-white"><i class="bi bi-plus-circle me-2" style="color: var(--ex-purple);"></i>Tambah Unit Mobil Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white-50">Merek Mobil <span class="text-danger">*</span></label>
                            <input type="text" name="merek" class="form-control form-control-ex" required placeholder="Contoh: Toyota, BMW, Honda">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white-50">Model / Tipe <span class="text-danger">*</span></label>
                            <input type="text" name="model" class="form-control form-control-ex" required placeholder="Contoh: Civic Turbo, X5 xDrive">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Tahun Rilis <span class="text-danger">*</span></label>
                            <input type="number" name="tahun" class="form-control form-control-ex" required min="1990" max="2027" value="2023">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Transmisi</label>
                            <select name="transmisi" class="form-control form-control-ex">
                                <option value="Automatic">Automatic</option>
                                <option value="Manual">Manual</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Bahan Bakar</label>
                            <select name="bahan_bakar" class="form-control form-control-ex">
                                <option value="Bensin">Bensin</option>
                                <option value="Diesel">Diesel</option>
                                <option value="Hybrid">Hybrid</option>
                                <option value="Listrik">Listrik (EV)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Harga Jual (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="harga" class="form-control form-control-ex" required placeholder="350000000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Kilometer (KM)</label>
                            <input type="number" name="kilometer" class="form-control form-control-ex" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Warna Eksterior</label>
                            <input type="text" name="warna" class="form-control form-control-ex" placeholder="Hitam Metalik">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-white-50">Foto Utama Kendaraan</label>
                            <input type="file" name="foto" class="form-control form-control-ex" accept="image/*">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Status Katalog</label>
                            <select name="status" class="form-control form-control-ex">
                                <option value="tersedia">Tersedia (Available)</option>
                                <option value="terjual">Terjual (Sold)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-white-50">Deskripsi & Kondisi Unit</label>
                            <textarea name="deskripsi" class="form-control form-control-ex" rows="3" placeholder="Tuliskan kelengkapan surat, kondisi mesin, dan fitur unggulan..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer modal-footer-ex">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_mobil" class="btn-ex-purple px-4">Simpan Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT MOBIL -->
<div class="modal fade" id="editMobilModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content modal-content-ex">
            <div class="modal-header modal-header-ex">
                <h5 class="modal-title fw-bold text-white"><i class="bi bi-pencil-square me-2" style="color: var(--ex-purple);"></i>Edit Unit Mobil</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white-50">Merek Mobil</label>
                            <input type="text" name="merek" id="edit_merek" class="form-control form-control-ex" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-white-50">Model / Tipe</label>
                            <input type="text" name="model" id="edit_model" class="form-control form-control-ex" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Tahun Rilis</label>
                            <input type="number" name="tahun" id="edit_tahun" class="form-control form-control-ex" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Transmisi</label>
                            <select name="transmisi" id="edit_transmisi" class="form-control form-control-ex">
                                <option value="Automatic">Automatic</option>
                                <option value="Manual">Manual</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Bahan Bakar</label>
                            <select name="bahan_bakar" id="edit_bahan_bakar" class="form-control form-control-ex">
                                <option value="Bensin">Bensin</option>
                                <option value="Diesel">Diesel</option>
                                <option value="Hybrid">Hybrid</option>
                                <option value="Listrik">Listrik (EV)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Harga Jual (Rp)</label>
                            <input type="number" name="harga" id="edit_harga" class="form-control form-control-ex" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Kilometer (KM)</label>
                            <input type="number" name="kilometer" id="edit_kilometer" class="form-control form-control-ex">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Warna Eksterior</label>
                            <input type="text" name="warna" id="edit_warna" class="form-control form-control-ex">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-white-50">Ganti Foto (Kosongkan jika tetap)</label>
                            <input type="file" name="foto" class="form-control form-control-ex" accept="image/*">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-white-50">Status Katalog</label>
                            <select name="status" id="edit_status" class="form-control form-control-ex">
                                <option value="tersedia">Tersedia (Available)</option>
                                <option value="terjual">Terjual (Sold)</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-white-50">Deskripsi & Kondisi Unit</label>
                            <textarea name="deskripsi" id="edit_deskripsi" class="form-control form-control-ex" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer modal-footer-ex">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_mobil" class="btn-ex-purple px-4">Update Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#mobilTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
        pageLength: 10,
        order: []
    });
});

function openEditModal(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_merek').value = data.merek;
    document.getElementById('edit_model').value = data.model;
    document.getElementById('edit_tahun').value = data.tahun;
    document.getElementById('edit_transmisi').value = data.transmisi;
    document.getElementById('edit_bahan_bakar').value = data.bahan_bakar || 'Bensin';
    document.getElementById('edit_harga').value = data.harga;
    document.getElementById('edit_kilometer').value = data.kilometer || 0;
    document.getElementById('edit_warna').value = data.warna || '';
    document.getElementById('edit_status').value = data.status;
    document.getElementById('edit_deskripsi').value = data.deskripsi || '';
    new bootstrap.Modal(document.getElementById('editMobilModal')).show();
}

function confirmHapus(id, namaMobil) {
    Swal.fire({
        title: 'Hapus Unit Mobil?',
        text: "Unit " + namaMobil + " akan dihapus permanen dari katalog!",
        icon: 'warning',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?hapus=' + id;
        }
    });
}
</script>

<?php require_once 'footer.php'; ?>