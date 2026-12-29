<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Task';
$pdo = getDB();

$filter = $_GET['filter'] ?? 'All';
$sql = "SELECT t.*, m.full_name AS manager_name FROM tasks t JOIN users m ON m.id = t.assigned_manager_id WHERE t.assigned_employee_id = ?";
$params = [$user['id']];
if ($filter === 'Active')    $sql .= " AND t.status IN ('Yet to Start','Acknowledged','Going to Start','In Progress')";
elseif ($filter === 'Pending')   $sql .= " AND t.status NOT IN ('Completed','Approved','Submitted')";
elseif ($filter === 'Submitted') $sql .= " AND t.status = 'Submitted'";
elseif ($filter === 'Postponed') $sql .= " AND t.status = 'Postponed'";
elseif ($filter === 'Approved')  $sql .= " AND t.status IN ('Approved','Completed')";

$stmt = $pdo->prepare($sql . " ORDER BY t.deadline ASC");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Everything assigned to you</h3>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
      <?php foreach (['All','Active','Pending','Submitted','Postponed','Approved'] as $f): ?>
        <a href="?filter=<?= e($f) ?>" class="btn btn-sm <?= $filter === $f ? 'btn-gold' : 'btn-outline' ?>"><?= e($f) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (empty($tasks)): ?>
    <p style="color:var(--text-muted);">No tasks match this filter.</p>
  <?php else: foreach ($tasks as $t):
    $is_overdue = ($t['deadline'] < date('Y-m-d') && !in_array($t['status'], ['Completed','Approved','Submitted'], true));
  ?>
    <div style="border:1px solid var(--border-color);border-radius:10px;padding:18px;margin-bottom:16px;background:var(--bg-primary);">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
        <div>
          <strong style="color:var(--gold-light);"><?= e($t['task_code']) ?> — <?= e($t['title']) ?></strong>
          <div style="font-size:12px;color:var(--text-muted);">
            Client: <?= e($t['client_name']) ?> • Category: <?= e($t['category']) ?> • Manager: <?= e($t['manager_name']) ?>
          </div>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <?= priority_badge($t['priority']) ?>
          <?php if ($is_overdue): ?><span class="badge" style="background:rgba(239,68,68,.2);color:#f87171;">Overdue</span><?php endif; ?>
          <?= status_badge($t['status']) ?>
        </div>
      </div>

      <p style="font-size:13px;color:var(--text-soft);margin:8px 0 12px;"><?= nl2br(e($t['instructions'])) ?></p>

      <div style="font-size:12px;color:var(--text-soft);margin-bottom:12px;">
        Deliverables: <strong><?= (int)$t['delivered_count'] ?>/<?= (int)$t['deliverables_count'] ?></strong> •
        Slot: <strong><?= e($t['time_slot']) ?></strong> •
        Assigned: <?= e($t['allocation_date']) ?> •
        Deadline: <strong><?= e($t['deadline']) ?></strong>
        <?php if ($t['postponed_from_date']): ?>
          <span style="color:var(--gold);"> (Moved from <?= e($t['postponed_from_date']) ?>: <?= e($t['postponed_reason']) ?>)</span>
        <?php endif; ?>
        <?php if ($t['drive_link']): ?> • <a href="<?= e($t['drive_link']) ?>" target="_blank" style="color:var(--gold-light);">Google Drive Link</a><?php endif; ?>
      </div>

      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST" style="display:flex;gap:6px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
          <select name="status" class="form-control" style="padding:6px;font-size:12px;width:auto;">
            <?php foreach (['Yet to Start','Acknowledged','Going to Start','In Progress','Submitted'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $t['status']===$st?'selected':'' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-gold btn-sm">Update Status</button>
        </form>

        <button type="button" class="btn btn-outline btn-sm" onclick="togglePostpone(<?= (int)$t['id'] ?>)">Postpone</button>
        <a href="<?= BASE_URL ?>/employee/submissions.php?task_id=<?= (int)$t['id'] ?>" class="btn btn-outline btn-sm">Submit Work</a>
      </div>

      <form id="postpone-<?= (int)$t['id'] ?>" action="<?= BASE_URL ?>/actions/postpone_action.php" method="POST" style="display:none;margin-top:12px;padding-top:12px;border-top:1px solid var(--border-color);">
        <?= csrf_field() ?>
        <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
        <div class="form-grid" style="grid-template-columns:200px 1fr auto;align-items:end;">
          <div class="form-group" style="margin:0;"><label>Revised Date *</label><input type="date" name="revised_date" class="form-control" required></div>
          <div class="form-group" style="margin:0;"><label>Reason *</label><input type="text" name="reason" class="form-control" placeholder="Reason for postponement..." required></div>
          <button type="submit" class="btn btn-danger btn-sm">Confirm Postpone</button>
        </div>
      </form>
    </div>
  <?php endforeach; endif; ?>
</div>

<script>
function togglePostpone(id) {
  const el = document.getElementById('postpone-' + id);
  el.style.display = (el.style.display === 'none') ? 'block' : 'none';
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
