<?php
session_start();
require_once "../config/database.php";

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Izinkan Owner dan Kitchen
if (!in_array($_SESSION['role'] ?? '', ['owner', 'kitchen'], true)) {
    header("Location: ../login.php");
    exit;
}

// Ambil pesanan makanan
$sql = "
    SELECT DISTINCT
        o.id,
        o.order_number,
        o.customer_name,
        o.order_status,
        o.payment_status,
        o.created_at
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    JOIN categories c ON c.id = p.category_id
    WHERE c.name = 'Makanan'
    ORDER BY o.id DESC
";

$pesanan = $conn->query($sql);

if (!$pesanan) {
    die("Gagal mengambil pesanan: " . htmlspecialchars($conn->error));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kitchen | Kala Rasa</title>

    <style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f7f2eb;
        color: #39291f;
    }

    header {
        background: #39291f;
        color: white;
        padding: 25px 7%;
    }

    header a {
        color: #f5d6ad;
        text-decoration: none;
    }

    main {
        padding: 30px 7%;
    }

    .panel {
        background: white;
        padding: 22px;
        border-radius: 12px;
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 650px;
    }

    th,
    td {
        padding: 13px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }

    th {
        background: #eee5da;
    }

    .kosong {
        padding: 25px;
        text-align: center;
    }

    .status {
        font-weight: bold;
    }
    </style>
</head>

<body>

    <header>
        <nav style="padding:15px;background:#eee5da;display:flex;gap:20px;flex-wrap:wrap;">
            <a href="../kasir/index.php">Dashboard Kasir</a>
            <a href="../barista/index.php">Dashboard Barista</a>
            <a href="../kitchen/index.php">Dashboard Kitchen</a>
            <a href="../dashboard.php">Dashboard Owner</a>
        </nav>
        <h1>KALA RASA</h1>
        <p>Dashboard Kitchen</p>
        <a href="../dashboard.php">← Kembali ke Dashboard</a>
    </header>

    <main>
        <div class="panel">
            <h2>Daftar Pesanan Makanan</h2>

            <?php if ($pesanan->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Status Pesanan</th>
                        <th>Pembayaran</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($row = $pesanan->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['order_number']) ?></td>
                        <td><?= htmlspecialchars($row['customer_name']) ?></td>
                        <td class="status">
                            <?= htmlspecialchars($row['order_status']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['payment_status']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['created_at']) ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="kosong">
                Belum ada pesanan makanan.
            </div>
            <?php endif; ?>
        </div>
    </main>

</body>

</html>