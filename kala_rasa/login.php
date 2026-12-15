<?php
session_start();
require_once "config/database.php";

$error = "";

// Tentukan halaman berdasarkan role
function halamanRole($role) {
    switch ($role) {
        case "owner":
            return "dashboard.php";
        case "cashier":
            return "kasir/index.php";
        case "barista":
            return "barista/index.php";
        case "kitchen":
            return "kitchen/index.php";
        case "customer":
            return "pelanggan/menu.php";
        default:
            return null;
    }
}

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    $tujuan = halamanRole($_SESSION['role']);

    if ($tujuan !== null) {
        header("Location: " . $tujuan);
        exit;
    }

    session_unset();
    session_destroy();
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("
        SELECT users.id, users.name, users.username,
               users.password_hash, users.is_active,
               roles.name AS role_name
        FROM users
        JOIN roles ON users.role_id = roles.id
        WHERE users.username = ?
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $tujuan = halamanRole($user['role_name']);

            if (
                (int)$user['is_active'] === 1 &&
                password_verify($password, $user['password_hash']) &&
                $tujuan !== null
            ) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role_name'];

                $stmt->close();
                header("Location: " . $tujuan);
                exit;
            }
        }

        $stmt->close();
    }

    $error = "Username atau password salah, atau role akun belum memiliki halaman.";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Kala Rasa</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <main class="login-container">
        <div class="login-card">
            <h1>KALA RASA</h1>
            <p class="login-subtitle">Coffee & Bistro</p>

            <h2>Selamat Datang</h2>
            <p>Silakan login ke akun Anda</p>

            <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>

                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>

                <button type="submit" class="login-button">LOGIN</button>
            </form>

            <p>Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
            <a href="index.php" class="back-link">Kembali ke Beranda</a>
        </div>
    </main>
</body>

</html>