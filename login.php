<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect_by_role($_SESSION['role_slug']);
$error = $_GET['error'] ?? '';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <div class="auth-wrapper">
    <div class="auth-card">
      <div class="brand-mark">
        <div class="brand-logo">DD</div>
        <div class="brand-text"><h1>DIGITAL DRAGON</h1><p>Workforce Management Platform</p></div>
      </div>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
      <form action="<?= BASE_URL ?>/actions/login_action.php" method="POST" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control" placeholder="name@digitaldragon.com" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
            <button type="button" class="toggle-pw" data-target="password">Show</button>
          </div>
        </div>
        <button type="submit" class="btn btn-gold btn-block" style="margin-top:8px;">Sign In</button>
      </form>
    </div>
  </div>
  <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>