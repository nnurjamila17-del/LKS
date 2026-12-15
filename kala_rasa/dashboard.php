<?php
session_start();

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Periksa hak akses Owner
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$nama_owner = $_SESSION['username'] ?? 'Owner';

// Statistik menu
$total_menu = $conn->query(
    "SELECT COUNT(*) AS total FROM products"
)->fetch_assoc()['total'];

$total_tersedia = $conn->query(
    "SELECT COUNT(*) AS total FROM products WHERE is_available = 1"
)->fetch_assoc()['total'];

$total_habis = $conn->query(
    "SELECT COUNT(*) AS total FROM products WHERE is_available = 0"
)->fetch_assoc()['total'];

$total_kategori = $conn->query(
    "SELECT COUNT(*) AS total FROM categories"
)->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Owner | Kala Rasa</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
    .owner-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .owner-header p {
        color: #eadbca;
        margin-top: 5px;
    }

    .welcome-section {
        margin-bottom: 30px;
    }

    .welcome-section p {
        color: #806b5b;
        margin-top: 8px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        border-left: 5px solid #8b5e3c;
    }

    .stat-card h3 {
        color: #806b5b;
        font-size: 15px;
        margin-bottom: 12px;
    }

    .stat-number {
        font-size: 32px;
        font-weight: bold;
        color: #39291f;
    }

    .dashboard-menu p {
        color: #806b5b;
        margin-bottom: 20px;
    }

    .dashboard-link {
        display: block;
        background: #f7f2eb;
        padding: 22px;
        border-radius: 10px;
        color: #39291f;
        text-decoration: none;
        text-align: center;
        font-weight: bold;
        transition: 0.3s;
    }

    .dashboard-link:hover {
        background: #eadbca;
        transform: translateY(-3px);
    }

    .logout-link {
        color: white;
        background: #8b5e3c;
        padding: 10px 18px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
    }

    .logout-link:hover {
        background: #68432b;
    }

    .dashboard-section {
        margin-bottom: 30px;
    }
    </style>
</head>

<body>

    <header>
        <div class="owner-header">
            <div>
                <h1>KALA RASA</h1>
                <p>Coffee & Bistro Management System</p>
            </div>

            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </header>

    <main class="dashboard-container">

        <section class="welcome-section">
            <h2>Dashboard Owner</h2>

            <p>
                Selamat datang,
                <strong><?= htmlspecialchars($nama_owner) ?></strong>!
            </p>

            <p>Kelola seluruh operasional Kala Rasa melalui dashboard ini.</p>
        </section>

        <section class="dashboard-section">
            <h2>Ringkasan Menu</h2>

            <div class="dashboard-stats">

                <div class="stat-card">
                    <h3>Seluruh Menu</h3>
                    <div class="stat-number"><?= (int)$total_menu ?></div>
                </div>

                <div class="stat-card">
                    <h3>Menu Tersedia</h3>
                    <div class="stat-number"><?= (int)$total_tersedia ?></div>
                </div>

                <div class="stat-card">
                    <h3>Menu Habis</h3>
                    <div class="stat-number"><?= (int)$total_habis ?></div>
                </div>

                <div class="stat-card">
                    <h3>Total Kategori</h3>
                    <div class="stat-number"><?= (int)$total_kategori ?></div>
                </div>

            </div>
        </section>

        <section class="dashboard-menu dashboard-section">
            <h2>Pengelolaan Menu</h2>
            <p>Kelola daftar produk dan ketersediaan menu.</p>

            <div class="dashboard-links">
                <a href="admin/kelola_menu.php" class="dashboard-link">
                    Kelola Menu
                </a>

                <a href="admin/tambah_menu.php" class="dashboard-link">
                    Tambah Menu
                </a>

                <a href="admin/status_menu.php" class="dashboard-link">
                    Status Ketersediaan Menu
                </a>
            </div>
        </section>

        <section class="dashboard-menu dashboard-section">
            <h2>Operasional Kedai</h2>
            <p>Akses halaman operasional setiap bagian.</p>

            <div class="dashboard-links">
                <a href="kasir/index.php" class="dashboard-link">
                    Dashboard Kasir
                </a>

                <a href="barista/index.php" class="dashboard-link">
                    Dashboard Barista
                </a>

                <a href="kitchen/index.php" class="dashboard-link">
                    Dashboard Kitchen
                </a>
            </div>
        </section>

        <section class="dashboard-menu">
            <h2>Laporan</h2>
            <p>Lihat ringkasan pendapatan dan transaksi kedai.</p>

            <div class="dashboard-links">
                <a href="laporan.php" class="dashboard-link">
                    Laporan Penjualan
                </a>
            </div>
        </section>

    </main>

    <footer>
        <p>&copy; 2026 Kala Rasa Coffee & Bistro</p>
    </footer>

</body>

</html>