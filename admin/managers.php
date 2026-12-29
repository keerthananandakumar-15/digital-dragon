<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Manager Management';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_manager') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $phone = trim($_POST['phone'] ?? '');
        $dept = trim($_POST['department'] ?? 'Delivery');
        $desig = trim($_POST['designation'] ?? 'Manager');
        $joining = $_POST['joining_date'] ?? date('Y-m-d');
        $target = max(1, (int)($_POST['daily_target'] ?? 4));
        $rate = max(0, (float)($_POST['default_rate'] ?? 1000));
        if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 6) {
            try {
                $nextNum = (int)$pdo->query("SELECT COUNT(*) + 1 FROM users WHERE role_id = 2")->fetchColumn();
                $code = 'MAN' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
                $pdo->prepare("INSERT INTO users (user_code, role_id, full_name, email, password_hash, phone, designation, department, employment_type, joining_date, daily_target, default_rate, avatar_initials) VALUES (?, 2, ?, ?, ?, ?, ?, ?, 'Full-Time', ?, ?, ?, ?)")
                    ->execute([$code, $name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $desig, $dept, $joining, $target, $rate, make_initials($name)]);
                set_flash('success', "Manager '{$name}' ({$code}) added.");
            } catch (PDOException $e) { set_flash('error', 'Email already exists.'); }
        }
        header('Location: ' . BASE_URL . '/admin/managers.php'); exit;
    }

    if ($action === 'edit_manager') {
        $mid = (int)($_POST['user_id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $desig = trim($_POST['designation'] ?? 'Manager');
        $dept = trim($_POST['department'] ?? 'Delivery');
        $joining = $_POST['joining_date'] ?: null;
        $target = max(1, (int)($_POST['daily_target'] ?? 4));
        $rate = max(0, (float)($_POST['default_rate'] ?? 1000));
        $status = in_array($_POST['status'] ?? '', ['active','inactive'], true) ? $_POST['status'] : 'active';
        $new_pass = $_POST['new_password'] ?? '';
        if ($mid > 0 && $name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                if ($new_pass !== '' && strlen($new_pass) >= 6) {
                    $pdo->prepare("UPDATE users SET full_name=?, email=?, password_hash=?, phone=?, designation=?, department=?, joining_date=?, daily_target=?, default_rate=?, status=?, avatar_initials=? WHERE id=? AND role_id=2")
                        ->execute([$name, $email, password_hash($new_pass, PASSWORD_DEFAULT), $phone, $desig, $dept, $joining, $target, $rate, $status, make_initials($name), $mid]);
                } else {
                    $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, designation=?, department=?, joining_date=?, daily_target=?, default_rate=?, status=?, avatar_initials=? WHERE id=? AND role_id=2")
                        ->execute([$name, $email, $phone, $desig, $dept, $joining, $target, $rate, $status, make_initials($name), $mid]);
                }
                set_flash('success', "Manager '{$name}' updated.");
            } catch (PDOException $e) { set_flash('error', 'Email already in use.'); }
        }
        header('Location: ' . BASE_URL . '/admin/managers.php'); exit;
    }

    if ($action === 'toggle_status') {
        $new = ($_POST['current_status'] === 'active') ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role_id = 2")->execute([$new, (int)$_POST['user_id']]);
        set_flash('success', "Manager set to {$new}.");
        header('Location: ' . BASE_URL . '/admin/managers.php'); exit;
    }
}

$managers = $pdo->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM manager_employees me WHERE me.manager_id = u.id) AS team_count,
           (SELECT COUNT(*) FROM tasks t WHERE t.assigned_manager_id = u.id) AS tasks_count
    FROM users u WHERE u.role_id = 2 ORDER BY u.created_at DESC
