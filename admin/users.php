<?php
$title = 'Data Pengguna';
require_once 'header.php';

// Ambil data penjual
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'penjual' ORDER BY id DESC");
$stmt->execute();
$penjual = $stmt->fetchAll();

// Ambil data pembeli
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'pembeli' ORDER BY id DESC");
$stmt->execute();
$pembeli = $stmt->fetchAll();

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $role = $_GET['role'] ?? '';
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = ?");
    $stmt->execute([$id, $role]);
    echo '<script>alert("Data berhasil dihapus!"); window.location.href="users.php";</script>';
    exit();
}

// Handle Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = $_POST['id'];
    $role = $_POST['role'];
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $no_telp = $_POST['no_telp'];
    $alamat = $_POST['alamat'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE users SET nama = ?, username = ?, email = ?, no_telp = ?, alamat = ?, status = ? WHERE id = ? AND role = ?");
    $stmt->execute([$nama, $username, $email, $no_telp, $alamat, $status, $id, $role]);
    echo '<script>alert("Data berhasil diupdate!"); window.location.href="users.php";</script>';
    exit();
}
?>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-people"></i> Data Pengguna</h5>
    </div>
    <div class="card-body">
        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-3" id="userTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="penjual-tab" data-bs-toggle="tab" data-bs-target="#penjual" type="button" role="tab">
                    <i class="bi bi-person-badge"></i> Data Penjual 
                    <span class="badge bg-primary"><?= count($penjual) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pembeli-tab" data-bs-toggle="tab" data-bs-target="#pembeli" type="button" role="tab">
                    <i class="bi bi-people"></i> Data Pembeli 
                    <span class="badge bg-success"><?= count($pembeli) ?></span>
                </button>
            </li>
        </ul>
        
        <!-- Tab Content -->
        <div class="tab-content" id="userTabContent">
            <!-- Tab Penjual -->
            <div class="tab-pane fade show active" id="penjual" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="tablePenjual">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>No. Telepon</th>
                                <th>Alamat</th>
                                <th>Status</th>
                                <th>Tgl Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($penjual as $p): ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= htmlspecialchars($p['nama']) ?></td>
                                <td><?= htmlspecialchars($p['username']) ?></td>
                                <td><?= $p['email'] ?></td>
                                <td><?= $p['no_telp'] ?? '-' ?></td>
                                <td><?= htmlspecialchars($p['alamat'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-<?= $p['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                        <?= $p['status'] ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editUser(<?= htmlspecialchars(json_encode($p)) ?>, 'penjual')">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <a href="?delete=<?= $p['id'] ?>&role=penjual" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus penjual ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(count($penjual) == 0): ?>
                            <tr>
                                <td colspan="9" class="text-center">Belum ada data penjual</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Tab Pembeli -->
            <div class="tab-pane fade" id="pembeli" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="tablePembeli">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>No. Telepon</th>
                                <th>Alamat</th>
                                <th>Status</th>
                                <th>Tgl Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pembeli as $p): ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= htmlspecialchars($p['nama']) ?></td>
                                <td><?= htmlspecialchars($p['username']) ?></td>
                                <td><?= $p['email'] ?></td>
                                <td><?= $p['no_telp'] ?? '-' ?></td>
                                <td><?= htmlspecialchars($p['alamat'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-<?= $p['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                        <?= $p['status'] ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editUser(<?= htmlspecialchars(json_encode($p)) ?>, 'pembeli')">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <a href="?delete=<?= $p['id'] ?>&role=pembeli" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus pembeli ini?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(count($pembeli) == 0): ?>
                            <tr>
                                <td colspan="9" class="text-center">Belum ada data pembeli</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Data Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="role" id="edit_role">
                    
                    <div class="mb-2">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label>Username</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telp" id="edit_no_telp" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label>Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-2">
                        <label>Status</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editUser(data, role) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_username').value = data.username;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_no_telp').value = data.no_telp || '';
    document.getElementById('edit_alamat').value = data.alamat || '';
    document.getElementById('edit_status').value = data.status || 'aktif';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>