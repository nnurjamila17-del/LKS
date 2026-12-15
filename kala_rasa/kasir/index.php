<?php
session_start();
require_once "../config/database.php";

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Hanya Owner dan Kasir yang boleh masuk
if (!in_array($_SESSION['role'] ?? '', ['owner', 'cashier'], true)) {
    header("Location: ../login.php");
    exit;
}

$pesanan = $conn->query("
    SELECT id, order_number, customer_name, order_type,
           table_number, total_price, discount_amount,
           order_status, payment_status, created_at
    FROM orders
    ORDER BY id DESC
");

if (!$pesanan) {
    die("Gagal mengambil pesanan: " . htmlspecialchars($conn->error));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir | Kala Rasa</title>

    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0
    }

    body {
        font-family: Arial;
        background: #f7f2eb;
        color: #39291f
    }

    header {
        background: #39291f;
        color: white;
        padding: 25px 8%
    }

    header a {
        color: #f0c99f;
        text-decoration: none
    }

    .container {
        max-width: 1150px;
        margin: 35px auto;
        padding: 0 20px
    }

    .card {
        background: white;
        padding: 24px;
        border-radius: 15px;
        margin-top: 20px;
        box-shadow: 0 5px 20px #0000000b
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px
    }

    th,
    td {
        padding: 14px 10px;
        border-bottom: 1px solid #eee;
        text-align: left
    }

    th {
        background: #f7f2eb
    }

    input {
        padding: 10px;
        border: 1px solid #d8c5b3;
        border-radius: 7px;
        width: 150px
    }

    button {
        padding: 11px 16px;
        background: #805333;
        color: white;
        border: 0;
        border-radius: 7px;
        cursor: pointer;
        font-weight: bold
    }

    button:hover {
        background: #39291f
    }

    .status {
        font-weight: bold
    }

    .success {
        color: green;
        padding: 12px;
        background: #e8f5e9;
        margin-top: 15px
    }

    .error {
        color: #b33b30;
        padding: 12px;
        background: #ffebee;
        margin-top: 15px
    }

    .table-wrap {
        overflow-x: auto
    }

    .back {
        display: inline-block;
        margin-top: 12px
    }

    @media(max-width:650px) {
        .card {
            padding: 14px
        }

        table {
            min-width: 850px
        }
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
        <p>Dashboard Kasir</p>
        <a href="../dashboard.php">← Kembali ke Dashboard Owner</a>
    </header>

    <main class="container">
        <h2>Daftar Pesanan</h2>
        <p>Kelola pembayaran pesanan pelanggan.</p>

        <?php if (isset($_GET['berhasil'])): ?>
        <div class="success">Pembayaran berhasil diproses!</div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="error">Pembayaran gagal. Periksa status pesanan.</div>
        <?php endif; ?>

        <?php if (isset($_GET['voucher'])): ?>
        <div class="error">Voucher tidak valid atau sudah digunakan.</div>
        <?php endif; ?>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Jenis</th>
                            <th>Total</th>
                            <th>Diskon</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th>Voucher</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pesanan->num_rows > 0): ?>
                        <?php while ($row = $pesanan->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['order_number'] ?? $row['id']) ?></td>
                            <td><?= htmlspecialchars($row['customer_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['order_type'] ?? '-') ?></td>
                            <td>Rp <?= number_format($row['total_price'],0,',','.') ?></td>
                            <td>Rp <?= number_format($row['discount_amount'] ?? 0,0,',','.') ?></td>
                            <td><?= htmlspecialchars($row['order_status']) ?></td>
                            <td class="status"><?= htmlspecialchars($row['payment_status']) ?></td>
                            <td>
                                <?php if ($row['payment_status'] === 'unpaid' && $row['order_status'] !== 'cancelled'): ?>
                                <form method="POST" action="proses_pembayaran.php">
                                    <input type="hidden" name="order_id" value="<?= (int)$row['id'] ?>">
                                    <input type="text" name="voucher_code" placeholder="Kode voucher">
                                    <button type="submit">Bayar</button>
                                </form>
                                <?php else: ?>
                                Selesai
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="8">Belum ada pesanan.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>

</html>