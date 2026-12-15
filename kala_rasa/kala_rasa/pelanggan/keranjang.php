<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['customer']);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ---------- Aksi keranjang (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $pid = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add') {
        $p = db_one($conn, "SELECT id, name, is_available FROM products WHERE id = ?", 'i', [$pid]);
        if ($p === null || (int)$p['is_available'] !== 1) {
            flash('error', 'Menu tidak tersedia.');
        } else {
            $now = (int)($_SESSION['cart'][$pid]['qty'] ?? 0);
            $_SESSION['cart'][$pid] = [
                'qty'  => min(20, $now + 1),
                'note' => $_SESSION['cart'][$pid]['note'] ?? '',
            ];
            flash('success', $p['name'] . ' ditambahkan ke keranjang.');
        }
        // kembali ke halaman menu (hanya path internal yang diizinkan)
        $back = (string)($_POST['back'] ?? '');
        if ($back !== '' && $back[0] === '/' && !str_starts_with($back, '//')) {
            header('Location: ' . $back);
            exit;
        }
        redirect('pelanggan/menu.php');
    }

    if ($action === 'update') {
        foreach ((array)($_POST['qty'] ?? []) as $id => $qty) {
            $id = (int)$id;
            if (!isset($_SESSION['cart'][$id])) continue;
            $qty = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id]['qty'] = min(20, $qty);
            }
        }
        foreach ((array)($_POST['note'] ?? []) as $id => $note) {
            $id = (int)$id;
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['note'] = mb_substr(trim((string)$note), 0, 150);
            }
        }
        flash('success', 'Keranjang diperbarui.');
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$pid]);
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    }
    redirect('pelanggan/keranjang.php');
}

// ---------- Tampilkan keranjang ----------
$baris = [];
$subtotal = 0;
if ($_SESSION['cart']) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all($conn, "SELECT id, name, price, is_available FROM products WHERE id IN ($in)", str_repeat('i', count($ids)), $ids);
    $byId = [];
    foreach ($rows as $r) $byId[(int)$r['id']] = $r;

    foreach ($_SESSION['cart'] as $id => $line) {
        $id = (int)$id;
        if (!isset($byId[$id]) || (int)$byId[$id]['is_available'] !== 1) {
            unset($_SESSION['cart'][$id]);
            flash('warn', 'Satu menu dihapus dari keranjang karena sudah tidak tersedia.');
            continue;
        }
        $total = (int)$byId[$id]['price'] * (int)$line['qty'];
        $subtotal += $total;
        $baris[] = ['id' => $id, 'name' => $byId[$id]['name'], 'price' => (int)$byId[$id]['price'],
                    'qty' => (int)$line['qty'], 'note' => $line['note'] ?? '', 'total' => $total];
    }
}

$promos = db_all($conn, "
    SELECT id, code, discount_percent, expires_at FROM promo_codes
    WHERE user_id = ? AND is_used = 0 AND expires_at > NOW()
    ORDER BY discount_percent DESC, expires_at
", 'i', [$user['id']]);

page_start('Keranjang');
?>
<main class="container">

    <div class="page-title">
        <h1>Keranjang</h1>
        <p>Periksa pesananmu, lalu lanjutkan ke pembayaran di kasir.</p>
    </div>

    <?php if (!$baris): ?>
    <div class="empty">
        <p>Keranjangmu masih kosong.</p>
        <a class="btn" href="<?= h(url('pelanggan/menu.php')) ?>">Lihat Menu</a>
    </div>
    <?php else: ?>
    <div class="two-col">

        <form method="POST" class="card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <div class="table-wrap" style="box-shadow:none">
                <table>
                    <tr><th>Menu</th><th>Jumlah</th><th>Catatan</th><th class="num">Subtotal</th><th></th></tr>
                    <?php foreach ($baris as $b): ?>
                    <tr>
                        <td><strong><?= h($b['name']) ?></strong><br><span class="meta"><?= h(rupiah($b['price'])) ?></span></td>
                        <td><input class="qty-input" type="number" min="0" max="20" name="qty[<?= $b['id'] ?>]" value="<?= $b['qty'] ?>"></td>
                        <td><input class="note-input" type="text" maxlength="150" name="note[<?= $b['id'] ?>]" value="<?= h($b['note']) ?>" placeholder="mis. less sugar"></td>
                        <td class="num"><?= h(rupiah($b['total'])) ?></td>
                        <td>
                            <button class="btn btn-danger btn-sm" type="submit" form="rm-<?= $b['id'] ?>">Hapus</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <div class="card-actions">
                <button class="btn btn-light" type="submit">Perbarui Keranjang</button>
                <a class="btn btn-light" href="<?= h(url('pelanggan/menu.php')) ?>">+ Tambah Menu</a>
            </div>
        </form>

        <?php foreach ($baris as $b): ?>
        <form id="rm-<?= $b['id'] ?>" method="POST" style="display:none">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="product_id" value="<?= $b['id'] ?>">
        </form>
        <?php endforeach; ?>

        <form method="POST" action="<?= h(url('pelanggan/checkout.php')) ?>" class="card">
            <?= csrf_field() ?>
            <h2>Checkout</h2>

            <label>Jenis Pesanan</label>
            <select name="order_type" id="order_type">
                <option value="dine_in">Makan di tempat</option>
                <option value="takeaway">Dibawa pulang</option>
            </select>

            <div id="table_wrap">
                <label>Nomor Meja</label>
                <input type="text" name="table_number" maxlength="10" placeholder="mis. 5">
            </div>

            <label>Kode Promo</label>
            <select name="promo_id">
                <option value="0">Tanpa promo</option>
                <?php foreach ($promos as $pr): ?>
                <option value="<?= (int)$pr['id'] ?>"><?= h($pr['code']) ?> — diskon <?= (int)$pr['discount_percent'] ?>%
                    (s.d. <?= h(date('d M', strtotime($pr['expires_at']))) ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php if (!$promos): ?>
            <p class="meta">Belum punya kode? <a href="<?= h(url('game.php')) ?>">Main game</a> untuk dapat diskon.</p>
            <?php endif; ?>

            <div class="summary-line"><span>Subtotal</span><span><?= h(rupiah($subtotal)) ?></span></div>
            <div class="summary-line meta"><span>Diskon dihitung saat pesanan dibuat</span></div>

            <button class="btn btn-brown" type="submit" style="width:100%;margin-top:12px">Buat Pesanan</button>
            <p class="meta" style="margin-top:10px">Pembayaran dilakukan di kasir (tunai / QRIS / transfer).</p>
        </form>

    </div>

    <script>
    const tipe = document.getElementById('order_type');
    const wrap = document.getElementById('table_wrap');
    function atur() { wrap.style.display = tipe.value === 'dine_in' ? 'block' : 'none'; }
    tipe.addEventListener('change', atur);
    atur();
    </script>
    <?php endif; ?>

</main>
<?php page_end(); ?>
