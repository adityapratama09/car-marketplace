<?php
// user/pengiriman.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$notif_msg = '';

// Ambil data alamat pembeli sebagai default jika pilih diantar
$stmtUser = $pdo->prepare("SELECT alamat, no_telp FROM users WHERE user_id = ?");
$stmtUser->execute([$user_id]);
$data_user = $stmtUser->fetch();

// Pastikan kolom keputusan pengiriman, status_stnk, & stnk_ready ada di tabel pesanan
try {
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS metode_pengiriman VARCHAR(30) NULL");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS status_stnk VARCHAR(30) DEFAULT 'proses'");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS stnk_ready TINYINT(1) DEFAULT 0");
    $pdo->exec("ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS tgl_stnk_ready DATETIME NULL");
} catch (Exception $e) {}

// Helper cek apakah STNK sudah jadi (manual admin via stnk_ready ATAU status_stnk ATAU otomatis >= 14 hari sejak DP)
function cekStatusStnk($status_stnk, $tgl_dp, $stnk_ready = 0) {
    $val = strtolower(trim((string)$status_stnk));
    $manual_jadi = ((int)$stnk_ready === 1) || in_array($val, ['selesai', 'jadi', 'siap', 'sudah_jadi', 'sudah jadi']);

    $auto_jadi = false;
    $tgl_estimasi = null;
    $sisa_hari = null;
    $hari_berjalan = null;

    if (!empty($tgl_dp)) {
        $ts_dp       = strtotime($tgl_dp);
        $ts_estimasi = $ts_dp + (14 * 24 * 60 * 60); // +14 hari dari tanggal DP
        $ts_now      = time();

        $tgl_estimasi  = date('Y-m-d H:i:s', $ts_estimasi);
        $hari_berjalan = max(0, (int)floor(($ts_now - $ts_dp) / (24 * 60 * 60)));
        $sisa_hari     = (int)ceil(($ts_estimasi - $ts_now) / (24 * 60 * 60));

        if ($ts_now >= $ts_estimasi) {
            $auto_jadi = true;
            $sisa_hari = 0;
        }
    }

    return [
        'jadi'          => ($manual_jadi || $auto_jadi),
        'manual_jadi'   => $manual_jadi,
        'auto_jadi'     => $auto_jadi,
        'tgl_dp'        => $tgl_dp,
        'tgl_estimasi'  => $tgl_estimasi,
        'sisa_hari'     => $sisa_hari,
        'hari_berjalan' => $hari_berjalan
    ];
}

