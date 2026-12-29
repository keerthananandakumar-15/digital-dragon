<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect_by_role($user['role_slug']);
verify_csrf();

$pdo = getDB();
$task_id = (int)($_POST['task_id'] ?? 0);
$revised_date = trim($_POST['revised_date'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if ($task_id <= 0 || $revised_date === '' || $reason === '') {
    set_flash('error', 'Please provide both a revised date and a postponement reason.');
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? LIMIT 1");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found.');
    redirect_by_role($user['role_slug']);
}

if ($user['role_slug'] === 'employee' && (int)$task['assigned_employee_id'] !== (int)$user['id']) {
    set_flash('error', 'Unauthorized action.');
    redirect_by_role($user['role_slug']);
}

$orig_date = $task['postponed_from_date'] ?: $task['deadline'];
$pdo->prepare("
    UPDATE tasks
    SET status = 'Postponed',
        postponed_from_date = ?,
        postponed_to_date = ?,
        deadline = ?,
        postponed_reason = ?
    WHERE id = ?
")->execute([$orig_date, $revised_date, $revised_date, $reason, $task_id]);

$msg = "{$user['full_name']} postponed '{$task['title']}' ({$task['deliverables_count']} deliverables) from {$orig_date} to {$revised_date}. Reason: {$reason}";
create_notification((int)$task['assigned_manager_id'], 'Task Postponed', $msg, 'task', '/manager/tasks.php');
create_notification((int)$task['created_by'], 'Task Postponed', $msg, 'task', '/admin/tasks.php');
log_activity((int)$user['id'], 'Task Postponed', $msg);

set_flash('success', "Task postponed to {$revised_date}. Weekly planner and risk calculations updated.");
header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
