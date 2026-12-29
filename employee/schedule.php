<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Schedule';
$pdo = getDB();
$date = $_GET['date'] ?? '';
$sql = "SELECT t.*, m.full_name AS manager_name FROM tasks t JOIN users m ON m.id = t.assigned_manager_id WHERE t.assigned_employee_id = ?";
$params = [$user['id']];
if ($date !== '') { $sql .= " AND t.deadline = ?"; $params[] = $date; }
$stmt = $pdo->prepare($sql . " ORDER BY t.deadline ASC, t.time_slot ASC");
$stmt->execute($params);
$rows = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">My Deadlines &amp; Time Slots</h3>
    <form method="GET" class="filter-bar"><input type="date" name="date" value="<?= e($date) ?>" class="form-control"><button class="btn btn-gold btn-sm">Filter</button><?php if ($date): ?><a href="schedule.php" class="btn btn-outline btn-sm">Reset</a><?php endif; ?></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Deadline</th><th>Time Slot</th><th>Task</th><th>Manager</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['deadline']) ?></strong></td><td><?= e($r['time_slot']) ?></td><td><?= e($r['task_code']) ?> — <?= e($r['title']) ?></td><td><?= e($r['manager_name']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
