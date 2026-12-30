<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'Risk Analysis';
$pdo = getDB();

$eid        = (int)$user['id'];
$week_input = $_GET['week'] ?? date('Y-m-d');
$wts        = strtotime($week_input) ?: time();
$mon        = date('Y-m-d', strtotime('monday this week', $wts));
$sun        = date('Y-m-d', strtotime('sunday this week', $wts));
$prev_week  = date('Y-m-d', strtotime($mon . ' -7 days'));
$next_week  = date('Y-m-d', strtotime($mon . ' +7 days'));
$range_text = date('j M Y', strtotime($mon)) . ' to ' . date('j M Y', strtotime($sun));

function emp_risk_level(int $revised, int $completed): string {
    $pending = max(0, $revised - $completed);
    if ($pending === 0) return 'Low';
    if ($pending <= 2) return 'Medium';
    return 'High';
}

function emp_risk_badge(string $level): string {
    if ($level === 'High') {
        return '<span class="badge" style="background:rgba(239,68,68,.16);color:#f87171;">&#9679; High risk</span>';
    }
    if ($level === 'Medium') {
        return '<span class="badge" style="background:rgba(245,158,11,.16);color:#fbbf24;">&#9679; Medium risk</span>';
    }
    return '<span class="badge" style="background:rgba(34,197,94,.16);color:#4ade80;">&#9679; Low risk</span>';
}

// 1. Monday–Sunday daily breakdown (strictly scoped to logged-in employee/intern)
$days = [];
$week_original  = 0;
$week_revised   = 0;
$week_completed = 0;

