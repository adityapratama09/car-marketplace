<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

$is_logged_in = isset($_SESSION['user_id']);

// Cek ID mobil
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

// Ambil detail mobil
$stmt = $pdo->prepare("
    SELECT m.*, u.username as penjual_nama, u.email as penjual_email, u.no_telp as penjual_telp
    FROM mobil m
    JOIN users u ON m.penjual_id = u.user_id
    WHERE m.id = ? AND m.status = 'tersedia'
");
$stmt->execute([$id]);
$mobil = $stmt->fetch();

if (!$mobil) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head><body style="background:#090b10;color:#fff;padding:40px;"><div class="container"><div class="alert alert-danger rounded-3 border-0 shadow-sm my-4">Mobil tidak ditemukan atau sudah terjual. <a href="index.php" class="alert-link">Kembali ke Katalog</a></div></div></body></html>';
    exit();
}

// URL relatif halaman ini untuk parameter redirect ke login.php
$current_url = 'detail_mobil.php?id=' . $id;
$login_redirect_url = 'login.php?redirect=' . urlencode($current_url);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?> — MobilKu Prestige</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --accent: #f97316;
            --accent-hover: #ea580c;
            --accent-soft: rgba(249, 115, 22, 0.14);
            --accent-glow: rgba(249, 115, 22, 0.28);
            --bg-base: #090b10;
            --bg-elevated: #11141d;
            --bg-surface: #141824;
            --bg-input: #0d1017;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --border-subtle: rgba(255, 255, 255, 0.08);
            --card-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
        }

        body.light-mode {
            --bg-base: #f4f5f7;
            --bg-elevated: #ffffff;
            --bg-surface: #ffffff;
            --bg-input: #f3f4f6;
            --text-main: #111827;
            --text-muted: #6b7280;
            --border-subtle: rgba(0, 0, 0, 0.08);
            --card-shadow: 0 12px 30px rgba(15, 23, 42, 0.07);
        }

        body {
            background-color: var(--bg-base);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        .text-muted {
            color: var(--text-muted) !important;
        }

        /* ========== GALERI & FOTO UNIT ========== */
        .gallery-frame {
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            margin-bottom: 24px;
            position: relative;
        }

        .car-detail-image {
            width: 100%;
            height: 360px;
            object-fit: cover;
            display: block;
            transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .gallery-frame:hover .car-detail-image {
            transform: scale(1.03);
        }

        /* ========== PANEL SPESIFIKASI & HARGA ========== */
        .editorial-box {
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 22px;
            padding: 26px;
            box-shadow: var(--card-shadow);
        }

        .price-sticky-box {
            position: sticky;
            top: 90px;
        }

        .car-price-tag {
            font-size: 2rem;
            font-weight: 800;
            color: var(--accent);
            letter-spacing: -0.6px;
            line-height: 1.2;
        }

        .pill-ready {
            background: rgba(34, 197, 94, 0.14);
            color: #4ade80;
            border: 1px solid rgba(34, 197, 94, 0.28);
            padding: 5px 13px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        body.light-mode .pill-ready {
            color: #16a34a;
        }

        /* GRID SPESIFIKASI */
        .spec-tile {
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 13px;
            height: 100%;
            transition: border-color 0.25s ease, transform 0.25s ease;
        }

        .spec-tile:hover {
            border-color: var(--accent);
            transform: translateY(-2px);
        }

        .spec-tile-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--accent-soft);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        /* KOTAK BIAYA BOOKING & PENJUAL */
        .booking-info-box {
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 16px 18px;
        }

        .seller-strip {
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .seller-avatar {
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
            flex-shrink: 0;
        }

        /* TOMBOL AKSI */
        .btn-amber-full {
            background: var(--accent);
            color: #ffffff;
            border: none;
            border-radius: 99px;
            padding: 14px 26px;
            font-size: 15px;
            font-weight: 700;
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            text-decoration: none;
            transition: all 0.25s ease;
            box-shadow: 0 8px 22px rgba(249, 115, 22, 0.3);
        }

        .btn-amber-full:hover {
            background: var(--accent-hover);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(249, 115, 22, 0.4);
        }

        .btn-back-soft {
            background: var(--bg-surface);
            color: var(--text-main);
            border: 1px solid var(--border-subtle);
            border-radius: 99px;
            padding: 9px 20px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.25s ease;
        }

        .btn-back-soft:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        @media (max-width: 768px) {
            .car-detail-image { height: 240px; }
            .car-price-tag { font-size: 1.65rem; }
        }
    </style>
</head>
<body>

<div class="container py-4">
    <!-- TOMBOL KEMBALI -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="index.php#daftarMobil" class="btn-back-soft">
            <i class="bi bi-arrow-left"></i> Kembali ke Katalog
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small">ID Unit: #<?= (int)$mobil['id'] ?></span>
            <?php if ($is_logged_in): ?>
                <a href="user/dashboard.php" class="btn-back-soft">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- KOLOM KIRI: FOTO & SPESIFIKASI -->
        <div class="col-lg-7">
            <div class="gallery-frame">
                <?php if(!empty($mobil['foto']) && $mobil['foto'] != 'no-image.jpg'): ?>
                    <img src="uploads/<?= htmlspecialchars($mobil['foto']) ?>" class="car-detail-image" alt="<?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?>">
                <?php else: ?>
                    <div class="text-center p-5 d-flex flex-column align-items-center justify-content-center" style="height: 320px; background: var(--bg-input);">
                        <i class="bi bi-car-front display-3 text-muted opacity-50 mb-2"></i>
                        <span class="text-muted small">Foto unit belum tersedia</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SPESIFIKASI KENDARAAN -->
            <div class="editorial-box">
                <h5 class="fw-bold mb-1" style="color: var(--text-main);">Spesifikasi Kendaraan</h5>
                <p class="text-muted small mb-4">Detail teknis dan kelengkapan unit kendaraan</p>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="bi bi-car-front-fill"></i></div>
                            <div>
                                <div class="text-muted" style="font-size: 11.5px;">Merek &amp; Model</div>
                                <div class="fw-bold" style="color: var(--text-main);"><?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="bi bi-calendar-event"></i></div>
                            <div>
                                <div class="text-muted" style="font-size: 11.5px;">Tahun Produksi</div>
                                <div class="fw-bold" style="color: var(--text-main);"><?= htmlspecialchars($mobil['tahun']) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="bi bi-gear-wide-connected"></i></div>
                            <div>
                                <div class="text-muted" style="font-size: 11.5px;">Transmisi</div>
                                <div class="fw-bold" style="color: var(--text-main);"><?= htmlspecialchars(strtolower($mobil['transmisi']) == 'manual' ? 'Manual' : 'Otomatis') ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="bi bi-fuel-pump-fill"></i></div>
                            <div>
                                <div class="text-muted" style="font-size: 11.5px;">Bahan Bakar</div>
                                <div class="fw-bold" style="color: var(--text-main);"><?= htmlspecialchars(!empty($mobil['bahan_bakar']) ? $mobil['bahan_bakar'] : 'Bensin') ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="bi bi-speedometer2"></i></div>
                            <div>
                                <div class="text-muted" style="font-size: 11.5px;">Kilometer (Odometer)</div>
                                <div class="fw-bold" style="color: var(--text-main);">
                                    <?= isset($mobil['kilometer']) && $mobil['kilometer'] > 0 ? number_format((int)$mobil['kilometer'], 0, ',', '.') . ' km' : '-' ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="bi bi-palette"></i></div>
                            <div>
                                <div class="text-muted" style="font-size: 11.5px;">Warna Unit</div>
                                <div class="fw-bold" style="color: var(--text-main);"><?= htmlspecialchars(!empty($mobil['warna']) ? $mobil['warna'] : '-') ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if(!empty($mobil['deskripsi'])): ?>
                    <hr class="my-4" style="border-color: var(--border-subtle);">
                    <h6 class="fw-bold mb-2" style="color: var(--text-main);">Deskripsi Kondisi Unit</h6>
                    <p class="text-muted lh-base mb-0 small"><?= nl2br(htmlspecialchars($mobil['deskripsi'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- KOLOM KANAN: HARGA & BOOKING -->
        <div class="col-lg-5">
            <div class="editorial-box price-sticky-box">
                <div class="mb-3">
                    <span class="pill-ready">
                        <i class="bi bi-check-circle-fill"></i> Unit Tersedia
                    </span>
                </div>

                <h3 class="fw-bold mb-2" style="color: var(--text-main); letter-spacing: -0.4px;">
                    <?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?>
                </h3>
                <div class="text-muted small mb-3">
                    Tahun <?= htmlspecialchars($mobil['tahun']) ?> &bull; <?= htmlspecialchars(ucfirst($mobil['transmisi'])) ?> &bull; <?= htmlspecialchars(!empty($mobil['bahan_bakar']) ? $mobil['bahan_bakar'] : 'Bensin') ?>
                </div>

                <div class="car-price-tag mb-4">Rp <?= number_format($mobil['harga'], 0, ',', '.') ?></div>

                <!-- INFO PENJUAL -->
                <div class="seller-strip mb-3">
                    <div class="seller-avatar">
                        <?= strtoupper(substr($mobil['penjual_nama'] ?? 'S', 0, 1)) ?>
                    </div>
                    <div>
                        <div class="text-muted" style="font-size: 11px;">Penjual / Showroom</div>
                        <div class="fw-bold small" style="color: var(--text-main);"><?= htmlspecialchars($mobil['penjual_nama']) ?></div>
                    </div>
                </div>

                <!-- BOX BIAYA BOOKING -->
                <div class="booking-info-box mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small fw-medium">Biaya Booking Fee</span>
                        <span class="fw-bold" style="color: var(--text-main);">Rp 500.000</span>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11.5px; line-height: 1.4;">
                        *Uang pemesanan untuk mengunci unit agar tidak dibeli pengguna lain selama masa pelunasan.
                    </div>
                </div>

                <?php if ($is_logged_in): ?>
                    <a href="user/buat_pesanan.php?id=<?= $mobil['id'] ?>" class="btn-amber-full">
                        <i class="bi bi-bag-check-fill"></i> Booking Unit Sekarang
                    </a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($login_redirect_url) ?>" class="btn-amber-full">
                        <i class="bi bi-box-arrow-in-right"></i> Mau pesan? Login terlebih dahulu
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    if (localStorage.getItem('theme') === 'light') {
        document.body.classList.add('light-mode');
    }
</script>
</body>
</html>