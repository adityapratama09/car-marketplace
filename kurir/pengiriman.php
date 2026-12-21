<?php
$title = 'Daftar Pengiriman';
require_once 'header.php';

$kurir_user_id = (int)$_SESSION['user_id'];

// Ambil semua pengiriman untuk kurir ini
$stmt = $pdo->prepare("
    SELECT p.*, 
           ps.kode_pesanan, 
           ps.total_harga,
           u.username as pembeli_nama,
           u.alamat,
           u.no_telp as pembeli_telp,
           m.merek,
           m.model,
           m.tahun
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    JOIN mobil m ON ps.mobil_id = m.id
    WHERE p.kurir_id = ?
    ORDER BY 
        CASE 
            WHEN p.status = 'menunggu_kurir' THEN 1
            WHEN p.status = 'diterima' THEN 2
            WHEN p.status = 'dalam_perjalanan' OR (p.status = 'selesai' AND (p.foto_bukti IS NULL OR p.foto_bukti = '')) THEN 3
            ELSE 4
        END,
        p.created_at DESC
");
$stmt->execute([$kurir_user_id]);
$pengiriman = $stmt->fetchAll();

// Statistik
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status IN ('menunggu_kurir', 'diterima')");
$stmt->execute([$kurir_user_id]);
$menunggu = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND (status = 'dalam_perjalanan' OR (status = 'selesai' AND (foto_bukti IS NULL OR foto_bukti = '')))");
$stmt->execute([$kurir_user_id]);
$perjalanan = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'selesai' AND foto_bukti IS NOT NULL AND foto_bukti != ''");
$stmt->execute([$kurir_user_id]);
$selesai = $stmt->fetchColumn();
?>

<style>
    .stats-box {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        color: white;
        margin-bottom: 20px;
    }
    .stats-number { font-size: 32px; font-weight: bold; }
    .pengiriman-card {
        background: white;
        border-radius: 12px;
        margin-bottom: 15px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border-left: 4px solid #f59e0b;
    }
    .pengiriman-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .pengiriman-card.selesai { border-left-color: #28a745; opacity: 0.9; }
    .pengiriman-card.perjalanan { border-left-color: #17a2b8; }
    .pengiriman-card.diterima { border-left-color: #0d6efd; }
    .pengiriman-card.menunggu { border-left-color: #ffc107; }
    .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
    .status-menunggu { background: #fff3cd; color: #856404; }
    .status-diterima { background: #cfe2ff; color: #084298; }
    .status-perjalanan { background: #d1ecf1; color: #0c5460; }
    .status-selesai { background: #d4edda; color: #155724; }
    .btn-sm { margin: 2px; }
    .alamat-text { font-size: 13px; color: #666; }
</style>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="stats-box">
            <div class="stats-number"><?= $menunggu ?></div>
            <div><i class="bi bi-clock-history"></i> Tugas Baru / Siap Diambil</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stats-box" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
            <div class="stats-number"><?= $perjalanan ?></div>
            <div><i class="bi bi-truck"></i> Dalam Perjalanan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stats-box" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);">
            <div class="stats-number"><?= $selesai ?></div>
            <div><i class="bi bi-check-circle"></i> Selesai (Terbukti Foto)</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <h5><i class="bi bi-list-check"></i> Daftar Pengiriman Saya</h5>
    </div>
    <div class="card-body">
        <?php if(count($pengiriman) > 0): ?>
            <?php foreach($pengiriman as $p): 
                $sudah_bukti = ($p['status'] == 'selesai' && !empty($p['foto_bukti']));
                $cardClass = 'menunggu';
                if ($sudah_bukti) $cardClass = 'selesai';
                elseif ($p['status'] == 'diterima') $cardClass = 'diterima';
                elseif ($p['status'] == 'dalam_perjalanan' || ($p['status'] == 'selesai' && empty($p['foto_bukti']))) $cardClass = 'perjalanan';
            ?>
            <div class="pengiriman-card <?= $cardClass ?>">
                <div class="p-3">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="fw-bold"><?= htmlspecialchars($p['kode_pengiriman']) ?></div>
                            <small class="text-muted">Dibuat: <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></small>
                        </div>
                        <div class="col-md-3">
                            <div><strong>Pesanan:</strong> <?= htmlspecialchars($p['kode_pesanan']) ?></div>
                            <div><strong>Mobil:</strong> <?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?> (<?= $p['tahun'] ?>)</div>
                        </div>
                        <div class="col-md-3">
                            <div><strong>Pembeli:</strong> <?= htmlspecialchars($p['pembeli_nama']) ?></div>
                            <div><strong>Telp:</strong> <?= htmlspecialchars($p['pembeli_telp']) ?></div>
                        </div>
                        <div class="col-md-3 text-end">
                            <div class="mb-2">
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <span class="status-badge status-menunggu"><i class="bi bi-clock"></i> Menunggu Konfirmasi</span>
                                <?php elseif($p['status'] == 'diterima'): ?>
                                    <span class="status-badge status-diterima"><i class="bi bi-check2-circle"></i> Tugas Diterima</span>
                                <?php elseif(!$sudah_bukti): ?>
                                    <span class="status-badge status-perjalanan"><i class="bi bi-truck"></i> Dalam Perjalanan</span>
                                <?php else: ?>
                                    <span class="status-badge status-selesai"><i class="bi bi-check-circle"></i> Selesai</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <button class="btn btn-sm btn-primary" onclick="terimaTugas(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-check2-circle"></i> Terima Tugas
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="tolakTugas(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-x-circle"></i> Tolak
                                    </button>
                                <?php elseif($p['status'] == 'diterima'): ?>
                                    <button class="btn btn-sm btn-success" onclick="ambilPengiriman(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-box-arrow-right"></i> Mulai Antar
                                    </button>
                                <?php elseif(!$sudah_bukti): ?>
                                    <button class="btn btn-sm btn-info text-white" onclick="bukaModalBukti(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-camera"></i> Upload Bukti & Sampai
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-success" onclick="lihatFotoBukti('../uploads/bukti_pengiriman/<?= htmlspecialchars($p['foto_bukti'], ENT_QUOTES) ?>', '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-image"></i> Lihat Bukti
                                    </button>
                                <?php endif; ?>
                                
                                <a href="cetak_surat_jalan.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-secondary">
                                    <i class="bi bi-printer"></i> Surat Jalan
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-2 pt-2 border-top">
                        <div class="row">
                            <div class="col-12">
                                <i class="bi bi-geo-alt text-warning"></i> 
                                <strong>Alamat Pengiriman:</strong> 
                                <span class="alamat-text"><?= htmlspecialchars($p['alamat_pengiriman']) ?></span>
                            </div>
                            <?php if(!empty($p['tgl_diambil'])): ?>
                            <div class="col-12 mt-1">
                                <i class="bi bi-calendar-check text-success"></i> 
                                <small>Mulai antar pada: <?= date('d/m/Y H:i', strtotime($p['tgl_diambil'])) ?></small>
                            </div>
                            <?php endif; ?>
                            <?php if($sudah_bukti && $p['tgl_sampai']): ?>
                            <div class="col-12 mt-1">
                                <i class="bi bi-flag-checkered text-success"></i> 
                                <small>Sampai & terbukti foto pada: <?= date('d/m/Y H:i', strtotime($p['tgl_sampai'])) ?></small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <h5 class="mt-3">Belum Ada Pengiriman</h5>
                <p class="text-muted">Anda belum memiliki tugas pengiriman.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL UPLOAD FOTO BUKTI SAMPAI TUJUAN -->
<div class="modal fade" id="modalBuktiSampai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-camera-fill me-1"></i> Konfirmasi Sampai Tujuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formBuktiSampai" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" id="bukti_pengiriman_id">
                    <input type="hidden" name="status" value="sampai_tujuan">

                    <div class="alert alert-info py-2 small">
                        Kode Pengiriman: <strong id="bukti_kode_teks"></strong><br>
                        Pengiriman baru dinyatakan <strong>Sampai / Selesai</strong> setelah Anda mengunggah foto bukti serah terima unit.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Bukti Pengiriman <span class="text-danger">*</span></label>
                        <input type="file" name="foto_bukti" id="input_foto_bukti" class="form-control" accept="image/*" capture="environment" required onchange="previewFotoBukti(this)">
                        <small class="text-muted">Format JPG, PNG, atau WEBP (maks. 5 MB).</small>
                    </div>

                    <div id="preview_container" class="text-center d-none">
                        <img id="img_preview_bukti" src="" alt="Preview Bukti" class="img-fluid rounded border" style="max-height: 240px;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="bi bi-check-circle me-1"></i> Kirim Bukti & Selesaikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL LIHAT FOTO BUKTI -->
<div class="modal fade" id="modalLihatBukti" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="judulLihatBukti">Foto Bukti Pengiriman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="imgLihatBukti" src="" alt="Foto Bukti" class="img-fluid rounded border" style="max-height: 380px;">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function terimaTugas(id, kode) {
    Swal.fire({
        title: 'Terima Tugas?',
        html: `Anda akan menerima tugas pengiriman <strong>${kode}</strong>.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        confirmButtonText: 'Ya, Terima!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=diterima'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire({ icon: 'success', title: 'Tugas Diterima!', timer: 1300, showConfirmButton: false }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal!', data.message || 'Terjadi kesalahan', 'error');
                }
            });
        }
    });
}

function tolakTugas(id, kode) {
    Swal.fire({
        title: 'Tolak Tugas?',
        html: `Tugas <strong>${kode}</strong> akan dikembalikan ke antrean admin.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Ya, Tolak',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=tolak'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire({ icon: 'info', title: 'Tugas Ditolak', timer: 1300, showConfirmButton: false }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal!', data.message || 'Terjadi kesalahan', 'error');
                }
            });
        }
    });
}

function ambilPengiriman(id, kode) {
    Swal.fire({
        title: 'Mulai Antar Unit?',
        html: `Status pengiriman <strong>${kode}</strong> akan berubah menjadi Dalam Perjalanan.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Ya, Mulai Antar!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'Memproses...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=dalam_perjalanan'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Status pengiriman sudah Dalam Perjalanan', timer: 1500, showConfirmButton: false }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal!', data.message || 'Terjadi kesalahan', 'error');
                }
            })
            .catch(() => Swal.fire('Gagal!', 'Terjadi kesalahan jaringan', 'error'));
        }
    });
}

function bukaModalBukti(id, kode) {
    document.getElementById('bukti_pengiriman_id').value = id;
    document.getElementById('bukti_kode_teks').innerText = kode;
    document.getElementById('input_foto_bukti').value = '';
    document.getElementById('preview_container').classList.add('d-none');
    new bootstrap.Modal(document.getElementById('modalBuktiSampai')).show();
}

function previewFotoBukti(input) {
    const previewContainer = document.getElementById('preview_container');
    const imgPreview = document.getElementById('img_preview_bukti');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            imgPreview.src = e.target.result;
            previewContainer.classList.remove('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        previewContainer.classList.add('d-none');
    }
}

document.getElementById('formBuktiSampai').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);

    Swal.fire({ title: 'Mengunggah Foto Bukti...', text: 'Menyelesaikan pengiriman', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    fetch('update_pengiriman.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            Swal.fire({ icon: 'success', title: 'Pengiriman Selesai!', text: data.message, timer: 1500, showConfirmButton: false }).then(() => location.reload());
        } else {
            Swal.fire('Gagal!', data.message || 'Terjadi kesalahan', 'error');
        }
    })
    .catch(() => Swal.fire('Gagal!', 'Terjadi kesalahan jaringan', 'error'));
});

function lihatFotoBukti(url, kode) {
    document.getElementById('judulLihatBukti').innerText = 'Foto Bukti - ' + kode;
    document.getElementById('imgLihatBukti').src = url;
    new bootstrap.Modal(document.getElementById('modalLihatBukti')).show();
}
</script>

<?php require_once 'footer.php'; ?>