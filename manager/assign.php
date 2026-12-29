<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Assign Work';
$pdo = getDB();
$mid = (int)$user['id'];

$tStmt = $pdo->prepare("SELECT u.id, u.full_name, u.user_code FROM manager_employees me JOIN users u ON u.id = me.employee_id WHERE me.manager_id = ? AND u.status = 'active' ORDER BY u.full_name");
$tStmt->execute([$mid]);
$my_team = $tStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_team_task') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $client = trim($_POST['client_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $instr = trim($_POST['instructions'] ?? '');
    $emp_id = (int)($_POST['assigned_employee_id'] ?? 0);
    $deliv = max(1, (int)($_POST['deliverables_count'] ?? 1));
    $alloc_date = $_POST['allocation_date'] ?? date('Y-m-d');
    $deadline = $_POST['deadline'] ?? date('Y-m-d');
    $time_slot = trim($_POST['time_slot'] ?? 'Morning');
    $priority = in_array($_POST['priority'] ?? '', ['Low','Medium','High'], true) ? $_POST['priority'] : 'Medium';
    $drive = trim($_POST['drive_link'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($title !== '' && in_array($emp_id, array_column($my_team, 'id'), true)) {
        $code = generate_task_code();
        $pdo->prepare("
            INSERT INTO tasks (task_code, title, client_name, category, instructions, assigned_employee_id, assigned_manager_id, created_by, deliverables_count, allocation_date, deadline, time_slot, priority, drive_link, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$code, $title, $client, $category, $instr, $emp_id, $mid, $mid, $deliv, $alloc_date, $deadline, $time_slot, $priority, $drive ?: null, $notes ?: null]);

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
    FROM tasks t JOIN users u ON u.id = t.assigned_employee_id
    WHERE t.assigned_manager_id = ?
    ORDER BY t.created_at DESC
");
$aStmt->execute([$mid]);
$recent = $aStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Assign Work to Your Team</h3><a href="<?= BASE_URL ?>/manager/review.php" class="btn btn-outline btn-sm">Review Submissions</a></div>
  <form method="POST">
    <?= csrf_field() ?><input type="hidden" name="action" value="assign_team_task">
    <div class="form-grid">
      <div class="form-group"><label>Task Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label>Client Name *</label><input type="text" name="client_name" class="form-control" required></div>
      <div class="form-group"><label>Work Category *</label><input type="text" name="category" class="form-control" required></div>
      <div class="form-group"><label>Assignee (Your Team Only) *</label>
        <select name="assigned_employee_id" class="form-control" required>
          <option value="">-- Select --</option>
          <?php foreach ($my_team as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name'] . ' (' . $m['user_code'] . ')') ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Deliverables *</label><input type="number" name="deliverables_count" class="form-control" min="1" value="1" required></div>
      <div class="form-group"><label>Assigned Date *</label><input type="date" name="allocation_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-group"><label>Deadline *</label><input type="date" name="deadline" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required></div>
      <div class="form-group"><label>Time Slot</label><select name="time_slot" class="form-control"><option>Morning</option><option>Afternoon</option><option>Evening</option></select></div>
      <div class="form-group"><label>Priority</label><select name="priority" class="form-control"><option>Low</option><option selected>Medium</option><option>High</option></select></div>
      <div class="form-group"><label>Google Drive Link</label><input type="url" name="drive_link" class="form-control"></div>
    </div>
    <div class="form-group"><label>Instructions *</label><textarea name="instructions" class="form-control" required></textarea></div>
    <div class="form-group"><label>Additional Notes</label><textarea name="notes" class="form-control"></textarea></div>
    <button type="submit" class="btn btn-gold">Assign Task</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Recent Assignments (<?= count($recent) ?>)</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Task / Client</th><th>Category</th><th>Assignee</th><th>Deadline</th><th>Progress</th><th>Priority</th><th>Status</th></tr></thead>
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
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
