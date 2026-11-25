<?php
$title = 'Kelola Kurir';
require_once 'header.php';

// Tambah kurir
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_kurir'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $no_telp = $_POST['no_telp'];
    $kendaraan = $_POST['kendaraan'];
    $plat_nomor = $_POST['plat_nomor'];
    $password = password_hash('123456', PASSWORD_DEFAULT);
    
    try {
        $pdo->beginTransaction();
        
        // Insert ke users
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, no_telp) VALUES (?, ?, ?, 'kurir', ?)");
        $stmt->execute([$nama, $email, $password, $no_telp]);
        $user_id = $pdo->lastInsertId();
        
        // Insert ke kurir
        $stmt = $pdo->prepare("INSERT INTO kurir (user_id, nama_lengkap, no_telepon, kendaraan, plat_nomor) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $nama, $no_telp, $kendaraan, $plat_nomor]);
        
        $pdo->commit();
        $_SESSION['success'] = "Kurir berhasil ditambahkan!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal menambahkan kurir: " . $e->getMessage();
    }
    header("Location: kurir.php");
    exit();
}

// Ambil semua kurir
$stmt = $pdo->prepare("
    SELECT k.*, u.email, u.username 
    FROM kurir k 
    JOIN users u ON k.user_id = u.user_id 
    ORDER BY k.id DESC
");
$stmt->execute();
$kurir = $stmt->fetchAll();
?>

<style>
    .table-kurir th {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        color: white;
    }
</style>

<div class="d-flex justify-content-between mb-3">
    <h3><i class="bi bi-truck"></i> Kelola Kurir</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahKurirModal">
        <i class="bi bi-plus"></i> Tambah Kurir
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-kurir mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Kendaraan</th>
                        <th>Plat Nomor</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($kurir as $k): ?>
                    <tr>
                        <td><?= $k['id'] ?></td>
                        <td><?= htmlspecialchars($k['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($k['email']) ?></td>
                        <td><?= $k['no_telepon'] ?></td>
                        <td><?= $k['kendaraan'] ?></td>
                        <td><?= $k['plat_nomor'] ?></td>
                        <td>
                            <?php if($k['status'] == 'aktif'): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php elseif($k['status'] == 'sedang_antar'): ?>
                                <span class="badge bg-warning">Sedang Antar</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Offline</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Kurir -->
<div class="modal fade" id="tambahKurirModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus"></i> Tambah Kurir</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-2">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label>Kendaraan</label>
                        <select name="kendaraan" class="form-control">
                            <option value="Motor">Motor</option>
                            <option value="Mobil">Mobil</option>
                            <option value="Pickup">Pickup</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label>Plat Nomor</label>
                        <input type="text" name="plat_nomor" class="form-control">
                    </div>
                    <small class="text-muted">Password default: 123456</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_kurir" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>