<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Risk Analysis';
$pdo = getDB();

$mid = (int)$user['id'];
$week_input = $_GET['week_date'] ?? date('Y-m-d');
$wts = strtotime($week_input) ?: time();
$mon = date('Y-m-d', strtotime('monday this week', $wts));
$sun = date('Y-m-d', strtotime('sunday this week', $wts));

$risk_filter = $_GET['risk'] ?? '';
$counts = ['Low' => 0, 'Medium' => 0, 'High' => 0];
$cStmt = $pdo->prepare("SELECT risk_level, COUNT(*) c FROM tasks WHERE assigned_manager_id = ? GROUP BY risk_level");
$cStmt->execute([$mid]);
foreach ($cStmt->fetchAll() as $row) {
    $counts[$row['risk_level']] = (int)$row['c'];
}

$eStmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.designation
    FROM manager_employees me JOIN users u ON u.id = me.employee_id
    WHERE me.manager_id = ? AND u.status = 'active'
    ORDER BY u.full_name
");
$eStmt->execute([$mid]);
$emp_list = $eStmt->fetchAll();

// Weekly Mon-Sun daily breakdown
$daily = [];
for ($i = 0; $i < 7; $i++) {
    $d = date('Y-m-d', strtotime("{$mon} +{$i} days"));
    $sTarget = $pdo->prepare("SELECT COALESCE(SUM(deliverables_count),0) FROM tasks WHERE assigned_manager_id = ? AND COALESCE(postponed_from_date, deadline) = ?");
    $sTarget->execute([$mid, $d]); $target = (int)$sTarget->fetchColumn();

    $sComp = $pdo->prepare("SELECT COALESCE(SUM(delivered_count),0) FROM tasks WHERE assigned_manager_id = ? AND deadline = ?");
    $sComp->execute([$mid, $d]); $comp = (int)$sComp->fetchColumn();

    $sPost = $pdo->prepare("SELECT COALESCE(SUM(deliverables_count),0) FROM tasks WHERE assigned_manager_id = ? AND postponed_from_date = ?");
    $sPost->execute([$mid, $d]); $post = (int)$sPost->fetchColumn();

    $sRev = $pdo->prepare("SELECT COALESCE(SUM(deliverables_count),0) FROM tasks WHERE assigned_manager_id = ? AND deadline = ?");
    $sRev->execute([$mid, $d]); $revised = (int)$sRev->fetchColumn();

    $pending = max(0, $revised - $comp);
    $rLevel = $pending === 0 ? 'Low' : ($pending <= 2 ? 'Medium' : 'High');
    $daily[] = ['date' => $d, 'day' => date('D', strtotime($d)), 'target' => $target, 'completed' => $comp, 'postponed' => $post, 'revised' => $revised, 'risk' => $rLevel];
}

$sql = "SELECT t.*, e.full_name AS employee_name, m.full_name AS manager_name FROM tasks t JOIN users e ON e.id = t.assigned_employee_id JOIN users m ON m.id = t.assigned_manager_id WHERE t.assigned_manager_id = ?";
$params = [$mid];
if (in_array($risk_filter, TASK_RISKS, true)) { $sql .= " AND t.risk_level = ?"; $params[] = $risk_filter; }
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

<!-- Specific Week Daily Breakdown -->
<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:10px;">
    <h3 class="card-title">Weekly Risk Breakdown (<?= date('d M', strtotime($mon)) ?> – <?= date('d M Y', strtotime($sun)) ?>)</h3>
    <form method="GET" style="display:flex;gap:6px;align-items:center;">
      <input type="date" name="week_date" value="<?= e($week_input) ?>" class="form-control" style="width:auto;">
      <button class="btn btn-gold btn-sm">View Week</button>
    </form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Day / Date</th><th>Target</th><th>Completed</th><th>Postponed</th><th>Revised Workload</th><th>Risk Level</th></tr></thead>
    <tbody>
      <?php foreach ($daily as $row): ?>
        <tr>
          <td><strong><?= e($row['day']) ?></strong> — <?= e(date('d M Y', strtotime($row['date']))) ?></td>
          <td><?= $row['target'] ?></td>
          <td style="color:var(--success);"><?= $row['completed'] ?></td>
          <td style="color:var(--gold);"><?= $row['postponed'] ?></td>
          <td><strong><?= $row['revised'] ?></strong></td>
          <td><?= risk_badge($row['risk']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="risk-legend">
    <span><strong style="color:var(--success);">Low Risk:</strong> Work is on track for the revised target.</span>
    <span><strong style="color:var(--gold);">Medium Risk:</strong> Some pending work needs attention this week.</span>
    <span><strong style="color:var(--danger);">High Risk:</strong> Pending work exceeds the remaining capacity.</span>
  </div>
</div>

<!-- Team Member Workload Risk Score (0-100) -->
<div class="card">
  <div class="card-header"><h3 class="card-title">Employee Workload Risk Score (0–100)</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Employee</th><th>Active Tasks</th><th>Est. Hours</th><th>Due 48h</th><th>Risk Score</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($emp_list as $el): $wr = calculate_workload_risk((int)$el['id']); ?>
        <tr>
          <td><strong><?= e($el['full_name']) ?></strong><br><small style="color:var(--text-muted);"><?= e($el['designation'] ?: 'Intern') ?></small></td>
          <td><?= $wr['count'] ?></td><td><?= $wr['hours'] ?> hrs</td><td><?= $wr['due_soon'] ?></td>
          <td style="min-width:150px;"><strong style="color:var(--gold-light);"><?= $wr['score'] ?> / 100</strong>
            <div style="height:6px;background:#262626;border-radius:4px;margin-top:4px;overflow:hidden;"><div style="height:100%;width:<?= $wr['score'] ?>%;background:<?= $wr['level']==='High'?'var(--danger)':($wr['level']==='Medium'?'var(--gold)':'var(--success)') ?>;"></div></div>
          </td>
          <td><?= risk_badge($wr['level']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<!-- Tasks by Risk Level -->
<div class="card">
  <div class="card-header"><h3 class="card-title">Tasks by Risk Level</h3>
    <form method="GET" class="filter-bar"><select name="risk" class="form-control" onchange="this.form.submit()"><option value="">All Levels</option><?php foreach (TASK_RISKS as $r): ?><option value="<?= e($r) ?>" <?= $risk_filter===$r?'selected':'' ?>><?= e($r) ?> Risk</option><?php endforeach; ?></select></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Risk</th><th>Task</th><th>Employee</th><th>Manager</th><th>Deadline</th><th>Priority</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($tasks as $t): ?><tr><td><?= risk_badge($t['risk_level']) ?></td><td><strong><?= e($t['task_code']) ?></strong><br><?= e($t['title']) ?></td><td><?= e($t['employee_name']) ?></td><td><?= e($t['manager_name']) ?></td><td><?= e($t['deadline']) ?></td><td><?= priority_badge($t['priority']) ?></td><td><?= status_badge($t['status']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
