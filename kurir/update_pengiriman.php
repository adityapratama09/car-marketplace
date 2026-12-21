<?php
// kurir/update_pengiriman.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../config/function_notifikasi.php';

if (!isset($_SESSION['kurir_id']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login sebagai kurir.']);
    exit();
}

$kurir_id      = (int)$_SESSION['kurir_id'];
$kurir_user_id = (int)$_SESSION['user_id'];
$pengiriman_id = (int)($_POST['id'] ?? 0);
$status_aksi   = strtolower(trim($_POST['status'] ?? ''));

if ($pengiriman_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID pengiriman tidak valid.']);
    exit();
}

// Pastikan tugas ini milik kurir yang sedang login (cocokkan user_id maupun kurir_id)
$stmt = $pdo->prepare("SELECT * FROM pengiriman WHERE id = ? AND (kurir_id = ? OR kurir_id = ?)");
$stmt->execute([$pengiriman_id, $kurir_user_id, $kurir_id]);
$pg = $stmt->fetch();

if (!$pg) {
    echo json_encode(['success' => false, 'message' => 'Data pengiriman tidak ditemukan atau bukan tugas Anda.']);
    exit();
}

try {
    // 1. KURIR KLIK "MULAI ANTAR" (AMBIL DOKUMEN & UNIT)
    if ($status_aksi === 'dalam_perjalanan') {
        $pdo->beginTransaction();

        // UPDATE pengiriman (dalam perjalanan)
        $pdo->prepare("
            UPDATE pengiriman 
            SET status = 'dalam_perjalanan', tgl_diambil = NOW() 
            WHERE id = ? AND (kurir_id = ? OR kurir_id = ?)
        ")->execute([$pengiriman_id, $kurir_user_id, $kurir_id]);

        // UPDATE status kurir (sedang_antar)
        $pdo->prepare("UPDATE kurir SET status = 'sedang_antar' WHERE id = ?")
            ->execute([$kurir_id]);

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Status diperbarui menjadi Dalam Perjalanan. Hati-hati di jalan!'
        ]);
        exit();
    }

    // 2. KURIR KONFIRMASI SELESAI & UPLOAD FOTO BUKTI (SURAT JALAN)
    if ($status_aksi === 'selesai' || $status_aksi === 'sampai_tujuan') {
        if (!isset($_FILES['foto_bukti']) || $_FILES['foto_bukti']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Foto bukti serah terima wajib diunggah!']);
            exit();
        }

        $file    = $_FILES['foto_bukti'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Format file harus JPG, JPEG, PNG, atau WEBP.']);
            exit();
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 5 MB.']);
            exit();
        }

        $folder = '../uploads/bukti_pengiriman/';
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        $nama_file = 'bukti_' . $pengiriman_id . '_' . time() . '.' . $ext;
        $tujuan    = $folder . $nama_file;

        if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file foto bukti.']);
            exit();
        }

        $pdo->beginTransaction();

        // UPDATE pengiriman (telah terkirim + foto bukti)
        $pdo->prepare("
            UPDATE pengiriman 
            SET status = 'selesai', foto_bukti = ?, tgl_sampai = NOW() 
            WHERE id = ? AND (kurir_id = ? OR kurir_id = ?)
        ")->execute([$nama_file, $pengiriman_id, $kurir_user_id, $kurir_id]);

        // UPDATE status kurir -> kembali aktif
        $pdo->prepare("UPDATE kurir SET status = 'aktif' WHERE id = ?")
            ->execute([$kurir_id]);

        // Kirim notifikasi laporan ke semua admin
        if (function_exists('kirimNotifikasi')) {
            $stmtAdmins = $pdo->query("SELECT user_id FROM users WHERE LOWER(role) = 'admin'");
            $admins = $stmtAdmins->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $admin_uid) {
                kirimNotifikasi(
                    $pdo,
                    (int)$admin_uid,
                    'Pengiriman Selesai (' . $pg['kode_pengiriman'] . ')',
                    'Kurir telah menyelesaikan pengiriman unit ' . $pg['kode_pengiriman'] . ' dan mengunggah foto bukti serah terima.',
                    'pengiriman.php'
                );
            }
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Pengiriman selesai! Laporan dan foto bukti telah dikirim ke admin.'
        ]);
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Aksi status tidak dikenali.']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}