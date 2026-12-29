<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();

$notificationId = (int) ($_GET['id'] ?? 0);
$target = 'index.php';
$db = rl_db();

if ($db && $notificationId > 0) {
    $statement = $db->prepare('SELECT link FROM admin_notifications WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $notificationId]);
    $link = (string) ($statement->fetchColumn() ?: '');
    if ($link !== '' && $link !== '#') {
        if (preg_match('#^https?://#i', $link) || strpos($link, '/') === 0) {
            $target = $link;
        } else {
            $target = preg_replace('#^admin/#i', '', $link);
        }
    }

    $markRead = $db->prepare('UPDATE admin_notifications SET is_read = 1 WHERE id = :id');
    $markRead->execute(['id' => $notificationId]);
}

header('Location: ' . $target);
exit;
