<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Assigned Tasks';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT t.*, m.full_name AS manager_name FROM tasks t JOIN users m ON m.id = t.assigned_manager_id WHERE t.assigned_employee_id = ? ORDER BY t.deadline ASC");
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Tasks Assigned to You (<?= count($tasks) ?>)</h3></div>
  <?php foreach ($tasks as $t): ?>
    <div style="border:1px solid var(--border-color);border-radius:10px;padding:18px;margin-bottom:16px;background:var(--bg-primary);">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
        <div><strong style="color:var(--gold-light);"><?= e($t['task_code']) ?> — <?= e($t['title']) ?></strong><div style="font-size:12px;color:var(--text-muted);">Client: <?= e($t['client_name']) ?> • Manager: <?= e($t['manager_name']) ?></div></div>
        <div style="display:flex;gap:6px;"><?= priority_badge($t['priority']) ?> <?= risk_badge($t['risk_level']) ?> <?= status_badge($t['status']) ?></div>
      </div>
      <p style="font-size:13px;color:var(--text-soft);margin:8px 0 12px;"><?= nl2br(e($t['instructions'])) ?></p>
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
        <div style="font-size:12px;color:var(--text-soft);">Deadline: <strong><?= e($t['deadline']) ?></strong> (<?= e($t['time_slot']) ?>) • Units: <?= (int)$t['deliverables_count'] ?><?php if ($t['drive_link']): ?> • <a href="<?= e($t['drive_link']) ?>" target="_blank">Client Drive</a><?php endif; ?></div>
        <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST" style="display:flex;gap:8px;">
          <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
          <select name="status" class="form-control" style="padding:6px;font-size:12px;width:auto;"><?php foreach (TASK_STATUSES as $st): ?><option value="<?= e($st) ?>" <?= $t['status']===$st?'selected':'' ?>><?= e($st) ?></option><?php endforeach; ?></select>
          <button type="submit" class="btn btn-gold btn-sm">Update</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>