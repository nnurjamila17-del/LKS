<?php
// Endpoint JSON untuk game: mulai permainan & klaim hadiah (kode promo) ke akun pelanggan.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

header('Content-Type: application/json; charset=utf-8');

function jsonOut(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$user = current_user();
if ($user === null || $user['role'] !== 'customer') {
    jsonOut(['ok' => false, 'error' => 'Login sebagai pelanggan untuk mengklaim hadiah.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['ok' => false, 'error' => 'Metode tidak diizinkan.'], 405);
}
csrf_verify();

$action = $_POST['action'] ?? '';

if ($action === 'start') {
    $_SESSION['game_start'] = time();
    jsonOut(['ok' => true]);
}

if ($action === 'claim') {
    $pairs = (int)($_POST['pairs'] ?? -1);
    $score = (int)($_POST['score'] ?? -1);
    $mulai = $_SESSION['game_start'] ?? 0;
    unset($_SESSION['game_start']);          // satu permainan = satu klaim

    // Pemeriksaan kewajaran (bukan anti-cheat sempurna, cukup untuk tingkat demo)
    $lama = time() - $mulai;
    if ($mulai === 0 || $pairs < 0 || $pairs > 8 || $score < 0 || $score > $pairs * 20) {
        jsonOut(['ok' => false, 'error' => 'Data permainan tidak valid.'], 422);
    }
    if ($lama < max(5, $pairs * 2) || $lama > 75) {
        jsonOut(['ok' => false, 'error' => 'Durasi permainan tidak wajar. Silakan main lagi.'], 422);
    }

    // Diskon dihitung di server, bukan dipercaya dari browser
    $diskon = 0;
    if ($pairs === 8)       $diskon = 15;
    elseif ($score >= 100)  $diskon = 10;
    elseif ($score >= 40)   $diskon = 5;

    if ($diskon === 0) {
        jsonOut(['ok' => false, 'error' => 'Skor belum cukup untuk mendapat hadiah.']);
    }

    // Batas 1 hadiah per hari per pelanggan
    $hariIni = db_one(
        $conn,
        "SELECT COUNT(*) AS n FROM promo_codes WHERE user_id = ? AND source = 'game' AND DATE(created_at) = CURDATE()",
        'i',
        [$user['id']]
    );
    if ((int)$hariIni['n'] >= 1) {
        jsonOut(['ok' => false, 'error' => 'Hadiah game hari ini sudah kamu klaim. Main lagi besok ya!']);
    }

    $kode = null;
    for ($i = 0; $i < 5 && $kode === null; $i++) {
        $coba = 'KALA' . $diskon . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
        try {
            db_exec(
                $conn,
                "INSERT INTO promo_codes (code, user_id, discount_percent, source, expires_at)
                 VALUES (?, ?, ?, 'game', DATE_ADD(NOW(), INTERVAL 7 DAY))",
                'sii',
                [$coba, $user['id'], $diskon]
            );
            $kode = $coba;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) {
                throw $e;
            }
        }
    }
    if ($kode === null) {
        jsonOut(['ok' => false, 'error' => 'Gagal membuat kode, coba lagi.'], 500);
    }

    jsonOut([
        'ok'       => true,
        'code'     => $kode,
        'discount' => $diskon,
        'expires'  => date('d M Y', strtotime('+7 days')),
    ]);
}

jsonOut(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