")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Add New Manager</h3></div>
  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="add_manager">
    <div class="form-grid">
      <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
      <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label>Password *</label><input type="password" name="password" class="form-control" minlength="6" required></div>
      <div class="form-group"><label>Designation</label><input type="text" name="designation" class="form-control" value="Manager"></div>
      <div class="form-group"><label>Department</label><input type="text" name="department" class="form-control" value="Delivery"></div>
      <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
      <div class="form-group"><label>Joining Date</label><input type="date" name="joining_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group"><label>Daily Target</label><input type="number" name="daily_target" class="form-control" min="1" value="4"></div>
      <div class="form-group"><label>Rate / Deliverable (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" name="default_rate" class="form-control" value="1000.00"></div>
    </div>
    <button type="submit" class="btn btn-gold">Create Account</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">All Managers (<?= count($managers) ?>)</h3></div>
  <div class="card-grid-3">
    <?php foreach ($managers as $m): ?>
      <div class="proto-card">
        <div style="display:flex;justify-content:space-between;align-items:start;">
          <div>
            <strong style="color:var(--gold-light);font-size:15px;"><?= e($m['full_name']) ?></strong>
            <div style="font-size:12px;color:var(--text-muted);"><?= e($m['user_code']) ?> • <?= e($m['designation'] ?: 'Manager') ?></div>
          </div>
          <?= status_badge($m['status']) ?>
        </div>
        <div style="font-size:12px;color:var(--text-soft);line-height:1.6;">
          Email: <?= e($m['email']) ?><br>
          Phone: <?= e($m['phone'] ?: '—') ?><br>
          Dept: <?= e($m['department'] ?: '—') ?> • Joined: <?= e($m['joining_date'] ?: '—') ?><br>
          Team Size: <strong><?= (int)$m['team_count'] ?></strong> • Tasks: <strong><?= (int)$m['tasks_count'] ?></strong>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="button" class="btn btn-gold btn-sm" style="flex:1;"
            onclick='openEditMgr(<?= json_encode([
              "id" => (int)$m["id"],
              "full_name" => $m["full_name"],
              "email" => $m["email"],
              "phone" => $m["phone"] ?? "",
              "designation" => $m["designation"] ?? "Manager",
              "department" => $m["department"] ?? "Delivery",
              "joining_date" => $m["joining_date"] ?? "",
              "daily_target" => (int)($m["daily_target"] ?? 4),
              "default_rate" => (float)($m["default_rate"] ?? 1000),
              "status" => $m["status"]
            ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
          <form method="POST" style="flex:1;"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="current_status" value="<?= e($m['status']) ?>">
            <button class="btn btn-sm btn-block <?= $m['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>"><?= $m['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Edit Manager Drawer/Modal -->
<div class="proto-drawer-backdrop" id="editMgrBackdrop" onclick="closeEditMgr()"></div>
<div class="proto-drawer" id="editMgrDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h3 style="color:var(--gold-light);margin:0;">Edit Manager Account</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeEditMgr()">Close</button>
  </div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="edit_manager">
    <input type="hidden" name="user_id" id="em_id">
    <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" id="em_name" class="form-control" required></div>
    <div class="form-group"><label>Email *</label><input type="email" name="email" id="em_email" class="form-control" required></div>
    <div class="form-group"><label>Designation</label><input type="text" name="designation" id="em_desig" class="form-control"></div>
    <div class="form-group"><label>Department</label><input type="text" name="department" id="em_dept" class="form-control"></div>
    <div class="form-group"><label>Phone</label><input type="text" name="phone" id="em_phone" class="form-control"></div>
    <div class="form-group"><label>Joining Date</label><input type="date" name="joining_date" id="em_join" class="form-control"></div>
    <div class="form-group"><label>Daily Target</label><input type="number" name="daily_target" id="em_target" class="form-control" min="1"></div>
    <div class="form-group"><label>Rate / Deliverable (<?= CURRENCY_SYMBOL ?>)</label><input type="number" step="0.01" name="default_rate" id="em_rate" class="form-control"></div>
    <div class="form-group"><label>Account Status</label><select name="status" id="em_status" class="form-control"><option value="active">active</option><option value="inactive">inactive</option></select></div>
    <div class="form-group"><label>New Password (optional)</label><input type="password" name="new_password" class="form-control" minlength="6"></div>
    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-gold" style="flex:1;">Save Changes</button>
      <button type="button" class="btn btn-outline" onclick="closeEditMgr()">Cancel</button>
    </div>
  </form>
</div>

<script>
function openEditMgr(data) {
  document.getElementById('em_id').value = data.id;
  document.getElementById('em_name').value = data.full_name;
  document.getElementById('em_email').value = data.email;
  document.getElementById('em_desig').value = data.designation;
  document.getElementById('em_dept').value = data.department;
  document.getElementById('em_phone').value = data.phone;
  document.getElementById('em_join').value = data.joining_date;
  document.getElementById('em_target').value = data.daily_target;
  document.getElementById('em_rate').value = data.default_rate;
  document.getElementById('em_status').value = data.status;
  document.getElementById('editMgrDrawer').classList.add('open');
  document.getElementById('editMgrBackdrop').classList.add('open');
}
function closeEditMgr() {
  document.getElementById('editMgrDrawer').classList.remove('open');
  document.getElementById('editMgrBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
