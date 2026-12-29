<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Schedule Management';
$pdo = getDB();
$date_filter = $_GET['date'] ?? '';
$sql = "SELECT t.*, e.full_name AS employee_name, m.full_name AS manager_name FROM tasks t JOIN users e ON e.id = t.assigned_employee_id JOIN users m ON m.id = t.assigned_manager_id";
$params = [];
if ($date_filter !== '') { $sql .= " WHERE t.deadline = ? OR t.allocation_date = ?"; $params = [$date_filter, $date_filter]; }
$stmt = $pdo->prepare($sql . " ORDER BY t.deadline ASC, t.time_slot ASC");
$stmt->execute($params);
$rows = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Task Schedule</h3>
    <form method="GET" class="filter-bar"><input type="date" name="date" value="<?= e($date_filter) ?>" class="form-control"><button type="submit" class="btn btn-gold btn-sm">Filter</button><?php if ($date_filter): ?><a href="schedule.php" class="btn btn-outline btn-sm">Reset</a><?php endif; ?></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Alloc. Date</th><th>Deadline</th><th>Time Slot</th><th>Task</th><th>Employee</th><th>Manager</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['allocation_date']) ?></td><td><strong><?= e($r['deadline']) ?></strong></td><td><?= e($r['time_slot']) ?></td><td><?= e($r['task_code']) ?> — <?= e($r['title']) ?></td><td><?= e($r['employee_name']) ?></td><td><?= e($r['manager_name']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
