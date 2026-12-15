<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/orders.php';

$user = require_role(['cashier', 'owner']);

$tampilan = [
    'bayar'   => ['Menunggu Bayar', "payment_status = 'unpaid' AND order_status = 'pending'"],
    'proses'  => ['Sedang Dibuat',  "payment_status = 'paid' AND order_status IN ('pending','processing')"],
    'siap'    => ['Siap Diserahkan', "order_status = 'ready'"],
    'selesai' => ['Selesai Hari Ini', "order_status = 'completed' AND DATE(completed_at) = CURDATE()"],
];
$view = $_GET['view'] ?? 'bayar';
if (!isset($tampilan[$view])) $view = 'bayar';

// ---------- Aksi kasir ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['order_id'] ?? 0);
    $aksi = $_POST['action'] ?? '';

    if ($aksi === 'pay') {
        $metode = $_POST['method'] ?? '';
        if (!in_array($metode, ['cash', 'qris', 'transfer'], true)) {
            flash('error', 'Pilih metode pembayaran.');
        } else {
            $n = db_exec(
                $conn,
                "UPDATE orders SET payment_status = 'paid', payment_method = ?, paid_at = NOW(), cashier_id = ?
                 WHERE id = ? AND payment_status = 'unpaid' AND order_status = 'pending'",
                'sii',
                [$metode, $user['id'], $id]
            );
            flash($n === 1 ? 'success' : 'error', $n === 1 ? 'Pembayaran dicatat. Pesanan diteruskan ke barista/kitchen.' : 'Pesanan tidak bisa dibayar (sudah dibayar atau dibatalkan).');
        }
        redirect('kasir/index.php?view=proses');
    }

    if ($aksi === 'cancel') {
        flash(cancel_order($conn, $id) ? 'success' : 'error', cancel_order_message($conn, $id));
        redirect('kasir/index.php?view=' . $view);
    }

    if ($aksi === 'complete') {
        $n = db_exec(
            $conn,
            "UPDATE orders SET order_status = 'completed', completed_at = NOW() WHERE id = ? AND order_status = 'ready'",
            'i',
            [$id]
        );
        flash($n === 1 ? 'success' : 'error', $n === 1 ? 'Pesanan diserahkan ke pelanggan.' : 'Pesanan belum siap.');
        redirect('kasir/index.php?view=siap');
    }
    redirect('kasir/index.php?view=' . $view);
}

/** Pesan hasil pembatalan (dipanggil setelah cancel_order dijalankan). */
function cancel_order_message(mysqli $conn, int $id): string
{
    $o = db_one($conn, "SELECT order_status, payment_status FROM orders WHERE id = ?", 'i', [$id]);
    if ($o && $o['order_status'] === 'cancelled') {
        return $o['payment_status'] === 'paid'
            ? 'Pesanan dibatalkan. Ingat untuk mengembalikan uang pelanggan.'
            : 'Pesanan dibatalkan.';
    }
    return 'Pesanan tidak bisa dibatalkan.';
}

// Jumlah di tiap tab
$hitung = [];
foreach ($tampilan as $k => [, $where]) {
    $hitung[$k] = (int)db_one($conn, "SELECT COUNT(*) AS n FROM orders WHERE $where")['n'];
}

$orders = db_all($conn, "SELECT * FROM orders WHERE " . $tampilan[$view][1] . " ORDER BY created_at " . ($view === 'selesai' ? 'DESC' : 'ASC') . " LIMIT 60");
$items = load_items_for_orders($conn, array_column($orders, 'id'));

page_start('Dashboard Kasir', ['refresh' => $view === 'selesai' ? 0 : 20]);
?>
<main class="container">

    <div class="page-title">
        <h1>Dashboard Kasir</h1>
        <p>Terima pembayaran, lalu serahkan pesanan yang sudah siap. Halaman diperbarui otomatis.</p>
    </div>

    <div class="tabs">
        <?php foreach ($tampilan as $k => [$nama]): ?>
        <a class="tab <?= $view === $k ? 'active' : '' ?>" href="?view=<?= h($k) ?>"><?= h($nama) ?><span class="count"><?= $hitung[$k] ?></span></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$orders): ?>
    <div class="empty">Tidak ada pesanan pada tampilan ini.</div>
    <?php endif; ?>

    <div class="order-grid">
        <?php foreach ($orders as $o): ?>
        <div class="order-card <?= $o['payment_status'] === 'unpaid' ? 'is-unpaid' : '' ?> <?= $o['order_status'] === 'ready' ? 'is-ready' : '' ?>">
            <div class="order-head">
                <div>
                    <div class="order-code"><?= h($o['order_code']) ?></div>
                    <div class="meta"><?= h($o['customer_name']) ?> · <?= h(date('H:i', strtotime($o['created_at']))) ?></div>
                    <div class="meta"><?= $o['order_type'] === 'dine_in' ? 'Meja ' . h($o['table_number']) : 'Dibawa pulang' ?></div>
                </div>
                <span class="badge badge-<?= h(order_display_status($o)[1]) ?>"><?= h(order_status_label($o['order_status'])) ?></span>
            </div>

            <?php render_items_list($items[(int)$o['id']] ?? []); ?>

            <?php if ((int)$o['discount'] > 0): ?>
            <div class="summary-line meta"><span>Diskon promo</span><span>− <?= h(rupiah($o['discount'])) ?></span></div>
            <?php endif; ?>
            <div class="summary-line total"><span>Total</span><span><?= h(rupiah($o['total_price'])) ?></span></div>
            <?php if ($o['payment_method']): ?><div class="meta">Dibayar via <?= h(payment_method_label($o['payment_method'])) ?></div><?php endif; ?>

            <div class="card-actions">
                <?php if ($view === 'bayar'): ?>
                <form method="POST" class="card-actions" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                    <input type="hidden" name="action" value="pay">
                    <select name="method">
                        <option value="cash">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                    </select>
                    <button class="btn btn-ok btn-sm" type="submit">Terima Pembayaran</button>
                </form>
                <?php elseif ($view === 'siap'): ?>
                <form method="POST" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                    <input type="hidden" name="action" value="complete">
                    <button class="btn btn-ok btn-sm" type="submit">Serahkan ke Pelanggan</button>
                </form>
                <?php endif; ?>

                <?php if (in_array($view, ['bayar', 'proses'], true)): ?>
                <form method="POST" style="margin:0" onsubmit="return confirm('Batalkan pesanan ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="btn btn-danger btn-sm" type="submit">Batalkan</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</main>
<?php page_end(); ?>
