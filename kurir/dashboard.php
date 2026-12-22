<?php
$title = 'Dashboard Kurir';
require_once 'header.php';

$kurir_id      = (int)($_SESSION['kurir_id'] ?? 0);
$kurir_user_id = (int)($_SESSION['user_id'] ?? 0);

// Sinkronisasi status kurir
$stmt_cek_jalan = $pdo->prepare("
    SELECT COUNT(*) FROM pengiriman 
    WHERE (kurir_id = ? OR kurir_id = ?)
      AND (status = 'dalam_perjalanan' OR (status = 'selesai' AND (foto_bukti IS NULL OR foto_bukti = '')))
");
$stmt_cek_jalan->execute([$kurir_user_id, $kurir_id]);
$sedang_jalan = (int)$stmt_cek_jalan->fetchColumn();

if ($kurir_id > 0) {
    if ($sedang_jalan > 0) {
        $pdo->prepare("UPDATE kurir SET status = 'sedang_antar' WHERE id = ?")->execute([$kurir_id]);
    } else {
        $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE id = ?")->execute([$kurir_id]);
    }
}

// Statistik (SUDAH DIPERBAIKI: mencakup 'menunggu', 'diproses', dan '')
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM pengiriman 
    WHERE (kurir_id = ? OR kurir_id = ?) 
      AND (status IN ('menunggu', 'diproses', 'menunggu_kurir', 'diterima') OR status = '' OR status IS NULL)
");
$stmt->execute([$kurir_user_id, $kurir_id]);
$menunggu = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM pengiriman 
    WHERE (kurir_id = ? OR kurir_id = ?) 
      AND (status = 'dalam_perjalanan' OR (status = 'selesai' AND (foto_bukti IS NULL OR foto_bukti = '')))
");
$stmt->execute([$kurir_user_id, $kurir_id]);
$perjalanan = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM pengiriman 
    WHERE (kurir_id = ? OR kurir_id = ?) 
      AND status = 'selesai' AND foto_bukti IS NOT NULL AND foto_bukti != ''
");
$stmt->execute([$kurir_user_id, $kurir_id]);
$selesai = (int)$stmt->fetchColumn();

// Ambil semua tugas pengiriman aktif milik kurir ini
$stmt = $pdo->prepare("
    SELECT p.*, ps.kode_pesanan, ps.total_harga, u.username as pembeli_nama, u.alamat, u.no_telp as pembeli_telp,
           m.merek, m.model, m.tahun
    FROM pengiriman p
    JOIN pesanan ps ON p.pesanan_id = ps.id
    JOIN users u ON ps.pembeli_id = u.user_id
    JOIN mobil m ON ps.mobil_id = m.id
    WHERE (p.kurir_id = ? OR p.kurir_id = ?)
      AND (
          p.status IN ('menunggu', 'diproses', 'menunggu_kurir', 'diterima', 'dalam_perjalanan')
          OR p.status = ''
          OR p.status IS NULL
          OR (p.status = 'selesai' AND (p.foto_bukti IS NULL OR p.foto_bukti = ''))
      )
    ORDER BY p.created_at DESC
");
$stmt->execute([$kurir_user_id, $kurir_id]);
$pengiriman = $stmt->fetchAll();
?>

<!-- NOTIFIKASI TUGAS BARU SAAT KURIR LOGIN -->
<?php if ($menunggu > 0): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-3 mb-4" role="alert">
        <i class="bi bi-bell-fill fs-3 text-dark"></i>
        <div>
            <div class="fw-bold">Tugas Pengiriman Baru (<?= $menunggu ?> Unit)</div>
            <div>Anda ditugaskan untuk mengirim unit. <strong>Silakan ambil unit dan dokumen terlebih dahulu</strong> di showroom, lalu klik tombol <strong>Mulai Antar</strong>.</div>
        </div>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card-stats">
            <i class="bi bi-clock-history fs-1 text-warning"></i>
            <div class="number"><?= $menunggu ?></div>
            <div class="text-muted">Menunggu Diambil</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stats">
            <i class="bi bi-truck fs-1 text-primary"></i>
            <div class="number"><?= $perjalanan ?></div>
            <div class="text-muted">Dalam Perjalanan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stats">
            <i class="bi bi-check-circle fs-1 text-success"></i>
            <div class="number"><?= $selesai ?></div>
            <div class="text-muted">Selesai Dikirim</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Daftar Tugas Pengiriman</h5>
        <?php if($sedang_jalan > 0): ?>
            <span class="badge bg-warning text-dark">Status Anda: Sedang Antar</span>
        <?php else: ?>
            <span class="badge bg-success">Status Anda: Aktif (Siap Antar)</span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if(count($pengiriman) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Pengiriman</th>
                            <th>Unit &amp; Pesanan</th>
                            <th>Pembeli</th>
                            <th>Alamat</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pengiriman as $p): 
                            $st = strtolower(trim($p['status'] ?? ''));
                            $is_menunggu = in_array($st, ['menunggu', 'diproses', 'menunggu_kurir', 'diterima', '']);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['kode_pengiriman']) ?></strong></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?> (<?= $p['tahun'] ?>)</div>
                                <small class="text-muted">#<?= htmlspecialchars($p['kode_pesanan']) ?></small>
                            </td>
                            <td>
                                <?= htmlspecialchars($p['pembeli_nama']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($p['pembeli_telp']) ?></small>
                            </td>
                            <td><small><?= htmlspecialchars(substr($p['alamat_pengiriman'], 0, 45)) ?>...</small></td>
                            <td>
                                <?php if($is_menunggu): ?>
                                    <span class="badge bg-warning text-dark">Menunggu Kurir (Belum Diambil)</span>
                                <?php else: ?>
                                    <span class="badge bg-primary">Dalam Perjalanan</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if($is_menunggu): ?>
                                    <button class="btn btn-sm btn-success" onclick="mulaiAntar(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-box-arrow-right"></i> Mulai Antar
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-info text-white" onclick="bukaModalBukti(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_pengiriman'], ENT_QUOTES) ?>')">
                                        <i class="bi bi-camera"></i> Konfirmasi Selesai &amp; Bukti
                                    </button>
                                <?php endif; ?>
                                <a href="cetak_surat_jalan.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Surat Jalan">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <h5 class="mt-3">Tidak Ada Tugas Pengiriman</h5>
                <p class="text-muted">Belum ada pengiriman yang ditugaskan kepada Anda saat ini.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL UPLOAD FOTO BUKTI SAMPAI TUJUAN -->
<div class="modal fade" id="modalBuktiSampai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-camera-fill me-1"></i> Konfirmasi Selesai &amp; Foto Bukti</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formBuktiSampai" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" id="bukti_pengiriman_id">
                    <input type="hidden" name="status" value="selesai">

                    <div class="alert alert-info py-2 small">
                        Kode Pengiriman: <strong id="bukti_kode_teks"></strong><br>
                        Unggah foto bukti serah terima (surat jalan/unit) untuk menyelesaikan pengiriman dan mengirim laporan ke admin.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Bukti / Surat Jalan <span class="text-danger">*</span></label>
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
                        <i class="bi bi-check-circle me-1"></i> Kirim Bukti &amp; Selesaikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php
// Popup muncul setiap ada penambahan tugas baru (tanpa perlu logout dulu)
$prev_menunggu = (int)($_SESSION['notif_tugas_kurir_count'] ?? 0);
if ($menunggu > 0 && $menunggu > $prev_menunggu):
    $_SESSION['notif_tugas_kurir_count'] = $menunggu;
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: 'info',
        title: 'Tugas Pengiriman Baru!',
        html: 'Anda ditugaskan untuk mengirim <b><?= $menunggu ?> unit</b>.<br>Silakan <b>ambil unit dan dokumen terlebih dahulu</b>, lalu klik <b>Mulai Antar</b>.',
        confirmButtonColor: '#f59e0b',
        confirmButtonText: 'Siap, Mengerti'
    });
});
</script>
<?php
elseif ($menunggu < $prev_menunggu):
    $_SESSION['notif_tugas_kurir_count'] = $menunggu;
endif;
?>

<script>
function mulaiAntar(id, kode) {
    Swal.fire({
        title: 'Mulai Antar Unit?',
        text: 'Pastikan Anda sudah mengambil dokumen & unit untuk pengiriman ' + kode + '. Status akan berubah menjadi Dalam Perjalanan.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Ya, Mulai Antar!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=dalam_perjalanan'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Dalam Perjalanan',
                        text: data.message,
                        timer: 1400,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                }
            });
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

    Swal.fire({
        title: 'Mengunggah Foto Bukti...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('update_pengiriman.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Pengiriman Selesai!',
                text: data.message,
                timer: 1600,
                showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire('Gagal!', data.message || 'Gagal mengunggah bukti', 'error');
        }
    })
    .catch(() => {
        Swal.fire('Error!', 'Terjadi kesalahan jaringan', 'error');
    });
});
</script>

<?php require_once 'footer.php'; ?>