<?php
// ============================================================
// cms-3847567435897/includes/auth.php
// ============================================================

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';

function auth_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function auth_check(): void {
    auth_start();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . CMS_URL . '/login.php');
        exit;
    }
    if (isset($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
        auth_logout();
        header('Location: ' . CMS_URL . '/login.php?timeout=1');
        exit;
    }
    $_SESSION['last_active'] = time();
}

function auth_login(string $username, string $password): bool {
    auth_start();
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE username = ? AND isActive = 1 LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['passwordHash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']       = $user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_role']     = $user['role'];
        $_SESSION['last_active']    = time();
        $pdo->prepare('UPDATE admin_users SET lastLogin = NOW() WHERE id = ?')->execute([$user['id']]);
        return true;
    }
    return false;
}

function auth_logout(): void {
    auth_start();
    $_SESSION = [];
    session_destroy();
}

function auth_user(): array {
    return [
        'id'       => $_SESSION['admin_id']       ?? 0,
        'username' => $_SESSION['admin_username'] ?? '',
        'role'     => $_SESSION['admin_role']     ?? '',
    ];
}

function is_superadmin(): bool {
    return ($_SESSION['admin_role'] ?? '') === 'superadmin';
}

function csrf_token(): string {
    auth_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_verify(): void {
    if (!(hash_equals($_SESSION['csrf_token'] ?? '', $_GET['csrf_token'] ?? '')  || hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '') )) {
        http_response_code(403);
        die('CSRF verification failed.');
    }
}
