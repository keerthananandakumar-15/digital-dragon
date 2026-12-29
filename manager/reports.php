<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Team Reports';
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT u.full_name,
           COUNT(t.id) AS total,
           SUM(t.status = 'Completed') AS completed,
           SUM(t.status IN ('Yet to Start','Acknowledged','Going to Start','In Progress')) AS pending
    FROM manager_employees me
    JOIN users u ON u.id = me.employee_id
    LEFT JOIN tasks t ON t.assigned_employee_id = u.id AND t.assigned_manager_id = ?
    WHERE me.manager_id = ?
    GROUP BY u.id
");
$stmt->execute([$user['id'], $user['id']]);
$rows = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Team Task Summary</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Employee</th><th>Total Tasks</th><th>Completed</th><th>Pending</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['full_name']) ?></strong></td><td><?= (int)$r['total'] ?></td><td style="color:var(--success);"><?= (int)$r['completed'] ?></td><td style="color:var(--gold);"><?= (int)$r['pending'] ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
