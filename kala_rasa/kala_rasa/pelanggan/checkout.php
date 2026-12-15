<?php
// Membuat pesanan dari keranjang. Harga SELALU diambil ulang dari database.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = require_role(['customer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pelanggan/keranjang.php');
}
csrf_verify();

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('error', 'Keranjang masih kosong.');
    redirect('pelanggan/menu.php');
}

$tipe  = ($_POST['order_type'] ?? '') === 'takeaway' ? 'takeaway' : 'dine_in';
$meja  = trim($_POST['table_number'] ?? '');
$promoId = (int)($_POST['promo_id'] ?? 0);

if ($tipe === 'dine_in' && $meja === '') {
    flash('error', 'Isi nomor meja untuk pesanan makan di tempat.');
    redirect('pelanggan/keranjang.php');
}
if ($tipe === 'takeaway') {
    $meja = '';
}

// Ambil menu dari database
$ids = array_map('intval', array_keys($cart));
$in  = implode(',', array_fill(0, count($ids), '?'));
$rows = db_all($conn, "SELECT id, name, price, station, is_available FROM products WHERE id IN ($in)", str_repeat('i', count($ids)), $ids);
$byId = [];
foreach ($rows as $r) $byId[(int)$r['id']] = $r;

$items = [];
$subtotal = 0;
foreach ($cart as $id => $line) {
    $id = (int)$id;
    if (!isset($byId[$id]) || (int)$byId[$id]['is_available'] !== 1) {
        flash('error', 'Ada menu yang sudah tidak tersedia. Periksa keranjang kamu.');
        redirect('pelanggan/keranjang.php');
    }
    $qty = max(1, min(20, (int)$line['qty']));
    $price = (int)$byId[$id]['price'];
    $items[] = [
        'product_id' => $id, 'name' => $byId[$id]['name'], 'price' => $price, 'qty' => $qty,
        'subtotal' => $price * $qty, 'station' => $byId[$id]['station'],
        'note' => mb_substr(trim((string)($line['note'] ?? '')), 0, 150),
    ];
    $subtotal += $price * $qty;
}

$conn->begin_transaction();
try {
    // Validasi & pakai kode promo
    $diskon = 0;
    $promo  = null;
    if ($promoId > 0) {
        $promo = db_one(
            $conn,
            "SELECT id, discount_percent FROM promo_codes
             WHERE id = ? AND user_id = ? AND is_used = 0 AND expires_at > NOW() FOR UPDATE",
            'ii',
            [$promoId, $user['id']]
        );
        if ($promo === null) {
            throw new RuntimeException('Kode promo tidak valid atau sudah dipakai.');
        }
        $diskon = (int)floor($subtotal * (int)$promo['discount_percent'] / 100);
    }
    $total = $subtotal - $diskon;

    // Buat pesanan (kode unik; ulangi bila kebetulan bentrok)
    $orderId = 0;
    for ($i = 0; $i < 5 && $orderId === 0; $i++) {
        $kode = 'KR' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        try {
            db_exec(
                $conn,
                "INSERT INTO orders (order_code, user_id, customer_name, order_type, table_number,
                                     subtotal, discount, promo_code_id, total_price)
                 VALUES (?, ?, ?, ?, NULLIF(?, ''), ?, ?, ?, ?)",
                'sisssiiii',
                [$kode, $user['id'], $user['name'], $tipe, $meja, $subtotal, $diskon,
                 $promo ? (int)$promo['id'] : null, $total]
            );
            $orderId = (int)$conn->insert_id;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) throw $e;
        }
    }
    if ($orderId === 0) {
        throw new RuntimeException('Gagal membuat kode pesanan.');
    }

    foreach ($items as $it) {
        db_exec(
            $conn,
            "INSERT INTO order_items (order_id, product_id, product_name, price, qty, subtotal, station, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''))",
            'iisiiiss',
            [$orderId, $it['product_id'], $it['name'], $it['price'], $it['qty'], $it['subtotal'], $it['station'], $it['note']]
        );
    }

    if ($promo !== null) {
        $n = db_exec($conn, "UPDATE promo_codes SET is_used = 1, used_order_id = ? WHERE id = ? AND is_used = 0", 'ii', [$orderId, (int)$promo['id']]);
        if ($n !== 1) {
            throw new RuntimeException('Kode promo gagal dipakai.');
        }
    }

    $conn->commit();
} catch (RuntimeException $e) {
    $conn->rollback();
    flash('error', $e->getMessage());
    redirect('pelanggan/keranjang.php');
} catch (Throwable $e) {
    $conn->rollback();
    flash('error', 'Pesanan gagal dibuat. Silakan coba lagi.');
    redirect('pelanggan/keranjang.php');
}

$_SESSION['cart'] = [];
flash('success', 'Pesanan ' . $kode . ' dibuat. Silakan bayar di kasir.');
redirect('pelanggan/pesanan.php?id=' . $orderId);
