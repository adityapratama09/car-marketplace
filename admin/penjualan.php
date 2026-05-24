<?php
$title = 'Verifikasi Penjualan';
require_once 'header.php';

// Buat folder uploads jika belum ada
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Ambil semua penawaran yang pending
$stmt = $pdo->prepare("
    SELECT p.*, u.nama as penjual_nama, u.email as penjual_email, u.no_telp as penjual_telp
    FROM penjualan_mobil p
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'pending'
    ORDER BY p.tanggal_pengajuan DESC
");
$stmt->execute();
$penawaran_pending = $stmt->fetchAll();

// Ambil checklist kerusakan
$stmt = $pdo->prepare("SELECT * FROM master_kerusakan ORDER BY id");
$stmt->execute();
$checklist = $stmt->fetchAll();

// Proses verifikasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verifikasi'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $harga_beli = $_POST['harga_beli']; // Harga yang dibayar ke penjual (setelah dikurangi kerusakan)
    $keuntungan_toko = $_POST['keuntungan_toko'] ?? 3000000; // Default keuntungan 3jt
    $harga_jual = $harga_beli + $keuntungan_toko; // Harga jual ke pembeli
    $catatan_admin = $_POST['catatan_admin'] ?? '';
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? null;
    
    if ($status == 'disetujui') {
        $stmt = $pdo->prepare("SELECT * FROM penjualan_mobil WHERE id = ?");
        $stmt->execute([$id]);
        $penawaran = $stmt->fetch();
        
        // Insert ke tabel MOBIL dengan HARGA JUAL (bukan harga beli)
        $stmt = $pdo->prepare("
            INSERT INTO mobil (penjual_id, merek, model, tahun, warna, transmisi, harga, stok, deskripsi, foto, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, 'tersedia', NOW())
        ");
        $stmt->execute([
            $penawaran['user_id'],
            $penawaran['merek'],
            $penawaran['model'],
            $penawaran['tahun'],
            $penawaran['warna'],
            $penawaran['transmisi'],
            $harga_jual, // HARGA JUAL ke pembeli
            $penawaran['deskripsi'],
            $penawaran['foto_unit']
        ]);
        
        // Update penjualan_mobil
        $stmt = $pdo->prepare("
            UPDATE penjualan_mobil 
            SET status = 'disetujui', 
                harga_setelah_verifikasi = ?, 
                keuntungan_toko = ?,
                harga_jual = ?,
                catatan_admin = ?, 
                metode_pembayaran = ?, 
                tanggal_verifikasi = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$harga_beli, $keuntungan_toko, $harga_jual, $catatan_admin, $metode_pembayaran, $id]);
        
        $_SESSION['toast'] = [
            'status' => 'success',
            'title' => 'Penawaran Disetujui!',
            'message' => "Harga beli dari penjual: Rp " . number_format($harga_beli,0,',','.') . 
                         "<br>Keuntungan toko: Rp " . number_format($keuntungan_toko,0,',','.') .
                         "<br>Harga jual ke pembeli: Rp " . number_format($harga_jual,0,',','.')
        ];
        
        header('Location: penjualan.php');
        exit();
        
    } else {
        $stmt = $pdo->prepare("
            UPDATE penjualan_mobil 
            SET status = 'ditolak', catatan_admin = ?, tanggal_verifikasi = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$catatan_admin, $id]);
        
        $_SESSION['toast'] = [
            'status' => 'error',
            'title' => 'Penawaran Ditolak!',
            'message' => 'Penawaran mobil telah ditolak.'
        ];
        
        header('Location: penjualan.php');
        exit();
    }
}

