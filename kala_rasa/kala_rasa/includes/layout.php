<?php
// Kerangka halaman bersama: <head>, header + navigasi sesuai role, pesan flash, footer.

function nav_links(?array $user): array
{
    if ($user === null) {
        return [
            ['index.php', 'Beranda'],
            ['pelanggan/menu.php', 'Menu'],
            ['game.php', 'Game'],
            ['login.php', 'Login'],
            ['register.php', 'Register'],
        ];
    }
    switch ($user['role']) {
        case 'customer':
            $qty = 0;
            foreach ($_SESSION['cart'] ?? [] as $line) {
                $qty += (int)$line['qty'];
            }
            return [
                ['index.php', 'Beranda'],
                ['pelanggan/menu.php', 'Menu'],
                ['pelanggan/keranjang.php', 'Keranjang' . ($qty > 0 ? " ($qty)" : '')],
                ['pelanggan/pesanan.php', 'Pesanan Saya'],
                ['game.php', 'Game'],
                ['logout.php', 'Logout'],
            ];
        case 'owner':
            return [
                ['dashboard.php', 'Dashboard'],
                ['laporan.php', 'Laporan'],
                ['admin/kelola_menu.php', 'Menu'],
                ['kasir/index.php', 'Kasir'],
                ['barista/index.php', 'Barista'],
                ['kitchen/index.php', 'Kitchen'],
                ['logout.php', 'Logout'],
            ];
        case 'cashier':
            return [['kasir/index.php', 'Kasir'], ['logout.php', 'Logout']];
        case 'barista':
            return [['barista/index.php', 'Barista'], ['logout.php', 'Logout']];
        case 'kitchen':
            return [['kitchen/index.php', 'Kitchen'], ['logout.php', 'Logout']];
        case 'admin':
            return [
                ['admin/kelola_menu.php', 'Kelola Menu'],
                ['admin/tambah_menu.php', 'Tambah Menu'],
                ['admin/status_menu.php', 'Ketersediaan'],
                ['logout.php', 'Logout'],
            ];
    }
    return [['logout.php', 'Logout']];
}

/**
 * Mulai halaman.
 * $opts: refresh (detik, untuk auto-refresh), body (class tambahan), extra_head (HTML tambahan di <head>)
 */
function page_start(string $title, array $opts = []): void
{
    $user    = current_user();
    $refresh = (int)($opts['refresh'] ?? 0);
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> | Kala Rasa</title>
    <?php if ($refresh > 0): ?>
    <meta http-equiv="refresh" content="<?= $refresh ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
    <?= $opts['extra_head'] ?? '' ?>
</head>

<body class="<?= h($opts['body'] ?? '') ?>">

    <header class="site-header">
        <div class="brand">
            <a href="<?= h(url($user ? (role_home($user['role']) ?? 'index.php') : 'index.php')) ?>">
                <h1>KALA RASA</h1>
            </a>
            <p>Coffee &amp; Bistro</p>
        </div>

        <nav>
            <?php foreach (nav_links($user) as [$path, $label]): ?>
            <a href="<?= h(url($path)) ?>"
                class="<?= basename($path) === $current ? 'active' : '' ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <?php $flashes = flash_pull(); if ($flashes): ?>
    <div class="container flash-wrap">
        <?php foreach ($flashes as [$type, $msg]): ?>
        <div class="alert alert-<?= h($type) ?>"><?= h($msg) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

<?php
}

function page_end(): void
{
    ?>
    <footer class="site-footer">
        <p>&copy; 2026 Kala Rasa Coffee &amp; Bistro</p>
        <p>Good Coffee, Good Mood, Good Moments.</p>
    </footer>

</body>

</html>
<?php
}
