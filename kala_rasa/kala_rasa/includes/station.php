<?php
// Papan kerja untuk satu stasiun ('barista' atau 'kitchen').
// Dipakai oleh barista/index.php dan kitchen/index.php.

function render_station(mysqli $conn, string $station, string $judul, string $deskripsi, string $selfPath): void
{
    $user = require_role([$station === 'barista' ? 'barista' : 'kitchen', 'owner']);

    // ---------- Aksi: ubah status item ----------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $aksi    = $_POST['action'] ?? '';
        $orderId = (int)($_POST['order_id'] ?? 0);
        $itemId  = (int)($_POST['item_id'] ?? 0);

        // Hanya pesanan yang sudah dibayar dan masih aktif boleh dikerjakan
        $syarat = "order_id IN (SELECT id FROM orders WHERE payment_status = 'paid' AND order_status IN ('pending','processing','ready'))";

        if ($aksi === 'start' && $itemId > 0) {
            db_exec($conn, "UPDATE order_items SET item_status = 'preparing'
                            WHERE id = ? AND station = ? AND item_status = 'pending' AND $syarat", 'is', [$itemId, $station]);
        } elseif ($aksi === 'ready' && $itemId > 0) {
            db_exec($conn, "UPDATE order_items SET item_status = 'ready'
                            WHERE id = ? AND station = ? AND item_status IN ('pending','preparing') AND $syarat", 'is', [$itemId, $station]);
        } elseif ($aksi === 'ready_all' && $orderId > 0) {
            db_exec($conn, "UPDATE order_items SET item_status = 'ready'
                            WHERE order_id = ? AND station = ? AND item_status IN ('pending','preparing') AND $syarat", 'is', [$orderId, $station]);
        }

        if ($orderId > 0) {
            recalc_order_status($conn, $orderId);
        } elseif ($itemId > 0) {
            $row = db_one($conn, "SELECT order_id FROM order_items WHERE id = ?", 'i', [$itemId]);
            if ($row) recalc_order_status($conn, (int)$row['order_id']);
        }
        redirect($selfPath);
    }

    // ---------- Antrian: item stasiun ini yang belum siap, pesanan sudah dibayar ----------
    $rows = db_all($conn, "
        SELECT oi.id AS item_id, oi.order_id, oi.product_name, oi.qty, oi.note, oi.item_status,
               o.order_code, o.customer_name, o.order_type, o.table_number, o.created_at, o.paid_at
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE oi.station = ?
          AND oi.item_status IN ('pending','preparing')
          AND o.payment_status = 'paid'
          AND o.order_status IN ('pending','processing')
        ORDER BY o.paid_at ASC, oi.id ASC
    ", 's', [$station]);

    $pesanan = [];
    foreach ($rows as $r) {
        $pesanan[(int)$r['order_id']]['info'] = $r;
        $pesanan[(int)$r['order_id']]['items'][] = $r;
    }

    // Ringkasan: item selesai hari ini oleh stasiun ini
    $selesaiHariIni = (int)db_one($conn, "
        SELECT COUNT(*) AS n FROM order_items oi JOIN orders o ON o.id = oi.order_id
        WHERE oi.station = ? AND oi.item_status = 'ready' AND DATE(o.paid_at) = CURDATE() AND o.order_status != 'cancelled'
    ", 's', [$station])['n'];

    page_start($judul, ['refresh' => 10]);
    ?>
<main class="container">

    <div class="page-title">
        <h1><?= h($judul) ?></h1>
        <p><?= h($deskripsi) ?> Halaman diperbarui otomatis setiap 10 detik.</p>
    </div>

    <div class="stat-grid section">
        <div class="stat-card"><h3>Pesanan Antre</h3><div class="stat-number"><?= count($pesanan) ?></div></div>
        <div class="stat-card"><h3>Item Selesai Hari Ini</h3><div class="stat-number"><?= $selesaiHariIni ?></div></div>
    </div>

    <?php if (!$pesanan): ?>
    <div class="empty">Tidak ada antrian. Pesanan muncul di sini setelah kasir menerima pembayaran.</div>
    <?php endif; ?>

    <div class="order-grid">
        <?php foreach ($pesanan as $oid => $data): $info = $data['info']; ?>
        <div class="station-card">
            <div class="order-head">
                <div>
                    <div class="order-code"><?= h($info['order_code']) ?></div>
                    <div class="meta"><?= h($info['customer_name']) ?> ·
                        <?= $info['order_type'] === 'dine_in' ? 'Meja ' . h($info['table_number']) : 'Dibawa pulang' ?></div>
                    <div class="meta">Dibayar <?= h(date('H:i', strtotime($info['paid_at']))) ?></div>
                </div>
            </div>

            <?php foreach ($data['items'] as $it): ?>
            <div class="item-row">
                <div>
                    <div class="item-name"><?= (int)$it['qty'] ?>× <?= h($it['product_name']) ?></div>
                    <?php if ($it['note']): ?><div class="note">Catatan: <?= h($it['note']) ?></div><?php endif; ?>
                    <span class="badge badge-<?= $it['item_status'] === 'preparing' ? 'info' : 'muted' ?>"><?= h(item_status_label($it['item_status'])) ?></span>
                </div>
                <form method="POST" class="card-actions" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int)$oid ?>">
                    <input type="hidden" name="item_id" value="<?= (int)$it['item_id'] ?>">
                    <?php if ($it['item_status'] === 'pending'): ?>
                    <button class="btn btn-light btn-sm" name="action" value="start" type="submit">Mulai</button>
                    <?php endif; ?>
                    <button class="btn btn-ok btn-sm" name="action" value="ready" type="submit">Siap</button>
                </form>
            </div>
            <?php endforeach; ?>

            <?php if (count($data['items']) > 1): ?>
            <form method="POST" style="margin-top:10px">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int)$oid ?>">
                <button class="btn btn-sm" name="action" value="ready_all" type="submit">Semua Siap</button>
            </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

</main>
<?php
    page_end();
}
