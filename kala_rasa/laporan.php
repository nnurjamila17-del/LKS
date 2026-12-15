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

// Total pendapatan
$queryPendapatan = "
    SELECT COALESCE(SUM(total_price), 0) AS total
    FROM orders
    WHERE payment_status = 'paid'
    AND order_status != 'cancelled'
";
$pendapatan = $conn->query($queryPendapatan)->fetch_assoc()['total'];

// Jumlah transaksi
$queryTransaksi = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE order_status != 'cancelled'
";
$transaksi = $conn->query($queryTransaksi)->fetch_assoc()['total'];

// Pesanan lunas
$queryLunas = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE payment_status = 'paid'
    AND order_status != 'cancelled'
";
$lunas = $conn->query($queryLunas)->fetch_assoc()['total'];

// Pesanan belum dibayar
$queryBelumBayar = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE payment_status = 'unpaid'
    AND order_status != 'cancelled'
";
$belumBayar = $conn->query($queryBelumBayar)->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Owner - Kala Rasa</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
    .laporan-container {
        padding: 40px 8%;
        min-height: 80vh;
    }

    .laporan-header {
        margin-bottom: 35px;
    }

    .laporan-header p {
        color: #806b5b;
        margin-top: 8px;
    }

    .laporan-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 22px;
    }

    .laporan-card {
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        border-left: 5px solid #8b5e3c;
    }

    .laporan-card h3 {
        color: #806b5b;
        font-size: 16px;
        margin-bottom: 12px;
    }

    .laporan-card h2 {
        font-size: 30px;
        color: #39291f;
    }

    .laporan-footer {
        margin-top: 30px;
    }

    @media (max-width: 600px) {
        .laporan-grid {
            grid-template-columns: 1fr;
        }

        .laporan-container {
            padding: 25px 5%;
        }
    }
    </style>
</head>

<body>

    <div class="laporan-container">

        <div class="laporan-header">
            <h1>Laporan Penjualan</h1>
            <p>Ringkasan penjualan dan transaksi Kala Rasa.</p>
        </div>

        <div class="laporan-grid">

            <div class="laporan-card">
                <h3>Total Pendapatan</h3>
                <h2>Rp <?= number_format($pendapatan, 0, ',', '.') ?></h2>
            </div>

            <div class="laporan-card">
                <h3>Jumlah Transaksi</h3>
                <h2><?= (int)$transaksi ?></h2>
            </div>

            <div class="laporan-card">
                <h3>Pesanan Lunas</h3>
                <h2><?= (int)$lunas ?></h2>
            </div>

            <div class="laporan-card">
                <h3>Pesanan Belum Dibayar</h3>
                <h2><?= (int)$belumBayar ?></h2>
            </div>

        </div>

        <div class="laporan-footer">
            <a href="dashboard.php" class="btn">
                Kembali ke Dashboard
            </a>
        </div>

    </div>

</body>

</html>