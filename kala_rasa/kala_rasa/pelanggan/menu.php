<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = current_user();
$isCustomer = $user !== null && $user['role'] === 'customer';

$cat = (int)($_GET['cat'] ?? 0);
$q   = trim($_GET['q'] ?? '');

$kategori = db_all($conn, "SELECT id, name FROM categories ORDER BY sort_order, name");

$sql = "SELECT p.*, c.name AS category_name
        FROM products p JOIN categories c ON c.id = p.category_id
        WHERE 1 = 1";
$types = '';
$params = [];
if ($cat > 0) {
    $sql .= " AND p.category_id = ?";
    $types .= 'i';
    $params[] = $cat;
}
if ($q !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $types .= 'ss';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
$sql .= " ORDER BY c.sort_order, p.is_available DESC, p.name";
$produk = db_all($conn, $sql, $types, $params);

$icons = [1 => '☕', 2 => '🧋', 3 => '🍛', 4 => '🍰'];

page_start('Menu');
?>
<main class="container">

    <div class="page-title">
        <h1>Menu Kala Rasa</h1>
        <p>Pilih menu favoritmu<?= $isCustomer ? ', lalu masukkan ke keranjang.' : '.' ?></p>
    </div>

    <form method="GET" class="filters">
        <div style="flex:1">
            <label>Cari menu</label>
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="mis. latte">
        </div>
        <?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
        <button class="btn" type="submit">Cari</button>
    </form>

    <div class="chips">
        <a class="chip <?= $cat === 0 ? 'active' : '' ?>" href="?<?= h(http_build_query(['q' => $q])) ?>">Semua</a>
        <?php foreach ($kategori as $k): ?>
        <a class="chip <?= $cat === (int)$k['id'] ? 'active' : '' ?>"
            href="?<?= h(http_build_query(['cat' => $k['id'], 'q' => $q])) ?>"><?= h($k['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$produk): ?>
    <div class="empty">Menu tidak ditemukan.</div>
    <?php endif; ?>

    <div class="menu-grid">
        <?php foreach ($produk as $p): $ada = (int)$p['is_available'] === 1; ?>
        <div class="menu-card <?= $ada ? '' : 'soldout' ?>">
            <?php if ($p['image_url']): ?>
            <img class="thumb" src="<?= h($p['image_url']) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
            <?php else: ?>
            <div class="thumb-empty"><?= $icons[(int)$p['category_id']] ?? '☕' ?></div>
            <?php endif; ?>

            <div class="body">
                <span class="meta"><?= h($p['category_name']) ?></span>
                <h3><?= h($p['name']) ?></h3>
                <p><?= h($p['description']) ?></p>
                <div class="price"><?= h(rupiah($p['price'])) ?></div>

                <?php if (!$ada): ?>
                <span class="badge badge-danger">Habis</span>
                <?php elseif ($isCustomer): ?>
                <form method="POST" action="<?= h(url('pelanggan/keranjang.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="back" value="<?= h($_SERVER['REQUEST_URI'] ?? '') ?>">
                    <button class="btn btn-brown btn-sm" type="submit">+ Tambah ke Keranjang</button>
                </form>
                <?php elseif ($user === null): ?>
                <a class="btn btn-light btn-sm" href="<?= h(url('login.php')) ?>">Login untuk memesan</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</main>
<?php page_end(); ?>
