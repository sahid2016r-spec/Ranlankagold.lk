<?php
// admin/error-log.php

require_once __DIR__ . '/../includes/app.php';
$activeMenu = 'error-log';

// Only allow admin users (simple session check, adjust as needed)
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: login.php');
    exit;
}

$logFile = __DIR__ . '/../logs/error.log';
$logContent = '';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
} else {
    $logContent = 'No error log file found.';
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Log | Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        body { background: #f8f9fa; }
        .error-log-container { max-width: 900px; margin: 40px auto; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); padding: 32px; }
        pre { background: #222; color: #eee; padding: 16px; border-radius: 6px; font-size: 15px; max-height: 600px; overflow: auto; }
        h1 { font-size: 2rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <?php include 'partials/top.php'; ?>
    <div class="error-log-container">
        <h1>System Error Log</h1>
        <p>This page shows the latest errors from the application log. For security, only admins can view this page.</p>
        <pre><?php echo htmlspecialchars($logContent); ?></pre>
    </div>
    <?php include 'partials/bottom.php'; ?>
</body>
</html>
