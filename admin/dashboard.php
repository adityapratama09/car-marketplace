<?php
$title = 'Dashboard Analytics';
require_once 'header.php';

// 1. METRIK BARIS 1
$total_sales = $pdo->query("SELECT SUM(total_harga) FROM pesanan WHERE status = 'selesai'")->fetchColumn() ?: 0;
$sales_today = $pdo->query("SELECT SUM(total_harga) FROM pesanan WHERE status = 'selesai' AND DATE(tanggal_pesanan) = CURDATE()")->fetchColumn() ?: 0;

$total_orders = $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn() ?: 0;
$orders_today = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE DATE(tanggal_pesanan) = CURDATE()")->fetchColumn() ?: 0;

// Top 3 Merek Mobil di Showroom
$top_brands = $pdo->query("SELECT merek, COUNT(*) as jumlah FROM mobil GROUP BY merek ORDER BY jumlah DESC LIMIT 3")->fetchAll();

// 2. METRIK BILLING (PEMBAYARAN PEMBELI)
$bayar_confirmed = $pdo->query("SELECT SUM(jumlah_bayar) FROM pembayaran WHERE status = 'dikonfirmasi'")->fetchColumn() ?: 0;
$bayar_pending = $pdo->query("SELECT SUM(jumlah_bayar) FROM pembayaran WHERE status = 'menunggu'")->fetchColumn() ?: 0;
$bayar_rejected = $pdo->query("SELECT SUM(jumlah_bayar) FROM pembayaran WHERE status = 'ditolak'")->fetchColumn() ?: 0;
$total_billing = $bayar_confirmed + $bayar_pending + $bayar_rejected;
$persen_confirmed = $total_billing > 0 ? round(($bayar_confirmed / $total_billing) * 100) : 0;

// 3. METRIK INVENTORY & AUDIENCE
$unit_tersedia = $pdo->query("SELECT COUNT(*) FROM mobil WHERE status = 'tersedia'")->fetchColumn() ?: 0;
$unit_terjual = $pdo->query("SELECT COUNT(*) FROM mobil WHERE status != 'tersedia'")->fetchColumn() ?: 0;
$total_unit = max(1, $unit_tersedia + $unit_terjual);
$persen_tersedia = round(($unit_tersedia / $total_unit) * 100);
$persen_terjual = round(($unit_terjual / $total_unit) * 100);

$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn() ?: 0;

// 4. METRIK PENCAIRAN PENJUAL (AC OVERVIEW)
$pencairan_selesai = $pdo->query("SELECT SUM(CASE WHEN harga_deal_penjual > 0 THEN harga_deal_penjual ELSE total_harga END) FROM penjualan_mobil WHERE status_pembayaran_penjual = 'dibayar'")->fetchColumn() ?: 0;
$pencairan_pending = $pdo->query("SELECT SUM(CASE WHEN harga_deal_penjual > 0 THEN harga_deal_penjual ELSE total_harga END) FROM penjualan_mobil WHERE status = 'selesai' AND (status_pembayaran_penjual IS NULL OR status_pembayaran_penjual != 'dibayar')")->fetchColumn() ?: 0;
$net_balance = max(0, $bayar_confirmed - $pencairan_selesai);

// 5. DATA GRAFIK BULANAN (6 BULAN TERAKHIR)
$chart_labels = [];
$chart_data_selesai = [];
$chart_data_semua = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $chart_labels[] = date('M', strtotime("-$i months"));
    
    $stmt1 = $pdo->prepare("SELECT SUM(total_harga) FROM pesanan WHERE status = 'selesai' AND DATE_FORMAT(tanggal_pesanan, '%Y-%m') = ?");
    $stmt1->execute([$bulan]);
    $chart_data_selesai[] = ($stmt1->fetchColumn() ?: 0) / 1000000; // Dalam jutaan

    $stmt2 = $pdo->prepare("SELECT SUM(total_harga) FROM pesanan WHERE DATE_FORMAT(tanggal_pesanan, '%Y-%m') = ?");
    $stmt2->execute([$bulan]);
    $chart_data_semua[] = ($stmt2->fetchColumn() ?: 0) / 1000000;
}
?>

