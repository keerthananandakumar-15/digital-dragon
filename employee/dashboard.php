<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Workspace';
$pdo = getDB(); $eid = (int)$user['id'];
$s1 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_employee_id = ?"); $s1->execute([$eid]); $total_tasks = (int)$s1->fetchColumn();
$s2 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_employee_id = ? AND status = 'Completed'"); $s2->execute([$eid]); $done_tasks = (int)$s2->fetchColumn();
$s3 = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE employee_id = ? AND review_status = 'Pending'"); $s3->execute([$eid]); $pending_subs = (int)$s3->fetchColumn();
$s4 = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM earnings WHERE employee_id = ?"); $s4->execute([$eid]); $my_earnings = (float)$s4->fetchColumn();
$nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6"); $nStmt->execute([$eid]); $notifs = $nStmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Assigned Tasks</div><div class="kpi-value"><?= $total_tasks ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Completed</div><div class="kpi-value" style="color:var(--success);"><?= $done_tasks ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Pending Review</div><div class="kpi-value" style="color:var(--gold);"><?= $pending_subs ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Approved Earnings</div><div class="kpi-value"><?= format_money($my_earnings) ?></div></div>
</div>
<div class="card"><div class="card-header"><h3 class="card-title">Recent Notifications</h3><a href="<?= BASE_URL ?>/employee/tasks.php" class="btn btn-gold btn-sm">My Tasks</a></div>
  <?php foreach ($notifs as $n): ?><div class="activity-item"><strong style="color:var(--gold-light);"><?= e($n['title']) ?></strong><p style="font-size:13px;color:var(--text-soft);"><?= e($n['message']) ?></p><div class="activity-time"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div></div><?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>