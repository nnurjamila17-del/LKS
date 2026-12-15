<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Hapus produk
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    unset($_SESSION['keranjang'][$id]);
    header("Location: keranjang.php");
    exit;
}

// Update jumlah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    foreach (($_POST['jumlah'] ?? []) as $id => $jumlah) {
        $id = (int) $id;
        $jumlah = max(1, min(99, (int) $jumlah));

        if (isset($_SESSION['keranjang'][$id])) {
            $_SESSION['keranjang'][$id] = $jumlah;
        }
    }

    header("Location: keranjang.php");
    exit;
}

$total = 0;
$items = [];

foreach ($_SESSION['keranjang'] as $id => $jumlah) {
    $id = (int) $id;

    $stmt = $conn->prepare(
        "SELECT id, name, price FROM products
         WHERE id = ? AND is_available = 1"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $produk = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($produk) {
        $produk['quantity'] = (int)$jumlah;
        $produk['subtotal'] = $produk['price'] * $jumlah;
        $total += $produk['subtotal'];
        $items[] = $produk;
    } else {
        unset($_SESSION['keranjang'][$id]);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang | Kala Rasa</title>

    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0
    }

    body {
        font-family: Arial, sans-serif;
        background: #f7f2eb;
        color: #39291f;
    }

    header {
        background: #39291f;
        color: white;
        padding: 25px 8%;
    }

    header h1 {
        letter-spacing: 3px
    }

    header p {
        color: #e4cdb7;
        margin-top: 6px
    }

    .container {
        max-width: 1050px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .back {
        display: inline-block;
        margin-bottom: 22px;
        color: #805333;
        text-decoration: none;
        font-weight: bold;
    }

    h2 {
        margin-bottom: 20px
    }

    .cart-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 5px 25px rgba(0, 0, 0, .06);
    }

    table {
        width: 100%;
        border-collapse: collapse
    }

    th,
    td {
        padding: 16px 10px;
        border-bottom: 1px solid #eee3d8;
        text-align: left;
    }

    th {
        color: #805333;
        background: #faf6f1
    }

    input[type=number] {
        width: 65px;
        padding: 9px;
        border: 1px solid #d8c5b3;
        border-radius: 7px;
    }

    .delete {
        color: #b33b30;
        text-decoration: none;
        font-weight: bold;
    }

    .bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        margin-top: 25px;
    }

    .total {
        font-size: 23px;
        font-weight: bold;
    }

    .actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    button,
    .checkout {
        border: 0;
        padding: 13px 20px;
        border-radius: 9px;
        font-weight: bold;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
    }

    .update {
        background: #eadbca;
        color: #39291f;
    }

    .checkout {
        background: #805333;
        color: white;
    }

    .checkout:hover {
        background: #39291f
    }

    .empty {
        text-align: center;
        padding: 55px 15px;
    }

    .empty p {
        margin: 15px 0 25px;
        color: #806b5b
    }

    @media(max-width:650px) {
        .cart-card {
            padding: 12px;
            overflow-x: auto
        }

        table {
            min-width: 570px
        }

        .bottom {
            align-items: flex-start
        }
    }
    </style>
</head>

<body>

    <header>
        <h1>KALA RASA</h1>
        <p>Coffee & Bistro</p>
    </header>

    <main class="container">

        <a href="menu.php" class="back">← Kembali ke Menu</a>

        <h2>Keranjang Pesanan</h2>

        <div class="cart-card">

            <?php if (count($items) > 0): ?>

            <form method="POST">
                <table>
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                            <td>Rp <?= number_format($item['price'],0,',','.') ?></td>
                            <td>
                                <input type="number" name="jumlah[<?= $item['id'] ?>]" value="<?= $item['quantity'] ?>"
                                    min="1" max="99">
                            </td>
                            <td>Rp <?= number_format($item['subtotal'],0,',','.') ?></td>
                            <td>
                                <a class="delete" href="keranjang.php?hapus=<?= $item['id'] ?>"
                                    onclick="return confirm('Hapus menu ini?')">
                                    Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="bottom">
                    <div class="total">
                        Total: Rp <?= number_format($total,0,',','.') ?>
                    </div>

                    <div class="actions">
                        <button type="submit" name="update" class="update">
                            Perbarui
                        </button>

                        <a href="checkout.php" class="checkout">
                            LANJUT CHECKOUT →
                        </a>
                    </div>
                </div>
            </form>

            <?php else: ?>

            <div class="empty">
                <h2>Keranjang Masih Kosong</h2>
                <p>Yuk, pilih minuman dan makanan favoritmu!</p>
                <a href="menu.php" class="checkout">PILIH MENU</a>
            </div>

            <?php endif; ?>

        </div>
    </main>

</body>

</html>