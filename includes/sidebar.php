<?php
$current_file = basename($_SERVER['PHP_SELF']);
$role = $user['role_slug'];

// Font Awesome icon mapping for every menu item across all 3 roles
$icons = [
    'Dashboard'           => 'fa-house',
    'My Dashboard'        => 'fa-house',
    'Employee Management' => 'fa-users',
    'Manager Management'  => 'fa-user-tie',
    'My Team'             => 'fa-users',
    'Task Allocation'     => 'fa-list-check',
    'Assign Work'         => 'fa-list-check',
    'Task Monitoring'     => 'fa-clipboard-check',
    'My Task'             => 'fa-list-check',
    'Work Schedule'       => 'fa-calendar-days',
    'My Schedule'         => 'fa-calendar-days',
    'Weekly Planner'      => 'fa-calendar-week',
    'Risk Analysis'       => 'fa-triangle-exclamation',
    'Earnings & Payroll'  => 'fa-wallet',
    'My Earnings'         => 'fa-wallet',
    'My Portfolio'        => 'fa-briefcase',
    'Notifications'       => 'fa-bell',
    'Reports & Analytics' => 'fa-chart-line',
    'Team Reports'        => 'fa-chart-line',
    'Settings'            => 'fa-gear',
    'My Profile'          => 'fa-user',
];

if ($role === 'admin') {
    $nav_items = [
        ['Dashboard',           '/admin/dashboard.php',     'dashboard.php'],
        ['Employee Management', '/admin/employees.php',     'employees.php'],
        ['Manager Management',  '/admin/managers.php',      'managers.php'],
        ['Task Allocation',     '/admin/tasks.php',         'tasks.php'],
        ['Work Schedule',       '/admin/schedule.php',      'schedule.php'],
        ['Risk Analysis',       '/admin/risk.php',          'risk.php'],
        ['Earnings & Payroll',  '/admin/earnings.php',      'earnings.php'],
        ['Notifications',       '/admin/notifications.php', 'notifications.php', $unread_count],
        ['Reports & Analytics', '/admin/reports.php',       'reports.php'],
        ['Settings',            '/admin/settings.php',      'settings.php'],
    ];
} elseif ($role === 'manager') {
    $nav_items = [
        ['Dashboard',       '/manager/dashboard.php',     'dashboard.php'],
        ['My Team',         '/manager/employees.php',     'employees.php'],
        ['Assign Work',     '/manager/assign.php',        'assign.php'],
        ['Task Monitoring', '/manager/tasks.php',         'tasks.php'],
        ['Work Schedule',   '/manager/schedule.php',      'schedule.php'],
        ['Risk Analysis',   '/manager/risk.php',          'risk.php'],
        ['Notifications',   '/manager/notifications.php', 'notifications.php', $unread_count],
        ['Team Reports',    '/manager/reports.php',       'reports.php'],
    ];
} else {
    $nav_items = [
        ['My Dashboard',   '/employee/dashboard.php',     'dashboard.php'],
        ['My Task',        '/employee/tasks.php',         'tasks.php'],
        ['My Schedule',    '/employee/schedule.php',      'schedule.php'],
        ['Weekly Planner', '/employee/planner.php',       'planner.php'],
        ['Risk Analysis',  '/employee/risk.php',          'risk.php'],
        ['My Earnings',    '/employee/earnings.php',      'earnings.php'],
        ['My Portfolio',   '/employee/portfolio.php',     'portfolio.php'],
        ['Notifications',  '/employee/notifications.php', 'notifications.php', $unread_count],
        ['My Profile',     '/employee/profile.php',       'profile.php'],
    ];
}
?>
<aside class="sidebar" id="sidebar">
  <div class="brand-mark" style="margin-bottom:10px;">
    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="Digital Dragon" style="width:60px;height:60px;object-fit:cover;border-radius:8px;flex-shrink:0;">
    <div class="brand-text">
      <h1>DIGITAL DRAGON</h1>
      <p>Workforce &amp; Risk Analysis</p>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($nav_items as $item):
      $icon_class = $icons[$item[0]] ?? 'fa-circle-dot';
    ?>
      <a href="<?= BASE_URL . $item[1] ?>" class="nav-link <?= ($current_file === $item[2]) ? 'active' : '' ?>">
        <span><i class="fa-solid <?= $icon_class ?>" style="width:18px;text-align:center;margin-right:8px;"></i><?= e($item[0]) ?></span>
        <?php if (($item[3] ?? 0) > 0): ?><span class="nav-pill"><?= (int)$item[3] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-mini">
      <div class="avatar"><?= e($user['avatar_initials'] ?: make_initials($user['full_name'])) ?></div>
      <div class="user-mini-info">
        <h4><?= e($user['full_name']) ?></h4>
        <span><?= e(($user['user_code'] ?? '') . ' • ' . $user['role_name']) ?></span>
      </div>
    </div>
    <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger btn-sm btn-block">Logout</a>
  </div>
</aside>
