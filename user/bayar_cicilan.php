<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$kode_pesanan = $_GET['kode'] ?? '';

if (!$kode_pesanan) {
    header("Location: riwayat_pembayaran.php");
    exit();
}

// Ambil data pesanan dan cicilan yang belum dibayar
$stmt = $pdo->prepare("
    SELECT 
        p.id as pesanan_id,
        p.kode_pesanan,
        p.total_harga,
        p.tenor,
        p.cicilan_per_bulan,
        p.sisa_tagihan,
        m.merek,
        m.model,
        c.id as cicilan_id,
        c.cicilan_ke,
        c.jumlah_cicilan,
        c.tgl_jatuh_tempo
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    JOIN cicilan_kredit c ON p.id = c.pesanan_id
    WHERE p.kode_pesanan = ? AND p.pembeli_id = ? AND c.status = 'belum_bayar'
    ORDER BY c.cicilan_ke ASC
    LIMIT 1
");
$stmt->execute([$kode_pesanan, $user_id]);
$cicilan = $stmt->fetch();

if (!$cicilan) {
    // Cek apakah semua cicilan sudah lunas
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as sisa FROM cicilan_kredit c
        JOIN pesanan p ON c.pesanan_id = p.id
        WHERE p.kode_pesanan = ? AND p.pembeli_id = ? AND c.status = 'belum_bayar'
    ");
    $stmt->execute([$kode_pesanan, $user_id]);
    $sisa = $stmt->fetch()['sisa'];
    
    if ($sisa == 0) {
        $_SESSION['success'] = "Semua cicilan sudah lunas!";
    } else {
        $_SESSION['error'] = "Tidak ada cicilan yang perlu dibayar";
    }
    header("Location: riwayat_pembayaran.php");
    exit();
}

// PROSES PEMBAYARAN CICILAN (FORM SUBMIT BIASA)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar_cicilan'])) {
    $cicilan_id = $_POST['cicilan_id'];
    $jumlah_bayar = $_POST['jumlah_bayar'];
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'transfer';
    $bank_tujuan = $_POST['bank_tujuan'] ?? '';
    $catatan = $_POST['catatan'] ?? '';
    
    // Upload bukti transfer
    $bukti_transfer = '';
    if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION));
        $bukti_transfer = time() . '_' . rand(1000, 9999) . '.' . $ext;
        move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], "../uploads/bukti_transfer/" . $bukti_transfer);
    }
    
    $kode_pembayaran = 'PY-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // Simpan pembayaran
    $stmt = $pdo->prepare("
        INSERT INTO pembayaran (kode_pembayaran, pesanan_id, jumlah_bayar, metode_pembayaran, bukti_transfer, catatan, status, tanggal_bayar) 
        VALUES (?, ?, ?, ?, ?, ?, 'menunggu', NOW())
    ");
    $stmt->execute([$kode_pembayaran, $cicilan['pesanan_id'], $jumlah_bayar, $metode_pembayaran, $bukti_transfer, $catatan]);
    
    // Update status cicilan menjadi lunas
    $stmt = $pdo->prepare("UPDATE cicilan_kredit SET status = 'lunas', tgl_dibayar = NOW(), bukti_transfer = ? WHERE id = ?");
    $stmt->execute([$bukti_transfer, $cicilan_id]);
    
    // Update sisa tagihan di pesanan
    $sisa_baru = $cicilan['sisa_tagihan'] - $jumlah_bayar;
    $stmt = $pdo->prepare("UPDATE pesanan SET sisa_tagihan = ? WHERE id = ?");
    $stmt->execute([$sisa_baru, $cicilan['pesanan_id']]);
    
    // Cek apakah semua cicilan sudah lunas
    $stmt = $pdo->prepare("SELECT COUNT(*) as sisa FROM cicilan_kredit WHERE pesanan_id = ? AND status = 'belum_bayar'");
    $stmt->execute([$cicilan['pesanan_id']]);
    $sisa_cicilan = $stmt->fetch()['sisa'];
    
    if ($sisa_cicilan == 0) {
        $stmt = $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?");
        $stmt->execute([$cicilan['pesanan_id']]);
        $_SESSION['success'] = "🎉 Selamat! Semua cicilan telah lunas!";
    } else {
        $_SESSION['success'] = "✅ Pembayaran cicilan ke-" . $cicilan['cicilan_ke'] . " berhasil!";
    }
    
    header("Location: riwayat_pembayaran.php");
    exit();
}

$title = "Bayar Cicilan";
require_once 'header.php';
?>

