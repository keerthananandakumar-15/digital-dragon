<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Team Reports';
$pdo = getDB();

$mid  = (int)$user['id'];
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-27 days'));
$to   = $_GET['to']   ?? date('Y-m-d');

// 1. Summary KPIs (strictly scoped to this manager's team within date range)
$sumStmt = $pdo->prepare("
    SELECT COUNT(*) AS tasks_in_range,
           COALESCE(SUM(delivered_count), 0) AS del_done,
           COALESCE(SUM(deliverables_count), 0) AS del_total,
           SUM(CASE WHEN status = 'Postponed' OR postponed_from_date IS NOT NULL THEN 1 ELSE 0 END) AS postponements
    FROM tasks
    WHERE assigned_manager_id = ?
      AND deadline BETWEEN ? AND ?
");
$sumStmt->execute([$mid, $from, $to]);
$sum = $sumStmt->fetch() ?: [];

$tasks_in_range = (int)($sum['tasks_in_range'] ?? 0);
$del_done       = (int)($sum['del_done'] ?? 0);
$del_total      = (int)($sum['del_total'] ?? 0);
$postponements  = (int)($sum['postponements'] ?? 0);
$pending_work   = max(0, $del_total - $del_done);

// 2. Team Performance table (only employees/interns assigned to this manager)
$tpStmt = $pdo->prepare("
    SELECT u.id,
           u.full_name,
           u.user_code,
           COUNT(t.id) AS total_tasks,
           SUM(CASE WHEN t.status IN ('Completed', 'Approved') THEN 1 ELSE 0 END) AS completed_tasks,
           SUM(CASE WHEN t.status NOT IN ('Completed', 'Approved') THEN 1 ELSE 0 END) AS pending_tasks,
           COALESCE(SUM(t.delivered_count), 0) AS del_done,
           COALESCE(SUM(t.deliverables_count), 0) AS del_total
    FROM manager_employees me
    JOIN users u ON u.id = me.employee_id
    LEFT JOIN tasks t
           ON t.assigned_employee_id = u.id
          AND t.assigned_manager_id = ?
          AND t.deadline BETWEEN ? AND ?
    WHERE me.manager_id = ?
    GROUP BY u.id
    ORDER BY u.full_name ASC
");
$tpStmt->execute([$mid, $from, $to, $mid]);
$team_perf = $tpStmt->fetchAll();

// 3. Postponements list (for this manager's team)
$pStmt = $pdo->prepare("
    SELECT t.title,
           t.postponed_reason,
           t.postponed_from_date,
           COALESCE(t.postponed_to_date, t.deadline) AS revised_date,
           u.full_name AS employee_name
    FROM tasks t
    JOIN users u ON u.id = t.assigned_employee_id
    WHERE t.assigned_manager_id = ?
      AND (t.status = 'Postponed' OR t.postponed_from_date IS NOT NULL)
      AND (
          t.deadline BETWEEN ? AND ?
          OR t.postponed_from_date BETWEEN ? AND ?
      )
    ORDER BY COALESCE(t.postponed_to_date, t.deadline) DESC
");
$pStmt->execute([$mid, $from, $to, $from, $to]);
$post_list = $pStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<!-- Header + Date Range Filter -->
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
  <div>
    <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">Team reports</h2>
    <p style="margin:0;font-size:13px;color:var(--text-muted);">
      Delivery and postponements for your team only.
    </p>
  </div>
  <form method="GET" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;">
    <input type="date" name="from" value="<?= e($from) ?>" class="form-control" style="width:auto;" onchange="this.form.submit()">
    <span style="font-size:13px;color:var(--text-muted);">to</span>
    <input type="date" name="to" value="<?= e($to) ?>" class="form-control" style="width:auto;" onchange="this.form.submit()">
  </form>
</div>

<!-- 4 Summary KPI Cards -->
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Tasks in Range</div>
    <div class="kpi-value"><?= $tasks_in_range ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Deliverables Completed</div>
    <div class="kpi-value" style="color:var(--success);"><?= $del_done ?>/<?= $del_total ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Postponements</div>
    <div class="kpi-value" style="color:var(--gold);"><?= $postponements ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Pending Work</div>
    <div class="kpi-value" style="color:var(--gold-light);"><?= $pending_work ?></div>
  </div>
</div>

<!-- Team Performance Table -->
<div class="card" style="margin-bottom:20px;">
  <div class="card-header">
    <h3 class="card-title">Team performance</h3>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>MEMBER</th>
          <th>TASKS</th>
          <th>COMPLETED</th>
          <th>PENDING</th>
          <th>DELIVERABLES</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($team_perf)): ?>
          <tr>
            <td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">
              No team members assigned yet.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($team_perf as $r): ?>
            <tr>
              <td>
                <strong><?= e($r['full_name']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($r['user_code'] ?: '—') ?></small>
              </td>
              <td><?= (int)$r['total_tasks'] ?></td>
              <td style="color:var(--success);font-weight:600;"><?= (int)$r['completed_tasks'] ?></td>
              <td><?= (int)$r['pending_tasks'] ?></td>
              <td><strong style="color:var(--gold-light);"><?= (int)$r['del_done'] ?>/<?= (int)$r['del_total'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Postponements List -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Postponements</h3>
  </div>
  <?php if (empty($post_list)): ?>
    <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:13px;">
      No postponements recorded in this date range.
    </div>
  <?php else: ?>
    <?php foreach ($post_list as $p):
      $orig = !empty($p['postponed_from_date']) ? date('j M Y', strtotime($p['postponed_from_date'])) : '—';
      $rev  = !empty($p['revised_date']) ? date('j M Y', strtotime($p['revised_date'])) : '—';
      $reason = trim($p['postponed_reason'] ?? '') !== '' ? $p['postponed_reason'] : 'No reason provided';
    ?>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:12px 4px;border-bottom:1px solid var(--border-color);">
        <div>
          <strong style="color:var(--text-white,#fff);font-size:14px;"><?= e($p['title']) ?></strong>
          <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
            <?= e($p['employee_name']) ?> &middot; <?= e($reason) ?>
          </div>
        </div>
        <div style="font-size:12.5px;color:var(--gold-light);white-space:nowrap;">
          <?= e($orig) ?> &rarr; <strong><?= e($rev) ?></strong>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
