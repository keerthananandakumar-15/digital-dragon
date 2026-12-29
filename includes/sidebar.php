<?php
$current_file = basename($_SERVER['PHP_SELF']);
$role = $user['role_slug'];
if ($role === 'admin') {
    $nav_items = [
        ['Dashboard',     '/admin/dashboard.php',     'dashboard.php'],
        ['Employees',     '/admin/employees.php',     'employees.php'],
        ['Managers',      '/admin/managers.php',      'managers.php'],
        ['Tasks',         '/admin/tasks.php',         'tasks.php'],
        ['Schedule',      '/admin/schedule.php',      'schedule.php'],
        ['Risk Matrix',   '/admin/risk.php',          'risk.php'],
        ['What-If Sim',   '/admin/simulator.php',     'simulator.php'],
        ['Earnings',      '/admin/earnings.php',      'earnings.php'],
        ['Notifications', '/admin/notifications.php', 'notifications.php', $unread_count],
        ['Reports',       '/admin/reports.php',       'reports.php'],
        ['Settings',      '/admin/settings.php',      'settings.php'],
    ];
} elseif ($role === 'manager') {
    $nav_items = [
        ['Dashboard',     '/manager/dashboard.php',     'dashboard.php'],
        ['My Team',       '/manager/employees.php',     'employees.php'],
        ['Team Tasks',    '/manager/tasks.php',         'tasks.php'],
        ['Reviews',       '/manager/review.php',        'review.php'],
        ['Schedule',      '/manager/schedule.php',      'schedule.php'],
        ['Risk Board',    '/manager/risk.php',          'risk.php'],
        ['What-If Sim',   '/admin/simulator.php',       'simulator.php'],
        ['Reports',       '/manager/reports.php',       'reports.php'],
        ['Notifications', '/manager/notifications.php', 'notifications.php', $unread_count],
    ];
} else {
    $nav_items = [
        ['Dashboard',      '/employee/dashboard.php',     'dashboard.php'],
        ['My Tasks',       '/employee/tasks.php',         'tasks.php'],
        ['Weekly Planner', '/employee/planner.php',       'planner.php'],
        ['Schedule',       '/employee/schedule.php',      'schedule.php'],
        ['My Risk',        '/employee/risk.php',          'risk.php'],
        ['Submissions',    '/employee/submissions.php',   'submissions.php'],
        ['Portfolio',      '/employee/portfolio.php',     'portfolio.php'],
        ['Earnings',       '/employee/earnings.php',      'earnings.php'],
        ['Profile',        '/employee/profile.php',       'profile.php'],
        ['Notifications',  '/employee/notifications.php', 'notifications.php', $unread_count],
    ];
}
?>
<aside class="sidebar" id="sidebar">
<div class="brand-mark" style="margin-bottom:10px;">
    <img src="C:\xampp\htdocs\digital-dragon/assets/images/logo.png" alt="Digital Dragon Logo" class="brand-logo-img">
    <div class="brand-text">
      <h1>DIGITAL DRAGON</h1>
      <p>Workforce Management &amp; Risk Analysis System</p>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($nav_items as $item): ?>
      <a href="<?= e(BASE_URL . $item[1]) ?>" class="nav-link <?= ($current_file === $item[2]) ? 'active' : '' ?>">
        <span><?= e($item[0]) ?></span>
        <?php if (($item[3] ?? 0) > 0): ?><span class="nav-pill"><?= (int)$item[3] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="user-mini">
      <div class="avatar"><?= e($user['avatar_initials'] ?: make_initials($user['full_name'])) ?></div>
      <div class="user-mini-info"><h4><?= e($user['full_name']) ?></h4><span><?= e($user['role_name']) ?></span></div>
    </div>
    <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger btn-sm btn-block">Logout</a>
  </div>
</aside>