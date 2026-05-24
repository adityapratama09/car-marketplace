<?php
session_start();
require_once '../config/database.php';

$id_pesanan = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model, m.harga 
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    WHERE p.id = ? AND p.pembeli_id = ?
");
$stmt->execute([$id_pesanan, $user_id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    header('Location: pesanan.php');
    exit();
}

$booking_fee = $pesanan['booking_fee'] ?? 500000;
$total_harga = $pesanan['total_harga'];
$dp_30 = $total_harga * 0.3;
$sisa_setelah_dp = $total_harga - $dp_30;
$bunga_tahunan = 0.10;

$tenor = $_POST['tenor'] ?? 0;
$angsuran = 0;
$total_bunga = 0;
$total_kredit = 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hitung'])) {
    $tenor = $_POST['tenor'];
    $total_bunga = $sisa_setelah_dp * $bunga_tahunan * ($tenor / 12);
    $total_kredit = $sisa_setelah_dp + $total_bunga;
    $angsuran = $total_kredit / $tenor;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    $jenis_pembayaran = $_POST['jenis_pembayaran'];
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $bank_tujuan = $_POST['bank_tujuan'] ?? null;
    $catatan = $_POST['catatan'] ?? '';
    $tenor_bayar = $_POST['tenor_bayar'] ?? 0;
    
    // Tentukan jumlah yang dibayar
    if ($jenis_pembayaran == 'lunas') {
        $jumlah_bayar = $total_harga;
    } else {
        $jumlah_bayar = $dp_30;
    }
    
    // CEK DOUBLE DATA
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE pesanan_id = ? AND jumlah_bayar = ?");
    $stmt->execute([$id_pesanan, $jumlah_bayar]);
    $sudah_bayar = $stmt->fetchColumn();
    
    if ($sudah_bayar > 0) {
        $_SESSION['notif'] = "⚠️ Anda sudah melakukan pembayaran untuk pesanan ini!";
        $_SESSION['notif_type'] = 'warning';
        header('Location: pesanan.php');
        exit();
    }
    
    $bukti_transfer = null;
    
    // Upload bukti hanya jika metode Transfer dan bukan Cash
    if ($metode_pembayaran == 'transfer' && isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0) {
        $target_dir = "../uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $bukti_transfer = 'payment_' . time() . '_' . $_FILES['bukti']['name'];
        move_uploaded_file($_FILES['bukti']['tmp_name'], $target_dir . $bukti_transfer);
    }
    
    $kode_pembayaran = 'PAY-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // Simpan metode lengkap (termasuk bank jika ada)
    $metode_lengkap = $metode_pembayaran;
    if ($metode_pembayaran == 'transfer' && $bank_tujuan) {
        $metode_lengkap = 'Transfer Bank - ' . $bank_tujuan;
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO pembayaran 
        (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, catatan, status, tanggal_bayar) 
        VALUES (?, ?, ?, ?, ?, ?, 'menunggu', NOW())
    ");
    $stmt->execute([$id_pesanan, $kode_pembayaran, $metode_lengkap, $jumlah_bayar, $bukti_transfer, $catatan]);
    
    // Update status pesanan
    if ($jenis_pembayaran == 'lunas') {
        $status_pesanan = 'diproses'; // Lunas langsung diproses
    } else {
        $status_pesanan = 'diproses';
    }
    
    $pdo->prepare("
        UPDATE pesanan 
        SET status = ?, jenis_pembayaran = ?, tenor = ? 
        WHERE id = ?
    ")->execute([$status_pesanan, $jenis_pembayaran, $tenor_bayar, $id_pesanan]);
    
    $_SESSION['notif'] = "✅ Pembayaran berhasil dikirim! Menunggu konfirmasi admin.";
    header('Location: pesanan.php');
    exit();
}

$title = 'Form Pembayaran';
require_once 'header.php';
?>

<style>
body {
    background: #f4f7fb;
}

.payment-wrapper {
    max-width: 980px;
    margin: auto;
}

.payment-card {
    border: none;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 15px 35px rgba(0,0,0,.08);
    background: #fff;
}

.payment-header {
    background: linear-gradient(135deg, #0d6efd, #00a884);
    color: white;
    padding: 26px;
}

.info-box {
    background: #f8fafc;
    border: 1px solid #e9eef5;
    border-radius: 18px;
    padding: 20px;
    margin-bottom: 20px;
}

.price-box {
    background: linear-gradient(135deg, #fff7e6, #fff);
    border: 1px solid #ffe0a3;
    border-radius: 18px;
    padding: 22px;
    text-align: center;
    margin-bottom: 25px;
}

.price-box h3 {
    color: #f59f00;
    font-weight: 800;
}

.payment-option-wrapper {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.payment-option {
    border: 2px solid #e5e7eb;
    border-radius: 18px;
    padding: 18px 20px;
    cursor: pointer;
    transition: .3s;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
}

.payment-option:hover {
    border-color: #00a884;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,.06);
}

.payment-option.selected {
    border-color: #00a884;
    background: #f0fdf9;
}

.payment-left {
    display: flex;
    align-items: center;
    gap: 15px;
}

.payment-radio {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 3px solid #cbd5e1;
}

.payment-option.selected .payment-radio {
    border-color: #00a884;
    background: #00a884;
    box-shadow: inset 0 0 0 3px white;
}

.payment-badge {
    padding: 7px 14px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.payment-badge.success {
    background: #dcfce7;
    color: #166534;
}

.payment-badge.primary {
    background: #dbeafe;
    color: #1d4ed8;
}

.kredit-box {
    background: #f8fafc;
    border: 1px dashed #0d6efd;
    border-radius: 18px;
    padding: 20px;
    margin-top: 20px;
    display: none;
}

.tenor-btn {
    border-radius: 12px;
    padding: 12px;
    font-weight: 600;
}

.transfer-box {
    background: #eef6ff;
    border-left: 5px solid #0d6efd;
    border-radius: 16px;
    padding: 20px;
    margin-top: 25px;
}

.payment-slider {
    display: flex;
    gap: 15px;
    overflow-x: auto;
    padding-bottom: 10px;
    scrollbar-width: none;
}

.payment-slider::-webkit-scrollbar {
    display: none;
}

.pay-card {
    min-width: 240px;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 18px;
    padding: 18px;
    cursor: pointer;
    transition: .3s;
    display: flex;
    align-items: center;
    gap: 15px;
    flex-shrink: 0;
}

.pay-card:hover {
    transform: translateY(-4px);
    border-color: #00a884;
    box-shadow: 0 10px 20px rgba(0,0,0,.08);
}

.pay-card.active-pay {
    border-color: #00a884;
    background: #f0fdf9;
}

.pay-icon {
    width: 55px;
    height: 55px;
    border-radius: 15px;
    background: #eef6ff;
    color: #0d6efd;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.pay-icon.cash {
    background: #dcfce7;
    color: #166534;
}

.pay-info h6 {
    margin-bottom: 3px;
    font-weight: 700;
}

.pay-info small {
    color: #6b7280;
}

.form-control, .form-select {
    border-radius: 12px;
    padding: 12px;
}

label {
    font-weight: 600;
    margin-bottom: 6px;
}

.btn-bayar {
    background: linear-gradient(135deg, #00a884, #007f63);
    color: white;
    padding: 15px;
    border-radius: 14px;
    font-weight: 700;
    width: 100%;
    border: none;
    font-size: 17px;
    margin-top: 20px;
    cursor: pointer;
}

.btn-bayar:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.btn-bayar:hover:not(:disabled) {
    box-shadow: 0 10px 25px rgba(0,168,132,.3);
}

.bank-dropdown {
    margin-top: 15px;
    display: none;
}

.bank-dropdown.show {
    display: block;
}
</style>

<div class="payment-wrapper">
    <div class="mb-4">
        <a href="pesanan.php" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="payment-card">
        <div class="payment-header">
            <h4 class="mb-1">
                <i class="bi bi-credit-card"></i> Form Pembayaran
            </h4>
            <small>Lengkapi pembayaran untuk melanjutkan pesanan mobil Anda</small>
        </div>

        <div class="card-body p-4">
            <div class="info-box">
                <div class="row g-3">
                    <div class="col-md-6">
                        <small class="text-muted">Mobil</small>
                        <h6><?= $pesanan['merek'] . ' ' . $pesanan['model'] ?></h6>
                        <small class="text-muted">Kode Pesanan</small>
                        <h6><?= $pesanan['kode_pesanan'] ?></h6>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted">Total Harga</small>
                        <h6>Rp <?= number_format($total_harga, 0, ',', '.') ?></h6>
                        <small class="text-muted">Booking Fee</small>
                        <h6>Rp <?= number_format($booking_fee, 0, ',', '.') ?> <span class="badge bg-success">Sudah dibayar</span></h6>
                    </div>
                </div>
            </div>

            <div id="price_lunas" class="price-box">
                <small>Total yang harus dibayarkan</small>
                <h3>Rp <?= number_format($total_harga, 0, ',', '.') ?></h3>
                <small class="text-muted">Pembayaran penuh (LUNAS)</small>
            </div>

            <div id="price_kredit" class="price-box" style="display:none;">
                <small>DP yang harus dibayarkan sekarang</small>
                <h3>Rp <?= number_format($dp_30, 0, ',', '.') ?></h3>
                <small class="text-muted">DP 30% dari total harga mobil</small>
            </div>

            <form method="POST" enctype="multipart/form-data" id="formBayar">
                <input type="hidden" name="jenis_pembayaran" id="jenis_pembayaran" value="lunas">
                <input type="hidden" name="tenor_bayar" id="tenor_bayar" value="0">

                <h6 class="fw-bold mb-3">Pilih Jenis Pembayaran</h6>

                <div class="payment-option-wrapper">
                    <div class="payment-option selected" onclick="pilihJenis('lunas')" id="method_lunas">
                        <div class="payment-left">
                            <div class="payment-radio"></div>
                            <div>
                                <h6 class="mb-1 fw-bold">Pembayaran Lunas</h6>
                                <small class="text-muted">
                                    Bayar penuh sekarang
                                </small>
                            </div>
                        </div>
                        <div class="payment-badge success">LUNAS</div>
                    </div>

                    <div class="payment-option" onclick="pilihJenis('kredit')" id="method_kredit">
                        <div class="payment-left">
                            <div class="payment-radio"></div>
                            <div>
                                <h6 class="mb-1 fw-bold">Cicilan / Kredit</h6>
                                <small class="text-muted">
                                    Bayar DP 30% sekarang, sisanya dicicil per bulan
                                </small>
                            </div>
                        </div>
                        <div class="payment-badge primary">Kredit</div>
                    </div>
                </div>

                <div id="kredit_section" class="kredit-box">
                    <h6 class="fw-bold mb-3">Pilih Tenor Kredit</h6>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <button type="button" class="btn btn-outline-primary w-100 tenor-btn" onclick="pilihTenor(12, this)">12 Bulan</button>
                        </div>
                        <div class="col-6 col-md-3">
                            <button type="button" class="btn btn-outline-primary w-100 tenor-btn" onclick="pilihTenor(24, this)">24 Bulan</button>
                        </div>
                        <div class="col-6 col-md-3">
                            <button type="button" class="btn btn-outline-primary w-100 tenor-btn" onclick="pilihTenor(36, this)">36 Bulan</button>
                        </div>
                        <div class="col-6 col-md-3">
                            <button type="button" class="btn btn-outline-primary w-100 tenor-btn" onclick="pilihTenor(48, this)">48 Bulan</button>
                        </div>
                    </div>

                    <div id="hasil_kredit" class="mt-3" style="display:none;">
                        <div class="alert alert-success rounded-4 mb-0">
                            <strong>Rincian Kredit</strong><br>
                            Sisa setelah DP: Rp <?= number_format($sisa_setelah_dp, 0, ',', '.') ?><br>
                            Bunga 10%/tahun: Rp <span id="total_bunga">0</span><br>
                            Total Kredit: Rp <span id="total_kredit">0</span><br>
                            <strong>Angsuran/bulan: Rp <span id="angsuran">0</span></strong>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-3">Pilih Metode Pembayaran</label>

                    <div class="payment-slider" id="metodeSlider">
                        <div class="pay-card active-pay" onclick="pilihMetode('transfer', this)">
                            <div class="pay-icon">
                                <i class="bi bi-bank"></i>
                            </div>
                            <div class="pay-info">
                                <h6>Transfer Bank</h6>
                                <small>BCA, Mandiri, BNI, BRI</small>
                            </div>
                        </div>

                        <div class="pay-card" onclick="pilihMetode('cash', this)" id="cashOption">
                            <div class="pay-icon cash">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                            <div class="pay-info">
                                <h6>Cash / Tunai</h6>
                                <small>Bayar langsung ke showroom</small>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="metode_pembayaran" id="metode_pembayaran" value="transfer">
                    
                    <!-- Dropdown Pilih Bank (hanya untuk Transfer) -->
                    <div id="bankDropdown" class="bank-dropdown show">
                        <label class="mb-2">Pilih Bank Tujuan</label>
                        <select name="bank_tujuan" class="form-select" id="bank_tujuan">
                            <option value="BCA">BCA - 8880 1234 5678 9012</option>
                            <option value="Mandiri">Mandiri - 8890 1234 5678 9012</option>
                            <option value="BNI">BNI - 8860 1234 5678 9012</option>
                            <option value="BRI">BRI - 8881 1234 5678 9012</option>
                        </select>
                    </div>
                </div>

                <!-- Informasi Transfer (hanya untuk metode Transfer) -->
                <div id="infoTransfer" class="transfer-box">
                    <h6 class="fw-bold mb-2">
                        <i class="bi bi-bank"></i> Informasi Transfer
                    </h6>
                    <div id="bankInfo">
                        BCA: 8880 1234 5678 9012<br>
                        Mandiri: 8890 1234 5678 9012<br>
                        BNI: 8860 1234 5678 9012<br>
                        BRI: 8881 1234 5678 9012<br>
                    </div>
                    Atas nama: <strong>PT MobilKu</strong><br>
                    <strong class="text-danger">
                        Nominal: Rp <span id="nominalTransfer"><?= number_format($total_harga, 0, ',', '.') ?></span>
                    </strong>
                </div>

                <!-- Informasi Cash (hanya untuk metode Cash) -->
                <div id="infoCash" class="transfer-box" style="display:none;">
                    <h6 class="fw-bold mb-2">
                        <i class="bi bi-cash-stack"></i> Informasi Pembayaran Cash
                    </h6>
                    Silakan datang ke showroom kami:<br>
                    <strong>PT MobilKu Showroom</strong><br>
                    Jalan Raya No. 123, Jakarta Selatan<br>
                    Jam operasional: 09:00 - 17:00 WIB<br>
                    <br>
                    <strong class="text-danger">
                        Total yang harus dibayar: Rp <span id="nominalCash"><?= number_format($total_harga, 0, ',', '.') ?></span>
                    </strong>
                </div>

                <!-- Upload Bukti (hanya untuk Transfer) -->
                <div id="uploadBuktiDiv" class="mt-4 mb-3">
                    <label>Upload Bukti Transfer</label>
                    <input type="file" name="bukti" class="form-control" accept="image/*" required>
                    <small class="text-muted">Upload screenshot/foto bukti transfer</small>
                </div>

                <div class="mb-3">
                    <label>Catatan (Opsional)</label>
                    <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Nama pengirim dan bank asal"></textarea>
                </div>

                <button type="submit" name="bayar" class="btn-bayar" onclick="this.disabled=true; this.form.submit();">
                    <i class="bi bi-send-check"></i> <span id="btnText">Bayar Lunas Sekarang</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function pilihJenis(jenis) {
    // Update selected style
    document.querySelectorAll('.payment-option').forEach(card => {
        card.classList.remove('selected');
    });
    document.getElementById('method_' + jenis).classList.add('selected');
    document.getElementById('jenis_pembayaran').value = jenis;
    
    // Update price box
    let priceLunas = document.getElementById('price_lunas');
    let priceKredit = document.getElementById('price_kredit');
    let kreditSection = document.getElementById('kredit_section');
    let nominalTransfer = document.getElementById('nominalTransfer');
    let nominalCash = document.getElementById('nominalCash');
    let btnText = document.getElementById('btnText');
    
    // Sembunyikan option Cash untuk Kredit (kredit wajib transfer)
    let cashOption = document.getElementById('cashOption');
    
    if (jenis == 'kredit') {
        priceLunas.style.display = 'none';
        priceKredit.style.display = 'block';
        kreditSection.style.display = 'block';
        
        // Kredit: nominal DP 30%
        let dpValue = <?= $dp_30 ?>;
        nominalTransfer.innerText = formatRupiah(dpValue);
        nominalCash.innerText = formatRupiah(dpValue);
        btnText.innerHTML = 'Bayar DP 30% Sekarang';
        
        // Sembunyikan option Cash untuk kredit
        cashOption.style.display = 'none';
        
        // Pastikan metode saat ini transfer
        if (document.getElementById('metode_pembayaran').value == 'cash') {
            pilihMetode('transfer', document.querySelector('.pay-card'));
        }
    } else {
        priceLunas.style.display = 'block';
        priceKredit.style.display = 'none';
        kreditSection.style.display = 'none';
        document.getElementById('hasil_kredit').style.display = 'none';
        document.getElementById('tenor_bayar').value = 0;
        
        // Lunas: nominal total harga
        let totalValue = <?= $total_harga ?>;
        nominalTransfer.innerText = formatRupiah(totalValue);
        nominalCash.innerText = formatRupiah(totalValue);
        btnText.innerHTML = 'Bayar Lunas Sekarang';
        
        // Tampilkan option Cash untuk lunas
        cashOption.style.display = 'flex';
    }
}

function pilihTenor(tenor, btn) {
    document.getElementById('tenor_bayar').value = tenor;
    
    let sisaSetelahDp = <?= $sisa_setelah_dp ?>;
    let bungaTahunan = 0.10;
    let totalBunga = sisaSetelahDp * bungaTahunan * (tenor / 12);
    let totalKredit = sisaSetelahDp + totalBunga;
    let angsuran = totalKredit / tenor;
    
    document.getElementById('total_bunga').innerText = formatRupiah(totalBunga);
    document.getElementById('total_kredit').innerText = formatRupiah(totalKredit);
    document.getElementById('angsuran').innerText = formatRupiah(angsuran);
    
    document.getElementById('hasil_kredit').style.display = 'block';
    
    document.querySelectorAll('.tenor-btn').forEach(item => {
        item.classList.remove('btn-primary');
        item.classList.add('btn-outline-primary');
    });
    
    btn.classList.remove('btn-outline-primary');
    btn.classList.add('btn-primary');
}

function pilihMetode(metode, element) {
    document.querySelectorAll('.pay-card').forEach(card => {
        card.classList.remove('active-pay');
    });
    element.classList.add('active-pay');
    document.getElementById('metode_pembayaran').value = metode;
    
    let bankDropdown = document.getElementById('bankDropdown');
    let infoTransfer = document.getElementById('infoTransfer');
    let infoCash = document.getElementById('infoCash');
    let uploadBuktiDiv = document.getElementById('uploadBuktiDiv');
    
    if (metode == 'transfer') {
        bankDropdown.classList.add('show');
        infoTransfer.style.display = 'block';
        infoCash.style.display = 'none';
        uploadBuktiDiv.style.display = 'block';
        document.querySelector('#uploadBuktiDiv input').required = true;
    } else {
        bankDropdown.classList.remove('show');
        infoTransfer.style.display = 'none';
        infoCash.style.display = 'block';
        uploadBuktiDiv.style.display = 'none';
        document.querySelector('#uploadBuktiDiv input').required = false;
    }
}

function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID').format(angka);
}

// Update bank info saat dropdown berubah
document.getElementById('bank_tujuan')?.addEventListener('change', function() {
    let selectedBank = this.value;
    let bankInfo = document.getElementById('bankInfo');
    let bankNumber = '';
    
    switch(selectedBank) {
        case 'BCA':
            bankNumber = 'BCA: 8880 1234 5678 9012';
            break;
        case 'Mandiri':
            bankNumber = 'Mandiri: 8890 1234 5678 9012';
            break;
        case 'BNI':
            bankNumber = 'BNI: 8860 1234 5678 9012';
            break;
        case 'BRI':
            bankNumber = 'BRI: 8881 1234 5678 9012';
            break;
    }
    
    bankInfo.innerHTML = bankNumber + '<br>' + 
        'Mandiri: 8890 1234 5678 9012<br>' +
        'BNI: 8860 1234 5678 9012<br>' +
        'BRI: 8881 1234 5678 9012<br>';
});
</script>

<?php require_once 'footer.php'; ?>