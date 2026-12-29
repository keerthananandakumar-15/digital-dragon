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
    <thead><tr><th>Code / Task</th><th>Employee / Mgr</th><th>Deadline / Slot</th><th>Deliv. / Rate</th><th>Priority / Risk</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($tasks as $t): ?>
        <tr>
          <td><strong style="color:var(--gold-light);"><?= e($t['task_code']) ?></strong><br><?= e($t['title']) ?><br><small style="color:var(--text-muted);"><?= e($t['client_name']) ?></small></td>
          <td><?= e($t['employee_name']) ?><br><small style="color:var(--text-muted);">Mgr: <?= e($t['manager_name']) ?></small></td>
          <td><?= e($t['deadline']) ?><br><small style="color:var(--text-soft);"><?= e($t['time_slot']) ?></small></td>
          <td><?= (int)$t['deliverables_count'] ?> unit(s)<br><small style="color:var(--gold);"><?= format_money((float)$t['rate_per_deliverable']) ?>/ea</small></td>
          <td><?= priority_badge($t['priority']) ?><div style="margin-top:4px;"><?= risk_badge($t['risk_level']) ?></div></td>
          <td><?= status_badge($t['status']) ?></td>
          <td>
  <button type="button" class="btn btn-outline btn-sm"
    onclick='openEditTask(<?= json_encode([
      "id" => (int)$t["id"],
      "title" => $t["title"],
      "client_name" => $t["client_name"],
      "category" => $t["category"],
      "instructions" => $t["instructions"],
      "assigned_employee_id" => (int)$t["assigned_employee_id"],
      "assigned_manager_id" => (int)$t["assigned_manager_id"],
      "deliverables_count" => (int)$t["deliverables_count"],
      "estimated_hours" => (float)$t["estimated_hours"],
      "difficulty" => (int)$t["difficulty"],
      "allocation_date" => $t["allocation_date"],
      "deadline" => $t["deadline"],
      "time_slot" => $t["time_slot"],
      "priority" => $t["priority"],
      "risk_level" => $t["risk_level"],
      "status" => $t["status"],
      "rate_per_deliverable" => (float)$t["rate_per_deliverable"],
      "supporting_link" => $t["supporting_link"] ?? "",
      "drive_link" => $t["drive_link"] ?? ""
    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
</td>

        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<!-- Edit Task Drawer -->
<div class="proto-drawer-backdrop" id="editTaskBackdrop" onclick="closeEditTask()"></div>
<div class="proto-drawer" id="editTaskDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h3 style="color:var(--gold-light);margin:0;">Edit Task</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeEditTask()">Close</button>
  </div>
  <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="edit_task">
    <input type="hidden" name="task_id" id="et_id">
    <div class="form-group"><label>Task Title *</label><input type="text" name="title" id="et_title" class="form-control" required></div>
    <div class="form-group"><label>Client Name *</label><input type="text" name="client_name" id="et_client" class="form-control" required></div>
    <div class="form-group"><label>Category *</label><input type="text" name="category" id="et_category" class="form-control" required></div>
    <div class="form-group"><label>Employee *</label><select name="assigned_employee_id" id="et_emp" class="form-control" required><?php foreach ($employees as $emp): ?><option value="<?= (int)$emp['id'] ?>"><?= e($emp['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Manager *</label><select name="assigned_manager_id" id="et_mgr" class="form-control" required><?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Deliverables *</label><input type="number" name="deliverables_count" id="et_deliv" class="form-control" min="1" required></div>
    <div class="form-group"><label>Est. Hours *</label><input type="number" step="0.5" min="0.5" name="estimated_hours" id="et_hours" class="form-control" required></div>
    <div class="form-group"><label>Difficulty (1-5)</label><select name="difficulty" id="et_diff" class="form-control"><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option><option value="5">5</option></select></div>
    <div class="form-group"><label>Allocation Date *</label><input type="date" name="allocation_date" id="et_alloc" class="form-control" required></div>
    <div class="form-group"><label>Deadline *</label><input type="date" name="deadline" id="et_deadline" class="form-control" required></div>
    <div class="form-group"><label>Time Slot</label><input type="text" name="time_slot" id="et_slot" class="form-control"></div>
    <div class="form-group"><label>Priority</label><select name="priority" id="et_priority" class="form-control"><?php foreach (TASK_PRIORITIES as $p): ?><option><?= e($p) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Risk Level</label><select name="risk_level" id="et_risk" class="form-control"><?php foreach (TASK_RISKS as $r): ?><option><?= e($r) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Status</label><select name="status" id="et_status" class="form-control"><?php foreach (TASK_STATUSES as $st): ?><option><?= e($st) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Rate / Deliverable (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" min="0" name="rate_per_deliverable" id="et_rate" class="form-control"></div>
    <div class="form-group"><label>Google Drive Link</label><input type="url" name="drive_link" id="et_drive" class="form-control"></div>
    <div class="form-group"><label>Supporting Docs Link</label><input type="url" name="supporting_link" id="et_support" class="form-control"></div>
    <div class="form-group"><label>Instructions *</label><textarea name="instructions" id="et_instr" class="form-control" required></textarea></div>
    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-gold" style="flex:1;">Save Changes</button>
      <button type="button" class="btn btn-outline" onclick="closeEditTask()">Cancel</button>
    </div>
  </form>
</div>
<script>
function openEditTask(t) {
  document.getElementById('et_id').value = t.id;
  document.getElementById('et_title').value = t.title;
  document.getElementById('et_client').value = t.client_name;
  document.getElementById('et_category').value = t.category;
  document.getElementById('et_emp').value = t.assigned_employee_id;
  document.getElementById('et_mgr').value = t.assigned_manager_id;
  document.getElementById('et_deliv').value = t.deliverables_count;
  document.getElementById('et_hours').value = t.estimated_hours;
  document.getElementById('et_diff').value = t.difficulty;
  document.getElementById('et_alloc').value = t.allocation_date;
  document.getElementById('et_deadline').value = t.deadline;
  document.getElementById('et_slot').value = t.time_slot;
  document.getElementById('et_priority').value = t.priority;
  document.getElementById('et_risk').value = t.risk_level;
  document.getElementById('et_status').value = t.status;
  document.getElementById('et_rate').value = t.rate_per_deliverable;
  document.getElementById('et_drive').value = t.drive_link;
  document.getElementById('et_support').value = t.supporting_link;
  document.getElementById('et_instr').value = t.instructions;
  document.getElementById('editTaskDrawer').classList.add('open');
  document.getElementById('editTaskBackdrop').classList.add('open');
}
function closeEditTask() {
  document.getElementById('editTaskDrawer').classList.remove('open');
  document.getElementById('editTaskBackdrop').classList.remove('open');
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
