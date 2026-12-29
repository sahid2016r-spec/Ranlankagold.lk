<?php
/**
 * Error logger for Ran Lanka admin and website.
 * Logs errors to logs/error.log with timestamp and context.
 */
function rl_log_error($message) {
    $logFile = __DIR__ . '/../logs/error.log';
    $date = date('Y-m-d H:i:s');
    $entry = "[$date] $message\n";
    file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}
