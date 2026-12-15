<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/layout.php';

// Sudah login -> ke halaman sesuai role
$sudah = current_user();
if ($sudah !== null && role_home($sudah['role']) !== null) {
    redirect(role_home($sudah['role']));
}

$pesan = "";
$error = "";
$old = ['name' => '', 'username' => '', 'email' => '', 'phone' => ''];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_verify();

    $nama     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $old = ['name' => $nama, 'username' => $username, 'email' => $email, 'phone' => $phone];

    if ($nama === "" || $username === "" || $email === "" || $password === "") {
        $error = "Lengkapi semua data wajib.";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $error = "Username 3-50 karakter: huruf, angka, titik, atau garis bawah.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {
        $ada = db_one($conn, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1", 'ss', [$username, $email]);
        $role = db_one($conn, "SELECT id FROM roles WHERE name = 'customer' LIMIT 1");

        if ($ada !== null) {
            $error = "Username atau email sudah digunakan.";
        } elseif ($role === null) {
            $error = "Role pelanggan belum tersedia. Import ulang database.sql.";
        } else {
            try {
                db_exec(
                    $conn,
                    "INSERT INTO users (role_id, name, username, email, phone, password_hash)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    'isssss',
                    [(int)$role['id'], $nama, $username, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]
                );
                $pesan = "Pendaftaran berhasil! Silakan login.";
                $old = ['name' => '', 'username' => '', 'email' => '', 'phone' => ''];
            } catch (mysqli_sql_exception $e) {
                $error = "Pendaftaran gagal. Silakan coba lagi.";
            }
        }
    }
}

page_start('Register');
?>
<main class="login-container">
    <div class="register-card">
        <h1>KALA RASA</h1>
        <h2>Daftar Pelanggan</h2>
        <p>Buat akun untuk memesan dan ikut game berhadiah.</p>

        <?php if ($pesan): ?>
        <div class="success-message">
            <?= h($pesan) ?> <a href="<?= h(url('login.php')) ?>">Login sekarang</a>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="error-message"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <label>Nama Lengkap</label>
            <input type="text" name="name" value="<?= h($old['name']) ?>" required>

            <label>Username</label>
            <input type="text" name="username" maxlength="50" value="<?= h($old['username']) ?>" required>

            <label>Email</label>
            <input type="email" name="email" value="<?= h($old['email']) ?>" required>

            <label>Nomor HP</label>
            <input type="tel" name="phone" maxlength="20" value="<?= h($old['phone']) ?>">

            <label>Password (min. 8 karakter)</label>
            <input type="password" name="password" minlength="8" required>

            <button type="submit">DAFTAR SEKARANG</button>
        </form>

        <p style="margin-top:16px">Sudah punya akun? <a href="<?= h(url('login.php')) ?>">Login</a></p>
        <a href="<?= h(url('index.php')) ?>">Kembali ke Beranda</a>
    </div>
</main>
<?php page_end(); ?>
