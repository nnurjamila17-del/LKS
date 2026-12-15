<?php
session_start();

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Periksa hak akses Barista
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'barista') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

// Pastikan menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';

$status_valid = ['queued', 'processing', 'ready'];

if (!$item_id || !in_array($status, $status_valid, true)) {
    header("Location: index.php?error=1");
    exit;
}

$conn->begin_transaction();

try {
    // Pastikan item merupakan minuman
    $stmt = $conn->prepare("
        SELECT oi.order_id
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE oi.id = ?
        AND c.name IN ('Kopi', 'Non-Kopi')
        AND o.order_status != 'cancelled'
        FOR UPDATE
    ");

    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) {
        throw new Exception("Pesanan minuman tidak ditemukan.");
    }

    $order_id = (int)$item['order_id'];

    // Perbarui status minuman
    $stmt = $conn->prepare("
        UPDATE order_items
        SET item_status = ?
        WHERE id = ?
    ");

    $stmt->bind_param("si", $status, $item_id);

    if (!$stmt->execute()) {
        throw new Exception("Gagal memperbarui status.");
    }

    $stmt->close();

    // Periksa status seluruh item pesanan
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_item,
            SUM(item_status = 'ready') AS ready_item,
            SUM(item_status = 'cancelled') AS cancelled_item
        FROM order_items
        WHERE order_id = ?
    ");

    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $ringkasan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_item = (int)$ringkasan['total_item'];
    $ready_item = (int)$ringkasan['ready_item'];
    $cancelled_item = (int)$ringkasan['cancelled_item'];

    if ($total_item > 0 && ($ready_item + $cancelled_item) === $total_item) {
        $order_status = 'ready';
    } else {
        $order_status = 'processing';
    }

    // Perbarui status pesanan utama
    $stmt = $conn->prepare("
        UPDATE orders
        SET order_status = ?
        WHERE id = ?
        AND order_status != 'cancelled'
    ");

    $stmt->bind_param("si", $order_status, $order_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    header("Location: index.php?berhasil=1");
    exit;

} catch (Throwable $e) {
    $conn->rollback();

    header("Location: index.php?error=1");
    exit;
}
?>