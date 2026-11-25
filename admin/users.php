<?php
$title = 'Data Pengguna';
require_once 'header.php';

// ==================== AMBIL DATA USER ====================
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'user' ORDER BY user_id DESC");
$stmt->execute();
$users = $stmt->fetchAll();

// Handle Delete User
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Cek apakah user punya mobil
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM mobil WHERE penjual_id = ?");
    $stmt->execute([$id]);
    $mobilCount = $stmt->fetchColumn();
    
    // Cek apakah user punya pesanan
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE pembeli_id = ?");
    $stmt->execute([$id]);
    $pesananCount = $stmt->fetchColumn();
    
    if ($mobilCount > 0 || $pesananCount > 0) {
        echo '<script>alert("User tidak bisa dihapus karena memiliki data mobil atau pesanan!"); window.location.href="users.php";</script>';
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        echo '<script>alert("User berhasil dihapus!"); window.location.href="users.php";</script>';
    }
    exit();
}

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $no_telp = $_POST['no_telp'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    
    if (empty($password)) {
        echo '<script>alert("Password harus diisi!"); window.location.href="users.php";</script>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, no_telp, alamat, role) VALUES (?, ?, MD5(?), ?, ?, 'user')");
        $stmt->execute([$username, $email, $password, $no_telp, $alamat]);
        echo '<script>alert("User berhasil ditambahkan!"); window.location.href="users.php";</script>';
    }
    exit();
}

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = $_POST['id'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $no_telp = $_POST['no_telp'];
    $alamat = $_POST['alamat'];
    $status = $_POST['status'];
    $password = $_POST['password'] ?? '';
    
    if (!empty($password)) {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, no_telp = ?, alamat = ?, status = ?, password = MD5(?) WHERE user_id = ?");
        $stmt->execute([$username, $email, $no_telp, $alamat, $status, $password, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, no_telp = ?, alamat = ?, status = ? WHERE user_id = ?");
        $stmt->execute([$username, $email, $no_telp, $alamat, $status, $id]);
    }
    echo '<script>alert("Data berhasil diupdate!"); window.location.href="users.php";</script>';
    exit();
}
?>

<style>
    /* PANEL & TABEL TEMA EXPT DARK */
    .panel-box {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        border-radius: 14px;
        padding: 20px;
    }

    .table-clean th {
        color: var(--ex-text-muted, #7c8296) !important;
        font-size: 11.5px;
        text-transform: uppercase;
        font-weight: 600;
        border-bottom: 1px solid var(--ex-border, #242736) !important;
        padding: 12px 10px;
    }

    .table-clean td {
        color: #e2e8f0 !important;
        border-bottom: 1px solid var(--ex-border, #242736) !important;
        padding: 12px 10px;
        vertical-align: middle;
        font-size: 13.5px;
    }

    /* BADGE STATUS */
    .badge-pill-status {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .st-aktif { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
    .st-nonaktif { background: rgba(239, 68, 68, 0.15); color: #f87171; }

    /* MODAL & FORM */
    .modal-dark {
        background-color: var(--ex-bg-card, #161821);
        border: 1px solid var(--ex-border, #242736);
        color: #f8fafc;
        border-radius: 14px;
    }

    .modal-dark .modal-header {
        border-bottom: 1px solid var(--ex-border, #242736);
        padding: 16px 20px;
    }

    .modal-dark .modal-footer {
        border-top: 1px solid var(--ex-border, #242736);
        padding: 14px 20px;
    }

    .input-dark {
        background-color: var(--ex-bg-input, #1d202b) !important;
        border: 1px solid var(--ex-border, #242736) !important;
        color: #f8fafc !important;
        border-radius: 8px;
        padding: 9px 12px;
        font-size: 13.5px;
    }

    .input-dark:focus {
        border-color: var(--ex-purple, #8b84f8) !important;
        box-shadow: none !important;
    }
</style>

<!-- HEADER DATA PENGGUNA -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold text-white m-0">Manajemen Data Pengguna</h5>
        <small style="color: var(--ex-text-muted);">Kelola data pembeli, penjual, serta akun terdaftar di sistem</small>
    </div>
    <button type="button" class="btn-ex-purple btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#tambahModal" onclick="resetForm()">
        <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
    </button>
</div>

<!-- TABEL UTAMA -->
<div class="panel-box">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-clean" id="usersTable">
            <thead>
                <tr>
                    <th class="text-center" width="6%">ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Tanggal Daftar</th>
                    <th class="text-center" width="12%">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td class="text-center text-secondary">#<?= $u['user_id'] ?></td>
                    <td class="fw-semibold text-white"><?= htmlspecialchars($u['username']) ?></td>
                    <td style="color: var(--ex-purple, #8b84f8);"><?= htmlspecialchars($u['email']) ?></td>
                    <td class="text-white"><?= htmlspecialchars($u['no_telp'] ?? '-') ?></td>
                    <td class="text-secondary small">
                        <?= htmlspecialchars(substr($u['alamat'] ?? '-', 0, 45)) ?><?= strlen($u['alamat'] ?? '') > 45 ? '...' : '' ?>
                    </td>
                    <td class="text-center">
                        <?php if(($u['status'] ?? 'aktif') == 'aktif'): ?>
                            <span class="badge-pill-status st-aktif">Aktif</span>
                        <?php else: ?>
                            <span class="badge-pill-status st-nonaktif">Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center small text-secondary"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                    <td class="text-center text-nowrap">
                        <button class="btn btn-sm btn-outline-warning px-2" onclick='editUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8") ?>)' title="Edit User">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-outline-danger px-2" onclick="return confirm('Yakin hapus user ini?')" title="Hapus User">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH USER -->
<div class="modal fade" id="tambahModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Tambah User Baru</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Username</label>
                        <input type="text" name="username" class="form-control input-dark" placeholder="Masukkan username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Email</label>
                        <input type="email" name="email" class="form-control input-dark" placeholder="nama@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Password</label>
                        <input type="password" name="password" class="form-control input-dark" placeholder="Ketik kata sandi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">No. Telepon / WhatsApp</label>
                        <input type="text" name="no_telp" class="form-control input-dark" placeholder="Contoh: 08123456789">
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control input-dark" rows="3" placeholder="Masukkan alamat domisili"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn-ex-purple btn-sm px-4">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT USER -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-white">Edit Data User</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Username</label>
                        <input type="text" name="username" id="edit_username" class="form-control input-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control input-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Password <span class="text-muted">(Kosongkan jika tidak diubah)</span></label>
                        <input type="password" name="password" id="edit_password" class="form-control input-dark" placeholder="Ketik password baru">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">No. Telepon / WhatsApp</label>
                        <input type="text" name="no_telp" id="edit_no_telp" class="form-control input-dark">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small">Alamat Lengkap</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control input-dark" rows="3"></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-secondary small">Status Akun</label>
                        <select name="status" id="edit_status" class="form-control input-dark">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit" class="btn-ex-purple btn-sm px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('tambahModal').querySelector('form').reset();
}

function editUser(data) {
    document.getElementById('edit_id').value = data.user_id;
    document.getElementById('edit_username').value = data.username;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_no_telp').value = data.no_telp || '';
    document.getElementById('edit_alamat').value = data.alamat || '';
    document.getElementById('edit_status').value = data.status || 'aktif';
    document.getElementById('edit_password').value = '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

$(document).ready(function() {
    $('#usersTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
        },
        order: [[0, 'desc']]
    });
});
</script>

<?php require_once 'footer.php'; ?>