<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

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

$kode_pesanan = $_GET['kode'] ?? '';

if (empty($kode_pesanan)) {
    header("Location: pembayaran_pembeli.php");
    exit();
}

$sql = "
    SELECT 
        p.*,
        u.username as pembeli_nama,
        u.email as pembeli_email,
        u.no_telp as pembeli_telp,
        u.alamat as pembeli_alamat,
        m.merek,
        m.model,
        m.tahun,
        m.warna,
        m.transmisi,
        m.harga as harga_mobil,
        pen.username as penjual_nama,
        pen.email as penjual_email,
        pay.id as pembayaran_id,
        pay.kode_pembayaran,
        pay.metode_pembayaran,
        pay.jumlah_bayar,
        pay.bukti_transfer,
        pay.status as status_pembayaran,
        pay.tanggal_bayar,
        pay.catatan as catatan_pembayaran
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users pen ON m.penjual_id = pen.user_id
    LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
    WHERE p.kode_pesanan = ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$kode_pesanan]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    header("Location: pembayaran_pembeli.php");
    exit();
}

$title = "Detail Pesanan - " . $kode_pesanan;
require_once 'header.php';
?>

<style>
    .detail-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 24px;
    }

    .detail-top {
        background-color: var(--ex-bg-input, #1d202b);
        border-bottom: 1px solid var(--ex-border, #242736);
        padding: 18px 24px;
    }

    .section-block {
        padding: 20px 24px;
        border-bottom: 1px solid var(--ex-border, #242736);
    }

    .section-block:last-child {
        border-bottom: none;
    }

    .lbl-muted {
        font-size: 11px;
        text-transform: uppercase;
        color: var(--ex-text-muted, #7c8296);
        letter-spacing: 0.4px;
        margin-bottom: 4px;
    }

    .val-light {
        font-size: 14px;
        font-weight: 600;
        color: #f8fafc;
        margin-bottom: 12px;
    }

    .bukti-thumb {
        max-width: 280px;
        border-radius: 10px;
        border: 1px solid var(--ex-border, #242736);
        cursor: pointer;
        transition: opacity 0.2s;
    }

    .bukti-thumb:hover {
        opacity: 0.85;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold text-white m-0">Detail Pesanan & Pembayaran</h5>
        <small style="color: var(--ex-text-muted);">Rincian transaksi #<?= htmlspecialchars($pesanan['kode_pesanan']) ?></small>
    </div>
    <a href="pembayaran_pembeli.php" class="btn btn-sm btn-outline-secondary px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="detail-box">
    <div class="detail-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-white m-0"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></h5>
            <small style="color: var(--ex-text-muted);">Dibuat pada: <?= date('d/m/Y H:i', strtotime($pesanan['created_at'] ?? $pesanan['tanggal_pesanan'])) ?></small>
        </div>
        <div>
            <?php
            $st = $pesanan['status'];
            $badge_style = 'background: rgba(245, 158, 11, 0.15); color: #fbbf24;';
            if ($st == 'selesai') $badge_style = 'background: rgba(34, 197, 94, 0.15); color: #4ade80;';
            elseif ($st == 'diproses' || $st == 'dikonfirmasi') $badge_style = 'background: rgba(139, 132, 248, 0.18); color: #a5b4fc;';
            elseif ($st == 'dibatalkan' || $st == 'hangus') $badge_style = 'background: rgba(239, 68, 68, 0.15); color: #f87171;';
            ?>
            <span class="badge px-3 py-2" style="<?= $badge_style ?> font-size: 12px;">
                <?= strtoupper($st) ?>
            </span>
        </div>
    </div>

    <div class="section-block">
        <div class="row">
            <div class="col-md-4">
                <div class="lbl-muted">Pembeli</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['pembeli_nama']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Email</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['pembeli_email']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Telepon</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['pembeli_telp'] ?? '-') ?></div>
            </div>
            <div class="col-12">
                <div class="lbl-muted">Alamat Pengiriman</div>
                <div class="val-light mb-0"><?= htmlspecialchars($pesanan['pembeli_alamat'] ?? '-') ?></div>
            </div>
        </div>
    </div>

    <div class="section-block">
        <div class="row">
            <div class="col-md-4">
                <div class="lbl-muted">Unit Mobil</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['merek'] . ' ' . $pesanan['model']) ?> (<?= $pesanan['tahun'] ?>)</div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Warna / Transmisi</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['warna'] ?? '-') ?> / <?= htmlspecialchars($pesanan['transmisi']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Penjual</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['penjual_nama']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Harga Mobil</div>
                <div class="val-light mb-0" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($pesanan['harga_mobil'], 0, ',', '.') ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Jenis Pembayaran</div>
                <div class="val-light mb-0"><?= ucfirst($pesanan['jenis_pembayaran'] ?? 'Lunas') ?></div>
            </div>
        </div>
    </div>

    <div class="section-block">
        <div class="row">
            <div class="col-md-4">
                <div class="lbl-muted">Total Tagihan</div>
                <div class="val-light text-white">Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Jumlah Dibayar</div>
                <div class="val-light" style="color: #4ade80;">Rp <?= number_format($pesanan['jumlah_bayar'] ?? 0, 0, ',', '.') ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Status Pembayaran</div>
                <div class="val-light">
                    <?php if($pesanan['status_pembayaran'] == 'dikonfirmasi'): ?>
                        <span class="text-success">Dikonfirmasi</span>
                    <?php elseif($pesanan['status_pembayaran'] == 'menunggu'): ?>
                        <span class="text-warning">Menunggu Verifikasi</span>
                    <?php elseif($pesanan['status_pembayaran'] == 'ditolak'): ?>
                        <span class="text-danger">Ditolak</span>
                    <?php else: ?>
                        <span class="text-secondary">Belum ada pembayaran</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Metode & Kode Bayar</div>
                <div class="val-light"><?= strtoupper($pesanan['metode_pembayaran'] ?? '-') ?> / <?= $pesanan['kode_pembayaran'] ?? '-' ?></div>
            </div>
            <div class="col-md-4">
                <div class="lbl-muted">Tanggal Bayar</div>
                <div class="val-light"><?= $pesanan['tanggal_bayar'] ? date('d/m/Y H:i', strtotime($pesanan['tanggal_bayar'])) : '-' ?></div>
            </div>
            <?php if($pesanan['catatan_pembayaran']): ?>
            <div class="col-md-4">
                <div class="lbl-muted">Catatan Pembeli</div>
                <div class="val-light"><?= htmlspecialchars($pesanan['catatan_pembayaran']) ?></div>
            </div>
            <?php endif; ?>

            <?php if(!empty($pesanan['bukti_transfer'])): ?>
            <div class="col-12 mt-2">
                <div class="lbl-muted mb-2">Bukti Transfer</div>
                <?php 
                $file_name = $pesanan['bukti_transfer'];
                $img_src = '';
                if (file_exists('../uploads/bukti_transfer/' . $file_name)) {
                    $img_src = '../uploads/bukti_transfer/' . $file_name;
                } elseif (file_exists('../uploads/' . $file_name)) {
                    $img_src = '../uploads/' . $file_name;
                } elseif (file_exists('../' . $file_name)) {
                    $img_src = '../' . $file_name;
                } else {
                    $img_src = '../uploads/' . $file_name;
                }
                ?>
                <a href="<?= htmlspecialchars($img_src) ?>" target="_blank">
                    <img src="<?= htmlspecialchars($img_src) ?>" alt="Bukti Transfer" class="bukti-thumb">
                </a>
                <div class="mt-2">
                    <a href="<?= htmlspecialchars($img_src) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-arrows-fullscreen me-1"></i> Buka Ukuran Penuh
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>