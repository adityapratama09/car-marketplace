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
            u.nama as pembeli_nama,
            u.email as pembeli_email,
            u.no_telp as pembeli_telp,
            m.merek,
            m.model,
            m.tahun,
            m.transmisi,
            pen.nama as penjual_nama,
            pay.metode_pembayaran,
            pay.status as pembayaran_status,
            pay.tanggal_bayar,
            pay.jumlah_bayar
        FROM pesanan p
        JOIN users u ON p.pembeli_id = u.id
        JOIN mobil m ON p.mobil_id = m.id
        JOIN users pen ON m.penjual_id = pen.id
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

// Laporan berdasarkan Penjual (PERBAIKAN)
else {
    $stmt = $pdo->prepare("
        SELECT 
            pen.id as penjual_id,
            pen.nama as penjual_nama,
            pen.email as penjual_email,
            pen.no_telp as penjual_telp,
            COUNT(p.id) as total_pesanan,
            SUM(p.total_harga) as total_penjualan,
            SUM(CASE WHEN p.status = 'selesai' THEN p.total_harga ELSE 0 END) as pendapatan_selesai,
            SUM(CASE WHEN p.status = 'batal' THEN p.total_harga ELSE 0 END) as pendapatan_batal,
            COUNT(DISTINCT p.pembeli_id) as jumlah_pembeli,
            GROUP_CONCAT(DISTINCT m.merek ORDER BY m.merek SEPARATOR ', ') as merek_terjual
        FROM users pen
        LEFT JOIN mobil m ON pen.id = m.penjual_id
        LEFT JOIN pesanan p ON m.id = p.mobil_id AND DATE(p.tanggal_pesanan) BETWEEN ? AND ?
        WHERE pen.role = 'user' AND pen.id != 1
        GROUP BY pen.id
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

<!-- Sisanya sama seperti kode Anda, tidak perlu diubah -->
<style>
    /* style sama seperti sebelumnya */
    .filter-box {
        background: white;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .laporan-header {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        color: white;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 15px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        border-left: 4px solid #1e3c72;
    }
    @media print {
        .sidebar, .top-bar, .filter-box, .btn, .dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate {
            display: none !important;
        }
        .main-content, .col-md-10, .col-md-9, .col-lg-10 {
            margin-left: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }
    }
</style>

<div class="filter-box">
    <div class="row align-items-center">
        <div class="col-md-12 mb-3">
            <ul class="nav nav-tabs">
                <li class="nav-item">
                    <a class="nav-link <?= $jenis_laporan == 'pembeli' ? 'active' : '' ?>" href="?jenis=pembeli&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>">
                        <i class="bi bi-person"></i> Laporan Pembeli
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $jenis_laporan == 'penjual' ? 'active' : '' ?>" href="?jenis=penjual&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>">
                        <i class="bi bi-shop"></i> Laporan Penjual
                    </a>
                </li>
            </ul>
        </div>
        <div class="col-md-12">
            <form method="GET" class="row g-3">
                <input type="hidden" name="jenis" value="<?= $jenis_laporan ?>">
                <div class="col-md-4">
                    <label>Tanggal Awal</label>
                    <input type="date" name="tanggal_awal" class="form-control" value="<?= $tanggal_awal ?>">
                </div>
                <div class="col-md-4">
                    <label>Tanggal Akhir</label>
                    <input type="date" name="tanggal_akhir" class="form-control" value="<?= $tanggal_akhir ?>">
                </div>
                <div class="col-md-4">
                    <label>&nbsp;</label>
                    <div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Tampilkan</button>
                        <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
                        <button type="button" class="btn btn-info" onclick="exportExcel()"><i class="bi bi-file-excel"></i> Export Excel</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- LAPORAN PEMBELI -->
<?php if ($jenis_laporan == 'pembeli'): ?>
<div class="laporan-header">
    <h4 class="mb-0"><i class="bi bi-person"></i> LAPORAN TRANSAKSI PEMBELI</h4>
    <small>Periode: <?= date('d/m/Y', strtotime($tanggal_awal)) ?> - <?= date('d/m/Y', strtotime($tanggal_akhir)) ?></small>
</div>

<div class="row mb-4">
    <div class="col-md-4"><div class="stat-card"><h6>Total Transaksi</h6><h3><?= number_format($total_transaksi) ?></h3><small>Pesanan</small></div></div>
    <div class="col-md-4"><div class="stat-card"><h6>Total Pendapatan</h6><h3>Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></h3><small>Keseluruhan</small></div></div>
    <div class="col-md-4"><div class="stat-card"><h6>Transaksi Selesai</h6><h3><?= number_format($total_selesai) ?></h3><small>Pesanan selesai</small></div></div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-striped" id="laporanTable">
        <thead class="table-dark">
            <tr><th>No</th><th>Kode Pesanan</th><th>Pembeli</th><th>Mobil</th><th>Penjual</th><th>Tgl Pesan</th><th>Total Harga</th><th>Metode Bayar</th><th>Status Pesanan</th><th>Status Bayar</th></tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach($laporan as $row): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $row['kode_pesanan'] ?></td>
                <td><?= htmlspecialchars($row['pembeli_nama']) ?><br><small><?= $row['pembeli_email'] ?></small></td>
                <td><?= htmlspecialchars($row['merek'] . ' ' . $row['model']) ?><br><small>Tahun: <?= $row['tahun'] ?> | <?= $row['transmisi'] ?></small></td>
                <td><?= htmlspecialchars($row['penjual_nama']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($row['tanggal_pesanan'])) ?></td>
                <td class="text-end">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                <td><?php if($row['metode_pembayaran']): ?><span class="badge bg-info"><?= $row['metode_pembayaran'] ?></span><?php else: ?><span class="badge bg-secondary">Belum bayar</span><?php endif; ?></td>
                <td><span class="badge bg-<?= $row['pesanan_status'] == 'selesai' ? 'success' : ($row['pesanan_status'] == 'batal' ? 'danger' : 'warning') ?>"><?= $row['pesanan_status'] ?></span></td>
                <td><?php if($row['pembayaran_status']): ?><span class="badge bg-<?= $row['pembayaran_status'] == 'dikonfirmasi' ? 'success' : 'warning' ?>"><?= $row['pembayaran_status'] ?></span><?php else: ?><span class="badge bg-secondary">-</span><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(count($laporan) == 0): ?><tr><td colspan="10" class="text-center">Tidak ada data transaksi</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><th colspan="6" class="text-end">TOTAL:</th><th class="text-end">Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></th><th colspan="3"></th></tr></tfoot>
    </table>
</div>

<!-- LAPORAN PENJUAL -->
<?php else: ?>
<div class="laporan-header">
    <h4 class="mb-0"><i class="bi bi-shop"></i> LAPORAN KINERJA PENJUAL</h4>
    <small>Periode: <?= date('d/m/Y', strtotime($tanggal_awal)) ?> - <?= date('d/m/Y', strtotime($tanggal_akhir)) ?></small>
</div>

<div class="row mb-4">
    <div class="col-md-4"><div class="stat-card"><h6>Total Penjualan</h6><h3>Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></h3><small>Keseluruhan</small></div></div>
    <div class="col-md-4"><div class="stat-card"><h6>Penjual Aktif</h6><h3><?= number_format($total_penjual_aktif) ?></h3><small>Dari <?= count($laporan) ?> Penjual</small></div></div>
    <div class="col-md-4"><div class="stat-card"><h6>Rata-rata Penjualan</h6><h3>Rp <?= number_format($total_keseluruhan / max(1, $total_penjual_aktif), 0, ',', '.') ?></h3><small>Per penjual aktif</small></div></div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-striped" id="laporanTable">
        <thead class="table-dark">
            <tr><th>No</th><th>Penjual</th><th>Kontak</th><th>Total Pesanan</th><th>Jumlah Pembeli</th><th>Merek Terjual</th><th>Total Penjualan</th><th>Selesai</th><th>Batal</th><th>Komisi (10%)</th></tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach($laporan as $row): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><strong><?= htmlspecialchars($row['penjual_nama']) ?></strong></td>
                <td><?= $row['penjual_email'] ?><br><small><?= $row['penjual_telp'] ?? '-' ?></small></td>
                <td class="text-center"><?= number_format($row['total_pesanan']) ?></td>
                <td class="text-center"><?= number_format($row['jumlah_pembeli']) ?></td>
                <td><?= htmlspecialchars($row['merek_terjual'] ?? '-') ?></td>
                <td class="text-end">Rp <?= number_format($row['total_penjualan'], 0, ',', '.') ?></td>
                <td class="text-end">Rp <?= number_format($row['pendapatan_selesai'], 0, ',', '.') ?></td>
                <td class="text-end">Rp <?= number_format($row['pendapatan_batal'], 0, ',', '.') ?></td>
                <td class="text-end">Rp <?= number_format($row['total_penjualan'] * 0.1, 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(count($laporan) == 0): ?><tr><td colspan="10" class="text-center">Tidak ada data penjual</td></tr><?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" class="text-end">TOTAL KESELURUHAN:</th>
                <th class="text-end">Rp <?= number_format($total_keseluruhan, 0, ',', '.') ?></th>
                <th class="text-end">Rp <?= number_format(array_sum(array_column($laporan, 'pendapatan_selesai')), 0, ',', '.') ?></th>
                <th class="text-end">Rp <?= number_format(array_sum(array_column($laporan, 'pendapatan_batal')), 0, ',', '.') ?></th>
                <th class="text-end">Rp <?= number_format($total_keseluruhan * 0.1, 0, ',', '.') ?></th>
            </tr>
        </tfoot>
    </table>
</div>
<?php endif; ?>

<script>
function exportExcel() {
    var table = document.getElementById('laporanTable');
    var html = table.outerHTML;
    var url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
    var link = document.createElement('a');
    link.download = 'laporan_<?= $jenis_laporan ?>_<?= date('Ymd') ?>.xls';
    link.href = url;
    link.click();
}

$(document).ready(function() {
    if ($.fn.DataTable) {
        $('#laporanTable').DataTable({
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            scrollX: true,
            pageLength: 25
        });
    }
});
</script>

<?php require_once 'footer.php'; ?>