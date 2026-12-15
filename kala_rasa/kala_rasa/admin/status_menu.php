<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['owner', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $set = (int)($_POST['available'] ?? 0) === 1 ? 1 : 0;
    if ($id > 0) {
        db_exec($conn, "UPDATE products SET is_available = ? WHERE id = ?", 'ii', [$set, $id]);
    }
    redirect('admin/status_menu.php');
}

$produk = db_all($conn, "
    SELECT p.id, p.name, p.price, p.is_available, c.name AS category_name
    FROM products p JOIN categories c ON c.id = p.category_id
    ORDER BY c.sort_order, c.name, p.name
");
$grup = [];
foreach ($produk as $p) $grup[$p['category_name']][] = $p;

page_start('Status Ketersediaan Menu');
?>
<main class="container">

    <div class="page-title">
        <h1>Status Ketersediaan Menu</h1>
        <p>Tandai menu yang habis agar pelanggan tidak bisa memesannya.</p>
    </div>

    <?php foreach ($grup as $nama => $list): ?>
    <div class="section">
        <h2><?= h($nama) ?></h2>
        <div class="table-wrap">
            <table>
                <?php foreach ($list as $p): $ada = (int)$p['is_available'] === 1; ?>
                <tr>
                    <td><strong><?= h($p['name']) ?></strong></td>
                    <td class="num"><?= h(rupiah($p['price'])) ?></td>
                    <td><span class="badge badge-<?= $ada ? 'ok' : 'danger' ?>"><?= $ada ? 'Tersedia' : 'Habis' ?></span></td>
                    <td class="num">
                        <form method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="available" value="<?= $ada ? 0 : 1 ?>">
                            <button class="btn btn-sm <?= $ada ? 'btn-danger' : 'btn-ok' ?>" type="submit"><?= $ada ? 'Tandai Habis' : 'Tandai Tersedia' ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <?php endforeach; ?>

    <a class="btn btn-light" href="<?= h(url('admin/kelola_menu.php')) ?>">← Kelola Menu</a>

</main>
<?php page_end(); ?>
