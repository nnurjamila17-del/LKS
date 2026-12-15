<?php
// Halaman uji koneksi. Hanya boleh dibuka dari komputer lokal atau oleh Owner.
require_once __DIR__ . '/config/auth.php';

$lokal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$user  = current_user();
if (!$lokal && ($user === null || $user['role'] !== 'owner')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

require_once __DIR__ . '/config/database.php';

echo "<h3>KONEKSI DATABASE BERHASIL!</h3>";
echo "<p>Website Kala Rasa sudah terhubung ke MySQL.</p>";

echo "<table border='1' cellpadding='6' style='border-collapse:collapse'>";
echo "<tr><th>Tabel</th><th>Jumlah baris</th></tr>";
foreach (['roles', 'users', 'categories', 'products', 'promo_codes', 'orders', 'order_items'] as $t) {
    try {
        $n = $conn->query("SELECT COUNT(*) AS n FROM `$t`")->fetch_assoc()['n'];
        echo "<tr><td>" . h($t) . "</td><td>" . (int)$n . "</td></tr>";
    } catch (mysqli_sql_exception $e) {
        echo "<tr><td>" . h($t) . "</td><td style='color:#a00'>TABEL BELUM ADA</td></tr>";
    }
}
echo "</table>";
