<?php
ob_start();
$title = 'Detail Mobil';
require_once 'header.php';

// Cek ID mobil
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: dashboard.php');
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
    echo '<div class="alert alert-danger rounded-3 border-0 shadow-sm my-4"><i class="bi bi-exclamation-triangle-fill me-2"></i>Mobil tidak ditemukan atau sudah terjual.</div>';
    require_once 'footer.php';
    exit();
}
?>

<style>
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

<!-- TOMBOL KEMBALI -->
<div class="d-flex justify-content-between align-items-center mb-4 reveal-up">
    <a href="dashboard.php" class="btn-back-soft">
        <i class="bi bi-arrow-left"></i> Kembali ke Katalog
    </a>
    <span class="text-muted small">ID Unit: #<?= (int)$mobil['id'] ?></span>
</div>

<div class="row g-4">
    <!-- KOLOM KIRI: FOTO & SPESIFIKASI -->
    <div class="col-lg-7 reveal-up">
        <div class="gallery-frame">
            <?php if(!empty($mobil['foto']) && $mobil['foto'] != 'no-image.jpg'): ?>
                <img src="../uploads/<?= htmlspecialchars($mobil['foto']) ?>" class="car-detail-image" alt="<?= htmlspecialchars($mobil['merek'] . ' ' . $mobil['model']) ?>">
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
                            <div class="text-muted" style="font-size: 11.5px;">Merek & Model</div>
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
    <div class="col-lg-5 reveal-up" style="transition-delay: 100ms;">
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

            <a href="buat_pesanan.php?id=<?= $mobil['id'] ?>" class="btn-amber-full">
                <i class="bi bi-bag-check-fill"></i> Booking Unit Sekarang
            </a>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>