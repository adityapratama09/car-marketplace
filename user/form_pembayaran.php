<?php
// form_pembayaran.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$kode_pesanan = $_GET['kode'] ?? '';

if (!$kode_pesanan) {
    header("Location: pesanan_saya.php");
    exit();
}

// Ambil data pesanan lengkap dengan mobil
$sql = "SELECT p.*, m.merek, m.model, m.tahun, m.harga as harga_asli 
        FROM pesanan p 
        JOIN mobil m ON p.mobil_id = m.id 
        WHERE p.kode_pesanan = ? AND p.pembeli_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$kode_pesanan, $_SESSION['user_id']]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit();
}

// Cek total dana yang sudah masuk (booking fee)
$stmtPaid = $pdo->prepare("
    SELECT COALESCE(SUM(jumlah_bayar), 0) 
    FROM pembayaran 
    WHERE pesanan_id = ? AND status IN ('diterima', 'konfirmasi', 'disetujui', 'selesai', 'menunggu')
");
$stmtPaid->execute([$pesanan['id']]);
$sudah_dibayar = (float)$stmtPaid->fetchColumn();
if ($sudah_dibayar <= 0) {
    $sudah_dibayar = (float)($pesanan['booking_fee'] ?? 500000);
}

$title = "Form Pembayaran";
require_once 'header.php';

$harga_mobil = (float)$pesanan['total_harga'];
$booking_fee = $sudah_dibayar;

// Hitung Sisa Harga Lunas (Harga Total dikurangi booking fee)
$sisa_harga_lunas = max(0, $harga_mobil - $booking_fee);

// SKEMA KREDIT:
// 1. DP 30% dibayar penuh tanpa dipotong booking fee
$dp_30_persen = round($harga_mobil * 0.30);
$dp_harus_dibayar = $dp_30_persen;

// 2. Sisa yang dicicil = Harga Mobil - DP 30% - Uang Booking
$pokok_pinjaman_cicil = max(0, $harga_mobil - $dp_30_persen - $booking_fee);

$pembayaran_berhasil = false;
$pesan_sukses = '';
$error_msg = '';

// =========================================================================
// PROSES SIMPAN DATA FORM PEMBAYARAN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pembayaran'])) {
    $jenis_pembayaran = $_POST['jenis_pembayaran'] ?? 'lunas';
    $metode_lunas = $_POST['metode_lunas'] ?? 'cash';
    $bank_pilihan = $_POST['bank'] ?? 'BCA';
    
    $nama_file_bukti = '';
    $nama_file_ktp = $pesanan['foto_ktp'] ?? null;
    $status_pembayaran = 'menunggu';
    $status_pesanan_baru = 'menunggu_pembayaran';
    
    if (!is_dir('../uploads')) {
        mkdir('../uploads', 0777, true);
    }

    if ($jenis_pembayaran === 'lunas') {
        $tenor = 0;
        $jumlah_bayar = $sisa_harga_lunas;

        if ($metode_lunas === 'cash') {
            $metode_final = "Tunai di Kantor (Cash)";
            $nama_file_bukti = 'cash.jpg';
        } else {
            $metode_final = "Transfer Pelunasan - " . strtoupper($bank_pilihan);
            if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
                $ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
                $nama_file_bukti = 'bukti_lunas_' . time() . '_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], '../uploads/' . $nama_file_bukti);
            } else {
                $error_msg = "Harap upload bukti transfer pelunasan!";
            }
        }

        $status_pesanan_baru = 'selesai';
        $status_pembayaran = 'diterima';
        $pesan_sukses = "Pelunasan sebesar Rp " . number_format($jumlah_bayar, 0, ',', '.') . " berhasil dicatat!";

    } else {
        // SKEMA KREDIT: BAYAR DP 30% PENUH, SISA (HARGA - DP - BOOKING FEE) DICICIL
        $tenor = (int)($_POST['tenor'] ?? 12);
        if (!in_array($tenor, [12, 24, 36])) {
            $tenor = 12;
        }
        $jumlah_bayar = $dp_harus_dibayar;

        $metode_final = "Transfer DP 30% (Tenor {$tenor} Bln) - " . strtoupper($bank_pilihan);

        // 1. Validasi & Upload Foto KTP (Wajib untuk Kredit)
        if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
            $ext_ktp = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext_ktp, $allowed_ext)) {
                $error_msg = "Format dokumen KTP harus berupa JPG, PNG, WEBP, atau PDF!";
            } else {
                $nama_file_ktp = 'ktp_' . $_SESSION['user_id'] . '_' . time() . '_' . uniqid() . '.' . $ext_ktp;
                move_uploaded_file($_FILES['foto_ktp']['tmp_name'], '../uploads/' . $nama_file_ktp);
            }
        } else {
            $error_msg = "Harap upload dokumen / foto KTP Anda untuk pengajuan kredit!";
        }

        // 2. Validasi & Upload Bukti Transfer DP 30%
        if (empty($error_msg)) {
            if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
                $ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
                $nama_file_bukti = 'bukti_dp_' . time() . '_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], '../uploads/' . $nama_file_bukti);
            } else {
                $error_msg = "Harap upload bukti transfer pembayaran DP 30%!";
            }
        }

        $status_pesanan_baru = 'dipesan';
        $status_pembayaran = 'menunggu';
        $pesan_sukses = "Pembayaran DP 30% sebesar Rp " . number_format($jumlah_bayar, 0, ',', '.') . " berhasil dikirim dan menunggu verifikasi!";
    }

    if (empty($error_msg)) {
        $kode_pembayaran_otomatis = "INV-" . date("Ymd") . "-" . strtoupper(uniqid());

        try {
            $pdo->beginTransaction();

            // 1. Catat ke Tabel Pembayaran
            $stmtInsert = $pdo->prepare("
                INSERT INTO pembayaran (pesanan_id, kode_pembayaran, jumlah_bayar, tanggal_bayar, metode_pembayaran, bukti_transfer, status) 
                VALUES (?, ?, ?, NOW(), ?, ?, ?)
            ");
            $stmtInsert->execute([$pesanan['id'], $kode_pembayaran_otomatis, $jumlah_bayar, $metode_final, $nama_file_bukti, $status_pembayaran]);

            // 2. Perbarui Tabel Pesanan
            $stmtUpdatePesanan = $pdo->prepare("
                UPDATE pesanan 
                SET jenis_pembayaran = ?, 
                    foto_ktp = ?,
                    tenor = ?,
                    status = ?
                WHERE id = ?
            ");
            $stmtUpdatePesanan->execute([$jenis_pembayaran, $nama_file_ktp, $tenor, $status_pesanan_baru, $pesanan['id']]);

            $pdo->commit();

            // Simpan session untuk memunculkan popup rating di dashboard.php (Katalog)
            $_SESSION['pending_rating'] = [
                'mobil_id' => $pesanan['mobil_id'],
                'nama_mobil' => $pesanan['merek'] . ' ' . $pesanan['model']
            ];

            $pembayaran_berhasil = true;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Gagal menyimpan transaksi: " . $e->getMessage();
        }
    }
}
?>

<style>
    .editorial-box {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 22px;
        padding: 28px;
        box-shadow: var(--card-shadow);
        margin-bottom: 36px;
    }

    .payment-option-box {
        background: var(--bg-input);
        border: 1.5px solid var(--border-subtle);
        border-radius: 16px;
        padding: 20px 16px;
        cursor: pointer;
        transition: all 0.25s ease;
        text-align: center;
        height: 100%;
        user-select: none;
    }

    .payment-option-box:hover {
        border-color: var(--accent);
        transform: translateY(-2px);
    }

    .payment-option-box.selected {
        border-color: var(--accent);
        background: var(--accent-soft);
        box-shadow: 0 6px 18px rgba(249, 115, 22, 0.14);
    }

    .input-editorial {
        background-color: var(--bg-input) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 12px;
        padding: 11px 14px;
        font-size: 14px;
    }

    .input-editorial:focus {
        border-color: var(--accent) !important;
        box-shadow: 0 0 0 3px var(--accent-soft) !important;
    }

    .tagihan-highlight-box {
        background: var(--accent-soft);
        border: 1.5px solid rgba(249, 115, 22, 0.35);
        border-radius: 16px;
        padding: 18px 20px;
    }

    .tagihan-nominal {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--accent);
        letter-spacing: -0.5px;
    }

    .calc-box {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        padding: 18px;
    }

    .ktp-upload-card {
        background: var(--bg-input);
        border: 1.5px dashed rgba(249, 115, 22, 0.45);
        border-radius: 16px;
        padding: 18px;
        margin-top: 18px;
    }

    .ktp-preview-wrap {
        display: none;
        margin-top: 12px;
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        padding: 10px;
        text-align: center;
    }

    .ktp-preview-wrap img {
        max-height: 170px;
        border-radius: 8px;
        object-fit: contain;
    }

    input[type="file"].input-editorial {
        padding: 8px 12px;
    }

    input[type="file"].input-editorial::-webkit-file-upload-button {
        background: var(--accent);
        border: none;
        border-radius: 8px;
        padding: 6px 14px;
        color: #ffffff;
        font-weight: 600;
        font-size: 12.5px;
        margin-right: 12px;
        cursor: pointer;
    }

    .btn-amber-full {
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 99px;
        padding: 14px 28px;
        font-size: 15px;
        font-weight: 700;
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 22px rgba(249, 115, 22, 0.3);
        cursor: pointer;
        text-decoration: none;
    }

    .btn-amber-full:hover {
        background: var(--accent-hover);
        color: #ffffff;
        transform: translateY(-2px);
    }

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
    }

    .btn-back-soft:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    /* OVERLAY SUKSES PEMBAYARAN (Z-INDEX TINGGI & SOLID, TIDAK TEMBUS PANDANG) */
    .success-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.82);
        backdrop-filter: blur(8px);
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .success-card-solid {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 24px;
        padding: 36px 28px;
        max-width: 420px;
        width: 100%;
        text-align: center;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
        animation: popIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }

    @keyframes popIn {
        from { transform: scale(0.9); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
</style>

<?php if ($pembayaran_berhasil): ?>
<!-- TAHAP 1: NOTIFIKASI PEMBAYARAN BERHASIL -> OTOMATIS KE KATALOG -->
<div class="success-overlay">
    <div class="success-card-solid">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; border-radius: 50%; background: rgba(34, 197, 94, 0.16); color: #22c55e; font-size: 36px;">
            <i class="bi bi-check-lg"></i>
        </div>
        <h4 class="fw-bold mb-2" style="color: var(--text-main);">Pembayaran Berhasil!</h4>
        <p class="text-muted small mb-3"><?= htmlspecialchars($pesan_sukses) ?></p>
        <div class="small fw-semibold mb-4" style="color: var(--accent);">
            <span class="spinner-border spinner-border-sm me-2" role="status"></span>
            Mengalihkan ke katalog dalam <span id="countdownNum">2</span> detik...
        </div>
        <a href="dashboard.php" class="btn-amber-full">
            Lanjut ke Katalog Sekarang <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</div>
<script>
    let sec = 2;
    const el = document.getElementById('countdownNum');
    const timer = setInterval(() => {
        sec--;
        if (el && sec >= 0) el.innerText = sec;
        if (sec <= 0) {
            clearInterval(timer);
            window.location.href = 'dashboard.php';
        }
    }, 1000);
</script>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- HEADER HALAMAN -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 reveal-up">
            <div>
                <h4 class="fw-bold m-0" style="color: var(--text-main);">Pembayaran Unit</h4>
                <p class="text-muted small m-0 mt-1">
                    <?= htmlspecialchars($pesanan['merek'] . ' ' . $pesanan['model']) ?> &bull; Kode Pesanan: <strong style="color: var(--accent);"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></strong>
                </p>
            </div>
            <a href="pesanan_saya.php" class="btn-back-soft">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <div class="editorial-box reveal-up">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="jenis_pembayaran" id="jenisPembayaranInput" value="lunas">
                <input type="hidden" name="jumlah_bayar" id="jumlah_bayar" value="<?= $sisa_harga_lunas ?>">

                <!-- 1. PILIH SKEMA: LUNAS ATAU KREDIT -->
                <div class="mb-4">
                    <label class="form-label fw-bold mb-3" style="color: var(--text-main);">
                        1. Pilih Skema Pembayaran <span class="text-danger">*</span>
                    </label>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="payment-option-box selected" id="optLunas" onclick="setJenisPembayaran('lunas')">
                                <i class="bi bi-patch-check-fill fs-2 d-block mb-2 text-success"></i>
                                <span class="fw-bold d-block" style="color: var(--text-main);">Pembayaran Lunas</span>
                                <small class="text-muted d-block mt-1" style="font-size: 11.5px;">Bayar sisa harga penuh sekaligus</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="payment-option-box" id="optKredit" onclick="setJenisPembayaran('kredit')">
                                <i class="bi bi-calendar-range fs-2 d-block mb-2" style="color: var(--accent);"></i>
                                <span class="fw-bold d-block" style="color: var(--text-main);">Skema Cicilan (Kredit)</span>
                                <small class="text-muted d-block mt-1" style="font-size: 11.5px;">Bayar DP 30% penuh + Upload KTP</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. PILIHAN KHUSUS LUNAS -->
                <div id="sectionLunas" class="mb-4">
                    <label class="form-label fw-bold mb-2" style="color: var(--text-main);">2. Metode Pelunasan</label>
                    <select name="metode_lunas" id="metodeLunasSelect" class="form-select input-editorial" onchange="toggleMetodeLunas()">
                        <option value="cash">Tunai / Cash di Kantor Showroom</option>
                        <option value="transfer">Transfer Bank / Virtual Account (VA)</option>
                    </select>
                </div>

                <!-- 3. PILIHAN KHUSUS KREDIT -->
                <div id="sectionKredit" class="mb-4" style="display:none;">
                    <label class="form-label fw-bold mb-2" style="color: var(--text-main);">2. Pilih Tenor Cicilan</label>
                    <select name="tenor" id="tenorSelect" class="form-select input-editorial" onchange="hitungSimulasiKredit()">
                        <option value="12">12 Bulan (1 Tahun) - Bunga 5% / Thn</option>
                        <option value="24">24 Bulan (2 Tahun) - Bunga 8% / Thn</option>
                        <option value="36">36 Bulan (3 Tahun) - Bunga 10% / Thn</option>
                    </select>

                    <!-- BOX SIMULASI KREDIT -->
                    <div class="calc-box mt-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Harga Total Mobil:</span>
                            <span class="fw-semibold" style="color: var(--text-main);">Rp <?= number_format($harga_mobil, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Wajib Bayar DP (30% Penuh):</span>
                            <span class="fw-bold" style="color: var(--accent);">Rp <?= number_format($dp_30_persen, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Sisa Harga Setelah DP 30%:</span>
                            <span class="fw-semibold" style="color: var(--text-main);">Rp <?= number_format($harga_mobil - $dp_30_persen, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Dikurangi Uang Booking Fee:</span>
                            <span class="fw-semibold text-success">- Rp <?= number_format($booking_fee, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between small fw-bold pt-2 mt-2" style="border-top: 1px dashed var(--border-subtle);">
                            <span style="color: var(--text-main);">Sisa Pokok yang Dicicil:</span>
                            <span style="color: var(--text-main);">Rp <?= number_format($pokok_pinjaman_cicil, 0, ',', '.') ?></span>
                        </div>
                        <hr style="border-color: var(--border-subtle);" class="my-2">
                        <div class="d-flex justify-content-between align-items-center fw-bold">
                            <span class="small" style="color: var(--text-main);">Estimasi Cicilan / Bulan (Sudah termasuk bunga):</span>
                            <span class="text-success fs-6" id="textAngsuran">Rp 0</span>
                        </div>
                    </div>

                    <!-- UPLOAD DOKUMEN / FOTO KTP -->
                    <div class="ktp-upload-card">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-person-vcard-fill fs-5" style="color: var(--accent);"></i>
                            <label class="form-label fw-bold m-0" style="color: var(--text-main);">
                                Dokumen / Foto e-KTP Pemohon <span class="text-danger">*</span>
                            </label>
                        </div>
                        <p class="text-muted small mb-3">
                            Wajib dilampirkan sebagai syarat pengajuan kredit DP 30%. Pastikan NIK dan foto pada KTP terbaca jelas.
                        </p>
                        <input type="file" name="foto_ktp" id="inputKtpFile" class="form-control input-editorial" accept="image/*,.pdf" onchange="previewKtp(this)">
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">Format: JPG, PNG, WEBP, atau PDF</small>

                        <div class="ktp-preview-wrap" id="ktpPreviewWrap">
                            <div class="small text-muted mb-1 fw-semibold">Pratinjau Dokumen KTP:</div>
                            <img id="ktpPreviewImg" src="#" alt="Preview KTP">
                            <div id="ktpPreviewPdf" class="small fw-bold text-warning py-2" style="display:none;">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> File PDF KTP siap diunggah
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. BANK TUJUAN & UPLOAD BUKTI TRANSFER -->
                <div id="blokBank" class="mb-4" style="display:none;">
                    <label class="form-label fw-bold mb-2" style="color: var(--text-main);">Pilih Bank / Virtual Account Tujuan</label>
                    <select name="bank" class="form-select input-editorial">
                        <option value="bca">BCA Virtual Account - 8420 1234 5678 a/n PT MobilKu</option>
                        <option value="mandiri">MANDIRI Virtual Account - 13200 1234 5678 a/n PT MobilKu</option>
                        <option value="bri">BRI Virtual Account - 0021 1234 5678 a/n PT MobilKu</option>
                        <option value="bni">BNI Virtual Account - 8860 1234 5678 a/n PT MobilKu</option>
                    </select>
                </div>

                <div id="uploadBox" class="mb-4" style="display:none;">
                    <label class="form-label fw-bold mb-1" id="labelBuktiTransfer" style="color: var(--text-main);">Upload Bukti Transfer <span class="text-danger">*</span></label>
                    <input type="file" name="bukti_pembayaran" id="inputBuktiFile" class="form-control input-editorial" accept="image/*">
                    <small class="text-muted d-block mt-1" id="hintBuktiTransfer" style="font-size: 11.5px;">Unggah foto struk atau screenshot transfer sesuai nominal tagihan di bawah</small>
                </div>

                <!-- 5. TOTAL TAGIHAN HARUS DIBAYAR SEKARANG -->
                <div class="tagihan-highlight-box mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="small text-uppercase fw-bold text-muted" id="labelTagihanSekarang">Tagihan Pelunasan Penuh</div>
                            <div class="small text-muted mt-1" id="sublabelTagihanSekarang">Harga unit dikurangi booking fee yang sudah masuk</div>
                        </div>
                        <div class="tagihan-nominal" id="displayTagihanNominal">
                            Rp <?= number_format($sisa_harga_lunas, 0, ',', '.') ?>
                        </div>
                    </div>
                </div>

                <button type="submit" name="submit_pembayaran" class="btn-amber-full mt-2">
                    <i class="bi bi-cloud-arrow-up-fill"></i> <span id="btnSubmitText">Kirim Konfirmasi Pelunasan</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const hargaMobil = <?= $harga_mobil ?>;
    const sisaHargaLunas = <?= $sisa_harga_lunas ?>;
    const dp30Persen = <?= $dp_30_persen ?>;
    const dpHarusDibayar = <?= $dp_harus_dibayar ?>;
    const pokokPinjamanCicil = <?= $pokok_pinjaman_cicil ?>;

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function setJenisPembayaran(jenis) {
        const optLunas = document.getElementById('optLunas');
        const optKredit = document.getElementById('optKredit');
        const jenisInput = document.getElementById('jenisPembayaranInput');
        const jumlahInput = document.getElementById('jumlah_bayar');
        const displayNominal = document.getElementById('displayTagihanNominal');
        const labelTagihan = document.getElementById('labelTagihanSekarang');
        const sublabelTagihan = document.getElementById('sublabelTagihanSekarang');
        const btnText = document.getElementById('btnSubmitText');
        const inputKtp = document.getElementById('inputKtpFile');

        optLunas.classList.remove('selected');
        optKredit.classList.remove('selected');

        if (jenis === 'lunas') {
            jenisInput.value = 'lunas';
            optLunas.classList.add('selected');
            
            document.getElementById('sectionLunas').style.display = 'block';
            document.getElementById('sectionKredit').style.display = 'none';
            
            if (inputKtp) inputKtp.required = false;

            jumlahInput.value = sisaHargaLunas;
            displayNominal.innerText = formatRupiah(sisaHargaLunas);
            labelTagihan.innerText = 'Tagihan Pelunasan Penuh (100%)';
            sublabelTagihan.innerText = 'Total harga unit dikurangi dana booking fee yang sudah masuk';
            btnText.innerText = 'Kirim Konfirmasi Pelunasan';
            
            toggleMetodeLunas();
        } else {
            jenisInput.value = 'kredit';
            optKredit.classList.add('selected');

            document.getElementById('sectionLunas').style.display = 'none';
            document.getElementById('sectionKredit').style.display = 'block';

            if (inputKtp) inputKtp.required = true;

            jumlahInput.value = dpHarusDibayar;
            displayNominal.innerText = formatRupiah(dpHarusDibayar);
            labelTagihan.innerText = 'Tagihan Pembayaran DP 30% Sekarang';
            sublabelTagihan.innerText = 'Sisa ' + formatRupiah(pokokPinjamanCicil) + ' (sudah dikurangi booking fee) akan dicicil per bulan';
            btnText.innerText = 'Kirim Konfirmasi DP 30% & Kredit';

            document.getElementById('blokBank').style.display = 'block';
            document.getElementById('uploadBox').style.display = 'block';
            document.getElementById('inputBuktiFile').required = true;
            document.getElementById('labelBuktiTransfer').innerHTML = 'Upload Bukti Transfer DP 30% <span class="text-danger">*</span>';
            document.getElementById('hintBuktiTransfer').innerText = 'Transfer sebesar ' + formatRupiah(dpHarusDibayar) + ' ke Virtual Account di atas';

            hitungSimulasiKredit();
        }
    }

    function toggleMetodeLunas() {
        const metode = document.getElementById('metodeLunasSelect').value;
        if (metode === 'transfer') {
            document.getElementById('blokBank').style.display = 'block';
            document.getElementById('uploadBox').style.display = 'block';
            document.getElementById('inputBuktiFile').required = true;
            document.getElementById('labelBuktiTransfer').innerHTML = 'Upload Bukti Transfer Pelunasan <span class="text-danger">*</span>';
            document.getElementById('hintBuktiTransfer').innerText = 'Transfer sebesar ' + formatRupiah(sisaHargaLunas) + ' ke Virtual Account di atas';
        } else {
            document.getElementById('blokBank').style.display = 'none';
            document.getElementById('uploadBox').style.display = 'none';
            document.getElementById('inputBuktiFile').required = false;
        }
    }

    function hitungSimulasiKredit() {
        const tenor = parseInt(document.getElementById('tenorSelect').value);
        let bungaPersen = 5;
        if (tenor === 24) bungaPersen = 8;
        if (tenor === 36) bungaPersen = 10;

        const totalBunga = pokokPinjamanCicil * (bungaPersen / 100);
        const totalUtang = pokokPinjamanCicil + totalBunga;
        const angsuranPerBulan = Math.ceil(totalUtang / tenor);

        document.getElementById('textAngsuran').innerText = formatRupiah(angsuranPerBulan) + ' / bln';
    }

    function previewKtp(input) {
        const wrap = document.getElementById('ktpPreviewWrap');
        const img = document.getElementById('ktpPreviewImg');
        const pdfBadge = document.getElementById('ktpPreviewPdf');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            wrap.style.display = 'block';

            if (file.type === 'application/pdf') {
                img.style.display = 'none';
                pdfBadge.style.display = 'block';
                pdfBadge.innerHTML = '<i class="bi bi-file-earmark-pdf-fill me-1"></i> ' + file.name;
            } else {
                pdfBadge.style.display = 'none';
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    img.style.display = 'inline-block';
                };
                reader.readAsDataURL(file);
            }
        } else {
            wrap.style.display = 'none';
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        setJenisPembayaran('lunas');
    });
</script>

<?php require_once 'footer.php'; ?>