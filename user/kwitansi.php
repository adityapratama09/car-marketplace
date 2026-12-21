<?php
// user/kwitansi.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$id_bayar = (int)($_GET['id'] ?? 0);
if ($id_bayar <= 0) {
    die("ID pembayaran tidak valid.");
}

// Ambil data pembayaran + pesanan + pembeli + mobil
$stmt = $pdo->prepare("
    SELECT 
        pay.*,
        p.kode_pesanan,
        p.total_harga,
        p.booking_fee,
        p.pembeli_id,
        u.username AS pembeli_nama,
        u.email AS pembeli_email,
        u.no_telp AS pembeli_telp,
        u.alamat AS pembeli_alamat,
        m.merek,
        m.model,
        m.tahun
    FROM pembayaran pay
    JOIN pesanan p ON pay.pesanan_id = p.id
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    WHERE pay.id = ?
");
$stmt->execute([$id_bayar]);
$data = $stmt->fetch();

if (!$data) {
    die("Data kwitansi tidak ditemukan.");
}

// Cek hak akses: hanya pembeli terkait atau admin
$stmtRole = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
$stmtRole->execute([$_SESSION['user_id']]);
$role = $stmtRole->fetchColumn();

if ($role !== 'admin' && (int)$data['pembeli_id'] !== (int)$_SESSION['user_id']) {
    die("Anda tidak memiliki akses ke kwitansi ini.");
}

// Pastikan pembayaran sudah dikonfirmasi admin
$st = strtolower(trim($data['status'] ?? ''));
if (!in_array($st, ['dikonfirmasi', 'diterima', 'lunas'])) {
    die("Kwitansi belum tersedia karena pembayaran masih menunggu konfirmasi admin.");
}

$is_dp = (stripos($data['metode_pembayaran'], 'DP') !== false);
$judul_kwitansi = $is_dp ? 'KWITANSI PEMBAYARAN DP 30%' : 'KWITANSI PEMBAYARAN PELUNASAN';
$sisa = max(0, (float)$data['total_harga'] - (float)$data['jumlah_bayar']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($judul_kwitansi) ?> - <?= htmlspecialchars($data['kode_pembayaran']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; }
        .kwitansi-card { max-width: 760px; margin: 32px auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 36px 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); }
        .kwitansi-header { border-bottom: 2px solid #0f172a; padding-bottom: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-start; }
        .badge-lunas { border: 2px solid #16a34a; color: #16a34a; font-weight: 800; padding: 4px 12px; border-radius: 6px; font-size: 13px; letter-spacing: 1px; }
        .table-kwitansi th { width: 34%; color: #475569; font-weight: 600; padding: 8px 0; border-bottom: 1px dashed #e2e8f0; }
        .table-kwitansi td { padding: 8px 0; border-bottom: 1px dashed #e2e8f0; font-weight: 600; }
        .nominal-box { background: #f8fafc; border: 1.5px solid #0f172a; border-radius: 8px; padding: 14px 18px; margin: 22px 0; display: flex; justify-content: space-between; align-items: center; }
        .nominal-box .amount { font-size: 1.45rem; font-weight: 800; color: #ea580c; }
        @media print {
            body { background: #fff; }
            .kwitansi-card { margin: 0; border: none; box-shadow: none; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="kwitansi-card">
        <div class="no-print d-flex justify-content-between mb-4">
            <a href="pesanan_saya.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
        </div>

        <div class="kwitansi-header">
            <div>
                <h4 class="fw-bold m-0"><?= htmlspecialchars($judul_kwitansi) ?></h4>
                <small class="text-muted">PT MobilKu Indonesia &bull; No: <?= htmlspecialchars($data['kode_pembayaran']) ?></small>
            </div>
            <div class="text-end">
                <div class="badge-lunas">TERKONFIRMASI</div>
                <div class="small text-muted mt-1"><?= date('d/m/Y H:i', strtotime($data['tanggal_bayar'])) ?> WIB</div>
            </div>
        </div>

        <table class="table table-borderless table-kwitansi mb-0">
            <tr>
                <th>Telah Diterima Dari</th>
                <td><?= htmlspecialchars($data['pembeli_nama']) ?> (<?= htmlspecialchars($data['pembeli_email']) ?>)</td>
            </tr>
            <tr>
                <th>No. Telepon / Alamat</th>
                <td><?= htmlspecialchars($data['pembeli_telp'] ?: '-') ?> &bull; <?= htmlspecialchars($data['pembeli_alamat'] ?: '-') ?></td>
            </tr>
            <tr>
                <th>Kode Pesanan</th>
                <td>#<?= htmlspecialchars($data['kode_pesanan']) ?></td>
            </tr>
            <tr>
                <th>Unit Kendaraan</th>
                <td><?= htmlspecialchars($data['merek'] . ' ' . $data['model']) ?> (<?= htmlspecialchars($data['tahun']) ?>)</td>
            </tr>
            <tr>
                <th>Metode Pembayaran</th>
                <td><?= htmlspecialchars($data['metode_pembayaran']) ?></td>
            </tr>
            <?php if ($is_dp): ?>
            <tr>
                <th>Harga Total Unit</th>
                <td>Rp <?= number_format($data['total_harga'], 0, ',', '.') ?></td>
            </tr>
            <tr>
                <th>Sisa Pelunasan (70%)</th>
                <td>Rp <?= number_format($sisa, 0, ',', '.') ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <div class="nominal-box">
            <span class="fw-bold text-uppercase small">Jumlah Diterima</span>
            <span class="amount">Rp <?= number_format($data['jumlah_bayar'], 0, ',', '.') ?></span>
        </div>

        <div class="d-flex justify-content-between align-items-end mt-5 pt-3">
            <div class="small text-muted" style="max-width: 60%;">
                *Kwitansi ini sah dan diterbitkan otomatis oleh sistem setelah pembayaran diverifikasi admin.
                <?php if ($is_dp): ?>
                    <br>*Estimasi pengurusan STNK ±2 minggu dan BPKB ±2 bulan sejak tanggal DP.
                <?php endif; ?>
            </div>
            <div class="text-center">
                <div class="small text-muted mb-5">Admin Keuangan</div>
                <div class="fw-bold border-top border-dark pt-1 px-4">PT MobilKu Indonesia</div>
            </div>
        </div>
    </div>
</body>
</html>