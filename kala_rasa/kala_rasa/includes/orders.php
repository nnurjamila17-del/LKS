<?php
// Logika pesanan yang dipakai bersama oleh pelanggan, kasir, barista, dan kitchen.

function order_status_label(string $s): string
{
    return [
        'pending'    => 'Menunggu',
        'processing' => 'Diproses',
        'ready'      => 'Siap Diambil',
        'completed'  => 'Selesai',
        'cancelled'  => 'Dibatalkan',
    ][$s] ?? $s;
}

function item_status_label(string $s): string
{
    return ['pending' => 'Antre', 'preparing' => 'Dibuat', 'ready' => 'Siap'][$s] ?? $s;
}

function payment_method_label(?string $m): string
{
    return ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$m ?? ''] ?? '-';
}

/** Teks status gabungan yang mudah dipahami pelanggan. */
function order_display_status(array $o): array
{
    if ($o['order_status'] === 'cancelled') return ['Dibatalkan', 'danger'];
    if ($o['order_status'] === 'completed') return ['Selesai', 'done'];
    if ($o['payment_status'] === 'unpaid')  return ['Menunggu pembayaran di kasir', 'warn'];
    if ($o['order_status'] === 'ready')     return ['Siap diambil', 'ok'];
    if ($o['order_status'] === 'processing') return ['Sedang dibuat', 'info'];
    return ['Sudah dibayar, antre dibuat', 'info'];
}

/**
 * Hitung ulang status pesanan dari status tiap item.
 * Semua item siap -> ready; ada yang dibuat/siap -> processing; selain itu pending.
 */
function recalc_order_status(mysqli $conn, int $orderId): void
{
    $row = db_one(
        $conn,
        "SELECT COUNT(*) AS total,
                SUM(item_status = 'ready') AS ready,
                SUM(item_status = 'preparing') AS preparing
         FROM order_items WHERE order_id = ?",
        'i',
        [$orderId]
    );
    if (!$row || (int)$row['total'] === 0) {
        return;
    }
    $total = (int)$row['total'];
    $ready = (int)$row['ready'];
    $prep  = (int)$row['preparing'];

    if ($ready === $total) {
        db_exec(
            $conn,
            "UPDATE orders SET order_status = 'ready', ready_at = COALESCE(ready_at, NOW())
             WHERE id = ? AND order_status IN ('pending','processing','ready')",
            'i',
            [$orderId]
        );
    } elseif ($ready + $prep > 0) {
        db_exec(
            $conn,
            "UPDATE orders SET order_status = 'processing', ready_at = NULL
             WHERE id = ? AND order_status IN ('pending','processing','ready')",
            'i',
            [$orderId]
        );
    } else {
        db_exec(
            $conn,
            "UPDATE orders SET order_status = 'pending', ready_at = NULL
             WHERE id = ? AND order_status IN ('pending','processing','ready')",
            'i',
            [$orderId]
        );
    }
}

/**
 * Batalkan pesanan (hanya yang belum siap/selesai) dan kembalikan kode promonya.
 * @return bool true jika berhasil dibatalkan
 */
function cancel_order(mysqli $conn, int $orderId): bool
{
    $conn->begin_transaction();
    try {
        $n = db_exec(
            $conn,
            "UPDATE orders SET order_status = 'cancelled'
             WHERE id = ? AND order_status IN ('pending','processing')",
            'i',
            [$orderId]
        );
        if ($n === 1) {
            db_exec(
                $conn,
                "UPDATE promo_codes SET is_used = 0, used_order_id = NULL WHERE used_order_id = ?",
                'i',
                [$orderId]
            );
        }
        $conn->commit();
        return $n === 1;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/** Ambil item untuk banyak pesanan sekaligus, dikelompokkan per order_id. */
function load_items_for_orders(mysqli $conn, array $orderIds): array
{
    if (!$orderIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($orderIds), '?'));
    $rows = db_all(
        $conn,
        "SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id",
        str_repeat('i', count($orderIds)),
        array_values($orderIds)
    );
    $out = [];
    foreach ($rows as $r) {
        $out[(int)$r['order_id']][] = $r;
    }
    return $out;
}

/** Cetak daftar item pesanan (dipakai kasir). */
function render_items_list(array $items, bool $withPrice = true): void
{
    echo '<ul class="item-list">';
    foreach ($items as $it) {
        echo '<li><span>' . (int)$it['qty'] . '× ' . h($it['product_name']);
        if (!empty($it['note'])) {
            echo '<em class="note"> — ' . h($it['note']) . '</em>';
        }
        echo '</span>';
        if ($withPrice) {
            echo '<span>' . h(rupiah($it['subtotal'])) . '</span>';
        }
        echo '</li>';
    }
    echo '</ul>';
}
