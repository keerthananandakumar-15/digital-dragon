<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Manager Dashboard';
$pdo = getDB();
$mid = (int)$user['id'];
$s1 = $pdo->prepare("SELECT COUNT(*) FROM manager_employees WHERE manager_id = ?"); $s1->execute([$mid]); $team_count = (int)$s1->fetchColumn();
$s2 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_manager_id = ?"); $s2->execute([$mid]); $total_tasks = (int)$s2->fetchColumn();
$s3 = $pdo->prepare("SELECT s.review_status, COUNT(*) c FROM submissions s JOIN tasks t ON t.id = s.task_id WHERE t.assigned_manager_id = ? GROUP BY s.review_status");
$s3->execute([$mid]);
$rev = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
foreach ($s3->fetchAll() as $row) $rev[$row['review_status']] = (int)$row['c'];
$nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6"); $nStmt->execute([$mid]); $recent_notifs = $nStmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Assigned Employees</div><div class="kpi-value"><?= $team_count ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Supervised Tasks</div><div class="kpi-value"><?= $total_tasks ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Pending Reviews</div><div class="kpi-value" style="color:var(--gold);"><?= $rev['Pending'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Approved</div><div class="kpi-value" style="color:var(--success);"><?= $rev['Approved'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Rejected</div><div class="kpi-value" style="color:var(--danger);"><?= $rev['Rejected'] ?></div></div>
</div>
<div class="card"><div class="card-header"><h3 class="card-title">Recent Notifications</h3><a href="<?= BASE_URL ?>/manager/review.php" class="btn btn-gold btn-sm">Review Queue</a></div>
  <?php foreach ($recent_notifs as $n): ?><div class="activity-item"><strong style="color:var(--gold-light);"><?= e($n['title']) ?></strong><p style="font-size:13px;color:var(--text-soft);"><?= e($n['message']) ?></p><div class="activity-time"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div></div><?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>