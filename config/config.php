<?php
date_default_timezone_set('Asia/Kolkata');

define('APP_NAME', 'DIGITAL DRAGON');
define('APP_TAGLINE', 'Workforce Management Platform for Skill Dragon');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/digital-dragon');
define('CURRENCY_SYMBOL', '₹');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_name('DIGITAL_DRAGON_SESSION');
    session_start();
}

define('TASK_STATUSES', [
    'Yet to Start',
    'Acknowledged',
    'Going to Start',
    'In Progress',
    'Completed',
    'Postponed'
]);
define('TASK_PRIORITIES', ['Low', 'Normal', 'High', 'Urgent']);
define('TASK_RISKS', ['Low', 'Medium', 'High']);
