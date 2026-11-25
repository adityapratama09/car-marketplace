<?php
session_start();
require_once '../config/database.php';
require_once '../config/function_notifikasi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Ambil data dari form
$kode_pesanan = $_POST['kode_pesanan'] ?? $_GET['kode'] ?? '';
$metode_pembayaran = $_POST['metode_pembayaran'] ?? '';
$jenis_pembayaran = $_POST['jenis_pembayaran'] ?? 'lunas';
$bank_tujuan = $_POST['bank_tujuan'] ?? '';
$catatan = $_POST['catatan'] ?? '';

if (!$kode_pesanan) {
    $_SESSION['notif_umum'] = "Kode pesanan tidak ditemukan";
    $_SESSION['notif_umum_type'] = "danger";
    header("Location: pesanan_saya.php");
    exit();
}

// Ambil data pesanan
$sql = "SELECT p.*, m.merek, m.model, m.harga 
        FROM pesanan p 
        JOIN mobil m ON p.mobil_id = m.id 
        WHERE p.kode_pesanan = ? AND p.pembeli_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$kode_pesanan, $_SESSION['user_id']]);
$pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pesanan) {
    $_SESSION['notif_umum'] = "Pesanan tidak ditemukan";
    $_SESSION['notif_umum_type'] = "danger";
    header("Location: pesanan_saya.php");
    exit();
}

// Upload bukti transfer
$bukti_transfer = null;
if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $filename = $_FILES['bukti_transfer']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (in_array($ext, $allowed)) {
        $new_filename = time() . '_' . uniqid() . '.' . $ext;
        $upload_path = '../uploads/bukti_transfer/';
        
        if (!file_exists($upload_path)) {
            mkdir($upload_path, 0777, true);
        }
        
        if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $upload_path . $new_filename)) {
            $bukti_transfer = $new_filename;
        }
    }
}

// Upload KTP
$foto_ktp = null;
if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $filename = $_FILES['foto_ktp']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (in_array($ext, $allowed)) {
        $new_filename = time() . '_ktp_' . uniqid() . '.' . $ext;
        $upload_path = '../uploads/ktp/';
        
        if (!file_exists($upload_path)) {
            mkdir($upload_path, 0777, true);
        }
        
        if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $upload_path . $new_filename)) {
            $foto_ktp = $new_filename;
        }
    }
}

// Hitung jumlah yang harus dibayar
$jumlah_dibayar = 0;
if ($jenis_pembayaran == 'lunas') {
    $jumlah_dibayar = $pesanan['total_harga'];
    $status_pesanan = 'menunggu_konfirmasi'; // Menunggu konfirmasi admin untuk pelunasan
} else {
    // Kredit / DP 30%
    $jumlah_dibayar = round($pesanan['total_harga'] * 0.3);
    $status_pesanan = 'menunggu_konfirmasi'; // Menunggu konfirmasi admin untuk DP
}

// Update status pesanan dan simpan pembayaran
try {
    $pdo->beginTransaction();
    
    // Update status pesanan
    $sql = "UPDATE pesanan SET status = ?, jenis_pembayaran = ? WHERE kode_pesanan = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status_pesanan, $jenis_pembayaran, $kode_pesanan]);
    
    // Simpan ke tabel pembayaran (gunakan pesanan_id, bukan kode_pesanan)
    $sql = "INSERT INTO pembayaran (pesanan_id, kode_pembayaran, metode_pembayaran, jumlah_bayar, bukti_transfer, foto_ktp, catatan, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu')";
    $stmt = $pdo->prepare($sql);
    
    $kode_pembayaran = 'PY-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $stmt->execute([
        $pesanan['id'],
        $kode_pembayaran,
        $metode_pembayaran,
        $jumlah_dibayar,
        $bukti_transfer,
        $foto_ktp,
        $catatan
    ]);
    
    $pdo->commit();
    
    $_SESSION['notif_umum'] = "Pembayaran berhasil dikirim! Menunggu konfirmasi admin.";
    $_SESSION['notif_umum_type'] = "success";
    
    // ========== KIRIM NOTIFIKASI ==========
    // Notifikasi ke pembeli
    kirimNotifikasi($pdo, $_SESSION['user_id'], 
        '💰 Pembayaran Dikirim', 
        'Pembayaran untuk pesanan ' . $kode_pesanan . ' sebesar Rp ' . number_format($jumlah_dibayar, 0, ',', '.') . ' berhasil dikirim. Menunggu konfirmasi admin.',
        'pesanan_saya.php'
    );
    
    // Notifikasi ke admin
    kirimNotifikasiKeAdmin($pdo,
        '🆕 Pembayaran Baru',
        'Pembayaran dari ' . $_SESSION['username'] . ' untuk pesanan ' . $kode_pesanan . ' sebesar Rp ' . number_format($jumlah_dibayar, 0, ',', '.') . ' menunggu konfirmasi.',
        '../admin/pembayaran.php'
    );
    // ========== END NOTIFIKASI ==========
    
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['notif_umum'] = "Gagal memproses pembayaran: " . $e->getMessage();
    $_SESSION['notif_umum_type'] = "danger";
}

header("Location: pesanan_saya.php");
exit();
?>