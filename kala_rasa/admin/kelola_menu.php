<?php
session_start();

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Periksa hak akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../login.php");
    exit;
}

// Koneksi database
require_once "../config/database.php";

$pesan = "";
$error = "";

// Tambah kategori
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === "") {
        $error = "Nama kategori wajib diisi.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO categories (name, description)
             VALUES (?, ?)"
        );

        $stmt->bind_param("ss", $nama, $deskripsi);

        if ($stmt->execute()) {
            $pesan = "Kategori berhasil ditambahkan!";
        } else {
            $error = "Kategori gagal ditambahkan. Nama mungkin sudah digunakan.";
        }

        $stmt->close();
    }
}

// Ambil kategori
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY id DESC"
);

// Ambil daftar menu
$products = $conn->query(
    "SELECT products.*, categories.name AS category_name
     FROM products
     INNER JOIN categories
        ON products.category_id = categories.id
     ORDER BY products.id DESC"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Menu | Kala Rasa</title>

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

    .category-item {
        padding: 12px;
        border-bottom: 1px solid #eee;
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

    .status-menu {
        color: #287a40;
        font-weight: bold;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .edit-button,
    .delete-button {
        display: inline-block;
        padding: 9px 13px;
        border-radius: 6px;
        color: white;
        text-decoration: none;
        border: none;
        cursor: pointer;
    }

    .edit-button {
        background: #80603e;
    }

    .delete-button {
        background: #b52d2d;
    }

    .edit-button:hover {
        background: #63472c;
    }

    .delete-button:hover {
        background: #8d1e1e;
    }
    </style>
</head>

<body>

    <header>
        <h1>KALA RASA</h1>
        <p>Pengelolaan Menu Coffee & Bistro</p>
    </header>

    <main class="dashboard-container">

        <div class="dashboard-heading">
            <div>
                <h2>Kelola Menu</h2>
                <p>Kelola kategori dan daftar makanan serta minuman.</p>
            </div>

            <a href="../dashboard.php" class="btn">Dashboard</a>
        </div>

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

        <section class="dashboard-menu">

            <h2>Tambah Kategori</h2>

            <form method="POST">

                <label>Nama Kategori</label>

                <input type="text" name="nama_kategori" placeholder="Contoh: Makanan" required>

                <br><br>

                <label>Deskripsi</label>

                <input type="text" name="deskripsi" placeholder="Deskripsi kategori">

                <br><br>

                <button type="submit" class="login-button">
                    Simpan Kategori
                </button>

            </form>

        </section>

        <br>

        <section class="dashboard-menu">

            <h2>Daftar Kategori</h2>

            <?php if ($categories && $categories->num_rows > 0): ?>

            <?php while ($category = $categories->fetch_assoc()): ?>

            <div class="category-item">

                <strong>
                    <?= htmlspecialchars($category['name']) ?>
                </strong>

                <p>
                    <?= htmlspecialchars($category['description'] ?? '') ?>
                </p>

            </div>

            <?php endwhile; ?>

            <?php else: ?>

            <p>Belum ada kategori.</p>

            <?php endif; ?>

        </section>

        <br>

        <section class="dashboard-menu">

            <h2>Daftar Makanan dan Minuman</h2>

            <p>Seluruh menu yang sudah tersimpan di database.</p>

            <br>

            <a href="tambah_menu.php" class="btn">
                + Tambah Menu
            </a>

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

                            <td class="status-menu">
                                <?= $product['is_available'] ? 'Tersedia' : 'Tidak tersedia' ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a href="edit_menu.php?id=<?= (int)$product['id'] ?>" class="edit-button">
                                        Edit
                                    </a>

                                    <form method="POST" action="hapus_menu.php"
                                        onsubmit="return confirm('Yakin ingin menghapus menu ini?');">

                                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">

                                        <button type="submit" class="delete-button">
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                        <?php endwhile; ?>

                        <?php else: ?>

                        <tr>
                            <td colspan="6">
                                Belum ada menu yang tersimpan.
                            </td>
                        </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

    <footer>
        <p>&copy; 2026 Kala Rasa Coffee & Bistro</p>
    </footer>

</body>

</html>