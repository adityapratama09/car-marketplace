<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    die("ID pengiriman tidak valid.");
}

// Cek hak akses: Admin atau Kurir
$is_admin = (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin') || isset($_SESSION['admin_id']);
$kurir_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if (!$is_admin && !isset($_SESSION['kurir_id'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

// Query data surat jalan
$sql_base = "
    SELECT pg.*, 
           p.kode_pesanan, p.total_harga, p.jenis_pembayaran,
           u.username AS pembeli_nama, u.no_telp AS pembeli_telp, u.email AS pembeli_email,
           m.merek, m.model, m.tahun, m.warna,
           k.nama_lengkap AS kurir_nama, k.no_telepon AS kurir_telp, k.kendaraan, k.plat_nomor
    FROM pengiriman pg
    JOIN pesanan p ON pg.pesanan_id = p.id
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    LEFT JOIN kurir k ON pg.kurir_id = k.user_id
";

if ($is_admin) {
    $stmt = $pdo->prepare($sql_base . " WHERE pg.id = ?");
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare($sql_base . " WHERE pg.id = ? AND pg.kurir_id = ?");
    $stmt->execute([$id, $kurir_user_id]);
}

$data = $stmt->fetch();
if (!$data) {
    die("Data surat jalan tidak ditemukan atau Anda tidak memiliki akses.");
}

$tgl_cetak = date('d/m/Y H:i');
$tgl_kirim = !empty($data['tgl_diambil']) ? date('d/m/Y H:i', strtotime($data['tgl_diambil'])) : date('d/m/Y', strtotime($data['created_at']));
$status_label = [
    'menunggu_kurir'   => 'Menunggu Kurir',
    'dalam_perjalanan' => 'Dalam Perjalanan',
    'selesai'          => 'Selesai / Diterima',
    'ambil_sendiri'    => 'Ambil Sendiri di Showroom'
];
$status_teks = $status_label[$data['status']] ?? ucfirst(str_replace('_', ' ', $data['status']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan - <?= htmlspecialchars($data['kode_pengiriman']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1f2937;
            padding: 24px 0;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 36px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        }
        .header-doc {
            border-bottom: 3px double #1f2937;
            padding-bottom: 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #d97706;
            margin: 0;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h4 {
            font-weight: 800;
            margin: 0;
            letter-spacing: 1px;
        }
        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 14px 16px;
            height: 100%;
        }
        .info-box h6 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .table-unit th {
            background: #1f2937 !important;
            color: #ffffff !important;
            font-size: 12.5px;
            text-transform: uppercase;
        }
        .ttd-box {
            margin-top: 40px;
            text-align: center;
        }
        .ttd-space {
            height: 75px;
        }
        .ttd-name {
            font-weight: 700;
            border-top: 1px solid #1f2937;
            display: inline-block;
            min-width: 170px;
            padding-top: 4px;
        }
        .no-print {
            max-width: 820px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .sheet {
                box-shadow: none;
                border-radius: 0;
                padding: 10px 15px;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Tutup
    </button>
    <button onclick="window.print()" class="btn btn-warning btn-sm fw-bold">
        <i class="bi bi-printer"></i> Cetak / Simpan PDF
    </button>
</div>

<div class="sheet">
    <!-- KOP SURAT -->
    <div class="header-doc">
        <div>
            <h1 class="brand-title"><i class="bi bi-truck"></i> MOBILKU SHOWROOM</h1>
            <div class="small text-muted mt-1">
                Dokumen Resmi Pengiriman &amp; Serah Terima Unit<br>
                Dicetak pada: <?= $tgl_cetak ?> WIB
            </div>
        </div>
        <div class="doc-title">
            <h4>SURAT JALAN</h4>
            <div class="fw-bold text-primary"><?= htmlspecialchars($data['kode_pengiriman']) ?></div>
            <div class="small text-muted">Ref. Pesanan: #<?= htmlspecialchars($data['kode_pesanan']) ?></div>
        </div>
    </div>

    <!-- INFO PENERIMA & KURIR -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="info-box">
                <h6>Kepada / Penerima Unit</h6>
                <div class="fw-bold fs-6"><?= htmlspecialchars($data['pembeli_nama']) ?></div>
                <div class="small mt-1"><i class="bi bi-telephone"></i> <?= htmlspecialchars($data['pembeli_telp'] ?: '-') ?></div>
                <div class="small mt-1"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($data['alamat_pengiriman']) ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="info-box">
                <h6>Informasi Pengiriman &amp; Kurir</h6>
                <table class="table table-sm table-borderless mb-0 small">
                    <tr>
                        <td width="40%" class="text-muted p-0 pb-1">Nama Kurir</td>
                        <td class="p-0 pb-1 fw-bold">: <?= htmlspecialchars($data['kurir_nama'] ?: 'Belum Ditugaskan') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted p-0 pb-1">No. Telepon</td>
                        <td class="p-0 pb-1">: <?= htmlspecialchars($data['kurir_telp'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted p-0 pb-1">Armada / Plat</td>
                        <td class="p-0 pb-1">: <?= htmlspecialchars(($data['kendaraan'] ?: '-') . ' / ' . ($data['plat_nomor'] ?: '-')) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted p-0 pb-1">Tgl. Kirim</td>
                        <td class="p-0 pb-1">: <?= $tgl_kirim ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted p-0">Status</td>
                        <td class="p-0 fw-semibold">: <?= htmlspecialchars($status_teks) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- TABEL DETAIL UNIT -->
    <table class="table table-bordered table-unit mb-3">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="35%">Unit Kendaraan</th>
                <th width="15%" class="text-center">Tahun</th>
                <th width="15%" class="text-center">Warna</th>
                <th width="15%" class="text-center">No. Polisi</th>
                <th width="15%" class="text-center">Qty</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td>
                    <strong><?= htmlspecialchars($data['merek'] . ' ' . $data['model']) ?></strong><br>
                    <small class="text-muted">Pembayaran: <?= ucfirst(htmlspecialchars($data['jenis_pembayaran'] ?? 'Lunas')) ?></small>
                </td>
                <td class="text-center"><?= htmlspecialchars($data['tahun']) ?></td>
                <td class="text-center"><?= htmlspecialchars($data['warna'] ?? '-') ?></td>
                <td class="text-center"><?= htmlspecialchars($data['no_polisi'] ?? '-') ?></td>
                <td class="text-center fw-bold">1 Unit</td>
            </tr>
        </tbody>
    </table>

    <!-- CATATAN SERAH TERIMA -->
    <div class="small text-muted border rounded p-3 mb-2" style="background: #fffbeb; border-color: #fde68a !important;">
        <strong>Catatan Serah Terima:</strong>
        <ol class="mb-0 ps-3 mt-1">
            <li>Penerima wajib memeriksa kondisi fisik kendaraan, kunci, serta kelengkapan dokumen (STNK/BPKB sesuai kesepakatan) sebelum menandatangani surat jalan ini.</li>
            <li>Surat jalan yang telah ditandatangani menjadi bukti sah bahwa unit telah diserahkan dalam kondisi baik.</li>
        </ol>
    </div>

    <!-- TANDA TANGAN -->
    <div class="row ttd-box">
        <div class="col-4">
            <div class="small text-muted">Hormat Kami,<br>Admin Showroom</div>
            <div class="ttd-space"></div>
            <div class="ttd-name">Admin MobilKu</div>
        </div>
        <div class="col-4">
            <div class="small text-muted">Pengirim,<br>Kurir Pengantar</div>
            <div class="ttd-space"></div>
            <div class="ttd-name"><?= htmlspecialchars($data['kurir_nama'] ?: 'Kurir') ?></div>
        </div>
        <div class="col-4">
            <div class="small text-muted">Diterima Oleh,<br>Pembeli / Penerima</div>
            <div class="ttd-space"></div>
            <div class="ttd-name"><?= htmlspecialchars($data['pembeli_nama']) ?></div>
        </div>
    </div>
</div>

</body>
</html>