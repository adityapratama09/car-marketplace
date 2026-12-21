<?php
ob_start();
$title = 'Verifikasi Penjualan';
require_once 'header.php';

// Proses AJAX untuk update checklist
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_checklist'])) {
    $penjualan_id = (int)$_POST['penjualan_id'];
    $kerusakan_id = (int)$_POST['kerusakan_id'];
    $is_checked = $_POST['is_checked'];
    
    if ($is_checked == '1') {
        $stmt = $pdo->prepare("SELECT id FROM detail_checklist_penjualan WHERE penjualan_mobil_id = ? AND kerusakan_id = ?");
        $stmt->execute([$penjualan_id, $kerusakan_id]);
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO detail_checklist_penjualan (penjualan_mobil_id, kerusakan_id) VALUES (?, ?)");
            $stmt->execute([$penjualan_id, $kerusakan_id]);
        }
    } else {
        $stmt = $pdo->prepare("DELETE FROM detail_checklist_penjualan WHERE penjualan_mobil_id = ? AND kerusakan_id = ?");
        $stmt->execute([$penjualan_id, $kerusakan_id]);
    }
    echo json_encode(['success' => true]);
    exit();
}

// Ambil semua penjualan yang pending
$stmt = $pdo->prepare("SELECT * FROM penjualan_mobil WHERE status = 'pending' ORDER BY tanggal_transaksi DESC");
$stmt->execute();
$penawaran_pending = $stmt->fetchAll();

foreach ($penawaran_pending as $key => $p) {
    $stmt = $pdo->prepare("SELECT username, email, no_telp FROM users WHERE user_id = ?");
    $stmt->execute([$p['penjual_id']]);
    $penjual = $stmt->fetch();
    $penawaran_pending[$key]['penjual_nama'] = $penjual['username'] ?? '-';
    $penawaran_pending[$key]['penjual_email'] = $penjual['email'] ?? '-';
    $penawaran_pending[$key]['penjual_telp'] = $penjual['no_telp'] ?? '-';
    
    // Ambil checklist yang sudah dipilih sebelumnya
    $stmt = $pdo->prepare("SELECT kerusakan_id FROM detail_checklist_penjualan WHERE penjualan_mobil_id = ?");
    $stmt->execute([$p['id']]);
    $selected = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $penawaran_pending[$key]['selected_kerusakan'] = array_map('intval', $selected);
}

// Ambil checklist kerusakan
$stmt = $pdo->prepare("SELECT * FROM master_kerusakan ORDER BY id");
$stmt->execute();
$checklist = $stmt->fetchAll();

// Proses verifikasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verifikasi'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $catatan_admin = trim($_POST['catatan_admin'] ?? '');
    
    if ($status == 'disetujui') {
        $stmt = $pdo->prepare("SELECT * FROM penjualan_mobil WHERE id = ?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        
        if ($p) {
            // Hitung total pengurangan dari checklist
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(mk.pengurangan_harga), 0) as total_pengurangan
                FROM detail_checklist_penjualan dcp
                JOIN master_kerusakan mk ON dcp.kerusakan_id = mk.id
                WHERE dcp.penjualan_mobil_id = ?
            ");
            $stmt->execute([$id]);
            $total_pengurangan = (float)($stmt->fetch()['total_pengurangan'] ?? 0);
            
            // Hitung harga final (cegah harga deal penjual menjadi minus)
            $harga_deal_penjual = max(0, (float)$p['total_harga'] - $total_pengurangan);
            $harga_jual_final = (float)$p['total_harga'] + 3000000;
            
            // UPDATE harga_deal_penjual ke database
            $stmt = $pdo->prepare("UPDATE penjualan_mobil SET harga_deal_penjual = ? WHERE id = ?");
            $stmt->execute([$harga_deal_penjual, $id]);
            
            // Insert ke tabel mobil dengan status menunggu_pembayaran agar belum tampil di katalog
            $stmt = $pdo->prepare("
                INSERT INTO mobil (penjual_id, merek, model, tahun, warna, transmisi, harga, stok, deskripsi, foto, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?, 'menunggu_pembayaran', NOW())
            ");
            $stmt->execute([
                $p['penjual_id'], $p['merek'], $p['model'], $p['tahun'], 
                $p['warna'], $p['transmisi'], $harga_jual_final, $p['deskripsi'], $p['foto']
            ]);
            
            $mobil_id = $pdo->lastInsertId();
            
            // Update status penjualan
            $stmt = $pdo->prepare("UPDATE penjualan_mobil SET status = 'selesai', total_harga = ?, mobil_id = ? WHERE id = ?");
            $stmt->execute([$harga_jual_final, $mobil_id, $id]);
            
            $_SESSION['toast'] = [
                'status' => 'success', 
                'title' => 'Penjualan Disetujui', 
                'message' => "Harga deal penjual: Rp " . number_format($harga_deal_penjual, 0, ',', '.')
            ];
        }
    } else {
        $stmt = $pdo->prepare("UPDATE penjualan_mobil SET status = 'dibatalkan', catatan_admin = ? WHERE id = ?");
        $stmt->execute([$catatan_admin, $id]);
        $_SESSION['toast'] = [
            'status' => 'error', 
            'title' => 'Penjualan Ditolak', 
            'message' => 'Pengajuan penjualan mobil telah ditolak.'
        ];
    }
    
    header('Location: penjualan.php');
    exit();
}

