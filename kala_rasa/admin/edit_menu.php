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

$error = "";

// Ambil ID menu
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: kelola_menu.php?error=1");
    exit;
}

// Ambil data menu
$stmt = $conn->prepare("
    SELECT * FROM products
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$menu = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$menu) {
    header("Location: kelola_menu.php?error=1");
    exit;
}

// Proses perubahan menu
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST['nama'] ?? '');
    $kategori = filter_input(INPUT_POST, 'kategori', FILTER_VALIDATE_INT);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_FLOAT);

    if ($nama === "" || !$kategori || $harga === false || $harga <= 0) {
        $error = "Nama, kategori, dan harga wajib diisi dengan benar.";
    } else {

        // Periksa kategori aktif
        $cek = $conn->prepare("
            SELECT id FROM categories
            WHERE id = ? AND is_active = 1
        ");

        $cek->bind_param("i", $kategori);
        $cek->execute();

        $kategoriValid = $cek->get_result()->num_rows > 0;
        $cek->close();

        if (!$kategoriValid) {
            $error = "Kategori tidak ditemukan atau tidak aktif.";
        } else {

            // Perbarui menu
            $update = $conn->prepare("
                UPDATE products
                SET name = ?,
                    category_id = ?,
                    description = ?,
                    price = ?
                WHERE id = ?
            ");

            if (!$update) {
                $error = "Terjadi kesalahan database.";
            } else {

                $update->bind_param(
                    "sisdi",
                    $nama,
                    $kategori,
                    $deskripsi,
                    $harga,
                    $id
                );

                if ($update->execute()) {
                    $update->close();

                    header("Location: kelola_menu.php?berhasil=1");
                    exit;
                } else {
                    $error = "Gagal mengubah menu.";
                }

                $update->close();
            }
        }
    }

    // Perbarui data form
    $menu['name'] = $nama;
    $menu['category_id'] = $kategori ?: $menu['category_id'];
    $menu['description'] = $deskripsi;
    $menu['price'] = $harga ?: $menu['price'];
}

// Ambil kategori aktif
$categories = $conn->query("
    SELECT id, name
    FROM categories
    WHERE is_active = 1
    ORDER BY name ASC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Menu | Kala Rasa</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
    .form-menu {
        margin-top: 25px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 13px;
        border: 1px solid #ddd;
        border-radius: 7px;
        font-size: 15px;
        box-sizing: border-box;
    }

    .form-group textarea {
        min-height: 100px;
        resize: vertical;
    }

    .error-message {
        background: #ffe5e5;
        color: #a00000;
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
    }
    </style>
</head>

<body>

    <header>
        <h1>KALA RASA</h1>
        <p>Edit Menu Makanan dan Minuman</p>
    </header>

    <main class="dashboard-container">

        <section class="dashboard-menu">

            <h2>Form Edit Menu</h2>
            <p>Ubah informasi menu Kala Rasa.</p>

            <?php if ($error !== ""): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="edit_menu.php?id=<?= (int)$id ?>" class="form-menu">

                <div class="form-group">
                    <label>Nama Menu</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($menu['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Kategori Menu</label>

                    <select name="kategori" required>
                        <option value="">Pilih Kategori</option>

                        <?php if ($categories): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= (int)$cat['id'] ?>"
                            <?= (int)$cat['id'] === (int)$menu['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                        <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Deskripsi Menu</label>
                    <textarea name="deskripsi"><?= htmlspecialchars($menu['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Harga Menu (Rp)</label>
                    <input type="number" name="harga" min="1" step="1"
                        value="<?= htmlspecialchars((string)$menu['price']) ?>" required>
                </div>

                <button type="submit" class="login-button">
                    Simpan Perubahan
                </button>

            </form>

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