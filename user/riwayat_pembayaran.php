<?php
// riwayat_pembayaran.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$title = "Riwayat Pembayaran & Cicilan";
require_once 'header.php';

$user_id = $_SESSION['user_id'];
$notif_cicilan = '';

// =========================================================================
// PROSES BAYAR ANGSURAN / PELUNASAN SISA KREDIT
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_bayar_cicilan'])) {
    $pesanan_id = (int)$_POST['pesanan_id'];
    $jenis_setoran = $_POST['jenis_setoran'] ?? 'angsuran'; // 'angsuran' atau 'pelunasan'
    $nominal_setor = (float)$_POST['nominal_setor'];
    $bank_pilihan = strtoupper($_POST['bank_cicilan'] ?? 'BCA');

    if (isset($_FILES['bukti_cicilan']) && $_FILES['bukti_cicilan']['error'] == 0) {
        if (!is_dir('../uploads')) {
            mkdir('../uploads', 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['bukti_cicilan']['name'], PATHINFO_EXTENSION));
        $nama_file_bukti = 'cicilan_' . time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['bukti_cicilan']['tmp_name'], '../uploads/' . $nama_file_bukti);

        $kode_inv = "INV-" . date("Ymd") . "-" . strtoupper(uniqid());
        $label_metode = ($jenis_setoran === 'pelunasan')
            ? "Pelunasan Sisa Kredit - " . $bank_pilihan
            : "Setoran Angsuran Kredit - " . $bank_pilihan;

        $stmtIns = $pdo->prepare("
            INSERT INTO pembayaran (pesanan_id, kode_pembayaran, jumlah_bayar, tanggal_bayar, metode_pembayaran, bukti_transfer, status)
            VALUES (?, ?, ?, NOW(), ?, ?, 'menunggu')
        ");
        $stmtIns->execute([$pesanan_id, $kode_inv, $nominal_setor, $label_metode, $nama_file_bukti]);

        $notif_cicilan = "<div class='alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4' role='alert'>
            <i class='bi bi-check-circle-fill me-2'></i> Bukti pembayaran angsuran/pelunasan sebesar <strong>Rp " . number_format($nominal_setor, 0, ',', '.') . "</strong> berhasil dikirim dan menunggu verifikasi admin.
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    } else {
        $notif_cicilan = "<div class='alert alert-danger rounded-3 border-0 shadow-sm mb-4'>
            <i class='bi bi-exclamation-triangle-fill me-2'></i> Harap unggah bukti transfer terlebih dahulu!
        </div>";
    }
}