$toast = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
?>

<style>
    /* PANEL & TABEL TEMA EXPT DARK */
    .panel-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        padding: 20px;
    }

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

    /* TOAST NOTIFIKASI */
    .toast-notification { position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; }
    .toast-success { background: #16a34a; color: #fff; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.4); }
    .toast-error { background: #dc2626; color: #fff; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.4); }
    .toast-close { cursor: pointer; margin-left: auto; }

    /* MODAL & FORM */
    .modal-dark {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        color: #f8fafc;
        border-radius: 14px;
    }

    .modal-dark .modal-header {
        border-bottom: 1px solid var(--ex-border, #242736);
        padding: 16px 20px;
    }

    .modal-dark .modal-footer {
        border-top: 1px solid var(--ex-border, #242736);
        padding: 14px 20px;
    }

    .info-section {
        background-color: var(--ex-bg-input, #1d202b);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 14px;
    }

    .lbl-muted { font-size: 11px; color: #94a3b8; text-transform: uppercase; margin-bottom: 2px; }
    .val-light { font-size: 13.5px; font-weight: 600; color: #f8fafc; }

    .checklist-item {
        cursor: pointer;
        padding: 9px 12px;
        border-radius: 8px;
        border: 1px solid var(--ex-border, #242736);
        background: var(--ex-bg-card, #161821);
        color: #e2e8f0;
        font-size: 13px;
        transition: border-color 0.2s;
    }

    .checklist-item:hover {
        border-color: var(--ex-purple, #8b84f8);
    }

    .harga-box {
        background-color: var(--ex-bg-input, #1d202b);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 10px;
        padding: 16px;
        margin-top: 14px;
    }

    .harga-strike { text-decoration: line-through; color: #f87171; font-size: 14px; }
    .harga-deal { font-size: 22px; font-weight: 700; color: #4ade80; }
</style>

<!-- TOAST ALERT -->
<?php if($toast): ?>
<div class="toast-notification" id="toastNotif">
    <div class="toast-<?= htmlspecialchars($toast['status']) ?>">
        <i class="bi bi-<?= $toast['status'] == 'success' ? 'check-circle-fill' : 'x-circle-fill' ?> fs-5"></i>
        <div>
            <div class="fw-bold small"><?= htmlspecialchars($toast['title']) ?></div>
            <div style="font-size: 12px;"><?= htmlspecialchars($toast['message']) ?></div>
        </div>
        <div class="toast-close" onclick="document.getElementById('toastNotif').style.display='none'"><i class="bi bi-x-lg"></i></div>
    </div>
</div>
<script>setTimeout(function(){ let t=document.getElementById('toastNotif'); if(t) t.style.display='none'; }, 3500);</script>
<?php endif; ?>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold text-white m-0">Verifikasi Penjualan Mobil</h5>
        <small style="color: var(--ex-text-muted);">Periksa kelayakan unit mobil masuk, checklist inspeksi kerusakan, dan penentuan harga deal</small>
    </div>
    <div>
        <span class="badge px-3 py-2" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; font-size: 12px;">
            Menunggu Verifikasi: <?= count($penawaran_pending) ?>
        </span>
    </div>
</div>

<!-- TABEL PENAWARAN PENDING -->
<div class="panel-box">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-clean">
            <thead>
                <tr>
                    <th width="6%">ID</th>
                    <th width="16%">Kode Transaksi</th>
                    <th width="20%">Penjual</th>
                    <th width="24%">Unit Mobil</th>
                    <th class="text-end" width="18%">Harga Diajukan</th>
                    <th class="text-center" width="16%">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($penawaran_pending) > 0): ?>
                    <?php foreach($penawaran_pending as $p): ?>
                    <tr>
                        <td class="text-secondary">#<?= (int)$p['id'] ?></td>
                        <td><strong class="text-white"><?= htmlspecialchars($p['kode_transaksi']) ?></strong></td>
                        <td>
                            <div class="fw-semibold text-white"><?= htmlspecialchars($p['penjual_nama']) ?></div>
                            <small class="text-secondary"><?= htmlspecialchars($p['penjual_telp']) ?></small>
                        </td>
                        <td>
                            <span class="fw-semibold" style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars(($p['merek'] ?? '') . ' ' . ($p['model'] ?? '')) ?></span>
                            <small class="text-secondary ms-1">(<?= htmlspecialchars($p['tahun'] ?? '-') ?>)</small>
                        </td>
                        <td class="text-end fw-semibold text-white">Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-light border-secondary px-3" onclick='showDetail(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, "UTF-8") ?>)'>
                                <i class="bi bi-clipboard-check me-1"></i> Inspeksi
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-secondary">
                            Tidak ada pengajuan penjualan mobil yang menunggu verifikasi saat ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL DETAIL & VERIFIKASI -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Inspeksi & Verifikasi Unit Masuk</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailContent"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
const checklistData = <?php echo json_encode($checklist); ?>;
let currentSelectedKerusakan = {};
let currentId = null;
let currentHargaAwal = 0;
let currentHargaBeli = 0;

// Helper untuk mencegah XSS saat menyisipkan data teks ke HTML
function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function showDetail(data) {
    let fotoHtml = (data.foto && data.foto !== 'no-image.jpg') 
        ? `<img src="../uploads/${encodeURIComponent(data.foto)}" class="img-fluid rounded" style="max-height: 210px; border: 1px solid var(--ex-border);">` 
        : '<div class="py-5 text-secondary small">Tidak ada foto kendaraan</div>';

    let hargaAwal = parseFloat(data.total_harga) || 0;
    let selectedKerusakan = (data.selected_kerusakan || []).map(Number);
    
    currentSelectedKerusakan = {};
    for (let i = 0; i < selectedKerusakan.length; i++) {
        let kerusakan = checklistData.find(c => Number(c.id) === selectedKerusakan[i]);
        if (kerusakan) {
            currentSelectedKerusakan[selectedKerusakan[i]] = parseFloat(kerusakan.pengurangan_harga) || 0;
        }
    }
    
    let totalPengurangan = 0;
    for (let id in currentSelectedKerusakan) totalPengurangan += currentSelectedKerusakan[id];
    let hargaBeli = Math.max(0, hargaAwal - totalPengurangan);
    let hargaJual = hargaAwal + 3000000;
    
    let checklistHtml = '';
    for (let i = 0; i < checklistData.length; i++) {
        let c = checklistData[i];
        let cId = Number(c.id);
        let isChecked = selectedKerusakan.includes(cId);
        let iconClass = isChecked ? 'bi-check-square-fill text-warning' : 'bi-square text-secondary';
        checklistHtml += `
            <div class="col-md-6 mb-2">
                <div class="checklist-item d-flex justify-content-between align-items-center" onclick="toggleItem(${Number(data.id)}, ${cId}, ${Number(c.pengurangan_harga)})">
                    <span><i class="bi ${iconClass} me-2" id="icon-${Number(data.id)}-${cId}"></i>${escapeHtml(c.nama_kerusakan)}</span>
                    <span class="text-danger fw-semibold small">-Rp ${new Intl.NumberFormat('id-ID').format(c.pengurangan_harga)}</span>
                </div>
            </div>
        `;
    }
    
    document.getElementById('detailContent').innerHTML = `
        <div class="row g-3">
            <div class="col-md-6">
                <div class="info-section">
                    <div class="lbl-muted">Informasi Penjual</div>
                    <div class="val-light mb-2">${escapeHtml(data.penjual_nama)}</div>
                    <div class="row">
                        <div class="col-6"><div class="lbl-muted">Email</div><div class="small text-white">${escapeHtml(data.penjual_email)}</div></div>
                        <div class="col-6"><div class="lbl-muted">Telepon</div><div class="small text-white">${escapeHtml(data.penjual_telp || '-')}</div></div>
                    </div>
                </div>
                <div class="info-section mb-0">
                    <div class="lbl-muted">Spesifikasi Kendaraan</div>
                    <div class="val-light mb-2">${escapeHtml(data.merek || '-')} ${escapeHtml(data.model || '-')}</div>
                    <div class="row mb-2">
                        <div class="col-4"><div class="lbl-muted">Tahun</div><div class="small text-white">${escapeHtml(data.tahun || '-')}</div></div>
                        <div class="col-4"><div class="lbl-muted">Warna</div><div class="small text-white">${escapeHtml(data.warna || '-')}</div></div>
                        <div class="col-4"><div class="lbl-muted">Transmisi</div><div class="small text-white">${escapeHtml(data.transmisi || '-')}</div></div>
                    </div>
                    <div class="lbl-muted">Deskripsi</div>
                    <div class="small text-secondary">${escapeHtml(data.deskripsi || '-')}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-section h-100 d-flex flex-column justify-content-center align-items-center text-center">
                    ${fotoHtml}
                </div>
            </div>
        </div>

        <div class="info-section mt-3">
            <div class="lbl-muted mb-2">Checklist Inspeksi Kerusakan (Klik untuk potong harga)</div>
            <div class="row">${checklistHtml}</div>
        </div>

        <div class="harga-box">
            <div class="row mb-2">
                <div class="col-6">
                    <div class="lbl-muted">Harga Diajukan Penjual</div>
                    <div class="harga-strike">Rp ${new Intl.NumberFormat('id-ID').format(hargaAwal)}</div>
                </div>
                <div class="col-6">
                    <div class="lbl-muted">Total Potongan Inspeksi</div>
                    <div class="text-danger fw-bold fs-5" id="totalPenguranganDisplay">-Rp ${new Intl.NumberFormat('id-ID').format(totalPengurangan)}</div>
                </div>
            </div>
            <hr class="border-secondary my-2">
            <div class="row">
                <div class="col-6">
                    <div class="lbl-muted">Harga Deal Penjual</div>
                    <div class="harga-deal" id="hargaBeliDisplay">Rp ${new Intl.NumberFormat('id-ID').format(hargaBeli)}</div>
                </div>
                <div class="col-6">
                    <div class="lbl-muted">Harga Jual Showroom (+Rp 3 Jt)</div>
                    <div class="fw-bold fs-4" style="color: var(--ex-purple, #8b84f8);">Rp ${new Intl.NumberFormat('id-ID').format(hargaJual)}</div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="button" class="btn btn-success w-100 fw-semibold" onclick="setujui()">Setujui & Masuk Katalog</button>
            <button type="button" class="btn btn-outline-danger w-100 fw-semibold" onclick="showTolak()">Tolak Pengajuan</button>
        </div>
    `;
    
    currentId = Number(data.id);
    currentHargaAwal = hargaAwal;
    currentHargaBeli = hargaBeli;
    new bootstrap.Modal(document.getElementById('modalDetail')).show();
}

function toggleItem(penjualanId, kerusakanId, pengurangan) {
    let icon = document.getElementById(`icon-${penjualanId}-${kerusakanId}`);
    let isChecked = icon.classList.contains('bi-check-square-fill');
    
    if (isChecked) {
        icon.classList.remove('bi-check-square-fill', 'text-warning');
        icon.classList.add('bi-square', 'text-secondary');
        delete currentSelectedKerusakan[kerusakanId];
    } else {
        icon.classList.remove('bi-square', 'text-secondary');
        icon.classList.add('bi-check-square-fill', 'text-warning');
        currentSelectedKerusakan[kerusakanId] = parseFloat(pengurangan);
    }
    
    let totalPengurangan = 0;
    for (let id in currentSelectedKerusakan) totalPengurangan += currentSelectedKerusakan[id];
    let hargaBeliBaru = Math.max(0, currentHargaAwal - totalPengurangan);
    currentHargaBeli = hargaBeliBaru;
    
    document.getElementById('totalPenguranganDisplay').innerHTML = `-Rp ${new Intl.NumberFormat('id-ID').format(totalPengurangan)}`;
    document.getElementById('hargaBeliDisplay').innerHTML = `Rp ${new Intl.NumberFormat('id-ID').format(hargaBeliBaru)}`;
    
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ 
            update_checklist: '1', 
            penjualan_id: penjualanId, 
            kerusakan_id: kerusakanId, 
            is_checked: isChecked ? '0' : '1' 
        })
    }).catch(err => console.error(err));
}

function submitPostForm(fields) {
    let form = document.createElement('form');
    form.method = 'POST';
    for (let key in fields) {
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = fields[key];
        form.appendChild(input);
    }
    document.body.appendChild(form);
    form.submit();
}

function setujui() {
    let hargaBeli = currentHargaBeli;
    let hargaJual = currentHargaAwal + 3000000;
    let totalPengurangan = currentHargaAwal - hargaBeli;
    
    Swal.fire({
        title: 'Setujui Penjualan Mobil?',
        background: '#161821',
        color: '#f8fafc',
        html: `
            <div class="text-start small p-2" style="background: #1d202b; border-radius: 8px;">
                <div class="d-flex justify-content-between mb-1"><span>Harga Diajukan:</span> <span>Rp ${new Intl.NumberFormat('id-ID').format(currentHargaAwal)}</span></div>
                <div class="d-flex justify-content-between mb-1 text-danger"><span>Potongan Inspeksi:</span> <span>-Rp ${new Intl.NumberFormat('id-ID').format(totalPengurangan)}</span></div>
                <hr class="border-secondary my-2">
                <div class="d-flex justify-content-between fw-bold text-success mb-1"><span>Harga Deal Penjual:</span> <span>Rp ${new Intl.NumberFormat('id-ID').format(hargaBeli)}</span></div>
                <div class="d-flex justify-content-between fw-bold" style="color: #8b84f8;"><span>Harga Jual Katalog:</span> <span>Rp ${new Intl.NumberFormat('id-ID').format(hargaJual)}</span></div>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#22c55e',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            submitPostForm({
                verifikasi: '1',
                id: currentId,
                harga_beli: hargaBeli,
                keuntungan_toko: '3000000',
                harga_jual: hargaJual,
                status: 'disetujui'
            });
        }
    });
}

function showTolak() {
    Swal.fire({
        title: 'Tolak Pengajuan Penjualan',
        text: 'Masukkan alasan penolakan:',
        input: 'textarea',
        inputPlaceholder: 'Tulis alasan penolakan di sini...',
        background: '#161821',
        color: '#f8fafc',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#242736',
        confirmButtonText: 'Tolak Penjualan',
        cancelButtonText: 'Batal',
        inputValidator: (value) => {
            if (!value || !value.trim()) {
                return 'Alasan penolakan wajib diisi!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            submitPostForm({
                verifikasi: '1',
                id: currentId,
                status: 'ditolak',
                catatan_admin: result.value.trim()
            });
        }
    });
}
</script>

<?php
ob_end_flush();
require_once 'footer.php';
?>