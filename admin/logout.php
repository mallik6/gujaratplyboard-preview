<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
startAdminSession();
logOut();
header('Location: /admin/login.php?logged_out=1');
exit;
