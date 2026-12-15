<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['owner']);

// Statistik menu
$total_menu     = (int)db_one($conn, "SELECT COUNT(*) AS t FROM products")['t'];
$total_tersedia = (int)db_one($conn, "SELECT COUNT(*) AS t FROM products WHERE is_available = 1")['t'];
$total_habis    = (int)db_one($conn, "SELECT COUNT(*) AS t FROM products WHERE is_available = 0")['t'];
$total_kategori = (int)db_one($conn, "SELECT COUNT(*) AS t FROM categories")['t'];

// Statistik operasional hari ini
$hariIni = db_one($conn, "
    SELECT COALESCE(SUM(CASE WHEN payment_status='paid' AND order_status!='cancelled' THEN total_price END),0) AS pendapatan,
           COUNT(CASE WHEN order_status!='cancelled' THEN 1 END) AS transaksi
    FROM orders WHERE DATE(created_at) = CURDATE()
");
$antrian = db_one($conn, "
    SELECT SUM(payment_status='unpaid' AND order_status='pending') AS belum_bayar,
           SUM(payment_status='paid' AND order_status IN ('pending','processing')) AS diproses,
           SUM(order_status='ready') AS siap
    FROM orders
");

page_start('Dashboard Owner');
?>
<main class="container">

    <section class="page-title">
        <h2>Dashboard Owner</h2>
        <p>Selamat datang, <strong><?= h($user['username']) ?></strong>! Kelola seluruh operasional Kala Rasa dari sini.</p>
    </section>

    <section class="section">
        <h2>Hari Ini</h2>
        <div class="stat-grid">
            <div class="stat-card"><h3>Pendapatan Hari Ini</h3><div class="stat-number"><?= h(rupiah($hariIni['pendapatan'])) ?></div></div>
            <div class="stat-card"><h3>Transaksi Hari Ini</h3><div class="stat-number"><?= (int)$hariIni['transaksi'] ?></div></div>
            <div class="stat-card"><h3>Menunggu Pembayaran</h3><div class="stat-number"><?= (int)$antrian['belum_bayar'] ?></div></div>
            <div class="stat-card"><h3>Sedang Diproses</h3><div class="stat-number"><?= (int)$antrian['diproses'] ?></div></div>
            <div class="stat-card"><h3>Siap Diambil</h3><div class="stat-number"><?= (int)$antrian['siap'] ?></div></div>
        </div>
    </section>

    <section class="section">
        <h2>Ringkasan Menu</h2>
        <div class="stat-grid">
            <div class="stat-card"><h3>Seluruh Menu</h3><div class="stat-number"><?= $total_menu ?></div></div>
            <div class="stat-card"><h3>Menu Tersedia</h3><div class="stat-number"><?= $total_tersedia ?></div></div>
            <div class="stat-card"><h3>Menu Habis</h3><div class="stat-number"><?= $total_habis ?></div></div>
            <div class="stat-card"><h3>Total Kategori</h3><div class="stat-number"><?= $total_kategori ?></div></div>
        </div>
    </section>

    <section class="section">
        <h2>Pengelolaan Menu</h2>
        <p>Kelola daftar produk dan ketersediaan menu.</p>
        <div class="dashboard-links">
            <a href="<?= h(url('admin/kelola_menu.php')) ?>" class="dashboard-link">Kelola Menu</a>
            <a href="<?= h(url('admin/tambah_menu.php')) ?>" class="dashboard-link">Tambah Menu</a>
            <a href="<?= h(url('admin/status_menu.php')) ?>" class="dashboard-link">Status Ketersediaan Menu</a>
        </div>
    </section>

    <section class="section">
        <h2>Operasional Kedai</h2>
        <p>Akses halaman operasional setiap bagian.</p>
        <div class="dashboard-links">
            <a href="<?= h(url('kasir/index.php')) ?>" class="dashboard-link">Dashboard Kasir<small>Pembayaran &amp; serah pesanan</small></a>
            <a href="<?= h(url('barista/index.php')) ?>" class="dashboard-link">Dashboard Barista<small>Antrian minuman</small></a>
            <a href="<?= h(url('kitchen/index.php')) ?>" class="dashboard-link">Dashboard Kitchen<small>Antrian makanan</small></a>
        </div>
    </section>

    <section class="section">
        <h2>Laporan</h2>
        <p>Lihat ringkasan pendapatan dan transaksi kedai.</p>
        <div class="dashboard-links">
            <a href="<?= h(url('laporan.php')) ?>" class="dashboard-link">Laporan Penjualan</a>
        </div>
    </section>

</main>
<?php page_end(); ?>
