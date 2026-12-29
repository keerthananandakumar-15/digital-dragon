<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employee');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/employee/submissions.php');
    exit;
}
verify_csrf();

$pdo = getDB();
$task_id = (int)($_POST['task_id'] ?? 0);
$deliverables = max(1, (int)($_POST['deliverables_submitted'] ?? 1));
$drive_link = trim($_POST['drive_link'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if ($task_id <= 0 || !filter_var($drive_link, FILTER_VALIDATE_URL)) {
    set_flash('error', 'Please select a valid task and provide a valid Google Drive URL.');
    header('Location: ' . BASE_URL . '/employee/submissions.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND assigned_employee_id = ? LIMIT 1");
$stmt->execute([$task_id, $user['id']]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task not found or not assigned to you.');
    header('Location: ' . BASE_URL . '/employee/submissions.php');
    exit;
}

$vStmt = $pdo->prepare("SELECT COALESCE(MAX(version_no), 0) + 1 FROM submissions WHERE task_id = ?");
$vStmt->execute([$task_id]);
$version_no = (int)$vStmt->fetchColumn();

$pdo->prepare("
    INSERT INTO submissions (task_id, employee_id, deliverables_submitted, drive_link, notes, version_no, review_status)
    VALUES (?, ?, ?, ?, ?, ?, 'Pending')
")->execute([$task_id, $user['id'], $deliverables, $drive_link, $notes, $version_no]);

create_notification((int)$task['assigned_manager_id'], 'New Submission for Review', "{$user['full_name']} submitted v{$version_no} for {$task['task_code']}.", 'submission', '/manager/review.php');
create_notification((int)$task['created_by'], 'Submission Received', "{$user['full_name']} submitted work (v{$version_no}) for {$task['task_code']}.", 'submission', '/admin/tasks.php');
log_activity((int)$user['id'], 'Deliverable Submitted', "Submitted v{$version_no} for {$task['task_code']}");

set_flash('success', "Deliverable (v{$version_no}) submitted to your manager for review.");
header('Location: ' . BASE_URL . '/employee/submissions.php');
exit;
