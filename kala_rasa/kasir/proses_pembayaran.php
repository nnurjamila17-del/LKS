<?php
session_start();

if (!isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'cashier') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$voucher_code = strtoupper(trim($_POST['voucher_code'] ?? ''));

if (!$order_id || strlen($voucher_code) > 50) {
    header("Location: index.php?error=1");
    exit;
}

try {
    $conn->begin_transaction();

    // Kunci pesanan agar tidak diproses bersamaan.
    $stmt = $conn->prepare("
        SELECT total_price, payment_status, order_status
        FROM orders
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order ||
        $order['payment_status'] !== 'unpaid' ||
        $order['order_status'] === 'cancelled') {
        throw new Exception("Pesanan tidak dapat dibayar.");
    }

    $total = (float)$order['total_price'];
    $discount_amount = 0;
    $voucher_id = null;

    // Jika kode voucher diisi, periksa dan kunci voucher.
    if ($voucher_code !== '') {
        $stmt = $conn->prepare("
            SELECT id, discount_percent, is_used
            FROM vouchers
            WHERE code = ?
            FOR UPDATE
        ");
        $stmt->bind_param("s", $voucher_code);
        $stmt->execute();
        $voucher = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$voucher ||
            (int)$voucher['is_used'] !== 0 ||
            (int)$voucher['discount_percent'] < 1 ||
            (int)$voucher['discount_percent'] > 100) {
            throw new Exception("Voucher tidak valid.");
        }

        $voucher_id = (int)$voucher['id'];
        $discount_amount = round(
            $total * ((int)$voucher['discount_percent'] / 100),
            2
        );
    }

    // Tandai voucher sudah dipakai.
    if ($voucher_id !== null) {
        $stmt = $conn->prepare("
            UPDATE vouchers
            SET is_used = 1, used_at = NOW(), order_id = ?
            WHERE id = ? AND is_used = 0
        ");
        $stmt->bind_param("ii", $order_id, $voucher_id);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new Exception("Voucher sudah digunakan.");
        }
        $stmt->close();
    }

    // Simpan diskon dan pembayaran dalam satu transaksi.
    $stmt = $conn->prepare("
        UPDATE orders
        SET discount_amount = ?, payment_status = 'paid'
        WHERE id = ? AND payment_status = 'unpaid'
    ");
    $stmt->bind_param("di", $discount_amount, $order_id);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        throw new Exception("Pembayaran gagal disimpan.");
    }

    $stmt->close();
    $conn->commit();

    header("Location: index.php?berhasil=1");
    exit;

} catch (Throwable $e) {
    $conn->rollback();

    if ($voucher_code !== '') {
        header("Location: index.php?voucher=1");
    } else {
        header("Location: index.php?error=1");
    }
    exit;
}