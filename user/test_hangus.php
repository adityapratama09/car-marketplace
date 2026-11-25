<?php
require_once 'header.php';
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Khusus untuk testing - hanya admin atau user tertentu
if ($_SESSION['role'] != 'admin') {
    echo "Akses ditolak! Hanya admin.";
    exit;
}

if (isset($_GET['id'])) {
    $pesanan_id = (int)$_GET['id'];
    
    // Ambil data pesanan
    $stmt = $pdo->prepare("SELECT mobil_id, status FROM pesanan WHERE id = ?");
    $stmt->execute([$pesanan_id]);
    $pesanan = $stmt->fetch();
    
    if ($pesanan && $pesanan['status'] == 'menunggu_pembayaran') {
        // Force hangus manual
        $pdo->beginTransaction();
        try {
            // Update pesanan jadi hangus
            $pdo->prepare("UPDATE pesanan SET status = 'hangus' WHERE id = ?")->execute([$pesanan_id]);
            
            // Balikin stok mobil
            $pdo->prepare("UPDATE mobil SET stok = 1, status = 'tersedia' WHERE id = ?")->execute([$pesanan['mobil_id']]);
            
            $pdo->commit();
            echo "<div class='alert alert-success'>✅ Pesanan ID $pesanan_id berhasil dihanguskan! Stok mobil dikembalikan.</div>";
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>Pesanan tidak ditemukan atau sudah bukan status menunggu_pembayaran</div>";
    }
}

// Ambil semua pesanan yang status menunggu_pembayaran
$stmt = $pdo->prepare("
    SELECT p.*, m.merek, m.model 
    FROM pesanan p 
    JOIN mobil m ON p.mobil_id = m.id 
    WHERE p.status = 'menunggu_pembayaran'
    ORDER BY p.tanggal_pesanan DESC
");
$stmt->execute();
$pesanan_list = $stmt->fetchAll();
?>

<div class="container py-4">
    <h2>⚠️ TEST HANGUS PESANAN</h2>
    <p class="text-danger">Fitur ini hanya untuk testing! Klik tombol di bawah untuk force hangus pesanan.</p>
    
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Kode Pesanan</th>
                <th>Mobil</th>
                <th>Tanggal Pesan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($pesanan_list as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><?= $p['kode_pesanan'] ?></td>
                <td><?= $p['merek'] . ' ' . $p['model'] ?></td>
                <td><?= $p['tanggal_pesanan'] ?></td>
                <td>
                    <a href="?id=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin force hangus pesanan ini? Stok mobil akan dikembalikan.')">
                        <i class="bi bi-x-circle"></i> Force Hangus
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once 'footer.php'; ?>