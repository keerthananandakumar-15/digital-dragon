<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'Notifications';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user['id']]);
$notifs = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Your Notifications</h3>
    <form action="<?= BASE_URL ?>/actions/notification_action.php" method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="mark_all"><button class="btn btn-outline btn-sm">Mark All Read</button></form>
  </div>
  <?php foreach ($notifs as $n): ?>
    <div class="activity-item" style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
      <div><strong style="color:<?= $n['is_read'] ? 'var(--text-soft)' : 'var(--gold)' ?>;"><?= e($n['title']) ?></strong><p style="font-size:13px;color:var(--text-soft);"><?= e($n['message']) ?></p><div class="activity-time"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div></div>
      <?php if (!$n['is_read']): ?><form action="<?= BASE_URL ?>/actions/notification_action.php" method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="mark_one"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-gold btn-sm">Read</button></form><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>