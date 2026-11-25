<?php
session_start();
require_once '../config/database.php'; // Karena file di folder user/, config.php di folder atas

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['notif_umum'] = "Silakan login terlebih dahulu";
    $_SESSION['notif_umum_type'] = "danger";
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $no_telp = trim($_POST['no_telp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    
    // Cek ketersediaan username jika diubah
    $checkUser = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND user_id != ?");
    $checkUser->execute([$username, $user_id]);
    
    if ($checkUser->fetchColumn() > 0) {
        $_SESSION['notif_umum'] = "Username '$username' sudah terpakai oleh pengguna lain!";
        $_SESSION['notif_umum_type'] = "danger";
        header("Location: profil.php");
        exit();
    }
    
    // Handle upload foto
    $foto = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            $upload_path = '../uploads/profile/';
            
            // Buat folder jika belum ada
            if (!file_exists($upload_path)) {
                mkdir($upload_path, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path . $new_filename)) {
                $foto = $new_filename;
            }
        }
    }
    
    // Update query
    if ($foto) {
        $sql = "UPDATE users SET username = ?, no_telp = ?, alamat = ?, foto = ? WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$username, $no_telp, $alamat, $foto, $user_id]);
    } else {
        $sql = "UPDATE users SET username = ?, no_telp = ?, alamat = ? WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$username, $no_telp, $alamat, $user_id]);
    }
    
    if ($result) {
        $_SESSION['notif_umum'] = "Profil berhasil diperbarui!";
        $_SESSION['notif_umum_type'] = "success";
        $_SESSION['username'] = $username;
    } else {
        $_SESSION['notif_umum'] = "Gagal memperbarui profil!";
        $_SESSION['notif_umum_type'] = "danger";
    }
    
    header("Location: profil.php");
    exit();
}

// Ambil data user saat ini
$sql = "SELECT * FROM users WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$title = "Profil Saya";
require_once 'header.php';
?>

