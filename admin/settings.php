<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Account Settings';
$pdo = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'update_profile') {
        $name = trim($_POST['full_name'] ?? '');
        if ($name !== '') { $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, avatar_initials = ? WHERE id = ?")->execute([$name, trim($_POST['phone'] ?? ''), make_initials($name), $user['id']]); set_flash('success', 'Profile updated.'); }
    } elseif (($_POST['action'] ?? '') === 'change_password') {
        if (!password_verify($_POST['current_password'] ?? '', $user['password_hash'])) set_flash('error', 'Current password incorrect.');
        elseif (strlen($_POST['new_password'] ?? '') < 6) set_flash('error', 'New password must be at least 6 chars.');
        else { $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([password_hash($_POST['new_password'], PASSWORD_DEFAULT), $user['id']]); set_flash('success', 'Password changed.'); }
    }
    header('Location: ' . BASE_URL . '/admin/settings.php'); exit;
}
require __DIR__ . '/../includes/header.php';
?>
<div class="grid-2">
  <div class="card"><div class="card-header"><h3 class="card-title">Admin Profile</h3></div>
    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
      <div class="form-group"><label>Full Name</label><input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required></div>
      <div class="form-group"><label>Email (Read-Only)</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
      <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
      <button type="submit" class="btn btn-gold">Update Profile</button>
    </form>
  </div>
  <div class="card"><div class="card-header"><h3 class="card-title">Change Password</h3></div>
    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="change_password">
      <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
      <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" minlength="6" required></div>
      <button type="submit" class="btn btn-gold">Change Password</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
