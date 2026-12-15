<?php
session_start();

// Periksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Periksa hak akses Kitchen
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'kitchen') {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

// Pastikan menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$status = $_POST["status"] ?? "";

$allowed_status = ["queued", "processing", "ready"];

if (!$item_id || !in_array($status, $allowed_status, true)) {
    header("Location: index.php?error=1");
    exit;
}

try {
    $conn->begin_transaction();

    // Pastikan item berasal dari kategori Makanan
    $stmt = $conn->prepare("
        SELECT oi.order_id
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        JOIN orders o ON oi.order_id = o.id
        WHERE oi.id = ?
        AND c.name = 'Makanan'
        AND oi.item_status IN ('queued', 'processing')
        AND o.order_status != 'cancelled'
        FOR UPDATE
    ");

    $stmt->bind_param("i", $item_id);
    $stmt->execute();

    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) {
        throw new Exception("Item makanan tidak ditemukan atau sudah selesai.");
    }

    $order_id = (int)$item["order_id"];

    // Perbarui status item makanan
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

    // Periksa seluruh item pesanan
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_item,
            SUM(
                CASE
                    WHEN item_status IN ('ready', 'cancelled')
                    THEN 1 ELSE 0
                END
            ) AS selesai
        FROM order_items
        WHERE order_id = ?
    ");

    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $order_status = (
        $data["total_item"] > 0 &&
        $data["total_item"] == $data["selesai"]
    ) ? "ready" : "processing";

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