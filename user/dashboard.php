<?php
$title = 'Katalog Mobil';
require_once 'header.php';

// ========== PROSES OTOMATIS 1: HANGUS LEWAT 7 HARI ==========
$stmt = $pdo->prepare("
    SELECT id, mobil_id 
    FROM pesanan 
    WHERE status = 'menunggu_pembayaran'
    AND tanggal_pesanan < DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$expired_orders = $stmt->fetchAll();

$hangus_count = 0;
foreach ($expired_orders as $order) {
    try {
        $updatePesanan = $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?");
        $updatePesanan->execute([$order['id']]);
        
        $updateMobil = $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?");
        $updateMobil->execute([$order['mobil_id']]);
        
        $hangus_count++;
    } catch (Exception $e) {
        error_log("Error hanguskan pesanan ID {$order['id']}: " . $e->getMessage());
    }
}

// ========== PROSES OTOMATIS 2: PEMULIHAN MOBIL DITOLAK ADMIN ==========
$stmt = $pdo->prepare("
    SELECT DISTINCT mobil_id 
    FROM pesanan 
    WHERE status IN ('ditolak', 'batal')
");
$stmt->execute();
$rejected_orders = $stmt->fetchAll();

foreach ($rejected_orders as $rejected) {
    $checkActive = $pdo->prepare("
        SELECT COUNT(*) FROM pesanan 
        WHERE mobil_id = ? AND status IN ('menunggu_pembayaran', 'dibayar', 'selesai')
    ");
    $checkActive->execute([$rejected['mobil_id']]);
    
    if ($checkActive->fetchColumn() == 0) {
        $updateMobil = $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?");
        $updateMobil->execute([$rejected['mobil_id']]);
    }
}

if ($hangus_count > 0) {
    echo "<div class='alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4' role='alert'>
            <i class='bi bi-check-circle-fill me-2'></i> <strong>$hangus_count pesanan</strong> telah hangus otomatis karena melewati batas waktu 7 hari. Mobil kembali tersedia di katalog.
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

if (isset($_SESSION['notif_umum'])) {
    $notif = $_SESSION['notif_umum'];
    $type = $_SESSION['notif_umum_type'] ?? 'info';
    unset($_SESSION['notif_umum'], $_SESSION['notif_umum_type']);
    echo "<div class='alert alert-{$type} alert-dismissible fade show rounded-3 shadow-sm border-0 mb-4' role='alert'>
            <i class='bi bi-" . ($type == 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill') . " me-2'></i> 
            {$notif}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

// Filter dan Search
$search = $_GET['search'] ?? '';
$merek_filter = $_GET['merek'] ?? '';

// ========== QUERY MOBIL TERSEDIA ==========
$sql = "SELECT m.*, u.username as penjual_nama
        FROM mobil m 
        LEFT JOIN users u ON m.penjual_id = u.user_id 
        WHERE m.status = 'tersedia' AND m.stok > 0";

$params = [];
$conditions = [];

if ($search) {
    $conditions[] = "(m.merek LIKE ? OR m.model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($merek_filter) {
    $conditions[] = "m.merek = ?";
    $params[] = $merek_filter;
}

if (count($conditions) > 0) {
    $sql .= " AND " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY m.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mobil = $stmt->fetchAll();

// Unit unggulan untuk Hero Showcase (ambil mobil terbaru)
$featured_car = count($mobil) > 0 ? $mobil[0] : null;

// Ambil daftar merek
$stmt = $pdo->query("SELECT DISTINCT merek FROM mobil WHERE status = 'tersedia' ORDER BY merek");
$daftar_merek = $stmt->fetchAll();

// ========== STATISTIK RATING DINAMIS ==========
$total_mobil = count($mobil);
$stmt = $pdo->query("SELECT COUNT(*) as total FROM mobil WHERE status = 'tersedia' AND stok > 0");
$total_unit = $stmt->fetch()['total'];

$avg_rating = '0';
$total_rating = 0;
try {
    $stmt = $pdo->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM rating");
    $rating_data = $stmt->fetch();
    $avg_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : '0';
    $total_rating = $rating_data['total'] ?? 0;
} catch (Exception $e) {
    $avg_rating = '0';
    $total_rating = 0;
}

// ========== AMBIL DATA ULASAN & RATING ==========
$daftar_ulasan = [];
try {
    $sqlUlasan = "
        SELECT r.*, u.username, m.merek, m.model 
        FROM rating r
        LEFT JOIN users u ON (
            (CASE WHEN EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'rating' AND column_name = 'user_id') 
                  THEN r.user_id 
                  WHEN EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name = 'rating' AND column_name = 'pembeli_id') 
                  THEN r.pembeli_id 
                  ELSE r.id_user END) = u.user_id
        )
        LEFT JOIN mobil m ON r.mobil_id = m.id
        ORDER BY r.id DESC
        LIMIT 6
    ";
    $stmtUlasan = $pdo->query($sqlUlasan);
    $daftar_ulasan = $stmtUlasan->fetchAll();
} catch (Exception $e) {
    try {
        $stmtUlasan = $pdo->query("
            SELECT r.*, u.username, m.merek, m.model 
            FROM rating r
            JOIN users u ON r.user_id = u.user_id
            JOIN mobil m ON r.mobil_id = m.id
            ORDER BY r.id DESC LIMIT 6
        ");
        $daftar_ulasan = $stmtUlasan->fetchAll();
    } catch (Exception $ex) {
        $daftar_ulasan = [];
    }
}
?>

<style>
    /* ========== HERO SPLIT SHOWCASE (TERINSPIRASI REFERENSI EDITORIAL) ========== */
    .hero-showcase {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 24px;
        overflow: hidden;
        margin-bottom: 28px;
        box-shadow: var(--card-shadow);
    }

    .hero-left {
        background: #0e1118;
        padding: 46px 42px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
    }

    .hero-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        color: var(--accent);
        margin-bottom: 14px;
    }

    .hero-eyebrow::before {
        content: '';
        width: 22px;
        height: 2px;
        background: var(--accent);
        border-radius: 2px;
    }

    .hero-title {
        font-size: 2.35rem;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.18;
        letter-spacing: -0.7px;
        margin-bottom: 14px;
    }

    .hero-subtitle {
        font-size: 0.96rem;
        color: #9ca3af;
        line-height: 1.6;
        margin-bottom: 28px;
        max-width: 440px;
    }

    .btn-accent-pill {
        background: var(--accent);
        color: #ffffff;
        border: none;
        padding: 13px 28px;
        border-radius: 99px;
        font-weight: 700;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 20px rgba(249, 115, 22, 0.28);
    }

    .btn-accent-pill:hover {
        background: var(--accent-hover);
        color: #ffffff;
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(249, 115, 22, 0.38);
    }

    .btn-ghost-pill {
        background: rgba(255, 255, 255, 0.06);
        color: #f3f4f6;
        border: 1px solid rgba(255, 255, 255, 0.14);
        padding: 13px 24px;
        border-radius: 99px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.25s ease;
    }

    .btn-ghost-pill:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }

    .hero-right {
        position: relative;
        min-height: 340px;
        background: linear-gradient(145deg, #161b26 0%, #0b0d12 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .hero-right img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .hero-showcase:hover .hero-right img {
        transform: scale(1.04);
    }

    .featured-tag {
        position: absolute;
        bottom: 18px;
        left: 18px;
        right: 18px;
        background: rgba(11, 13, 18, 0.82);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 14px;
        padding: 12px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #ffffff;
    }

    /* ========== METRIC STRIP ========== */
    .metric-box {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: border-color 0.25s ease, transform 0.25s ease;
    }

    .metric-box:hover {
        border-color: var(--accent);
        transform: translateY(-3px);
    }

    .metric-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: var(--accent-soft);
        color: var(--accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .metric-val {
        font-size: 22px;
        font-weight: 800;
        color: var(--text-main);
        line-height: 1.2;
    }

    .metric-lbl {
        font-size: 12.5px;
        color: var(--text-muted);
        font-weight: 500;
    }

    /* ========== FILTER & SEARCH BAR ========== */
    .filter-bar {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 18px;
        padding: 14px;
        margin-bottom: 32px;
        box-shadow: var(--card-shadow);
    }

    .filter-input {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        color: var(--text-main);
        border-radius: 12px;
        padding: 11px 16px;
        font-size: 14px;
    }

    .filter-input:focus {
        border-color: var(--accent);
        outline: none;
        box-shadow: 0 0 0 3px var(--accent-soft);
    }

    /* ========== CAR CARD CLEAN ========== */
    .car-link {
        text-decoration: none;
        color: inherit;
        display: block;
        height: 100%;
    }

    .car-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 18px;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.3s ease, box-shadow 0.3s ease;
    }

    .car-card:hover {
        transform: translateY(-6px);
        border-color: var(--accent);
        box-shadow: var(--card-shadow);
    }

    .car-thumb {
        position: relative;
        height: 195px;
        background: var(--bg-input);
        overflow: hidden;
    }

    .car-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .car-card:hover .car-thumb img {
        transform: scale(1.06);
    }

    .car-badge-ready {
        position: absolute;
        top: 12px;
        left: 12px;
        background: rgba(11, 13, 18, 0.78);
        backdrop-filter: blur(6px);
        color: #4ade80;
        border: 1px solid rgba(74, 222, 128, 0.3);
        padding: 4px 11px;
        border-radius: 99px;
        font-size: 11px;
        font-weight: 700;
    }

    .car-body {
        padding: 18px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .car-name {
        font-size: 16.5px;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 4px;
    }

    .car-price {
        font-size: 19px;
        font-weight: 800;
        color: var(--accent);
        margin-bottom: 14px;
    }

    .car-specs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid var(--border-subtle);
    }

    .spec-chip {
        background: var(--bg-input);
        color: var(--text-muted);
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 600;
    }

    /* ========== REVIEW CARD ========== */
    .review-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 18px;
        padding: 22px;
        height: 100%;
        transition: border-color 0.25s ease, transform 0.25s ease;
    }

    .review-card:hover {
        border-color: var(--accent);
        transform: translateY(-4px);
    }

    .review-avatar {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: var(--accent-soft);
        color: var(--accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 16px;
    }

    .star-filled { color: #f59e0b; }
    .star-empty { color: var(--border-subtle); }

    @media (max-width: 768px) {
        .hero-left { padding: 32px 24px; }
        .hero-title { font-size: 1.8rem; }
        .hero-right { min-height: 230px; }
    }
</style>

<!-- HERO SPLIT SHOWCASE -->
<div class="hero-showcase reveal-up">
    <div class="row g-0">
        <div class="col-lg-6 hero-left">
            <div class="hero-eyebrow">Showroom Terverifikasi</div>
            <h1 class="hero-title">Temukan Mobil Bekas Berkualitas Tanpa Ragu.</h1>
            <p class="hero-subtitle">Setiap unit telah melalui inspeksi fisik menyeluruh dengan harga transparan dan proses transaksi yang aman dan terpercaya.</p>
            <div class="d-flex gap-2 flex-wrap">
                <a href="#daftarMobil" class="btn-accent-pill">
                    <i class="bi bi-search"></i> Jelajahi Katalog
                </a>
                <a href="penjualan.php" class="btn-ghost-pill">
                    <i class="bi bi-plus-lg"></i> Titip Jual Mobil
                </a>
            </div>
        </div>
        <div class="col-lg-6 hero-right">
            <?php if($featured_car && !empty($featured_car['foto']) && $featured_car['foto'] != 'no-image.jpg'): ?>
                <img src="../uploads/<?= htmlspecialchars($featured_car['foto']) ?>" alt="<?= htmlspecialchars($featured_car['merek'] . ' ' . $featured_car['model']) ?>">
                <a href="detail_mobil.php?id=<?= $featured_car['id'] ?>" class="featured-tag text-decoration-none">
                    <div>
                        <small style="color: var(--accent); font-weight: 700; font-size: 11px;">UNIT TERBARU</small>
                        <div class="fw-bold"><?= htmlspecialchars($featured_car['merek'] . ' ' . $featured_car['model']) ?> (<?= $featured_car['tahun'] ?>)</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold" style="color: var(--accent);">Rp <?= number_format($featured_car['harga'], 0, ',', '.') ?></div>
                        <small class="text-white-50" style="font-size: 11px;">Lihat Detail &rarr;</small>
                    </div>
                </a>
            <?php else: ?>
                <div class="text-center p-5 text-white-50">
                    <i class="bi bi-car-front display-3 d-block mb-2" style="color: var(--accent);"></i>
                    <span class="small">Koleksi unit pilihan siap menemani perjalanan Anda</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- METRIC STRIP -->
<div class="row g-3 mb-4 reveal-up">
    <div class="col-md-4">
        <div class="metric-box">
            <div class="metric-icon"><i class="bi bi-car-front-fill"></i></div>
            <div>
                <div class="metric-val"><?= number_format($total_mobil) ?> Unit</div>
                <div class="metric-lbl">Tersedia di Katalog</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-box">
            <div class="metric-icon"><i class="bi bi-star-fill"></i></div>
            <div>
                <div class="metric-val"><?= $avg_rating ?> / 5.0</div>
                <div class="metric-lbl">Rating Pembeli (<?= $total_rating ?> ulasan)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-box">
            <div class="metric-icon"><i class="bi bi-shield-check"></i></div>
            <div>
                <div class="metric-val"><?= number_format($total_unit) ?> Ready</div>
                <div class="metric-lbl">Lolos Inspeksi Fisik</div>
            </div>
        </div>
    </div>
</div>

<!-- SEARCH & FILTER BAR -->
<div class="filter-bar reveal-up" id="daftarMobil">
    <form method="GET" action="" class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="position-relative">
                <input type="text" name="search" class="form-control filter-input ps-4" placeholder="Cari merek atau tipe mobil (misal: Civic, Avanza)..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="merek" class="form-select filter-input">
                <option value="">Semua Merek</option>
                <?php foreach($daftar_merek as $m): ?>
                <option value="<?= htmlspecialchars($m['merek']) ?>" <?= $merek_filter == $m['merek'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['merek']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn-accent-pill w-100 justify-content-center py-2">
                <i class="bi bi-search"></i> Cari
            </button>
            <?php if($search || $merek_filter): ?>
            <a href="dashboard.php" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center px-3" style="border-radius: 99px;" title="Reset Filter">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- HEADER DAFTAR MOBIL -->
<div class="d-flex justify-content-between align-items-end mb-3 reveal-up">
    <div>
        <h5 class="fw-bold m-0" style="color: var(--text-main);">Unit Siap Dipinang</h5>
        <small style="color: var(--text-muted);">Pilih unit untuk melihat spesifikasi lengkap dan simulasi pembayaran</small>
    </div>
    <span class="small fw-semibold" style="color: var(--accent);"><?= count($mobil) ?> Mobil ditemukan</span>
</div>

<!-- GRID KATALOG MOBIL -->
<?php if(count($mobil) > 0): ?>
    <div class="row g-4 mb-5">
        <?php foreach($mobil as $idx => $m): ?>
        <div class="col-sm-6 col-lg-3 reveal-up" style="transition-delay: <?= ($idx % 4) * 70 ?>ms;">
            <a href="detail_mobil.php?id=<?= $m['id'] ?>" class="car-link">
                <div class="car-card">
                    <div class="car-thumb">
                        <span class="car-badge-ready">Tersedia</span>
                        <?php if(!empty($m['foto']) && $m['foto'] != 'no-image.jpg'): ?>
                            <img src="../uploads/<?= htmlspecialchars($m['foto']) ?>" alt="<?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?>">
                        <?php else: ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center">
                                <i class="bi bi-car-front fs-1 text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="car-body">
                        <div class="car-name"><?= htmlspecialchars($m['merek'] . ' ' . $m['model']) ?></div>
                        <div class="car-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                        <div class="car-specs">
                            <span class="spec-chip"><i class="bi bi-calendar3 me-1"></i><?= htmlspecialchars($m['tahun']) ?></span>
                            <span class="spec-chip"><i class="bi bi-gear me-1"></i><?= htmlspecialchars(ucfirst($m['transmisi'])) ?></span>
                            <span class="spec-chip"><i class="bi bi-person me-1"></i><?= htmlspecialchars($m['penjual_nama'] ?? 'Showroom') ?></span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card p-5 text-center mb-5 reveal-up">
        <i class="bi bi-car-front display-4 text-muted mb-2"></i>
        <h6 class="fw-bold" style="color: var(--text-main);">Belum Ada Unit yang Cocok</h6>
        <p class="text-muted small mb-0">Coba ubah kata kunci pencarian atau pilih merek lain.</p>
    </div>
<?php endif; ?>

<!-- SEKSI ULASAN & PENILAIAN PEMBELI -->
<div class="mt-5 pt-3 reveal-up">
    <div class="mb-4">
        <h5 class="fw-bold m-0" style="color: var(--text-main);">Pengalaman Pembeli</h5>
        <small style="color: var(--text-muted);">Ulasan asli dari pelanggan yang telah bertransaksi di MobilKu</small>
    </div>

    <?php if(count($daftar_ulasan) > 0): ?>
        <div class="row g-3">
            <?php foreach($daftar_ulasan as $idx => $u): ?>
            <div class="col-md-6 col-lg-4 reveal-up" style="transition-delay: <?= ($idx % 3) * 80 ?>ms;">
                <div class="review-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="review-avatar">
                                <?= strtoupper(substr($u['username'] ?? 'U', 0, 1)) ?>
                            </div>
                            <div>
                                <div class="fw-bold small" style="color: var(--text-main);"><?= htmlspecialchars($u['username'] ?? 'Pembeli') ?></div>
                                <div class="text-muted" style="font-size: 11.5px;">
                                    <?= htmlspecialchars(($u['merek'] ?? '') . ' ' . ($u['model'] ?? '')) ?>
                                </div>
                            </div>
                        </div>
                        <div class="small">
                            <?php 
                            $starVal = (int)($u['rating'] ?? 5);
                            for($star = 1; $star <= 5; $star++): 
                            ?>
                                <i class="bi bi-star-fill <?= $star <= $starVal ? 'star-filled' : 'star-empty' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <p class="text-muted small mb-0 lh-base">
                        <?= !empty($u['ulasan']) ? '"' . htmlspecialchars($u['ulasan']) . '"' : 'Memberikan penilaian ' . $starVal . ' bintang untuk unit ini.' ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card p-4 text-center">
            <p class="text-muted small mb-0">Belum ada ulasan pembeli saat ini.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>