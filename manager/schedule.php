<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Team Schedule';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT t.*, u.full_name AS employee_name FROM tasks t JOIN users u ON u.id = t.assigned_employee_id WHERE t.assigned_manager_id = ? ORDER BY t.deadline ASC, t.time_slot ASC");
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Supervised Team Schedule</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Deadline</th><th>Time Slot</th><th>Task</th><th>Employee</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['deadline']) ?></strong></td><td><?= e($r['time_slot']) ?></td><td><?= e($r['task_code']) ?> — <?= e($r['title']) ?></td><td><?= e($r['employee_name']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
