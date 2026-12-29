<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Team Risk Board';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT u.id, u.full_name, u.designation FROM manager_employees me JOIN users u ON u.id = me.employee_id WHERE me.manager_id = ? AND u.status = 'active' ORDER BY u.full_name");
$stmt->execute([$user['id']]);
$team = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Team Workload Risk Score (0–100)</h3><a href="<?= BASE_URL ?>/admin/simulator.php" class="btn btn-gold btn-sm">What-If Simulator</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Employee</th><th>Active Tasks</th><th>Est. Hours</th><th>Due 48h</th><th>Score</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($team as $el): $wr = calculate_workload_risk((int)$el['id']); ?>
      <tr><td><strong><?= e($el['full_name']) ?></strong></td><td><?= $wr['count'] ?></td><td><?= $wr['hours'] ?> hrs</td><td><?= $wr['due_soon'] ?></td><td><strong><?= $wr['score'] ?> / 100</strong></td><td><?= risk_badge($wr['level']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
