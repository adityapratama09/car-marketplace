<?php
$title = "Notifikasi";
require_once 'header.php';
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Tandai semua notifikasi sebagai sudah dibaca
if (isset($_GET['mark_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        // Kolom is_read mungkin tidak ada, abaikan
    }
    header("Location: notifikasi.php");
    exit;
}

// Hapus notifikasi
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM notifikasi WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['id'], $user_id]);
    header("Location: notifikasi.php");
    exit;
}

// Hapus semua
if (isset($_GET['delete_all'])) {
    $stmt = $pdo->prepare("DELETE FROM notifikasi WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header("Location: notifikasi.php");
    exit;
}

// Ambil notifikasi
$stmt = $pdo->prepare("
    SELECT * FROM notifikasi 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$notifikasi = $stmt->fetchAll();

// Hitung notifikasi belum dibaca (jika kolom is_read ada)
$unread_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_count = $stmt->fetchColumn();
} catch (PDOException $e) {
    $unread_count = 0;
}
?>

<style>
    .notification-card {
        background: var(--bg-card);
        border-radius: 20px;
        margin-bottom: 15px;
        overflow: hidden;
        border: 1px solid var(--border-color);
        transition: all 0.3s ease;
    }
    
    .notification-card.unread {
        border-left: 4px solid var(--primary);
        background: linear-gradient(90deg, rgba(0,168,132,0.05) 0%, var(--bg-card) 5%);
    }
    
    .notification-item {
        padding: 18px 25px;
        display: flex;
        gap: 15px;
        align-items: flex-start;
    }
    
    .notification-item:hover {
        background: var(--bg-input);
    }
    
    .notification-icon {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .icon-info { background: rgba(0,168,132,0.15); color: var(--primary); }
    .icon-success { background: rgba(40,167,69,0.15); color: #28a745; }
    .icon-warning { background: rgba(255,193,7,0.15); color: #ffc107; }
    .icon-danger { background: rgba(220,53,69,0.15); color: #dc3545; }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-title {
        font-weight: bold;
        color: var(--text-primary);
        margin-bottom: 5px;
    }
    
    .notification-message {
        font-size: 14px;
        color: var(--text-secondary);
        margin-bottom: 5px;
    }
    
    .notification-time {
        font-size: 11px;
        color: var(--text-secondary);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .notification-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .btn-notif-delete {
        background: transparent;
        border: none;
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .btn-notif-delete:hover {
        color: #dc3545;
    }
    
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
    }
    
    .section-title {
        font-size: 1.8rem;
        font-weight: bold;
        position: relative;
        display: inline-block;
        color: var(--text-primary);
        margin: 0;
    }
    
    .section-title:after {
        content: '';
        position: absolute;
        bottom: -8px;
        left: 0;
        width: 60px;
        height: 3px;
        background: var(--primary);
        border-radius: 3px;
    }
    
    .btn-mark-read {
        background: transparent;
        border: 1px solid var(--primary);
        color: var(--primary);
        padding: 8px 20px;
        border-radius: 30px;
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .btn-mark-read:hover {
        background: var(--primary);
        color: white;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: var(--bg-card);
        border-radius: 20px;
        border: 1px solid var(--border-color);
    }
    
    .empty-state i {
        font-size: 70px;
        color: var(--border-color);
        margin-bottom: 20px;
    }
    
    .badge-unread {
        background: var(--primary);
        color: white;
        border-radius: 20px;
        padding: 2px 10px;
        font-size: 11px;
        margin-left: 10px;
    }
</style>

<div class="container py-4">
    <div class="section-header">
        <div>
            <h4 class="section-title"><i class="bi bi-bell"></i> Notifikasi</h4>
            <?php if($unread_count > 0): ?>
                <span class="badge-unread"><?= $unread_count ?> belum dibaca</span>
            <?php endif; ?>
        </div>
        <div>
            <a href="?mark_read=1" class="btn-mark-read">
                <i class="bi bi-check2-all"></i> Tandai Semua Dibaca
            </a>
        </div>
    </div>

    <?php if(count($notifikasi) > 0): ?>
        <?php foreach($notifikasi as $n): 
            // ========== PERBAIKAN: Tidak pakai $n['tipe'] untuk menghindari error ==========
            $icon_class = "icon-info";
            $icon_name = "bi-bell-fill";
            
            // Cek status sudah dibaca atau belum (jika kolom is_read ada)
            $is_unread = false;
            try {
                $is_unread = isset($n['is_read']) && $n['is_read'] == 0;
            } catch (Exception $e) {
                $is_unread = false;
            }
            
            // Ambil pesan notifikasi (support berbagai nama kolom)
            $pesan_notifikasi = $n['pesan'] ?? $n['isi'] ?? $n['message'] ?? 'Ada notifikasi baru';
            $judul_notifikasi = $n['judul'] ?? $n['title'] ?? 'Notifikasi';
        ?>
        <div class="notification-card <?= $is_unread ? 'unread' : '' ?>">
            <div class="notification-item">
                <div class="notification-icon <?= $icon_class ?>">
                    <i class="bi <?= $icon_name ?> fs-5"></i>
                </div>
                <div class="notification-content">
                    <div class="notification-title">
                        <?= htmlspecialchars($judul_notifikasi) ?>
                    </div>
                    <div class="notification-message">
                        <?= htmlspecialchars($pesan_notifikasi) ?>
                    </div>
                    <div class="notification-time">
                        <i class="bi bi-clock"></i> <?= date('d/m/Y H:i', strtotime($n['created_at'])) ?>
                    </div>
                </div>
                <div class="notification-actions">
                    <button class="btn-notif-delete" onclick="deleteNotif(<?= $n['id'] ?>)">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="text-center mt-4">
            <a href="?delete_all=1" class="text-muted" style="font-size: 13px;" onclick="return confirm('Hapus semua notifikasi?')">
                Hapus Semua Notifikasi
            </a>
        </div>
        
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-bell-slash"></i>
            <h5>Tidak Ada Notifikasi</h5>
            <p class="text-muted">Belum ada notifikasi baru untuk Anda.</p>
        </div>
    <?php endif; ?>
</div>

<script>
function deleteNotif(id) {
    if(confirm('Hapus notifikasi ini?')) {
        window.location.href = '?delete=1&id=' + id;
    }
}
</script>

<?php require_once 'footer.php'; ?>