for ($i = 0; $i < 7; $i++) {
    $d = date('Y-m-d', strtotime("{$mon} +{$i} days"));

    $sTarget = $pdo->prepare("
        SELECT COALESCE(SUM(deliverables_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND COALESCE(postponed_from_date, deadline) = ?
    ");
    $sTarget->execute([$eid, $d]);
    $target = (int)$sTarget->fetchColumn();

    $sPost = $pdo->prepare("
        SELECT COALESCE(SUM(deliverables_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND postponed_from_date = ?
          AND postponed_to_date IS NOT NULL
          AND postponed_to_date <> postponed_from_date
    ");
    $sPost->execute([$eid, $d]);
    $postponed = (int)$sPost->fetchColumn();

    $sRev = $pdo->prepare("
        SELECT COALESCE(SUM(deliverables_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND COALESCE(postponed_to_date, deadline) = ?
    ");
    $sRev->execute([$eid, $d]);
    $revised = (int)$sRev->fetchColumn();

    $sComp = $pdo->prepare("
        SELECT COALESCE(SUM(delivered_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND COALESCE(postponed_to_date, deadline) = ?
    ");
    $sComp->execute([$eid, $d]);
    $completed = (int)$sComp->fetchColumn();

    $pct  = $revised > 0 ? min(100, (int)round(($completed / $revised) * 100)) : 0;
    $risk = emp_risk_level($revised, $completed);

    $week_original  += $target;
    $week_revised   += $revised;
    $week_completed += $completed;

    $days[] = [
        'date'      => $d,
        'day'       => date('D', strtotime($d)),
        'short'     => date('M j', strtotime($d)),
        'target'    => $target,
        'completed' => $completed,
        'postponed' => $postponed,
        'revised'   => $revised,
        'pct'       => $pct,
        'risk'      => $risk,
        'is_today'  => ($d === date('Y-m-d')),
    ];
}

$week_pending = max(0, $week_revised - $week_completed);
$week_pct     = $week_revised > 0 ? min(100, (int)round(($week_completed / $week_revised) * 100)) : 0;
$week_risk    = emp_risk_level($week_revised, $week_completed);

// 2. Upcoming deadlines (only this employee/intern's incomplete tasks)
$upStmt = $pdo->prepare("
    SELECT t.*, m.full_name AS manager_name
    FROM tasks t
    LEFT JOIN users m ON m.id = t.assigned_manager_id
    WHERE t.assigned_employee_id = ?
      AND t.status NOT IN ('Completed', 'Approved')
    ORDER BY COALESCE(t.postponed_to_date, t.deadline) ASC, t.created_at DESC
");
$upStmt->execute([$eid]);
$upcoming_tasks = $upStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<!-- Page Header + Week Navigation -->
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
  <div>
    <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">My risk analysis</h2>
    <p style="margin:0;font-size:13px;color:var(--text-muted);">
      Your daily and weekly progress against capacity. Only your own work is shown here.
    </p>
  </div>
  <div style="display:flex;align-items:center;gap:8px;">
    <a href="?week=<?= e($prev_week) ?>" class="btn btn-outline btn-sm" aria-label="Previous week">&lsaquo;</a>
    <a href="?week=<?= e(date('Y-m-d')) ?>" class="btn btn-outline btn-sm">This Week</a>
    <a href="?week=<?= e($next_week) ?>" class="btn btn-outline btn-sm" aria-label="Next week">&rsaquo;</a>
  </div>
</div>

<!-- Card 1: This Week Summary -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-header" style="align-items:flex-start;">
    <div>
      <h3 class="card-title" style="margin-bottom:4px;">This week</h3>
      <div style="font-size:12.5px;color:var(--text-muted);">
        <?= e($range_text) ?> &middot; <?= $week_completed ?> of <?= $week_revised ?> deliverables &middot; <?= $week_pct ?>% complete
      </div>
    </div>
    <div><?= emp_risk_badge($week_risk) ?></div>
  </div>

  <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-top:8px;">
    <div class="kpi-card" style="background:var(--bg-primary);border:1px solid var(--border-color);">
      <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Original Target</div>
      <div class="kpi-value"><?= $week_original ?></div>
    </div>
    <div class="kpi-card" style="background:var(--bg-primary);border:1px solid var(--border-color);">
      <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Revised Workload</div>
      <div class="kpi-value" style="color:var(--gold-light);"><?= $week_revised ?></div>
    </div>
    <div class="kpi-card" style="background:var(--bg-primary);border:1px solid var(--border-color);">
      <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Completed</div>
      <div class="kpi-value" style="color:var(--success);"><?= $week_completed ?></div>
    </div>
    <div class="kpi-card" style="background:var(--bg-primary);border:1px solid var(--border-color);">
      <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Pending</div>
      <div class="kpi-value" style="color:var(--gold);"><?= $week_pending ?></div>
    </div>
  </div>
</div>

<!-- Card 2: Monday to Sunday Daily Risk Analysis -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-header" style="display:block;">
    <h3 class="card-title" style="margin-bottom:4px;">Daily risk analysis</h3>
    <p style="margin:0;font-size:12.5px;color:var(--text-muted);">
      Postponed deliverables move into the revised day and are never counted twice.
    </p>
  </div>

  <div style="display:flex;flex-direction:column;">
    <?php foreach ($days as $day):
      $bar_color = $day['risk'] === 'High' ? '#ef4444' : ($day['risk'] === 'Medium' ? '#f59e0b' : '#22c55e');
    ?>
      <div style="
        display:grid;
        grid-template-columns:80px repeat(4, minmax(85px, 1fr)) minmax(100px, 1.4fr) 115px;
        gap:12px;
        align-items:center;
        padding:14px 8px;
        border-bottom:1px solid var(--border-color);
        <?= $day['is_today'] ? 'background:rgba(214,173,84,.05);border-radius:6px;' : '' ?>
      ">
        <div>
          <div style="font-size:13.5px;font-weight:700;color:<?= $day['is_today'] ? 'var(--gold-light)' : 'var(--text-white,#fff)' ?>;">
            <?= e($day['day']) ?>
          </div>
          <div style="font-size:11.5px;color:var(--text-muted);"><?= e($day['short']) ?></div>
        </div>

        <div style="font-size:12.5px;color:var(--text-soft);">
          Target <strong style="color:var(--text-white,#fff);margin-left:4px;"><?= $day['target'] ?></strong>
        </div>
        <div style="font-size:12.5px;color:var(--text-soft);">
          Completed <strong style="color:var(--success);margin-left:4px;"><?= $day['completed'] ?></strong>
        </div>
        <div style="font-size:12.5px;color:var(--text-soft);">
          Postponed <strong style="color:var(--gold);margin-left:4px;"><?= $day['postponed'] ?></strong>
        </div>
        <div style="font-size:12.5px;color:var(--text-soft);">
          Revised <strong style="color:var(--gold-light);margin-left:4px;"><?= $day['revised'] ?></strong>
        </div>

        <div style="height:6px;background:#262626;border-radius:4px;overflow:hidden;">
          <div style="height:100%;width:<?= $day['pct'] ?>%;background:<?= $bar_color ?>;border-radius:4px;"></div>
        </div>

        <div style="text-align:right;">
          <?= emp_risk_badge($day['risk']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- 3-Column Risk Legend -->
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;padding-top:16px;margin-top:4px;">
    <div style="font-size:12.5px;">
      <div style="font-weight:700;color:#4ade80;margin-bottom:3px;">&#9679; Low risk</div>
      <div style="color:var(--text-muted);">Work is on track for the revised target.</div>
    </div>
    <div style="font-size:12.5px;">
      <div style="font-weight:700;color:#fbbf24;margin-bottom:3px;">&#9679; Medium risk</div>
      <div style="color:var(--text-muted);">Some pending work needs attention this week.</div>
    </div>
    <div style="font-size:12.5px;">
      <div style="font-weight:700;color:#f87171;margin-bottom:3px;">&#9679; High risk</div>
      <div style="color:var(--text-muted);">Pending work exceeds the remaining capacity.</div>
    </div>
  </div>
</div>

<!-- Card 3: Upcoming Deadlines -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Upcoming deadlines</h3>
  </div>
  <?php if (empty($upcoming_tasks)): ?>
    <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:13px;">
      No upcoming deadlines right now.
    </div>
  <?php else: ?>
    <?php foreach ($upcoming_tasks as $ut):
      $pending_del = max(0, (int)$ut['deliverables_count'] - (int)$ut['delivered_count']);
      $eff_due     = !empty($ut['postponed_to_date']) ? $ut['postponed_to_date'] : $ut['deadline'];
      $due_fmt     = !empty($eff_due) ? date('j M Y', strtotime($eff_due)) : '—';
      $ut_payload  = $ut;
      $ut_payload['emp_name'] = $user['full_name'];
      $ut_payload['emp_code'] = $user['user_code'] ?? '';
    ?>
      <div onclick='openRiskDrawer(<?= json_encode($ut_payload, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
           class="activity-item" style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div>
          <strong style="color:var(--text-white,#fff);font-size:14px;"><?= e($ut['title']) ?></strong>
          <div class="activity-time">
            <?= $pending_del ?> <?= $pending_del === 1 ? 'deliverable' : 'deliverables' ?> pending &middot; due <?= e($due_fmt) ?>
          </div>
        </div>
        <?= status_badge($ut['status']) ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Slide-out Task Details Drawer -->
<div class="proto-drawer-backdrop" id="riskDrawerBackdrop" onclick="closeRiskDrawer()"></div>
<div class="proto-drawer" id="riskDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <h3 style="color:var(--gold-light);margin:0;">Task details</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeRiskDrawer()">Close</button>
  </div>
  <div id="riskDrawerBody" style="font-size:13px;line-height:1.7;color:var(--text-soft);margin-bottom:16px;"></div>

  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
    <a id="rd_submit_link" href="#" class="btn btn-gold btn-sm" style="flex:1;text-align:center;">Submit completion</a>
    <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="toggleRiskPostpone()">Postpone</button>
  </div>

  <form id="rd_postpone_form" action="<?= BASE_URL ?>/actions/postpone_action.php" method="POST"
        style="display:none;border-top:1px solid var(--border-color);padding-top:14px;">
    <?= csrf_field() ?>
    <input type="hidden" name="task_id" id="rd_postpone_id">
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
function openRiskDrawer(t) {
  const drive = t.drive_link
    ? '<p><strong>Google Drive:</strong> <a href="' + t.drive_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Drive Link &#8599;</a></p>'
    : '';
  const ref = t.reference_link
    ? '<p><strong>Reference Link:</strong> <a href="' + t.reference_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Reference &#8599;</a></p>'
    : '';
  const deadlineText = (t.status === 'Postponed' && t.postponed_to_date)
    ? t.postponed_to_date + ' (Moved from ' + (t.postponed_from_date || t.deadline) + ')'
    : (t.deadline || '—');

  document.getElementById('riskDrawerBody').innerHTML =
    '<p><strong style="color:var(--gold-light);font-size:16px;">' + t.title + '</strong><br>' +
    '<small>' + (t.task_code || '') + ' &middot; ' + (t.category || '') + '</small></p>' +
    '<p><strong>Client:</strong> ' + (t.client_name || '—') + '<br>' +
    '<strong>Deliverables:</strong> ' + (t.delivered_count || 0) + ' / ' + (t.deliverables_count || 0) + '<br>' +
    '<strong>Time slot:</strong> ' + (t.time_slot || '—') + '<br>' +
    '<strong>Deadline:</strong> ' + deadlineText + '<br>' +
    '<strong>Manager:</strong> ' + (t.manager_name || '—') + '<br>' +
    '<strong>Priority:</strong> ' + (t.priority || '—') + ' &middot; <strong>Risk:</strong> ' + (t.risk_level || '—') + '<br>' +
    '<strong>Status:</strong> ' + (t.status || '—') + '</p>' +
    '<p><strong>Instructions:</strong><br>' + (t.instructions || '—') + '</p>' + drive + ref;

  document.getElementById('rd_submit_link').href = '<?= BASE_URL ?>/employee/submissions.php?task_id=' + t.id;
  document.getElementById('rd_postpone_id').value = t.id;
  document.getElementById('rd_postpone_form').style.display = 'none';
  document.getElementById('riskDrawer').classList.add('open');
  document.getElementById('riskDrawerBackdrop').classList.add('open');
}
function toggleRiskPostpone() {
  const f = document.getElementById('rd_postpone_form');
  f.style.display = (f.style.display === 'none') ? 'block' : 'none';
}
function closeRiskDrawer() {
  document.getElementById('riskDrawer').classList.remove('open');
  document.getElementById('riskDrawerBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
