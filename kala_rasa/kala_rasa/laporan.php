<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/orders.php';

require_role(['owner']);

// Filter tanggal (default: bulan ini)
$valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!$valid($dari))   $dari = date('Y-m-01');
if (!$valid($sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];

$t = 'ss';
$p = [$dari, $sampai];
$rentang = "DATE(created_at) BETWEEN ? AND ?";

// Total pendapatan (lunas & tidak dibatalkan)
$pendapatan = (int)db_one($conn, "
    SELECT COALESCE(SUM(total_price), 0) AS total FROM orders
    WHERE payment_status = 'paid' AND order_status != 'cancelled' AND $rentang
", $t, $p)['total'];

// Jumlah transaksi (tidak dibatalkan)
$transaksi = (int)db_one($conn, "
    SELECT COUNT(*) AS total FROM orders WHERE order_status != 'cancelled' AND $rentang
", $t, $p)['total'];

// Pesanan lunas
$lunas = (int)db_one($conn, "
    SELECT COUNT(*) AS total FROM orders
    WHERE payment_status = 'paid' AND order_status != 'cancelled' AND $rentang
", $t, $p)['total'];

// Pesanan belum dibayar
$belumBayar = (int)db_one($conn, "
    SELECT COUNT(*) AS total FROM orders
    WHERE payment_status = 'unpaid' AND order_status != 'cancelled' AND $rentang
", $t, $p)['total'];

$dibatalkan = (int)db_one($conn, "
    SELECT COUNT(*) AS total FROM orders WHERE order_status = 'cancelled' AND $rentang
", $t, $p)['total'];

$diskon = (int)db_one($conn, "
    SELECT COALESCE(SUM(discount), 0) AS total FROM orders
    WHERE payment_status = 'paid' AND order_status != 'cancelled' AND $rentang
", $t, $p)['total'];

$rata = $lunas > 0 ? (int)round($pendapatan / $lunas) : 0;

// Menu terlaris
$terlaris = db_all($conn, "
    SELECT oi.product_name, SUM(oi.qty) AS terjual, SUM(oi.subtotal) AS omzet
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.payment_status = 'paid' AND o.order_status != 'cancelled'
      AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY oi.product_name
    ORDER BY terjual DESC, omzet DESC
    LIMIT 5
", $t, $p);

// Per metode pembayaran
$metode = db_all($conn, "
    SELECT payment_method, COUNT(*) AS jumlah, SUM(total_price) AS total
    FROM orders
    WHERE payment_status = 'paid' AND order_status != 'cancelled' AND $rentang
    GROUP BY payment_method
", $t, $p);

// Per hari
$harian = db_all($conn, "
    SELECT DATE(created_at) AS tgl, COUNT(*) AS jumlah, SUM(total_price) AS total
    FROM orders
    WHERE payment_status = 'paid' AND order_status != 'cancelled' AND $rentang
    GROUP BY DATE(created_at)
    ORDER BY tgl DESC
", $t, $p);

page_start('Laporan Penjualan');
?>
<main class="container">

    <div class="page-title">
        <h1>Laporan Penjualan</h1>
        <p>Ringkasan penjualan dan transaksi Kala Rasa.</p>
    </div>

    <form method="GET" class="filters">
        <div><label>Dari</label><input type="date" name="dari" value="<?= h($dari) ?>"></div>
        <div><label>Sampai</label><input type="date" name="sampai" value="<?= h($sampai) ?>"></div>
        <button class="btn" type="submit">Tampilkan</button>
    </form>

    <div class="stat-grid section">
        <div class="stat-card"><h3>Total Pendapatan</h3><div class="stat-number"><?= h(rupiah($pendapatan)) ?></div></div>
        <div class="stat-card"><h3>Jumlah Transaksi</h3><div class="stat-number"><?= $transaksi ?></div></div>
        <div class="stat-card"><h3>Pesanan Lunas</h3><div class="stat-number"><?= $lunas ?></div></div>
        <div class="stat-card"><h3>Pesanan Belum Dibayar</h3><div class="stat-number"><?= $belumBayar ?></div></div>
        <div class="stat-card"><h3>Rata-rata per Pesanan</h3><div class="stat-number"><?= h(rupiah($rata)) ?></div></div>
        <div class="stat-card"><h3>Potongan Promo</h3><div class="stat-number"><?= h(rupiah($diskon)) ?></div></div>
        <div class="stat-card"><h3>Dibatalkan</h3><div class="stat-number"><?= $dibatalkan ?></div></div>
    </div>

    <div class="section">
        <h2>5 Menu Terlaris</h2>
        <div class="table-wrap">
            <table>
                <tr><th>Menu</th><th class="num">Terjual</th><th class="num">Omzet</th></tr>
                <?php foreach ($terlaris as $r): ?>
                <tr><td><?= h($r['product_name']) ?></td><td class="num"><?= (int)$r['terjual'] ?></td><td class="num"><?= h(rupiah($r['omzet'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$terlaris): ?><tr><td colspan="3" class="meta">Belum ada penjualan pada rentang ini.</td></tr><?php endif; ?>
            </table>
        </div>
    </div>

    <div class="two-col section" style="grid-template-columns:1fr 1fr">
        <div>
            <h2>Metode Pembayaran</h2>
            <div class="table-wrap">
                <table>
                    <tr><th>Metode</th><th class="num">Pesanan</th><th class="num">Total</th></tr>
                    <?php foreach ($metode as $r): ?>
                    <tr><td><?= h(payment_method_label($r['payment_method'])) ?></td><td class="num"><?= (int)$r['jumlah'] ?></td><td class="num"><?= h(rupiah($r['total'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$metode): ?><tr><td colspan="3" class="meta">Belum ada data.</td></tr><?php endif; ?>
                </table>
            </div>
        </div>
        <div>
            <h2>Pendapatan per Hari</h2>
            <div class="table-wrap">
                <table>
                    <tr><th>Tanggal</th><th class="num">Pesanan</th><th class="num">Total</th></tr>
                    <?php foreach ($harian as $r): ?>
                    <tr><td><?= h(date('d M Y', strtotime($r['tgl']))) ?></td><td class="num"><?= (int)$r['jumlah'] ?></td><td class="num"><?= h(rupiah($r['total'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$harian): ?><tr><td colspan="3" class="meta">Belum ada data.</td></tr><?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <a href="<?= h(url('dashboard.php')) ?>" class="btn">Kembali ke Dashboard</a>

</main>
<?php page_end(); ?>
