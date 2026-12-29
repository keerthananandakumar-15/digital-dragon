<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = getDB();
$filename = 'digital_dragon_payroll_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
$output = fopen('php://output', 'w');
fputcsv($output, ['Task Code', 'Task Title', 'Employee Name', 'Employee Email', 'Approved Deliverables', 'Rate Per Deliverable (INR)', 'Total Amount (INR)', 'Recorded Date']);

$rows = $pdo->query("
    SELECT t.task_code, t.title, u.full_name, u.email,
           er.approved_deliverables, er.rate_per_deliverable, er.total_amount, er.recorded_at
    FROM earnings er JOIN tasks t ON t.id = er.task_id JOIN users u ON u.id = er.employee_id
    ORDER BY er.recorded_at DESC
")->fetchAll();
foreach ($rows as $row) {
    fputcsv($output, [$row['task_code'], $row['title'], $row['full_name'], $row['email'], $row['approved_deliverables'], number_format((float)$row['rate_per_deliverable'], 2, '.', ''), number_format((float)$row['total_amount'], 2, '.', ''), $row['recorded_at']]);
}
fclose($output);
log_activity((int)$user['id'], 'Payroll Export', 'Exported CSV: ' . $filename);
exit;
