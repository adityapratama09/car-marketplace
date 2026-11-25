<?php
// admin/pesanan.php
$title = 'Manajemen Pesanan & Refund';
require_once 'header.php'; // Pastikan file koneksi database $pdo sudah di-include di dalam header.php admin

// Proses Update Status Pesanan (Oleh Admin)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $pesanan_id = (int)$_POST['pesanan_id'];
    $status_baru = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
    if ($stmt->execute([$status_baru, $pesanan_id])) {
        echo "<script>window.location.href='pesanan.php?notif=updated';</script>";
        exit;
    }
}

// Proses Aksi Tanggapan Refund (Setuju / Tolak)
if (isset($_GET['action_refund']) && isset($_GET['id'])) {
    $refund_id = (int)$_GET['id'];
    $action = $_GET['action_refund'];
    
    // Ambil detail pesanan dan mobil terlebih dahulu
    $stmtRef = $pdo->prepare("SELECT mobil_id FROM pesanan WHERE id = ?");
    $stmtRef->execute([$refund_id]);
    $resRef = $stmtRef->fetch();
    
    if ($resRef) {
        $mobil_id = $resRef['mobil_id'];
        if ($action === 'setuju') {
            // Set status refund disetujui, batalkan pesanan, kembalikan stok mobil jadi tersedia
            $pdo->prepare("UPDATE pesanan SET refund_status = 'approved', status = 'batal' WHERE id = ?")->execute([$refund_id]);
            $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$mobil_id]);
        }
        echo "<script>window.location.href='pesanan.php?notif=updated';</script>";
        exit;
    }
}

// Proses Tolak Refund dengan Alasan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tolak_refund'])) {
    $refund_id = (int)$_POST['refund_id'];
    $alasan_tolak = trim($_POST['alasan_penolakan']);
    
    $stmt = $pdo->prepare("UPDATE pesanan SET refund_status = 'rejected', catatan = ? WHERE id = ?");
    $stmt->execute([$alasan_tolak, $refund_id]);
    echo "<script>window.location.href='pesanan.php?notif=updated';</script>";
    exit;
}

