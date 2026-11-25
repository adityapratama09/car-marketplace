<?php
$title = 'Daftar Pengiriman';
require_once 'header.php';

$kurir_id = $_SESSION['kurir_id'];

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
            WHEN p.status = 'dalam_perjalanan' THEN 2
            ELSE 3
        END,
        p.created_at DESC
");
$stmt->execute([$kurir_id]);
$pengiriman = $stmt->fetchAll();

// Statistik
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'menunggu_kurir'");
$stmt->execute([$kurir_id]);
$menunggu = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'dalam_perjalanan'");
$stmt->execute([$kurir_id]);
$perjalanan = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengiriman WHERE kurir_id = ? AND status = 'selesai'");
$stmt->execute([$kurir_id]);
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
    .stats-number {
        font-size: 32px;
        font-weight: bold;
    }
    .pengiriman-card {
        background: white;
        border-radius: 12px;
        margin-bottom: 15px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        transition: all 0.3s;
        border-left: 4px solid #f59e0b;
    }
    .pengiriman-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .pengiriman-card.selesai {
        border-left-color: #28a745;
        opacity: 0.8;
    }
    .pengiriman-card.perjalanan {
        border-left-color: #17a2b8;
    }
    .pengiriman-card.menunggu {
        border-left-color: #ffc107;
    }
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .status-menunggu {
        background: #fff3cd;
        color: #856404;
    }
    .status-perjalanan {
        background: #d1ecf1;
        color: #0c5460;
    }
    .status-selesai {
        background: #d4edda;
        color: #155724;
    }
    .btn-sm {
        margin: 2px;
    }
    .alamat-text {
        font-size: 13px;
        color: #666;
    }
</style>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="stats-box">
            <div class="stats-number"><?= $menunggu ?></div>
            <div><i class="bi bi-clock-history"></i> Menunggu Diambil</div>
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
            <div><i class="bi bi-check-circle"></i> Selesai</div>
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
                $cardClass = '';
                if($p['status'] == 'selesai') $cardClass = 'selesai';
                elseif($p['status'] == 'dalam_perjalanan') $cardClass = 'perjalanan';
                else $cardClass = 'menunggu';
            ?>
            <div class="pengiriman-card <?= $cardClass ?>">
                <div class="p-3">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="fw-bold"><?= $p['kode_pengiriman'] ?></div>
                            <small class="text-muted">Dibuat: <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></small>
                        </div>
                        <div class="col-md-3">
                            <div><strong>Pesanan:</strong> <?= $p['kode_pesanan'] ?></div>
                            <div><strong>Mobil:</strong> <?= $p['merek'] . ' ' . $p['model'] ?> (<?= $p['tahun'] ?>)</div>
                        </div>
                        <div class="col-md-3">
                            <div><strong>Pembeli:</strong> <?= htmlspecialchars($p['pembeli_nama']) ?></div>
                            <div><strong>Telp:</strong> <?= $p['pembeli_telp'] ?></div>
                        </div>
                        <div class="col-md-3 text-end">
                            <div class="mb-2">
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <span class="status-badge status-menunggu"><i class="bi bi-clock"></i> Menunggu Diambil</span>
                                <?php elseif($p['status'] == 'dalam_perjalanan'): ?>
                                    <span class="status-badge status-perjalanan"><i class="bi bi-truck"></i> Dalam Perjalanan</span>
                                <?php else: ?>
                                    <span class="status-badge status-selesai"><i class="bi bi-check-circle"></i> Selesai</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if($p['status'] == 'menunggu_kurir'): ?>
                                    <button class="btn btn-sm btn-success" onclick="ambilPengiriman(<?= $p['id'] ?>, '<?= $p['kode_pengiriman'] ?>')">
                                        <i class="bi bi-box-arrow-right"></i> Ambil
                                    </button>
                                <?php elseif($p['status'] == 'dalam_perjalanan'): ?>
                                    <button class="btn btn-sm btn-info" onclick="selesaikanPengiriman(<?= $p['id'] ?>, '<?= $p['kode_pengiriman'] ?>')">
                                        <i class="bi bi-check-circle"></i> Sampai Tujuan
                                    </button>
                                <?php endif; ?>
                                
                                <!-- Tombol Cetak Surat Jalan -->
                                <a href="cetak_surat_jalan.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-secondary">
                                    <i class="bi bi-printer"></i> Surat Jalan
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Detail Alamat -->
                    <div class="mt-2 pt-2 border-top">
                        <div class="row">
                            <div class="col-12">
                                <i class="bi bi-geo-alt text-warning"></i> 
                                <strong>Alamat Pengiriman:</strong> 
                                <span class="alamat-text"><?= htmlspecialchars($p['alamat_pengiriman']) ?></span>
                            </div>
                            <?php if($p['status'] == 'dalam_perjalanan' && $p['tgl_diambil']): ?>
                            <div class="col-12 mt-1">
                                <i class="bi bi-calendar-check text-success"></i> 
                                <small>Diambil pada: <?= date('d/m/Y H:i', strtotime($p['tgl_diambil'])) ?></small>
                            </div>
                            <?php endif; ?>
                            <?php if($p['status'] == 'selesai' && $p['tgl_sampai']): ?>
                            <div class="col-12 mt-1">
                                <i class="bi bi-flag-checkered text-success"></i> 
                                <small>Sampai pada: <?= date('d/m/Y H:i', strtotime($p['tgl_sampai'])) ?></small>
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function ambilPengiriman(id, kode) {
    Swal.fire({
        title: 'Ambil Pengiriman?',
        html: `Anda akan mengambil pengiriman <strong>${kode}</strong><br><br>Pastikan Anda sudah berada di lokasi untuk mengambil barang.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Ya, Ambil!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                text: 'Mengupdate status pengiriman',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=dalam_perjalanan'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Status pengiriman sudah Dalam Perjalanan',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal!', 'Terjadi kesalahan', 'error');
                }
            })
            .catch(() => {
                Swal.fire('Gagal!', 'Terjadi kesalahan jaringan', 'error');
            });
        }
    });
}

function selesaikanPengiriman(id, kode) {
    Swal.fire({
        title: 'Selesaikan Pengiriman?',
        html: `Konfirmasi bahwa paket <strong>${kode}</strong> sudah sampai ke tujuan?<br><br>Pastikan barang sudah diterima oleh pembeli.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#17a2b8',
        confirmButtonText: 'Ya, Selesai!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                text: 'Menyelesaikan pengiriman',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch('update_pengiriman.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + id + '&status=sampai_tujuan'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Pengiriman Selesai!',
                        text: 'Barang telah sampai tujuan',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal!', 'Terjadi kesalahan', 'error');
                }
            })
            .catch(() => {
                Swal.fire('Gagal!', 'Terjadi kesalahan jaringan', 'error');
            });
        }
    });
}
</script>

<?php require_once 'footer.php'; ?>