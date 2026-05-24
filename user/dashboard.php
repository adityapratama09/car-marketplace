<?php
$title = 'Katalog Mobil';
require_once 'header.php';

// TAMPILKAN NOTIFIKASI
if (isset($_SESSION['notif_umum'])) {
    $notif = $_SESSION['notif_umum'];
    $type = $_SESSION['notif_umum_type'] ?? 'info';
    unset($_SESSION['notif_umum'], $_SESSION['notif_umum_type']);
    echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
            <i class='bi bi-" . ($type == 'success' ? 'check-circle' : 'exclamation-triangle') . "'></i> 
            {$notif}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

// Filter dan Search
$search = $_GET['search'] ?? '';
$merek_filter = $_GET['merek'] ?? '';

// PERUBAHAN: Tampilkan SEMUA mobil (status tersedia), termasuk yang dipesan
$sql = "SELECT m.*, u.nama as penjual_nama 
        FROM mobil m 
        LEFT JOIN users u ON m.penjual_id = u.id 
        WHERE m.status = 'tersedia'";

$params = [];

if ($search) {
    $sql .= " AND (m.merek LIKE ? OR m.model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($merek_filter) {
    $sql .= " AND m.merek = ?";
    $params[] = $merek_filter;
}

$sql .= " ORDER BY m.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mobil = $stmt->fetchAll();

// Ambil daftar merek
$stmt = $pdo->query("SELECT DISTINCT merek FROM mobil WHERE status = 'tersedia' ORDER BY merek");
$daftar_merek = $stmt->fetchAll();
?>

<style>
    .search-box {
        background: #f0f2f4;
        border-radius: 30px;
        padding: 10px 20px;
        border: none;
        width: 100%;
    }
    .search-box:focus {
        outline: none;
        background: #e8eaed;
    }
    .btn-search {
        background: #00a884;
        border: none;
        border-radius: 30px;
        padding: 10px 25px;
        color: white;
    }
    .btn-search:hover {
        background: #008f6b;
    }
    .car-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        margin-bottom: 20px;
        position: relative;
    }
    .car-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    }
    /* Hanya tampilkan pointer jika status tersedia */
    .car-card.clickable {
        cursor: pointer;
    }
    .car-card.not-clickable {
        cursor: not-allowed;
        opacity: 0.7;
    }
    .car-image {
        width: 100%;
        height: 180px;
        object-fit: cover;
        background-color: #e0e0e0;
    }
    .car-info {
        padding: 15px;
    }
    .car-title {
        font-size: 16px;
        font-weight: bold;
        color: #1a1a1a;
        margin-bottom: 5px;
    }
    .car-price {
        font-size: 18px;
        font-weight: bold;
        color: #00a884;
    }
    .car-link {
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .status-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: bold;
        z-index: 10;
    }
    .status-tersedia {
        background: #28a745;
        color: white;
    }
    .status-dipesan {
        background: #ffc107;
        color: #856404;
    }
    .status-terjual {
        background: #dc3545;
        color: white;
    }
    .overlay-dipesan {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        border-radius: 12px;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="bi bi-grid"></i> Katalog Mobil</h4>
</div>

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-8">
                <input type="text" name="search" class="search-box" placeholder="Cari mobil, merek, model..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="merek" class="form-select">
                    <option value="">Semua Merek</option>
                    <?php foreach($daftar_merek as $m): ?>
                    <option value="<?= $m['merek'] ?>" <?= $merek_filter == $m['merek'] ? 'selected' : '' ?>>
                        <?= $m['merek'] ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn-search w-100">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Mobil -->
<?php if(count($mobil) > 0): ?>
    <div class="row">
        <?php foreach($mobil as $m): ?>
        <?php 
        $is_available = ($m['status_booking'] == 'tersedia' && $m['stok'] > 0);
        $is_booked = ($m['status_booking'] == 'dipesan');
        ?>
        <div class="col-md-4 col-lg-3">
            <?php if($is_available): ?>
            <a href="detail_mobil.php?id=<?= $m['id'] ?>" class="car-link">
                <div class="car-card clickable">
                    <span class="status-badge status-tersedia">
                        ✓ Tersedia
                    </span>
                    <?php if($m['foto'] && $m['foto'] != 'no-image.jpg'): ?>
                        <img src="../uploads/<?= $m['foto'] ?>" class="car-image" alt="<?= $m['merek'] . ' ' . $m['model'] ?>">
                    <?php else: ?>
                        <div class="car-image d-flex align-items-center justify-content-center bg-light">
                            <i class="bi bi-car-front fs-1 text-muted"></i>
                        </div>
                    <?php endif; ?>
                    <div class="car-info">
                        <div class="car-title"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                        <div class="car-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                        <div class="d-flex justify-content-between mt-2">
                            <small><i class="bi bi-calendar"></i> <?= $m['tahun'] ?></small>
                            <small><i class="bi bi-gear"></i> <?= $m['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></small>
                        </div>
                    </div>
                </div>
            </a>
            <?php elseif($is_booked): ?>
            <div class="car-card not-clickable">
                <span class="status-badge status-dipesan">
                    ⏳ Sedang Dipesan
                </span>
                <div class="overlay-dipesan">
                    <span>Sedang Dipesan</span>
                </div>
                <?php if($m['foto'] && $m['foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= $m['foto'] ?>" class="car-image" alt="<?= $m['merek'] . ' ' . $m['model'] ?>" style="filter: blur(2px);">
                <?php else: ?>
                    <div class="car-image d-flex align-items-center justify-content-center bg-light" style="filter: blur(2px);">
                        <i class="bi bi-car-front fs-1 text-muted"></i>
                    </div>
                <?php endif; ?>
                <div class="car-info">
                    <div class="car-title"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                    <div class="car-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                    <div class="d-flex justify-content-between mt-2">
                        <small><i class="bi bi-calendar"></i> <?= $m['tahun'] ?></small>
                        <small><i class="bi bi-gear"></i> <?= $m['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></small>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="car-card not-clickable">
                <span class="status-badge status-terjual">
                    ✗ Terjual
                </span>
                <div class="overlay-dipesan">
                    <span>Terjual</span>
                </div>
                <?php if($m['foto'] && $m['foto'] != 'no-image.jpg'): ?>
                    <img src="../uploads/<?= $m['foto'] ?>" class="car-image" alt="<?= $m['merek'] . ' ' . $m['model'] ?>" style="filter: grayscale(100%);">
                <?php else: ?>
                    <div class="car-image d-flex align-items-center justify-content-center bg-light" style="filter: grayscale(100%);">
                        <i class="bi bi-car-front fs-1 text-muted"></i>
                    </div>
                <?php endif; ?>
                <div class="car-info">
                    <div class="car-title"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                    <div class="car-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                    <div class="d-flex justify-content-between mt-2">
                        <small><i class="bi bi-calendar"></i> <?= $m['tahun'] ?></small>
                        <small><i class="bi bi-gear"></i> <?= $m['transmisi'] == 'manual' ? 'Manual' : 'Otomatis' ?></small>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">
        <i class="bi bi-search fs-1"></i>
        <h5>Tidak ada mobil ditemukan</h5>
        <p>Coba ubah kata kunci pencarian Anda</p>
    </div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>