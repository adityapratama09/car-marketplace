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

// Cek total dana booking yang sudah masuk
$stmtPaid = $pdo->prepare("
    SELECT COALESCE(SUM(jumlah_bayar), 0) 
    FROM pembayaran 
    WHERE pesanan_id = ? AND LOWER(TRIM(status)) IN ('diterima', 'konfirmasi', 'disetujui', 'selesai', 'dikonfirmasi', 'lunas', 'menunggu')
");
$stmtPaid->execute([$pesanan['id']]);
$sudah_dibayar = (float)$stmtPaid->fetchColumn();
if ($sudah_dibayar <= 0) {
    $sudah_dibayar = (float)($pesanan['booking_fee'] ?? 500000);
}

$title = "Pembayaran DP 30%";
require_once 'header.php';

$harga_mobil     = (float)$pesanan['total_harga'];
$booking_fee     = $sudah_dibayar;
$dp_30_persen    = round($harga_mobil * 0.30);
$sisa_pelunasan  = max(0, $harga_mobil - $dp_30_persen);

$pembayaran_berhasil = false;
$pesan_sukses = '';
$error_msg = '';

// =========================================================================
// PROSES SIMPAN PEMBAYARAN DP 30% + FOTO KTP (TUNAI / TRANSFER)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pembayaran'])) {
    $metode_dp    = strtolower(trim($_POST['metode_dp'] ?? 'transfer'));
    $bank_pilihan = strtoupper(trim($_POST['bank'] ?? 'BCA'));

    $nama_file_bukti = null;
    $nama_file_ktp   = $pesanan['foto_ktp'] ?? null;

    if (!is_dir('../uploads')) {
        mkdir('../uploads', 0777, true);
    }

    // 1. Validasi & Upload Foto KTP (Wajib jika belum pernah diupload)
    if (empty($nama_file_ktp)) {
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
            $error_msg = "Harap upload dokumen / foto KTP Anda untuk pembayaran DP 30%!";
        }
    }

    // 2. Validasi metode pembayaran (Tunai atau Transfer)
    if (empty($error_msg)) {
        if ($metode_dp === 'cash') {
            $metode_final    = "DP 30% - Tunai di Kantor (Cash)";
            $nama_file_bukti = 'cash.jpg';
        } else {
            $metode_final = "DP 30% - Transfer " . $bank_pilihan;
            if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
                $ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
                $nama_file_bukti = 'bukti_dp_' . time() . '_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], '../uploads/' . $nama_file_bukti);
            } else {
                $error_msg = "Harap upload bukti transfer pembayaran DP 30%!";
            }
        }
    }

    // 3. Simpan ke database
    if (empty($error_msg)) {
        $kode_pembayaran_otomatis = "INV-" . date("Ymd") . "-" . strtoupper(uniqid());

        try {
            $pdo->beginTransaction();

            // Catat pembayaran DP 30% dengan status menunggu verifikasi admin
            $stmtInsert = $pdo->prepare("
                INSERT INTO pembayaran (pesanan_id, kode_pembayaran, jumlah_bayar, tanggal_bayar, metode_pembayaran, bukti_transfer, status) 
                VALUES (?, ?, ?, NOW(), ?, ?, 'menunggu')
            ");
            $stmtInsert->execute([
                $pesanan['id'],
                $kode_pembayaran_otomatis,
                $dp_30_persen,
                $metode_final,
                $nama_file_bukti
            ]);

            // Update foto KTP & status pesanan
            $stmtUpdatePesanan = $pdo->prepare("
                UPDATE pesanan 
                SET foto_ktp = ?, 
                    status = 'dipesan'
                WHERE id = ?
            ");
            $stmtUpdatePesanan->execute([$nama_file_ktp, $pesanan['id']]);

            $pdo->commit();

            $pembayaran_berhasil = true;
            $pesan_sukses = "Pembayaran berhasil, silahkan tunggu konfirmasi dari admin.";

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

    .bank-choice-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin-bottom: 14px;
    }

    .bank-pill-btn {
        background: var(--bg-input);
        border: 1.5px solid var(--border-subtle);
        color: var(--text-main);
        border-radius: 12px;
        padding: 10px 8px;
        font-weight: 700;
        font-size: 13px;
        cursor: pointer;
        text-align: center;
        transition: all 0.2s ease;
    }

    .bank-pill-btn:hover {
        border-color: var(--accent);
    }

    .bank-pill-btn.active {
        border-color: var(--accent);
        background: var(--accent-soft);
        color: var(--accent);
    }

    .bank-rek-card {
        background: var(--bg-input);
        border: 1.5px solid rgba(249, 115, 22, 0.35);
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .rek-number {
        font-size: 1.25rem;
        font-weight: 800;
        letter-spacing: 0.8px;
        color: var(--text-main);
        font-family: monospace;
    }

    .btn-copy-rek {
        background: var(--accent-soft);
        border: 1px solid rgba(249, 115, 22, 0.35);
        color: var(--accent);
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .btn-copy-rek:hover,
    .btn-copy-rek.copied {
        background: var(--accent);
        color: #ffffff;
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

    @media (max-width: 576px) {
        .bank-choice-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<?php if ($pembayaran_berhasil): ?>
<div class="success-overlay" id="successOverlay">
    <div class="success-card-solid">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; border-radius: 50%; background: rgba(34, 197, 94, 0.16); color: #22c55e; font-size: 36px;">
            <i class="bi bi-check-lg"></i>
        </div>
        <h4 class="fw-bold mb-2" style="color: var(--text-main);">Pembayaran Berhasil!</h4>
        <p class="text-muted small mb-3"><?= htmlspecialchars($pesan_sukses) ?></p>
        <div class="small fw-semibold mb-4" style="color: var(--accent);">
            <span class="spinner-border spinner-border-sm me-2" role="status"></span>
            Mengalihkan ke Pesanan Saya dalam <span id="countdownNum">3</span> detik...
        </div>
        <a href="pesanan_saya.php" class="btn-amber-full">
            Lihat Status Pesanan <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</div>
<script>
    let sec = 3;
    const el = document.getElementById('countdownNum');
    const timer = setInterval(() => {
        sec--;
        if (el && sec >= 0) el.innerText = sec;
        if (sec <= 0) {
            clearInterval(timer);
            window.location.href = 'pesanan_saya.php';
        }
    }, 1000);
</script>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- HEADER HALAMAN -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 reveal-up">
            <div>
                <h4 class="fw-bold m-0" style="color: var(--text-main);">Pembayaran DP 30% &amp; Upload KTP</h4>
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
                <input type="hidden" name="metode_dp" id="metodeDpInput" value="transfer">
                <input type="hidden" name="bank" id="bankInput" value="BCA">

                <!-- 1. RINGKASAN PERHITUNGAN -->
                <div class="calc-box mb-4">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Harga Total Mobil:</span>
                        <span class="fw-semibold" style="color: var(--text-main);">Rp <?= number_format($harga_mobil, 0, ',', '.') ?></span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Booking Fee Masuk:</span>
                        <span class="fw-semibold text-success">Rp <?= number_format($booking_fee, 0, ',', '.') ?></span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Wajib Bayar DP (30%):</span>
                        <span class="fw-bold" style="color: var(--accent);">Rp <?= number_format($dp_30_persen, 0, ',', '.') ?></span>
                    </div>
                    <hr style="border-color: var(--border-subtle);" class="my-2">
                    <div class="d-flex justify-content-between small fw-bold">
                        <span style="color: var(--text-main);">Sisa Pelunasan Nanti (70%):</span>
                        <span style="color: var(--text-main);">Rp <?= number_format($sisa_pelunasan, 0, ',', '.') ?></span>
                    </div>
                    <div class="small text-muted mt-2" style="font-size: 11.5px;">
                        *Setelah DP 30% &amp; KTP diterima, perusahaan akan mengurus STNK (±2 minggu) dan BPKB (±2 bulan). Unit akan dikirim/diambil setelah <strong>pelunasan</strong>.
                    </div>
                </div>

                <!-- 2. PILIH METODE PEMBAYARAN DP: TRANSFER ATAU TUNAI -->
                <div class="mb-4">
                    <label class="form-label fw-bold mb-3" style="color: var(--text-main);">
                        1. Pilih Metode Pembayaran DP 30% <span class="text-danger">*</span>
                    </label>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="payment-option-box selected" id="optTransfer" onclick="setMetodeDp('transfer')">
                                <i class="bi bi-bank2 fs-2 d-block mb-2" style="color: var(--accent);"></i>
                                <span class="fw-bold d-block" style="color: var(--text-main);">Transfer Bank</span>
                                <small class="text-muted d-block mt-1" style="font-size: 11.5px;">Upload bukti transfer bank / VA</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="payment-option-box" id="optCash" onclick="setMetodeDp('cash')">
                                <i class="bi bi-cash-stack fs-2 d-block mb-2 text-success"></i>
                                <span class="fw-bold d-block" style="color: var(--text-main);">Tunai (Cash)</span>
                                <small class="text-muted d-block mt-1" style="font-size: 11.5px;">Bayar langsung di kantor showroom</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. PILIH BANK & TAMPILKAN NOMOR REKENING SIAP SALIN -->
                <div id="blokBank" class="mb-4">
                    <label class="form-label fw-bold mb-2" style="color: var(--text-main);">2. Pilih Bank Tujuan</label>

                    <div class="bank-choice-grid">
                        <button type="button" class="bank-pill-btn active" onclick="pilihBank('BCA', this)">BCA</button>
                        <button type="button" class="bank-pill-btn" onclick="pilihBank('MANDIRI', this)">MANDIRI</button>
                        <button type="button" class="bank-pill-btn" onclick="pilihBank('BRI', this)">BRI</button>
                        <button type="button" class="bank-pill-btn" onclick="pilihBank('BNI', this)">BNI</button>
                    </div>

                    <div class="bank-rek-card">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge" id="rekBankLabel" style="background: var(--accent-soft); color: var(--accent); font-weight: 700;">BCA</span>
                                <span class="small text-muted">a/n PT MobilKu Indonesia</span>
                            </div>
                            <div class="rek-number" id="rekDisplay">8880 1234 5678 9012</div>
                        </div>
                        <button type="button" class="btn-copy-rek" id="btnCopyRek" onclick="salinRekening()">
                            <i class="bi bi-clipboard"></i> <span>Salin Rekening</span>
                        </button>
                    </div>
                </div>

                <div id="uploadBox" class="mb-4">
                    <label class="form-label fw-bold mb-1" style="color: var(--text-main);">Upload Bukti Transfer DP 30% <span class="text-danger">*</span></label>
                    <input type="file" name="bukti_pembayaran" id="inputBuktiFile" class="form-control input-editorial" accept="image/*" required>
                    <small class="text-muted d-block mt-1" style="font-size: 11.5px;">
                        Transfer tepat sebesar <strong>Rp <?= number_format($dp_30_persen, 0, ',', '.') ?></strong> ke nomor rekening di atas.
                    </small>
                </div>

                <!-- 4. UPLOAD DOKUMEN / FOTO KTP -->
                <?php if (empty($pesanan['foto_ktp'])): ?>
                <div class="ktp-upload-card mb-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-person-vcard-fill fs-5" style="color: var(--accent);"></i>
                        <label class="form-label fw-bold m-0" style="color: var(--text-main);">
                            Dokumen / Foto e-KTP Pembeli <span class="text-danger">*</span>
                        </label>
                    </div>
                    <p class="text-muted small mb-3">
                        Wajib dilampirkan sebagai syarat pembayaran DP 30% untuk pengurusan STNK (±2 minggu) &amp; BPKB (±2 bulan).
                    </p>
                    <input type="file" name="foto_ktp" id="inputKtpFile" class="form-control input-editorial" accept="image/*,.pdf" required onchange="previewKtp(this)">
                    <small class="text-muted d-block mt-1" style="font-size: 11px;">Format: JPG, PNG, WEBP, atau PDF</small>

                    <div class="ktp-preview-wrap" id="ktpPreviewWrap">
                        <div class="small text-muted mb-1 fw-semibold">Pratinjau Dokumen KTP:</div>
                        <img id="ktpPreviewImg" src="#" alt="Preview KTP">
                        <div id="ktpPreviewPdf" class="small fw-bold text-warning py-2" style="display:none;">
                            <i class="bi bi-file-earmark-pdf-fill me-1"></i> File PDF KTP siap diunggah
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 5. TOTAL TAGIHAN DP 30% -->
                <div class="tagihan-highlight-box mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="small text-uppercase fw-bold text-muted">Tagihan DP 30% Sekarang</div>
                            <div class="small text-muted mt-1">Pelunasan sisa 70% dilakukan selama masa pengurusan STNK (2 minggu)</div>
                        </div>
                        <div class="tagihan-nominal">
                            Rp <?= number_format($dp_30_persen, 0, ',', '.') ?>
                        </div>
                    </div>
                </div>

                <button type="submit" name="submit_pembayaran" class="btn-amber-full mt-2">
                    <i class="bi bi-cloud-arrow-up-fill"></i> <span id="btnSubmitText">Kirim Pembayaran DP 30%</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    const daftarRekening = {
        'BCA':     { display: '8880 1234 5678 9012', raw: '8880123456789012' },
        'MANDIRI': { display: '13200 1234 5678',     raw: '1320012345678' },
        'BRI':     { display: '0021 1234 5678',      raw: '002112345678' },
        'BNI':     { display: '8860 1234 5678',      raw: '886012345678' }
    };

    let bankAktif = 'BCA';

    function pilihBank(bank, btn) {
        bankAktif = bank;
        document.getElementById('bankInput').value = bank;
        document.getElementById('rekBankLabel').innerText = bank;
        document.getElementById('rekDisplay').innerText = daftarRekening[bank].display;

        document.querySelectorAll('.bank-pill-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');

        const copyBtn = document.getElementById('btnCopyRek');
        copyBtn.classList.remove('copied');
        copyBtn.innerHTML = '<i class="bi bi-clipboard"></i> <span>Salin Rekening</span>';
    }

    function salinRekening() {
        const nomor = daftarRekening[bankAktif].raw;
        const copyBtn = document.getElementById('btnCopyRek');

        navigator.clipboard.writeText(nomor).then(function() {
            copyBtn.classList.add('copied');
            copyBtn.innerHTML = '<i class="bi bi-check2"></i> <span>Tersalin!</span>';
            setTimeout(() => {
                copyBtn.classList.remove('copied');
                copyBtn.innerHTML = '<i class="bi bi-clipboard"></i> <span>Salin Rekening</span>';
            }, 2000);
        });
    }

    function setMetodeDp(metode) {
        const optTransfer = document.getElementById('optTransfer');
        const optCash     = document.getElementById('optCash');
        const inputMetode = document.getElementById('metodeDpInput');
        const blokBank    = document.getElementById('blokBank');
        const uploadBox   = document.getElementById('uploadBox');
        const inputBukti  = document.getElementById('inputBuktiFile');

        optTransfer.classList.remove('selected');
        optCash.classList.remove('selected');

        if (metode === 'cash') {
            inputMetode.value = 'cash';
            optCash.classList.add('selected');
            blokBank.style.display = 'none';
            uploadBox.style.display = 'none';
            inputBukti.required = false;
        } else {
            inputMetode.value = 'transfer';
            optTransfer.classList.add('selected');
            blokBank.style.display = 'block';
            uploadBox.style.display = 'block';
            inputBukti.required = true;
        }
    }

    function previewKtp(input) {
        const wrap     = document.getElementById('ktpPreviewWrap');
        const img      = document.getElementById('ktpPreviewImg');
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
</script>

<?php require_once 'footer.php'; ?>