<style>
    .profile-container {
        max-width: 850px;
        margin: 0 auto;
    }
    
    .profile-card {
        background: var(--bg-card, #11141a);
        border: 1px solid var(--border-color, #1f2633);
        border-radius: 24px;
        padding: 35px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
        transition: all 0.3s ease;
    }
    
    /* PENGATURAN AVATAR DITENGAH */
    .avatar-wrapper {
        text-align: center;
        margin-bottom: 25px;
        position: relative;
        display: inline-block;
    }
    
    .profile-avatar {
        width: 140px;
        height: 140px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid var(--primary, #00a884);
        background: var(--bg-input, #0d1015);
        box-shadow: 0 8px 25px rgba(0, 168, 132, 0.3);
        transition: all 0.3s ease;
    }
    
    .upload-btn {
        position: absolute;
        bottom: 5px;
        right: 5px;
        background: var(--primary, #00a884);
        color: white;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 3px solid var(--bg-card, #11141a);
        transition: all 0.3s ease;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
    }
    
    .upload-btn:hover {
        background: var(--primary-dark, #008f6b);
        transform: scale(1.1);
    }
    
    .form-label {
        font-weight: 600;
        color: var(--text-primary, #ffffff);
        font-size: 0.9rem;
        margin-bottom: 8px;
    }

    .form-control {
        background: var(--bg-input, #0d1015);
        border: 1px solid var(--border-color, #1f2633);
        color: var(--text-primary, #ffffff);
        border-radius: 14px;
        padding: 12px 18px;
        font-size: 0.95rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        background: var(--bg-input, #0d1015);
        color: var(--text-primary, #ffffff);
        border-color: var(--primary, #00a884);
        box-shadow: 0 0 0 0.25rem rgba(0, 168, 132, 0.15);
    }

    .form-control:disabled {
        background: rgba(255, 255, 255, 0.04);
        color: var(--text-secondary, #718096);
        border-color: var(--border-color, #1f2633);
        opacity: 0.8;
    }

    .info-text {
        font-size: 12px;
        color: var(--text-secondary, #718096);
        margin-top: 6px;
    }
    
    .btn-save {
        background: var(--primary, #00a884);
        border: none;
        padding: 12px 36px;
        border-radius: 50px;
        color: white;
        font-weight: 700;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 168, 132, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-save:hover {
        background: var(--primary-dark, #008f6b);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 168, 132, 0.4);
    }

    .menu-card {
        background: var(--bg-card, #11141a);
        border: 1px solid var(--border-color, #1f2633);
        border-radius: 20px;
        transition: all 0.3s ease;
        height: 100%;
    }

    .menu-card:hover {
        transform: translateY(-4px);
        border-color: var(--primary, #00a884);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
    }
</style>

<div class="profile-container mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold m-0 text-white"><i class="bi bi-person-circle me-2 text-success"></i>Profil Saya</h4>
            <p class="text-muted small m-0 mt-1">Kelola data informasi akun dan preferensi profil Anda</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <!-- NOTIFIKASI SESSION -->
    <?php if (isset($_SESSION['notif_umum'])): ?>
        <div class="alert alert-<?= $_SESSION['notif_umum_type'] ?> alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-<?= $_SESSION['notif_umum_type'] == 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
            <?= $_SESSION['notif_umum'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['notif_umum'], $_SESSION['notif_umum_type']); ?>
    <?php endif; ?>

    <!-- CARD FORM PROFIL -->
    <div class="profile-card">
        <form method="POST" action="" enctype="multipart/form-data">
            <!-- AVATAR / FOTO PROFIL (POSISI TEPAT DITENGAH) -->
            <div class="text-center w-100">
                <div class="avatar-wrapper">
                    <?php if (!empty($user['foto']) && $user['foto'] != 'no-image.jpg'): ?>
                        <img src="../uploads/profile/<?= htmlspecialchars($user['foto']) ?>" class="profile-avatar" id="avatarPreview" alt="Profile">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?background=00a884&color=fff&name=<?= urlencode($user['username'] ?? 'User') ?>" class="profile-avatar" id="avatarPreview" alt="Profile">
                    <?php endif; ?>
                    
                    <label class="upload-btn" title="Ubah Foto Profil">
                        <i class="bi bi-camera-fill fs-6"></i>
                        <input type="file" name="foto" id="fotoInput" accept="image/*" style="display: none;">
                    </label>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-success"><i class="bi bi-at"></i></span>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required placeholder="Masukkan username">
                    </div>
                </div>
                
                <div class="col-md-6 mb-2">
                    <label class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-muted"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
                    </div>
                    <div class="info-text"><i class="bi bi-lock-fill me-1"></i>Email terdaftar tidak dapat diubah</div>
                </div>

                <div class="col-md-6 mb-2">
                    <label class="form-label">No. Telepon / WhatsApp</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-success"><i class="bi bi-telephone"></i></span>
                        <input type="tel" name="no_telp" class="form-control" value="<?= htmlspecialchars($user['no_telp'] ?? '') ?>" placeholder="Contoh: 08123456789">
                    </div>
                </div>

                <div class="col-md-6 mb-2">
                    <label class="form-label">Role Akun</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-muted"><i class="bi bi-shield-check"></i></span>
                        <input type="text" class="form-control text-capitalize" value="<?= htmlspecialchars($user['role'] ?? 'user') ?>" disabled>
                    </div>
                    <div class="info-text"><i class="bi bi-lock-fill me-1"></i>Hak akses pengguna sistem</div>
                </div>

                <div class="col-12 mb-3">
                    <label class="form-label">Alamat Lengkap Domisili</label>
                    <textarea name="alamat" class="form-control" rows="3" placeholder="Masukkan alamat lengkap domisili Anda"><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="text-end border-top border-secondary border-opacity-25 pt-4 mt-3">
                <button type="submit" class="btn-save">
                    <i class="bi bi-floppy-fill"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- MENU PINDAH / PENGATURAN LAINNYA -->
    <div class="row mt-4 g-3">
        <div class="col-md-6">
            <div class="card menu-card">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold text-white mb-1"><i class="bi bi-box-seam text-primary me-2"></i>Pesanan Saya</h6>
                        <p class="small text-muted mb-0">Lihat riwayat booking & status pemesanan mobil</p>
                    </div>
                    <a href="pesanan_saya.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">Lihat</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card menu-card">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold text-white mb-1"><i class="bi bi-shield-lock text-warning me-2"></i>Keamanan Akun</h6>
                        <p class="small text-muted mb-0">Perbarui kata sandi untuk keamanan akun</p>
                    </div>
                    <a href="ganti_password.php" class="btn btn-sm btn-outline-warning rounded-pill px-3">Ganti Password</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Preview foto instan sebelum di-upload
    document.getElementById('fotoInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });
</script>

<?php require_once 'footer.php'; ?>