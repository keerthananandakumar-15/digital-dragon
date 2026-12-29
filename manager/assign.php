<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Assign Work';
$pdo = getDB();
$mid = (int)$user['id'];

$tStmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.user_code
    FROM manager_employees me
    JOIN users u ON u.id = me.employee_id
    WHERE me.manager_id = ? AND u.status = 'active'
    ORDER BY u.full_name
");
$tStmt->execute([$mid]);
$my_team = $tStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_team_task') {
    verify_csrf();
    $title      = trim($_POST['title'] ?? '');
    $client     = trim($_POST['client_name'] ?? '');
    $category   = trim($_POST['category'] ?? '');
    $instr      = trim($_POST['instructions'] ?? '');
    $emp_id     = (int)($_POST['assigned_employee_id'] ?? 0);
    $deliv      = max(1, (int)($_POST['deliverables_count'] ?? 1));
    $alloc_date = $_POST['allocation_date'] ?? date('Y-m-d');
    $deadline   = $_POST['deadline'] ?? date('Y-m-d');
    $time_slot  = trim($_POST['time_slot'] ?? 'Morning');
    $priority   = in_array($_POST['priority'] ?? '', ['Low','Medium','High'], true) ? $_POST['priority'] : 'Medium';
    $drive      = trim($_POST['drive_link'] ?? '');
    $ref_link   = trim($_POST['reference_link'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');

    if ($title !== '' && in_array($emp_id, array_column($my_team, 'id'), true)) {
        $code = generate_task_code();
        $pdo->prepare("
            INSERT INTO tasks (
                task_code, title, client_name, category, instructions,
                assigned_employee_id, assigned_manager_id, created_by,
                deliverables_count, allocation_date, deadline, time_slot,
                priority, drive_link, reference_link, notes
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $code, $title, $client, $category, $instr,
            $emp_id, $mid, $mid,
            $deliv, $alloc_date, $deadline, $time_slot,
            $priority, $drive ?: null, $ref_link ?: null, $notes ?: null
        ]);

        create_notification($emp_id, 'New Task Assigned', "Manager {$user['full_name']} assigned '{$title}' ({$deliv} deliverables). Due: {$deadline}.", 'task', '/employee/tasks.php');
        foreach ($pdo->query("SELECT id FROM users WHERE role_id = 1")->fetchAll() as $adm) {
            create_notification((int)$adm['id'], 'Manager Assigned Task', "{$user['full_name']} assigned {$code} ({$title}).", 'task', '/admin/tasks.php');
        }
        set_flash('success', "Task {$code} assigned successfully.");
    } else {
        set_flash('error', 'Please fill required fields and choose an employee from your own team.');
    }
    header('Location: ' . BASE_URL . '/manager/assign.php');
    exit;
}

$aStmt = $pdo->prepare("
    SELECT t.*, u.full_name AS employee_name, u.user_code
    FROM tasks t
    JOIN users u ON u.id = t.assigned_employee_id
    WHERE t.assigned_manager_id = ?
    ORDER BY t.created_at DESC
");
$aStmt->execute([$mid]);
$recent = $aStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Assign Work to Your Team</h3>
    <a href="<?= BASE_URL ?>/manager/review.php" class="btn btn-outline btn-sm">Review Submissions</a>
  </div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="assign_team_task">
    <div class="form-grid">
      <div class="form-group"><label>Task Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label>Client Name *</label><input type="text" name="client_name" class="form-control" required></div>
      <div class="form-group"><label>Work Category *</label><input type="text" name="category" class="form-control" required></div>
      <div class="form-group"><label>Assignee (Your Team Only) *</label>
        <select name="assigned_employee_id" class="form-control" required>
          <option value="">-- Select --</option>
          <?php foreach ($my_team as $m): ?>
            <option value="<?= (int)$m['id'] ?>"><?= e($m['full_name'] . ' (' . $m['user_code'] . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Deliverables *</label><input type="number" name="deliverables_count" class="form-control" min="1" value="1" required></div>
      <div class="form-group"><label>Assigned Date *</label><input type="date" name="allocation_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-group"><label>Deadline *</label><input type="date" name="deadline" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required></div>
      <div class="form-group"><label>Time Slot</label>
        <select name="time_slot" class="form-control">
          <option>Morning</option>
          <option>Afternoon</option>
          <option>Evening</option>
        </select>
      </div>
      <div class="form-group"><label>Priority</label>
        <select name="priority" class="form-control">
          <option>Low</option>
          <option selected>Medium</option>
          <option>High</option>
        </select>
      </div>
      <div class="form-group"><label>Google Drive Link</label><input type="url" name="drive_link" class="form-control" placeholder="https://drive.google.com/..."></div>
      <div class="form-group"><label>Reference Link</label><input type="url" name="reference_link" class="form-control" placeholder="https://..."></div>
    </div>
    <div class="form-group"><label>Instructions *</label><textarea name="instructions" class="form-control" required></textarea></div>
    <div class="form-group"><label>Additional Notes</label><textarea name="notes" class="form-control"></textarea></div>
    <button type="submit" class="btn btn-gold">Assign Task</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Recent Assignments (<?= count($recent) ?>)</h3></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Task / Client</th>
          <th>Category</th>
          <th>Assignee</th>
          <th>Deadline</th>
          <th>Progress</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Reference Link</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $t): ?>
          <tr>
            <td><strong><?= e($t['title']) ?></strong><br><small style="color:var(--text-muted);"><?= e($t['client_name']) ?></small></td>
            <td><?= e($t['category']) ?></td>
            <td><?= e($t['employee_name']) ?><br><small><?= e($t['user_code']) ?></small></td>
            <td><?= e($t['deadline']) ?></td>
            <td><?= (int)$t['delivered_count'] ?>/<?= (int)$t['deliverables_count'] ?></td>
            <td><?= priority_badge($t['priority']) ?></td>
            <td><?= status_badge($t['status']) ?></td>
            <td>
              <?php if (!empty($t['reference_link'])): ?>
                <a href="<?= e($t['reference_link']) ?>" target="_blank" style="color:var(--gold-light);font-size:12px;">Open &#8599;</a>
              <?php else: ?>
                <span style="color:var(--text-muted);font-size:12px;">—</span>
              <?php endif; ?>
            </td>
            <td>
              <button type="button" class="btn btn-outline btn-sm"
                onclick='openMgrEditTask(<?= json_encode([
                  "id" => (int)$t["id"],
                  "title" => $t["title"],
                  "client_name" => $t["client_name"],
                  "category" => $t["category"],
                  "instructions" => $t["instructions"],
                  "assigned_employee_id" => (int)$t["assigned_employee_id"],
                  "deliverables_count" => (int)$t["deliverables_count"],
                  "estimated_hours" => (float)($t["estimated_hours"] ?? 2.0),
                  "difficulty" => (int)($t["difficulty"] ?? 3),
                  "allocation_date" => $t["allocation_date"],
                  "deadline" => $t["deadline"],
                  "time_slot" => $t["time_slot"],
                  "priority" => $t["priority"],
                  "risk_level" => $t["risk_level"] ?? "Low",
                  "status" => $t["status"],
                  "drive_link" => $t["drive_link"] ?? "",
                  "reference_link" => $t["reference_link"] ?? ""
                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Assigned Task Drawer -->
<div class="proto-drawer-backdrop" id="mgrEditTaskBackdrop" onclick="closeMgrEditTask()"></div>
<div class="proto-drawer" id="mgrEditTaskDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h3 style="color:var(--gold-light);margin:0;">Edit Assigned Task</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeMgrEditTask()">Close</button>
  </div>
  <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="edit_task">
    <input type="hidden" name="task_id" id="met_id">
    <div class="form-group"><label>Task Title *</label><input type="text" name="title" id="met_title" class="form-control" required></div>
    <div class="form-group"><label>Client Name *</label><input type="text" name="client_name" id="met_client" class="form-control" required></div>
    <div class="form-group"><label>Category *</label><input type="text" name="category" id="met_category" class="form-control" required></div>
    <div class="form-group"><label>Employee / Intern *</label>
      <select name="assigned_employee_id" id="met_emp" class="form-control" required>
        <?php foreach ($my_team as $emp): ?>
          <option value="<?= (int)$emp['id'] ?>"><?= e($emp['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Deliverables *</label><input type="number" name="deliverables_count" id="met_deliv" class="form-control" min="1" required></div>
    <div class="form-group"><label>Est. Hours *</label><input type="number" step="0.5" min="0.5" name="estimated_hours" id="met_hours" class="form-control" required></div>
    <div class="form-group"><label>Difficulty (1-5)</label>
      <select name="difficulty" id="met_diff" class="form-control">
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
      </select>
    </div>
    <div class="form-group"><label>Allocation Date *</label><input type="date" name="allocation_date" id="met_alloc" class="form-control" required></div>
    <div class="form-group"><label>Deadline *</label><input type="date" name="deadline" id="met_deadline" class="form-control" required></div>
    <div class="form-group"><label>Time Slot</label><input type="text" name="time_slot" id="met_slot" class="form-control"></div>
    <div class="form-group"><label>Priority</label>
      <select name="priority" id="met_priority" class="form-control">
        <?php foreach (TASK_PRIORITIES as $p): ?><option><?= e($p) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Risk Level</label>
      <select name="risk_level" id="met_risk" class="form-control">
        <?php foreach (TASK_RISKS as $r): ?><option><?= e($r) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Status</label>
      <select name="status" id="met_status" class="form-control">
        <?php foreach (TASK_STATUSES as $st): ?><option><?= e($st) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Google Drive Link</label><input type="url" name="drive_link" id="met_drive" class="form-control" placeholder="https://drive.google.com/..."></div>
    <div class="form-group"><label>Reference Link</label><input type="url" name="reference_link" id="met_ref" class="form-control" placeholder="https://..."></div>
    <div class="form-group"><label>Instructions *</label><textarea name="instructions" id="met_instr" class="form-control" required></textarea></div>
    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-gold" style="flex:1;">Save Changes</button>
      <button type="button" class="btn btn-outline" onclick="closeMgrEditTask()">Cancel</button>
    </div>
  </form>
</div>

<script>
function openMgrEditTask(t) {
  document.getElementById('met_id').value = t.id;
  document.getElementById('met_title').value = t.title;
  document.getElementById('met_client').value = t.client_name;
  document.getElementById('met_category').value = t.category;
  document.getElementById('met_emp').value = t.assigned_employee_id;
  document.getElementById('met_deliv').value = t.deliverables_count;
  document.getElementById('met_hours').value = t.estimated_hours;
  document.getElementById('met_diff').value = t.difficulty;
  document.getElementById('met_alloc').value = t.allocation_date;
  document.getElementById('met_deadline').value = t.deadline;
  document.getElementById('met_slot').value = t.time_slot;
  document.getElementById('met_priority').value = t.priority;
  document.getElementById('met_risk').value = t.risk_level;
  document.getElementById('met_status').value = t.status;
  document.getElementById('met_drive').value = t.drive_link || '';
  document.getElementById('met_ref').value = t.reference_link || '';
  document.getElementById('met_instr').value = t.instructions;
  document.getElementById('mgrEditTaskDrawer').classList.add('open');
  document.getElementById('mgrEditTaskBackdrop').classList.add('open');
}
function closeMgrEditTask() {
  document.getElementById('mgrEditTaskDrawer').classList.remove('open');
  document.getElementById('mgrEditTaskBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>