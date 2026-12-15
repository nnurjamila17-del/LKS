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

// Proses tambah menu
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST['nama'] ?? '');
    $kategori = filter_input(INPUT_POST, 'kategori', FILTER_VALIDATE_INT);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_FLOAT);

    if ($nama === "" || !$kategori || !$harga || $harga <= 0) {
        $error = "Nama, kategori, dan harga wajib diisi dengan benar.";
    } else {

        // Periksa kategori aktif
        $cek = $conn->prepare("
            SELECT id FROM categories
            WHERE id = ? AND is_active = 1
        ");

        $cek->bind_param("i", $kategori);
        $cek->execute();

        $result = $cek->get_result();

        if ($result->num_rows === 0) {
            $error = "Kategori tidak ditemukan atau tidak aktif.";
        } else {

            // Simpan menu
            $stmt = $conn->prepare("
                INSERT INTO products
                (category_id, name, description, price)
                VALUES (?, ?, ?, ?)
            ");

            if ($stmt) {
                $stmt->bind_param(
                    "issd",
                    $kategori,
                    $nama,
                    $deskripsi,
                    $harga
                );

                if ($stmt->execute()) {
                    $pesan = "Menu berhasil ditambahkan!";
                } else {
                    $error = "Gagal menyimpan menu.";
                }

                $stmt->close();
            } else {
                $error = "Terjadi kesalahan database.";
            }
        }

        $cek->close();
    }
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
    <title>Tambah Menu | Kala Rasa</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
    .form-menu {
        margin-top: 25px;
    }

    .form-menu label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
    }

    .form-menu input,
    .form-menu select,
    .form-menu textarea {
        width: 100%;
        padding: 13px;
        border: 1px solid #ddd;
        border-radius: 7px;
        font-size: 15px;
    }

    .form-menu textarea {
        min-height: 100px;
        resize: vertical;
    }

    .form-group {
        margin-bottom: 20px;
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
    </style>
</head>

<body>

    <header>
        <h1>KALA RASA</h1>
        <p>Tambah Menu Makanan dan Minuman</p>
    </header>

    <main class="dashboard-container">

        <section class="dashboard-menu">

            <h2>Form Tambah Menu</h2>
            <p>Masukkan informasi menu baru Kala Rasa.</p>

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

            <form method="POST" action="tambah_menu.php" class="form-menu">

                <div class="form-group">
                    <label>Nama Menu</label>
                    <input type="text" name="nama" required>
                </div>

                <div class="form-group">
                    <label>Kategori Menu</label>

                    <select name="kategori" required>
                        <option value="">Pilih Kategori</option>

                        <?php if ($categories): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= (int)$cat['id'] ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                        <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Deskripsi Menu</label>
                    <textarea name="deskripsi"></textarea>
                </div>

                <div class="form-group">
                    <label>Harga Menu (Rp)</label>
                    <input type="number" name="harga" min="1" step="1" required>
                </div>

                <button type="submit" class="login-button">
                    Simpan Menu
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