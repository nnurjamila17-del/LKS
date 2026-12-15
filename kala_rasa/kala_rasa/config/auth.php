<?php
// Fungsi bersama: session, hak akses, CSRF, format, flash message.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---- Alamat dasar proyek (otomatis, jadi folder boleh diberi nama apa saja) ----
$__root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$__proj = realpath(__DIR__ . '/..') ?: '';
$__root = rtrim(str_replace('\\', '/', $__root), '/');
$__proj = rtrim(str_replace('\\', '/', $__proj), '/');
$__rel  = ($__root !== '' && stripos($__proj, $__root) === 0) ? substr($__proj, strlen($__root)) : '';
define('BASE_URL', rtrim($__rel, '/'));
unset($__root, $__proj, $__rel);

/** Buat URL absolut-di-server dari path relatif proyek, mis. url('login.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

// ---- Role -> halaman utama ----
function role_home(?string $role): ?string
{
    return match ($role) {
        'owner'    => 'dashboard.php',
        'cashier'  => 'kasir/index.php',
        'barista'  => 'barista/index.php',
        'kitchen'  => 'kitchen/index.php',
        'admin'    => 'admin/kelola_menu.php',
        'customer' => 'pelanggan/menu.php',
        default    => null,
    };
}

function current_user(): ?array
{
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        return null;
    }
    return [
        'id'       => (int)$_SESSION['user_id'],
        'name'     => $_SESSION['name'] ?? '',
        'username' => $_SESSION['username'] ?? '',
        'role'     => $_SESSION['role'],
    ];
}

/** Wajib login dan memiliki salah satu role yang diizinkan. */
function require_role(array $roles): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    if (!in_array($user['role'], $roles, true)) {
        $home = role_home($user['role']);
        if ($home === null) {
            $_SESSION = [];
            session_destroy();
            redirect('login.php');
        }
        flash('error', 'Anda tidak memiliki akses ke halaman itu.');
        redirect($home);
    }
    return $user;
}

// ---- CSRF ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/** Hentikan request POST yang tokennya salah. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---- Flash message ----
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