<style>
    .card-payment {
        background: var(--bg-card);
        border-radius: 20px;
        padding: 24px;
        border: 1px solid var(--border-color);
        margin-bottom: 20px;
    }
    .info-cicilan {
        background: linear-gradient(135deg, #00a884, #008f6b);
        color: white;
        border-radius: 16px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .btn-bayar {
        background: #00a884;
        color: white;
        border: none;
        border-radius: 40px;
        padding: 14px;
        font-size: 16px;
        font-weight: bold;
        width: 100%;
        cursor: pointer;
    }
    .btn-bayar:hover {
        background: #008f6b;
    }
    .method-card {
        border: 2px solid var(--border-color);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 12px;
        cursor: pointer;
    }
    .method-card.selected {
        border-color: #00a884;
        background: rgba(0,168,132,0.1);
    }
    .bank-item {
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 8px;
        cursor: pointer;
    }
    .bank-item.selected {
        border-color: #00a884;
        background: rgba(0,168,132,0.1);
    }
    .form-control, .form-select {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 10px 12px;
        color: var(--text-primary);
        width: 100%;
    }
    .form-control:focus {
        border-color: #00a884;
        outline: none;
    }
</style>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="info-cicilan">
                <h5 class="mb-3"><i class="bi bi-credit-card"></i> Bayar Cicilan</h5>
                <div class="mb-2"><strong>Kode Pesanan:</strong> <?= $cicilan['kode_pesanan'] ?></div>
                <div class="mb-2"><strong>Mobil:</strong> <?= $cicilan['merek'] . ' ' . $cicilan['model'] ?></div>
                <div class="mb-2"><strong>Cicilan Ke-:</strong> <?= $cicilan['cicilan_ke'] ?> / <?= $cicilan['tenor'] ?></div>
                <div class="mb-2"><strong>Jatuh Tempo:</strong> <?= date('d F Y', strtotime($cicilan['tgl_jatuh_tempo'])) ?></div>
                <div class="mt-3"><strong>Jumlah yang Harus Dibayar:</strong></div>
                <div class="fs-2 fw-bold">Rp <?= number_format($cicilan['jumlah_cicilan'], 0, ',', '.') ?></div>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="cicilan_id" value="<?= $cicilan['cicilan_id'] ?>">
                <input type="hidden" name="jumlah_bayar" value="<?= $cicilan['jumlah_cicilan'] ?>">
                
                <div class="card-payment">
                    <h6><i class="bi bi-bank"></i> Metode Pembayaran</h6>
                    <div class="method-card selected" onclick="pilihMetode('transfer')">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="metode_pembayaran" value="transfer" id="transfer" checked>
                            <label class="form-check-label">
                                🏦 Transfer Bank (BCA, Mandiri, BNI, BRI)
                            </label>
                        </div>
                    </div>
                    <div class="method-card" onclick="pilihMetode('tunai')">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="metode_pembayaran" value="tunai" id="tunai">
                            <label class="form-check-label">
                                💵 Cash / Tunai
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="card-payment" id="bankBox">
                    <h6><i class="bi bi-building"></i> Pilih Bank Tujuan</h6>
                    <div class="bank-item selected" onclick="pilihBank('BCA')">
                        <input type="radio" name="bank_tujuan" value="BCA" checked> BCA - 8880 1234 5678 9012
                    </div>
                    <div class="bank-item" onclick="pilihBank('Mandiri')">
                        <input type="radio" name="bank_tujuan" value="Mandiri"> Mandiri - 1234 5678 9012 3456
                    </div>
                    <div class="bank-item" onclick="pilihBank('BNI')">
                        <input type="radio" name="bank_tujuan" value="BNI"> BNI - 5678 9012 3456 7890
                    </div>
                    <div class="bank-item" onclick="pilihBank('BRI')">
                        <input type="radio" name="bank_tujuan" value="BRI"> BRI - 9012 3456 7890 1234
                    </div>
                </div>
                
                <div class="card-payment">
                    <h6><i class="bi bi-upload"></i> Upload Bukti Transfer</h6>
                    <input type="file" name="bukti_transfer" class="form-control" accept="image/*" required>
                    <div class="small text-muted mt-1">Upload screenshot/foto bukti transfer (wajib untuk transfer bank)</div>
                </div>
                
                <div class="card-payment">
                    <h6><i class="bi bi-pencil"></i> Catatan (Opsional)</h6>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Nama pengirim dan bank asal"></textarea>
                </div>
                
                <button type="submit" name="bayar_cicilan" class="btn-bayar" onclick="return confirm('Konfirmasi pembayaran cicilan ini?')">
                    <i class="bi bi-check-circle"></i> Bayar Sekarang
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function pilihMetode(metode) {
    let transferRadio = document.getElementById('transfer');
    let tunaiRadio = document.getElementById('tunai');
    let bankBox = document.getElementById('bankBox');
    let uploadBox = document.querySelector('.card-payment input[name="bukti_transfer"]').closest('.card-payment');
    
    if (metode === 'transfer') {
        transferRadio.checked = true;
        bankBox.style.display = 'block';
        if (uploadBox) uploadBox.style.display = 'block';
        document.querySelectorAll('.method-card').forEach(card => card.classList.remove('selected'));
        event.currentTarget.classList.add('selected');
    } else {
        tunaiRadio.checked = true;
        bankBox.style.display = 'none';
        if (uploadBox) uploadBox.style.display = 'none';
        document.querySelectorAll('.method-card').forEach(card => card.classList.remove('selected'));
        event.currentTarget.classList.add('selected');
    }
}

function pilihBank(bank) {
    document.querySelectorAll('.bank-item').forEach(item => {
        item.classList.remove('selected');
        let radio = item.querySelector('input[type="radio"]');
        if (radio && radio.value === bank) {
            radio.checked = true;
            item.classList.add('selected');
        }
    });
}

// Set default
document.getElementById('bankBox').style.display = 'block';
</script>

<?php require_once 'footer.php'; ?>