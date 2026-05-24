<?php
$title = 'Data Pesanan';
require_once 'header.php';

// PERBAIKAN OTOMATIS: Update status yang NULL atau kosong menjadi 'diproses'
$fix_stmt = $pdo->prepare("UPDATE pesanan SET status = 'diproses' WHERE status IS NULL OR status = ''");
$fix_stmt->execute();

// Handle Hapus Pesanan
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
    
    echo '<script>window.location.href = "pesanan.php?notif=deleted";</script>';
    exit();
}

// Handle Update Status Pesanan - TANPA HEADER()
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("SELECT status, mobil_id FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        echo '<script>window.location.href = "pesanan.php?notif=error";</script>';
        exit();
    }
    
    $old_status = $result['status'];
    $mobil_id = $result['mobil_id'];
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
    $update_result = $stmt->execute([$status, $id]);
    
    if ($update_result) {
        $notif = '';
        if ($status == 'dikonfirmasi') {
            if ($old_status != 'dikonfirmasi') {
                $pdo->prepare("UPDATE mobil SET status = 'dipesan', stok = GREATEST(stok - 1, 0) WHERE id = ?")->execute([$mobil_id]);
            }
            $notif = 'confirmed';
        } elseif ($status == 'diproses') {
            $notif = 'processing';
        } elseif ($status == 'ditolak') {
            if ($old_status == 'dikonfirmasi') {
                $pdo->prepare("UPDATE mobil SET status = 'tersedia', stok = stok + 1 WHERE id = ?")->execute([$mobil_id]);
            }
            $notif = 'rejected';
        } else {
            $notif = 'updated';
        }
        
        echo '<script>window.location.href = "pesanan.php?notif=' . $notif . '";</script>';
        exit();
    } else {
        echo '<script>window.location.href = "pesanan.php?notif=error";</script>';
        exit();
    }
}

// Ambil semua pesanan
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
        pen.nama as penjual_nama,
        pay.id as pembayaran_id,
        pay.metode_pembayaran,
        pay.jumlah_bayar,
        pay.status as status_pembayaran,
        pay.bukti_transfer,
        pay.tanggal_bayar,
        pay.catatan as catatan_pembayaran
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.id
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users pen ON m.penjual_id = pen.id
    LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
    ORDER BY p.tanggal_pesanan DESC
");
$stmt->execute();
$pesanan = $stmt->fetchAll();
?>

