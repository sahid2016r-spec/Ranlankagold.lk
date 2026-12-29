<?php
/**
 * CLI backup script — run via cron: php admin/cli-backup.php
 * Example cron: 0 2 * * * php /path/to/admin/cli-backup.php
 */
define('RL_CLI', true);
require_once __DIR__ . '/../includes/app.php';

$_SESSION = [];
$fileName = rl_create_backup();
echo '[' . date('Y-m-d H:i:s') . '] Backup created: ' . $fileName . PHP_EOL;

// Pruning
$retainCount = max(3, (int) rl_setting('backup_retain_count', '10'));
$allBackups = rl_list_backups();
$count = 0;
foreach ($allBackups as $backup) {
    $count++;
    if ($count > $retainCount) {
        $oldPath = rl_backup_directory() . DIRECTORY_SEPARATOR . basename((string) $backup['file_name']);
        if (is_file($oldPath)) {
            @unlink($oldPath);
            echo '[' . date('Y-m-d H:i:s') . '] Pruned: ' . $backup['file_name'] . PHP_EOL;
        }
    }
}
