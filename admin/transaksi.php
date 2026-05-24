<?php
$title = 'Manajemen Transaksi';
require_once 'header.php';

// ==================== HANDLE UPDATE STATUS PESANAN ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("SELECT mobil_id FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $mobil_id = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    if ($status == 'batal') {
        $stmt = $pdo->prepare("UPDATE mobil SET status = 'tersedia', stok = stok + 1 WHERE id = ?");
        $stmt->execute([$mobil_id]);
        echo '<script>alert("Pesanan dibatalkan! Status mobil dikembalikan ke tersedia."); window.location.href="transaksi.php";</script>';
        exit();
    }
    
    if ($status == 'selesai') {
        $stmt = $pdo->prepare("UPDATE mobil SET status = 'terjual' WHERE id = ?");
        $stmt->execute([$mobil_id]);
        $stmt = $pdo->prepare("UPDATE transaksi SET status = 'berhasil' WHERE pesanan_id = ?");
        $stmt->execute([$id]);
        echo '<script>alert("Pesanan selesai! Status mobil menjadi terjual."); window.location.href="transaksi.php";</script>';
        exit();
    }
    
    echo '<script>alert("Status pesanan berhasil diupdate!"); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE UPDATE STATUS PEMBAYARAN ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_pembayaran'])) {
    $id = $_POST['id'];
    $status = $_POST['status_pembayaran'];
    $stmt = $pdo->prepare("UPDATE pembayaran SET status = ? WHERE pesanan_id = ?");
    $stmt->execute([$status, $id]);
    
    if ($status == 'dikonfirmasi') {
        $stmt = $pdo->prepare("UPDATE pesanan SET status = 'dibayar' WHERE id = ?");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("UPDATE transaksi SET status = 'dp' WHERE pesanan_id = ?");
        $stmt->execute([$id]);
    }
    
    echo '<script>alert("Status pembayaran berhasil diupdate!"); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE PELUNASAN ====================
if (isset($_POST['lunaskan'])) {
    $id = $_POST['id'];
    $sisa_bayar = $_POST['sisa_bayar'];
    
    $stmt = $pdo->prepare("UPDATE transaksi SET status = 'berhasil' WHERE pesanan_id = ?");
    $stmt->execute([$id]);
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?");
    $stmt->execute([$id]);
    
    $stmt = $pdo->prepare("
        UPDATE mobil m 
        JOIN pesanan p ON m.id = p.mobil_id 
        SET m.status = 'terjual' 
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    
    echo '<script>alert("Pelunasan berhasil! Transaksi selesai."); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE KONFIRMASI REFUND ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi_refund'])) {
    $id = $_POST['id'];
    $alasan_refund = $_POST['alasan_refund'];
    
    $stmt = $pdo->prepare("UPDATE transaksi SET status = 'tidak_berhasil', catatan_refund = ? WHERE pesanan_id = ?");
    $stmt->execute([$alasan_refund, $id]);
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'batal', catatan = ? WHERE id = ?");
    $stmt->execute([$alasan_refund, $id]);
    
    $stmt = $pdo->prepare("
        UPDATE mobil m 
        JOIN pesanan p ON m.id = p.mobil_id 
        SET m.status = 'tersedia', m.stok = m.stok + 1 
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    
    echo '<script>alert("Refund berhasil diproses! Status mobil tersedia kembali."); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE HAPUS PESANAN ====================
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $stmt = $pdo->prepare("SELECT mobil_id FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $mobil_id = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($mobil_id) {
        $stmt = $pdo->prepare("UPDATE mobil SET status = 'tersedia', stok = stok + 1 WHERE id = ?");
        $stmt->execute([$mobil_id]);
    }
    
    echo '<script>alert("Pesanan dihapus! Status mobil dikembalikan ke tersedia."); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== AMBIL SEMUA DATA ====================
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        u.nama as pembeli_nama,
        u.email as pembeli_email,
        u.no_telp as pembeli_telp,
        u.alamat as pembeli_alamat,
        m.merek,
        m.model,
        m.tahun,
        m.warna,
        m.transmisi,
        m.harga as harga_mobil,
        m.foto as foto_mobil,
        m.status as status_booking,
        pen.nama as penjual_nama,
        pay.id as pembayaran_id,
        pay.metode_pembayaran,
        pay.jumlah_bayar,
        pay.status as status_pembayaran,
        pay.bukti_transfer,
        pay.tanggal_bayar,
        pay.catatan as catatan_pembayaran,
        t.id as transaksi_id,
        t.status as status_transaksi,
        t.sisa_pembayaran,
        t.tanggal_lunas,
        t.catatan_refund
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.id
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users pen ON m.penjual_id = pen.id
    LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
    LEFT JOIN transaksi t ON p.id = t.pesanan_id
    ORDER BY p.tanggal_pesanan DESC
");
$stmt->execute();
$transaksi = $stmt->fetchAll();
?>

<style>
    .status-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        display: inline-block;
    }
    .status-pending { background: #ffc107; color: #000; }
    .status-dikonfirmasi { background: #17a2b8; color: #fff; }
    .status-dibayar { background: #28a745; color: #fff; }
    .status-diproses { background: #fd7e14; color: #fff; }
    .status-selesai { background: #20c997; color: #fff; }
    .status-batal { background: #dc3545; color: #fff; }
    .status-booking { background: #ffc107; color: #000; }
    .status-berhasil { background: #28a745; color: #fff; }
    .status-dp { background: #17a2b8; color: #fff; }
    
    .booking-status-tersedia { background: #28a745; color: #fff; }
    .booking-status-dipesan { background: #ffc107; color: #000; }
    .booking-status-terjual { background: #dc3545; color: #fff; }
    
    .payment-status-menunggu { background: #ffc107; color: #000; }
    .payment-status-dikonfirmasi { background: #28a745; color: #fff; }
    .payment-status-ditolak { background: #dc3545; color: #fff; }
    
    .btn-delete { background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 5px; }
    .btn-delete:hover { background: #c82333; }
    .btn-lunas { background: #00a884; color: white; border: none; padding: 5px 10px; border-radius: 5px; }
    .btn-lunas:hover { background: #008f6b; }
    
    .detail-card { background: #f8f9fc; border-radius: 10px; padding: 15px; margin-bottom: 15px; }
</style>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> Manajemen Transaksi</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="transaksiTable">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Kode Pesanan</th>
                        <th>Pembeli</th>
                        <th>Mobil</th>
                        <th>Penjual</th>
                        <th>Total Harga</th>
                        <th>Booking Fee</th>
                        <th>Sisa Bayar</th>
                        <th>Status Booking</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($transaksi as $t): 
                        $sisa_bayar = ($t['total_harga'] - ($t['jumlah_bayar'] ?? 0));
                    ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td><strong><?= $t['kode_pesanan'] ?></strong></td>
                        <td>
                            <?= htmlspecialchars($t['pembeli_nama']) ?><br>
                            <small><?= $t['pembeli_email'] ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($t['merek'] . ' ' . $t['model']) ?><br>
                            <small>Tahun: <?= $t['tahun'] ?> | <?= $t['transmisi'] ?></small>
                        </td>
                        <td><?= htmlspecialchars($t['penjual_nama']) ?></td>
                        <td>Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($t['booking_fee'] ?? 500000, 0, ',', '.') ?></td>
                        <td>
                            <strong class="text-warning">Rp <?= number_format($sisa_bayar, 0, ',', '.') ?></strong>
                        </td>
                        <td>
                            <span class="status-badge booking-status-<?= $t['status_booking'] ?>">
                                <?= $t['status_booking'] == 'tersedia' ? 'Tersedia' : ($t['status_booking'] == 'dipesan' ? 'Dipesan' : 'Terjual') ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?= $t['status_transaksi'] ?? $t['status'] ?>">
                                <?= str_replace('_', ' ', $t['status_transaksi'] ?? $t['status']) ?>
                            </span>
                        </td>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-info" onclick="viewDetail(<?= htmlspecialchars(json_encode($t)) ?>)">
                                <i class="bi bi-eye"></i> Detail
                            </button>
                            <button class="btn btn-sm btn-primary" onclick="updateStatus(<?= $t['id'] ?>, '<?= $t['status'] ?>')" data-bs-toggle="modal" data-bs-target="#statusModal">
                                <i class="bi bi-pencil"></i> Status
                            </button>
                            <?php if($sisa_bayar > 0 && ($t['status_transaksi'] == 'dp' || $t['status'] == 'dibayar')): ?>
                            <button class="btn-lunas btn-sm" onclick="verifikasiPelunasan(<?= $t['id'] ?>, <?= $sisa_bayar ?>)">
                                <i class="bi bi-cash-stack"></i> Pelunasan
                            </button>
                            <?php endif; ?>
                            <button class="btn-delete btn-sm" onclick="if(confirm('Yakin hapus pesanan ini?')) window.location.href='?delete=<?= $t['id'] ?>'">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Detail Transaksi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Status -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="pesanan_id">
                    <div class="mb-3">
                        <label>Status Pesanan</label>
                        <select name="status" id="status_select" class="form-control">
                            <option value="pending">Pending</option>
                            <option value="booking">Booking</option>
                            <option value="dikonfirmasi">Dikonfirmasi</option>
                            <option value="dibayar">Dibayar</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="batal">Batal</option>
                        </select>
                    </div>
                    <div class="alert alert-warning" id="warningMsg" style="display:none;">
                        <i class="bi bi-info-circle"></i> Jika dibatalkan, status mobil akan kembali ke Tersedia.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_status" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Update Status Pembayaran -->
<div class="modal fade" id="pembayaranModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Status Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="bayar_id">
                    <div class="mb-3">
                        <label>Status Pembayaran</label>
                        <select name="status_pembayaran" id="status_bayar_select" class="form-control">
                            <option value="menunggu">Menunggu</option>
                            <option value="dikonfirmasi">Dikonfirmasi</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_pembayaran" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Pelunasan -->
<div class="modal fade" id="pelunasanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Konfirmasi Pelunasan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="bi bi-info-circle"></i> Pastikan Anda telah:
                    <ul class="mt-2">
                        <li>Menerima bukti pembayaran sisa dari pembeli</li>
                        <li><strong>Menyerahkan BPKB Asli kepada pembeli (offline)</strong></li>
                    </ul>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" id="pelunasan_id">
                    <input type="hidden" name="sisa_bayar" id="pelunasan_sisa">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="confirmBpkb" required>
                        <label class="form-check-label" for="confirmBpkb">
                            Saya sudah menyerahkan BPKB Asli kepada pembeli
                        </label>
                    </div>
                    <button type="submit" name="lunaskan" class="btn btn-success w-100" id="btnLunaskan" disabled>
                        Konfirmasi Pelunasan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Bukti -->
<div class="modal fade" id="buktiModal" tabindex="-1">
    <div class="modal-dialog modal-bukti">
        <div class="modal-content">
            <div class="modal-body p-0">
                <img id="buktiImage" src="">
            </div>
        </div>
    </div>
</div>

<script>
function viewDetail(data) {
    var pembayaranHtml = '';
    var sisaBayar = data.total_harga - (data.jumlah_bayar || 0);
    
    if (data.pembayaran_id) {
        var buktiHtml = data.bukti_transfer ? '<a href="#" onclick="viewBukti(\'../uploads/' + data.bukti_transfer + '\')"><img src="../uploads/' + data.bukti_transfer + '" style="max-width: 150px; border-radius: 8px;"></a>' : 'Tidak ada bukti';
        
        pembayaranHtml = `
            <div class="detail-card">
                <h6>Informasi Pembayaran</h6>
                <table class="table table-sm">
                    <tr><th>Metode</th><td>${data.metode_pembayaran || '-'}</td></tr>
                    <tr><th>Jumlah Dibayar</th><td>Rp ${new Intl.NumberFormat('id-ID').format(data.jumlah_bayar || 0)}</th></tr>
                    <tr><th>Sisa Pembayaran</th><td class="text-warning fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(sisaBayar)}</td></tr>
                    <tr><th>Status</th><td><span class="status-badge payment-status-${data.status_pembayaran || 'pending'}">${data.status_pembayaran || 'Belum bayar'}</span></th></tr>
                    <tr><th>Tanggal Bayar</th><td>${data.tanggal_bayar || '-'}</th></tr>
                    <tr><th>Bukti Transfer</th><td>${buktiHtml}</th></tr>
                </table>
                <button class="btn btn-sm btn-warning mt-2" onclick="updatePembayaran(${data.id}, '${data.status_pembayaran || 'menunggu'}')">
                    Update Status Pembayaran
                </button>
            </div>
        `;
    } else {
        pembayaranHtml = `<div class="detail-card"><p class="text-warning">Belum ada pembayaran</p></div>`;
    }
    
    var html = `
        <div class="row">
            <div class="col-md-6">
                <div class="detail-card">
                    <h6>Informasi Pembeli</h6>
                    <table class="table table-sm">
                        <tr><th>Nama</th><td>${data.pembeli_nama}</td></tr>
                        <tr><th>Email</th><td>${data.pembeli_email}</td></tr>
                        <tr><th>Telepon</th><td>${data.pembeli_telp || '-'}</td></tr>
                        <tr><th>Alamat</th><td>${data.pembeli_alamat || '-'}</td></tr>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-card">
                    <h6>Informasi Mobil</h6>
                    <table class="table table-sm">
                        <tr><th>Mobil</th><td>${data.merek} ${data.model} (${data.tahun})</th></tr>
                        <tr><th>Transmisi</th><td>${data.transmisi}</th></tr>
                        <tr><th>Penjual</th><td>${data.penjual_nama}</th></tr>
                        <tr><th>Harga</th><td>Rp ${new Intl.NumberFormat('id-ID').format(data.total_harga)}</th></tr>
                    </table>
                </div>
            </div>
        </div>
        ${pembayaranHtml}
    `;
    document.getElementById('detailContent').innerHTML = html;
    new bootstrap.Modal(document.getElementById('detailModal')).show();
}

function updateStatus(id, status) {
    document.getElementById('pesanan_id').value = id;
    document.getElementById('status_select').value = status;
    var warning = document.getElementById('warningMsg');
    warning.style.display = status == 'batal' ? 'block' : 'none';
}

function updatePembayaran(id, status) {
    document.getElementById('bayar_id').value = id;
    document.getElementById('status_bayar_select').value = status;
    new bootstrap.Modal(document.getElementById('pembayaranModal')).show();
}

function verifikasiPelunasan(id, sisa) {
    document.getElementById('pelunasan_id').value = id;
    document.getElementById('pelunasan_sisa').value = sisa;
    new bootstrap.Modal(document.getElementById('pelunasanModal')).show();
}

function viewBukti(url) {
    document.getElementById('buktiImage').src = url;
    new bootstrap.Modal(document.getElementById('buktiModal')).show();
}

document.getElementById('confirmBpkb')?.addEventListener('change', function(e) {
    let btn = document.getElementById('btnLunaskan');
    if (btn) btn.disabled = !e.target.checked;
});

$(document).ready(function() {
    $('#transaksiTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
        scrollX: true,
        pageLength: 25
    });
});
</script>

<?php require_once 'footer.php'; ?>