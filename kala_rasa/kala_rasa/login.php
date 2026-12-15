<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/layout.php';

$error = "";

// Jika sudah login, arahkan sesuai role
$sudah = current_user();
if ($sudah !== null) {
    $tujuan = role_home($sudah['role']);
    if ($tujuan !== null) {
        redirect($tujuan);
    }
    $_SESSION = [];
    session_destroy();
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_verify();

    // Batasi percobaan: maksimal 5 kali gagal, lalu tunggu 60 detik
    $blokirSampai = $_SESSION['login_block_until'] ?? 0;
    if ($blokirSampai > time()) {
        $error = "Terlalu banyak percobaan gagal. Coba lagi dalam " . ($blokirSampai - time()) . " detik.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = db_one($conn, "
            SELECT users.id, users.name, users.username,
                   users.password_hash, users.is_active,
                   roles.name AS role_name
            FROM users
            JOIN roles ON users.role_id = roles.id
            WHERE users.username = ?
            LIMIT 1
        ", 's', [$username]);

        if (
            $user !== null &&
            (int)$user['is_active'] === 1 &&
            password_verify($password, $user['password_hash']) &&
            role_home($user['role_name']) !== null
        ) {
            $keranjang = $_SESSION['cart'] ?? [];   // pertahankan keranjang tamu
            session_regenerate_id(true);
            $_SESSION = [];
            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['name']     = $user['name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role_name'];
            if ($user['role_name'] === 'customer' && $keranjang) {
                $_SESSION['cart'] = $keranjang;
            }
            redirect(role_home($user['role_name']));
        }

        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) {
            $_SESSION['login_block_until'] = time() + 60;
            $_SESSION['login_fail'] = 0;
        }
        $error = "Username atau password salah, atau akun tidak aktif.";
    }
}

page_start('Login');
?>
<main class="login-container">
    <div class="login-card">
        <h1>KALA RASA</h1>
        <p class="login-subtitle">Coffee &amp; Bistro</p>

        <h2>Selamat Datang</h2>
        <p>Silakan login ke akun Anda</p>

        <?php if ($error): ?>
        <div class="error-message"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= h(url('login.php')) ?>">
            <?= csrf_field() ?>
            <label>Username</label>
            <input type="text" name="username" placeholder="Masukkan username" required autofocus>

            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>

            <button type="submit" class="login-button">LOGIN</button>
        </form>

        <p style="margin-top:16px">Belum punya akun? <a href="<?= h(url('register.php')) ?>">Daftar sekarang</a></p>
        <a href="<?= h(url('index.php')) ?>" class="back-link">Kembali ke Beranda</a>
    </div>
</main>
<?php page_end(); ?>
