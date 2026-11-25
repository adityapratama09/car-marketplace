<?php
// File: admin/cetak_kwitansi.php
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

// Query sesuai dengan struktur database Anda
$stmt = $pdo->prepare("
    SELECT 
        pj.*,
        pen.username as penjual_nama,
        pen.email as penjual_email,
        pen.no_telp as penjual_no_telp,
        m.merek,
        m.model,
        m.tahun
    FROM penjualan_mobil pj
    JOIN users pen ON pj.penjual_id = pen.user_id
    LEFT JOIN mobil m ON pj.mobil_id = m.id
    WHERE pj.id = ?
");
$stmt->execute([$id]);
$kwitansi = $stmt->fetch();

if (!$kwitansi) {
    die("Data tidak ditemukan");
}

// Harga deal (pakai total_harga atau harga_deal)
$harga_deal = $kwitansi['total_harga'] ?? 1199000000;
$harga_asli = $kwitansi['harga_asli'] ?? $kwitansi['harga_mobil'] ?? 1203000000;
$pengurangan = $harga_asli - $harga_deal;
$alasan = $kwitansi['catatan_admin'] ?? 'Terdapat kerusakan/kondisi pada mobil (hasil pengecekan admin)';

$no_kwitansi = 'KW-' . date('Ymd') . '-' . str_pad($kwitansi['id'], 4, '0', STR_PAD_LEFT);

// Fungsi terbilang
function terbilang($angka) {
    $angka = abs($angka);
    $baca = array('', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas');
    if ($angka < 12) return $baca[$angka];
    elseif ($angka < 20) return $baca[$angka - 10] . ' belas';
    elseif ($angka < 100) return $baca[floor($angka / 10)] . ' puluh ' . $baca[$angka % 10];
    elseif ($angka < 200) return 'seratus ' . terbilang($angka - 100);
    elseif ($angka < 1000) return $baca[floor($angka / 100)] . ' ratus ' . terbilang($angka % 100);
    elseif ($angka < 2000) return 'seribu ' . terbilang($angka - 1000);
    elseif ($angka < 1000000) return terbilang(floor($angka / 1000)) . ' ribu ' . terbilang($angka % 1000);
    elseif ($angka < 1000000000) return terbilang(floor($angka / 1000000)) . ' juta ' . terbilang($angka % 1000000);
    elseif ($angka < 1000000000000) return terbilang(floor($angka / 1000000000)) . ' milyar ' . terbilang($angka % 1000000000);
    else return 'nominal terlalu besar';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kwitansi Pembayaran - <?= $no_kwitansi ?></title>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            padding: 50px;
            background: #e0e0e0;
        }
        .kwitansi {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            border: 2px solid #000;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            position: relative;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
        }
        .header p {
            margin: 5px 0 0;
            color: #666;
            font-size: 12px;
        }
        .no-kwitansi {
            text-align: right;
            font-size: 12px;
            margin-bottom: 20px;
        }
        .title {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            margin: 20px 0 30px;
            text-decoration: underline;
        }
        .info-table {
            width: 100%;
            margin: 15px 0;
        }
        .info-table td {
            padding: 8px 0;
            vertical-align: top;
        }
        .info-table td:first-child {
            width: 140px;
            font-weight: bold;
        }
        .amount {
            text-align: center;
            margin: 25px 0;
            padding: 15px;
            background: #f5f5f5;
            border: 1px dashed #999;
        }
        .amount .value {
            font-size: 28px;
            font-weight: bold;
            color: #00a884;
        }
        .amount .value-original {
            font-size: 16px;
            color: #999;
            text-decoration: line-through;
        }
        .discount-note {
            font-size: 12px;
            color: #dc3545;
            margin-top: 10px;
        }
        .signature {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }
        .signature div {
            text-align: center;
            width: 200px;
        }
        .signature .line {
            margin-top: 40px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 11px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        .button-group {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
        .btn-print {
            background: #00a884;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-print:hover {
            background: #008f6b;
        }
        .btn-close {
            background: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-close:hover {
            background: #c82333;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .button-group {
                display: none;
            }
            .kwitansi {
                box-shadow: none;
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>
    <div class="kwitansi">
        <div class="header">
            <h1>PT MOBILKU</h1>
            <p>Jalan Raya No. 123, Jakarta Selatan | Telp: (021) 1234567</p>
            <p>Email: cs@mobilku.com | Website: www.mobilku.com</p>
        </div>
        
        <div class="no-kwitansi">
            No. Kwitansi: <?= $no_kwitansi ?>
        </div>
        
        <div class="title">
            BUKTI PEMBAYARAN
        </div>
        
        <table class="info-table">
            <tr>
                <td>Kode Transaksi</td>
                <td>: <?= htmlspecialchars($kwitansi['kode_transaksi'] ?? 'TRX-' . date('YmdHis')) ?></td>
            </tr>
             <tr>
                <td>Tanggal</td>
                <td>: <?= date('d F Y') ?></td>
            </tr>
             <tr>
                <td>Waktu</td>
                <td>: <?= date('H:i:s') ?> WIB</td>
             </tr>
             <tr>
                <td>Penjual (Penerima)</td>
                <td>: <?= htmlspecialchars($kwitansi['penjual_nama']) ?></td>
             </tr>
             <tr>
                <td>Email Penjual</td>
                <td>: <?= htmlspecialchars($kwitansi['penjual_email']) ?></td>
             </tr>
             <?php if(!empty($kwitansi['penjual_no_telp'])): ?>
             <tr>
                <td>No. Telepon</td>
                <td>: <?= htmlspecialchars($kwitansi['penjual_no_telp']) ?></td>
             </tr>
             <?php endif; ?>
             <tr>
                <td>Pembeli (Pemberi)</td>
                <td>: PT MobilKu</td>
             </tr>
             <tr>
                <td>Keterangan</td>
                <td>: Pembayaran penjualan mobil</td>
             </tr>
             <tr>
                <td>Objek Transaksi</td>
                <td>: <?= htmlspecialchars($kwitansi['merek'] . ' ' . $kwitansi['model'] . ' (Tahun ' . $kwitansi['tahun'] . ')') ?></td>
             </tr>
         </table>
        
        <div class="amount">
            <div>Jumlah yang Diterima</div>
            <div class="value">Rp <?= number_format($harga_deal, 0, ',', '.') ?></div>
            <?php if($harga_asli > $harga_deal): ?>
            <div class="value-original">Harga asli: Rp <?= number_format($harga_asli, 0, ',', '.') ?></div>
            <div class="discount-note">
                ⚠️ Pengurangan: Rp <?= number_format($pengurangan, 0, ',', '.') ?> 
                (<?= htmlspecialchars($alasan) ?>)
            </div>
            <?php endif; ?>
        </div>
        
        <table class="info-table">
            <tr>
                <td>Terbilang</td>
                <td>: <?= ucfirst(terbilang($harga_deal)) ?> Rupiah</td>
            </tr>
             <tr>
                <td>Metode Pembayaran</td>
                <td>: <?= htmlspecialchars($kwitansi['metode_pembayaran_penjual'] ?? 'Cash / Tunai') ?></td>
             </tr>
            <?php if(!empty($kwitansi['bank_tujuan_penjual']) && !empty($kwitansi['no_rekening_penjual'])): ?>
             <tr>
                <td>Bank Tujuan</td>
                <td>: <?= htmlspecialchars($kwitansi['bank_tujuan_penjual']) ?> - <?= htmlspecialchars($kwitansi['no_rekening_penjual']) ?></td>
             </tr>
            <?php endif; ?>
             <tr>
                <td>Status</td>
                <td>: <strong style="color: #28a745;">LUNAS / SUDAH DIBAYARKAN</strong></td>
             </tr>
         </table>
        
        <div class="signature">
            <div>
                <div class="line">Yang Menerima,</div>
                <div><br><br><br></div>
                <div><strong><?= htmlspecialchars($kwitansi['penjual_nama']) ?></strong></div>
            </div>
            <div>
                <div class="line">Yang Membayar,</div>
                <div><br><br><br></div>
                <div><strong>PT MobilKu</strong></div>
            </div>
        </div>
        
        <div class="footer">
            * Kwitansi ini adalah bukti pembayaran yang sah dan telah sesuai dengan harga kesepakatan.<br>
            ** Simpan kwitansi ini sebagai bukti transaksi.
        </div>
    </div>
    
    <div class="button-group">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Kwitansi</button>
        <button class="btn-close" onclick="window.close()">✖️ Tutup</button>
    </div>
    
    <script>
        // Jika halaman dibuka dari popup, tombol tutup akan menutup jendela
        if (!window.opener) {
            document.querySelector('.btn-close').onclick = function() {
                window.location.href = 'pembayaran_penjual.php';
            };
        }
    </script>
</body>
</html>