<?php
$title = 'Pembayaran ke Penjual';
require_once 'header.php';

// Ambil data penjualan yang sudah selesai dan BELUM dibayar
$stmt = $pdo->prepare("
    SELECT 
        pj.id as penjualan_id,
        pj.kode_transaksi,
        pj.tanggal_transaksi,
        pj.total_harga,
        pj.harga_deal_penjual,
        pj.metode_pembayaran_penjual,
        pj.bank_tujuan_penjual,
        pj.no_rekening_penjual,
        u.username as pembeli_nama,
        pen.username as penjual_nama,
        pen.email as penjual_email,
        pen.no_telp as penjual_telp,
        m.merek,
        m.model,
        m.tahun,
        CASE 
            WHEN pj.harga_deal_penjual IS NOT NULL AND pj.harga_deal_penjual > 0 THEN pj.harga_deal_penjual 
            ELSE pj.total_harga 
        END as harga_yang_dibayarkan
    FROM penjualan_mobil pj
    JOIN users pen ON pj.penjual_id = pen.user_id
    LEFT JOIN mobil m ON pj.mobil_id = m.id
    LEFT JOIN users u ON m.penjual_id = u.user_id
    WHERE pj.status = 'selesai' 
    AND (pj.status_pembayaran_penjual IS NULL OR pj.status_pembayaran_penjual != 'dibayar')
    ORDER BY 
        CASE WHEN pj.metode_pembayaran_penjual IS NOT NULL AND pj.metode_pembayaran_penjual != '' THEN 0 ELSE 1 END,
        pj.tanggal_transaksi DESC
");
$stmt->execute();
$data_penjualan = $stmt->fetchAll();

// Hitung jumlah yang sudah siap dibayar vs menunggu pilihan penjual
$siap_bayar_count = 0;
$menunggu_pilihan_count = 0;
foreach ($data_penjualan as $row) {
    $metode_cek = trim($row['metode_pembayaran_penjual'] ?? '');
    if ($metode_cek !== '') {
        $siap_bayar_count++;
    } else {
        $menunggu_pilihan_count++;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    $id = $_POST['id'];
    $jumlah = $_POST['jumlah'];
    $catatan = $_POST['catatan'] ?? '';
    
    // Validasi ulang di backend: pastikan penjual sudah menentukan metode pembayaran
    $stmt_cek = $pdo->prepare("SELECT metode_pembayaran_penjual, bank_tujuan_penjual, no_rekening_penjual FROM penjualan_mobil WHERE id = ?");
    $stmt_cek->execute([$id]);
    $cek_pj = $stmt_cek->fetch();
    
    $metode_db = trim($cek_pj['metode_pembayaran_penjual'] ?? '');
    
    if (empty($metode_db)) {
        echo '<script>
            Swal.fire({
                icon: "warning",
                title: "Belum Bisa Dibayar",
                text: "Penjual belum menentukan metode pencairan dana (Cash atau Transfer).",
                background: "#161821",
                color: "#f8fafc",
                confirmButtonColor: "#8b84f8"
            }).then(function() {
                window.location.href = "pembayaran_penjual.php";
            });
        </script>';
        exit();
    }
    
    // Update status pembayaran penjual
    $stmt = $pdo->prepare("UPDATE penjualan_mobil SET status_pembayaran_penjual = 'dibayar', tgl_pembayaran_penjual = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    
    // Update status mobil menjadi 'tersedia' untuk ditampilkan di katalog
    $stmt = $pdo->prepare("
        UPDATE mobil SET status = 'tersedia' 
        WHERE id = (SELECT mobil_id FROM penjualan_mobil WHERE id = ?)
    ");
    $stmt->execute([$id]);
    
    echo '<script>
        Swal.fire({
            icon: "success",
            title: "Berhasil!",
            text: "Pembayaran ke penjual telah dikonfirmasi",
            background: "#161821",
            color: "#f8fafc",
            confirmButtonColor: "#8b84f8",
            timer: 1500,
            showConfirmButton: false
        }).then(function() {
            window.location.href = "pembayaran_penjual.php";
        });
    </script>';
    exit();
}
?>

<style>
    /* GRID & KARTU PENCAIRAN PENJUAL TEMA EXPT DARK */
    .grid-penjual {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 16px;
    }

    .card-penjual {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        overflow: hidden;
        transition: border-color 0.2s ease;
        display: flex;
        flex-direction: column;
    }

    .card-penjual:hover {
        border-color: var(--ex-purple, #8b84f8);
    }

    .card-penjual.card-waiting {
        border-color: rgba(245, 158, 11, 0.35);
    }

    .card-header-penjual {
        background-color: var(--ex-bg-input, #1d202b);
        padding: 12px 16px;
        border-bottom: 1px solid var(--ex-border, #242736);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .badge-siap {
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 10.5px;
        font-weight: 600;
    }

    .badge-menunggu-penjual {
        background: rgba(245, 158, 11, 0.15);
        color: #fbbf24;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 10.5px;
        font-weight: 600;
    }

    .badge-transfer {
        background: rgba(139, 132, 248, 0.18);
        color: #a5b4fc;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }

    .badge-cash {
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }

    .badge-belum-pilih {
        background: rgba(148, 163, 184, 0.12);
        color: #94a3b8;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }

    .card-body-penjual {
        padding: 16px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .info-col {
        flex: 1;
    }

    .lbl-muted {
        font-size: 11px;
        color: var(--ex-text-muted, #7c8296);
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .val-light {
        font-size: 14px;
        font-weight: 600;
        color: #f8fafc;
    }

    .harga-value {
        font-size: 17px;
        font-weight: 700;
        color: #4ade80;
        text-align: right;
    }

    .harga-asli {
        text-decoration: line-through;
        color: #f87171;
        font-size: 12px;
        text-align: right;
    }

    .divider {
        height: 1px;
        background: var(--ex-border, #242736);
        margin: 12px 0;
    }

    .metode-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .info-pengurangan {
        background: rgba(239, 68, 68, 0.12);
        border-left: 3px solid #f87171;
        padding: 8px 12px;
        margin-top: 8px;
        border-radius: 6px;
        font-size: 11.5px;
        color: #fca5a5;
    }

    .info-waiting-box {
        background: rgba(245, 158, 11, 0.12);
        border-left: 3px solid #fbbf24;
        padding: 9px 12px;
        margin-top: 8px;
        border-radius: 6px;
        font-size: 11.5px;
        color: #fde68a;
    }

    .aksi-group {
        display: flex;
        gap: 8px;
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid var(--ex-border, #242736);
        align-items: center;
    }

    .form-bayar {
        display: flex;
        gap: 6px;
        flex: 1;
    }

    .input-dark-sm {
        background-color: var(--ex-bg-input, #1d202b) !important;
        border: 1px solid var(--ex-border, #242736) !important;
        color: #f8fafc !important;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: 12px;
        flex: 1;
    }

    .input-dark-sm:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .btn-disabled-dark {
        background-color: #242736;
        color: #64748b;
        border: 1px solid #2e3244;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
        cursor: not-allowed;
    }

    .panel-empty {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        padding: 40px 20px;
    }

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
</style>

<!-- HEADER PEMBAYARAN PENJUAL -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold text-white m-0">Pembayaran ke Penjual</h5>
        <small style="color: var(--ex-text-muted);">Kelola pencairan dana hasil penjualan mobil setelah penjual memilih metode penerimaan dana</small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <span class="badge px-3 py-2" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; font-size: 12px;">
            Menunggu Pilihan Penjual: <?= $menunggu_pilihan_count ?>
        </span>
        <span class="badge px-3 py-2" style="background: rgba(34, 197, 94, 0.15); color: #4ade80; font-size: 12px;">
            Siap Dibayar: <?= $siap_bayar_count ?>
        </span>
    </div>
</div>

<?php if(count($data_penjualan) > 0): ?>
    <div class="grid-penjual">
        <?php foreach($data_penjualan as $t): 
            $diterima = $t['harga_yang_dibayarkan'];
            $harga_asli = $t['total_harga'];
            $ada_potongan = ($t['harga_deal_penjual'] && $t['harga_deal_penjual'] < $t['total_harga']);
            
            $metode_raw = trim($t['metode_pembayaran_penjual'] ?? '');
            $sudah_pilih_metode = ($metode_raw !== '');
            $is_transfer = ($sudah_pilih_metode && stripos($metode_raw, 'transfer') !== false);
            $rekening_lengkap = (!$is_transfer || (!empty(trim($t['bank_tujuan_penjual'] ?? '')) && !empty(trim($t['no_rekening_penjual'] ?? ''))));
            $bisa_dibayar = ($sudah_pilih_metode && $rekening_lengkap);
        ?>
        <div class="card-penjual <?= !$bisa_dibayar ? 'card-waiting' : '' ?>">
            <div class="card-header-penjual">
                <span class="fw-bold text-white small"><?= htmlspecialchars($t['kode_transaksi']) ?></span>
                <?php if($bisa_dibayar): ?>
                    <span class="badge-siap">SIAP DIBAYAR</span>
                <?php else: ?>
                    <span class="badge-menunggu-penjual">MENUNGGU PENJUAL</span>
                <?php endif; ?>
            </div>
            
            <div class="card-body-penjual">
                <div class="info-row">
                    <div class="info-col">
                        <div class="lbl-muted">Penjual</div>
                        <div class="val-light"><?= htmlspecialchars($t['penjual_nama']) ?></div>
                        <small class="text-secondary"><?= htmlspecialchars($t['penjual_email']) ?></small>
                    </div>
                    <div class="info-col text-end">
                        <div class="lbl-muted">Nominal Pencairan</div>
                        <div class="harga-value">Rp <?= number_format($diterima, 0, ',', '.') ?></div>
                        <?php if($ada_potongan): ?>
                        <div class="harga-asli">Asli: Rp <?= number_format($harga_asli, 0, ',', '.') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="info-row mb-0">
                    <div class="info-col">
                        <div class="lbl-muted">Unit Mobil</div>
                        <div class="val-light" style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($t['merek'] . ' ' . $t['model']) ?> (<?= $t['tahun'] ?>)</div>
                    </div>
                </div>
                
                <?php if($ada_potongan): ?>
                <div class="info-pengurangan">
                    <strong>Potongan Inspeksi:</strong> Terdapat penyesuaian harga hasil pengecekan fisik unit.
                </div>
                <?php endif; ?>

                <?php if(!$sudah_pilih_metode): ?>
                <div class="info-waiting-box">
                    <i class="bi bi-hourglass-split me-1"></i>
                    <strong>Menunggu Konfirmasi Penjual:</strong> Penjual belum memilih metode pencairan dana (Cash atau Transfer). Pembayaran belum dapat diproses.
                </div>
                <?php elseif($is_transfer && !$rekening_lengkap): ?>
                <div class="info-waiting-box">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <strong>Data Rekening Belum Lengkap:</strong> Penjual memilih Transfer namun belum melengkapi Bank / No. Rekening.
                </div>
                <?php endif; ?>
                
                <div class="divider"></div>
                
                <div class="metode-row">
                    <div>
                        <?php if(!$sudah_pilih_metode): ?>
                            <span class="badge-belum-pilih"><i class="bi bi-clock me-1"></i> Belum Ditentukan</span>
                        <?php elseif($is_transfer): ?>
                            <span class="badge-transfer"><i class="bi bi-bank me-1"></i> <?= htmlspecialchars($metode_raw) ?></span>
                        <?php else: ?>
                            <span class="badge-cash"><i class="bi bi-cash-stack me-1"></i> <?= htmlspecialchars($metode_raw) ?></span>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light border-secondary px-2 py-1" style="font-size: 11px;" onclick='showDetail(<?= htmlspecialchars(json_encode($t), ENT_QUOTES, "UTF-8") ?>, <?= $diterima ?>, <?= $harga_asli ?>, <?= $ada_potongan ? "true" : "false" ?>)'>
                        Detail Rekening
                    </button>
                </div>
                
                <div class="aksi-group">
                    <a href="cetak_kwitansi.php?id=<?= $t['penjualan_id'] ?>" target="_blank" class="btn btn-sm btn-outline-info px-2 text-nowrap" title="Cetak Kwitansi">
                        <i class="bi bi-printer"></i>
                    </a>
                    <?php if($bisa_dibayar): ?>
                        <form method="POST" class="form-bayar" onsubmit="return confirm('Konfirmasi pencairan Rp <?= number_format($diterima,0,',','.') ?> via <?= addslashes($metode_raw) ?> ke <?= addslashes($t['penjual_nama']) ?>?')">
                            <input type="hidden" name="id" value="<?= $t['penjualan_id'] ?>">
                            <input type="hidden" name="jumlah" value="<?= $diterima ?>">
                            <input type="hidden" name="metode_penjual" value="<?= htmlspecialchars($metode_raw) ?>">
                            <input type="text" name="catatan" class="input-dark-sm" placeholder="<?= $is_transfer ? 'No. Referensi Transfer' : 'Catatan Tunai' ?>">
                            <button type="submit" name="bayar" class="btn-ex-purple btn-sm px-3 text-nowrap">
                                Bayar
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="form-bayar">
                            <input type="text" class="input-dark-sm" placeholder="Menunggu pilihan penjual..." disabled>
                            <button type="button" class="btn-disabled-dark text-nowrap" disabled title="Penjual belum memilih metode pembayaran">
                                Menunggu
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="panel-empty text-center">
        <p class="fw-semibold text-white mb-1">Semua pembayaran sudah dikonfirmasi</p>
        <small class="text-secondary">Tidak ada pencairan dana pending yang perlu disetorkan ke penjual saat ini.</small>
    </div>
<?php endif; ?>

<!-- MODAL DETAIL PENCAIRAN -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Detail Rekening & Pencairan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3" id="modalDetailContent"></div>
        </div>
    </div>
</div>

<script>
function showDetail(data, diterima, hargaAsli, adaPotongan) {
    let metode = (data.metode_pembayaran_penjual || '').trim();
    let rekeningHtml = '';
    
    if (!metode) {
        rekeningHtml = `<div class="text-warning small"><i class="bi bi-hourglass-split me-1"></i>Penjual belum menentukan metode pembayaran (Cash / Transfer).</div>`;
    } else if (metode.toLowerCase().includes('transfer')) {
        if (data.bank_tujuan_penjual && data.no_rekening_penjual) {
            rekeningHtml = `
                <div class="mb-2">
                    <div class="lbl-muted">Bank Tujuan</div>
                    <div class="val-light">${data.bank_tujuan_penjual}</div>
                </div>
                <div class="mb-2">
                    <div class="lbl-muted">No. Rekening</div>
                    <div class="val-light" style="color: #8b84f8;">${data.no_rekening_penjual}</div>
                </div>
                <div class="mb-2">
                    <div class="lbl-muted">Atas Nama</div>
                    <div class="val-light">${data.penjual_nama}</div>
                </div>
            `;
        } else {
            rekeningHtml = `<div class="text-danger small">Penjual memilih Transfer, tetapi belum mengisi Bank & No. Rekening.</div>`;
        }
    } else {
        rekeningHtml = `<div class="text-success small"><i class="bi bi-cash-stack me-1"></i>Penjual memilih pencairan Tunai / Cash di showroom.</div>`;
    }
    
    let potonganHtml = '';
    if (adaPotongan) {
        potonganHtml = `
            <div class="border-top border-secondary pt-2 mt-2">
                <div class="lbl-muted text-danger">Harga Deal Setelah Inspeksi</div>
                <div class="fw-bold text-success">Rp ${new Intl.NumberFormat('id-ID').format(diterima)}</div>
                <div class="small text-secondary text-decoration-line-through">(Asli: Rp ${new Intl.NumberFormat('id-ID').format(hargaAsli)})</div>
            </div>
        `;
    }
    
    let html = `
        <div class="mb-2">
            <div class="lbl-muted">Kode Transaksi</div>
            <div class="val-light">${data.kode_transaksi}</div>
        </div>
        <div class="mb-2">
            <div class="lbl-muted">Penjual</div>
            <div class="val-light">${data.penjual_nama}</div>
            <small class="text-secondary">${data.penjual_email}</small>
        </div>
        <div class="mb-2">
            <div class="lbl-muted">Unit Mobil</div>
            <div class="val-light">${data.merek} ${data.model} (${data.tahun})</div>
        </div>
        ${potonganHtml ? potonganHtml : `
        <div class="mb-2">
            <div class="lbl-muted">Total Diterima</div>
            <div class="fw-bold text-success">Rp ${new Intl.NumberFormat('id-ID').format(diterima)}</div>
        </div>
        `}
        <div class="border-top border-secondary pt-2 mt-2">
            <div class="lbl-muted">Metode Pencairan</div>
            <div class="val-light">${metode ? metode : '<span class="text-warning">Belum Dipilih</span>'}</div>
        </div>
        ${rekeningHtml}
    `;
    
    document.getElementById('modalDetailContent').innerHTML = html;
    new bootstrap.Modal(document.getElementById('modalDetail')).show();
}
</script>

<?php require_once 'footer.php'; ?>