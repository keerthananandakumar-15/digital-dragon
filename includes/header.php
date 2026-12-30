<?php
$page_title = $page_title ?? 'Dashboard';
$unread_count = isset($user['id']) ? unread_notifications_count((int)$user['id']) : 0;
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css?v=2">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="app-layout">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div class="main-content">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-toggle" id="menuToggle">Menu</button>
        <h2 class="page-title"><?= e($page_title) ?></h2>
      </div>
      <a href="<?= BASE_URL . '/' . e($user['role_slug']) ?>/notifications.php" class="btn btn-outline btn-sm">
        Notifications <?php if ($unread_count > 0): ?><span class="nav-pill"><?= $unread_count ?></span><?php endif; ?>
      </a>
    </header>
    <main class="content-body">
      <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?> auto-dismiss"><?= e($flash['message']) ?></div><?php endif; ?>