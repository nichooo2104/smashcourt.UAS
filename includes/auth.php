<?php
/**
 * Autentikasi Pengguna & Manajemen Sesi
 */

function current_user(): ?array
{
    static $cachedUser = null;
    static $loaded = false;

    if ($loaded) {
        return $cachedUser;
    }
    $loaded = true;

    $pdo = get_pdo();

    if (empty($_SESSION['user_id']) && !empty($_COOKIE['smashcourt_remember'])) {
        $token = $_COOKIE['smashcourt_remember'];
        $stmt = $pdo->prepare("SELECT id FROM users WHERE remember_token = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        if ($row) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$row['id'];
        }
    }

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT u.*, r.name AS role_name, r.slug AS role_slug
                           FROM users u
                           JOIN roles r ON r.id = u.role_id
                           WHERE u.id = ? AND u.is_active = 1
                           LIMIT 1");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    unset($user['password'], $user['remember_token']);
    $cachedUser = $user;
    return $cachedUser;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        if (is_ajax_request()) {
            json_response(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect('modules/auth/login.php');
    }
    return $user;
}

function attempt_login(PDO $pdo, string $email, string $password, bool $remember = false): array
{
    $stmt = $pdo->prepare("SELECT u.*, r.slug AS role_slug, r.name AS role_name
                           FROM users u
                           JOIN roles r ON r.id = u.role_id
                           WHERE u.email = ? LIMIT 1");
    $stmt->execute([trim(strtolower($email))]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['ok' => false, 'error' => 'Email atau kata sandi salah.'];
    }

    if ((int)$user['is_active'] !== 1) {
        return ['ok' => false, 'error' => 'Akun Anda sedang dinonaktifkan. Hubungi pengelola GOR.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    if ($remember) {
        $rawToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $rawToken);
        $upd = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $upd->execute([$hashedToken, $user['id']]);
        setcookie('smashcourt_remember', $rawToken, [
            'expires'  => time() + (86400 * 14),
            'path'     => '/smashcourt/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    return ['ok' => true, 'user' => $user];
}

function logout_user(PDO $pdo): void
{
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([(int)$_SESSION['user_id']]);
    }

    setcookie('smashcourt_remember', '', [
        'expires'  => time() - 3600,
        'path'     => '/smashcourt/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

