<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect_by_role($user['role_slug']);
verify_csrf();

$pdo = getDB();
$action = $_POST['action'] ?? '';

if ($action === 'create_task' && $user['role_slug'] === 'admin') {
    $title      = trim($_POST['title'] ?? '');
    $client     = trim($_POST['client_name'] ?? '');
    $category   = trim($_POST['category'] ?? '');
    $instr      = trim($_POST['instructions'] ?? '');
    $emp_id     = (int)($_POST['assigned_employee_id'] ?? 0);
    $mgr_id     = (int)($_POST['assigned_manager_id'] ?? 0);
    $deliv      = max(1, (int)($_POST['deliverables_count'] ?? 1));
    $est_hours  = max(0.5, (float)($_POST['estimated_hours'] ?? 2.0));
    $diff       = min(5, max(1, (int)($_POST['difficulty'] ?? 3)));
    $alloc_date = $_POST['allocation_date'] ?? date('Y-m-d');
    $deadline   = $_POST['deadline'] ?? date('Y-m-d');
    $time_slot  = trim($_POST['time_slot'] ?? '09:00 AM - 06:00 PM');
    $priority   = in_array($_POST['priority'] ?? '', TASK_PRIORITIES, true) ? $_POST['priority'] : 'Normal';
    $risk       = in_array($_POST['risk_level'] ?? '', TASK_RISKS, true) ? $_POST['risk_level'] : 'Low';
    $rate       = max(0, (float)($_POST['rate_per_deliverable'] ?? 0));
    $support    = trim($_POST['supporting_link'] ?? '');
    $drive      = trim($_POST['drive_link'] ?? '');
    $ref_link = trim($_POST['reference_link'] ?? '');

    if ($title === '' || $client === '' || $emp_id <= 0 || $mgr_id <= 0) {
        set_flash('error', 'Please fill in all required task fields.');
        header('Location: ' . BASE_URL . '/admin/tasks.php');
        exit;
    }

    // Workload Collision Detector
    $collisions = detect_task_collisions($emp_id, $deadline, $time_slot);
    if (!empty($collisions)) {
        $codes = implode(', ', array_column($collisions, 'task_code'));
        set_flash('error', "Workload Collision Detected! Employee already has [{$codes}] on {$deadline} ({$time_slot}). Change the date or time slot.");
        header('Location: ' . BASE_URL . '/admin/tasks.php');
        exit;
    }

    $code = generate_task_code();
    $stmt = $pdo->prepare("
        INSERT INTO tasks (
            task_code, title, client_name, category, instructions,
            assigned_employee_id, assigned_manager_id, created_by,
            deliverables_count, estimated_hours, difficulty, allocation_date, deadline, time_slot,
            priority, risk_level, rate_per_deliverable, supporting_link, drive_link, reference_link
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $code, $title, $client, $category, $instr,
        $emp_id, $mgr_id, $user['id'],
        $deliv, $est_hours, $diff, $alloc_date, $deadline, $time_slot,
        $priority, $risk, $rate, $support ?: null, $drive ?: null, $ref_link ?: null
    ]);

    create_notification($emp_id, 'New Task Assigned', "You have been assigned: {$title} ({$code}). Deadline: {$deadline}.", 'task', '/employee/tasks.php');
    create_notification($mgr_id, 'New Task to Monitor', "Task {$code} ({$title}) was allocated under your supervision.", 'task', '/manager/tasks.php');
    log_activity((int)$user['id'], 'Task Created', "Allocated {$code}: {$title}");

    set_flash('success', "Task {$code} allocated successfully.");
    header('Location: ' . BASE_URL . '/admin/tasks.php');
    exit;
}

