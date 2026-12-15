<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['owner', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'delete' && $id > 0) {
        db_exec($conn, "DELETE FROM products WHERE id = ?", 'i', [$id]);
        flash('success', 'Menu dihapus. Riwayat pesanan lama tetap tersimpan.');
    } elseif ($aksi === 'toggle' && $id > 0) {
        db_exec($conn, "UPDATE products SET is_available = 1 - is_available WHERE id = ?", 'i', [$id]);
        flash('success', 'Status ketersediaan diubah.');
    } elseif ($aksi === 'add_category') {
        $nama = trim($_POST['category_name'] ?? '');
        if ($nama === '' || mb_strlen($nama) > 60) {
            flash('error', 'Nama kategori wajib diisi (maks. 60 karakter).');
        } else {
            try {
                db_exec($conn, "INSERT INTO categories (name, sort_order) VALUES (?, 99)", 's', [$nama]);
                flash('success', 'Kategori ditambahkan.');
            } catch (mysqli_sql_exception $e) {
                flash('error', 'Kategori dengan nama itu sudah ada.');
            }
        }
    }
    redirect('admin/kelola_menu.php');
}

$produk = db_all($conn, "
    SELECT p.*, c.name AS category_name
    FROM products p JOIN categories c ON c.id = p.category_id
    ORDER BY c.sort_order, c.name, p.name
");

page_start('Kelola Menu');
?>
<main class="container">

    <div class="page-title">
        <h1>Kelola Menu</h1>
        <p>Tambah, ubah, atau hapus menu. Perubahan langsung tampil di halaman pelanggan.</p>
    </div>

    <p>
        <a class="btn btn-brown" href="<?= h(url('admin/tambah_menu.php')) ?>">+ Tambah Menu</a>
        <a class="btn btn-light" href="<?= h(url('admin/status_menu.php')) ?>">Status Ketersediaan</a>
    </p>

    <div class="table-wrap section">
        <table>
            <tr><th>Menu</th><th>Kategori</th><th>Dibuat oleh</th><th class="num">Harga</th><th>Status</th><th>Aksi</th></tr>
            <?php foreach ($produk as $p): ?>
            <tr>
                <td><strong><?= h($p['name']) ?></strong><br><span class="meta"><?= h($p['description']) ?></span></td>
                <td><?= h($p['category_name']) ?></td>
                <td><?= $p['station'] === 'barista' ? 'Barista' : 'Kitchen' ?></td>
                <td class="num"><?= h(rupiah($p['price'])) ?></td>
                <td><span class="badge badge-<?= (int)$p['is_available'] ? 'ok' : 'danger' ?>"><?= (int)$p['is_available'] ? 'Tersedia' : 'Habis' ?></span></td>
                <td>
                    <div class="card-actions" style="margin:0">
                        <a class="btn btn-light btn-sm" href="<?= h(url('admin/tambah_menu.php?id=' . (int)$p['id'])) ?>">Ubah</a>
                        <form method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-light btn-sm" type="submit"><?= (int)$p['is_available'] ? 'Tandai Habis' : 'Tandai Tersedia' ?></button>
                        </form>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Hapus menu ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$produk): ?><tr><td colspan="6" class="meta">Belum ada menu.</td></tr><?php endif; ?>
        </table>
    </div>

    <div class="card" style="max-width:420px">
        <h3>Tambah Kategori</h3>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <input type="text" name="category_name" maxlength="60" placeholder="mis. Minuman Dingin" required>
            <button class="btn" type="submit">Simpan Kategori</button>
        </form>
    </div>

</main>
<?php page_end(); ?>
