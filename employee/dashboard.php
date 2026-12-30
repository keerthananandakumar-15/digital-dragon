<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Dashboard';
$pdo = getDB();

$eid   = (int)$user['id'];
$today = date('Y-m-d');
$mon   = date('Y-m-d', strtotime('monday this week'));
$sun   = date('Y-m-d', strtotime('sunday this week'));
$first_name = explode(' ', trim($user['full_name']))[0] ?? $user['full_name'];

// 1. KPI Summary Cards (strictly scoped to logged-in employee/intern)
$kpiStmt = $pdo->prepare("
    SELECT
        SUM(CASE WHEN status NOT IN ('Completed','Approved') THEN 1 ELSE 0 END) AS active_tasks,
        SUM(CASE WHEN status IN ('Completed','Approved') THEN 1 ELSE 0 END) AS completed_tasks,
        SUM(CASE WHEN status IN ('Yet to Start','Acknowledged','Going to Start','In Progress','Submitted','Postponed') THEN 1 ELSE 0 END) AS pending_tasks,
        COALESCE(SUM(CASE WHEN status NOT IN ('Completed','Approved') THEN GREATEST(deliverables_count - delivered_count, 0) ELSE 0 END), 0) AS pending_deliverables,
        SUM(CASE WHEN deadline < CURDATE() AND status NOT IN ('Completed','Approved') THEN 1 ELSE 0 END) AS overdue_tasks
    FROM tasks
    WHERE assigned_employee_id = ?
");
$kpiStmt->execute([$eid]);
$kpi = $kpiStmt->fetch() ?: [];

$active_tasks         = (int)($kpi['active_tasks'] ?? 0);
$completed_tasks      = (int)($kpi['completed_tasks'] ?? 0);
$pending_tasks        = (int)($kpi['pending_tasks'] ?? 0);
$pending_deliverables = (int)($kpi['pending_deliverables'] ?? 0);
$overdue_tasks        = (int)($kpi['overdue_tasks'] ?? 0);

// 2. Weekly Completion (Mon–Sun)
$wStmt = $pdo->prepare("
    SELECT deadline,
           COALESCE(SUM(deliverables_count), 0) AS planned,
           COALESCE(SUM(delivered_count), 0) AS delivered
    FROM tasks
    WHERE assigned_employee_id = ? AND deadline BETWEEN ? AND ?
    GROUP BY deadline
");
$wStmt->execute([$eid, $mon, $sun]);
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
$week_pct = $week_planned > 0 ? round(($week_delivered / $week_planned) * 100) : 0;

// 3. Today's Tasks & Daily Work Progress
$todayStmt = $pdo->prepare("
    SELECT t.*, m.full_name AS manager_name, m.user_code AS mgr_code
    FROM tasks t
    LEFT JOIN users m ON m.id = t.assigned_manager_id
    WHERE t.assigned_employee_id = ? AND t.deadline = ?
    ORDER BY t.time_slot ASC, t.created_at DESC
");
$todayStmt->execute([$eid, $today]);
$todays_tasks = $todayStmt->fetchAll();

$today_planned = 0;
$today_delivered = 0;
foreach ($todays_tasks as $tt) {
    $today_planned   += (int)$tt['deliverables_count'];
    $today_delivered += (int)$tt['delivered_count'];
}

// 4. Upcoming Deadlines (strictly this employee's incomplete tasks)
$upStmt = $pdo->prepare("
    SELECT t.*, m.full_name AS manager_name, m.user_code AS mgr_code
    FROM tasks t
    LEFT JOIN users m ON m.id = t.assigned_manager_id
    WHERE t.assigned_employee_id = ?
      AND t.status NOT IN ('Completed','Approved')
    ORDER BY t.deadline ASC, t.created_at DESC
    LIMIT 10
");
$upStmt->execute([$eid]);
$upcoming_tasks = $upStmt->fetchAll();

// 5. Notifications (strictly this employee's notifications)
$nStmt = $pdo->prepare("
    SELECT * FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 6
");
$nStmt->execute([$eid]);
$notifs = $nStmt->fetchAll();

$unreadStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$unreadStmt->execute([$eid]);
$my_unread = (int)$unreadStmt->fetchColumn();

require __DIR__ . '/../includes/header.php';
?>

<!-- Welcome Header -->
<div style="margin-bottom:20px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">
    Welcome back, <?= e($first_name) ?>
  </h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Here is your workload, deadlines and progress for the week.
  </p>
</div>

<!-- 4 Summary KPI Cards -->
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Active Tasks</div>
    <div class="kpi-value"><?= $active_tasks ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Completed</div>
    <div class="kpi-value" style="color:var(--success);"><?= $completed_tasks ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Pending</div>
    <div class="kpi-value" style="color:var(--gold);"><?= $pending_tasks ?></div>
    <div class="kpi-sub"><?= $pending_deliverables ?> deliverables</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Overdue</div>
    <div class="kpi-value" style="color:var(--danger);"><?= $overdue_tasks ?></div>
  </div>
</div>

<!-- Row 2: Weekly Completion Graph + Today's Work Progress -->
<div class="grid-2" style="margin-bottom:20px;">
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
        <div onclick="showEmpDay('<?= e($day['date']) ?>','<?= e($day['label']) ?>',<?= $day['planned'] ?>,<?= $day['delivered'] ?>)"
             style="flex:1;text-align:center;cursor:pointer;">
          <div style="display:flex;justify-content:center;align-items:flex-end;gap:4px;height:125px;">
            <div title="Planned: <?= $day['planned'] ?>" style="width:12px;background:#3a3a3a;border-radius:3px 3px 0 0;height:<?= max(4, ($day['planned'] / $maxBar) * 100) ?>%;"></div>
            <div title="Delivered: <?= $day['delivered'] ?>" style="width:12px;background:var(--gold);border-radius:3px 3px 0 0;height:<?= max(4, ($day['delivered'] / $maxBar) * 100) ?>%;"></div>
          </div>
          <div style="font-size:11px;color:var(--text-soft);margin-top:6px;"><?= e($day['label']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="empDayDetail" style="margin-top:10px;font-size:13px;color:var(--text-soft);">
      Click any day bar to inspect Planned vs Delivered. Week total: <strong style="color:var(--gold-light);"><?= $week_delivered ?> / <?= $week_planned ?></strong> (<?= $week_pct ?>%).
    </div>
  </div>

  <div class="card" style="display:flex;flex-direction:column;justify-content:center;">
    <div class="card-header" style="margin-bottom:8px;">
      <h3 class="card-title">Today's work progress</h3>
    </div>
    <div style="font-size:36px;font-weight:800;color:var(--gold-light);line-height:1.1;">
      <?= $today_delivered ?>/<?= $today_planned ?>
    </div>
    <div style="font-size:13px;color:var(--text-soft);margin-top:6px;">deliverables completed today</div>
    <div style="font-size:12px;color:var(--text-muted);margin-top:14px;">
      <?= count($todays_tasks) ?> tasks scheduled today
    </div>
  </div>
</div>

<!-- Upcoming Deadlines -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-header">
    <h3 class="card-title">Upcoming deadlines</h3>
    <a href="<?= BASE_URL ?>/employee/tasks.php" class="btn btn-outline btn-sm">View All Tasks</a>
  </div>
  <?php if (empty($upcoming_tasks)): ?>
    <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:13px;">
      No upcoming deadlines right now.
    </div>
  <?php else: ?>
    <?php foreach ($upcoming_tasks as $ut):
      $is_postponed = ($ut['status'] === 'Postponed' && !empty($ut['postponed_to_date']));
      $due_label = $is_postponed
          ? 'Revised due ' . date('j M Y', strtotime($ut['postponed_to_date']))
          : 'Due ' . date('j M Y', strtotime($ut['deadline']));
      $ut_payload = $ut;
      $ut_payload['emp_name'] = $user['full_name'];
      $ut_payload['emp_code'] = $user['user_code'] ?? '';
    ?>
      <div onclick='openEmpTaskDrawer(<?= json_encode($ut_payload, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
           class="activity-item" style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div>
          <strong style="color:var(--text-white,#fff);font-size:14px;"><?= e($ut['title']) ?></strong>
          <div class="activity-time">
            <?= e($ut['client_name']) ?> &middot; <?= e($due_label) ?> &middot; <?= max(0, (int)$ut['deliverables_count'] - (int)$ut['delivered_count']) ?> pending
          </div>
        </div>
        <?= status_badge($ut['status']) ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Today's Tasks -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-header">
    <div>
      <h3 class="card-title" style="margin-bottom:2px;">Today's tasks</h3>
      <small style="color:var(--text-muted);"><?= count($todays_tasks) ?> scheduled for today</small>
    </div>
  </div>
  <?php if (empty($todays_tasks)): ?>
    <div style="text-align:center;color:var(--text-muted);padding:34px 12px;font-size:13px;">
      No tasks here yet.
    </div>
  <?php else: ?>
    <?php foreach ($todays_tasks as $tt):
      $tt_payload = $tt;
      $tt_payload['emp_name'] = $user['full_name'];
      $tt_payload['emp_code'] = $user['user_code'] ?? '';
    ?>
      <div onclick='openEmpTaskDrawer(<?= json_encode($tt_payload, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
           class="activity-item" style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div>
          <strong style="color:var(--gold-light);"><?= e($tt['title']) ?></strong>
          <div class="activity-time"><?= e($tt['client_name']) ?> &middot; <?= e($tt['time_slot']) ?> &middot; <?= (int)$tt['delivered_count'] ?>/<?= (int)$tt['deliverables_count'] ?> deliverables</div>
        </div>
        <?= status_badge($tt['status']) ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Notifications Preview -->
<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title" style="margin-bottom:2px;">Notifications</h3>
      <small style="color:var(--text-muted);"><?= $my_unread === 0 ? 'Everything is read' : $my_unread . ' unread' ?></small>
    </div>
    <a href="<?= BASE_URL ?>/employee/notifications.php" class="btn btn-outline btn-sm">View All</a>
  </div>
  <?php if (empty($notifs)): ?>
    <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:13px;">
      No notifications yet.
    </div>
  <?php else: ?>
    <?php foreach ($notifs as $n): ?>
      <div class="activity-item">
        <strong style="color:<?= $n['is_read'] ? 'var(--text-soft)' : 'var(--gold-light)' ?>;">
          <?= e($n['title']) ?>
        </strong>
        <div style="font-size:12.5px;color:var(--text-soft);margin-top:2px;"><?= e($n['message']) ?></div>
        <div class="activity-time"><?= e(date('j M, H:i', strtotime($n['created_at']))) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Slide-out Task Details Drawer -->
<div class="proto-drawer-backdrop" id="empTaskBackdrop" onclick="closeEmpTaskDrawer()"></div>
<div class="proto-drawer" id="empTaskDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <h3 style="color:var(--gold-light);margin:0;">Task details</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeEmpTaskDrawer()">Close</button>
  </div>
  <div id="empTaskDrawerBody" style="font-size:13px;line-height:1.7;color:var(--text-soft);margin-bottom:16px;"></div>

  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
    <a id="etd_submit_link" href="#" class="btn btn-gold btn-sm" style="flex:1;text-align:center;">Submit completion</a>
    <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="toggleDrawerPostpone()">Postpone</button>
  </div>

  <!-- Inline Postpone Form -->
  <form id="etd_postpone_form" action="<?= BASE_URL ?>/actions/postpone_action.php" method="POST"
        style="display:none;border-top:1px solid var(--border-color);padding-top:14px;">
    <?= csrf_field() ?>
    <input type="hidden" name="task_id" id="etd_postpone_id">
    <div class="form-group">
      <label>Revised Due Date *</label>
      <input type="date" name="revised_date" class="form-control" required>
    </div>
    <div class="form-group">
      <label>Reason for Postponement *</label>
      <textarea name="reason" class="form-control" rows="2" placeholder="Explain why this task is being postponed..." required></textarea>
    </div>
    <button type="submit" class="btn btn-danger btn-sm btn-block">Confirm Postpone</button>
  </form>
</div>

<script>
function showEmpDay(date, label, planned, delivered) {
  const pending = Math.max(0, planned - delivered);
  const pct = planned > 0 ? Math.round((delivered / planned) * 100) : 0;
  document.getElementById('empDayDetail').innerHTML =
    '<strong>' + label + ' (' + date + ')</strong> — Planned: <strong style="color:var(--gold-light);">' + planned +
    '</strong> &bull; Delivered: <strong style="color:var(--success);">' + delivered +
    '</strong> &bull; Pending: <strong>' + pending + '</strong> (' + pct + '% complete)';
}

function openEmpTaskDrawer(t) {
  const drive = t.drive_link
    ? '<p><strong>Google Drive:</strong> <a href="' + t.drive_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Drive Link &#8599;</a></p>'
    : '';
  const ref = t.reference_link
    ? '<p><strong>Reference Link:</strong> <a href="' + t.reference_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Reference &#8599;</a></p>'
    : '';
  const deadlineText = (t.status === 'Postponed' && t.postponed_to_date)
    ? t.postponed_to_date + ' (Moved from ' + (t.postponed_from_date || t.deadline) + ')'
    : (t.deadline || '—');

  document.getElementById('empTaskDrawerBody').innerHTML =
    '<p><strong style="color:var(--gold-light);font-size:16px;">' + t.title + '</strong><br>' +
    '<small>' + (t.task_code || '') + ' &middot; ' + (t.category || '') + '</small></p>' +
    '<p><strong>Client:</strong> ' + (t.client_name || '—') + '<br>' +
    '<strong>Deliverables:</strong> ' + (t.delivered_count || 0) + ' / ' + (t.deliverables_count || 0) + '<br>' +
    '<strong>Time slot:</strong> ' + (t.time_slot || '—') + '<br>' +
    '<strong>Assigned date:</strong> ' + (t.allocation_date || '—') + '<br>' +
    '<strong>Deadline:</strong> ' + deadlineText + '<br>' +
    '<strong>Assigned to:</strong> ' + (t.emp_name || '') + ' (' + (t.emp_code || '') + ')<br>' +
    '<strong>Manager:</strong> ' + (t.manager_name || '—') + '<br>' +
    '<strong>Priority:</strong> ' + (t.priority || '—') + ' &middot; <strong>Risk:</strong> ' + (t.risk_level || '—') + '<br>' +
    '<strong>Status:</strong> ' + (t.status || '—') + '</p>' +
    '<p><strong>Instructions:</strong><br>' + (t.instructions || '—') + '</p>' + drive + ref;

  document.getElementById('etd_submit_link').href = '<?= BASE_URL ?>/employee/submissions.php?task_id=' + t.id;
  document.getElementById('etd_postpone_id').value = t.id;
  document.getElementById('etd_postpone_form').style.display = 'none';
  document.getElementById('empTaskDrawer').classList.add('open');
  document.getElementById('empTaskBackdrop').classList.add('open');
}

function toggleDrawerPostpone() {
  const f = document.getElementById('etd_postpone_form');
  f.style.display = (f.style.display === 'none') ? 'block' : 'none';
}

function closeEmpTaskDrawer() {
  document.getElementById('empTaskDrawer').classList.remove('open');
  document.getElementById('empTaskBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