// Ambil Seluruh Data Pesanan Lengkap untuk Tabel Pesanan
$stmtPesanan = $pdo->query("
    SELECT p.*, m.merek, m.model, m.tahun, m.warna, m.transmisi,
           u.nama as pembeli_nama, u.email as pembeli_email, u.telepon as pembeli_telp, u.alamat as pembeli_alamat,
           pem.metode_pembayaran, pem.status as status_bayar, pem.jumlah_bayar, pem.tanggal_bayar, pem.bukti_transfer, pem.catatan as catatan_bayar
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users u ON p.pembeli_id = u.id
    LEFT JOIN pembayaran pem ON p.id = pem.pesanan_id
    ORDER BY p.tanggal_pesanan DESC
");
$all_pesanan = $stmtPesanan->fetchAll(PDO::FETCH_ASSOC);

// Ambil Khusus Data yang Mengajukan Refund untuk Tabel Refund
$stmtRefund = $pdo->query("
    SELECT p.*, m.merek, m.model, u.nama as pembeli_nama
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users u ON p.pembeli_id = u.id
    WHERE p.refund_status IS NOT NULL AND p.refund_status != ''
    ORDER BY p.tanggal_refund DESC
");
$all_refund = $stmtRefund->fetchAll(PDO::FETCH_ASSOC);
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css">

<style>
    .info-label { font-size: 11px; color: #888; text-transform: uppercase; font-weight: 600; }
    .info-value { font-size: 14px; color: #333; margin-bottom: 10px; }
    .divider { height: 1px; background: #eef0f2; margin: 15px 0; }
    .nav-tabs .nav-link { color: #495057; font-weight: 500; }
    .nav-tabs .nav-link.active { color: #00a884; font-weight: 600; border-bottom: 3px solid #00a884; }
</style>

<div class="container-fluid px-4 py-3">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex align-items-center">
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-folder-fill text-success me-2"></i> Data Pesanan & Refund</h5>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs mb-4" id="adminOrderTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="pesanan-tab" data-bs-toggle="tab" data-bs-target="#pesanan-pane" type="button" role="tab">
                        <i class="bi bi-cart-fill me-1"></i> Data Pesanan
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="refund-tab" data-bs-toggle="tab" data-bs-target="#refund-pane" type="button" role="tab">
                        <i class="bi bi-arrow-return-left me-1"></i> Pengajuan Refund
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="adminOrderTabContent">
                <div class="tab-pane fade show active" id="pesanan-pane" role="tabpanel" aria-labelledby="pesanan-tab">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" id="pesananTable" style="width:100%">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th>ID</th>
                                    <th>Kode Pesanan</th>
                                    <th>Pembeli</th>
                                    <th>Mobil</th>
                                    <th>Total Harga</th>
                                    <th>Dibayar</th>
                                    <th>Status</th>
                                    <th>Bukti</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($all_pesanan as $p): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><span class="fw-bold"><?= htmlspecialchars($p['kode_pesanan']) ?></span></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($p['pembeli_nama']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($p['pembeli_email']) ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?></div>
                                        <small class="text-muted"><?= $p['tahun'] ?> | <?= ucfirst($p['transmisi']) ?></small>
                                    </td>
                                    <td>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                                    <td class="text-success fw-bold">Rp <?= number_format($p['jumlah_bayar'] ?? 0, 0, ',', '.') ?></td>
                                    <td>
                                        <?php if ($p['status'] == 'selesai'): ?>
                                            <span class="badge bg-success">Selesai</span>
                                        <?php elseif ($p['status'] == 'dikonfirmasi'): ?>
                                            <span class="badge bg-info">Dikonfirmasi</span>
                                        <?php elseif ($p['status'] == 'ditolak'): ?>
                                            <span class="badge bg-danger">Ditolak</span>
                                        <?php elseif ($p['status'] == 'batal' || $p['status'] == 'hangus'): ?>
                                            <span class="badge bg-secondary"><?= ucfirst($p['status']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Diproses</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($p['bukti_transfer'])): ?>
                                            <span class="text-info small fw-bold">Ada</span>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" onclick="viewDetailBootstrap(this)"
                                                data-kode="<?= htmlspecialchars($p['kode_pesanan']) ?>"
                                                data-tanggal="<?= date('d M Y H:i', strtotime($p['tanggal_pesanan'])) ?>"
                                                data-status="<?= $p['status'] ?>"
                                                data-pembeli-nama="<?= htmlspecialchars($p['pembeli_nama']) ?>"
                                                data-pembeli-email="<?= htmlspecialchars($p['pembeli_email']) ?>"
                                                data-pembeli-telp="<?= htmlspecialchars($p['pembeli_telp'] ?? '-') ?>"
                                                data-pembeli-alamat="<?= htmlspecialchars($p['pembeli_alamat'] ?? '-') ?>"
                                                data-mobil="<?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?>"
                                                data-tahun="<?= $p['tahun'] ?>"
                                                data-warna="<?= htmlspecialchars($p['warna']) ?>"
                                                data-transmisi="<?= $p['transmisi'] ?>"
                                                data-total-harga="<?= $p['total_harga'] ?>"
                                                data-booking-fee="<?= $p['booking_fee'] ?>"
                                                data-metode="<?= htmlspecialchars($p['metode_pembayaran'] ?? '-') ?>"
                                                data-status-bayar="<?= htmlspecialchars($p['status_bayar'] ?? 'menunggu') ?>"
                                                data-jumlah-bayar="<?= $p['jumlah_bayar'] ?? 0 ?>"
                                                data-tanggal-bayar="<?= $p['tanggal_bayar'] ? date('d M Y H:i', strtotime($p['tanggal_bayar'])) : '-' ?>"
                                                data-bukti="<?= htmlspecialchars($p['bukti_transfer'] ?? '') ?>"
                                                data-catatan="<?= htmlspecialchars($p['catatan_bayar'] ?? '') ?>">
                                                <i class="bi bi-eye"></i> Detail
                                            </button>
                                            <button type="button" class="btn btn-success text-white" onclick="openStatusModal(<?= $p['id'] ?>, '<?= $p['status'] ?>')">
                                                <i class="bi bi-pencil-square"></i> Status
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="refund-pane" role="tabpanel" aria-labelledby="refund-tab">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" id="refundTable" style="width:100%">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Pembeli</th>
                                    <th>Mobil</th>
                                    <th>Alasan Refund</th>
                                    <th>Tanggal Pengajuan</th>
                                    <th>Status Refund</th>
                                    <th class="text-center">Aksi Konfirmasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_refund as $r): ?>
                                <tr>
                                    <td><span class="fw-bold"><?= htmlspecialchars($r['kode_pesanan']) ?></span></td>
                                    <td><?= htmlspecialchars($r['pembeli_nama']) ?></td>
                                    <td><?= htmlspecialchars($r['merek'] . ' ' . $r['model']) ?></td>
                                    <td><span class="text-muted italic">"<?= htmlspecialchars($r['alasan_refund'] ?? '-') ?>"</span></td>
                                    <td><?= $r['tanggal_refund'] ? date('d/m/Y H:i', strtotime($r['tanggal_refund'])) : '-' ?></td>
                                    <td>
                                        <?php if ($r['refund_status'] == 'approved'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Disetujui</span>
                                        <?php elseif ($r['refund_status'] == 'rejected'): ?>
                                            <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Ditolak</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($r['refund_status'] == 'pending'): ?>
                                            <a href="?action_refund=setuju&id=<?= $r['id'] ?>" class="btn btn-sm btn-success text-white" onclick="return confirm('Setujui refund pengembalian dana ini?')">
                                                <i class="bi bi-check-lg"></i> Setuju
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="showTolakRefundModal(<?= $r['id'] ?>)">
                                                <i class="bi bi-x-lg"></i> Tolak
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">Selesai diproses</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold"><i class="bi bi-info-circle me-2"></i> Rincian Lembar Data Pesanan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                </div>
            <div class="modal-footer table-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup Jendela</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i> Ubah Status Pesanan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="pesanan_id" id="pesanan_id">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Pilih Status Baru</label>
                        <select name="status" id="status_select" class="form-select">
                            <option value="diproses">Diproses (Menunggu)</option>
                            <option value="dikonfirmasi">Dikonfirmasi (Lunas Booking)</option>
                            <option value="selesai">Selesai (Lunas Total)</option>
                            <option value="ditolak">Ditolak</option>
                            <option value="batal">Dibatalkan</option>
                            <option value="hangus">Hangus</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_status" class="btn btn-success btn-sm text-white">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="tolakRefundModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle me-2"></i> Penolakan Pengajuan Refund</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="refund_id" id="tolakRefundId">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="alasan_penolakan" class="form-control" rows="3" required placeholder="Tuliskan alasan mengapa admin menolak pengajuan dana refund pembeli..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tolak_refund" class="btn btn-danger btn-sm text-white">Tolak Refund</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    // Inisialisasi DataTables Tanpa Pemanggilan Berkas JSON Bahasa dari Luar (Menghindari CORS Error)
    $('#pesananTable').DataTable({
        "pageLength": 10,
        "language": {
            "search": "Cari Pesanan:",
            "lengthMenu": "Tampilkan _MENU_ data",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            "paginate": {
                "next": "Kanan",
                "previous": "Kiri"
            }
        }
    });
    
    $('#refundTable').DataTable({
        "pageLength": 10,
        "language": {
            "search": "Cari Pengajuan:",
            "lengthMenu": "Tampilkan _MENU_ data",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data"
        }
    });
});

// Sistem Notifikasi SweetAlert Otomatis Sukses Merubah Status
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('notif') === 'updated') {
        Swal.fire({
            title: 'Berhasil!',
            text: 'Tindakan data database pesanan diperbarui.',
            icon: 'success',
            confirmButtonColor: '#00a884',
            timer: 2500
        });
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});

function viewDetailBootstrap(button) {
    var kode = button.getAttribute('data-kode');
    var tanggal = button.getAttribute('data-tanggal');
    var status = button.getAttribute('data-status');
    var pembeliNama = button.getAttribute('data-pembeli-nama');
    var pembeliEmail = button.getAttribute('data-pembeli-email');
    var pembeliTelp = button.getAttribute('data-pembeli-telp');
    var pembeliAlamat = button.getAttribute('data-pembeli-alamat');
    var mobil = button.getAttribute('data-mobil');
    var tahun = button.getAttribute('data-tahun');
    var warna = button.getAttribute('data-warna');
    var transmisi = button.getAttribute('data-transmisi') === 'manual' ? 'Manual' : 'Otomatis';
    var totalHarga = parseFloat(button.getAttribute('data-total-harga')) || 0;
    var bookingFee = parseFloat(button.getAttribute('data-booking-fee')) || 500000;
    var metode = button.getAttribute('data-metode') || '-';
    var statusBayar = button.getAttribute('data-status-bayar') || 'menunggu';
    var jumlahBayar = parseFloat(button.getAttribute('data-jumlah-bayar')) || 0;
    var tanggalBayar = button.getAttribute('data-tanggal-bayar');
    var bukti = button.getAttribute('data-bukti');
    var catatan = button.getAttribute('data-catatan');

    var statusClass = 'warning';
    var statusText = 'Diproses';
    if (status === 'selesai') { statusClass = 'success'; statusText = 'Selesai'; }
    else if (status === 'dikonfirmasi') { statusClass = 'info'; statusText = 'Dikonfirmasi'; }
    else if (status === 'ditolak') { statusClass = 'danger'; statusText = 'Ditolak'; }
    else if (status === 'batal') { statusClass = 'secondary'; statusText = 'Dibatalkan'; }
    else if (status === 'hangus') { statusClass = 'secondary'; statusText = 'Hangus'; }

    var formatter = new Intl.NumberFormat('id-ID');

    var buktiHtml = '<span class="text-muted">-</span>';
    if (bukti && bukti !== '') {
        buktiHtml = `<a href="../uploads/${bukti}" target="_blank" class="btn btn-xs btn-outline-info p-1 py-0 fw-bold" style="font-size:11px;"><i class="bi bi-file-earmark-image"></i> Lihat Bukti Transaksi</a>`;
    } else if (metode.toLowerCase() === 'tunai' || metode.toLowerCase() === 'cash') {
        buktiHtml = '<span class="text-success fw-semibold">Pembayaran Tunai Fisik</span>';
    } else {
        buktiHtml = '<span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill text-warning"></i> Tidak ada bukti transfer</span>';
    }

    var html = `
        <div class="container-fluid p-0">
            <div class="row bg-light p-2 mb-3 rounded border">
                <div class="col-md-4"><div class="info-label">KODE PESANAN</div><div class="info-value"><strong>${kode}</strong></div></div>
                <div class="col-md-4"><div class="info-label">TANGGAL TRANSAKSI</div><div class="info-value">${tanggal}</div></div>
                <div class="col-md-4"><div class="info-label">STATUS ALUR</div><div class="info-value"><span class="badge bg-${statusClass}">${statusText}</span></div></div>
            </div>
            
            <h6 class="text-primary fw-bold mb-2"><i class="bi bi-person-bounding-box"></i> Entitas Pembeli / Akun</h6>
            <div class="row">
                <div class="col-md-6"><div class="info-label">NAMA LENGKAP</div><div class="info-value">${pembeliNama}</div></div>
                <div class="col-md-6"><div class="info-label">SURAT ELEKTRONIK (EMAIL)</div><div class="info-value">${pembeliEmail}</div></div>
                <div class="col-md-6"><div class="info-label">NO. TELEPON</div><div class="info-value">${pembeliTelp}</div></div>
                <div class="col-md-6"><div class="info-label">ALAMAT DOMISILI</div><div class="info-value">${pembeliAlamat}</div></div>
            </div>
            
            <div class="divider"></div>
            <h6 class="text-success fw-bold mb-2"><i class="bi bi-car-front-fill"></i> Deskripsi Unit Kendaraan</h6>
            <div class="row">
                <div class="col-md-6"><div class="info-label">NAMA MOBIL / MEREK</div><div class="info-value"><strong>${mobil}</strong></div></div>
                <div class="col-md-6"><div class="info-label">TAHUN PERAKITAN</div><div class="info-value">${tahun}</div></div>
                <div class="col-md-6"><div class="info-label">WARNA UNIT</div><div class="info-value">${warna}</div></div>
                <div class="col-md-6"><div class="info-label">SISTEM TRANSMISI</div><div class="info-value">${transmisi}</div></div>
                <div class="col-md-12"><div class="info-label">NILAI KONTRAK HARGA JUAL</div><div class="info-value text-dark fw-bold" style="font-size:16px;">Rp ${formatter.format(totalHarga)}</div></div>
            </div>
            
            <div class="divider"></div>
            <h6 class="text-warning fw-bold mb-2"><i class="bi bi-wallet2"></i> Pembukuan Alur Dana Masuk</h6>
            <div class="row">
                <div class="col-md-4"><div class="info-label">MINIMAL BOOKING FEE</div><div class="info-value text-secondary">Rp ${formatter.format(bookingFee)}</div></div>
                <div class="col-md-4"><div class="info-label">METODE BAYAR</div><div class="info-value"><span class="badge text-bg-secondary">${metode.toUpperCase()}</span></div></div>
                <div class="col-md-4"><div class="info-label">STATUS VERIFIKASI</div><div class="info-value"><strong>${statusBayar.toUpperCase()}</strong></div></div>
                <div class="col-md-4"><div class="info-label">NOMINAL DIAKUI (DIBAYAR)</div><div class="info-value text-success fw-bold" style="font-size:15px;">Rp ${formatter.format(jumlahBayar)}</div></div>
                <div class="col-md-4"><div class="info-label">WAKTU SETORAN</div><div class="info-value">${tanggalBayar}</div></div>
                <div class="col-md-4"><div class="info-label">BERKAS BUKTI</div><div class="info-value">${buktiHtml}</div></div>
            </div>
            \${catatan ? `<div class="row mt-1"><div class="col-12"><div class="info-label">MEMO / CATATAN AKUNTANSI</div><div class="info-value text-danger bg-light p-2 rounded border"><em>\${catatan}</em></div></div></div>` : ''}
        </div>
    `;
    
    document.getElementById('detailContent').innerHTML = html;
    var targetModal = new bootstrap.Modal(document.getElementById('detailModal'));
    targetModal.show();
}

function openStatusModal(id, currentStatus) {
    document.getElementById('pesanan_id').value = id;
    document.getElementById('status_select').value = currentStatus;
    var targetStatusModal = new bootstrap.Modal(document.getElementById('statusModal'));
    targetStatusModal.show();
}

function showTolakRefundModal(id) {
    document.getElementById('tolakRefundId').value = id;
    var targetRefundModal = new bootstrap.Modal(document.getElementById('tolakRefundModal'));
    targetRefundModal.show();
}
</script>

<?php require_once 'footer.php'; ?>