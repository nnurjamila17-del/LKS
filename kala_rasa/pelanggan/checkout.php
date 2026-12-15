<?php
session_start();
require_once "../config/database.php";

$pesanan_sukses = null;
$pesan_error = "";

// Tampilkan konfirmasi jika pesanan sudah berhasil dibuat
if (
    isset($_GET['sukses']) &&
    isset($_SESSION['pesanan_terakhir'])
) {
    $nomor = $_SESSION['pesanan_terakhir'];

    $stmt = $conn->prepare(
        "SELECT order_number, customer_name, total_price,
                order_type, table_number
         FROM orders
         WHERE order_number = ?"
    );

    $stmt->bind_param("s", $nomor);
    $stmt->execute();

    $pesanan_sukses = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Jika bukan halaman sukses dan keranjang kosong
if (!$pesanan_sukses && empty($_SESSION['keranjang'])) {
    header("Location: menu.php");
    exit;
}

// Proses checkout
if (!$pesanan_sukses && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['customer_name'] ?? '');
    $jenis = $_POST['order_type'] ?? '';
    $meja = trim($_POST['table_number'] ?? '');
    $catatan = trim($_POST['notes'] ?? '');

    if ($nama === '') {
        $pesan_error = "Nama pelanggan wajib diisi.";
    } elseif (!in_array($jenis, ['dine_in', 'take_away'], true)) {
        $pesan_error = "Jenis pesanan tidak valid.";
    } elseif ($jenis === 'dine_in' && $meja === '') {
        $pesan_error = "Nomor meja wajib diisi.";
    } else {

        $conn->begin_transaction();

        try {
            $items = [];
            $total = 0;

            foreach ($_SESSION['keranjang'] as $id => $jumlah) {
                $id = (int) $id;
                $jumlah = max(1, (int) $jumlah);

                $stmt = $conn->prepare(
                    "SELECT id, price
                     FROM products
                     WHERE id = ? AND is_available = 1"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $produk = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$produk) {
                    throw new Exception(
                        "Ada menu yang sudah tidak tersedia."
                    );
                }

                $subtotal = (float) $produk['price'] * $jumlah;
                $total += $subtotal;

                $items[] = [
                    'id' => $id,
                    'quantity' => $jumlah,
                    'price' => (float) $produk['price'],
                    'subtotal' => $subtotal
                ];
            }

            $order_number = 'KR-' . date('YmdHis') . '-' .
                            random_int(100, 999);

            $stmt = $conn->prepare(
                "INSERT INTO orders
                (order_number, customer_name, order_type,
                 table_number, total_price, notes)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssds",
                $order_number,
                $nama,
                $jenis,
                $meja,
                $total,
                $catatan
            );

            $stmt->execute();
            $order_id = $conn->insert_id;
            $stmt->close();

            $stmt_item = $conn->prepare(
                "INSERT INTO order_items
                (order_id, product_id, quantity,
                 unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($items as $item) {
                $stmt_item->bind_param(
                    "iiidd",
                    $order_id,
                    $item['id'],
                    $item['quantity'],
                    $item['price'],
                    $item['subtotal']
                );

                $stmt_item->execute();
            }

            $stmt_item->close();

            $conn->commit();

            $_SESSION['keranjang'] = [];
            $_SESSION['pesanan_terakhir'] = $order_number;

            header("Location: checkout.php?sukses=1");
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $pesan_error = $e->getMessage();
        }
    }
}

// Ambil isi keranjang untuk ditampilkan
$items_checkout = [];
$total_checkout = 0;

if (!$pesanan_sukses) {
    foreach ($_SESSION['keranjang'] as $id => $jumlah) {
        $id = (int) $id;

        $stmt = $conn->prepare(
            "SELECT id, name, price
             FROM products
             WHERE id = ? AND is_available = 1"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $produk = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($produk) {
            $produk['quantity'] = (int) $jumlah;
            $produk['subtotal'] =
                (float) $produk['price'] * (int) $jumlah;

            $total_checkout += $produk['subtotal'];
            $items_checkout[] = $produk;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Kala Rasa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <?php if ($pesanan_sukses): ?>

    <h1>Pesanan Berhasil Dibuat!</h1>

    <p>Terima kasih sudah memesan di Kala Rasa.</p>

    <h2>Konfirmasi Pesanan</h2>

    <p>Nomor Pesanan:</p>
    <h2>
        <?= htmlspecialchars($pesanan_sukses['order_number']) ?>
    </h2>

    <p>
        Nama:
        <?= htmlspecialchars($pesanan_sukses['customer_name']) ?>
    </p>

    <p>
        Jenis Pesanan:
        <?= $pesanan_sukses['order_type'] === 'dine_in'
            ? 'Makan di Tempat'
            : 'Dibawa Pulang' ?>
    </p>

    <?php if ($pesanan_sukses['order_type'] === 'dine_in'): ?>
    <p>
        Nomor Meja:
        <?= htmlspecialchars($pesanan_sukses['table_number']) ?>
    </p>
    <?php endif; ?>

    <h2>
        Total Pembayaran:
        Rp <?= number_format(
            (float)$pesanan_sukses['total_price'], 0, ',', '.'
        ) ?>
    </h2>

    <p>Status Pesanan: Menunggu (Queued)</p>

    <a href="menu.php">Kembali ke Menu</a>

    <?php else: ?>

    <h1>Checkout Pesanan</h1>

    <a href="keranjang.php">Kembali ke Keranjang</a>

    <?php if ($pesan_error): ?>
    <p style="color:red;">
        <?= htmlspecialchars($pesan_error) ?>
    </p>
    <?php endif; ?>

    <?php if (count($items_checkout) > 0): ?>

    <h2>Ringkasan Pesanan</h2>

    <?php foreach ($items_checkout as $item): ?>
    <p>
        <?= htmlspecialchars($item['name']) ?>
        x <?= $item['quantity'] ?>
        = Rp <?= number_format(
                    $item['subtotal'], 0, ',', '.'
                ) ?>
    </p>
    <?php endforeach; ?>

    <h3>
        Total:
        Rp <?= number_format($total_checkout, 0, ',', '.') ?>
    </h3>

    <hr>

    <form method="POST">

        <label>Nama Pelanggan</label><br>
        <input type="text" name="customer_name" required>
        <br><br>

        <label>Jenis Pesanan</label><br>
        <select name="order_type" required>
            <option value="dine_in">Makan di Tempat</option>
            <option value="take_away">Dibawa Pulang</option>
        </select>
        <br><br>

        <label>Nomor Meja</label><br>
        <input type="text" name="table_number">
        <br><br>

        <label>Catatan Pesanan</label><br>
        <textarea name="notes"></textarea>
        <br><br>

        <button type="submit">Buat Pesanan</button>

    </form>

    <?php else: ?>

    <p>Keranjang kosong atau menu sudah tidak tersedia.</p>
    <a href="menu.php">Pilih Menu</a>

    <?php endif; ?>

    <?php endif; ?>

</body>

</html>