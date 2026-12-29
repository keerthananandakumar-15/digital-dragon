<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('manager');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/manager/review.php');
    exit;
}
verify_csrf();

$pdo = getDB();
$submission_id = (int)($_POST['submission_id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$feedback = trim($_POST['feedback'] ?? '');

if (!in_array($decision, ['Approved', 'Rejected'], true)) {
    set_flash('error', 'Invalid review decision.');
    header('Location: ' . BASE_URL . '/manager/review.php');
    exit;
}
if ($decision === 'Rejected' && $feedback === '') {
    set_flash('error', 'Feedback is required when rejecting a submission.');
    header('Location: ' . BASE_URL . '/manager/review.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT s.*, t.task_code, t.assigned_manager_id, t.rate_per_deliverable, t.created_by
    FROM submissions s JOIN tasks t ON t.id = s.task_id
    WHERE s.id = ? LIMIT 1
");
$stmt->execute([$submission_id]);
$sub = $stmt->fetch();

if (!$sub || (int)$sub['assigned_manager_id'] !== (int)$user['id'] || $sub['review_status'] !== 'Pending') {
    set_flash('error', 'Unauthorized or already reviewed submission.');
    header('Location: ' . BASE_URL . '/manager/review.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $approved_count = ($decision === 'Approved') ? (int)$sub['deliverables_submitted'] : 0;

    $pdo->prepare("UPDATE submissions SET review_status = ? WHERE id = ?")->execute([$decision, $submission_id]);
    $pdo->prepare("
        INSERT INTO submission_reviews (submission_id, manager_id, decision, approved_deliverables, feedback)
        VALUES (?, ?, ?, ?, ?)
    ")->execute([$submission_id, $user['id'], $decision, $approved_count, $feedback ?: null]);

    if ($decision === 'Approved') {
        $rate = (float)$sub['rate_per_deliverable'];
        $total = $approved_count * $rate;
        $pdo->prepare("
            INSERT IGNORE INTO earnings (submission_id, task_id, employee_id, approved_deliverables, rate_per_deliverable, total_amount)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$submission_id, $sub['task_id'], $sub['employee_id'], $approved_count, $rate, $total]);
        $pdo->prepare("UPDATE tasks SET status = 'Completed', completed_at = NOW() WHERE id = ?")->execute([$sub['task_id']]);
    }
    $pdo->commit();

    $msg = $decision === 'Approved'
        ? "Your submission for {$sub['task_code']} was Approved and added to earnings."
        : "Your submission for {$sub['task_code']} was Rejected. Feedback: {$feedback}";
    create_notification((int)$sub['employee_id'], "Submission {$decision}", $msg, 'review', '/employee/submissions.php');
    create_notification((int)$sub['created_by'], "Submission {$decision}", "Manager {$user['full_name']} {$decision} {$sub['task_code']} (v{$sub['version_no']}).", 'review', '/admin/earnings.php');
    log_activity((int)$user['id'], "Submission {$decision}", "{$decision} {$sub['task_code']} submission #{$submission_id}");
    set_flash('success', "Submission marked as {$decision}.");
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Database error while saving review.');
}
header('Location: ' . BASE_URL . '/manager/review.php');
exit;
