<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Task Allocation';
$pdo = getDB();

$employees = $pdo->query("SELECT id, full_name FROM users WHERE role_id = 3 AND status = 'active' ORDER BY full_name")->fetchAll();
$managers  = $pdo->query("SELECT id, full_name FROM users WHERE role_id = 2 AND status = 'active' ORDER BY full_name")->fetchAll();

$status_filter = $_GET['status'] ?? '';
$sql = "SELECT t.*, e.full_name AS employee_name, m.full_name AS manager_name FROM tasks t JOIN users e ON e.id = t.assigned_employee_id JOIN users m ON m.id = t.assigned_manager_id";
$params = [];
if ($status_filter !== '' && in_array($status_filter, TASK_STATUSES, true)) { $sql .= " WHERE t.status = ?"; $params[] = $status_filter; }
$stmt = $pdo->prepare($sql . " ORDER BY t.created_at DESC");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Allocate New Task</h3><a href="<?= BASE_URL ?>/admin/simulator.php" class="btn btn-outline btn-sm">Open What-If Simulator</a></div>
  <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST">
    <?= csrf_field() ?><input type="hidden" name="action" value="create_task">
    <div class="form-grid">
      <div class="form-group"><label>Task Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label>Client Name *</label><input type="text" name="client_name" class="form-control" required></div>
      <div class="form-group"><label>Category *</label><input type="text" name="category" class="form-control" required></div>
      <div class="form-group"><label>Employee *</label><select name="assigned_employee_id" class="form-control" required><option value="">-- Select --</option><?php foreach ($employees as $emp): ?><option value="<?= (int)$emp['id'] ?>"><?= e($emp['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Manager *</label><select name="assigned_manager_id" class="form-control" required><option value="">-- Select --</option><?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Deliverables *</label><input type="number" name="deliverables_count" class="form-control" min="1" value="1" required></div>
      <div class="form-group"><label>Est. Hours *</label><input type="number" step="0.5" min="0.5" name="estimated_hours" class="form-control" value="2.0" required></div>
      <div class="form-group"><label>Difficulty (1-5)</label><select name="difficulty" class="form-control"><option value="1">1 - Very Easy</option><option value="2">2 - Easy</option><option value="3" selected>3 - Moderate</option><option value="4">4 - Hard</option><option value="5">5 - Very Hard</option></select></div>
      <div class="form-group"><label>Allocation Date *</label><input type="date" name="allocation_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-group"><label>Deadline *</label><input type="date" name="deadline" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required></div>
      <div class="form-group"><label>Time Slot</label><input type="text" name="time_slot" class="form-control" value="09:00 AM - 06:00 PM"></div>
      <div class="form-group"><label>Priority</label><select name="priority" class="form-control"><?php foreach (TASK_PRIORITIES as $p): ?><option><?= e($p) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Risk Level</label><select name="risk_level" class="form-control"><?php foreach (TASK_RISKS as $r): ?><option><?= e($r) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Rate / Deliverable (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" min="0" name="rate_per_deliverable" class="form-control" value="500.00"></div>
      <div class="form-group"><label>Google Drive Link</label><input type="url" name="drive_link" class="form-control"></div>
      <div class="form-group"><label>Supporting Docs Link</label><input type="url" name="supporting_link" class="form-control"></div>
    </div>
    <div class="form-group"><label>Instructions *</label><textarea name="instructions" class="form-control" required></textarea></div>
    <button type="submit" class="btn btn-gold">Allocate Task</button>
  </form>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">All Tasks (<?= count($tasks) ?>)</h3>
    <form method="GET" class="filter-bar"><select name="status" class="form-control" onchange="this.form.submit()"><option value="">All Statuses</option><?php foreach (TASK_STATUSES as $st): ?><option <?= $status_filter === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Code / Task</th><th>Employee / Mgr</th><th>Deadline / Slot</th><th>Deliv. / Rate</th><th>Priority / Risk</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($tasks as $t): ?>
        <tr>
          <td><strong style="color:var(--gold-light);"><?= e($t['task_code']) ?></strong><br><?= e($t['title']) ?><br><small style="color:var(--text-muted);"><?= e($t['client_name']) ?></small></td>
          <td><?= e($t['employee_name']) ?><br><small style="color:var(--text-muted);">Mgr: <?= e($t['manager_name']) ?></small></td>
          <td><?= e($t['deadline']) ?><br><small style="color:var(--text-soft);"><?= e($t['time_slot']) ?></small></td>
          <td><?= (int)$t['deliverables_count'] ?> unit(s)<br><small style="color:var(--gold);"><?= format_money((float)$t['rate_per_deliverable']) ?>/ea</small></td>
          <td><?= priority_badge($t['priority']) ?><div style="margin-top:4px;"><?= risk_badge($t['risk_level']) ?></div></td>
          <td><?= status_badge($t['status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
