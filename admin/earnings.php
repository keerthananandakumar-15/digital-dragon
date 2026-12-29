<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Earnings & Payroll';
$pdo = getDB();
$grand_total = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM earnings")->fetchColumn();
$total_units = (int)$pdo->query("SELECT COALESCE(SUM(approved_deliverables), 0) FROM earnings")->fetchColumn();
$summary = $pdo->query("SELECT u.full_name, u.email, COALESCE(SUM(er.approved_deliverables), 0) AS approved_units, COALESCE(SUM(er.total_amount), 0) AS total_earned FROM users u LEFT JOIN earnings er ON er.employee_id = u.id WHERE u.role_id = 3 GROUP BY u.id ORDER BY total_earned DESC")->fetchAll();
$ledger = $pdo->query("SELECT er.*, t.task_code, t.title, u.full_name AS employee_name FROM earnings er JOIN tasks t ON t.id = er.task_id JOIN users u ON u.id = er.employee_id ORDER BY er.recorded_at DESC")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Total Approved Payroll</div><div class="kpi-value"><?= format_money($grand_total) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Approved Deliverables</div><div class="kpi-value"><?= $total_units ?></div></div>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Employee-Wise Earnings</h3><a href="<?= BASE_URL ?>/actions/export_payroll_csv.php" class="btn btn-gold btn-sm">Export Payroll CSV</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Employee</th><th>Email</th><th>Approved Units</th><th>Total Earnings</th></tr></thead>
    <tbody><?php foreach ($summary as $s): ?><tr><td><strong><?= e($s['full_name']) ?></strong></td><td><?= e($s['email']) ?></td><td><?= (int)$s['approved_units'] ?></td><td style="color:var(--gold-light);font-weight:700;"><?= format_money((float)$s['total_earned']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Approved Earnings Ledger</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Task</th><th>Employee</th><th>Units</th><th>Rate</th><th>Total</th><th>Recorded</th></tr></thead>
    <tbody><?php foreach ($ledger as $l): ?><tr><td><strong><?= e($l['task_code']) ?></strong> — <?= e($l['title']) ?></td><td><?= e($l['employee_name']) ?></td><td><?= (int)$l['approved_deliverables'] ?></td><td><?= format_money((float)$l['rate_per_deliverable']) ?></td><td style="color:var(--success);font-weight:700;"><?= format_money((float)$l['total_amount']) ?></td><td><?= date('d M Y, h:i A', strtotime($l['recorded_at'])) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
