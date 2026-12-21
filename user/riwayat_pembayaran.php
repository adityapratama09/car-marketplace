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

$title = "Riwayat & Pelunasan Pembayaran";
require_once 'header.php';

$user_id = $_SESSION['user_id'];
$notif_bayar = '';

// =========================================================================
// PROSES KIRIM PEMBAYARAN DP 30% (+ KTP) ATAU PELUNASAN (TUNAI / TRANSFER)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_bayar_tahap'])) {
    $pesanan_id     = (int)$_POST['pesanan_id'];
    $tahap          = ($_POST['tahap'] ?? 'dp') === 'pelunasan' ? 'pelunasan' : 'dp';
    $nominal_setor  = (float)$_POST['nominal_setor'];
    $metode_pilihan = strtolower(trim($_POST['metode_pilihan'] ?? 'transfer'));
    $bank_pilihan   = strtoupper(trim($_POST['bank_tujuan'] ?? 'BCA'));

    $error_msg = '';
    $nama_file_bukti = null;

    // 1. Validasi & upload bukti transfer (wajib jika Transfer)
    if ($metode_pilihan === 'transfer') {
        if (!isset($_FILES['bukti_transfer']) || $_FILES['bukti_transfer']['error'] != 0) {
            $error_msg = "Harap unggah bukti transfer terlebih dahulu!";
        } else {
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION));
            $nama_file_bukti = $tahap . '_' . time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], '../uploads/' . $nama_file_bukti);
        }
    }

    // 2. Validasi & upload foto KTP (wajib jika tahap DP 30%)
    if (!$error_msg && $tahap === 'dp') {
        $stmtCekKtp = $pdo->prepare("SELECT foto_ktp FROM pesanan WHERE id = ? AND pembeli_id = ?");
        $stmtCekKtp->execute([$pesanan_id, $user_id]);
        $ktp_existing = $stmtCekKtp->fetchColumn();

        if (empty($ktp_existing)) {
            if (!isset($_FILES['foto_ktp']) || $_FILES['foto_ktp']['error'] != 0) {
                $error_msg = "Foto/scan KTP wajib diunggah untuk pembayaran DP 30%!";
            } else {
                if (!is_dir('../uploads')) {
                    mkdir('../uploads', 0777, true);
                }
                $ext_ktp = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));
                $nama_file_ktp = 'ktp_' . time() . '_' . uniqid() . '.' . $ext_ktp;
                move_uploaded_file($_FILES['foto_ktp']['tmp_name'], '../uploads/' . $nama_file_ktp);

                $pdo->prepare("UPDATE pesanan SET foto_ktp = ? WHERE id = ? AND pembeli_id = ?")
                    ->execute([$nama_file_ktp, $pesanan_id, $user_id]);
            }
        }
    }

    if ($error_msg) {
        $notif_bayar = "<div class='alert alert-danger rounded-3 border-0 shadow-sm mb-4'>
            <i class='bi bi-exclamation-triangle-fill me-2'></i> " . htmlspecialchars($error_msg) . "
        </div>";
    } else {
        $kode_inv = "INV-" . date("Ymd") . "-" . strtoupper(uniqid());
        if ($metode_pilihan === 'tunai') {
            $label_metode = ($tahap === 'pelunasan') ? "Pelunasan - Tunai" : "DP 30% - Tunai";
        } else {
            $label_metode = ($tahap === 'pelunasan') ? "Pelunasan - Transfer " . $bank_pilihan : "DP 30% - Transfer " . $bank_pilihan;
        }

        $stmtIns = $pdo->prepare("
            INSERT INTO pembayaran (pesanan_id, kode_pembayaran, jumlah_bayar, tanggal_bayar, metode_pembayaran, bukti_transfer, status)
            VALUES (?, ?, ?, NOW(), ?, ?, 'menunggu')
        ");
        $stmtIns->execute([$pesanan_id, $kode_inv, $nominal_setor, $label_metode, $nama_file_bukti]);

        $label_tahap = ($tahap === 'pelunasan') ? 'Pelunasan' : 'DP 30%';
        $notif_bayar = "<div class='alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4' role='alert'>
            <i class='bi bi-check-circle-fill me-2'></i> Pembayaran <strong>{$label_tahap}</strong> sebesar <strong>Rp " . number_format($nominal_setor, 0, ',', '.') . "</strong> berhasil dikirim dan menunggu verifikasi admin.
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    }
}

