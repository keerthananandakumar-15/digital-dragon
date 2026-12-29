<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Earnings';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT er.*, t.task_code, t.title FROM earnings er JOIN tasks t ON t.id = er.task_id WHERE er.employee_id = ? ORDER BY er.recorded_at DESC");
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
$total = array_sum(array_column($rows, 'total_amount'));
require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid"><div class="kpi-card"><div class="kpi-label">Total Approved Earnings</div><div class="kpi-value"><?= format_money((float)$total) ?></div></div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Approved Deliverable Ledger</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Task</th><th>Units</th><th>Rate</th><th>Total</th><th>Recorded</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['task_code']) ?></strong> — <?= e($r['title']) ?></td><td><?= (int)$r['approved_deliverables'] ?></td><td><?= format_money((float)$r['rate_per_deliverable']) ?></td><td style="color:var(--success);font-weight:700;"><?= format_money((float)$r['total_amount']) ?></td><td><?= date('d M Y', strtotime($r['recorded_at'])) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
