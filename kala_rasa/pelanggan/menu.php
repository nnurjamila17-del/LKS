<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$pesan = "";

// Proses tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $id = (int) $_POST['product_id'];

    $stmt = $conn->prepare(
        "SELECT id FROM products WHERE id = ? AND is_available = 1"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $produk = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($produk) {
        if (isset($_SESSION['keranjang'][$id])) {
            $_SESSION['keranjang'][$id]++;
        } else {
            $_SESSION['keranjang'][$id] = 1;
        }

        header("Location: menu.php?berhasil=1");
        exit;
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = "Menu berhasil ditambahkan ke keranjang!";
}

$query = "SELECT products.*, categories.name AS category_name
          FROM products
          JOIN categories ON products.category_id = categories.id
          WHERE products.is_available = 1
          AND categories.is_active = 1
          ORDER BY categories.name, products.name";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Kala Rasa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <h1>Menu Kala Rasa</h1>
    <p>Silakan pilih menu favorit Anda.</p>

    <a href="keranjang.php">
        Lihat Keranjang (<?= array_sum($_SESSION['keranjang']) ?>)
    </a>

    <?php if ($pesan): ?>
    <p style="color: green;">
        <?= htmlspecialchars($pesan) ?>
    </p>
    <?php endif; ?>

    <?php if ($result && $result->num_rows > 0): ?>

    <?php while ($menu = $result->fetch_assoc()): ?>

    <div class="menu-item">
        <h2><?= htmlspecialchars($menu['name']) ?></h2>

        <p>
            Kategori:
            <?= htmlspecialchars($menu['category_name']) ?>
        </p>

        <p>
            Harga:
            Rp <?= number_format((float)$menu['price'], 0, ',', '.') ?>
        </p>

        <p>
            <?= htmlspecialchars($menu['description'] ?? '') ?>
        </p>

        <form method="POST">
            <input type="hidden" name="product_id" value="<?= (int)$menu['id'] ?>">

            <button type="submit" name="tambah">
                Tambah ke Keranjang
            </button>
        </form>
    </div>

    <?php endwhile; ?>

    <?php else: ?>

    <p>Belum ada menu yang tersedia.</p>

    <?php endif; ?>

</body>

</html>