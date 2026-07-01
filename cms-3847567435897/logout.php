<?php
// cms-3847567435897/logout.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/auth.php';
auth_logout();
header('Location: ' . CMS_URL . '/login.php');
exit;
