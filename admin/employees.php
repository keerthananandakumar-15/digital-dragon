<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Employee Management';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_employee') {
        $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
        $phone = trim($_POST['phone'] ?? ''); $desig = trim($_POST['designation'] ?? ''); $dept = trim($_POST['department'] ?? '');
        $type = $_POST['employment_type'] ?? 'Intern'; $mgr_id = (int)($_POST['manager_id'] ?? 0);
        if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 6) {
            try {
                $pdo->prepare("INSERT INTO users (role_id, full_name, email, password_hash, phone, designation, department, employment_type, avatar_initials) VALUES (3, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $desig, $dept, $type, make_initials($name)]);
                $new_id = (int)$pdo->lastInsertId();
                if ($mgr_id > 0) $pdo->prepare("INSERT INTO manager_employees (manager_id, employee_id, assigned_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE manager_id = VALUES(manager_id)")->execute([$mgr_id, $new_id, $user['id']]);
                log_activity((int)$user['id'], 'Employee Added', "Added {$name}");
                set_flash('success', "Employee '{$name}' added.");
            } catch (PDOException $e) { set_flash('error', 'Email already exists.'); }
        } else { set_flash('error', 'Invalid details or password < 6 chars.'); }
        header('Location: ' . BASE_URL . '/admin/employees.php'); exit;
    }
    if ($action === 'toggle_status') {
        $new = ($_POST['current_status'] === 'active') ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role_id = 3")->execute([$new, (int)$_POST['user_id']]);
        set_flash('success', "Account set to {$new}.");
        header('Location: ' . BASE_URL . '/admin/employees.php'); exit;
    }
    if ($action === 'assign_manager') {
        $emp_id = (int)$_POST['employee_id']; $mgr_id = (int)$_POST['manager_id'];
        if ($emp_id > 0 && $mgr_id > 0) $pdo->prepare("INSERT INTO manager_employees (manager_id, employee_id, assigned_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE manager_id = VALUES(manager_id)")->execute([$mgr_id, $emp_id, $user['id']]);
        set_flash('success', 'Manager updated.');
        header('Location: ' . BASE_URL . '/admin/employees.php'); exit;
    }
}
$managers = $pdo->query("SELECT id, full_name FROM users WHERE role_id = 2 AND status = 'active' ORDER BY full_name")->fetchAll();
$employees = $pdo->query("
    SELECT u.*, me.manager_id,
           (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id) AS total_tasks,
           (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id AND t.status = 'Completed') AS completed_tasks
    FROM users u LEFT JOIN manager_employees me ON me.employee_id = u.id WHERE u.role_id = 3 ORDER BY u.created_at DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Add New Employee / Intern</h3></div>
  <form method="POST">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_employee">
    <div class="form-grid">
      <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
      <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label>Password *</label><input type="password" name="password" class="form-control" minlength="6" required></div>
      <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
      <div class="form-group"><label>Designation</label><input type="text" name="designation" class="form-control"></div>
      <div class="form-group"><label>Department</label><input type="text" name="department" class="form-control"></div>
      <div class="form-group"><label>Type</label><select name="employment_type" class="form-control"><option>Full-Time</option><option>Part-Time</option><option selected>Intern</option><option>Freelancer</option></select></div>
      <div class="form-group"><label>Manager</label><select name="manager_id" class="form-control"><option value="0">-- None --</option><?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <button type="submit" class="btn btn-gold">Add Employee / Intern</button>
  </form>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">All Employees (<?= count($employees) ?>)</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Name / Email</th><th>Role / Dept</th><th>Manager</th><th>Tasks</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($employees as $emp): ?>
        <tr>
          <td><strong><?= e($emp['full_name']) ?></strong><br><small style="color:var(--text-muted);"><?= e($emp['email']) ?></small></td>
          <td><?= e($emp['designation'] ?: '—') ?><br><small style="color:var(--text-soft);"><?= e($emp['employment_type']) ?></small></td>
          <td>
            <form method="POST" style="display:flex;gap:6px;"><?= csrf_field() ?><input type="hidden" name="action" value="assign_manager"><input type="hidden" name="employee_id" value="<?= (int)$emp['id'] ?>">
              <select name="manager_id" class="form-control" style="padding:5px;font-size:12px;width:auto;"><option value="0">Unassigned</option><?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ((int)$emp['manager_id'] === (int)$m['id']) ? 'selected' : '' ?>><?= e($m['full_name']) ?></option><?php endforeach; ?></select>
              <button type="submit" class="btn btn-outline btn-sm">Save</button>
            </form>
          </td>
          <td><strong><?= (int)$emp['completed_tasks'] ?></strong> / <?= (int)$emp['total_tasks'] ?></td>
          <td><?= status_badge($emp['status']) ?></td>
          <td><form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int)$emp['id'] ?>"><input type="hidden" name="current_status" value="<?= e($emp['status']) ?>"><button class="btn btn-sm <?= $emp['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>"><?= $emp['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
