<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
redirect_by_role($user['role_slug']);
