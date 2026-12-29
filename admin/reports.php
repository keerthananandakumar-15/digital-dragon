<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Reports & Analytics';
$pdo = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$sumStmt = $pdo->prepare("SELECT COUNT(*) tasks_cnt, COALESCE(SUM(delivered_count),0) del_done, COALESCE(SUM(deliverables_count),0) del_tot, SUM(status='Postponed') post_cnt FROM tasks WHERE deadline BETWEEN ? AND ?");
$sumStmt->execute([$from, $to]);
$sum = $sumStmt->fetch();

$earnStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM earnings WHERE DATE(recorded_at) BETWEEN ? AND ?");
$earnStmt->execute([$from, $to]);
$earn_total = (float)$earnStmt->fetchColumn();

$empStmt = $pdo->prepare("
    SELECT u.full_name, u.user_code,
           COUNT(t.id) total, SUM(t.status IN ('Completed','Approved')) done,
           SUM(t.status NOT IN ('Completed','Approved')) pending,
           SUM(t.status='Postponed') postponed,
           COALESCE(SUM(t.delivered_count),0) del_done, COALESCE(SUM(t.deliverables_count),0) del_tot
    FROM users u LEFT JOIN tasks t ON t.assigned_employee_id = u.id AND t.deadline BETWEEN ? AND ?
    WHERE u.role_id = 3 GROUP BY u.id ORDER BY u.full_name
");
$empStmt->execute([$from, $to]);
$emp_rows = $empStmt->fetchAll();

$postStmt = $pdo->prepare("
    SELECT t.title, t.deliverables_count, t.postponed_reason, t.postponed_from_date, t.postponed_to_date, u.full_name
    FROM tasks t JOIN users u ON u.id = t.assigned_employee_id
    WHERE t.postponed_from_date IS NOT NULL ORDER BY t.postponed_to_date DESC LIMIT 20
");
$postStmt->execute();
$post_rows = $postStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <form method="GET" class="filter-bar" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
    <div class="form-group" style="margin:0;"><label>From Date</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="form-group" style="margin:0;"><label>To Date</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <button class="btn btn-gold">Apply Filter</button>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Tasks in Range</div><div class="kpi-value"><?= (int)$sum['tasks_cnt'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Completed Deliverables</div><div class="kpi-value" style="color:var(--success);"><?= (int)$sum['del_done'] ?> / <?= (int)$sum['del_tot'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Postponements</div><div class="kpi-value" style="color:var(--gold);"><?= (int)$sum['post_cnt'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Earnings Generated</div><div class="kpi-value"><?= format_money($earn_total) ?></div></div>
</div>

<div class="card"><div class="card-header"><h3 class="card-title">Productivity by Team Member</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>ID</th><th>Total</th><th>Completed</th><th>Pending</th><th>Postponed</th><th>Deliverables</th></tr></thead>
    <tbody><?php foreach ($emp_rows as $r): ?><tr><td><strong><?= e($r['full_name']) ?></strong></td><td><?= e($r['user_code']) ?></td><td><?= (int)$r['total'] ?></td><td style="color:var(--success);"><?= (int)$r['done'] ?></td><td><?= (int)$r['pending'] ?></td><td style="color:var(--gold);"><?= (int)$r['postponed'] ?></td><td><?= (int)$r['del_done'] ?>/<?= (int)$r['del_tot'] ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>

<div class="card"><div class="card-header"><h3 class="card-title">Postponement Report</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Task</th><th>Assignee</th><th>Units</th><th>Reason</th><th>Original → Revised</th></tr></thead>
    <tbody><?php foreach ($post_rows as $p): ?><tr><td><?= e($p['title']) ?></td><td><?= e($p['full_name']) ?></td><td><?= (int)$p['deliverables_count'] ?></td><td><?= e($p['postponed_reason'] ?: '—') ?></td><td><?= e($p['postponed_from_date']) ?> → <strong><?= e($p['postponed_to_date']) ?></strong></td></tr><?php endforeach; ?></tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
