<?php
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    require_once __DIR__ . '/../includes/data.php';

    $db = rl_db();

    if (!$db instanceof PDO) {
        throw new RuntimeException('Database unavailable');
    }

    // Check access without returning customer information.
    $db->query('SELECT serial_number FROM gold_testing_reports LIMIT 1');

    echo json_encode([
        'ok' => true,
        'message' => 'Database and report table connected'
    ]);
} catch (Throwable $e) {
    http_response_code(503);

    echo json_encode([
        'ok' => false,
        'message' => 'Connection check failed'
    ]);
}