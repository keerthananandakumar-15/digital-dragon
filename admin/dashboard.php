<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Dashboard';
$pdo = getDB();

$today = date('Y-m-d');
$mon   = date('Y-m-d', strtotime('monday this week'));
$sun   = date('Y-m-d', strtotime('sunday this week'));

// Summary KPIs
$stats = [
    'total_emp'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 3")->fetchColumn(),
    'active_emp'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 3 AND status = 'active'")->fetchColumn(),
    'managers'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 2")->fetchColumn(),
    'interns'     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 3 AND employment_type = 'Intern'")->fetchColumn(),
    'active_t'    => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status NOT IN ('Completed','Approved')")->fetchColumn(),
    'in_progress' => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'In Progress'")->fetchColumn(),
    'completed'   => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('Completed','Approved')")->fetchColumn(),
    'pending_del' => (int)$pdo->query("SELECT COALESCE(SUM(GREATEST(deliverables_count - delivered_count, 0)), 0) FROM tasks WHERE status NOT IN ('Completed','Approved')")->fetchColumn(),
    'overdue'     => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE deadline < CURDATE() AND status NOT IN ('Completed','Approved')")->fetchColumn(),
    'at_risk'     => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE risk_level = 'High' AND status NOT IN ('Completed','Approved')")->fetchColumn(),
    'awaiting'    => (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE review_status = 'Pending'")->fetchColumn(),
    'postponed'   => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Postponed'")->fetchColumn(),
];

// Weekly Planned vs Delivered (Mon–Sun)
$days = [];
$wStmt = $pdo->prepare("SELECT deadline, SUM(deliverables_count) AS planned, SUM(delivered_count) AS delivered FROM tasks WHERE deadline BETWEEN ? AND ? GROUP BY deadline");
$wStmt->execute([$mon, $sun]);
$wMap = [];
foreach ($wStmt->fetchAll() as $r) $wMap[$r['deadline']] = $r;

$week_planned = 0; $week_delivered = 0;
for ($i = 0; $i < 7; $i++) {
    $d = date('Y-m-d', strtotime("{$mon} +{$i} days"));
    $p = (int)($wMap[$d]['planned'] ?? 0);
    $dv = (int)($wMap[$d]['delivered'] ?? 0);
    $week_planned += $p;
    $week_delivered += $dv;
    $days[] = ['date' => $d, 'label' => date('D', strtotime($d)), 'planned' => $p, 'delivered' => $dv];
}
$week_pct = $week_planned > 0 ? round(($week_delivered / $week_planned) * 100) : 0;

// Today's Work
$tStmt = $pdo->prepare("SELECT t.*, u.full_name AS emp_name FROM tasks t JOIN users u ON u.id = t.assigned_employee_id WHERE t.deadline = ? ORDER BY t.time_slot ASC");
$tStmt->execute([$today]);
$todays_tasks = $tStmt->fetchAll();

// Employee Progress
$employees = $pdo->query("SELECT id, user_code, full_name, employment_type FROM users WHERE role_id = 3 AND status = 'active' ORDER BY full_name")->fetchAll();

// Notifications & Recent Activity
$nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
$nStmt->execute([$user['id']]);
$notifs = $nStmt->fetchAll();

$recent_tasks = $pdo->query("SELECT t.*, u.full_name AS emp_name FROM tasks t JOIN users u ON u.id = t.assigned_employee_id ORDER BY t.created_at DESC LIMIT 6")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Total Employees</div><div class="kpi-value"><?= $stats['total_emp'] ?></div><div class="kpi-sub"><?= $stats['active_emp'] ?> Active • <?= $stats['interns'] ?> Interns</div></div>
  <div class="kpi-card"><div class="kpi-label">Total Managers</div><div class="kpi-value"><?= $stats['managers'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Active Tasks</div><div class="kpi-value"><?= $stats['active_t'] ?></div><div class="kpi-sub"><?= $stats['in_progress'] ?> In Progress</div></div>
  <div class="kpi-card"><div class="kpi-label">Completed Tasks</div><div class="kpi-value" style="color:var(--success);"><?= $stats['completed'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Pending Deliverables</div><div class="kpi-value" style="color:var(--gold);"><?= $stats['pending_del'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Overdue / At-Risk</div><div class="kpi-value" style="color:var(--danger);"><?= $stats['overdue'] ?> / <?= $stats['at_risk'] ?></div></div>
</div>

<div class="grid-2">
  <!-- Interactive Weekly Completion Graph -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Weekly Completion (Mon–Sun)</h3>
      <span class="badge badge-gold"><?= $week_pct ?>% Complete</span>
    </div>
    <p style="font-size:12px;color:var(--text-muted);margin-bottom:14px;">Click any day to inspect Planned vs Delivered deliverables.</p>
    <div style="display:flex;align-items:flex-end;gap:10px;height:170px;padding:10px 4px;border-bottom:1px solid var(--border-color);">
      <?php $maxBar = max(1, max(array_column($days, 'planned'))); ?>
      <?php foreach ($days as $day): ?>
        <div onclick="showDayDetail('<?= e($day['date']) ?>','<?= e($day['label']) ?>',<?= $day['planned'] ?>,<?= $day['delivered'] ?>)"
             style="flex:1;text-align:center;cursor:pointer;">
          <div style="display:flex;justify-content:center;align-items:flex-end;gap:3px;height:130px;">
            <div title="Planned: <?= $day['planned'] ?>" style="width:12px;background:#3a3a3a;border-radius:3px 3px 0 0;height:<?= max(4, ($day['planned'] / $maxBar) * 100) ?>%;"></div>
            <div title="Delivered: <?= $day['delivered'] ?>" style="width:12px;background:var(--gold);border-radius:3px 3px 0 0;height:<?= max(4, ($day['delivered'] / $maxBar) * 100) ?>%;"></div>
          </div>
          <div style="font-size:11px;color:var(--text-soft);margin-top:6px;"><?= e($day['label']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="dayDetailBox" style="margin-top:12px;font-size:13px;color:var(--text-soft);">
      Week Total: <strong style="color:var(--gold-light);"><?= $week_delivered ?> / <?= $week_planned ?></strong> deliverables delivered (<?= $week_pct ?>%).
    </div>
  </div>

  <!-- Workload Risk Summary -->
  <div class="card">
    <div class="card-header"><h3 class="card-title">Workload Risk Summary</h3><a href="<?= BASE_URL ?>/admin/risk.php" class="btn btn-outline btn-sm">Open Risk Matrix</a></div>
    <div class="form-grid" style="grid-template-columns:repeat(2,1fr);">
      <div style="padding:12px;border:1px solid var(--border-color);border-radius:8px;"><div class="kpi-label">Original Target</div><div style="font-size:20px;font-weight:700;"><?= $week_planned ?></div></div>
      <div style="padding:12px;border:1px solid var(--border-color);border-radius:8px;"><div class="kpi-label">Completed</div><div style="font-size:20px;font-weight:700;color:var(--success);"><?= $week_delivered ?></div></div>
      <div style="padding:12px;border:1px solid var(--border-color);border-radius:8px;"><div class="kpi-label">Postponed</div><div style="font-size:20px;font-weight:700;color:var(--gold);"><?= $stats['postponed'] ?></div></div>
      <div style="padding:12px;border:1px solid var(--border-color);border-radius:8px;"><div class="kpi-label">Awaiting Approval</div><div style="font-size:20px;font-weight:700;color:var(--gold-light);"><?= $stats['awaiting'] ?></div></div>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Today's Work (<?= date('d M Y') ?>)</h3></div>
    <?php if (empty($todays_tasks)): ?>
      <p style="color:var(--text-muted);font-size:13px;">No tasks here yet.</p>
    <?php else: foreach ($todays_tasks as $tt): ?>
      <div class="activity-item">
        <strong><?= e($tt['title']) ?></strong> — <?= e($tt['emp_name']) ?>
        <div class="activity-time"><?= e($tt['time_slot']) ?> • <?= status_badge($tt['status']) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Employee Progress</h3></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Member</th><th>Risk</th><th>Tasks</th></tr></thead>
      <tbody>
        <?php foreach ($employees as $em):
          $wr = calculate_workload_risk((int)$em['id']);
          $tc = $pdo->prepare("SELECT COUNT(*) total, SUM(status IN ('Completed','Approved')) done FROM tasks WHERE assigned_employee_id = ?");
          $tc->execute([$em['id']]); $tr = $tc->fetch();
        ?>
          <tr>
            <td><strong><?= e($em['full_name']) ?></strong><br><small style="color:var(--text-muted);"><?= e($em['user_code'] ?: $em['employment_type']) ?></small></td>
            <td><?= risk_badge($wr['level']) ?></td>
            <td><?= (int)$tr['done'] ?> / <?= (int)$tr['total'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Notifications</h3><a href="<?= BASE_URL ?>/admin/notifications.php" class="btn btn-outline btn-sm">View All</a></div>
    <?php foreach ($notifs as $n): ?>
      <div class="activity-item"><strong style="color:<?= $n['is_read'] ? 'var(--text-soft)' : 'var(--gold)' ?>;"><?= e($n['title']) ?></strong><div style="font-size:12px;color:var(--text-soft);"><?= e($n['message']) ?></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Recent Task Activity</h3></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Task</th><th>Assignee</th><th>Client</th><th>Risk</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recent_tasks as $rt): ?>
          <tr><td><?= e($rt['title']) ?></td><td><?= e($rt['emp_name']) ?></td><td><?= e($rt['client_name']) ?></td><td><?= risk_badge($rt['risk_level']) ?></td><td><?= status_badge($rt['status']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>

<script>
function showDayDetail(date, label, planned, delivered) {
  const pct = planned > 0 ? Math.round((delivered / planned) * 100) : 0;
  document.getElementById('dayDetailBox').innerHTML =
    '<strong>' + label + ' (' + date + ')</strong> — Planned: <strong style="color:var(--gold-light);">' + planned +
    '</strong> • Delivered: <strong style="color:var(--success);">' + delivered + '</strong> (' + pct + '% complete)';
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
