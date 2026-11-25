<?php
$title = 'Profil Kurir';
require_once 'header.php';

$kurir_id = $_SESSION['kurir_id'];

// Ambil data kurir
$stmt = $pdo->prepare("
    SELECT k.*, u.username, u.email, u.no_telp as user_telp, u.created_at as register_date
    FROM kurir k
    JOIN users u ON k.user_id = u.user_id
    WHERE k.id = ?
");
$stmt->execute([$kurir_id]);
$kurir = $stmt->fetch();

// Update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profil'])) {
    $nama_lengkap = $_POST['nama_lengkap'];
    $no_telepon = $_POST['no_telepon'];
    $kendaraan = $_POST['kendaraan'];
    $plat_nomor = $_POST['plat_nomor'];
    $alamat = $_POST['alamat'];
    
    $stmt = $pdo->prepare("
        UPDATE kurir SET 
            nama_lengkap = ?, 
            no_telepon = ?, 
            kendaraan = ?, 
            plat_nomor = ?, 
            alamat = ? 
        WHERE id = ?
    ");
    $stmt->execute([$nama_lengkap, $no_telepon, $kendaraan, $plat_nomor, $alamat, $kurir_id]);
    
    $_SESSION['success'] = "Profil berhasil diupdate!";
    header("Location: profil.php");
    exit();
}
?>

<style>
    .profile-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .profile-photo {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
    }
    .profile-photo i {
        font-size: 60px;
        color: white;
    }
</style>

<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="profile-card text-center">
            <div class="profile-photo">
                <i class="bi bi-person"></i>
            </div>
            <h5><?= htmlspecialchars($kurir['nama_lengkap']) ?></h5>
            <p class="text-muted"><?= $kurir['email'] ?></p>
            <hr>
            <div class="text-start">
                <div><i class="bi bi-telephone"></i> <?= $kurir['no_telepon'] ?></div>
                <div><i class="bi bi-truck"></i> <?= $kurir['kendaraan'] ?> - <?= $kurir['plat_nomor'] ?></div>
                <div><i class="bi bi-calendar"></i> Bergabung: <?= date('d/m/Y', strtotime($kurir['register_date'])) ?></div>
                <div><i class="bi bi-geo-alt"></i> <?= $kurir['alamat'] ? htmlspecialchars(substr($kurir['alamat'], 0, 30)) : 'Belum diisi' ?>...</div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="profile-card">
            <h5><i class="bi bi-pencil-square"></i> Edit Profil</h5>
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($kurir['nama_lengkap']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?= $kurir['email'] ?>" readonly disabled>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telepon" class="form-control" value="<?= $kurir['no_telepon'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Kendaraan</label>
                        <select name="kendaraan" class="form-control">
                            <option value="Motor" <?= $kurir['kendaraan'] == 'Motor' ? 'selected' : '' ?>>Motor</option>
                            <option value="Mobil" <?= $kurir['kendaraan'] == 'Mobil' ? 'selected' : '' ?>>Mobil</option>
                            <option value="Pickup" <?= $kurir['kendaraan'] == 'Pickup' ? 'selected' : '' ?>>Pickup</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Plat Nomor</label>
                        <input type="text" name="plat_nomor" class="form-control" value="<?= $kurir['plat_nomor'] ?>">
                    </div>
                    <div class="col-md-12 mb-2">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($kurir['alamat']) ?></textarea>
                    </div>
                </div>
                <button type="submit" name="update_profil" class="btn btn-warning mt-2">
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>