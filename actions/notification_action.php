<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/' . $user['role_slug'] . '/notifications.php');
    exit;
}
verify_csrf();

$pdo = getDB();
if (($_POST['action'] ?? 'mark_all') === 'mark_one') {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([(int)($_POST['id'] ?? 0), $user['id']]);
} else {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user['id']]);
}
set_flash('success', 'Notifications marked as read.');
header('Location: ' . BASE_URL . '/' . $user['role_slug'] . '/notifications.php');
exit;
