<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'My Assigned Team';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id AND t.assigned_manager_id = ?) AS total_tasks, (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id AND t.assigned_manager_id = ? AND t.status = 'Completed') AS done_tasks FROM manager_employees me JOIN users u ON u.id = me.employee_id WHERE me.manager_id = ? ORDER BY u.full_name");
$stmt->execute([$user['id'], $user['id'], $user['id']]);
$team = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Assigned Employees (<?= count($team) ?>)</h3></div><div class="table-wrap"><table>
  <thead><tr><th>Name / Email</th><th>Role</th><th>Tasks (Done/Total)</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($team as $eRow): ?><tr><td><strong><?= e($eRow['full_name']) ?></strong><br><small style="color:var(--text-muted);"><?= e($eRow['email']) ?></small></td><td><?= e($eRow['designation'] ?: '—') ?> • <?= e($eRow['employment_type']) ?></td><td><strong><?= (int)$eRow['done_tasks'] ?></strong> / <?= (int)$eRow['total_tasks'] ?></td><td><?= status_badge($eRow['status']) ?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>