<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect_by_role($_SESSION['role_slug']);
header('Location: ' . BASE_URL . '/login.php');
exit;