// =========================================================================
// PROSES SIMPAN KEPUTUSAN PENGIRIMAN (DIANTAR / AMBIL DI SHOWROOM)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_keputusan'])) {
    $pesanan_id   = (int)$_POST['pesanan_id'];
    $keputusan    = ($_POST['keputusan'] ?? '') === 'ambil_showroom' ? 'ambil_showroom' : 'diantar';
    $alamat_kirim = trim($_POST['alamat_pengiriman'] ?? ($data_user['alamat'] ?? ''));

    // Cek kepemilikan pesanan + tanggal DP pertama yang terkonfirmasi
    $stmtCek = $pdo->prepare("
        SELECT p.*,
               (SELECT MIN(b.tanggal_bayar)
                FROM pembayaran b
                WHERE b.pesanan_id = p.id
                  AND LOWER(b.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas')
               ) AS tgl_dp
        FROM pesanan p
        WHERE p.id = ? AND p.pembeli_id = ?
    ");
    $stmtCek->execute([$pesanan_id, $user_id]);
    $psn = $stmtCek->fetch();

    if (!$psn) {
        $notif_msg = "<div class='alert alert-danger rounded-3 border-0 shadow-sm mb-4'>
            <i class='bi bi-exclamation-triangle-fill me-2'></i> Pesanan tidak ditemukan.
        </div>";
    } else {
        $sudah_lunas = (strtolower(trim($psn['status'] ?? '')) === 'selesai');
        $info_stnk   = cekStatusStnk($psn['status_stnk'] ?? '', $psn['tgl_dp'] ?? null, $psn['stnk_ready'] ?? 0);
        $stnk_jadi   = $info_stnk['jadi'];

        // Sinkronkan ke DB jika otomatis jadi atau salah satu kolom sudah jadi
        if ($stnk_jadi && (empty($psn['stnk_ready']) || strtolower(trim($psn['status_stnk'] ?? '')) !== 'selesai')) {
            $pdo->prepare("UPDATE pesanan SET status_stnk = 'selesai', stnk_ready = 1 WHERE id = ?")->execute([$pesanan_id]);
        }

        // VALIDASI KETAT: Wajib lunas DAN STNK sudah jadi (manual / >= 14 hari dari DP)
        if (!$sudah_lunas && !$stnk_jadi) {
            $notif_msg = "<div class='alert alert-warning rounded-3 border-0 shadow-sm mb-4'>
                <i class='bi bi-lock-fill me-2'></i> Gagal menyimpan keputusan. Pembayaran Anda <strong>belum lunas</strong> dan <strong>STNK belum jadi</strong>.
            </div>";
        } elseif (!$sudah_lunas) {
            $notif_msg = "<div class='alert alert-warning rounded-3 border-0 shadow-sm mb-4'>
                <i class='bi bi-lock-fill me-2'></i> Gagal menyimpan keputusan. STNK sudah jadi, namun pembayaran Anda <strong>belum lunas</strong>.
            </div>";
        } elseif (!$stnk_jadi) {
            $info_sisa = ($info_stnk['sisa_hari'] !== null) ? " (estimasi selesai dalam <strong>{$info_stnk['sisa_hari']} hari lagi</strong>)" : "";
            $notif_msg = "<div class='alert alert-warning rounded-3 border-0 shadow-sm mb-4'>
                <i class='bi bi-lock-fill me-2'></i> Gagal menyimpan keputusan. Pembayaran sudah lunas, namun <strong>STNK belum jadi</strong>{$info_sisa}.
            </div>";
        } else {
            // Lolos kedua syarat: simpan pilihan ke tabel pesanan
            $pdo->prepare("UPDATE pesanan SET metode_pengiriman = ? WHERE id = ?")
                ->execute([$keputusan, $pesanan_id]);

            if ($keputusan === 'diantar') {
                if (empty($alamat_kirim)) {
                    $alamat_kirim = 'Alamat belum dilengkapi (hubungi pembeli)';
                }

                // Cek apakah sudah ada baris di tabel pengiriman
                $stmtCekPg = $pdo->prepare("SELECT id FROM pengiriman WHERE pesanan_id = ?");
                $stmtCekPg->execute([$pesanan_id]);
                if (!$stmtCekPg->fetch()) {
                    $kode_pg = 'PG-' . date('Ymd') . '-' . rand(1000, 9999);

                    // Masukkan ke tabel pengiriman dengan status 'menunggu_kurir' dan kurir_id NULL
                    // Admin yang akan menugaskan kurir, dan status kurir baru berubah 'sedang_antar' saat kurir klik "Mulai Antar"
                    $pdo->prepare("
                        INSERT INTO pengiriman (kode_pengiriman, pesanan_id, alamat_pengiriman, status, kurir_id)
                        VALUES (?, ?, ?, 'menunggu_kurir', NULL)
                    ")->execute([$kode_pg, $pesanan_id, $alamat_kirim]);
                }

                $notif_msg = "<div class='alert alert-success rounded-3 border-0 shadow-sm mb-4'>
                    <i class='bi bi-truck me-2'></i> Keputusan berhasil disimpan! Unit Anda akan <strong>diantar ke alamat</strong> yang tertera dan menunggu penugasan kurir dari admin.
                </div>";
            } else {
                $notif_msg = "<div class='alert alert-success rounded-3 border-0 shadow-sm mb-4'>
                    <i class='bi bi-shop me-2'></i> Keputusan berhasil disimpan! Silakan datang untuk <strong>mengambil unit langsung di showroom</strong> dengan membawa KTP &amp; kwitansi pelunasan.
                </div>";
            }
        }
    }
}

// =========================================================================
// AMBIL DAFTAR PESANAN YANG SUDAH LUNAS ATAU STNK SUDAH JADI
// =========================================================================
$stmtList = $pdo->prepare("
    SELECT p.*, m.merek, m.model, m.tahun, m.foto,
           pg.kode_pengiriman, pg.status AS status_pengiriman, pg.alamat_pengiriman,
           pg.foto_bukti, pg.tgl_sampai,
           k.nama_lengkap AS nama_kurir,
           (SELECT MIN(b.tanggal_bayar)
            FROM pembayaran b
            WHERE b.pesanan_id = p.id
              AND LOWER(b.status) IN ('dikonfirmasi', 'diterima', 'konfirmasi', 'disetujui', 'selesai', 'lunas')
           ) AS tgl_dp
    FROM pesanan p
    JOIN mobil m ON p.mobil_id = m.id
    LEFT JOIN pengiriman pg ON p.id = pg.pesanan_id
    LEFT JOIN kurir k ON (pg.kurir_id = k.user_id OR pg.kurir_id = k.id)
    WHERE p.pembeli_id = ?
      AND (
          LOWER(TRIM(p.status)) IN ('selesai', 'diproses', 'dipesan', 'dikonfirmasi')
          OR p.stnk_ready = 1
          OR LOWER(TRIM(COALESCE(p.status_stnk, ''))) IN ('selesai', 'jadi', 'siap', 'sudah_jadi', 'sudah jadi')
      )
    ORDER BY p.id DESC
");
$stmtList->execute([$user_id]);
$daftar_pesanan = $stmtList->fetchAll();

// Sinkronkan status_stnk & stnk_ready di DB jika sudah lewat 14 hari dari tanggal DP atau salah satu sudah aktif
foreach ($daftar_pesanan as &$row) {
    $cekAuto = cekStatusStnk($row['status_stnk'] ?? '', $row['tgl_dp'] ?? null, $row['stnk_ready'] ?? 0);
    if ($cekAuto['jadi'] && (empty($row['stnk_ready']) || strtolower(trim($row['status_stnk'] ?? '')) !== 'selesai')) {
        $pdo->prepare("UPDATE pesanan SET status_stnk = 'selesai', stnk_ready = 1 WHERE id = ?")->execute([$row['id']]);
        $row['status_stnk'] = 'selesai';
        $row['stnk_ready'] = 1;
    }
}
unset($row);

$title = "Pengiriman Unit";
require_once 'header.php';
?>

<style>
    .ship-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: var(--card-shadow);
    }
    .ship-thumb {
        width: 110px;
        height: 80px;
        object-fit: cover;
        border-radius: 14px;
        border: 1px solid var(--border-subtle);
    }
    .choice-box {
        background: var(--bg-input);
        border: 1.5px solid var(--border-subtle);
        border-radius: 14px;
        padding: 16px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: block;
    }
    .choice-box:hover { border-color: var(--accent); }
    .choice-radio:checked + .choice-box {
        border-color: var(--accent);
        background: var(--accent-soft);
    }
    .btn-amber-pill {
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 99px;
        padding: 10px 24px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-amber-pill:hover { background: var(--accent-hover); }
    .input-editorial {
        background-color: var(--bg-input) !important;
        border: 1px solid var(--border-subtle) !important;
        color: var(--text-main) !important;
        border-radius: 12px;
        padding: 10px 14px;
    }
    .lock-box {
        background: rgba(245, 158, 11, 0.1);
        border: 1px solid rgba(245, 158, 11, 0.3);
        border-left: 4px solid #f59e0b;
        border-radius: 12px;
        padding: 14px 16px;
        color: var(--text-main);
    }
    .stnk-progress-box {
        background: var(--bg-input);
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        padding: 12px 16px;
        margin-top: 12px;
    }
    .bukti-thumb {
        max-width: 180px;
        max-height: 120px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid var(--border-subtle);
        cursor: pointer;
        transition: transform 0.2s ease;
    }
    .bukti-thumb:hover { transform: scale(1.03); }
    .modal-backdrop { z-index: 1050 !important; }
    #modalBuktiTerima { z-index: 1060 !important; }
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold m-0" style="color: var(--text-main);">Pengiriman &amp; Pengambilan Unit</h4>
        <p class="text-muted small m-0 mt-1">
            Keputusan pengiriman terbuka otomatis jika <strong>pembayaran sudah lunas</strong> dan <strong>STNK sudah jadi</strong> (estimasi otomatis <strong>14 hari sejak DP</strong>)
        </p>
    </div>
    <a href="riwayat_pembayaran.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Riwayat Pembayaran
    </a>
</div>

<?= $notif_msg ?>

<?php if (empty($daftar_pesanan)): ?>
    <div class="ship-card text-center py-5">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; border-radius: 18px; background: var(--accent-soft); color: var(--accent); font-size: 28px;">
            <i class="bi bi-truck"></i>
        </div>
        <h5 class="fw-bold" style="color: var(--text-main);">Belum Ada Unit yang Siap Dikirim</h5>
        <p class="text-muted small mx-auto mb-3" style="max-width: 440px;">
            Pesanan akan muncul di sini dan tombol keputusan pengiriman akan aktif otomatis setelah <strong>pembayaran lunas</strong> dan <strong>STNK selesai dibuat</strong> (atau 14 hari sejak DP).
        </p>
        <a href="riwayat_pembayaran.php" class="btn-amber-pill text-decoration-none d-inline-block">Cek Status Pembayaran</a>
    </div>
<?php else: ?>
    <?php foreach ($daftar_pesanan as $p): 
        $keputusan   = $p['metode_pengiriman'] ?? '';
        $pid         = (int)$p['id'];
        $sudah_lunas = (strtolower(trim($p['status'] ?? '')) === 'selesai');
        $info_stnk   = cekStatusStnk($p['status_stnk'] ?? '', $p['tgl_dp'] ?? null, $p['stnk_ready'] ?? 0);
        $stnk_jadi   = $info_stnk['jadi'];
        $bisa_pilih  = ($sudah_lunas && $stnk_jadi);
    ?>
    <div class="ship-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-2">
            <div class="d-flex align-items-center gap-3">
                <?php if (!empty($p['foto']) && $p['foto'] !== 'no-image.jpg'): ?>
                    <img src="../uploads/<?= htmlspecialchars($p['foto']) ?>" class="ship-thumb" alt="Mobil">
                <?php else: ?>
                    <div class="ship-thumb d-flex align-items-center justify-content-center text-muted">
                        <i class="bi bi-car-front fs-3"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <div class="small text-muted fw-semibold">#<?= htmlspecialchars($p['kode_pesanan']) ?></div>
                    <h5 class="fw-bold m-0" style="color: var(--text-main);"><?= htmlspecialchars($p['merek'] . ' ' . $p['model']) ?> (<?= $p['tahun'] ?>)</h5>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <?php if ($sudah_lunas): ?>
                            <span class="badge rounded-pill" style="background: rgba(34, 197, 94, 0.14); color: #4ade80;">
                                <i class="bi bi-check-circle-fill me-1"></i> Pembayaran Lunas
                            </span>
                        <?php else: ?>
                            <span class="badge rounded-pill" style="background: rgba(239, 68, 68, 0.14); color: #f87171;">
                                <i class="bi bi-x-circle-fill me-1"></i> Belum Lunas
                            </span>
                        <?php endif; ?>

                        <?php if ($stnk_jadi): ?>
                            <span class="badge rounded-pill" style="background: rgba(34, 197, 94, 0.14); color: #4ade80;">
                                <i class="bi bi-file-earmark-check-fill me-1"></i>
                                STNK Sudah Jadi <?= $info_stnk['manual_jadi'] ? '' : '(Otomatis 14 Hari)' ?>
                            </span>
                        <?php else: ?>
                            <span class="badge rounded-pill" style="background: rgba(245, 158, 11, 0.14); color: #fbbf24;">
                                <i class="bi bi-hourglass-split me-1"></i> STNK Proses
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- INFO ESTIMASI 14 HARI DARI DP -->
        <?php if (!empty($info_stnk['tgl_dp'])): 
            $persen = $stnk_jadi ? 100 : min(100, max(0, round(($info_stnk['hari_berjalan'] / 14) * 100)));
        ?>
            <div class="stnk-progress-box">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small mb-2">
                    <span class="text-muted">
                        <i class="bi bi-calendar-check me-1" style="color: var(--accent);"></i>
                        Tanggal DP: <strong style="color: var(--text-main);"><?= date('d M Y', strtotime($info_stnk['tgl_dp'])) ?></strong>
                    </span>
                    <span class="text-muted">
                        Estimasi STNK Jadi (14 Hari):
                        <strong style="color: <?= $stnk_jadi ? '#4ade80' : 'var(--accent)' ?>;">
                            <?= date('d M Y', strtotime($info_stnk['tgl_estimasi'])) ?>
                        </strong>
                    </span>
                </div>
                <div class="progress" style="height: 7px; background: rgba(255,255,255,0.08); border-radius: 99px;">
                    <div class="progress-bar" role="progressbar"
                         style="width: <?= $persen ?>%; background: <?= $stnk_jadi ? '#22c55e' : 'var(--accent)' ?>; border-radius: 99px;"></div>
                </div>
                <div class="d-flex justify-content-between small mt-1 text-muted">
                    <span>Hari ke-<?= $stnk_jadi ? 14 : min(14, $info_stnk['hari_berjalan']) ?> dari 14 hari</span>
                    <span>
                        <?php if ($stnk_jadi): ?>
                            <strong style="color: #4ade80;">Selesai (terbuka)</strong>
                        <?php else: ?>
                            Sisa <strong><?= $info_stnk['sisa_hari'] ?> hari</strong> lagi
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($keputusan)): ?>
            <!-- JIKA KEPUTUSAN SUDAH DISIMPAN -->
            <?php if ($keputusan === 'diantar'): ?>
                <div class="p-3 rounded-3 mt-3" style="background: var(--bg-input); border: 1px solid var(--border-subtle);">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <div>
                            <div class="fw-bold" style="color: var(--accent);"><i class="bi bi-truck me-1"></i> Pilihan: Diantar ke Alamat</div>
                            <div class="small text-muted mt-1">Alamat: <?= htmlspecialchars($p['alamat_pengiriman'] ?? ($data_user['alamat'] ?? '-')) ?></div>
                            <?php if (!empty($p['nama_kurir'])): ?>
                                <div class="small text-muted">Kurir: <strong><?= htmlspecialchars($p['nama_kurir']) ?></strong></div>
                            <?php else: ?>
                                <div class="small text-muted">Kurir: <em>Menunggu penugasan admin</em></div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Kode Pengiriman: <strong><?= htmlspecialchars($p['kode_pengiriman'] ?? '-') ?></strong></div>
                            <?php
                                $st_pg = strtolower($p['status_pengiriman'] ?? 'menunggu_kurir');
                                $badge_pg = 'bg-warning text-dark';
                                if ($st_pg === 'dalam_perjalanan') $badge_pg = 'bg-primary text-white';
                                elseif ($st_pg === 'diterima') $badge_pg = 'bg-info text-dark';
                                elseif ($st_pg === 'selesai') $badge_pg = 'bg-success text-white';
                            ?>
                            <span class="badge <?= $badge_pg ?> mt-1"><?= strtoupper(str_replace('_', ' ', $st_pg)) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($p['foto_bukti'])): 
                        $url_bukti = '../uploads/bukti_pengiriman/' . htmlspecialchars($p['foto_bukti'], ENT_QUOTES);
                    ?>
                        <div class="mt-3 pt-3" style="border-top: 1px solid var(--border-subtle);">
                            <div class="small fw-bold mb-2" style="color: #4ade80;">
                                <i class="bi bi-camera-fill me-1"></i> Foto Bukti Serah Terima
                                <?php if (!empty($p['tgl_sampai'])): ?>
                                    <span class="text-muted fw-normal ms-1">(<?= date('d/m/Y H:i', strtotime($p['tgl_sampai'])) ?>)</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <img src="<?= $url_bukti ?>" alt="Foto Bukti Serah Terima" class="bukti-thumb" onclick="bukaFotoBukti('<?= $url_bukti ?>', '<?= htmlspecialchars($p['kode_pengiriman'] ?? '', ENT_QUOTES) ?>')">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="bukaFotoBukti('<?= $url_bukti ?>', '<?= htmlspecialchars($p['kode_pengiriman'] ?? '', ENT_QUOTES) ?>')">
                                    <i class="bi bi-zoom-in me-1"></i> Lihat Ukuran Penuh
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="p-3 rounded-3 mt-3" style="background: var(--bg-input); border: 1px solid var(--border-subtle);">
                    <div class="fw-bold text-success"><i class="bi bi-shop me-1"></i> Pilihan: Ambil Sendiri di Showroom</div>
                    <div class="small text-muted mt-1">Silakan datang ke showroom kami dengan membawa <strong>e-KTP asli</strong> dan <strong>Kwitansi Pelunasan</strong> dari menu Riwayat Pembayaran.</div>
                </div>
            <?php endif; ?>

        <?php elseif ($bisa_pilih): ?>
            <!-- KONDISI 1: SUDAH LUNAS ✅ DAN STNK SUDAH JADI ✅ -> FORM AKTIF -->
            <form method="POST" class="mt-3 pt-3" style="border-top: 1px solid var(--border-subtle);">
                <input type="hidden" name="pesanan_id" value="<?= $pid ?>">
                <label class="form-label fw-bold small mb-2" style="color: var(--text-main);">
                    Pembayaran sudah lunas &amp; STNK sudah jadi. Silakan tentukan keputusan pengambilan unit:
                </label>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <input type="radio" name="keputusan" id="kirim_<?= $pid ?>" value="diantar" class="d-none choice-radio" checked onchange="toggleAlamat(<?= $pid ?>)">
                        <label for="kirim_<?= $pid ?>" class="choice-box">
                            <div class="fw-bold" style="color: var(--text-main);"><i class="bi bi-truck me-2" style="color: var(--accent);"></i>Diantar ke Alamat</div>
                            <small class="text-muted">Unit akan dikirimkan oleh kurir kami langsung ke alamat Anda.</small>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <input type="radio" name="keputusan" id="ambil_<?= $pid ?>" value="ambil_showroom" class="d-none choice-radio" onchange="toggleAlamat(<?= $pid ?>)">
                        <label for="ambil_<?= $pid ?>" class="choice-box">
                            <div class="fw-bold" style="color: var(--text-main);"><i class="bi bi-shop me-2" style="color: var(--accent);"></i>Ambil Sendiri di Showroom</div>
                            <small class="text-muted">Anda datang langsung ke showroom dengan membawa KTP &amp; kwitansi lunas.</small>
                        </label>
                    </div>
                </div>

                <div class="mb-3" id="box_alamat_<?= $pid ?>">
                    <label class="form-label small text-muted fw-semibold">Alamat Pengiriman Lengkap</label>
                    <textarea name="alamat_pengiriman" class="form-control input-editorial" rows="2" placeholder="Masukkan alamat lengkap tujuan pengiriman..."><?= htmlspecialchars($data_user['alamat'] ?? '') ?></textarea>
                </div>

                <div class="text-end">
                    <button type="submit" name="simpan_keputusan" class="btn-amber-pill">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Keputusan
                    </button>
                </div>
            </form>

        <?php else: ?>
            <!-- KONDISI 2, 3, 4: SALAH SATU ATAU KEDUANYA BELUM TERPENUHI -> TERKUNCI -->
            <div class="lock-box mt-3 d-flex align-items-start gap-3">
                <i class="bi bi-lock-fill fs-4 text-warning flex-shrink-0"></i>
                <div>
                    <div class="fw-bold mb-1">Belum Bisa Membuat Keputusan Pengiriman</div>
                    <div class="small text-muted">
                        <?php if ($sudah_lunas && !$stnk_jadi): ?>
                            Pembayaran Anda sudah <strong>lunas</strong>, namun Anda belum bisa memilih pengiriman karena <strong>STNK belum jadi</strong>.
                            <?php if ($info_stnk['sisa_hari'] !== null): ?>
                                Estimasi terbuka otomatis dalam <strong><?= $info_stnk['sisa_hari'] ?> hari lagi</strong> (<?= date('d M Y', strtotime($info_stnk['tgl_estimasi'])) ?>).
                            <?php else: ?>
                                Silakan tunggu hingga admin menyelesaikan STNK Anda.
                            <?php endif; ?>
                        <?php elseif (!$sudah_lunas && $stnk_jadi): ?>
                            <strong>STNK sudah jadi</strong>, namun Anda belum bisa memilih pengiriman karena pembayaran Anda <strong>belum lunas</strong>. Silakan lakukan pelunasan terlebih dahulu di menu <a href="riwayat_pembayaran.php" class="text-warning fw-semibold">Riwayat Pembayaran</a>.
                        <?php else: ?>
                            Anda belum bisa memilih pengiriman karena <strong>pembayaran belum lunas</strong> dan <strong>STNK belum jadi</strong>.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- MODAL LIHAT FOTO BUKTI SERAH TERIMA -->
<div class="modal fade" id="modalBuktiTerima" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: var(--bg-surface); border: 1px solid var(--border-subtle); color: var(--text-main); border-radius: 16px;">
            <div class="modal-header" style="border-bottom: 1px solid var(--border-subtle);">
                <h6 class="modal-title fw-bold" id="judulBuktiTerima">Foto Bukti Serah Terima</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img id="imgBuktiTerima" src="" alt="Foto Bukti" class="img-fluid rounded border" style="max-height: 420px;">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('modalBuktiTerima');
    if (modalEl) {
        document.body.appendChild(modalEl);
    }
});

function toggleAlamat(pid) {
    const isDiantar = document.getElementById('kirim_' + pid).checked;
    document.getElementById('box_alamat_' + pid).style.display = isDiantar ? 'block' : 'none';
}

function bukaFotoBukti(url, kode) {
    document.getElementById('judulBuktiTerima').innerText = 'Foto Bukti Serah Terima - ' + kode;
    document.getElementById('imgBuktiTerima').src = url;
    new bootstrap.Modal(document.getElementById('modalBuktiTerima')).show();
}
</script>

<?php require_once 'footer.php'; ?>