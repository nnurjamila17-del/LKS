<?php
// Tambah menu baru, atau ubah menu bila ada ?id=
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['owner', 'admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$kategori = db_all($conn, "SELECT id, name FROM categories ORDER BY sort_order, name");

$data = ['category_id' => $kategori[0]['id'] ?? 0, 'name' => '', 'description' => '', 'price' => '',
         'image_url' => '', 'station' => 'barista', 'is_available' => 1];

if ($id > 0) {
    $ada = db_one($conn, "SELECT * FROM products WHERE id = ?", 'i', [$id]);
    if ($ada === null) {
        flash('error', 'Menu tidak ditemukan.');
        redirect('admin/kelola_menu.php');
    }
    $data = array_merge($data, $ada);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data['category_id']  = (int)($_POST['category_id'] ?? 0);
    $data['name']         = trim($_POST['name'] ?? '');
    $data['description']  = trim($_POST['description'] ?? '');
    $data['price']        = trim($_POST['price'] ?? '');
    $data['image_url']    = trim($_POST['image_url'] ?? '');
    $data['station']      = ($_POST['station'] ?? '') === 'kitchen' ? 'kitchen' : 'barista';
    $data['is_available'] = isset($_POST['is_available']) ? 1 : 0;

    $katAda = db_one($conn, "SELECT id FROM categories WHERE id = ?", 'i', [$data['category_id']]);

    if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
        $error = 'Nama menu wajib diisi (maks. 100 karakter).';
    } elseif (!ctype_digit($data['price']) || (int)$data['price'] > 10000000) {
        $error = 'Harga harus berupa angka bulat (rupiah), tanpa titik atau koma.';
    } elseif ($katAda === null) {
        $error = 'Pilih kategori yang valid.';
    } elseif ($data['image_url'] !== '' && !preg_match('#^https?://#i', $data['image_url'])) {
        $error = 'URL gambar harus diawali http:// atau https://.';
    } else {
        $gambar = $data['image_url'] === '' ? null : $data['image_url'];
        $deskripsi = mb_substr($data['description'], 0, 255);
        if ($id > 0) {
            db_exec(
                $conn,
                "UPDATE products SET category_id=?, name=?, description=?, price=?, image_url=?, station=?, is_available=? WHERE id=?",
                'ississii',
                [$data['category_id'], $data['name'], $deskripsi, (int)$data['price'], $gambar, $data['station'], $data['is_available'], $id]
            );
            flash('success', 'Menu diperbarui.');
        } else {
            db_exec(
                $conn,
                "INSERT INTO products (category_id, name, description, price, image_url, station, is_available) VALUES (?,?,?,?,?,?,?)",
                'ississi',
                [$data['category_id'], $data['name'], $deskripsi, (int)$data['price'], $gambar, $data['station'], $data['is_available']]
            );
            flash('success', 'Menu baru ditambahkan.');
        }
        redirect('admin/kelola_menu.php');
    }
}

page_start($id > 0 ? 'Ubah Menu' : 'Tambah Menu');
?>
<main class="container">

    <div class="page-title">
        <h1><?= $id > 0 ? 'Ubah Menu' : 'Tambah Menu' ?></h1>
        <p>Menu yang tersedia akan langsung muncul di halaman pelanggan.</p>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

    <form method="POST" class="card" style="max-width:680px">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <label>Nama Menu</label>
        <input type="text" name="name" maxlength="100" value="<?= h($data['name']) ?>" required>

        <label>Deskripsi</label>
        <textarea name="description" rows="2" maxlength="255"><?= h($data['description']) ?></textarea>

        <div class="form-row">
            <div>
                <label>Harga (Rp)</label>
                <input type="number" name="price" min="0" step="500" value="<?= h($data['price']) ?>" required>
            </div>
            <div>
                <label>Kategori</label>
                <select name="category_id">
                    <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k['id'] ?>" <?= (int)$data['category_id'] === (int)$k['id'] ? 'selected' : '' ?>><?= h($k['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label>Dibuat oleh</label>
        <select name="station">
            <option value="barista" <?= $data['station'] === 'barista' ? 'selected' : '' ?>>Barista (minuman)</option>
            <option value="kitchen" <?= $data['station'] === 'kitchen' ? 'selected' : '' ?>>Kitchen (makanan)</option>
        </select>

        <label>URL Gambar (opsional)</label>
        <input type="url" name="image_url" value="<?= h($data['image_url']) ?>" placeholder="https://...">

        <label style="font-weight:normal">
            <input type="checkbox" name="is_available" value="1" <?= (int)$data['is_available'] ? 'checked' : '' ?>> Tersedia untuk dipesan
        </label>

        <div class="card-actions">
            <button class="btn btn-brown" type="submit">Simpan</button>
            <a class="btn btn-light" href="<?= h(url('admin/kelola_menu.php')) ?>">Batal</a>
        </div>
    </form>

</main>
<?php page_end(); ?>
