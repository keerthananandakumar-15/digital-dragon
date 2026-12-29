<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Founder Dashboard';
$pdo = getDB();

$stats = [
    'employees' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 3")->fetchColumn(),
    'managers'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 2")->fetchColumn(),
    'total'     => (int)$pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Completed'")->fetchColumn(),
    'pending'   => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('Yet to Start','Acknowledged','Going to Start','In Progress')")->fetchColumn(),
    'postponed' => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Postponed'")->fetchColumn(),
    'high_risk' => (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE risk_level = 'High' AND status != 'Completed'")->fetchColumn(),
    'earnings'  => (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM earnings")->fetchColumn(),
];
$activities = $pdo->query("SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 8")->fetchAll();
$nStmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
$nStmt->execute([$user['id']]);
$recent_notifs = $nStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Employees / Interns</div><div class="kpi-value"><?= $stats['employees'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Managers</div><div class="kpi-value"><?= $stats['managers'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Total Tasks</div><div class="kpi-value"><?= $stats['total'] ?></div><div class="kpi-sub"><?= $stats['completed'] ?> Completed</div></div>
  <div class="kpi-card"><div class="kpi-label">Pending Tasks</div><div class="kpi-value"><?= $stats['pending'] ?></div><div class="kpi-sub"><?= $stats['postponed'] ?> Postponed</div></div>
  <div class="kpi-card"><div class="kpi-label">High-Risk Active</div><div class="kpi-value" style="color:var(--danger);"><?= $stats['high_risk'] ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Approved Earnings</div><div class="kpi-value"><?= format_money($stats['earnings']) ?></div></div>
</div>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Recent Platform Activity</h3><a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline btn-sm">Reports</a></div>
    <?php foreach ($activities as $act): ?>
      <div class="activity-item"><div><strong style="color:var(--gold-light);"><?= e($act['full_name'] ?? 'System') ?>:</strong> <?= e($act['description']) ?></div><div class="activity-time"><?= e($act['action']) ?> • <?= date('d M Y, h:i A', strtotime($act['created_at'])) ?></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Latest Notifications</h3><a href="<?= BASE_URL ?>/admin/notifications.php" class="btn btn-outline btn-sm">View All</a></div>
    <?php foreach ($recent_notifs as $n): ?>
      <div class="activity-item"><strong style="color:<?= $n['is_read'] ? 'var(--text-soft)' : 'var(--gold)' ?>;"><?= e($n['title']) ?></strong><div style="color:var(--text-soft);font-size:12px;"><?= e($n['message']) ?></div><div class="activity-time"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div></div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