// =========================================================================
// AMBIL PESANAN AKTIF (YANG SUDAH DIKONFIRMASI BOOKINGNYA & BELUM LUNAS)
// =========================================================================
$stmtAktif = $pdo->prepare("
    SELECT pes.*,
           m.merek,
           m.model,
           m.tahun,
           (SELECT COALESCE(SUM(p2.jumlah_bayar), 0)
            FROM pembayaran p2
            WHERE p2.pesanan_id = pes.id
              AND p2.id > (SELECT MIN(p3.id) FROM pembayaran p3 WHERE p3.pesanan_id = pes.id)
              AND LOWER(p2.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas')
           ) AS total_bayar_lanjutan,
           (SELECT COUNT(*)
            FROM pembayaran p4
            WHERE p4.pesanan_id = pes.id
              AND p4.id > (SELECT MIN(p5.id) FROM pembayaran p5 WHERE p5.pesanan_id = pes.id)
              AND LOWER(TRIM(COALESCE(p4.status, ''))) IN ('menunggu', 'pending', '')
           ) AS jml_pending,
           (SELECT MAX(p6.tanggal_bayar)
            FROM pembayaran p6
            WHERE p6.pesanan_id = pes.id
              AND p6.id > (SELECT MIN(p7.id) FROM pembayaran p7 WHERE p7.pesanan_id = pes.id)
              AND LOWER(p6.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas')
           ) AS tgl_dp_terkonfirmasi
    FROM pesanan pes
    JOIN mobil m ON pes.mobil_id = m.id
    WHERE pes.pembeli_id = ?
      AND LOWER(TRIM(pes.status)) IN ('dikonfirmasi', 'diproses')
    ORDER BY pes.id DESC
");
$stmtAktif->execute([$user_id]);
$pesanan_aktif_list = $stmtAktif->fetchAll();

// =========================================================================
// AMBIL RIWAYAT PEMBAYARAN LANJUTAN (KECUALIKAN BOOKING AWAL / MIN(id))
// =========================================================================
$sql = "SELECT p.*, 
               pes.kode_pesanan, 
               pes.total_harga as harga_mobil,
               pes.booking_fee,
               pes.status as status_pesanan,
               m.merek, 
               m.model,
               m.tahun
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
                WHEN LOWER(p.status) = 'menunggu' THEN 1
                ELSE 2
            END ASC,
            p.tanggal_bayar DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$riwayat = $stmt->fetchAll();

// Statistik singkat (di luar booking fee)
$total_transaksi = count($riwayat);
$total_pengeluaran = 0;
foreach ($riwayat as $r) {
    $st = strtolower(trim($r['status']));
    if (in_array($st, ['dikonfirmasi', 'konfirmasi', 'success', 'disetujui', 'diterima', 'selesai', 'lunas'])) {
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

    .active-bill-card {
        background: var(--bg-surface);
        border: 1.5px solid rgba(249, 115, 22, 0.45);
        border-radius: 20px;
        padding: 22px 24px;
        margin-bottom: 18px;
        box-shadow: var(--card-shadow);
    }

    .bill-stat-strip {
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

    .table-editorial { color: var(--text-main); margin-bottom: 0; }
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
    .table-editorial tbody tr:hover { background-color: var(--bg-surface-hover); }
    .table-editorial tbody tr:last-child td { border-bottom: none; }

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

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 99px;
        font-size: 11.5px;
        font-weight: 700;
    }
    .st-lunas   { background: rgba(34, 197, 94, 0.14); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.28); }
    .st-dp      { background: rgba(56, 189, 248, 0.14); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.28); }
    .st-pending { background: rgba(245, 158, 11, 0.14); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.28); }
    .st-tolak   { background: rgba(239, 68, 68, 0.14); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.28); }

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
    .btn-back-soft:hover { border-color: var(--accent); color: var(--accent); }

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
    .btn-amber-pill:hover { background: var(--accent-hover); color: #ffffff; transform: translateY(-2px); }

    .btn-kwitansi {
        background: rgba(56, 189, 248, 0.14);
        color: #38bdf8;
        border: 1px solid rgba(56, 189, 248, 0.35);
        border-radius: 99px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .btn-kwitansi:hover {
        background: #38bdf8;
        color: #0f172a;
    }

    /* Kartu Info Rekening Dinamis di Modal */
    .bank-rek-card-modal {
        background: var(--bg-input);
        border: 1.5px solid rgba(249, 115, 22, 0.35);
        border-radius: 14px;
        padding: 14px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }
    .rek-number-modal {
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: 0.8px;
        color: var(--text-main);
        font-family: monospace;
    }
    .btn-copy-rek-modal {
        background: var(--accent-soft);
        border: 1px solid rgba(249, 115, 22, 0.35);
        color: var(--accent);
        border-radius: 10px;
        padding: 7px 14px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }
    .btn-copy-rek-modal:hover,
    .btn-copy-rek-modal.copied {
        background: var(--accent);
        color: #ffffff;
    }

    #modalBayarTahap { z-index: 999999 !important; }
    #modalBayarTahap .modal-content.modal-editorial {
        background-color: var(--bg-surface) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 22px;
        box-shadow: 0 25px 65px rgba(0, 0, 0, 0.85) !important;
    }
    .input-editorial {
        background-color: var(--bg-input) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 13.5px;
    }
    input[type="file"].input-editorial { padding: 8px 12px; }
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
        <h4 class="fw-bold m-0" style="color: var(--text-main);">Riwayat &amp; Kelanjutan Pembayaran</h4>
        <p class="text-muted small m-0 mt-1">Alur: Booking (Rp500rb) &rarr; DP 30% + KTP &rarr; Proses STNK (2 minggu) &rarr; Pelunasan &rarr; Pengiriman Unit</p>
    </div>
    <a href="dashboard.php" class="btn-back-soft">
        <i class="bi bi-arrow-left"></i> Kembali ke Katalog
    </a>
</div>

<?= $notif_bayar ?>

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
                <div class="text-muted small fw-medium">Total DP &amp; Pelunasan Masuk</div>
                <div class="fs-5 fw-bold" style="color: #22c55e;">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     BAGIAN ATAS: TAGIHAN AKTIF (DP 30% + KTP ATAU PELUNASAN 70%)
     ========================================================================= -->
<?php if (!empty($pesanan_aktif_list)): ?>
<div class="mb-4 reveal-up">
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge rounded-pill px-3 py-2" style="background: var(--accent-soft); color: var(--accent); font-size: 12px;">
            <i class="bi bi-exclamation-circle-fill me-1"></i> Tagihan Pembayaran Aktif
        </span>
    </div>

    <?php foreach ($pesanan_aktif_list as $psn): 
        $harga_mobil   = (float)$psn['total_harga'];
        $sudah_bayar   = (float)$psn['total_bayar_lanjutan'];
        $ada_pending   = ((int)$psn['jml_pending'] > 0);
        $dp_30         = round($harga_mobil * 0.30);
        $sisa_lunas    = max(0, $harga_mobil - $sudah_bayar);
        $is_tahap_dp   = ($sudah_bayar < $dp_30);
        $tahap_key     = $is_tahap_dp ? 'dp' : 'pelunasan';
        $nominal_wajib = $is_tahap_dp ? $dp_30 : $sisa_lunas;

        $base_tgl = !empty($psn['tgl_dp_terkonfirmasi']) ? $psn['tgl_dp_terkonfirmasi'] : date('Y-m-d');
        $est_stnk = date('d/m/Y', strtotime($base_tgl . ' +14 days'));
        $est_bpkb = date('d/m/Y', strtotime($base_tgl . ' +2 months'));
    ?>
    <div class="active-bill-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <div class="small text-muted fw-semibold">#<?= htmlspecialchars($psn['kode_pesanan']) ?></div>
                <h5 class="fw-bold m-0 mt-1" style="color: var(--text-main);"><?= htmlspecialchars($psn['merek'] . ' ' . $psn['model']) ?> (<?= $psn['tahun'] ?>)</h5>
            </div>
            <?php if ($ada_pending): ?>
                <span class="status-pill st-pending">
                    <i class="bi bi-hourglass-split"></i> Menunggu Verifikasi Admin
                </span>
            <?php elseif ($is_tahap_dp): ?>
                <span class="status-pill st-dp">
                    <i class="bi bi-person-vcard"></i> Wajib DP 30% + KTP (Maks. 1 Minggu)
                </span>
            <?php else: ?>
                <span class="status-pill st-dp">
                    <i class="bi bi-file-earmark-check"></i> Proses STNK &bull; Wajib Pelunasan
                </span>
            <?php endif; ?>
        </div>

        <div class="bill-stat-strip">
            <div>
                <div class="small text-muted">Harga Unit</div>
                <div class="fw-bold" style="color: var(--text-main);">Rp <?= number_format($harga_mobil, 0, ',', '.') ?></div>
            </div>
            <div>
                <div class="small text-muted">Sudah Terkonfirmasi</div>
                <div class="fw-bold text-success">Rp <?= number_format($sudah_bayar, 0, ',', '.') ?></div>
            </div>
            <div>
                <div class="small text-muted"><?= $is_tahap_dp ? 'Wajib DP 30%' : 'Sisa Pelunasan' ?></div>
                <div class="fw-extrabold fs-6" style="color: var(--accent);">Rp <?= number_format($nominal_wajib, 0, ',', '.') ?></div>
            </div>
            <?php if (!$is_tahap_dp): ?>
            <div>
                <div class="small text-muted">Estimasi Dokumen</div>
                <div class="small fw-semibold" style="color: var(--text-main);">STNK: <?= $est_stnk ?><br>BPKB: <?= $est_bpkb ?></div>
            </div>
            <?php endif; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                <?php if ($is_tahap_dp): ?>
                    *Unit akan diproses pengurusan STNK (2 minggu) &amp; BPKB (2 bulan) setelah DP 30% &amp; KTP diterima.
                <?php else: ?>
                    *Unit akan dikirim 2 minggu hari kerja setelah DP dan <strong>hanya dikirim jika sudah Lunas</strong>.
                <?php endif; ?>
            </small>

            <?php if (!$ada_pending): ?>
            <button type="button" class="btn-amber-pill"
                onclick="bukaModalBayar(<?= (int)$psn['id'] ?>, '<?= htmlspecialchars($psn['kode_pesanan'], ENT_QUOTES) ?>', '<?= $tahap_key ?>', <?= $nominal_wajib ?>, <?= empty($psn['foto_ktp']) ? 'true' : 'false' ?>)">
                <i class="bi bi-credit-card-2-back-fill"></i>
                <?= $is_tahap_dp ? 'Bayar DP 30% + Upload KTP' : 'Bayar Pelunasan Sekarang' ?>
            </button>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- =========================================================================
     BAGIAN BAWAH: RIWAYAT PEMBAYARAN (DP & PELUNASAN)
     ========================================================================= -->
<div class="history-panel reveal-up">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold m-0" style="color: var(--text-main);">Daftar Riwayat Pembayaran (DP &amp; Pelunasan)</h6>
        <small class="text-muted">Tidak menampilkan tagihan booking awal</small>
    </div>

    <?php if (empty($riwayat)): ?>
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
                        <th class="text-center">Kwitansi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $index => $row): ?>
                        <?php 
                            $status_bersih = strtolower(trim($row['status'])); 
                            $st_pesanan    = strtolower(trim($row['status_pesanan'] ?? ''));
                            $is_confirmed  = in_array($status_bersih, ['dikonfirmasi', 'konfirmasi', 'success', 'disetujui', 'diterima', 'selesai', 'lunas']);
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
                                <?php if ($is_confirmed): ?>
                                    <?php if ($st_pesanan === 'selesai'): ?>
                                        <span class="status-pill st-lunas">
                                            <i class="bi bi-check-circle-fill"></i> Lunas &amp; Siap Kirim
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill st-dp">
                                            <i class="bi bi-file-earmark-check"></i> DP Terkonfirmasi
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
                            <td class="text-center">
                                <?php if ($is_confirmed): ?>
                                    <a href="kwitansi.php?id=<?= (int)$row['id'] ?>" target="_blank" class="btn-kwitansi">
                                        <i class="bi bi-printer-fill"></i> Cetak
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL BAYAR DP 30% / PELUNASAN -->
<div class="modal fade" id="modalBayarTahap" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-editorial">
            <div class="modal-header" style="border-bottom: 1px solid var(--border-subtle); padding: 18px 22px;">
                <h6 class="modal-title fw-bold m-0">
                    <i class="bi bi-wallet2 me-2" style="color: var(--accent);"></i>
                    <span id="judulModalTahap">Pembayaran</span> <span id="judulKodePesanan"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="pesanan_id" id="inputPesananId">
                    <input type="hidden" name="tahap" id="inputTahap">
                    <input type="hidden" name="nominal_setor" id="inputNominalSetor">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Nominal Wajib (Rp)</label>
                        <input type="text" id="displayNominalSetor" class="form-control input-editorial fw-bold" style="color: var(--accent) !important; font-size: 16px;" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Metode Pembayaran</label>
                        <select name="metode_pilihan" id="selectMetode" class="form-select input-editorial" onchange="toggleMetodeBayar()">
                            <option value="transfer">Transfer Bank (Wajib Upload Bukti)</option>
                            <option value="tunai">Tunai / Cash (Bayar di Showroom)</option>
                        </select>
                    </div>

                    <div id="boxTransfer">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Bank / VA Tujuan</label>
                            <select name="bank_tujuan" id="selectBankTujuan" class="form-select input-editorial" onchange="updateInfoRekening()">
                                <option value="BCA">BCA</option>
                                <option value="MANDIRI">MANDIRI</option>
                                <option value="BRI">BRI</option>
                                <option value="BNI">BNI</option>
                            </select>
                        </div>

                        <!-- KARTU NOMOR REKENING OTOMATIS + TOMBOL SALIN -->
                        <div class="bank-rek-card-modal">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge" id="modalBankLabel" style="background: var(--accent-soft); color: var(--accent); font-weight: 700;">BCA</span>
                                    <span class="small text-muted">a/n PT MobilKu Indonesia</span>
                                </div>
                                <div class="rek-number-modal" id="modalRekDisplay">8880 1234 5678 9012</div>
                            </div>
                            <button type="button" class="btn-copy-rek-modal" id="btnCopyRekModal" onclick="salinRekeningModal()">
                                <i class="bi bi-clipboard"></i> <span>Salin</span>
                            </button>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Upload Bukti Transfer <span class="text-danger">*</span></label>
                            <input type="file" name="bukti_transfer" id="inputBuktiTransfer" class="form-control input-editorial" accept="image/*">
                        </div>
                    </div>

                    <div class="mb-2" id="boxUploadKtp" style="display: none;">
                        <label class="form-label small fw-bold text-muted">Upload Fotocopy / Foto KTP <span class="text-danger">*</span></label>
                        <input type="file" name="foto_ktp" id="inputFotoKtp" class="form-control input-editorial" accept="image/*">
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">Wajib untuk pengurusan STNK (±2 minggu) &amp; BPKB (±2 bulan).</small>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid var(--border-subtle); padding: 14px 22px;">
                    <button type="button" class="btn-back-soft py-2 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="submit_bayar_tahap" class="btn-amber-pill py-2 px-4">Kirim Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const daftarRekeningModal = {
        'BCA':     { display: '8880 1234 5678 9012', raw: '8880123456789012' },
        'MANDIRI': { display: '13200 1234 5678',     raw: '1320012345678' },
        'BRI':     { display: '0021 1234 5678',      raw: '002112345678' },
        'BNI':     { display: '8860 1234 5678',      raw: '886012345678' }
    };

    function updateInfoRekening() {
        const bank = document.getElementById('selectBankTujuan').value || 'BCA';
        const data = daftarRekeningModal[bank] || daftarRekeningModal['BCA'];
        document.getElementById('modalBankLabel').innerText = bank;
        document.getElementById('modalRekDisplay').innerText = data.display;

        const btnCopy = document.getElementById('btnCopyRekModal');
        btnCopy.classList.remove('copied');
        btnCopy.innerHTML = '<i class="bi bi-clipboard"></i> <span>Salin</span>';
    }

    function salinRekeningModal() {
        const bank = document.getElementById('selectBankTujuan').value || 'BCA';
        const nomor = (daftarRekeningModal[bank] || daftarRekeningModal['BCA']).raw;
        const btnCopy = document.getElementById('btnCopyRekModal');

        navigator.clipboard.writeText(nomor).then(function() {
            btnCopy.classList.add('copied');
            btnCopy.innerHTML = '<i class="bi bi-check2"></i> <span>Tersalin!</span>';
            setTimeout(() => {
                btnCopy.classList.remove('copied');
                btnCopy.innerHTML = '<i class="bi bi-clipboard"></i> <span>Salin</span>';
            }, 2000);
        });
    }

    function formatRupiahModal(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('modalBayarTahap');
        if (modalEl) {
            document.body.appendChild(modalEl);
        }
    });

    function bukaModalBayar(pesananId, kodePesanan, tahap, nominalWajib, perluKtp) {
        document.getElementById('inputPesananId').value = pesananId;
        document.getElementById('inputTahap').value = tahap;
        document.getElementById('inputNominalSetor').value = nominalWajib;
        document.getElementById('displayNominalSetor').value = formatRupiahModal(nominalWajib);
        document.getElementById('judulKodePesanan').innerText = '#' + kodePesanan;
        document.getElementById('judulModalTahap').innerText = (tahap === 'pelunasan') ? 'Pelunasan Unit' : 'Pembayaran DP 30%';

        const boxKtp = document.getElementById('boxUploadKtp');
        const inputKtp = document.getElementById('inputFotoKtp');
        if (tahap === 'dp' && perluKtp) {
            boxKtp.style.display = 'block';
            inputKtp.required = true;
        } else {
            boxKtp.style.display = 'none';
            inputKtp.required = false;
        }

        document.getElementById('selectMetode').value = 'transfer';
        document.getElementById('selectBankTujuan').value = 'BCA';
        updateInfoRekening();
        toggleMetodeBayar();

        const modalEl = document.getElementById('modalBayarTahap');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function toggleMetodeBayar() {
        const metode = document.getElementById('selectMetode').value;
        const boxTransfer = document.getElementById('boxTransfer');
        const inputBukti = document.getElementById('inputBuktiTransfer');
        if (metode === 'tunai') {
            boxTransfer.style.display = 'none';
            inputBukti.required = false;
        } else {
            boxTransfer.style.display = 'block';
            inputBukti.required = true;
        }
    }
</script>

<?php require_once 'footer.php'; ?>