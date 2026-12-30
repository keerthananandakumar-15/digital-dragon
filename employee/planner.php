<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'Weekly Planner';
$pdo = getDB();

$eid        = (int)$user['id'];
$week_input = $_GET['week'] ?? date('Y-m-d');
$wts        = strtotime($week_input) ?: time();
$mon        = date('Y-m-d', strtotime('monday this week', $wts));
$sun        = date('Y-m-d', strtotime('sunday this week', $wts));
$prev_week  = date('Y-m-d', strtotime($mon . ' -7 days'));
$next_week  = date('Y-m-d', strtotime($mon . ' +7 days'));
$range_text = date('j M Y', strtotime($mon)) . ' to ' . date('j M Y', strtotime($sun));

// Helper to compute risk level from pending deliverables
function planner_risk_level(int $revised, int $completed): string {
    $pending = max(0, $revised - $completed);
    if ($pending === 0) return 'Low';
    if ($pending <= 2) return 'Medium';
    return 'High';
}

function planner_risk_badge(string $level): string {
    if ($level === 'High') {
        return '<span class="badge" style="background:rgba(239,68,68,.16);color:#f87171;">&#9679; High risk</span>';
    }
    if ($level === 'Medium') {
        return '<span class="badge" style="background:rgba(245,158,11,.16);color:#fbbf24;">&#9679; Medium risk</span>';
    }
    return '<span class="badge" style="background:rgba(34,197,94,.16);color:#4ade80;">&#9679; Low risk</span>';
}

// Build Monday–Sunday breakdown (strictly scoped to logged-in employee/intern)
$days = [];
$week_original  = 0;
$week_revised   = 0;
$week_completed = 0;
$week_postponed = 0;

for ($i = 0; $i < 7; $i++) {
    $d = date('Y-m-d', strtotime("{$mon} +{$i} days"));

    // Original target: deliverables originally scheduled on this day
    $sTarget = $pdo->prepare("
        SELECT COALESCE(SUM(deliverables_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND COALESCE(postponed_from_date, deadline) = ?
    ");
    $sTarget->execute([$eid, $d]);
    $target = (int)$sTarget->fetchColumn();

    // Postponed: deliverables moved OUT of this original day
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

    // Revised workload: deliverables currently due on this day (never double-counted)
    $sRev = $pdo->prepare("
        SELECT COALESCE(SUM(deliverables_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND COALESCE(postponed_to_date, deadline) = ?
    ");
    $sRev->execute([$eid, $d]);
    $revised = (int)$sRev->fetchColumn();

    // Completed deliverables on this effective day
    $sComp = $pdo->prepare("
        SELECT COALESCE(SUM(delivered_count), 0)
        FROM tasks
        WHERE assigned_employee_id = ?
          AND COALESCE(postponed_to_date, deadline) = ?
    ");
    $sComp->execute([$eid, $d]);
    $completed = (int)$sComp->fetchColumn();

    $pending = max(0, $revised - $completed);
    $pct     = $revised > 0 ? min(100, (int)round(($completed / $revised) * 100)) : 0;
    $risk    = planner_risk_level($revised, $completed);

    $week_original  += $target;
    $week_revised   += $revised;
    $week_completed += $completed;
    $week_postponed += $postponed;

    $days[] = [
        'date'      => $d,
        'day'       => date('D', strtotime($d)),
        'short'     => date('M j', strtotime($d)),
        'target'    => $target,
        'completed' => $completed,
        'postponed' => $postponed,
        'revised'   => $revised,
        'pending'   => $pending,
        'pct'       => $pct,
        'risk'      => $risk,
        'is_today'  => ($d === date('Y-m-d')),
    ];
}

$week_pending = max(0, $week_revised - $week_completed);
$week_pct     = $week_revised > 0 ? min(100, (int)round(($week_completed / $week_revised) * 100)) : 0;
$week_risk    = planner_risk_level($week_revised, $week_completed);

require __DIR__ . '/../includes/header.php';
?>

<!-- Page Header + Week Navigation -->
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
  <div>
    <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">Weekly planner</h2>
    <p style="margin:0;font-size:13px;color:var(--text-muted);">
      <?= e($range_text) ?> &middot; Original targets, completed work and revised workload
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
        <?= $week_completed ?> of <?= $week_revised ?> deliverables &middot; <?= $week_pct ?>% complete
      </div>
    </div>
    <div><?= planner_risk_badge($week_risk) ?></div>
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

<!-- Card 2: Monday to Sunday Daily Breakdown -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-header" style="display:block;">
    <h3 class="card-title" style="margin-bottom:4px;">Monday to Sunday</h3>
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
          <?= planner_risk_badge($day['risk']) ?>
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

<!-- Card 3: How Postponed Work Is Counted -->
<div class="card">
  <h3 class="card-title" style="margin-bottom:8px;">How postponed work is counted</h3>
  <p style="margin:0;font-size:13px;line-height:1.65;color:var(--text-soft);">
    If two deliverables planned for Tuesday are postponed to Saturday, Tuesday keeps the original target and shows two postponed deliverables. Saturday's revised workload becomes its original target plus the two moved deliverables. Completed work leaves the pending count, and nothing is counted twice.
  </p>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