<style>
    /* KARTU ANALYTICS ALA EXPT DARK */
    .ex-card {
        background-color: var(--ex-bg-card);
        border: 1px solid var(--ex-border);
        border-radius: 18px;
        padding: 20px 22px;
        height: 100%;
        transition: border-color 0.2s ease;
    }

    .ex-card:hover {
        border-color: #34384e;
    }

    .ex-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 14px;
    }

    .ex-card-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
        color: #e2e8f0;
    }

    .ex-icon-badge {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: var(--ex-purple-soft);
        color: var(--ex-purple);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
    }

    .ex-big-number {
        font-size: 26px;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: -0.5px;
        margin-bottom: 6px;
    }

    .ex-trend-up {
        color: var(--ex-green);
        font-size: 12px;
        font-weight: 600;
    }

    .ex-link-bottom {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--ex-text-muted);
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 600;
        margin-top: 16px;
        transition: color 0.2s;
    }

    .ex-link-bottom:hover {
        color: var(--ex-purple);
    }

    /* TOP BRANDS LIST */
    .brand-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid rgba(255,255,255,0.04);
    }
    .brand-row:last-child { border-bottom: none; }

    .brand-circle {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--ex-bg-input);
        color: var(--ex-purple);
        font-size: 11px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* BILLING MINI GRID */
    .billing-label {
        font-size: 11.5px;
        color: var(--ex-text-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .dot-ind {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
    }

    /* PROGRESS BAR CUSTOM */
    .ex-progress {
        height: 10px;
        background: var(--ex-bg-input);
        border-radius: 50px;
        overflow: hidden;
    }

    .ex-progress-bar-purple {
        background: var(--ex-purple);
        border-radius: 50px;
    }

    .ex-progress-bar-indigo {
        background: #5c54d6;
        border-radius: 50px;
    }

    /* AC OVERVIEW ROWS */
    .ac-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        font-size: 13px;
    }
    .ac-row:last-child { border-bottom: none; }
</style>

<!-- BARIS 1: TOTAL SALES, TOTAL ORDER, TOP BRANDS -->
<div class="row g-3 mb-3">
    <!-- KARTU 1: TOTAL SALES -->
    <div class="col-lg-4">
        <div class="ex-card d-flex flex-column justify-content-between">
            <div>
                <div class="ex-card-header">
                    <div class="ex-card-title">
                        <span class="ex-icon-badge"><i class="bi bi-wallet2"></i></span> Total Sales
                    </div>
                    <i class="bi bi-three-dots text-secondary"></i>
                </div>
                <div class="ex-big-number">Rp <?= number_format($total_sales, 0, ',', '.') ?></div>
                <div class="ex-trend-up">
                    <i class="bi bi-arrow-up-right"></i> +Rp <?= number_format($sales_today, 0, ',', '.') ?> <span class="text-secondary fw-normal">today</span>
                </div>
            </div>
            <div>
                <a href="laporan.php" class="ex-link-bottom">View Sale &rarr;</a>
            </div>
        </div>
    </div>

    <!-- KARTU 2: TOTAL ORDER -->
    <div class="col-lg-4">
        <div class="ex-card d-flex flex-column justify-content-between">
            <div>
                <div class="ex-card-header">
                    <div class="ex-card-title">
                        <span class="ex-icon-badge"><i class="bi bi-cart3"></i></span> Total Order
                    </div>
                    <i class="bi bi-three-dots text-secondary"></i>
                </div>
                <div class="ex-big-number"><?= number_format($total_orders) ?></div>
                <div class="ex-trend-up">
                    <i class="bi bi-arrow-up-right"></i> +<?= number_format($orders_today) ?> <span class="text-secondary fw-normal">orders today</span>
                </div>
            </div>
            <div>
                <a href="pesanan.php" class="ex-link-bottom">View Order &rarr;</a>
            </div>
        </div>
    </div>

    <!-- KARTU 3: TOP BRANDS -->
    <div class="col-lg-4">
        <div class="ex-card">
            <div class="ex-card-header">
                <div class="ex-card-title">
                    <span class="ex-icon-badge"><i class="bi bi-car-front"></i></span> Top Brands
                </div>
                <i class="bi bi-three-dots text-secondary"></i>
            </div>
            <div class="mt-2">
                <?php if(count($top_brands) > 0): ?>
                    <?php foreach($top_brands as $b): ?>
                    <div class="brand-row">
                        <div class="d-flex align-items-center gap-2">
                            <span class="brand-circle"><?= strtoupper(substr($b['merek'], 0, 1)) ?></span>
                            <span class="text-white small fw-semibold"><?= htmlspecialchars($b['merek']) ?></span>
                        </div>
                        <span class="badge rounded-pill" style="background: var(--ex-bg-input); color: var(--ex-purple);"><?= $b['jumlah'] ?> Unit</span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-secondary small py-4">Belum ada data merek mobil</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- BARIS 2: STATISTICS (LINE CHART) & BILLING (DONUT SUMMARY) -->
<div class="row g-3 mb-3">
    <!-- STATISTICS GRAPH -->
    <div class="col-lg-7">
        <div class="ex-card">
            <div class="ex-card-header">
                <div class="ex-card-title">
                    <span class="ex-icon-badge"><i class="bi bi-graph-up"></i></span> Statistics
                </div>
                <div class="d-flex align-items-center gap-3 small">
                    <span class="text-white-50"><span class="dot-ind me-1" style="background: var(--ex-purple);"></span> Selesai (Jt)</span>
                    <span class="text-white-50"><span class="dot-ind me-1" style="background: #ffffff;"></span> Semua Order (Jt)</span>
                </div>
            </div>
            <div style="height: 210px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- BILLING SUMMARY -->
    <div class="col-lg-5">
        <div class="ex-card d-flex flex-column justify-content-between">
            <div>
                <div class="ex-card-header">
                    <div class="ex-card-title">
                        <span class="ex-icon-badge"><i class="bi bi-receipt-cutoff"></i></span> Billing
                    </div>
                    <a href="pembayaran_pembeli.php" class="small text-decoration-none" style="color: var(--ex-purple);">Details</a>
                </div>
                <small style="color: var(--ex-text-muted); font-size: 11px;">Total Pembayaran Masuk</small>
            </div>

            <div class="row align-items-center my-2">
                <div class="col-7">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="billing-label"><span class="dot-ind" style="background: var(--ex-purple);"></span> Dikonfirmasi</div>
                            <div class="fw-bold text-white small mt-1">Rp <?= number_format($bayar_confirmed / 1000000, 1, ',', '.') ?>jt</div>
                        </div>
                        <div class="col-6">
                            <div class="billing-label"><span class="dot-ind" style="background: var(--ex-orange);"></span> Menunggu</div>
                            <div class="fw-bold text-white small mt-1">Rp <?= number_format($bayar_pending / 1000000, 1, ',', '.') ?>jt</div>
                        </div>
                        <div class="col-6">
                            <div class="billing-label"><span class="dot-ind" style="background: var(--ex-red);"></span> Ditolak</div>
                            <div class="fw-bold text-white small mt-1">Rp <?= number_format($bayar_rejected / 1000000, 1, ',', '.') ?>jt</div>
                        </div>
                        <div class="col-6">
                            <div class="billing-label"><span class="dot-ind" style="background: var(--ex-green);"></span> Terverifikasi</div>
                            <div class="fw-bold text-white small mt-1"><?= $persen_confirmed ?>%</div>
                        </div>
                    </div>
                </div>

                <!-- DONUT CHART -->
                <div class="col-5 position-relative d-flex justify-content-center">
                    <div style="width: 120px; height: 120px;">
                        <canvas id="billingDonut"></canvas>
                    </div>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="fw-bold text-white" style="font-size: 13px;">Rp <?= number_format($total_billing / 1000000, 0) ?>jt</div>
                        <div style="font-size: 9.5px; color: var(--ex-text-muted);">Total</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BARIS 3: AUDIENCE / INVENTORY RATIO & AC OVERVIEW -->
<div class="row g-3">
    <!-- INVENTORY & AUDIENCE -->
    <div class="col-lg-8">
        <div class="ex-card">
            <div class="ex-card-header">
                <div>
                    <div class="ex-card-title">
                        <span class="ex-icon-badge"><i class="bi bi-people-fill"></i></span> Inventory & Audience
                    </div>
                    <small style="color: var(--ex-text-muted); font-size: 11.5px;">Rasio stok unit showroom & total pengguna terdaftar (<?= $total_users ?> Users)</small>
                </div>
                <span class="badge rounded-pill" style="background: var(--ex-bg-input); color: var(--ex-text-muted);"><?= date('F Y') ?></span>
            </div>

            <div class="row align-items-center g-4 mt-1">
                <div class="col-md-9">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-white-50">Unit Tersedia (<?= $unit_tersedia ?> Mobil)</span>
                            <span class="fw-bold text-white"><?= $persen_tersedia ?>%</span>
                        </div>
                        <div class="progress ex-progress">
                            <div class="progress-bar ex-progress-bar-purple" style="width: <?= $persen_tersedia ?>%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-white-50">Unit Terjual / Diproses (<?= $unit_terjual ?> Mobil)</span>
                            <span class="fw-bold text-white"><?= $persen_terjual ?>%</span>
                        </div>
                        <div class="progress ex-progress">
                            <div class="progress-bar ex-progress-bar-indigo" style="width: <?= $persen_terjual ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 text-center">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 82px; height: 82px; border: 6px solid var(--ex-purple); background: var(--ex-bg-input);">
                        <div>
                            <div class="fw-bold text-white fs-6"><?= $persen_tersedia ?>%</div>
                            <div style="font-size: 9px; color: var(--ex-text-muted);">Ready</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AC OVERVIEW (ARUS KAS PENJUAL) -->
    <div class="col-lg-4">
        <div class="ex-card">
            <div class="ex-card-header">
                <div class="ex-card-title">
                    <span class="ex-icon-badge"><i class="bi bi-bank"></i></span> Ac Overview
                </div>
                <span style="font-size: 11px; color: var(--ex-text-muted);"><?= date('M Y') ?></span>
            </div>

            <div class="mt-2">
                <div class="ac-row">
                    <span class="text-white-50"><i class="bi bi-arrow-down-left-circle text-success me-2"></i>Dana Masuk</span>
                    <strong class="text-white">Rp <?= number_format($bayar_confirmed, 0, ',', '.') ?></strong>
                </div>
                <div class="ac-row">
                    <span class="text-white-50"><i class="bi bi-arrow-up-right-circle text-warning me-2"></i>Bayar Penjual</span>
                    <strong class="text-white">Rp <?= number_format($pencairan_selesai, 0, ',', '.') ?></strong>
                </div>
                <div class="ac-row">
                    <span class="text-white-50"><i class="bi bi-wallet text-info me-2"></i>Saldo Bersih</span>
                    <strong style="color: var(--ex-purple);">Rp <?= number_format($net_balance, 0, ',', '.') ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// LINE CHART (STATISTICS)
const ctxSales = document.getElementById('salesChart').getContext('2d');
new Chart(ctxSales, {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [
            {
                label: 'Pesanan Selesai (Juta Rp)',
                data: <?= json_encode($chart_data_selesai) ?>,
                borderColor: '#8b84f8',
                backgroundColor: 'rgba(139, 132, 248, 0.12)',
                borderWidth: 2.5,
                tension: 0.42,
                fill: true,
                pointBackgroundColor: '#8b84f8',
                pointRadius: 3
            },
            {
                label: 'Total Order Masuk (Juta Rp)',
                data: <?= json_encode($chart_data_semua) ?>,
                borderColor: '#e2e8f0',
                borderWidth: 1.8,
                borderDash: [4, 4],
                tension: 0.42,
                fill: false,
                pointRadius: 0
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: '#7c8296', font: { size: 11 } }
            },
            y: {
                grid: { color: 'rgba(255,255,255,0.04)' },
                ticks: { color: '#7c8296', font: { size: 11 } }
            }
        }
    }
});

// DONUT CHART (BILLING)
const ctxBilling = document.getElementById('billingDonut').getContext('2d');
new Chart(ctxBilling, {
    type: 'doughnut',
    data: {
        labels: ['Dikonfirmasi', 'Menunggu', 'Ditolak'],
        datasets: [{
            data: [<?= $bayar_confirmed ?: 1 ?>, <?= $bayar_pending ?>, <?= $bayar_rejected ?>],
            backgroundColor: ['#8b84f8', '#f59e0b', '#ef4444'],
            borderWidth: 0,
            hoverOffset: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '74%',
        plugins: { legend: { display: false } }
    }
});
</script>

<?php require_once 'footer.php'; ?>