<?php
$title = 'Manajemen Transaksi';
require_once 'header.php';

// ==================== HANDLE UPDATE STATUS PESANAN ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("SELECT mobil_id FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $mobil_id = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    if ($status == 'batal') {
        $stmt = $pdo->prepare("UPDATE mobil SET status = 'tersedia', stok = stok + 1 WHERE id = ?");
        $stmt->execute([$mobil_id]);
        echo '<script>alert("Pesanan dibatalkan! Status mobil dikembalikan ke tersedia."); window.location.href="transaksi.php";</script>';
        exit();
    }
    
    if ($status == 'selesai') {
        $stmt = $pdo->prepare("UPDATE mobil SET status = 'terjual' WHERE id = ?");
        $stmt->execute([$mobil_id]);
        $stmt = $pdo->prepare("UPDATE transaksi SET status = 'berhasil' WHERE pesanan_id = ?");
        $stmt->execute([$id]);
        echo '<script>alert("Pesanan selesai! Status mobil menjadi terjual."); window.location.href="transaksi.php";</script>';
        exit();
    }
    
    echo '<script>alert("Status pesanan berhasil diupdate!"); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE UPDATE STATUS PEMBAYARAN ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_pembayaran'])) {
    $id = $_POST['id'];
    $status = $_POST['status_pembayaran'];
    $stmt = $pdo->prepare("UPDATE pembayaran SET status = ? WHERE pesanan_id = ?");
    $stmt->execute([$status, $id]);
    
    if ($status == 'dikonfirmasi') {
        $stmt = $pdo->prepare("UPDATE pesanan SET status = 'dibayar' WHERE id = ?");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("UPDATE transaksi SET status = 'dp' WHERE pesanan_id = ?");
        $stmt->execute([$id]);
    }
    
    echo '<script>alert("Status pembayaran berhasil diupdate!"); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE PELUNASAN ====================
if (isset($_POST['lunaskan'])) {
    $id = $_POST['id'];
    $sisa_bayar = $_POST['sisa_bayar'];
    
    $stmt = $pdo->prepare("UPDATE transaksi SET status = 'berhasil' WHERE pesanan_id = ?");
    $stmt->execute([$id]);
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?");
    $stmt->execute([$id]);
    
    $stmt = $pdo->prepare("
        UPDATE mobil m 
        JOIN pesanan p ON m.id = p.mobil_id 
        SET m.status = 'terjual' 
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    
    echo '<script>alert("Pelunasan berhasil! Transaksi selesai."); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE KONFIRMASI REFUND ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi_refund'])) {
    $id = $_POST['id'];
    $alasan_refund = $_POST['alasan_refund'];
    
    $stmt = $pdo->prepare("UPDATE transaksi SET status = 'tidak_berhasil', catatan_refund = ? WHERE pesanan_id = ?");
    $stmt->execute([$alasan_refund, $id]);
    
    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'batal', catatan = ? WHERE id = ?");
    $stmt->execute([$alasan_refund, $id]);
    
    $stmt = $pdo->prepare("
        UPDATE mobil m 
        JOIN pesanan p ON m.id = p.mobil_id 
        SET m.status = 'tersedia', m.stok = m.stok + 1 
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    
    echo '<script>alert("Refund berhasil diproses! Status mobil tersedia kembali."); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== HANDLE HAPUS PESANAN ====================
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $stmt = $pdo->prepare("SELECT mobil_id FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    $mobil_id = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($mobil_id) {
        $stmt = $pdo->prepare("UPDATE mobil SET status = 'tersedia', stok = stok + 1 WHERE id = ?");
        $stmt->execute([$mobil_id]);
    }
    
    echo '<script>alert("Pesanan dihapus! Status mobil dikembalikan ke tersedia."); window.location.href="transaksi.php";</script>';
    exit();
}

// ==================== AMBIL SEMUA DATA (PERBAIKAN) ====================
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        u.username as pembeli_nama,
        u.email as pembeli_email,
        u.no_telp as pembeli_telp,
        u.alamat as pembeli_alamat,
        m.merek,
        m.model,
        m.tahun,
        m.warna,
        m.transmisi,
        m.harga as harga_mobil,
        m.foto as foto_mobil,
        m.status as status_booking,
        pen.username as penjual_nama,
        pay.id as pembayaran_id,
        pay.metode_pembayaran,
        pay.jumlah_bayar,
        pay.status as status_pembayaran,
        pay.bukti_transfer,
        pay.tanggal_bayar,
        pay.catatan as catatan_pembayaran,
        t.id as transaksi_id,
        t.status as status_transaksi,
        t.sisa_pembayaran,
        t.tanggal_lunas,
        t.catatan_refund
    FROM pesanan p
    JOIN users u ON p.pembeli_id = u.user_id
    JOIN mobil m ON p.mobil_id = m.id
    JOIN users pen ON m.penjual_id = pen.user_id
    LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
    LEFT JOIN transaksi t ON p.id = t.pesanan_id
    ORDER BY p.tanggal_pesanan DESC
");
$stmt->execute();
$transaksi = $stmt->fetchAll();
?>

<!-- CSS dan HTML selanjutnya SAMA PERSIS seperti kode Anda -->
<!-- ... -->

<?php require_once 'footer.php'; ?>