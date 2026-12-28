<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
verify_csrf();

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: ' . BASE_URL . '/login.php?error=Please+enter+a+valid+email+and+password');
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    header('Location: ' . BASE_URL . '/login.php?error=Invalid+email+or+password');
    exit;
}
if ($user['status'] !== 'active') {
    header('Location: ' . BASE_URL . '/login.php?error=Your+account+is+inactive.+Contact+Admin.');
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['role_slug'] = $user['role_slug'];
$_SESSION['full_name'] = $user['full_name'];

$pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);
log_activity((int)$user['id'], 'Login', 'User logged in as ' . $user['role_slug']);
redirect_by_role($user['role_slug']);
