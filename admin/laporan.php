<?php
$title = 'Laporan Transaksi';
require_once 'header.php';

// Filter tanggal
$tanggal_awal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');
$jenis_laporan = $_GET['jenis'] ?? 'pembeli';

// Laporan berdasarkan Pembeli
if ($jenis_laporan == 'pembeli') {
    $stmt = $pdo->prepare("
        SELECT 
            p.id as pesanan_id,
            p.kode_pesanan,
            p.tanggal_pesanan,
            p.total_harga,
            p.status as pesanan_status,
            u.username as pembeli_nama,
            u.email as pembeli_email,
            u.no_telp as pembeli_telp,
            m.merek,
            m.model,
            m.tahun,
            m.transmisi,
            pen.username as penjual_nama,
            pay.metode_pembayaran,
            pay.status as pembayaran_status,
            pay.tanggal_bayar,
            pay.jumlah_bayar
        FROM pesanan p
        JOIN users u ON p.pembeli_id = u.user_id
        JOIN mobil m ON p.mobil_id = m.id
        JOIN users pen ON m.penjual_id = pen.user_id
        LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
        WHERE DATE(p.tanggal_pesanan) BETWEEN ? AND ?
        ORDER BY p.tanggal_pesanan DESC
    ");
    $stmt->execute([$tanggal_awal, $tanggal_akhir]);
    $laporan = $stmt->fetchAll();
    
    $total_keseluruhan = 0;
    $total_selesai = 0;
    foreach ($laporan as $item) {
        $total_keseluruhan += $item['total_harga'];
        if ($item['pesanan_status'] == 'selesai') {
            $total_selesai++;
        }
    }
    $total_transaksi = count($laporan);
} 

// Laporan berdasarkan Penjual
else {
    $stmt = $pdo->prepare("
        SELECT 
            pen.user_id as penjual_id,
            pen.username as penjual_nama,
            pen.email as penjual_email,
            pen.no_telp as penjual_telp,
            COUNT(p.id) as total_pesanan,
            SUM(p.total_harga) as total_penjualan,
            SUM(CASE WHEN p.status = 'selesai' THEN p.total_harga ELSE 0 END) as pendapatan_selesai,
            SUM(CASE WHEN p.status = 'batal' THEN p.total_harga ELSE 0 END) as pendapatan_batal,
            COUNT(DISTINCT p.pembeli_id) as jumlah_pembeli,
            GROUP_CONCAT(DISTINCT m.merek ORDER BY m.merek SEPARATOR ', ') as merek_terjual
        FROM users pen
        LEFT JOIN mobil m ON pen.user_id = m.penjual_id
        LEFT JOIN pesanan p ON m.id = p.mobil_id AND DATE(p.tanggal_pesanan) BETWEEN ? AND ?
        WHERE pen.role = 'user' AND pen.user_id != 1
        GROUP BY pen.user_id
        ORDER BY total_penjualan DESC
    ");
    $stmt->execute([$tanggal_awal, $tanggal_akhir]);
    $laporan = $stmt->fetchAll();
    
    $total_keseluruhan = 0;
    $total_penjual_aktif = 0;
    foreach ($laporan as $item) {
        $total_keseluruhan += $item['total_penjualan'];
        if ($item['total_pesanan'] > 0) {
            $total_penjual_aktif++;
        }
    }
}
?>

<style>
    /* PANEL & FILTER TEMA EXPT DARK */
    .panel-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 20px;
    }

    /* NAV TABS BERSIH */
    .nav-tabs-clean {
        border-bottom: 1px solid var(--ex-border, #242736);
        gap: 6px;
        margin-bottom: 18px;
    }

    .nav-tabs-clean .nav-link {
        color: var(--ex-text-muted, #7c8296);
        border: none;
        border-bottom: 2px solid transparent;
        padding: 9px 16px;
        font-size: 13.5px;
        font-weight: 600;
        background: transparent;
        text-decoration: none;
    }

    .nav-tabs-clean .nav-link:hover {
        color: #ffffff;
    }

    .nav-tabs-clean .nav-link.active {
        color: var(--ex-purple, #8b84f8);
        border-bottom-color: var(--ex-purple, #8b84f8);
        background: transparent;
    }

    /* INPUT DARK */
    .input-dark {
        background-color: var(--ex-bg-input, #1d202b) !important;
        border: 1px solid var(--ex-border, #242736) !important;
        color: #f8fafc !important;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 13.5px;
    }

    .input-dark:focus {
        border-color: var(--ex-purple, #8b84f8) !important;
        box-shadow: none !important;
    }

    /* STAT ROW */
    .stat-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .stat-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 12px;
        padding: 16px 18px;
    }

    .stat-box .lbl {
        font-size: 11.5px;
        color: var(--ex-text-muted, #7c8296);
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .stat-box .num {
        font-size: 21px;
        font-weight: 700;
        line-height: 1.2;
    }

    .stat-box .sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 4px;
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

    .table-clean tfoot th {
        color: #ffffff !important;
        border-top: 1px solid var(--ex-border, #242736) !important;
        padding: 14px 10px;
        font-size: 13px;
    }

    /* BADGES */
    .badge-pill-status {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .st-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .st-danger  { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    .st-purple  { background: rgba(139, 132, 248, 0.18); color: #a5b4fc; }
    .st-neutral { background: rgba(148, 163, 184, 0.15); color: #94a3b8; }

    @media print {
        .sidebar, .top-bar, .no-print, .btn, .dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate {
            display: none !important;
        }
        body {
            background: #fff !important;
            color: #000 !important;
        }
        .panel-box, .stat-box {
            border: 1px solid #ccc !important;
            background: #fff !important;
        }
        .table-clean th, .table-clean td, .table-clean tfoot th {
            color: #000 !important;
        }
    }
</style>

<!-- HEADER LAPORAN TRANSAKSI -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold text-white m-0">Laporan Rekapitulasi Transaksi</h5>
        <small style="color: var(--ex-text-muted);">Analisis performa penjualan, transaksi konsumen, serta rekapitulasi performa penjual</small>
    </div>
    <span class="badge px-3 py-2" style="background: var(--ex-bg-card); border: 1px solid var(--ex-border); color: #cbd5e1; font-size: 12px;">
        Periode: <?= date('d/m/Y', strtotime($tanggal_awal)) ?> s/d <?= date('d/m/Y', strtotime($tanggal_akhir)) ?>
    </span>
</div>

<!-- FILTER & NAVIGASI -->
<div class="panel-box no-print">
    <ul class="nav nav-tabs nav-tabs-clean">
        <li class="nav-item">
            <a class="nav-link <?= $jenis_laporan == 'pembeli' ? 'active' : '' ?>" href="?jenis=pembeli&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>">
                Laporan Pembeli
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $jenis_laporan == 'penjual' ? 'active' : '' ?>" href="?jenis=penjual&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>">
                Laporan Penjual
            </a>
        </li>
    </ul>

    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="jenis" value="<?= htmlspecialchars($jenis_laporan) ?>">
        <div class="col-md-3">
            <label class="form-label text-secondary small">Tanggal Awal</label>
            <input type="date" name="tanggal_awal" class="form-control input-dark" value="<?= htmlspecialchars($tanggal_awal) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label text-secondary small">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" class="form-control input-dark" value="<?= htmlspecialchars($tanggal_akhir) ?>">
        </div>
        <div class="col-md-6 d-flex gap-2 flex-wrap">
            <button type="submit" class="btn-ex-purple btn-sm px-3 py-2">
                <i class="bi bi-search me-1"></i> Tampilkan
            </button>
            <button type="button" class="btn btn-sm btn-outline-light border-secondary px-3 py-2" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak
            </button>
            <button type="button" class="btn btn-sm btn-outline-success px-3 py-2" onclick="exportExcel()">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Excel
            </button>
        </div>
    </form>
</div>

<!-- LAPORAN PEMBELI -->
<?php if ($jenis_laporan == 'pembeli'): ?>

    <div class="stat-row">
        <div class="stat-box">
            <div class="lbl">Total Transaksi</div>
            <div class="num text-white"><?= number_format($total_transaksi) ?></div>
            <div class="sub">Pesanan masuk pada periode ini</div>
        </div>
        <div class="stat-box">
            <div class="lbl">Total Pendapatan</div>
            <div class="num" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></div>
            <div class="sub">Keseluruhan nilai transaksi</div>
        </div>
        <div class="stat-box">
            <div class="lbl">Transaksi Selesai</div>
            <div class="num" style="color: #4ade80;"><?= number_format($total_selesai) ?></div>
            <div class="sub">Pesanan sukses terkonfirmasi</div>
        </div>
    </div>

    <div class="panel-box">
        <div class="mb-3">
            <h6 class="fw-bold text-white m-0">Laporan Transaksi Pembeli</h6>
            <small style="color: var(--ex-text-muted);">Rincian pesanan pembelian mobil oleh konsumen</small>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-clean" id="laporanTable">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Kode Pesanan</th>
                        <th>Pembeli</th>
                        <th>Unit Mobil</th>
                        <th>Penjual</th>
                        <th>Tgl Pesan</th>
                        <th class="text-end">Total Harga</th>
                        <th class="text-center">Metode</th>
                        <th class="text-center">Status Pesanan</th>
                        <th class="text-center">Status Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($laporan as $row): ?>
                    <tr>
                        <td class="text-secondary text-center"><?= $no++ ?></td>
                        <td><strong style="color: var(--ex-purple, #8b84f8);">#<?= htmlspecialchars($row['kode_pesanan']) ?></strong></td>
                        <td>
                            <div class="fw-semibold text-white"><?= htmlspecialchars($row['pembeli_nama']) ?></div>
                            <small class="text-secondary"><?= htmlspecialchars($row['pembeli_email']) ?></small>
                        </td>
                        <td>
                            <div class="fw-semibold text-white"><?= htmlspecialchars($row['merek'] . ' ' . $row['model']) ?></div>
                            <small class="text-secondary">Thn: <?= $row['tahun'] ?> | <?= htmlspecialchars($row['transmisi']) ?></small>
                        </td>
                        <td class="text-white"><?= htmlspecialchars($row['penjual_nama']) ?></td>
                        <td><small class="text-secondary"><?= date('d/m/Y H:i', strtotime($row['tanggal_pesanan'])) ?></small></td>
                        <td class="text-end fw-semibold text-white">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <?php if($row['metode_pembayaran']): ?>
                                <span class="badge-pill-status st-purple"><?= strtoupper(htmlspecialchars($row['metode_pembayaran'])) ?></span>
                            <?php else: ?>
                                <span class="badge-pill-status st-neutral">Belum Bayar</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php
                            $st_class = 'st-warning';
                            if ($row['pesanan_status'] == 'selesai') $st_class = 'st-success';
                            elseif ($row['pesanan_status'] == 'batal' || $row['pesanan_status'] == 'dibatalkan') $st_class = 'st-danger';
                            ?>
                            <span class="badge-pill-status <?= $st_class ?>">
                                <?= strtoupper(htmlspecialchars($row['pesanan_status'])) ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php if($row['pembayaran_status']): ?>
                                <span class="badge-pill-status <?= $row['pembayaran_status'] == 'dikonfirmasi' ? 'st-success' : 'st-warning' ?>">
                                    <?= strtoupper(htmlspecialchars($row['pembayaran_status'])) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-secondary small">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-end">TOTAL KESELURUHAN:</th>
                        <th class="text-end" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></th>
                        <th colspan="3"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

<!-- LAPORAN PENJUAL -->
<?php else: ?>

    <div class="stat-row">
        <div class="stat-box">
            <div class="lbl">Total Penjualan</div>
            <div class="num" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></div>
            <div class="sub">Akumulasi penjualan seluruh seller</div>
        </div>
        <div class="stat-box">
            <div class="lbl">Penjual Aktif</div>
            <div class="num" style="color: #4ade80;"><?= number_format($total_penjual_aktif) ?></div>
            <div class="sub">Dari total <?= count($laporan) ?> penjual terdaftar</div>
        </div>
        <div class="stat-box">
            <div class="lbl">Rata-rata Penjualan</div>
            <div class="num text-white">Rp <?= number_format($total_keseluruhan / max(1, $total_penjual_aktif), 0, ',', '.') ?></div>
            <div class="sub">Per penjual aktif</div>
        </div>
    </div>

    <div class="panel-box">
        <div class="mb-3">
            <h6 class="fw-bold text-white m-0">Laporan Kinerja Penjual</h6>
            <small style="color: var(--ex-text-muted);">Rekapitulasi transaksi penjualan dan komisi per akun penjual</small>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-clean" id="laporanTable">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Penjual</th>
                        <th>Kontak</th>
                        <th class="text-center">Pesanan</th>
                        <th class="text-center">Pembeli</th>
                        <th>Merek Terjual</th>
                        <th class="text-end">Total Penjualan</th>
                        <th class="text-end">Selesai</th>
                        <th class="text-end">Batal</th>
                        <th class="text-end">Komisi (10%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach($laporan as $row): ?>
                    <tr>
                        <td class="text-secondary text-center"><?= $no++ ?></td>
                        <td><strong class="text-white"><?= htmlspecialchars($row['penjual_nama']) ?></strong></td>
                        <td>
                            <div class="text-white small"><?= htmlspecialchars($row['penjual_email']) ?></div>
                            <small class="text-secondary"><?= htmlspecialchars($row['penjual_telp'] ?? '-') ?></small>
                        </td>
                        <td class="text-center fw-semibold text-white"><?= number_format($row['total_pesanan']) ?></td>
                        <td class="text-center text-white"><?= number_format($row['jumlah_pembeli']) ?></td>
                        <td><small class="text-secondary"><?= htmlspecialchars($row['merek_terjual'] ?? '-') ?></small></td>
                        <td class="text-end fw-semibold text-white">Rp <?= number_format($row['total_penjualan'], 0, ',', '.') ?></td>
                        <td class="text-end text-success fw-semibold">Rp <?= number_format($row['pendapatan_selesai'], 0, ',', '.') ?></td>
                        <td class="text-end text-danger fw-semibold">Rp <?= number_format($row['pendapatan_batal'], 0, ',', '.') ?></td>
                        <td class="text-end fw-semibold" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($row['total_penjualan'] * 0.1, 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-end">TOTAL KESELURUHAN:</th>
                        <th class="text-end" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></th>
                        <th class="text-end text-success">Rp <?= number_format(array_sum(array_column($laporan, 'pendapatan_selesai')), 0, ',', '.') ?></th>
                        <th class="text-end text-danger">Rp <?= number_format(array_sum(array_column($laporan, 'pendapatan_batal')), 0, ',', '.') ?></th>
                        <th class="text-end" style="color: var(--ex-purple, #8b84f8);">Rp <?= number_format($total_keseluruhan * 0.1, 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

<?php endif; ?>

<script>
function exportExcel() {
    var table = document.getElementById('laporanTable');
    var html = table.outerHTML;
    var url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    var link = document.createElement('a');
    link.download = 'laporan_<?= htmlspecialchars($jenis_laporan) ?>_<?= date('Ymd') ?>.xls';
    link.href = url;
    link.click();
}

$(document).ready(function() {
    if ($.fn.DataTable) {
        $('#laporanTable').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            scrollX: true,
            pageLength: 25,
            order: []
        });
    }
});
</script>

<?php require_once 'footer.php'; ?>