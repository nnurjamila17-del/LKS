<?php
// Pengaturan koneksi database. Sesuaikan dengan XAMPP / Laragon Anda.
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "kala_rasa";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit("Koneksi database gagal. Pastikan MySQL menyala, file database.sql sudah di-import, "
       . "dan pengaturan di config/database.php sudah benar.");
}

// ---- Helper query (selalu memakai prepared statement) ----

/** Ambil banyak baris sebagai array. */
function db_all(mysqli $c, string $sql, string $types = '', array $params = []): array
{
    $st = $c->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $rows;
}

/** Ambil satu baris (atau null). */
function db_one(mysqli $c, string $sql, string $types = '', array $params = []): ?array
{
    return db_all($c, $sql, $types, $params)[0] ?? null;
}

/** Jalankan INSERT/UPDATE/DELETE, kembalikan jumlah baris terpengaruh. */
function db_exec(mysqli $c, string $sql, string $types = '', array $params = []): int
{
    $st = $c->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    $n = $st->affected_rows;
    $st->close();
    return $n;
}
