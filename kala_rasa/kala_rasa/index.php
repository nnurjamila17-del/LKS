<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/layout.php';

// Menu favorit diambil dari database (hanya yang tersedia)
$favorit = db_all($conn, "
    SELECT name, description, image_url
    FROM products
    WHERE is_available = 1
    ORDER BY (image_url IS NULL), id
    LIMIT 3
");

page_start('Coffee & Bistro');
?>
<main>

    <section class="hero">
        <div class="hero-content">
            <p>WELCOME TO KALA RASA</p>
            <h2>Setiap Tegukan Punya Cerita.</h2>
            <p>Nikmati suasana nyaman, kopi pilihan, dan hidangan lezat bersama Kala Rasa Coffee &amp; Bistro.</p>

            <div class="hero-cta">
                <a href="<?= h(url('pelanggan/menu.php')) ?>" class="btn">Lihat Menu Kami</a>
                <a href="<?= h(url('game.php')) ?>" class="btn btn-brown">Main Game, Dapat Diskon</a>
            </div>
        </div>

        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=1000"
                alt="Secangkir kopi Kala Rasa">
        </div>
    </section>

    <section class="section-menu">
        <h2>Favorit Kala Rasa</h2>
        <p>Temukan pilihan favorit untuk menemani harimu.</p>

        <div class="menu-grid">
            <?php foreach ($favorit as $p): ?>
            <div class="menu-card">
                <?php if ($p['image_url']): ?>
                <img class="thumb" src="<?= h($p['image_url']) ?>" alt="<?= h($p['name']) ?>">
                <?php else: ?>
                <div class="thumb-empty">☕</div>
                <?php endif; ?>
                <div class="body">
                    <h3><?= h($p['name']) ?></h3>
                    <p><?= h($p['description']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <p style="margin-top:26px">
            <a href="<?= h(url('pelanggan/menu.php')) ?>" class="btn">Jelajahi Semua Menu</a>
        </p>
    </section>

    <section class="about">
        <h2>Tentang Kala Rasa</h2>
        <p>Kala Rasa adalah tempat untuk menikmati kopi, makanan, dan momen kebersamaan dalam suasana nyaman.</p>
    </section>

</main>
<?php page_end(); ?>
