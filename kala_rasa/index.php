<?php
require_once "config/database.php";

$menu = $conn->query("
    SELECT id, name, description, price
    FROM products
    WHERE is_available = 1
    ORDER BY id DESC
    LIMIT 6
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kala Rasa | Coffee & Bistro</title>

    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: Arial, sans-serif;
        background: #faf6f0;
        color: #39291f;
    }

    header {
        background: #39291f;
        padding: 20px 8%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .logo {
        color: #f4d7b5;
        font-size: 25px;
        font-weight: bold;
        letter-spacing: 3px;
    }

    nav {
        display: flex;
        gap: 22px;
        flex-wrap: wrap;
    }

    nav a {
        color: white;
        text-decoration: none;
        font-size: 14px;
    }

    nav a:hover {
        color: #e8bc91;
    }

    .hero {
        min-height: 480px;
        padding: 80px 8%;
        display: flex;
        align-items: center;
        background:
            linear-gradient(90deg, rgba(35, 22, 15, .9), rgba(35, 22, 15, .3)),
            url("https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=1600") center/cover;
        color: white;
    }

    .hero-content {
        max-width: 600px;
    }

    .hero h1 {
        font-size: clamp(38px, 6vw, 65px);
        margin-bottom: 20px;
    }

    .hero p {
        line-height: 1.8;
        margin-bottom: 28px;
        color: #f0e5da;
    }

    .btn {
        display: inline-block;
        background: #b98253;
        color: white;
        padding: 14px 25px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
    }

    .btn:hover {
        background: #8a5935;
    }

    section {
        padding: 65px 8%;
    }

    .section-title {
        text-align: center;
        margin-bottom: 35px;
    }

    .section-title h2 {
        font-size: 32px;
        margin-bottom: 10px;
    }

    .section-title p {
        color: #806b5b;
    }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 22px;
    }

    .menu-card {
        background: white;
        border-radius: 15px;
        padding: 24px;
        box-shadow: 0 5px 20px #39291f12;
    }

    .menu-card h3 {
        margin-bottom: 10px;
    }

    .menu-card p {
        color: #806b5b;
        line-height: 1.6;
        margin-bottom: 15px;
    }

    .price {
        color: #8b5e3c;
        font-weight: bold;
        font-size: 18px;
    }

    .game-section {
        background: linear-gradient(120deg, #39291f, #805333);
        color: white;
        border-radius: 22px;
        max-width: 1100px;
        margin: 20px auto;
        padding: 45px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 30px;
    }

    .game-content {
        max-width: 550px;
    }

    .game-label {
        color: #f0c99f;
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 3px;
    }

    .game-content h2 {
        font-size: 38px;
        margin: 15px 0;
    }

    .game-content p {
        line-height: 1.8;
        color: #f1e3d5;
        margin-bottom: 25px;
    }

    .game-button {
        display: inline-block;
        padding: 14px 25px;
        border-radius: 9px;
        background: #f0c99f;
        color: #39291f;
        text-decoration: none;
        font-weight: bold;
    }

    .game-button:hover {
        background: white;
    }

    .game-cards {
        display: grid;
        grid-template-columns: repeat(2, 85px);
        gap: 12px;
        transform: rotate(-7deg);
    }

    .game-card {
        height: 105px;
        display: grid;
        place-items: center;
        background: #f7e8d7;
        border-radius: 13px;
        font-size: 38px;
    }

    .about {
        text-align: center;
        line-height: 1.9;
        max-width: 750px;
        margin: auto;
    }

    footer {
        background: #39291f;
        color: white;
        padding: 30px;
        text-align: center;
    }

    @media(max-width:650px) {
        header {
            padding: 20px;
        }

        .game-section {
            margin: 15px;
            padding: 30px 22px;
            flex-direction: column;
            align-items: flex-start;
        }

        .game-content h2 {
            font-size: 29px;
        }

        .game-cards {
            align-self: center;
        }
    }
    </style>
</head>

<body>

    <header>
        <div class="logo">KALA RASA</div>

        <nav>
            <a href="index.php">Beranda</a>
            <a href="#menu">Menu</a>
            <a href="#tentang">Tentang</a>
            <a href="pelanggan/menu.php">Pesan</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-content">
            <h1>Temukan Rasa, Nikmati Cerita.</h1>

            <p>
                Selamat datang di Kala Rasa Coffee & Bistro.
                Nikmati kopi pilihan, minuman spesial, dan makanan
                lezat dalam suasana yang nyaman.
            </p>

            <a href="pelanggan/menu.php" class="btn">
                LIHAT MENU →
            </a>
        </div>
    </section>

    <section id="menu">
        <div class="section-title">
            <h2>Menu Pilihan Kami</h2>
            <p>Temukan favoritmu di Kala Rasa.</p>
        </div>

        <div class="menu-grid">
            <?php if ($menu && $menu->num_rows > 0): ?>
            <?php while ($item = $menu->fetch_assoc()): ?>
            <div class="menu-card">
                <h3><?= htmlspecialchars($item['name']) ?></h3>

                <p>
                    <?= htmlspecialchars($item['description'] ?? 'Pilihan spesial Kala Rasa.') ?>
                </p>

                <div class="price">
                    Rp <?= number_format($item['price'], 0, ',', '.') ?>
                </div>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <p>Menu sedang disiapkan.</p>
            <?php endif; ?>
        </div>

        <div style="text-align:center;margin-top:35px">
            <a href="pelanggan/menu.php" class="btn">LIHAT SEMUA MENU</a>
        </div>
    </section>

    <section class="game-section">
        <div class="game-content">
            <span class="game-label">SPECIAL GAME • KALA RASA</span>

            <h2>☕ COFFEE MATCH</h2>

            <p>
                Uji ingatanmu dalam permainan mencocokkan kartu
                bertema kopi. Kumpulkan poin dan raih kesempatan
                mendapatkan voucher diskon spesial!
            </p>

            <a href="game.php" class="game-button">
                MAIN SEKARANG →
            </a>
        </div>

        <div class="game-cards">
            <div class="game-card">☕</div>
            <div class="game-card">🧋</div>
            <div class="game-card">🥤</div>
            <div class="game-card">🍰</div>
        </div>
    </section>

    <section id="tentang">
        <div class="section-title">
            <h2>Tentang Kala Rasa</h2>
        </div>

        <div class="about">
            Kala Rasa Coffee & Bistro hadir sebagai tempat
            menikmati kopi, makanan, dan momen bersama.
            Kami mengutamakan rasa, kenyamanan, dan pelayanan
            terbaik untuk setiap pelanggan.
        </div>
    </section>

    <footer>
        <h3>KALA RASA COFFEE & BISTRO</h3>
        <p style="margin-top:10px">
            &copy; 2026 Kala Rasa. All Rights Reserved.
        </p>
    </footer>

</body>

</html>