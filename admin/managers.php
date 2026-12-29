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
        $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
        if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 6) {
            try {
                $pdo->prepare("INSERT INTO users (role_id, full_name, email, password_hash, phone, designation, department, employment_type, avatar_initials) VALUES (2, ?, ?, ?, ?, 'Manager', ?, 'Full-Time', ?)")
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), trim($_POST['phone'] ?? ''), trim($_POST['department'] ?? 'Delivery'), make_initials($name)]);
                set_flash('success', "Manager '{$name}' added.");
            } catch (PDOException $e) { set_flash('error', 'Email already exists.'); }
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
      <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
      <div class="form-group"><label>Department</label><input type="text" name="department" class="form-control" value="Delivery"></div>
    </div>
    <button type="submit" class="btn btn-gold">Add Manager</button>
  </form>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">All Managers (<?= count($managers) ?>)</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Name / Email</th><th>Department</th><th>Team Size</th><th>Tasks</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($managers as $m): ?>
        <tr>
          <td><strong><?= e($m['full_name']) ?></strong><br><small style="color:var(--text-muted);"><?= e($m['email']) ?></small></td>
          <td><?= e($m['department'] ?: '—') ?></td><td><?= (int)$m['team_count'] ?></td><td><?= (int)$m['tasks_count'] ?></td>
          <td><?= status_badge($m['status']) ?></td>
          <td><form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="current_status" value="<?= e($m['status']) ?>"><button class="btn btn-sm <?= $m['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>"><?= $m['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