// =========================================================================
// AMBIL PEMBAYARAN LANJUTAN (KECUALIKAN TAGIHAN BOOKING AWAL / MIN(id))
// =========================================================================
$sql = "SELECT p.*, 
               pes.kode_pesanan, 
               pes.total_harga as harga_mobil,
               pes.booking_fee,
               pes.jenis_pembayaran,
               pes.tenor, 
               pes.status as status_pesanan,
               m.merek, 
               m.model,
               m.tahun,
               (SELECT COALESCE(SUM(p2.jumlah_bayar), 0) 
                FROM pembayaran p2 
                WHERE p2.pesanan_id = pes.id 
                AND p2.id > (SELECT MIN(p3.id) FROM pembayaran p3 WHERE p3.pesanan_id = pes.id)
                AND LOWER(p2.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai')
               ) as total_angsuran_terverifikasi
        FROM pembayaran p
        JOIN pesanan pes ON p.pesanan_id = pes.id
        JOIN mobil m ON pes.mobil_id = m.id
        WHERE pes.pembeli_id = ?
        AND p.id > (
            SELECT MIN(p_awal.id) 
            FROM pembayaran p_awal 
            WHERE p_awal.pesanan_id = p.pesanan_id
        )
        ORDER BY 
            CASE 
                WHEN pes.status = 'diproses' AND pes.jenis_pembayaran = 'kredit' THEN 1
                WHEN LOWER(p.status) = 'menunggu' THEN 2
                ELSE 3
            END ASC,
            p.tanggal_bayar DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$riwayat = $stmt->fetchAll();

// Pisahkan Daftar Atas (Kredit / Cicilan Aktif yang masih ada utang) vs Daftar Bawah (Riwayat Lunas & Terkonfirmasi)
$kredit_aktif = [];
$riwayat_bawah = [];
$sudah_masuk_kredit = [];

foreach ($riwayat as $row) {
    $st_pesanan = strtolower(trim($row['status_pesanan'] ?? ''));
    $jenis = strtolower(trim($row['jenis_pembayaran'] ?? ''));

    if ($jenis === 'kredit' && $st_pesanan === 'diproses' && !in_array($row['pesanan_id'], $sudah_masuk_kredit)) {
        $sudah_masuk_kredit[] = $row['pesanan_id'];
        $kredit_aktif[] = $row;
    }
    $riwayat_bawah[] = $row;
}

// Menghitung statistik singkat (di luar booking fee)
$total_transaksi = count($riwayat);
$total_pengeluaran = 0;
foreach ($riwayat as $r) {
    $st = strtolower(trim($r['status']));
    if (in_array($st, ['dikonfirmasi', 'konfirmasi', 'success', 'disetujui', 'diterima', 'selesai'])) {
        $total_pengeluaran += $r['jumlah_bayar'];
    }
}
?>

<style>
    /* ========== KARTU RIWAYAT EDITORIAL ========== */
    .history-panel {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 20px;
        padding: 26px;
        box-shadow: var(--card-shadow);
    }

    .credit-active-card {
        background: var(--bg-surface);
        border: 1.5px solid rgba(249, 115, 22, 0.45);
        border-radius: 20px;
        padding: 22px 24px;
        margin-bottom: 18px;
        box-shadow: var(--card-shadow);
    }

    .credit-stat-strip {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 14px 18px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin: 14px 0 16px;
    }

    .metric-pill-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 18px;
        padding: 20px 22px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: var(--card-shadow);
        transition: transform 0.25s ease, border-color 0.25s ease;
    }

    .metric-pill-card:hover {
        transform: translateY(-3px);
        border-color: var(--accent);
    }

    .metric-pill-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: var(--accent-soft);
        color: var(--accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        flex-shrink: 0;
    }

    /* ========== TABEL BERSIH ADAPTIF DARK/LIGHT ========== */
    .table-editorial {
        color: var(--text-main);
        margin-bottom: 0;
    }

    .table-editorial thead th {
        background-color: var(--bg-input);
        color: var(--text-muted);
        border-bottom: 1px solid var(--border-subtle);
        font-weight: 700;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 14px 16px;
        white-space: nowrap;
    }

    .table-editorial thead th:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
    .table-editorial thead th:last-child  { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }

    .table-editorial tbody td {
        border-bottom: 1px solid var(--border-subtle);
        background-color: transparent;
        color: var(--text-main);
        vertical-align: middle;
        padding: 15px 16px;
        font-size: 13.5px;
    }

    .table-editorial tbody tr {
        transition: background-color 0.2s ease;
    }

    .table-editorial tbody tr:hover {
        background-color: var(--bg-surface-hover);
    }

    .table-editorial tbody tr:last-child td {
        border-bottom: none;
    }

    .code-tag {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        color: var(--text-main);
        padding: 4px 11px;
        border-radius: 99px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }

    /* BADGE STATUS PEMBAYARAN */
    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 99px;
        font-size: 11.5px;
        font-weight: 700;
    }

    .st-lunas {
        background: rgba(34, 197, 94, 0.14);
        color: #4ade80;
        border: 1px solid rgba(34, 197, 94, 0.28);
    }

    .st-cicil {
        background: rgba(56, 189, 248, 0.14);
        color: #38bdf8;
        border: 1px solid rgba(56, 189, 248, 0.28);
    }

    .st-pending {
        background: rgba(245, 158, 11, 0.14);
        color: #fbbf24;
        border: 1px solid rgba(245, 158, 11, 0.28);
    }

    .st-tolak {
        background: rgba(239, 68, 68, 0.14);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.28);
    }

    body.light-mode .st-lunas   { color: #16a34a; }
    body.light-mode .st-cicil   { color: #0284c7; }
    body.light-mode .st-pending { color: #d97706; }
    body.light-mode .st-tolak   { color: #dc2626; }

    .btn-back-soft {
        background: var(--bg-surface);
        color: var(--text-main);
        border: 1px solid var(--border-subtle);
        border-radius: 99px;
        padding: 9px 20px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.25s ease;
        cursor: pointer;
    }

    .btn-back-soft:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    .btn-amber-pill {
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 99px;
        padding: 9px 22px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.25s ease;
        cursor: pointer;
    }

    .btn-amber-pill:hover {
        background: var(--accent-hover);
        color: #ffffff;
        transform: translateY(-2px);
    }

    /* MODAL SOLID ANTI PUDAR & ANTI TERJEBAK STACKING CONTEXT */
    #modalBayarCicilan {
        z-index: 999999 !important;
    }

    #modalBayarCicilan .modal-content.modal-editorial {
        background-color: var(--bg-surface) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 22px;
        box-shadow: 0 25px 65px rgba(0, 0, 0, 0.85) !important;
        opacity: 1 !important;
    }

    .input-editorial {
        background-color: var(--bg-input) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 13.5px;
    }

    input[type="file"].input-editorial {
        padding: 8px 12px;
    }

    input[type="file"].input-editorial::-webkit-file-upload-button {
        background: var(--accent);
        border: none;
        border-radius: 8px;
        padding: 5px 12px;
        color: #ffffff;
        font-weight: 600;
        font-size: 12px;
        margin-right: 10px;
        cursor: pointer;
    }
</style>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 reveal-up">
    <div>
        <h4 class="fw-bold m-0" style="color: var(--text-main);">Riwayat & Kelanjutan Pembayaran</h4>
        <p class="text-muted small m-0 mt-1">Tagihan cicilan kredit aktif ditampilkan di atas, diikuti riwayat pembayaran lunas di bawah</p>
    </div>
    <a href="dashboard.php" class="btn-back-soft">
        <i class="bi bi-arrow-left"></i> Kembali ke Katalog
    </a>
</div>

<?= $notif_cicilan ?>

<!-- STATISTIK RINGKAS -->
<div class="row g-3 mb-4 reveal-up">
    <div class="col-md-6 col-lg-4">
        <div class="metric-pill-card">
            <div class="metric-pill-icon"><i class="bi bi-receipt-cutoff"></i></div>
            <div>
                <div class="text-muted small fw-medium">Total Pembayaran Unit</div>
                <div class="fs-5 fw-bold" style="color: var(--text-main);"><?= number_format($total_transaksi) ?> Transaksi</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="metric-pill-card">
            <div class="metric-pill-icon"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="text-muted small fw-medium">Total DP & Angsuran Masuk</div>
                <div class="fs-5 fw-bold" style="color: #22c55e;">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     BAGIAN ATAS: KREDIT / UTANG YANG HARUS DILANJUTKAN PEMBAYARANNYA
     ========================================================================= -->
<?php if (!empty($kredit_aktif)): ?>
<div class="mb-4 reveal-up">
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge rounded-pill px-3 py-2" style="background: var(--accent-soft); color: var(--accent); font-size: 12px;">
            <i class="bi bi-exclamation-circle-fill me-1"></i> Tagihan Cicilan Kredit Aktif (Prioritas Pembayaran)
        </span>
    </div>

    <?php foreach ($kredit_aktif as $kr): 
        $harga_mobil = (float)$kr['harga_mobil'];
        $booking_fee = (float)($kr['booking_fee'] ?? 500000);
        $tenor = max(12, (int)($kr['tenor'] ?? 12));
        $bunga_persen = ($tenor == 24) ? 8 : (($tenor == 36) ? 10 : 5);

        $dp_30 = round($harga_mobil * 0.30);
        $pokok_awal = max(0, $harga_mobil - $dp_30 - $booking_fee);
        $total_kewajiban_kredit = round($pokok_awal + ($pokok_awal * ($bunga_persen / 100)));
        $angsuran_bulanan = ceil($total_kewajiban_kredit / $tenor);

        $sudah_masuk_setelah_dp = max(0, (float)$kr['total_angsuran_terverifikasi'] - $dp_30);
        $sisa_utang_kredit = max(0, $total_kewajiban_kredit - $sudah_masuk_setelah_dp);
    ?>
    <div class="credit-active-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <div class="small text-muted fw-semibold">#<?= htmlspecialchars($kr['kode_pesanan']) ?> &bull; Tenor <?= $tenor ?> Bulan (Bunga <?= $bunga_persen ?>%)</div>
                <h5 class="fw-bold m-0 mt-1" style="color: var(--text-main);"><?= htmlspecialchars($kr['merek'] . ' ' . $kr['model']) ?> (<?= $kr['tahun'] ?>)</h5>
            </div>
            <span class="status-pill st-cicil">
                <i class="bi bi-pie-chart-fill"></i> DP 30% Terkonfirmasi &bull; Cicilan Berjalan
            </span>
        </div>

        <div class="credit-stat-strip">
            <div>
                <div class="small text-muted">Total Kewajiban Kredit</div>
                <div class="fw-bold" style="color: var(--text-main);">Rp <?= number_format($total_kewajiban_kredit, 0, ',', '.') ?></div>
            </div>
            <div>
                <div class="small text-muted">Angsuran / Bulan</div>
                <div class="fw-bold text-info">Rp <?= number_format($angsuran_bulanan, 0, ',', '.') ?></div>
            </div>
            <div>
                <div class="small text-muted">Sisa Utang Belum Lunas</div>
                <div class="fw-extrabold fs-6" style="color: var(--accent);">Rp <?= number_format($sisa_utang_kredit, 0, ',', '.') ?></div>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="button" class="btn-amber-pill" onclick="bukaModalCicilan(<?= (int)$kr['pesanan_id'] ?>, '<?= htmlspecialchars($kr['kode_pesanan'], ENT_QUOTES) ?>', <?= $angsuran_bulanan ?>, <?= $sisa_utang_kredit ?>)">
                <i class="bi bi-credit-card-2-back-fill"></i> Bayar Angsuran / Lunasi Sisa Kredit
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- =========================================================================
     BAGIAN BAWAH: RIWAYAT PEMBAYARAN LUNAS & TERKONFIRMASI ADMIN
     ========================================================================= -->
<div class="history-panel reveal-up">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold m-0" style="color: var(--text-main);">Daftar Riwayat Pembayaran (DP & Pelunasan)</h6>
        <small class="text-muted">Tidak menampilkan tagihan booking awal</small>
    </div>

    <?php if (empty($riwayat_bawah)): ?>
        <div class="text-center py-5">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; border-radius: 18px; background: var(--accent-soft); color: var(--accent); font-size: 28px;">
                <i class="bi bi-credit-card-2-front"></i>
            </div>
            <h5 class="fw-bold" style="color: var(--text-main);">Belum Ada Riwayat Pembayaran DP / Pelunasan</h5>
            <p class="text-muted small mx-auto mb-4" style="max-width: 420px;">
                Pembayaran DP 30% maupun pelunasan yang sudah Anda kirimkan akan muncul otomatis di halaman ini.
            </p>
            <a href="pesanan_saya.php" class="btn-amber-pill">
                <i class="bi bi-bag-check"></i> Cek Status Booking Saya
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-editorial">
                <thead>
                    <tr>
                        <th class="text-center" width="55">No</th>
                        <th>Kode Invoice</th>
                        <th>Kode Pesanan</th>
                        <th>Unit Mobil</th>
                        <th>Metode</th>
                        <th>Jumlah Bayar</th>
                        <th>Tanggal</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat_bawah as $index => $row): ?>
                        <?php 
                            $status_bersih = strtolower(trim($row['status'])); 
                            $st_pesanan = strtolower(trim($row['status_pesanan'] ?? ''));
                            $jenis = strtolower(trim($row['jenis_pembayaran'] ?? ''));
                        ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $index + 1 ?></td>
                            <td class="fw-bold" style="color: var(--accent);"><?= htmlspecialchars($row['kode_pembayaran'] ?: '-') ?></td>
                            <td><span class="code-tag"><?= htmlspecialchars($row['kode_pesanan']) ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['merek'] . ' ' . $row['model']) ?></td>
                            <td>
                                <span class="text-muted"><i class="bi bi-credit-card me-1" style="color: var(--accent);"></i><?= htmlspecialchars($row['metode_pembayaran']) ?></span>
                            </td>
                            <td class="fw-bold" style="color: #22c55e;">Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                            <td class="text-muted small"><?= date('d M Y, H:i', strtotime($row['tanggal_bayar'])) ?></td>
                            <td class="text-center">
                                <?php if (in_array($status_bersih, ['dikonfirmasi', 'konfirmasi', 'success', 'disetujui', 'diterima', 'selesai'])): ?>
                                    <?php if ($st_pesanan === 'selesai' || $jenis === 'lunas'): ?>
                                        <span class="status-pill st-lunas">
                                            <i class="bi bi-check-circle-fill"></i> Lunas & Dikonfirmasi
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill st-cicil">
                                            <i class="bi bi-pie-chart-fill"></i> DP Terkonfirmasi (Dicicil)
                                        </span>
                                    <?php endif; ?>
                                <?php elseif (in_array($status_bersih, ['ditolak', 'reject'])): ?>
                                    <span class="status-pill st-tolak">
                                        <i class="bi bi-x-circle-fill"></i> Ditolak
                                    </span>
                                <?php else: ?>
                                    <span class="status-pill st-pending">
                                        <i class="bi bi-hourglass-split"></i> Menunggu Verifikasi
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL BAYAR ANGSURAN / PELUNASAN SISA KREDIT -->
<div class="modal fade" id="modalBayarCicilan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-editorial">
            <div class="modal-header" style="border-bottom: 1px solid var(--border-subtle); padding: 18px 22px;">
                <h6 class="modal-title fw-bold m-0"><i class="bi bi-wallet2 me-2" style="color: var(--accent);"></i>Pembayaran Cicilan Kredit <span id="judulKodeCicilan"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="inputPesananIdCicilan">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Pilih Jenis Setoran</label>
                        <select name="jenis_setoran" id="selectJenisSetoran" class="form-select input-editorial" onchange="ubahNominalSetoran()">
                            <option value="angsuran">Bayar Angsuran 1 Bulan</option>
                            <option value="pelunasan">Lunasi Seluruh Sisa Utang Sekaligus</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Nominal Transfer (Rp)</label>
                        <input type="text" id="displayNominalSetor" class="form-control input-editorial fw-bold" style="color: var(--accent) !important; font-size: 16px;" readonly>
                        <input type="hidden" name="nominal_setor" id="inputNominalSetor">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Bank / VA Tujuan</label>
                        <select name="bank_cicilan" class="form-select input-editorial">
                            <option value="BCA">BCA Virtual Account - 8420 1234 5678 a/n PT MobilKu</option>
                            <option value="MANDIRI">MANDIRI Virtual Account - 13200 1234 5678 a/n PT MobilKu</option>
                            <option value="BRI">BRI Virtual Account - 0021 1234 5678 a/n PT MobilKu</option>
                            <option value="BNI">BNI Virtual Account - 8860 1234 5678 a/n PT MobilKu</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted">Upload Bukti Transfer <span class="text-danger">*</span></label>
                        <input type="file" name="bukti_cicilan" class="form-control input-editorial" accept="image/*" required>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid var(--border-subtle); padding: 14px 22px;">
                    <button type="button" class="btn-back-soft py-2 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="submit_bayar_cicilan" class="btn-amber-pill py-2 px-4">Kirim Bukti Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let currentAngsuranBulanan = 0;
    let currentSisaUtang = 0;

    function formatRupiahModal(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('modalBayarCicilan');
        if (modalEl) {
            // Pindahkan modal ke <body> paling luar agar tidak terjebak CSS transform .reveal-up
            document.body.appendChild(modalEl);
        }
    });

    function bukaModalCicilan(pesananId, kodePesanan, angsuranBulanan, sisaUtang) {
        currentAngsuranBulanan = Math.min(angsuranBulanan, sisaUtang);
        currentSisaUtang = sisaUtang;

        document.getElementById('inputPesananIdCicilan').value = pesananId;
        document.getElementById('judulKodeCicilan').innerText = '#' + kodePesanan;
        document.getElementById('selectJenisSetoran').value = 'angsuran';
        document.getElementById('inputNominalSetor').value = currentAngsuranBulanan;
        document.getElementById('displayNominalSetor').value = formatRupiahModal(currentAngsuranBulanan);

        const modalEl = document.getElementById('modalBayarCicilan');
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }

    function ubahNominalSetoran() {
        const jenis = document.getElementById('selectJenisSetoran').value;
        const nominal = (jenis === 'pelunasan') ? currentSisaUtang : currentAngsuranBulanan;
        document.getElementById('inputNominalSetor').value = nominal;
        document.getElementById('displayNominalSetor').value = formatRupiahModal(nominal);
    }
</script>

<?php require_once 'footer.php'; ?>