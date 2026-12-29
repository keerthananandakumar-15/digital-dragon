<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Dashboard';
$pdo = getDB();

$mid   = (int)$user['id'];
$today = date('Y-m-d');
$mon   = date('Y-m-d', strtotime('monday this week'));
$sun   = date('Y-m-d', strtotime('sunday this week'));

// 1. Assigned team members (strictly scoped to logged-in manager)
$teamStmt = $pdo->prepare("
    SELECT u.id, u.user_code, u.full_name, u.employment_type, u.designation
    FROM manager_employees me
    JOIN users u ON u.id = me.employee_id
    WHERE me.manager_id = ? AND u.status = 'active'
    ORDER BY u.full_name ASC
");
$teamStmt->execute([$mid]);
$team_members = $teamStmt->fetchAll();
$team_count = count($team_members);

// 2. KPI Summary Cards (scoped to manager's tasks)
$kpiStmt = $pdo->prepare("
    SELECT
        SUM(CASE WHEN status NOT IN ('Completed','Approved') THEN 1 ELSE 0 END) AS active_tasks,
        SUM(CASE WHEN status IN ('Completed','Approved') THEN 1 ELSE 0 END) AS completed_tasks,
        SUM(CASE WHEN status IN ('Yet to Start','Acknowledged','Going to Start','In Progress','Submitted','Postponed') THEN 1 ELSE 0 END) AS pending_tasks,
        COALESCE(SUM(CASE WHEN status NOT IN ('Completed','Approved') THEN GREATEST(deliverables_count - delivered_count, 0) ELSE 0 END), 0) AS pending_deliverables,
        SUM(CASE WHEN deadline < CURDATE() AND status NOT IN ('Completed','Approved') THEN 1 ELSE 0 END) AS overdue_tasks,
        SUM(CASE WHEN risk_level = 'High' AND status NOT IN ('Completed','Approved') THEN 1 ELSE 0 END) AS at_risk_tasks
    FROM tasks
    WHERE assigned_manager_id = ?
");
$kpiStmt->execute([$mid]);
$kpi = $kpiStmt->fetch() ?: [];

$active_tasks         = (int)($kpi['active_tasks'] ?? 0);
$completed_tasks      = (int)($kpi['completed_tasks'] ?? 0);
$pending_tasks        = (int)($kpi['pending_tasks'] ?? 0);
$pending_deliverables = (int)($kpi['pending_deliverables'] ?? 0);
$overdue_tasks        = (int)($kpi['overdue_tasks'] ?? 0);
$at_risk_tasks        = (int)($kpi['at_risk_tasks'] ?? 0);

// 3. Pending approvals count (submissions awaiting review)
$paStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM submissions s
    JOIN tasks t ON t.id = s.task_id
    WHERE t.assigned_manager_id = ? AND s.review_status = 'Pending'
");
$paStmt->execute([$mid]);
$pending_approvals = (int)$paStmt->fetchColumn();

// 4. Weekly Completion (Mon–Sun)
$wStmt = $pdo->prepare("
    SELECT deadline,
           COALESCE(SUM(deliverables_count), 0) AS planned,
           COALESCE(SUM(delivered_count), 0) AS delivered
    FROM tasks
    WHERE assigned_manager_id = ? AND deadline BETWEEN ? AND ?
    GROUP BY deadline
");
$wStmt->execute([$mid, $mon, $sun]);
$wMap = [];
foreach ($wStmt->fetchAll() as $r) {
    $wMap[$r['deadline']] = $r;
}

$days = [];
$week_planned = 0;
$week_delivered = 0;
for ($i = 0; $i < 7; $i++) {
    $d  = date('Y-m-d', strtotime("{$mon} +{$i} days"));
    $p  = (int)($wMap[$d]['planned'] ?? 0);
    $dv = (int)($wMap[$d]['delivered'] ?? 0);
    $week_planned   += $p;
    $week_delivered += $dv;
    $days[] = [
        'date'      => $d,
        'label'     => date('D', strtotime($d)),
        'planned'   => $p,
        'delivered' => $dv,
    ];
}
$week_pending = max(0, $week_planned - $week_delivered);
$week_pct     = $week_planned > 0 ? round(($week_delivered / $week_planned) * 100) : 0;
$team_risk_level = $week_pending === 0 ? 'Low' : ($week_pending <= 3 ? 'Medium' : 'High');

// 5. Today's Team Workload
$todayStmt = $pdo->prepare("
    SELECT t.*, e.full_name AS employee_name, e.user_code AS emp_code
    FROM tasks t
    JOIN users e ON e.id = t.assigned_employee_id
    WHERE t.assigned_manager_id = ? AND t.deadline = ?
    ORDER BY t.time_slot ASC, t.created_at DESC
");
$todayStmt->execute([$mid, $today]);
$todays_tasks = $todayStmt->fetchAll();

// 6. Recent Team Activity (clickable for Task Details Drawer)
$recentStmt = $pdo->prepare("
    SELECT t.*, e.full_name AS employee_name, e.user_code AS emp_code
    FROM tasks t
    JOIN users e ON e.id = t.assigned_employee_id
    WHERE t.assigned_manager_id = ?
    ORDER BY t.updated_at DESC, t.created_at DESC
    LIMIT 10
");
$recentStmt->execute([$mid]);
$recent_tasks = $recentStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom:18px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">Team dashboard</h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Your team's workload, delivery and approvals for the week.
  </p>
</div>

<!-- 6 Summary KPI Cards -->
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label">Team Members</div>
    <div class="kpi-value"><?= $team_count ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Active Tasks</div>
    <div class="kpi-value"><?= $active_tasks ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Completed</div>
    <div class="kpi-value" style="color:var(--success);"><?= $completed_tasks ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Pending</div>
    <div class="kpi-value" style="color:var(--gold);"><?= $pending_tasks ?></div>
    <div class="kpi-sub"><?= $pending_deliverables ?> deliverables</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Overdue</div>
    <div class="kpi-value" style="color:var(--danger);"><?= $overdue_tasks ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">At Risk</div>
    <div class="kpi-value" style="color:var(--danger);"><?= $at_risk_tasks ?></div>
  </div>
</div>

<!-- Row 2: Weekly Completion Graph + Team Risk -->
<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title" style="margin-bottom:2px;">Weekly completion</h3>
        <small style="color:var(--text-muted);">Planned versus delivered, Monday to Sunday</small>
      </div>
      <span style="font-size:22px;font-weight:800;color:var(--gold-light);"><?= $week_pct ?>%</span>
    </div>
    <div style="display:flex;align-items:flex-end;gap:10px;height:165px;padding:10px 4px;border-bottom:1px solid var(--border-color);">
      <?php $maxBar = max(1, max(array_column($days, 'planned'))); ?>
      <?php foreach ($days as $day): ?>
        <div onclick="showMgrDay('<?= e($day['date']) ?>','<?= e($day['label']) ?>',<?= $day['planned'] ?>,<?= $day['delivered'] ?>)"
             style="flex:1;text-align:center;cursor:pointer;">
          <div style="display:flex;justify-content:center;align-items:flex-end;gap:4px;height:125px;">
            <div title="Planned: <?= $day['planned'] ?>" style="width:12px;background:#3a3a3a;border-radius:3px 3px 0 0;height:<?= max(4, ($day['planned'] / $maxBar) * 100) ?>%;"></div>
            <div title="Delivered: <?= $day['delivered'] ?>" style="width:12px;background:var(--gold);border-radius:3px 3px 0 0;height:<?= max(4, ($day['delivered'] / $maxBar) * 100) ?>%;"></div>
          </div>
          <div style="font-size:11px;color:var(--text-soft);margin-top:6px;"><?= e($day['label']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="mgrDayDetail" style="margin-top:10px;font-size:13px;color:var(--text-soft);">
      Click any day bar to inspect Planned vs Delivered counts. Week total: <strong style="color:var(--gold-light);"><?= $week_delivered ?> / <?= $week_planned ?></strong> (<?= $week_pct ?>%).
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Team risk</h3>
      <?= risk_badge($team_risk_level) ?>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px;font-size:14px;">
      <div style="display:flex;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid var(--border-color);">
        <span style="color:var(--text-soft);">Revised workload</span>
        <strong><?= $week_planned ?></strong>
      </div>
      <div style="display:flex;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid var(--border-color);">
        <span style="color:var(--text-soft);">Completed</span>
        <strong style="color:var(--success);"><?= $week_delivered ?></strong>
      </div>
      <div style="display:flex;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid var(--border-color);">
        <span style="color:var(--text-soft);">Pending</span>
        <strong style="color:var(--gold);"><?= $week_pending ?></strong>
      </div>
      <div style="display:flex;justify-content:space-between;">
        <span style="color:var(--text-soft);">Pending approvals</span>
        <a href="<?= BASE_URL ?>/manager/review.php" style="font-weight:700;color:var(--gold-light);"><?= $pending_approvals ?></a>
      </div>
    </div>
  </div>
</div>

<!-- Row 3: Today's Team Workload + Employee Progress -->
<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title" style="margin-bottom:2px;">Today's team workload</h3>
        <small style="color:var(--text-muted);"><?= count($todays_tasks) ?> tasks due today</small>
      </div>
    </div>
    <?php if (empty($todays_tasks)): ?>
      <div style="text-align:center;color:var(--text-muted);padding:34px 12px;font-size:13px;">
        No tasks here yet.
      </div>
    <?php else: ?>
      <?php foreach ($todays_tasks as $tt): ?>
        <div onclick='openMgrTaskDrawer(<?= json_encode($tt, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
             class="activity-item" style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:10px;">
          <div>
            <strong style="color:var(--gold-light);"><?= e($tt['title']) ?></strong>
            <div class="activity-time"><?= e($tt['employee_name']) ?> • <?= e($tt['time_slot']) ?> • <?= (int)$tt['delivered_count'] ?>/<?= (int)$tt['deliverables_count'] ?> deliverables</div>
          </div>
          <?= status_badge($tt['status']) ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Employee progress</h3>
      <a href="<?= BASE_URL ?>/manager/employees.php" class="btn btn-outline btn-sm">My Team</a>
    </div>
    <?php if (empty($team_members)): ?>
      <p style="color:var(--text-muted);font-size:13px;">No team members assigned yet.</p>
    <?php else: ?>
      <?php foreach ($team_members as $tm):
        $wr = calculate_workload_risk((int)$tm['id']);
        $epStmt = $pdo->prepare("SELECT COALESCE(SUM(delivered_count),0) AS done, COALESCE(SUM(deliverables_count),0) AS total FROM tasks WHERE assigned_employee_id = ? AND assigned_manager_id = ?");
        $epStmt->execute([$tm['id'], $mid]);
        $ep = $epStmt->fetch();
        $done = (int)($ep['done'] ?? 0);
        $tot  = (int)($ep['total'] ?? 0);
        $pct  = $tot > 0 ? round(($done / $tot) * 100) : 0;
      ?>
        <div style="margin-bottom:14px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;font-size:13px;">
            <strong><?= e($tm['full_name']) ?></strong>
            <div style="display:flex;align-items:center;gap:8px;">
              <?= risk_badge($wr['level']) ?>
              <span style="color:var(--text-muted);font-size:12px;"><?= $done ?>/<?= $tot ?></span>
            </div>
          </div>
          <div style="height:6px;background:#262626;border-radius:4px;overflow:hidden;">
            <div style="height:100%;width:<?= $pct ?>%;background:var(--gold);"></div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Row 4: Recent Team Activity -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Recent team activity</h3>
    <a href="<?= BASE_URL ?>/manager/tasks.php" class="btn btn-outline btn-sm">Task Monitoring</a>
  </div>
  <?php if (empty($recent_tasks)): ?>
    <p style="color:var(--text-muted);font-size:13px;">No recent team activity yet.</p>
  <?php else: ?>
    <?php foreach ($recent_tasks as $rt): ?>
      <div onclick='openMgrTaskDrawer(<?= json_encode($rt, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
           class="activity-item" style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div>
          <strong style="color:var(--text-white,#fff);"><?= e($rt['title']) ?></strong>
          <div class="activity-time"><?= e($rt['employee_name']) ?> • <?= e($rt['client_name']) ?></div>
        </div>
        <?= status_badge($rt['status']) ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Slide-out Task Details Drawer -->
<div class="proto-drawer-backdrop" id="mgrTaskBackdrop" onclick="closeMgrTaskDrawer()"></div>
<div class="proto-drawer" id="mgrTaskDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <h3 style="color:var(--gold-light);margin:0;">Task details</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeMgrTaskDrawer()">Close</button>
  </div>
  <div id="mgrTaskDrawerBody" style="font-size:13px;line-height:1.7;color:var(--text-soft);"></div>
</div>

<script>
function showMgrDay(date, label, planned, delivered) {
  const pct = planned > 0 ? Math.round((delivered / planned) * 100) : 0;
  document.getElementById('mgrDayDetail').innerHTML =
    '<strong>' + label + ' (' + date + ')</strong> — Planned: <strong style="color:var(--gold-light);">' + planned +
    '</strong> • Delivered: <strong style="color:var(--success);">' + delivered + '</strong> (' + pct + '% complete)';
}
function openMgrTaskDrawer(t) {
  const drive = t.drive_link ? '<p><strong>Google Drive:</strong> <a href="' + t.drive_link + '" target="_blank" style="color:var(--gold-light);">Open Link</a></p>' : '';
  document.getElementById('mgrTaskDrawerBody').innerHTML =
    '<p><strong style="color:var(--gold-light);font-size:16px;">' + t.title + '</strong><br><small>' + (t.task_code || '') + ' • ' + (t.category || '') + '</small></p>' +
    '<p><strong>Client:</strong> ' + (t.client_name || '—') + '<br>' +
    '<strong>Assigned to:</strong> ' + (t.employee_name || '—') + ' (' + (t.emp_code || '') + ')<br>' +
    '<strong>Deadline:</strong> ' + (t.deadline || '—') + '<br>' +
    '<strong>Time slot:</strong> ' + (t.time_slot || '—') + '<br>' +
    '<strong>Deliverables:</strong> ' + (t.delivered_count || 0) + ' / ' + (t.deliverables_count || 0) + '<br>' +
    '<strong>Priority:</strong> ' + (t.priority || '—') + ' • <strong>Risk:</strong> ' + (t.risk_level || '—') + '<br>' +
    '<strong>Status:</strong> ' + (t.status || '—') + '</p>' +
    '<p><strong>Instructions:</strong><br>' + (t.instructions || '—') + '</p>' + drive +
    '<div style="margin-top:16px;"><a href="<?= BASE_URL ?>/manager/review.php" class="btn btn-gold btn-sm">Go to Review Queue</a></div>';
  document.getElementById('mgrTaskDrawer').classList.add('open');
  document.getElementById('mgrTaskBackdrop').classList.add('open');
}
function closeMgrTaskDrawer() {
  document.getElementById('mgrTaskDrawer').classList.remove('open');
  document.getElementById('mgrTaskBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
