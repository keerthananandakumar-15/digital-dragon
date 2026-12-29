<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Risk Management';
$pdo = getDB();
$risk_filter = $_GET['risk'] ?? '';
$counts = ['Low' => 0, 'Medium' => 0, 'High' => 0];
foreach ($pdo->query("SELECT risk_level, COUNT(*) c FROM tasks GROUP BY risk_level")->fetchAll() as $row) $counts[$row['risk_level']] = (int)$row['c'];
$emp_list = $pdo->query("SELECT id, full_name, designation FROM users WHERE role_id = 3 AND status = 'active' ORDER BY full_name")->fetchAll();
$sql = "SELECT t.*, e.full_name AS employee_name, m.full_name AS manager_name FROM tasks t JOIN users e ON e.id = t.assigned_employee_id JOIN users m ON m.id = t.assigned_manager_id";
$params = [];
if (in_array($risk_filter, TASK_RISKS, true)) { $sql .= " WHERE t.risk_level = ?"; $params[] = $risk_filter; }
$stmt = $pdo->prepare($sql . " ORDER BY FIELD(t.risk_level, 'High', 'Medium', 'Low'), t.deadline ASC");
$stmt->execute($params);
$tasks = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">High Risk Tasks</div><div class="kpi-value" style="color:var(--danger);"><?= $counts['High'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Medium Risk Tasks</div><div class="kpi-value" style="color:var(--gold);"><?= $counts['Medium'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Low Risk Tasks</div><div class="kpi-value" style="color:var(--success);"><?= $counts['Low'] ?></div></div>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Employee Workload Risk Score (0–100)</h3><a href="<?= BASE_URL ?>/admin/simulator.php" class="btn btn-gold btn-sm">What-If Simulator</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Employee</th><th>Active Tasks</th><th>Est. Hours</th><th>Due 48h</th><th>Risk Score</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($emp_list as $el): $wr = calculate_workload_risk((int)$el['id']); ?>
        <tr>
          <td><strong><?= e($el['full_name']) ?></strong><br><small style="color:var(--text-muted);"><?= e($el['designation'] ?: 'Intern') ?></small></td>
          <td><?= $wr['count'] ?></td><td><?= $wr['hours'] ?> hrs</td><td><?= $wr['due_soon'] ?></td>
          <td style="min-width:150px;"><strong style="color:var(--gold-light);"><?= $wr['score'] ?> / 100</strong>
            <div style="height:6px;background:#262626;border-radius:4px;margin-top:4px;overflow:hidden;"><div style="height:100%;width:<?= $wr['score'] ?>%;background:<?= $wr['level'] === 'High' ? 'var(--danger)' : ($wr['level'] === 'Medium' ? 'var(--gold)' : 'var(--success)') ?>;"></div></div>
          </td>
          <td><?= risk_badge($wr['level']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Tasks by Risk Level</h3>
    <form method="GET" class="filter-bar"><select name="risk" class="form-control" onchange="this.form.submit()"><option value="">All Levels</option><?php foreach (TASK_RISKS as $r): ?><option value="<?= e($r) ?>" <?= $risk_filter === $r ? 'selected' : '' ?>><?= e($r) ?> Risk</option><?php endforeach; ?></select></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Risk</th><th>Task</th><th>Employee</th><th>Manager</th><th>Deadline</th><th>Priority</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($tasks as $t): ?><tr><td><?= risk_badge($t['risk_level']) ?></td><td><strong><?= e($t['task_code']) ?></strong><br><?= e($t['title']) ?></td><td><?= e($t['employee_name']) ?></td><td><?= e($t['manager_name']) ?></td><td><?= e($t['deadline']) ?></td><td><?= priority_badge($t['priority']) ?></td><td><?= status_badge($t['status']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
