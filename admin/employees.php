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
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $phone = trim($_POST['phone'] ?? '');
        $desig = trim($_POST['designation'] ?? '');
        $dept = trim($_POST['department'] ?? '');
        $type = in_array($_POST['employment_type'] ?? '', ['Employee','Intern','Full-Time','Part-Time','Freelancer'], true) ? $_POST['employment_type'] : 'Employee';
        $joining = $_POST['joining_date'] ?? date('Y-m-d');
        $daily_target = max(1, (int)($_POST['daily_target'] ?? 2));
        $rate = max(0, (float)($_POST['default_rate'] ?? 500));
        $mgr_id = (int)($_POST['manager_id'] ?? 0);
        if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 6) {
            try {
                $prefix = ($type === 'Intern') ? 'INT' : 'EMP';
                $nextNum = (int)$pdo->query("SELECT COUNT(*) + 1 FROM users WHERE role_id = 3")->fetchColumn();
                $code = $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
                $pdo->prepare("
                    INSERT INTO users (user_code, role_id, full_name, email, password_hash, phone, designation, department, employment_type, joining_date, daily_target, default_rate, avatar_initials)
                    VALUES (?, 3, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([$code, $name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $desig, $dept, $type, $joining, $daily_target, $rate, make_initials($name)]);
                $new_id = (int)$pdo->lastInsertId();
                if ($mgr_id > 0) {
                    $pdo->prepare("INSERT INTO manager_employees (manager_id, employee_id, assigned_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE manager_id = VALUES(manager_id)")
                        ->execute([$mgr_id, $new_id, $user['id']]);
                }
                log_activity((int)$user['id'], 'Employee Added', "Added {$name} ({$code})");
                set_flash('success', "Account created: {$name} ({$code}).");
            } catch (PDOException $e) {
                set_flash('error', 'Email already exists.');
            }
        } else {
            set_flash('error', 'Fill required fields (password min 6 characters).');
        }
        header('Location: ' . BASE_URL . '/admin/employees.php'); exit;
    }

    if ($action === 'edit_employee') {
        $emp_id = (int)($_POST['user_id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $desig = trim($_POST['designation'] ?? '');
        $dept = trim($_POST['department'] ?? '');
        $type = in_array($_POST['employment_type'] ?? '', ['Employee','Intern','Full-Time','Part-Time','Freelancer'], true) ? $_POST['employment_type'] : 'Employee';
        $joining = $_POST['joining_date'] ?: null;
        $daily_target = max(1, (int)($_POST['daily_target'] ?? 2));
        $rate = max(0, (float)($_POST['default_rate'] ?? 500));
        $status = in_array($_POST['status'] ?? '', ['active','inactive'], true) ? $_POST['status'] : 'active';
        $mgr_id = (int)($_POST['manager_id'] ?? 0);
        $new_pass = $_POST['new_password'] ?? '';

        if ($emp_id > 0 && $name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                if ($new_pass !== '' && strlen($new_pass) >= 6) {
                    $pdo->prepare("
                        UPDATE users SET full_name=?, email=?, password_hash=?, phone=?, designation=?, department=?, employment_type=?, joining_date=?, daily_target=?, default_rate=?, status=?, avatar_initials=?
                        WHERE id=? AND role_id=3
                    ")->execute([$name, $email, password_hash($new_pass, PASSWORD_DEFAULT), $phone, $desig, $dept, $type, $joining, $daily_target, $rate, $status, make_initials($name), $emp_id]);
                } else {
                    $pdo->prepare("
                        UPDATE users SET full_name=?, email=?, phone=?, designation=?, department=?, employment_type=?, joining_date=?, daily_target=?, default_rate=?, status=?, avatar_initials=?
                        WHERE id=? AND role_id=3
                    ")->execute([$name, $email, $phone, $desig, $dept, $type, $joining, $daily_target, $rate, $status, make_initials($name), $emp_id]);
                }
                if ($mgr_id > 0) {
                    $pdo->prepare("INSERT INTO manager_employees (manager_id, employee_id, assigned_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE manager_id = VALUES(manager_id)")
                        ->execute([$mgr_id, $emp_id, $user['id']]);
                } else {
                    $pdo->prepare("DELETE FROM manager_employees WHERE employee_id = ?")->execute([$emp_id]);
                }
                log_activity((int)$user['id'], 'Employee Updated', "Updated {$name}");
                set_flash('success', "Details updated for {$name}.");
            } catch (PDOException $e) {
                set_flash('error', 'Email already in use by another account.');
            }
        } else {
            set_flash('error', 'Please provide a valid name and email.');
        }
        header('Location: ' . BASE_URL . '/admin/employees.php'); exit;
    }

    if ($action === 'toggle_status') {
        $new = ($_POST['current_status'] === 'active') ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role_id = 3")->execute([$new, (int)$_POST['user_id']]);
        set_flash('success', "Account set to {$new}.");
        header('Location: ' . BASE_URL . '/admin/employees.php'); exit;
    }
}

$tab = $_GET['tab'] ?? 'Everyone';
$where = "u.role_id = 3";
if ($tab === 'Employees') $where .= " AND u.employment_type != 'Intern' AND u.status = 'active'";
elseif ($tab === 'Interns') $where .= " AND u.employment_type = 'Intern' AND u.status = 'active'";
elseif ($tab === 'Inactive') $where .= " AND u.status = 'inactive'";

$managers = $pdo->query("SELECT id, full_name FROM users WHERE role_id = 2 AND status = 'active' ORDER BY full_name")->fetchAll();
$employees = $pdo->query("
    SELECT u.*, me.manager_id, m.full_name AS manager_name,
           (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id) AS total_tasks,
           (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id AND t.status IN ('Completed','Approved')) AS done_tasks,
           (SELECT COUNT(*) FROM tasks t WHERE t.assigned_employee_id = u.id AND t.status NOT IN ('Completed','Approved')) AS open_tasks
    FROM users u
    LEFT JOIN manager_employees me ON me.employee_id = u.id
    LEFT JOIN users m ON m.id = me.manager_id
    WHERE {$where}
    ORDER BY u.created_at DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Add Employee / Intern</h3></div>
  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="add_employee">
    <div class="form-grid">
      <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
      <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label>Password *</label><input type="password" name="password" class="form-control" minlength="6" required></div>
      <div class="form-group"><label>Role *</label><select name="employment_type" class="form-control"><option value="Employee">Employee</option><option value="Intern">Intern</option></select></div>
      <div class="form-group"><label>Designation</label><input type="text" name="designation" class="form-control"></div>
      <div class="form-group"><label>Department / Team</label><input type="text" name="department" class="form-control"></div>
      <div class="form-group"><label>Contact Number</label><input type="text" name="phone" class="form-control"></div>
      <div class="form-group"><label>Joining Date</label><input type="date" name="joining_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group"><label>Daily Target</label><input type="number" name="daily_target" class="form-control" min="1" value="2"></div>
      <div class="form-group"><label>Rate / Deliverable (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" name="default_rate" class="form-control" value="500.00"></div>
      <div class="form-group"><label>Assigned Manager</label><select name="manager_id" class="form-control"><option value="0">-- None --</option><?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <button type="submit" class="btn btn-gold">Create Account</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Profiles, Workload &amp; Access (<?= count($employees) ?>)</h3></div>
  <div class="proto-tabs">
    <?php foreach (['Everyone','Employees','Interns','Inactive'] as $t): ?>
      <a href="?tab=<?= e($t) ?>" class="btn btn-sm <?= $tab === $t ? 'btn-gold' : 'btn-outline' ?>"><?= e($t) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="card-grid-3">
    <?php foreach ($employees as $emp): ?>
      <div class="proto-card">
        <div style="display:flex;justify-content:space-between;align-items:start;">
          <div>
            <strong style="color:var(--gold-light);font-size:15px;"><?= e($emp['full_name']) ?></strong>
            <div style="font-size:12px;color:var(--text-muted);"><?= e($emp['user_code']) ?> • <?= e($emp['designation'] ?: $emp['employment_type']) ?></div>
          </div>
          <?= status_badge($emp['status']) ?>
        </div>
        <div style="font-size:12px;color:var(--text-soft);line-height:1.6;">
          Email: <?= e($emp['email']) ?><br>
          Phone: <?= e($emp['phone'] ?: '—') ?><br>
          Joined: <?= e($emp['joining_date'] ?: '—') ?><br>
          Manager: <strong><?= e($emp['manager_name'] ?: 'Unassigned') ?></strong><br>
          Target: <?= (int)($emp['daily_target'] ?? 2) ?>/day • Rate: <?= format_money((float)($emp['default_rate'] ?? 500)) ?>
        </div>
        <div style="display:flex;gap:12px;font-size:12px;padding:8px;border:1px solid var(--border-color);border-radius:8px;">
          <span>Active: <strong><?= (int)$emp['open_tasks'] ?></strong></span>
          <span>Done: <strong style="color:var(--success);"><?= (int)$emp['done_tasks'] ?></strong></span>
          <span>Total: <strong><?= (int)$emp['total_tasks'] ?></strong></span>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="button" class="btn btn-gold btn-sm" style="flex:1;"
            onclick='openEditEmp(<?= json_encode([
              "id" => (int)$emp["id"],
              "full_name" => $emp["full_name"],
              "email" => $emp["email"],
              "phone" => $emp["phone"] ?? "",
              "designation" => $emp["designation"] ?? "",
              "department" => $emp["department"] ?? "",
              "employment_type" => $emp["employment_type"] ?? "Employee",
              "joining_date" => $emp["joining_date"] ?? "",
              "daily_target" => (int)($emp["daily_target"] ?? 2),
              "default_rate" => (float)($emp["default_rate"] ?? 500),
              "manager_id" => (int)($emp["manager_id"] ?? 0),
              "status" => $emp["status"]
            ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
          <form method="POST" style="flex:1;">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int)$emp['id'] ?>"><input type="hidden" name="current_status" value="<?= e($emp['status']) ?>">
            <button class="btn btn-sm btn-block <?= $emp['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>"><?= $emp['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Edit Employee Drawer/Modal -->
<div class="proto-drawer-backdrop" id="editEmpBackdrop" onclick="closeEditEmp()"></div>
<div class="proto-drawer" id="editEmpDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h3 style="color:var(--gold-light);margin:0;">Edit Employee / Intern</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeEditEmp()">Close</button>
  </div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="edit_employee">
    <input type="hidden" name="user_id" id="ee_id">
    <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" id="ee_name" class="form-control" required></div>
    <div class="form-group"><label>Email *</label><input type="email" name="email" id="ee_email" class="form-control" required></div>
    <div class="form-group"><label>Role</label><select name="employment_type" id="ee_type" class="form-control"><option value="Employee">Employee</option><option value="Intern">Intern</option><option value="Full-Time">Full-Time</option><option value="Part-Time">Part-Time</option><option value="Freelancer">Freelancer</option></select></div>
    <div class="form-group"><label>Designation</label><input type="text" name="designation" id="ee_desig" class="form-control"></div>
    <div class="form-group"><label>Department / Team</label><input type="text" name="department" id="ee_dept" class="form-control"></div>
    <div class="form-group"><label>Contact Number</label><input type="text" name="phone" id="ee_phone" class="form-control"></div>
    <div class="form-group"><label>Joining Date</label><input type="date" name="joining_date" id="ee_join" class="form-control"></div>
    <div class="form-group"><label>Daily Deliverable Target</label><input type="number" name="daily_target" id="ee_target" class="form-control" min="1"></div>
    <div class="form-group"><label>Rate / Deliverable (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" name="default_rate" id="ee_rate" class="form-control"></div>
    <div class="form-group"><label>Reporting Manager</label>
      <select name="manager_id" id="ee_mgr" class="form-control"><option value="0">-- Unassigned --</option>
        <?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Account Status</label><select name="status" id="ee_status" class="form-control"><option value="active">active</option><option value="inactive">inactive</option></select></div>
    <div class="form-group"><label>New Password (leave blank to keep current)</label><input type="password" name="new_password" class="form-control" minlength="6" placeholder="Optional"></div>
    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-gold" style="flex:1;">Save Changes</button>
      <button type="button" class="btn btn-outline" onclick="closeEditEmp()">Cancel</button>
    </div>
  </form>
</div>

<script>
function openEditEmp(data) {
  document.getElementById('ee_id').value = data.id;
  document.getElementById('ee_name').value = data.full_name;
  document.getElementById('ee_email').value = data.email;
  document.getElementById('ee_type').value = data.employment_type;
  document.getElementById('ee_desig').value = data.designation;
  document.getElementById('ee_dept').value = data.department;
  document.getElementById('ee_phone').value = data.phone;
  document.getElementById('ee_join').value = data.joining_date;
  document.getElementById('ee_target').value = data.daily_target;
  document.getElementById('ee_rate').value = data.default_rate;
  document.getElementById('ee_mgr').value = data.manager_id;
  document.getElementById('ee_status').value = data.status;
  document.getElementById('editEmpDrawer').classList.add('open');
  document.getElementById('editEmpBackdrop').classList.add('open');
}
function closeEditEmp() {
  document.getElementById('editEmpDrawer').classList.remove('open');
  document.getElementById('editEmpBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
