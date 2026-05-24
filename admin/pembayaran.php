<?php
$title = 'Pembayaran';
require_once 'header.php';

$tab_aktif = $_GET['tab'] ?? 'pembeli';

// ==================== DATA PEMBAYARAN DP 30% DARI PEMBELI ====================
if ($tab_aktif == 'pembeli') {
    $stmt = $pdo->prepare("
        SELECT 
            pay.*,
            p.kode_pesanan,
            p.tanggal_pesanan,
            p.total_harga as total_harga_pesanan,
            u.nama as pembeli_nama,
            u.email as pembeli_email,
            u.no_telp as pembeli_telp,
            m.merek,
            m.model,
            m.tahun,
            pen.nama as penjual_nama
        FROM pembayaran pay
        JOIN pesanan p ON pay.pesanan_id = p.id
        JOIN users u ON p.pembeli_id = u.id
        JOIN mobil m ON p.mobil_id = m.id
        JOIN users pen ON m.penjual_id = pen.id
        WHERE pay.status IN ('menunggu', 'menunggu_verifikasi', 'pending_konfirmasi')
        AND pay.jumlah_bayar > 500000
        ORDER BY pay.tanggal_bayar DESC
    ");
    $stmt->execute();
    $data_pembayaran = $stmt->fetchAll();
}

// ==================== DATA PEMBAYARAN KE PENJUAL ====================
else {
    $stmt = $pdo->prepare("
        SELECT 
            t.*,
            p.kode_pesanan,
            p.tanggal_pesanan,
            p.total_harga,
            u.nama as pembeli_nama,
            pen.nama as penjual_nama,
            pen.no_telp as penjual_telp,
            pen.email as penjual_email,
            m.merek,
            m.model,
            m.tahun
        FROM transaksi t
        JOIN pesanan p ON t.pesanan_id = p.id
        JOIN users u ON p.pembeli_id = u.id
        JOIN mobil m ON p.mobil_id = m.id
        JOIN users pen ON m.penjual_id = pen.id
        WHERE t.status = 'berhasil' AND t.pendapatan_penjual IS NULL
        ORDER BY p.tanggal_pesanan DESC
    ");
    $stmt->execute();
    $data_pembayaran = $stmt->fetchAll();
}

// Proses konfirmasi pembayaran DP dari PEMBELI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi_dari_pembeli'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $catatan_admin = $_POST['catatan_admin'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE pembayaran SET status = ?, catatan_admin = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $catatan_admin, $id]);
    
    if ($status == 'dikonfirmasi') {
        $stmt = $pdo->prepare("
            UPDATE pesanan p 
            JOIN pembayaran pay ON p.id = pay.pesanan_id 
            SET p.status = 'diproses' 
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        
        echo '<script>alert("✅ Pembayaran DP dikonfirmasi! Pesanan sedang diproses."); window.location.href="pembayaran.php?tab=pembeli";</script>';
    } else {
        echo '<script>alert("❌ Pembayaran DP ditolak!"); window.location.href="pembayaran.php?tab=pembeli";</script>';
    }
    exit();
}

// Proses pembayaran ke PENJUAL
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar_ke_penjual'])) {
    $id = $_POST['id'];
    $jumlah_bayar = $_POST['jumlah_bayar'];
    $metode = $_POST['metode'];
    $catatan = $_POST['catatan'] ?? '';
    
    $stmt = $pdo->prepare("
        UPDATE transaksi 
        SET pendapatan_penjual = ?, updated_at = NOW() 
        WHERE pesanan_id = ?
    ");
    $stmt->execute([$jumlah_bayar, $id]);
    
    $stmt = $pdo->prepare("
        INSERT INTO pembayaran (pesanan_id, metode_pembayaran, jumlah_bayar, catatan, status, tanggal_bayar) 
        VALUES (?, ?, ?, ?, 'dikonfirmasi', NOW())
    ");
    $stmt->execute([$id, $metode, $jumlah_bayar, $catatan]);
    
    echo '<script>alert("✅ Pembayaran ke PENJUAL berhasil!"); window.location.href="pembayaran.php?tab=penjual";</script>';
    exit();
}

// Cetak kwitansi
if (isset($_GET['kwitansi'])) {
    $id = $_GET['kwitansi'];
    $stmt = $pdo->prepare("
        SELECT pay.*, p.kode_pesanan, u.nama as pembeli_nama, m.merek, m.model
        FROM pembayaran pay
        JOIN pesanan p ON pay.pesanan_id = p.id
        JOIN users u ON p.pembeli_id = u.id
        JOIN mobil m ON p.mobil_id = m.id
        WHERE pay.id = ?
    ");
    $stmt->execute([$id]);
    $kwitansi = $stmt->fetch();
    
    if ($kwitansi) {
        echo "<!DOCTYPE html><html><head><title>Kwitansi DP</title><style>
            body{font-family:Arial;padding:50px}.kwitansi{border:1px solid #000;padding:20px;max-width:600px;margin:0 auto}
            .header{text-align:center;margin-bottom:30px}.title{font-size:24px;font-weight:bold}
            table{width:100%;border-collapse:collapse}td,th{padding:8px;border:1px solid #ddd}
            .signature{margin-top:50px;display:flex;justify-content:space-between}
        </style></head><body>
        <div class='kwitansi'><div class='header'><div class='title'>KWITANSI PEMBAYARAN DP</div><div>No: KW-" . date('Ymd') . "-" . $kwitansi['id'] . "</div></div>
        <p>Telah terima dari: <strong>{$kwitansi['pembeli_nama']}</strong></p>
        <p>Untuk pembayaran: DP 30% Mobil {$kwitansi['merek']} {$kwitansi['model']}</p>
        <tr><th>Jumlah</th><td>Rp " . number_format($kwitansi['jumlah_bayar'],0,',','.') . "</th></tr>
        <tr><th>Metode</th><td>{$kwitansi['metode_pembayaran']}</th></tr>
        <tr><th>Status</th><td>LUNAS</th></tr>
        <div class='signature'><div>Penerima,<br><br><br>(........................)</div>
        <div>Hormat Kami,<br><br><br>(Admin MobilKu)</div></div></div></body></html>";
        exit();
    }
}
?>

<style>
    .nav-tabs-custom .nav-link {
        color: #1e3c72;
        font-weight: 500;
        padding: 12px 25px;
        font-size: 16px;
    }
    .nav-tabs-custom .nav-link.active {
        background: #1e3c72;
        color: white;
        border-radius: 10px;
    }
    .nav-tabs-custom .nav-link i {
        margin-right: 8px;
    }
    .status-menunggu { background: #ffc107; color: #000; padding: 3px 10px; border-radius: 15px; font-size: 11px; }
    .status-dikonfirmasi { background: #28a745; color: #fff; padding: 3px 10px; border-radius: 15px; font-size: 11px; }
    .card-pembeli { border-left: 4px solid #17a2b8; }
    .card-penjual { border-left: 4px solid #28a745; }
    .total-card { background: #f8f9fc; border-radius: 10px; padding: 15px; margin-bottom: 15px; }
</style>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-credit-card"></i> Pembayaran</h5>
    </div>
    <div class="card-body">
        
        <ul class="nav nav-tabs nav-tabs-custom mb-4">
            <li class="nav-item">
                <a class="nav-link <?= $tab_aktif == 'pembeli' ? 'active' : '' ?>" href="?tab=pembeli">
                    <i class="bi bi-person"></i> PEMBELI <span class="badge bg-info">Verifikasi DP 30%</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab_aktif == 'penjual' ? 'active' : '' ?>" href="?tab=penjual">
                    <i class="bi bi-shop"></i> PENJUAL <span class="badge bg-success">Admin Bayar</span>
                </a>
            </li>
        </ul>
        
        <div class="alert alert-light mb-4">
            <div class="row text-center">
                <div class="col-md-6">
                    <i class="bi bi-arrow-right-circle fs-3 text-info"></i>
                    <h6 class="mt-2">TAB PEMBELI</h6>
                    <small>Pembeli upload bukti bayar DP 30% → Admin verifikasi</small>
                </div>
                <div class="col-md-6">
                    <i class="bi bi-arrow-left-circle fs-3 text-success"></i>
                    <h6 class="mt-2">TAB PENJUAL</h6>
                    <small>Admin bayar hasil penjualan ke penjual</small>
                </div>
            </div>
        </div>
        
        <!-- TAB PEMBELI (DP 30%) -->
        <?php if ($tab_aktif == 'pembeli'): ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6><i class="bi bi-person-badge"></i> Daftar Pembayaran DP 30% (PEMBELI → ADMIN)</h6>
                <span class="badge bg-info">Total: <?= count($data_pembayaran) ?> transaksi menunggu</span>
            </div>
            
            <?php if(count($data_pembayaran) > 0): ?>
                <div class="row">
                    <?php foreach($data_pembayaran as $p): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card card-pembeli h-100">
                            <div class="card-header bg-white">
                                <div class="d-flex justify-content-between">
                                    <span><i class="bi bi-receipt"></i> <strong><?= $p['kode_pesanan'] ?></strong></span>
                                    <span class="status-menunggu"><?= $p['status'] ?></span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-7">
                                        <small class="text-muted">PEMBELI</small>
                                        <div><strong><?= htmlspecialchars($p['pembeli_nama']) ?></strong></div>
                                        <small><?= $p['pembeli_email'] ?></small>
                                    </div>
                                    <div class="col-5">
                                        <small class="text-muted">MOBIL</small>
                                        <div><strong><?= $p['merek'] . ' ' . $p['model'] ?></strong></div>
                                        <small><?= $p['tahun'] ?></small>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">Metode Bayar</small>
                                        <div><?= strtoupper($p['metode_pembayaran']) ?></div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Jumlah DP</small>
                                        <div class="text-success fw-bold">Rp <?= number_format($p['jumlah_bayar'], 0, ',', '.') ?></div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">Total Harga Mobil</small>
                                    <div>Rp <?= number_format($p['total_harga_pesanan'], 0, ',', '.') ?></div>
                                </div>
                                <?php if($p['bukti_transfer']): ?>
                                <div class="mt-2">
                                    <a href="#" onclick="viewBukti('../uploads/<?= $p['bukti_transfer'] ?>')" class="btn btn-sm btn-outline-info">
                                        <i class="bi bi-image"></i> Lihat Bukti Transfer DP
                                    </a>
                                </div>
                                <?php endif; ?>
                                <div class="mt-3">
                                    <button class="btn btn-sm btn-primary" onclick="viewDetailPembeli(<?= htmlspecialchars(json_encode($p)) ?>)">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                    <button class="btn btn-sm btn-success" onclick="konfirmasiPembayaran(<?= $p['id'] ?>)">
                                        <i class="bi bi-check-circle"></i> Konfirmasi DP
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">Tidak ada pembayaran DP yang menunggu verifikasi</div>
            <?php endif; ?>
            
        <!-- TAB PENJUAL -->
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6><i class="bi bi-shop"></i> Daftar Pembayaran ke PENJUAL</h6>
                <span class="badge bg-success">Total: <?= count($data_pembayaran) ?> transaksi siap dibayar</span>
            </div>
            
            <?php if(count($data_pembayaran) > 0): ?>
                <div class="row">
                    <?php foreach($data_pembayaran as $t): 
                        $komisi = $t['total_harga'] * 0.1;
                        $pendapatan_penjual = $t['total_harga'] - $komisi;
                    ?>
                    <div class="col-md-6 mb-3">
                        <div class="card card-penjual h-100">
                            <div class="card-header bg-white">
                                <div class="d-flex justify-content-between">
                                    <span><i class="bi bi-receipt"></i> <strong><?= $t['kode_pesanan'] ?></strong></span>
                                    <span class="badge bg-success">SIAP DIBAYAR</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-7">
                                        <small class="text-muted">PENJUAL</small>
                                        <div><strong><?= htmlspecialchars($t['penjual_nama']) ?></strong></div>
                                        <small><?= $t['penjual_email'] ?></small>
                                    </div>
                                    <div class="col-5">
                                        <small class="text-muted">MOBIL</small>
                                        <div><strong><?= $t['merek'] . ' ' . $t['model'] ?></strong></div>
                                        <small>Pembeli: <?= $t['pembeli_nama'] ?></small>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row">
                                    <div class="col-4">
                                        <small class="text-muted">Total</small>
                                        <div>Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></div>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted">Komisi 10%</small>
                                        <div class="text-danger">Rp <?= number_format($komisi, 0, ',', '.') ?></div>
                                    </div>
                                    <div class="col-4">
                                        <small class="text-muted">Diterima</small>
                                        <div class="text-success fw-bold">Rp <?= number_format($pendapatan_penjual, 0, ',', '.') ?></div>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <button class="btn btn-sm btn-primary" onclick="viewDetailPenjual(<?= htmlspecialchars(json_encode($t)) ?>, <?= $pendapatan_penjual ?>, <?= $komisi ?>)">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                    <button class="btn btn-sm btn-success" onclick="bayarKePenjual(<?= $t['pesanan_id'] ?>, <?= $pendapatan_penjual ?>)">
                                        <i class="bi bi-cash-stack"></i> Bayar ke Penjual
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">Tidak ada pembayaran yang perlu dibayarkan ke penjual</div>
            <?php endif; ?>
        <?php endif; ?>
        
    </div>
</div>

<!-- Modal Detail Pembeli (DP) -->
<div class="modal fade" id="detailPembeliModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-person"></i> Detail Pembayaran DP 30%</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailPembeliContent"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Penjual -->
<div class="modal fade" id="detailPenjualModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-shop"></i> Detail Pembayaran ke Penjual</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailPenjualContent"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi DP -->
<div class="modal fade" id="konfirmasiPembeliModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Konfirmasi Pembayaran DP</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="konfirmasi_id">
                    <div class="mb-3">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="dikonfirmasi">✅ Konfirmasi - DP Valid</option>
                            <option value="ditolak">❌ Tolak - DP Tidak Valid</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Catatan Admin</label>
                        <textarea name="catatan_admin" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="konfirmasi_dari_pembeli" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Bayar ke Penjual -->
<div class="modal fade" id="bayarPenjualModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Bayar ke Penjual</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="bayar_id">
                    <input type="hidden" name="jumlah_bayar" id="bayar_jumlah">
                    <div class="mb-3">
                        <label>Metode Pembayaran</label>
                        <select name="metode" class="form-control">
                            <option value="transfer">Transfer Bank</option>
                            <option value="cash">Cash Tunai</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="No referensi transfer"></textarea>
                    </div>
                    <div class="alert alert-success">
                        <i class="bi bi-cash-stack"></i> Dana akan ditransfer ke rekening penjual.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="bayar_ke_penjual" class="btn btn-success">Bayar Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Preview Bukti Transfer -->
<div class="modal fade" id="buktiModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="background: rgba(0,0,0,0.85); border: none;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title text-white"><i class="bi bi-image"></i> Bukti Transfer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img id="buktiImage" src="" style="max-width: 100%; max-height: 450px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
            </div>
            <div class="modal-footer border-0 justify-content-center gap-2 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
                <a href="#" id="downloadBukti" class="btn btn-primary" download>
                    <i class="bi bi-download"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function viewDetailPembeli(data) {
    let buktiHtml = '';
    if (data.bukti_transfer) {
        buktiHtml = `<div class="text-center mt-2"><a href="#" onclick="viewBukti('../uploads/${data.bukti_transfer}')" class="btn btn-info">Lihat Bukti Transfer DP</a></div>`;
    }
    
    document.getElementById('detailPembeliContent').innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="total-card">
                    <h6><i class="bi bi-person"></i> Informasi Pembeli</h6>
                    <table class="table table-sm">
                        <tr><th>Nama</th><td>${data.pembeli_nama}</th></tr>
                        <tr><th>Email</th><td>${data.pembeli_email}</th></tr>
                        <tr><th>Telepon</th><td>${data.pembeli_telp || '-'}</th></tr>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="total-card">
                    <h6><i class="bi bi-car-front"></i> Informasi Mobil</h6>
                    <table class="table table-sm">
                        <tr><th>Mobil</th><td>${data.merek} ${data.model}</th></tr>
                        <td><th>Tahun</th><td>${data.tahun}</th></tr>
                        <tr><th>Penjual</th><td>${data.penjual_nama}</th></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="total-card">
            <h6><i class="bi bi-cash"></i> Detail Pembayaran DP 30%</h6>
            <table class="table table-sm">
                <tr><th>Kode Pesanan</th><td>${data.kode_pesanan}</th></tr>
                <td><th>Metode</th><td>${data.metode_pembayaran.toUpperCase()}</th></tr>
                <tr><th>Jumlah DP Dibayar</th><td class="text-success fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(data.jumlah_bayar)}</td></tr>
                <tr><th>Total Harga Mobil</th><td>Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga_pesanan)}</th></tr>
                </tr><th>Status</th><td><span class="status-menunggu">${data.status}</span></th></tr>
                ${data.catatan ? `<tr><th>Catatan</th><td>${data.catatan}</th>` : ''}
            </table>
        </div>
        ${buktiHtml}
    `;
    new bootstrap.Modal(document.getElementById('detailPembeliModal')).show();
}

function viewDetailPenjual(data, pendapatan, komisi) {
    document.getElementById('detailPenjualContent').innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <div class="total-card">
                    <h6><i class="bi bi-shop"></i> Informasi Penjual</h6>
                    <table class="table table-sm">
                        <td><th>Nama</th><td>${data.penjual_nama}</th></tr>
                        <tr><th>Email</th><td>${data.penjual_email}</th></tr>
                        <tr><th>Telepon</th><td>${data.penjual_telp || '-'}</th></tr>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="total-card">
                    <h6><i class="bi bi-car-front"></i> Informasi Transaksi</h6>
                    <table class="table table-sm">
                        <tr><th>Kode Pesanan</th><td>${data.kode_pesanan}</th></tr>
                        <tr><th>Mobil</th><td>${data.merek} ${data.model}</th></tr>
                        <tr><th>Pembeli</th><td>${data.pembeli_nama}</th></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="total-card">
            <h6><i class="bi bi-cash"></i> Detail Pembayaran ke Penjual</h6>
            <table class="table table-sm">
                <tr><th>Total Transaksi</th><td>Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga)}</th></tr>
                <td><th>Komisi (10%)</th><td class="text-danger">Rp ${new Intl.NumberFormat('id-ID').format(komisi)}</td></tr>
                <tr><th class="text-success">Diterima Penjual</th><td class="text-success fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(pendapatan)}</td></tr>
            </table>
        </div>
    `;
    new bootstrap.Modal(document.getElementById('detailPenjualModal')).show();
}

function konfirmasiPembayaran(id) {
    document.getElementById('konfirmasi_id').value = id;
    new bootstrap.Modal(document.getElementById('konfirmasiPembeliModal')).show();
}

function bayarKePenjual(id, jumlah) {
    document.getElementById('bayar_id').value = id;
    document.getElementById('bayar_jumlah').value = jumlah;
    new bootstrap.Modal(document.getElementById('bayarPenjualModal')).show();
}

function viewBukti(url) {
    document.getElementById('buktiImage').src = url;
    document.getElementById('downloadBukti').href = url;
    new bootstrap.Modal(document.getElementById('buktiModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>