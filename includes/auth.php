<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Security Error: Invalid or expired CSRF token.');
    }
}

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role_slug']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT u.*, r.name AS role_name, r.slug AS role_slug
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.id = ? AND u.status = 'active'
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        return null;
    }
    return $user;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        header('Location: ' . BASE_URL . '/login.php?error=Please+log+in+to+continue');
        exit;
    }
    return $user;
}

function require_role(string|array $allowed_roles): array {
    $user = require_login();
    $roles = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    if (!in_array($user['role_slug'], $roles, true)) {
        header('Location: ' . BASE_URL . '/dashboard.php?error=Access+denied');
        exit;
    }
    return $user;
}

function redirect_by_role(string $role_slug): void {
    switch ($role_slug) {
        case 'admin':    header('Location: ' . BASE_URL . '/admin/dashboard.php'); break;
        case 'manager':  header('Location: ' . BASE_URL . '/manager/dashboard.php'); break;
        case 'employee': header('Location: ' . BASE_URL . '/employee/dashboard.php'); break;
        default:         header('Location: ' . BASE_URL . '/login.php');
    }
    exit;
}
