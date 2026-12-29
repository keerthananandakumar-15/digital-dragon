<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Team Tasks (Read-Only)';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT t.*, u.full_name AS employee_name FROM tasks t JOIN users u ON u.id = t.assigned_employee_id WHERE t.assigned_manager_id = ? ORDER BY t.deadline ASC");
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="alert alert-info">Managers monitor progress and verify submissions, but cannot modify original Admin task allocations.</div>
<div class="card"><div class="card-header"><h3 class="card-title">Supervised Tasks (<?= count($tasks) ?>)</h3></div><div class="table-wrap"><table>
  <thead><tr><th>Code / Task</th><th>Employee</th><th>Deadline / Slot</th><th>Priority / Risk</th><th>Status</th><th>Drive</th></tr></thead>
  <tbody><?php foreach ($tasks as $t): ?><tr><td><strong><?= e($t['task_code']) ?></strong><br><?= e($t['title']) ?></td><td><?= e($t['employee_name']) ?></td><td><?= e($t['deadline']) ?><br><small><?= e($t['time_slot']) ?></small></td><td><?= priority_badge($t['priority']) ?><div style="margin-top:4px;"><?= risk_badge($t['risk_level']) ?></div></td><td><?= status_badge($t['status']) ?></td><td><?php if ($t['drive_link']): ?><a href="<?= e($t['drive_link']) ?>" target="_blank" class="btn btn-outline btn-sm">Drive</a><?php endif; ?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>