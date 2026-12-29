<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Reports & Analytics';
$pdo = getDB();
$emp_report = $pdo->query("SELECT u.full_name, COUNT(t.id) AS total, SUM(t.status='Completed') AS completed, SUM(t.status IN ('Yet to Start','Acknowledged','Going to Start','In Progress')) AS pending, SUM(t.status='Postponed') AS postponed FROM users u LEFT JOIN tasks t ON t.assigned_employee_id = u.id WHERE u.role_id = 3 GROUP BY u.id")->fetchAll();
$mgr_report = $pdo->query("SELECT u.full_name, COUNT(DISTINCT sr.id) AS reviews_done, SUM(sr.decision='Approved') AS approved, SUM(sr.decision='Rejected') AS rejected FROM users u LEFT JOIN submission_reviews sr ON sr.manager_id = u.id WHERE u.role_id = 2 GROUP BY u.id")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Employee Task Performance</h3></div><div class="table-wrap"><table>
  <thead><tr><th>Employee</th><th>Total</th><th>Completed</th><th>Pending</th><th>Postponed</th></tr></thead>
  <tbody><?php foreach ($emp_report as $r): ?><tr><td><strong><?= e($r['full_name']) ?></strong></td><td><?= (int)$r['total'] ?></td><td style="color:var(--success);"><?= (int)$r['completed'] ?></td><td style="color:var(--gold);"><?= (int)$r['pending'] ?></td><td style="color:var(--danger);"><?= (int)$r['postponed'] ?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Manager Review Activity</h3></div><div class="table-wrap"><table>
  <thead><tr><th>Manager</th><th>Total Reviews</th><th>Approved</th><th>Rejected</th></tr></thead>
  <tbody><?php foreach ($mgr_report as $m): ?><tr><td><strong><?= e($m['full_name']) ?></strong></td><td><?= (int)$m['reviews_done'] ?></td><td style="color:var(--success);"><?= (int)$m['approved'] ?></td><td style="color:var(--danger);"><?= (int)$m['rejected'] ?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