<style>
    .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        display: inline-block;
    }
    .status-dikonfirmasi { background: #17a2b8; color: #fff; }
    .status-diproses { background: #28a745; color: #fff; }
    .status-ditolak { background: #dc3545; color: #fff; }
    .status-menunggu { background: #ffc107; color: #000; }
    .status-unknown { background: #6c757d; color: #fff; }
    
    .info-label {
        font-size: 11px;
        text-transform: uppercase;
        color: #6c757d;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    .info-value {
        font-size: 14px;
        font-weight: 500;
        color: #2c3e50;
        margin-bottom: 12px;
    }
    .detail-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .divider {
        border-top: 1px solid #e9ecef;
        margin: 12px 0;
    }
</style>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-cart"></i> Data Pesanan</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="pesananTable">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%">ID</th>
                        <th style="width: 12%">Kode Pesanan</th>
                        <th style="width: 20%">Pembeli</th>
                        <th style="width: 20%">Mobil</th>
                        <th style="width: 12%">Penjual</th>
                        <th style="width: 10%">Tgl Pesan</th>
                        <th style="width: 10%">Total Harga</th>
                        <th style="width: 10%">Status</th>
                        <th style="width: 10%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pesanan as $p): ?>
                    <tr>
                        <td class="text-center"><?= $p['id'] ?></td>
                        <td><strong><?= $p['kode_pesanan'] ?></strong></td>
                        <td>
                            <?= htmlspecialchars($p['pembeli_nama']) ?><br>
                            <small class="text-muted"><?= $p['pembeli_email'] ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?><br>
                            <small class="text-muted"><?= $p['tahun'] ?> | <?= $p['transmisi'] ?></small>
                        </td>
                        <td><?= htmlspecialchars($p['penjual_nama']) ?></td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($p['tanggal_pesanan'])) ?></td>
                        <td class="text-end">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <?php 
                            $status = strtolower(trim($p['status'] ?? ''));
                            
                            if($status == 'dikonfirmasi') {
                                echo '<span class="status-badge status-dikonfirmasi">Dikonfirmasi</span>';
                            } elseif($status == 'diproses') {
                                echo '<span class="status-badge status-diproses">Diproses</span>';
                            } elseif($status == 'ditolak') {
                                echo '<span class="status-badge status-ditolak">Ditolak</span>';
                            } elseif(empty($status)) {
                                echo '<span class="status-badge status-menunggu">Menunggu</span>';
                            } else {
                                echo '<span class="status-badge status-unknown">' . htmlspecialchars($p['status']) . '</span>';
                            }
                            ?>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-info" onclick="viewDetail(<?= htmlspecialchars(json_encode($p)) ?>)">
                                <i class="bi bi-eye"></i> Detail
                            </button>
                            <button class="btn btn-sm btn-primary" onclick="openStatusModal(<?= $p['id'] ?>, '<?= $p['status'] ?>')">
                                <i class="bi bi-pencil"></i> Status
                            </button>
                        </div>
                     </tr>
                    <?php endforeach; ?>
                </tbody>
            　　
        </div>
    </div>
</div>

<!-- Modal Detail Pesanan -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Pesanan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Status -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Status Pesanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="statusForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="pesanan_id">
                    <div class="mb-3">
                        <label>Status Pesanan</label>
                        <select name="status" id="status_select" class="form-control">
                            <option value="diproses">Diproses</option>
                            <option value="dikonfirmasi">Dikonfirmasi</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="alert alert-warning" id="warningMsg" style="display:none;">
                        <i class="bi bi-info-circle"></i> 
                        <span id="warningText"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Simpan</button>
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
                <img id="buktiImage" src="" style="max-width: 100%; max-height: 450px; border-radius: 8px;">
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
$(document).ready(function() {
    // SweetAlert2 Notifikasi
    const urlParams = new URLSearchParams(window.location.search);
    const notif = urlParams.get('notif');
    
    if (notif === 'confirmed') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Pesanan DIKONFIRMASI! Status mobil berubah menjadi DIPESAN.',
            confirmButtonColor: '#28a745',
            confirmButtonText: 'OK',
            timer: 3000,
            showConfirmButton: true
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    } 
    else if (notif === 'processing') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Pesanan sedang DIPROSES.',
            confirmButtonColor: '#17a2b8',
            confirmButtonText: 'OK',
            timer: 2500
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    else if (notif === 'rejected') {
        Swal.fire({
            icon: 'warning',
            title: 'Pesanan Ditolak',
            text: 'Pesanan DITOLAK! Status mobil berubah menjadi TERSEDIA.',
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'OK',
            timer: 3000
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    else if (notif === 'updated') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Status pesanan berhasil diupdate.',
            confirmButtonColor: '#28a745',
            timer: 2000
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    else if (notif === 'deleted') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Pesanan berhasil dihapus!',
            confirmButtonColor: '#28a745',
            timer: 2000
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    else if (notif === 'error') {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: 'Terjadi kesalahan, silakan coba lagi!',
            confirmButtonColor: '#dc3545'
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    
    // DataTable
    $('#pesananTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
        },
        scrollX: true,
        pageLength: 25,
        order: [[0, 'desc']]
    });
});

function viewDetail(data) {
    var bookingFee = data.booking_fee || 500000;
    var totalHarga = data.total_harga;
    
    var statusClass = '';
    var statusText = '';
    if (data.status == 'dikonfirmasi') {
        statusClass = 'info';
        statusText = 'Dikonfirmasi';
    } else if (data.status == 'diproses') {
        statusClass = 'success';
        statusText = 'Diproses';
    } else if (data.status == 'ditolak') {
        statusClass = 'danger';
        statusText = 'Ditolak';
    } else {
        statusClass = 'secondary';
        statusText = data.status || 'Menunggu';
    }
    
    var paymentStatusColor = '';
    var paymentStatusText = '';
    var paymentMethod = '-';
    var paymentDate = '-';
    var paymentNote = '-';
    var buktiHtml = '<span class="text-muted">Belum ada pembayaran</span>';
    
    if (data.pembayaran_id && data.pembayaran_id > 0) {
        paymentMethod = data.metode_pembayaran || '-';
        paymentDate = data.tanggal_bayar ? new Date(data.tanggal_bayar).toLocaleString('id-ID') : '-';
        paymentNote = data.catatan_pembayaran || '-';
        
        if (data.status_pembayaran == 'dikonfirmasi') paymentStatusColor = 'success';
        else if (data.status_pembayaran == 'ditolak') paymentStatusColor = 'danger';
        else paymentStatusColor = 'warning';
        paymentStatusText = data.status_pembayaran || 'Belum';
        
        if (data.bukti_transfer) {
            buktiHtml = `<a href="#" onclick="viewBukti('../uploads/${data.bukti_transfer}')" class="btn btn-sm btn-outline-info"><i class="bi bi-image"></i> Lihat Bukti Transfer</a>`;
        } else {
            buktiHtml = '<span class="text-muted">Tidak ada bukti transfer</span>';
        }
    } else {
        paymentStatusText = 'Belum ada pembayaran';
        paymentStatusColor = 'secondary';
    }
    
    var html = `
        <div class="card detail-card">
            <div class="card-header" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white;">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Detail Lengkap Pesanan</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-label">Kode Pesanan</div>
                        <div class="info-value"><strong>${data.kode_pesanan}</strong></div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Tanggal Pesan</div>
                        <div class="info-value">${new Date(data.tanggal_pesanan).toLocaleString('id-ID')}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-label">Status Pesanan</div>
                        <div class="info-value"><span class="badge bg-${statusClass}">${statusText}</span></div>
                    </div>
                </div>
                
                <div class="divider"></div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-primary mb-2"><i class="bi bi-person-circle"></i> Informasi Pembeli</h6>
                        <div class="info-label">Nama</div>
                        <div class="info-value">${data.pembeli_nama || '-'}</div>
                        <div class="info-label">Email</div>
                        <div class="info-value">${data.pembeli_email || '-'}</div>
                        <div class="info-label">Telepon</div>
                        <div class="info-value">${data.pembeli_telp || '-'}</div>
                        <div class="info-label">Alamat</div>
                        <div class="info-value">${data.pembeli_alamat || '-'}</div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success mb-2"><i class="bi bi-car-front"></i> Informasi Mobil</h6>
                        <div class="info-label">Mobil</div>
                        <div class="info-value"><strong>${data.merek} ${data.model}</strong> (${data.tahun})</div>
                        <div class="info-label">Warna</div>
                        <div class="info-value">${data.warna || '-'}</div>
                        <div class="info-label">Transmisi</div>
                        <div class="info-value">${data.transmisi == 'manual' ? 'Manual' : 'Otomatis'}</div>
                        <div class="info-label">Penjual</div>
                        <div class="info-value">${data.penjual_nama || '-'}</div>
                        <div class="info-label">Harga Mobil</div>
                        <div class="info-value text-primary fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(totalHarga)}</div>
                    </div>
                </div>
                
                <div class="divider"></div>
                
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-info mb-2"><i class="bi bi-credit-card"></i> Pembayaran Booking Fee</h6>
                    </div>
                    <div class="col-md-4">
                        <div class="info-label">Metode</div>
                        <div class="info-value">${paymentMethod}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-label">Jumlah</div>
                        <div class="info-value text-success fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(bookingFee)}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-label">Status</div>
                        <div class="info-value"><span class="badge bg-${paymentStatusColor}">${paymentStatusText}</span></div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-label">Tanggal Bayar</div>
                        <div class="info-value">${paymentDate}</div>
                    </div>
                    <div class="col-md-8">
                        <div class="info-label">Bukti Transfer</div>
                        <div class="info-value">${buktiHtml}</div>
                    </div>
                    <div class="col-md-12">
                        <div class="info-label">Catatan Pembayaran</div>
                        <div class="info-value">${paymentNote}</div>
                    </div>
                </div>
                
                <div class="divider"></div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="info-label">Catatan Pesanan</div>
                        <div class="info-value">${data.catatan || '-'}</div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('detailContent').innerHTML = html;
    new bootstrap.Modal(document.getElementById('detailModal')).show();
}

function openStatusModal(id, status) {
    document.getElementById('pesanan_id').value = id;
    document.getElementById('status_select').value = status;
    
    var warning = document.getElementById('warningMsg');
    var warningText = document.getElementById('warningText');
    
    if (status == 'dikonfirmasi') {
        warning.style.display = 'block';
        warningText.innerHTML = 'Mengkonfirmasi pesanan akan mengubah status mobil menjadi DIPESAN.';
    } else if (status == 'ditolak') {
        warning.style.display = 'block';
        warningText.innerHTML = 'Menolak pesanan akan mengubah status mobil menjadi TERSEDIA.';
    } else {
        warning.style.display = 'none';
    }
    
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}

function viewBukti(url) {
    document.getElementById('buktiImage').src = url;
    document.getElementById('downloadBukti').href = url;
    new bootstrap.Modal(document.getElementById('buktiModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>