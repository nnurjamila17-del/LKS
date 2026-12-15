<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/orders.php';

$user = require_role(['customer']);

// Batalkan pesanan (hanya yang belum dibayar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['order_id'] ?? 0);
    $o = db_one($conn, "SELECT id, payment_status, order_status FROM orders WHERE id = ? AND user_id = ?", 'ii', [$id, $user['id']]);
    if ($o && $o['payment_status'] === 'unpaid' && $o['order_status'] === 'pending' && cancel_order($conn, $id)) {
        flash('success', 'Pesanan dibatalkan.');
    } else {
        flash('error', 'Pesanan tidak bisa dibatalkan (mungkin sudah dibayar atau diproses).');
    }
    redirect('pelanggan/pesanan.php?id=' . $id);
}

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $order = db_one($conn, "SELECT * FROM orders WHERE id = ? AND user_id = ?", 'ii', [$id, $user['id']]);
    if ($order === null) {
        flash('error', 'Pesanan tidak ditemukan.');
        redirect('pelanggan/pesanan.php');
    }
    $items = load_items_for_orders($conn, [$id])[$id] ?? [];
    [$label, $kelas] = order_display_status($order);
    $aktif = !in_array($order['order_status'], ['completed', 'cancelled'], true);

    // Tahap untuk indikator progres
    $tahap = 1;
    if ($order['payment_status'] === 'paid') $tahap = 2;
    if ($order['order_status'] === 'ready') $tahap = 3;
    if ($order['order_status'] === 'completed') $tahap = 4;

    page_start('Pesanan ' . $order['order_code'], ['refresh' => $aktif ? 15 : 0]);
    ?>
<main class="container">
    <div class="page-title">
        <h1>Pesanan <?= h($order['order_code']) ?></h1>
        <p><?= h(date('d M Y, H:i', strtotime($order['created_at']))) ?> ·
            <?= $order['order_type'] === 'dine_in' ? 'Meja ' . h($order['table_number']) : 'Dibawa pulang' ?></p>
    </div>

    <div class="card">
        <span class="badge badge-<?= h($kelas) ?>"><?= h($label) ?></span>

        <?php if ($order['order_status'] !== 'cancelled'): ?>
        <div class="steps">
            <div class="<?= $tahap >= 1 ? 'on' : '' ?>">1. Dipesan</div>
            <div class="<?= $tahap >= 2 ? 'on' : '' ?>">2. Dibayar &amp; Dibuat</div>
            <div class="<?= $tahap >= 3 ? 'on' : '' ?>">3. Siap Diambil</div>
            <div class="<?= $tahap >= 4 ? 'on' : '' ?>">4. Selesai</div>
        </div>
        <?php endif; ?>

        <ul class="item-list">
            <?php foreach ($items as $it): ?>
            <li>
                <span><?= (int)$it['qty'] ?>× <?= h($it['product_name']) ?>
                    <?php if ($it['note']): ?><em class="note">— <?= h($it['note']) ?></em><?php endif; ?></span>
                <span>
                    <?php if ($order['payment_status'] === 'paid' && $order['order_status'] !== 'cancelled'): ?>
                    <span class="badge badge-<?= $it['item_status'] === 'ready' ? 'ok' : ($it['item_status'] === 'preparing' ? 'info' : 'muted') ?>"><?= h(item_status_label($it['item_status'])) ?></span>
                    <?php endif; ?>
                    <?= h(rupiah($it['subtotal'])) ?>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>

        <div class="summary-line"><span>Subtotal</span><span><?= h(rupiah($order['subtotal'])) ?></span></div>
        <?php if ((int)$order['discount'] > 0): ?>
        <div class="summary-line"><span>Diskon promo</span><span>− <?= h(rupiah($order['discount'])) ?></span></div>
        <?php endif; ?>
        <div class="summary-line total"><span>Total</span><span><?= h(rupiah($order['total_price'])) ?></span></div>

        <?php if ($order['payment_status'] === 'paid'): ?>
        <p class="meta">Dibayar via <?= h(payment_method_label($order['payment_method'])) ?>.</p>
        <?php endif; ?>

        <div class="card-actions">
            <?php if ($order['payment_status'] === 'unpaid' && $order['order_status'] === 'pending'): ?>
            <form method="POST" onsubmit="return confirm('Batalkan pesanan ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Batalkan Pesanan</button>
            </form>
            <?php endif; ?>
            <a class="btn btn-light btn-sm" href="<?= h(url('pelanggan/pesanan.php')) ?>">← Semua Pesanan</a>
        </div>
        <?php if ($aktif): ?><p class="meta" style="margin-top:12px">Halaman ini diperbarui otomatis setiap 15 detik.</p><?php endif; ?>
    </div>
</main>
<?php
    page_end();
    exit;
}

// Daftar pesanan
$orders = db_all($conn, "SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50", 'i', [$user['id']]);
$adaAktif = false;
foreach ($orders as $o) {
    if (!in_array($o['order_status'], ['completed', 'cancelled'], true)) $adaAktif = true;
}

page_start('Pesanan Saya', ['refresh' => $adaAktif ? 20 : 0]);
?>
<main class="container">
    <div class="page-title">
        <h1>Pesanan Saya</h1>
        <p>Pantau status pesananmu di sini.</p>
    </div>

    <?php if (!$orders): ?>
    <div class="empty">
        <p>Belum ada pesanan.</p>
        <a class="btn" href="<?= h(url('pelanggan/menu.php')) ?>">Pesan Sekarang</a>
    </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <tr><th>Kode</th><th>Waktu</th><th>Status</th><th class="num">Total</th><th></th></tr>
            <?php foreach ($orders as $o): [$label, $kelas] = order_display_status($o); ?>
            <tr>
                <td><strong><?= h($o['order_code']) ?></strong></td>
                <td><?= h(date('d M, H:i', strtotime($o['created_at']))) ?></td>
                <td><span class="badge badge-<?= h($kelas) ?>"><?= h($label) ?></span></td>
                <td class="num"><?= h(rupiah($o['total_price'])) ?></td>
                <td><a class="btn btn-light btn-sm" href="?id=<?= (int)$o['id'] ?>">Detail</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>
</main>
<?php page_end(); ?>