// Update checklist kerusakan (AJAX)
if (isset($_POST['update_checklist'])) {
    $penjualan_id = $_POST['penjualan_id'];
    $kerusakan_id = $_POST['kerusakan_id'];
    $is_checked = $_POST['is_checked'];
    
    $stmt = $pdo->prepare("SELECT id FROM detail_checklist_penjualan WHERE penjualan_id = ? AND kerusakan_id = ?");
    $stmt->execute([$penjualan_id, $kerusakan_id]);
    
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("UPDATE detail_checklist_penjualan SET is_checked = ? WHERE penjualan_id = ? AND kerusakan_id = ?");
        $stmt->execute([$is_checked, $penjualan_id, $kerusakan_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO detail_checklist_penjualan (penjualan_id, kerusakan_id, is_checked) VALUES (?, ?, ?)");
        $stmt->execute([$penjualan_id, $kerusakan_id, $is_checked]);
    }
    
    $stmt = $pdo->prepare("
        SELECT SUM(m.pengurangan_harga) as total 
        FROM detail_checklist_penjualan d
        JOIN master_kerusakan m ON d.kerusakan_id = m.id
        WHERE d.penjualan_id = ? AND d.is_checked = 1
    ");
    $stmt->execute([$penjualan_id]);
    $total_pengurangan = $stmt->fetch()['total'] ?? 0;
    
    echo json_encode(['success' => true, 'total_pengurangan' => $total_pengurangan]);
    exit();
}

// Ambil notifikasi dari session
$toast = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
?>

<style>
    .status-pending { background: #ffc107; color: #000; padding: 4px 10px; border-radius: 15px; font-size: 11px; display: inline-block; }
    .checklist-item { cursor: pointer; padding: 8px; border-radius: 8px; margin: 3px 0; transition: all 0.2s; }
    .checklist-item:hover { background: #f0f0f0; }
    .checklist-item.checked { background: #d4edda; border-left: 3px solid #28a745; }
    .foto-preview { max-width: 150px; border-radius: 10px; cursor: pointer; }
    .card-penawaran { border: none; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
    
    .toast-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 350px;
        animation: slideInRight 0.3s ease;
    }
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .toast-success {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .toast-error {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        color: white;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .toast-icon { font-size: 28px; }
    .toast-content { flex: 1; }
    .toast-title { font-weight: bold; font-size: 16px; margin-bottom: 4px; }
    .toast-message { font-size: 13px; opacity: 0.9; }
    .toast-close { cursor: pointer; font-size: 20px; opacity: 0.7; }
    .toast-close:hover { opacity: 1; }
    
    .info-harga {
        background: #e8f5e9;
        border-radius: 10px;
        padding: 10px;
        margin-top: 10px;
    }
</style>

<!-- Toast Notification -->
<?php if($toast): ?>
<div class="toast-notification" id="toastNotif">
    <div class="toast-<?= $toast['status'] ?>">
        <div class="toast-icon">
            <?php if($toast['status'] == 'success'): ?>
                <i class="bi bi-check-circle-fill"></i>
            <?php else: ?>
                <i class="bi bi-x-circle-fill"></i>
            <?php endif; ?>
        </div>
        <div class="toast-content">
            <div class="toast-title"><?= $toast['title'] ?></div>
            <div class="toast-message"><?= $toast['message'] ?></div>
        </div>
        <div class="toast-close" onclick="closeToast()"><i class="bi bi-x-lg"></i></div>
    </div>
</div>
<script>
function closeToast() { document.getElementById('toastNotif').style.display = 'none'; }
setTimeout(function() { let toast = document.getElementById('toastNotif'); if(toast) { toast.style.opacity = '0'; setTimeout(function() { toast.style.display = 'none'; }, 500); } }, 4000);
</script>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Verifikasi Penjualan Mobil</h5>
        <small>Penawaran yang menunggu verifikasi: <strong><?= count($penawaran_pending) ?></strong></small>
    </div>
    <div class="card-body">
        <?php if(count($penawaran_pending) > 0): ?>
            <?php foreach($penawaran_pending as $p): ?>
            <div class="card card-penawaran mb-4" id="penawaran-<?= $p['id'] ?>">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-receipt"></i> 
                            <strong><?= $p['kode_penawaran'] ?></strong>
                            <span class="status-pending ms-2">MENUNGGU VERIFIKASI</span>
                        </div>
                        <div>
                            <button class="btn btn-sm btn-info me-1" onclick="viewDetailPenawaran(<?= htmlspecialchars(json_encode($p)) ?>)">
                                <i class="bi bi-eye"></i> Detail
                            </button>
                            <small><?= date('d/m/Y H:i', strtotime($p['tanggal_pengajuan'])) ?></small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <small class="text-muted">PENJUAL</small>
                            <div><strong><?= htmlspecialchars($p['penjual_nama']) ?></strong></div>
                            <small><?= $p['penjual_email'] ?> | 📞 <?= $p['penjual_telp'] ?></small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">MOBIL</small>
                            <div><strong><?= $p['merek'] . ' ' . $p['model'] ?></strong> (<?= $p['tahun'] ?>)</div>
                            <small>Warna: <?= $p['warna'] ?> | <?= $p['transmisi'] ?></small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">HARGA DIAJUKAN</small>
                            <div class="text-primary fw-bold">Rp <?= number_format($p['harga_diajukan'], 0, ',', '.') ?></div>
                            <small id="total-pengurangan-<?= $p['id'] ?>" class="text-danger"></small>
                        </div>
                    </div>
                    
                    <?php if($p['foto_unit'] && $p['foto_unit'] != 'no-image.jpg'): ?>
                    <div class="mt-2">
                        <a href="../uploads/<?= $p['foto_unit'] ?>" target="_blank">
                            <img src="../uploads/<?= $p['foto_unit'] ?>" class="foto-preview">
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-2">
                        <small class="text-muted">Deskripsi:</small>
                        <p><?= nl2br(htmlspecialchars($p['deskripsi'] ?? '-')) ?></p>
                    </div>
                    
                    <!-- Tombol Cek Kerusakan -->
                    <div class="mt-3">
                        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#checklist-<?= $p['id'] ?>">
                            <i class="bi bi-clipboard-check"></i> Cek Fisik & Kerusakan
                        </button>
                        
                        <div class="collapse mt-2" id="checklist-<?= $p['id'] ?>">
                            <div class="card card-body bg-light">
                                <h6><i class="bi bi-tools"></i> Checklist Kerusakan (centang jika ada kerusakan)</h6>
                                <div class="row">
                                    <?php foreach($checklist as $c): ?>
                                    <div class="col-md-6">
                                        <div class="checklist-item" onclick="toggleChecklist(<?= $p['id'] ?>, <?= $c['id'] ?>, <?= $c['pengurangan_harga'] ?>)">
                                            <i class="bi bi-square" id="icon-<?= $p['id'] ?>-<?= $c['id'] ?>"></i>
                                            <span><?= htmlspecialchars($c['jenis_kerusakan']) ?></span>
                                            <span class="float-end text-danger">-Rp <?= number_format($c['pengurangan_harga'], 0, ',', '.') ?></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <hr>
                                <div class="alert alert-warning">
                                    <strong>Total Pengurangan: Rp <span id="total-pengurangan-display-<?= $p['id'] ?>">0</span></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informasi Harga -->
                    <div class="info-harga mt-3">
                        <small class="text-muted">Perhitungan Harga:</small>
                        <div class="row">
                            <div class="col-6">
                                <strong>Harga Diajukan:</strong><br>
                                <span id="harga_diajukan_display_<?= $p['id'] ?>">Rp <?= number_format($p['harga_diajukan'], 0, ',', '.') ?></span>
                            </div>
                            <div class="col-6">
                                <strong>Pengurangan Kerusakan:</strong><br>
                                <span id="pengurangan_display_<?= $p['id'] ?>" class="text-danger">Rp 0</span>
                            </div>
                            <div class="col-6 mt-2">
                                <strong>Harga Beli dari Penjual:</strong><br>
                                <span id="harga_beli_display_<?= $p['id'] ?>" class="text-primary fw-bold">Rp <?= number_format($p['harga_diajukan'], 0, ',', '.') ?></span>
                            </div>
                            <div class="col-6 mt-2">
                                <strong>Keuntungan Toko (ditambah):</strong><br>
                                <input type="number" id="keuntungan_<?= $p['id'] ?>" class="form-control form-control-sm" value="3000000" onchange="updateHargaJual(<?= $p['id'] ?>)" style="width: 120px; display: inline-block;">
                            </div>
                            <div class="col-12 mt-2">
                                <strong>Harga Jual ke Pembeli:</strong><br>
                                <span id="harga_jual_display_<?= $p['id'] ?>" class="text-success fw-bold fs-5">Rp <?= number_format($p['harga_diajukan'] + 3000000, 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Verifikasi -->
                    <div class="mt-3 border-top pt-3">
                        <div class="alert alert-secondary">
                            <i class="bi bi-info-circle"></i> <strong>Pengecekan:</strong> Pastikan Anda telah mengecek fisik mobil sebelum menyetujui.
                        </div>
                        <form method="POST" class="row g-2">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="harga_beli" id="harga_beli_<?= $p['id'] ?>" value="<?= $p['harga_diajukan'] ?>">
                            <input type="hidden" name="keuntungan_toko" id="keuntungan_input_<?= $p['id'] ?>" value="3000000">
                            
                            <div class="col-md-3">
                                <label>Harga Beli (ke Penjual)</label>
                                <input type="text" class="form-control form-control-sm" id="harga_beli_final_<?= $p['id'] ?>" value="<?= number_format($p['harga_diajukan'], 0, ',', '.') ?>" readonly>
                            </div>
                            <div class="col-md-2">
                                <label>Keuntungan</label>
                                <input type="text" class="form-control form-control-sm" id="keuntungan_final_<?= $p['id'] ?>" value="3.000.000" readonly>
                            </div>
                            <div class="col-md-3">
                                <label>Harga Jual (ke Pembeli)</label>
                                <input type="text" class="form-control form-control-sm text-success fw-bold" id="harga_jual_final_<?= $p['id'] ?>" value="<?= number_format($p['harga_diajukan'] + 3000000, 0, ',', '.') ?>" readonly>
                            </div>
                            <div class="col-md-2">
                                <label>Metode Bayar</label>
                                <select name="metode_pembayaran" class="form-control form-control-sm">
                                    <option value="transfer">Transfer Bank</option>
                                    <option value="cash">Cash Tunai</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>&nbsp;</label>
                                <div class="d-flex gap-1">
                                    <button type="submit" name="verifikasi" value="1" class="btn btn-success btn-sm w-100" onclick="this.form.status.value='disetujui'">
                                        <i class="bi bi-check-circle"></i> Setuju
                                    </button>
                                    <button type="submit" name="verifikasi" value="1" class="btn btn-danger btn-sm w-100" onclick="this.form.status.value='ditolak'; return confirm('Yakin ingin MENOLAK?')">
                                        <i class="bi bi-x-circle"></i> Tolak
                                    </button>
                                </div>
                            </div>
                            <input type="hidden" name="status" id="status_<?= $p['id'] ?>" value="">
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-success text-center">
                <i class="bi bi-check-circle"></i> Tidak ada penawaran yang menunggu verifikasi.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail Penawaran -->
<div class="modal fade" id="detailPenawaranModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Penawaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailPenawaranContent"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
let selectedChecklist = {};

function viewDetailPenawaran(data) {
    let fotoHtml = '';
    if (data.foto_unit && data.foto_unit != 'no-image.jpg') {
        fotoHtml = `<img src="../uploads/${data.foto_unit}" class="img-fluid rounded" style="max-width: 100%;">`;
    } else {
        fotoHtml = '<p class="text-muted">Tidak ada foto</p>';
    }
    
    let html = `
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-2">
                    <div class="card-body">
                        <h6><i class="bi bi-person"></i> Informasi Penjual</h6>
                        <table class="table table-sm">
                            <tr><th>Nama</th><td>${data.penjual_nama}</th></tr>
                            <tr><th>Email</th><td>${data.penjual_email}</th><tr>
                            <tr><th>Telepon</th><td>${data.penjual_telp || '-'}</th></tr>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h6><i class="bi bi-car-front"></i> Informasi Mobil</h6>
                        <table class="table table-sm">
                            <tr><th>Merek</th><td>${data.merek}</th></tr>
                            <tr><th>Model</th><td>${data.model}</th></tr>
                            <tr><th>Tahun</th><td>${data.tahun}</th></tr>
                            <tr><th>Warna</th><td>${data.warna || '-'}</th></tr>
                            <tr><th>Transmisi</th><td>${data.transmisi}</th></tr>
                            <tr><th>Harga Diajukan</th><td class="text-primary">Rp ${new Intl.NumberFormat('id-ID').format(data.harga_diajukan)}</th></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6><i class="bi bi-image"></i> Foto Mobil</h6>
                        ${fotoHtml}
                    </div>
                </div>
                <div class="card mt-2">
                    <div class="card-body">
                        <h6><i class="bi bi-card-text"></i> Deskripsi</h6>
                        <p>${data.deskripsi || '-'}</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('detailPenawaranContent').innerHTML = html;
    new bootstrap.Modal(document.getElementById('detailPenawaranModal')).show();
}

function toggleChecklist(penjualanId, kerusakanId, pengurangan) {
    let icon = document.getElementById(`icon-${penjualanId}-${kerusakanId}`);
    let isChecked = icon.classList.contains('bi-check-square');
    
    if (isChecked) {
        icon.classList.remove('bi-check-square');
        icon.classList.add('bi-square');
        delete selectedChecklist[kerusakanId];
    } else {
        icon.classList.remove('bi-square');
        icon.classList.add('bi-check-square');
        selectedChecklist[kerusakanId] = pengurangan;
    }
    
    // Hitung total pengurangan
    let total = Object.values(selectedChecklist).reduce((a, b) => a + b, 0);
    
    // Tampilkan pengurangan
    document.getElementById(`total-pengurangan-display-${penjualanId}`).innerText = new Intl.NumberFormat('id-ID').format(total);
    document.getElementById(`total-pengurangan-${penjualanId}`).innerHTML = `Pengurangan: -Rp ${new Intl.NumberFormat('id-ID').format(total)}`;
    document.getElementById(`pengurangan_display_${penjualanId}`).innerHTML = `<span class="text-danger">-Rp ${new Intl.NumberFormat('id-ID').format(total)}</span>`;
    
    // Hitung harga beli (harga diajukan - total pengurangan)
    let hargaAwal = <?= json_encode(array_column($penawaran_pending, 'harga_diajukan', 'id')) ?>;
    let hargaBeli = hargaAwal[penjualanId] - total;
    
    // Tampilkan harga beli
    document.getElementById(`harga_beli_display_${penjualanId}`).innerHTML = `<span class="text-primary fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(hargaBeli)}</span>`;
    document.getElementById(`harga_beli_final_${penjualanId}`).value = new Intl.NumberFormat('id-ID').format(hargaBeli);
    document.getElementById(`harga_beli_${penjualanId}`).value = hargaBeli;
    
    // Hitung harga jual (harga beli + keuntungan)
    updateHargaJual(penjualanId);
}

function updateHargaJual(penjualanId) {
    let hargaBeli = document.getElementById(`harga_beli_${penjualanId}`).value;
    let keuntungan = document.getElementById(`keuntungan_${penjualanId}`).value;
    let hargaJual = parseInt(hargaBeli) + parseInt(keuntungan);
    
    document.getElementById(`keuntungan_final_${penjualanId}`).value = new Intl.NumberFormat('id-ID').format(keuntungan);
    document.getElementById(`keuntungan_input_${penjualanId}`).value = keuntungan;
    
    document.getElementById(`harga_jual_display_${penjualanId}`).innerHTML = `<span class="text-success fw-bold fs-5">Rp ${new Intl.NumberFormat('id-ID').format(hargaJual)}</span>`;
    document.getElementById(`harga_jual_final_${penjualanId}`).value = new Intl.NumberFormat('id-ID').format(hargaJual);
}
</script>

<?php require_once 'footer.php'; ?>