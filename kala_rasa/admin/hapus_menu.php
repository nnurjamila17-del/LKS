<?php
session_start();

// Pemeriksaan login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Pemeriksaan hak akses Owner
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../login.php");
    exit;
}

// Koneksi database
require_once "../config/database.php";

$pesan = "";
$error = "";

// Proses hapus menu
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        $error = "ID menu tidak valid.";
    } else {

        // Periksa apakah menu tersedia
        $cek = $conn->prepare("
            SELECT id FROM products
            WHERE id = ?
        ");

        $cek->bind_param("i", $id);
        $cek->execute();

        $menu = $cek->get_result()->fetch_assoc();
        $cek->close();

        if (!$menu) {
            $error = "Menu tidak ditemukan.";
        } else {

            // Periksa apakah menu pernah digunakan dalam transaksi
            $riwayat = $conn->prepare("
                SELECT id FROM order_items
                WHERE product_id = ?
                LIMIT 1
            ");

            $riwayat->bind_param("i", $id);
            $riwayat->execute();

            $pernahDigunakan = $riwayat->get_result()->num_rows > 0;
            $riwayat->close();

            if ($pernahDigunakan) {
                $error = "Menu tidak dapat dihapus karena sudah memiliki riwayat transaksi.";
            } else {

                // Hapus menu
                $stmt = $conn->prepare("
                    DELETE FROM products
                    WHERE id = ?
                ");

                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows === 1) {
                    $pesan = "Menu berhasil dihapus!";
                } else {
                    $error = "Menu gagal dihapus.";
                }

                $stmt->close();
            }
        }
    }
}

// Ambil daftar menu
$products = $conn->query("
    SELECT
        products.id,
        products.name,
        products.price,
        categories.name AS category_name
    FROM products
    INNER JOIN categories
        ON products.category_id = categories.id
    ORDER BY products.id DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hapus Menu | Kala Rasa</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
    .menu-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    .menu-table th,
    .menu-table td {
        padding: 14px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }

    .menu-table th {
        background: #39291f;
        color: white;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .success-message {
        background: #dff5e5;
        color: #176b35;
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
    }

    .error-message {
        background: #ffe5e5;
        color: #a00000;
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
    }

    .delete-button {
        background: #b52d2d;
        color: white;
        border: none;
        padding: 9px 14px;
        border-radius: 6px;
        cursor: pointer;
    }

    .delete-button:hover {
        background: #8d1e1e;
    }
    </style>
</head>

<body>

    <header>
        <h1>KALA RASA</h1>
        <p>Hapus Menu Makanan dan Minuman</p>
    </header>

    <main class="dashboard-container">

        <section class="dashboard-menu">

            <h2>Daftar Menu</h2>
            <p>Pilih menu yang ingin dihapus.</p>

            <?php if ($pesan !== ""): ?>
            <div class="success-message">
                <?= htmlspecialchars($pesan) ?>
            </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <div class="table-wrapper">

                <table class="menu-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($products && $products->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($product = $products->fetch_assoc()): ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= htmlspecialchars($product['name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($product['category_name']) ?>
                            </td>

                            <td>
                                Rp <?= number_format($product['price'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <form method="POST" action="hapus_menu.php"
                                    onsubmit="return confirm('Yakin ingin menghapus menu ini?');">

                                    <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">

                                    <button type="submit" class="delete-button">
                                        Hapus
                                    </button>

                                </form>
                            </td>
                        </tr>

                        <?php endwhile; ?>

                        <?php else: ?>

                        <tr>
                            <td colspan="5">
                                Belum ada menu yang tersimpan.
                            </td>
                        </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <br>

        <a href="kelola_menu.php" class="btn">
            Kembali ke Kelola Menu
        </a>

    </main>

    <footer>
        <p>&copy; 2026 Kala Rasa Coffee & Bistro</p>
    </footer>

</body>

</html>