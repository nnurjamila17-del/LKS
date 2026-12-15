<?php
session_start();
require_once "config/database.php";

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$pesan = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $nama === "" || $username === "" ||
        $email === "" || $password === ""
    ) {
        $error = "Lengkapi semua data wajib.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {

        $cek = $conn->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1"
        );
        $cek->bind_param("ss", $username, $email);
        $cek->execute();
        $hasil = $cek->get_result();

        if ($hasil->num_rows > 0) {
            $error = "Username atau email sudah digunakan.";
        } else {

            $role_id = 6;
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users
                (role_id, name, username, email, phone, password_hash)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "isssss",
                $role_id,
                $nama,
                $username,
                $email,
                $phone,
                $hash
            );

            if ($stmt->execute()) {
                $pesan = "Pendaftaran berhasil! Silakan login.";
            } else {
                $error = "Pendaftaran gagal. Silakan coba lagi.";
            }

            $stmt->close();
        }

        $cek->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Kala Rasa</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    .register-card {
        max-width: 480px;
        margin: 40px auto;
        padding: 30px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, .08);
    }

    .register-card input {
        width: 100%;
        padding: 12px;
        margin: 8px 0 16px;
        border: 1px solid #ddd;
        border-radius: 7px;
    }

    .register-card label {
        font-weight: bold;
    }

    .register-card button {
        width: 100%;
        padding: 13px;
        background: #39291f;
        color: white;
        border: none;
        border-radius: 7px;
        cursor: pointer;
    }

    .success-message,
    .error-message {
        padding: 12px;
        margin: 15px 0;
        border-radius: 7px;
    }

    .success-message {
        background: #dff5e5;
        color: #176b35;
    }

    .error-message {
        background: #ffe5e5;
        color: #a00000;
    }
    </style>
</head>

<body>
    <main class="register-card">
        <h1>KALA RASA</h1>
        <h2>Daftar Pelanggan</h2>
        <p>Buat akun untuk menikmati menu Kala Rasa.</p>

        <?php if ($pesan): ?>
        <div class="success-message">
            <?= htmlspecialchars($pesan) ?>
            <a href="login.php">Login sekarang</a>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <label>Nama Lengkap</label>
            <input type="text" name="name" required>

            <label>Username</label>
            <input type="text" name="username" maxlength="50" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Nomor HP</label>
            <input type="tel" name="phone" maxlength="20">

            <label>Password</label>
            <input type="password" name="password" minlength="8" required>

            <button type="submit">DAFTAR SEKARANG</button>
        </form>

        <p>Sudah punya akun? <a href="login.php">Login</a></p>
        <a href="index.php">Kembali ke Beranda</a>
    </main>
</body>

</html>