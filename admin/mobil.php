<?php
$title = 'Data Mobil';
require_once 'header.php';

// Buat folder uploads jika belum ada
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    // Ambil nama foto sebelum hapus
    $stmt = $pdo->prepare("SELECT foto FROM mobil WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $foto = $stmt->fetchColumn();
    
    // Hapus file foto jika ada
    if ($foto && $foto != 'no-image.jpg' && file_exists($upload_dir . $foto)) {
        unlink($upload_dir . $foto);
    }
    
    $stmt = $pdo->prepare("DELETE FROM mobil WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    echo '<script>alert("Data terhapus!"); window.location.href="mobil.php";</script>';
    exit();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? null;
    $penjual_id = $_POST['penjual_id'];
    $merek = $_POST['merek'];
    $model = $_POST['model'];
    $tahun = $_POST['tahun'];
    $warna = $_POST['warna'];
    $transmisi = $_POST['transmisi'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $status = $_POST['status'];
    
    // Upload foto
    $foto = $_POST['foto_lama'] ?? 'no-image.jpg';
    if ($_FILES['foto']['name']) {
        $nama_file = 'mobil_' . time() . '_' . str_replace(' ', '_', $_FILES['foto']['name']);
        $target_file = $upload_dir . $nama_file;
        
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
            // Hapus foto lama jika ada dan bukan default
            if ($foto != 'no-image.jpg' && file_exists($upload_dir . $foto)) {
                unlink($upload_dir . $foto);
            }
            $foto = $nama_file;
        }
    }
    
    if ($id) {
        $stmt = $pdo->prepare("UPDATE mobil SET penjual_id=?, merek=?, model=?, tahun=?, warna=?, transmisi=?, harga=?, stok=?, status=?, foto=? WHERE id=?");
        $stmt->execute([$penjual_id, $merek, $model, $tahun, $warna, $transmisi, $harga, $stok, $status, $foto, $id]);
        echo '<script>alert("Data berhasil diupdate!"); window.location.href="mobil.php";</script>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO mobil (penjual_id, merek, model, tahun, warna, transmisi, harga, stok, status, foto) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$penjual_id, $merek, $model, $tahun, $warna, $transmisi, $harga, $stok, $status, $foto]);
        echo '<script>alert("Data berhasil ditambahkan!"); window.location.href="mobil.php";</script>';
    }
    exit();
}

// Ambil data PENJUAL dari user yang PERNAH MENJUAL
$penjual = $pdo->query("
    SELECT DISTINCT u.id, u.nama 
    FROM users u 
    WHERE u.role = 'user' 
    AND EXISTS (SELECT 1 FROM penjualan_mobil pm WHERE pm.user_id = u.id AND pm.status = 'disetujui')
    ORDER BY u.nama
")->fetchAll();

if (count($penjual) == 0) {
    $penjual = $pdo->query("SELECT id, nama FROM users WHERE role = 'user' ORDER BY nama")->fetchAll();
}

// Get data mobil
$mobil = $pdo->query("
    SELECT m.*, u.nama as penjual_nama 
    FROM mobil m 
    LEFT JOIN users u ON m.penjual_id = u.id 
    ORDER BY m.id DESC
")->fetchAll();

$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM mobil WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
}
?>

<style>
    .foto-mobil {
        width: 60px;
        height: 50px;
        object-fit: cover;
        border-radius: 5px;
    }
    .preview-img {
        max-width: 150px;
        border-radius: 8px;
        margin-top: 8px;
    }
</style>

<div class="d-flex justify-content-between mb-3">
    <h3>Data Mobil</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mobilModal" onclick="resetForm()">
        <i class="bi bi-plus"></i> Tambah Mobil
    </button>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Foto</th>
                <th>Penjual</th>
                <th>Merek</th>
                <th>Model</th>
                <th>Tahun</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($mobil as $m): ?>
            <tr>
                <td><?= $m['id'] ?></td>
                <td class="text-center">
                    <?php if($m['foto'] && $m['foto'] != 'no-image.jpg'): ?>
                        <img src="../uploads/<?= $m['foto'] ?>" class="foto-mobil">
                    <?php else: ?>
                        <i class="bi bi-image text-muted" style="font-size: 30px;"></i>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($m['penjual_nama'] ?? '-') ?></td>
                <td><?= htmlspecialchars($m['merek']) ?></td>
                <td><?= htmlspecialchars($m['model']) ?></td>
                <td><?= $m['tahun'] ?></td>
                <td class="text-end">Rp <?= number_format($m['harga'],0,',','.') ?></td>
                <td class="text-center"><?= $m['stok'] ?></td>
                <td class="text-center">
                    <span class="badge bg-<?= $m['status'] == 'tersedia' ? 'success' : ($m['status'] == 'terjual' ? 'danger' : 'warning') ?>">
                        <?= $m['status'] ?>
                    </span>
                </td>
                <td class="text-nowrap">
                    <button class="btn btn-sm btn-warning" onclick="editMobil(<?= htmlspecialchars(json_encode($m)) ?>)">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <a href="?delete=<?= $m['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                        <i class="bi bi-trash"></i>
                    </a>
                 </td>
            </tr>
            <?php endforeach; ?>
            <?php if(count($mobil) == 0): ?>
            <tr>
                <td colspan="10" class="text-center">Belum ada data mobil</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal Form -->
<div class="modal fade" id="mobilModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Form Mobil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" id="id">
                    <input type="hidden" name="foto_lama" id="foto_lama">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Penjual</label>
                                <select name="penjual_id" id="penjual_id" class="form-control" required>
                                    <option value="">Pilih Penjual</option>
                                    <?php foreach($penjual as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Merek</label>
                                <input type="text" name="merek" id="merek" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Model</label>
                                <input type="text" name="model" id="model" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Tahun</label>
                                <input type="number" name="tahun" id="tahun" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Warna</label>
                                <input type="text" name="warna" id="warna" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Transmisi</label>
                                <select name="transmisi" id="transmisi" class="form-control">
                                    <option value="manual">Manual</option>
                                    <option value="otomatis">Otomatis</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Harga</label>
                                <input type="number" name="harga" id="harga" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Stok</label>
                                <input type="number" name="stok" id="stok" class="form-control" value="1">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2">
                                <label>Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="tersedia">Tersedia</option>
                                    <option value="terjual">Terjual</option>
                                    <option value="pending">Pending</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-2">
                                <label>Foto Mobil</label>
                                <input type="file" name="foto" id="foto" class="form-control" accept="image/*">
                                <div id="previewFoto" class="mt-2"></div>
                                <small class="text-muted">Upload foto mobil (jpg, png, jpeg)</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('id').value = '';
    document.getElementById('foto_lama').value = '';
    document.querySelector('form').reset();
    document.getElementById('previewFoto').innerHTML = '';
}

function editMobil(data) {
    document.getElementById('id').value = data.id;
    document.getElementById('foto_lama').value = data.foto || '';
    document.getElementById('penjual_id').value = data.penjual_id;
    document.getElementById('merek').value = data.merek;
    document.getElementById('model').value = data.model;
    document.getElementById('tahun').value = data.tahun;
    document.getElementById('warna').value = data.warna || '';
    document.getElementById('transmisi').value = data.transmisi;
    document.getElementById('harga').value = data.harga;
    document.getElementById('stok').value = data.stok;
    document.getElementById('status').value = data.status;
    
    // Preview foto lama
    if (data.foto && data.foto != 'no-image.jpg') {
        document.getElementById('previewFoto').innerHTML = `
            <img src="../uploads/${data.foto}" class="preview-img">
            <p class="small text-muted mt-1">Foto saat ini</p>
        `;
    } else {
        document.getElementById('previewFoto').innerHTML = '';
    }
    
    new bootstrap.Modal(document.getElementById('mobilModal')).show();
}

// Preview foto baru
document.getElementById('foto')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('previewFoto').innerHTML = `
                <img src="${ev.target.result}" class="preview-img">
                <p class="small text-success mt-1">Foto baru akan diupload</p>
            `;
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php require_once 'footer.php'; ?>