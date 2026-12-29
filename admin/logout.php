<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_logout();
header('Location: login.php');
exit;