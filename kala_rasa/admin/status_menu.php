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

// Proses perubahan status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if (!$id || $id <= 0 || !in_array($status, ['0', '1'], true)) {
        $error = "Data perubahan status tidak valid.";
    } else {

        $status = (int)$status;

        // Pastikan menu tersedia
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

            // Perbarui status menu
            $stmt = $conn->prepare("
                UPDATE products
                SET is_available = ?
                WHERE id = ?
            ");

            if (!$stmt) {
                $error = "Terjadi kesalahan database.";
            } else {

                $stmt->bind_param("ii", $status, $id);

                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $pesan = "Status menu berhasil diperbarui!";
                    } else {
                        $pesan = "Status menu sudah sesuai.";
                    }
                } else {
                    $error = "Gagal memperbarui status menu.";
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
        products.is_available,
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

    <title>Status Menu | Kala Rasa</title>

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

    .available {
        color: #287a40;
        font-weight: bold;
    }

    .unavailable {
        color: #b52d2d;
        font-weight: bold;
    }

    .status-button {
        padding: 9px 13px;
        border: none;
        border-radius: 6px;
        color: white;
        cursor: pointer;
    }

    .make-unavailable {
        background: #b52d2d;
    }

    .make-available {
        background: #287a40;
    }
    </style>
</head>

<body>

    <header>
        <h1>KALA RASA</h1>
        <p>Pengaturan Ketersediaan Menu</p>
    </header>

    <main class="dashboard-container">

        <section class="dashboard-menu">

            <h2>Status Ketersediaan Menu</h2>
            <p>Atur menu yang dapat dipesan oleh pelanggan.</p>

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
                            <th>Status</th>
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
                                <?php if ($product['is_available']): ?>
                                <span class="available">Tersedia</span>
                                <?php else: ?>
                                <span class="unavailable">Tidak tersedia</span>
                                <?php endif; ?>
                            </td>

                            <td>

                                <form method="POST" action="status_menu.php">

                                    <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">

                                    <input type="hidden" name="status"
                                        value="<?= $product['is_available'] ? '0' : '1' ?>">

                                    <?php if ($product['is_available']): ?>

                                    <button type="submit" class="status-button make-unavailable">
                                        Jadikan Habis
                                    </button>

                                    <?php else: ?>

                                    <button type="submit" class="status-button make-available">
                                        Jadikan Tersedia
                                    </button>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>

                        <?php endwhile; ?>

                        <?php else: ?>

                        <tr>
                            <td colspan="6">Belum ada menu.</td>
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