if ($action === 'update_status' && in_array($user['role_slug'], ['employee', 'admin'], true)) {
    $task_id = (int)($_POST['task_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    if (!in_array($new_status, TASK_STATUSES, true)) {
        set_flash('error', 'Invalid task status selected.');
        header('Location: ' . BASE_URL . '/' . $user['role_slug'] . '/tasks.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? LIMIT 1");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();

    if (!$task || ($user['role_slug'] === 'employee' && (int)$task['assigned_employee_id'] !== (int)$user['id'])) {
        set_flash('error', 'Unauthorized task update.');
        header('Location: ' . BASE_URL . '/' . $user['role_slug'] . '/tasks.php');
        exit;
    }

    $ack_sql = ($new_status === 'Acknowledged' && empty($task['acknowledged_at'])) ? ', acknowledged_at = NOW()' : '';
    $comp_sql = ($new_status === 'Completed') ? ', completed_at = NOW()' : '';
    $pdo->prepare("UPDATE tasks SET status = ? {$ack_sql} {$comp_sql} WHERE id = ?")->execute([$new_status, $task_id]);

    create_notification((int)$task['assigned_manager_id'], 'Task Status Updated', "{$user['full_name']} updated {$task['task_code']} to '{$new_status}'.", 'task', '/manager/tasks.php');
    create_notification((int)$task['created_by'], 'Task Status Updated', "{$task['task_code']} status changed to '{$new_status}'.", 'task', '/admin/tasks.php');
    log_activity((int)$user['id'], 'Status Updated', "{$task['task_code']} changed to {$new_status}");

    set_flash('success', "Task status updated to '{$new_status}'.");
    header('Location: ' . BASE_URL . '/' . $user['role_slug'] . '/tasks.php');
    exit;
}
if ($action === 'edit_task' && $user['role_slug'] === 'admin') {
    $task_id    = (int)($_POST['task_id'] ?? 0);
    $title      = trim($_POST['title'] ?? '');
    $client     = trim($_POST['client_name'] ?? '');
    $category   = trim($_POST['category'] ?? '');
    $instr      = trim($_POST['instructions'] ?? '');
    $emp_id     = (int)($_POST['assigned_employee_id'] ?? 0);
    $mgr_id     = (int)($_POST['assigned_manager_id'] ?? 0);
    $deliv      = max(1, (int)($_POST['deliverables_count'] ?? 1));
    $est_hours  = max(0.5, (float)($_POST['estimated_hours'] ?? 2.0));
    $diff       = min(5, max(1, (int)($_POST['difficulty'] ?? 3)));
    $alloc_date = $_POST['allocation_date'] ?? date('Y-m-d');
    $deadline   = $_POST['deadline'] ?? date('Y-m-d');
    $time_slot  = trim($_POST['time_slot'] ?? '09:00 AM - 06:00 PM');
    $priority   = in_array($_POST['priority'] ?? '', TASK_PRIORITIES, true) ? $_POST['priority'] : 'Normal';
    $risk       = in_array($_POST['risk_level'] ?? '', TASK_RISKS, true) ? $_POST['risk_level'] : 'Low';
    $status     = in_array($_POST['status'] ?? '', TASK_STATUSES, true) ? $_POST['status'] : 'Yet to Start';
    $rate       = max(0, (float)($_POST['rate_per_deliverable'] ?? 0));
    $support    = trim($_POST['supporting_link'] ?? '');
    $drive      = trim($_POST['drive_link'] ?? '');

    if ($task_id <= 0 || $title === '' || $client === '' || $emp_id <= 0 || $mgr_id <= 0) {
        set_flash('error', 'Please fill in all required task fields.');
        header('Location: ' . BASE_URL . '/admin/tasks.php');
        exit;
    }

    // Check collision while excluding the task being edited
    $collisions = detect_task_collisions($emp_id, $deadline, $time_slot, $task_id);
    if (!empty($collisions)) {
        $codes = implode(', ', array_column($collisions, 'task_code'));
        set_flash('error', "Workload Collision Detected! Employee already has [{$codes}] on {$deadline} ({$time_slot}).");
        header('Location: ' . BASE_URL . '/admin/tasks.php');
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE tasks SET
            title = ?, client_name = ?, category = ?, instructions = ?,
            assigned_employee_id = ?, assigned_manager_id = ?,
            deliverables_count = ?, estimated_hours = ?, difficulty = ?,
            allocation_date = ?, deadline = ?, time_slot = ?,
            priority = ?, risk_level = ?, status = ?,
            rate_per_deliverable = ?, supporting_link = ?, drive_link = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $title, $client, $category, $instr,
        $emp_id, $mgr_id,
        $deliv, $est_hours, $diff,
        $alloc_date, $deadline, $time_slot,
        $priority, $risk, $status,
        $rate, $support ?: null, $drive ?: null,
        $task_id
    ]);

    create_notification($emp_id, 'Task Updated', "Admin updated task '{$title}'. Deadline: {$deadline}.", 'task', '/employee/tasks.php');
    create_notification($mgr_id, 'Task Updated', "Admin updated task '{$title}'.", 'task', '/manager/tasks.php');
    log_activity((int)$user['id'], 'Task Updated', "Edited task #{$task_id}: {$title}");

    set_flash('success', "Task '{$title}' updated successfully.");
    header('Location: ' . BASE_URL . '/admin/tasks.php');
    exit;
}
// Manager: Edit own assigned task
if ($action === 'edit_task' && $user['role_slug'] === 'manager') {
    $task_id    = (int)($_POST['task_id'] ?? 0);
    $title      = trim($_POST['title'] ?? '');
    $client     = trim($_POST['client_name'] ?? '');
    $category   = trim($_POST['category'] ?? '');
    $instr      = trim($_POST['instructions'] ?? '');
    $emp_id     = (int)($_POST['assigned_employee_id'] ?? 0);
    $deliv      = max(1, (int)($_POST['deliverables_count'] ?? 1));
    $est_hours  = max(0.5, (float)($_POST['estimated_hours'] ?? 2.0));
    $diff       = min(5, max(1, (int)($_POST['difficulty'] ?? 3)));
    $alloc_date = $_POST['allocation_date'] ?? date('Y-m-d');
    $deadline   = $_POST['deadline'] ?? date('Y-m-d');
    $time_slot  = trim($_POST['time_slot'] ?? '09:00 AM - 06:00 PM');
    $priority   = in_array($_POST['priority'] ?? '', TASK_PRIORITIES, true) ? $_POST['priority'] : 'Normal';
    $risk       = in_array($_POST['risk_level'] ?? '', TASK_RISKS, true) ? $_POST['risk_level'] : 'Low';
    $status     = in_array($_POST['status'] ?? '', TASK_STATUSES, true) ? $_POST['status'] : 'Yet to Start';
    $drive      = trim($_POST['drive_link'] ?? '');
    $ref_link = trim($_POST['reference_link'] ?? '');

    if ($task_id <= 0 || $title === '' || $emp_id <= 0) {
        set_flash('error', 'Please fill in all required task fields.');
        header('Location: ' . BASE_URL . '/manager/assign.php');
        exit;
    }

    // Verify ownership
    $chk = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND assigned_manager_id = ?");
    $chk->execute([$task_id, $user['id']]);
    if (!$chk->fetch()) {
        set_flash('error', 'You do not have permission to edit this task.');
        header('Location: ' . BASE_URL . '/manager/assign.php');
        exit;
    }

    $pdo->prepare("
        UPDATE tasks SET
            title = ?, client_name = ?, category = ?, instructions = ?,
            assigned_employee_id = ?, deliverables_count = ?, estimated_hours = ?,
            difficulty = ?, allocation_date = ?, deadline = ?, time_slot = ?,
            priority = ?, risk_level = ?, status = ?, drive_link = ?, reference_link = ?
        WHERE id = ? AND assigned_manager_id = ?
    ")->execute([
        $title, $client, $category, $instr,
        $emp_id, $deliv, $est_hours,
        $diff, $alloc_date, $deadline, $time_slot,
        $priority, $risk, $status, $drive ?: null,
        $task_id,$ref_link ?: null, $user['id']
    ]);

    create_notification($emp_id, 'Task Updated', "Your manager updated task '{$title}'. Deadline: {$deadline}.", 'task', '/employee/tasks.php');
    log_activity((int)$user['id'], 'Task Updated', "Manager edited task #{$task_id}: {$title}");
    set_flash('success', "Task '{$title}' updated successfully.");
    header('Location: ' . BASE_URL . '/manager/assign.php');
    exit;
}

// Manager: Share/Update Drive Link & Verify Drive Link
if ($action === 'update_drive_verify' && $user['role_slug'] === 'manager') {
    $task_id  = (int)($_POST['task_id'] ?? 0);
    $drive    = trim($_POST['drive_link'] ?? '');
    $verify   = isset($_POST['verify_drive']) ? 1 : 0;

    $chk = $pdo->prepare("SELECT assigned_employee_id, title FROM tasks WHERE id = ? AND assigned_manager_id = ?");
    $chk->execute([$task_id, $user['id']]);
    $row = $chk->fetch();
    if (!$row) {
        set_flash('error', 'Task not found.');
        header('Location: ' . BASE_URL . '/manager/tasks.php');
        exit;
    }

    $pdo->prepare("UPDATE tasks SET drive_link = ? WHERE id = ? AND assigned_manager_id = ?")
        ->execute([$drive ?: null, $task_id, $user['id']]);

    if ($verify && $drive !== '') {
        // Optional note in activity log + notification to employee
        create_notification((int)$row['assigned_employee_id'], 'Drive Link Verified', "Manager verified the Google Drive link for '{$row['title']}'.", 'task', '/employee/tasks.php');
        log_activity((int)$user['id'], 'Drive Link Verified', "Verified Drive link for task #{$task_id}: {$row['title']}");
        set_flash('success', 'Google Drive link saved and verified!');
    } else {
        create_notification((int)$row['assigned_employee_id'], 'Drive Link Shared', "Manager shared/updated the Google Drive link for '{$row['title']}'.", 'task', '/employee/tasks.php');
        set_flash('success', 'Google Drive link updated and shared with the employee.');
    }

    header('Location: ' . BASE_URL . '/manager/tasks.php');
    exit;
}
// Manager: Verify Employee's Submitted Drive Link
if ($action === 'verify_employee_drive' && $user['role_slug'] === 'manager') {
    $task_id       = (int)($_POST['task_id'] ?? 0);
    $submission_id = (int)($_POST['submission_id'] ?? 0);

    $chk = $pdo->prepare("SELECT assigned_employee_id, title FROM tasks WHERE id = ? AND assigned_manager_id = ?");
    $chk->execute([$task_id, $user['id']]);
    $row = $chk->fetch();

    if (!$row || $submission_id <= 0) {
        set_flash('error', 'Submission not found or access denied.');
        header('Location: ' . BASE_URL . '/manager/tasks.php');
        exit;
    }

    $pdo->prepare("UPDATE submissions SET review_status = 'Verified', reviewed_by = ? WHERE id = ? AND task_id = ?")
        ->execute([$user['id'], $submission_id, $task_id]);

    create_notification(
        (int)$row['assigned_employee_id'],
        'Submission Link Verified',
        "Your manager verified the submitted Drive link for '{$row['title']}'.",
        'task',
        '/employee/tasks.php'
    );
    log_activity((int)$user['id'], 'Employee Drive Link Verified', "Verified submission #{$submission_id} link for task #{$task_id}: {$row['title']}");
    set_flash('success', "Employee's submitted Drive link has been verified.");
    header('Location: ' . BASE_URL . '/manager/tasks.php');
    exit;
}
set_flash('error', 'Action not permitted.');
redirect_by_role($user['role_slug']);
