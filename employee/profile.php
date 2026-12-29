<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Profile';
$pdo = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    if ($name !== '') {
        $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, avatar_initials = ? WHERE id = ?")
            ->execute([$name, trim($_POST['phone'] ?? ''), make_initials($name), $user['id']]);
        set_flash('success', 'Profile updated.');
    }
    header('Location: ' . BASE_URL . '/employee/profile.php');
    exit;
}
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:520px;">
  <div class="card-header"><h3 class="card-title">Profile Details</h3></div>
  <form method="POST"><?= csrf_field() ?>
    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required></div>
    <div class="form-group"><label>Email (Read-Only)</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
    <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
    <div class="form-group"><label>Designation</label><input type="text" class="form-control" value="<?= e($user['designation']) ?>" disabled></div>
    <button type="submit" class="btn btn-gold">Save Profile</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
