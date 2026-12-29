<?php
// Deploy in the Ran Lanka document root only after configuring a private key.
require_once __DIR__ . '/includes/app.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$key = getenv('RL_CUSTOMER_SYNC_KEY');
$keyFile = __DIR__ . '/includes/customer-sync-config.php';
if (!$key && is_file($keyFile)) {
    $settings = require $keyFile;
    $key = is_array($settings) && isset($settings['key']) ? $settings['key'] : '';
}
$header = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
if (!$key || strlen($key) < 32 || !preg_match('/^Bearer (.+)$/', $header, $match) || !hash_equals($key, $match[1])) {
    http_response_code(401);
    echo json_encode(array('error' => 'Unauthorized'));
    exit;
}
$after = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT, array('options' => array('default' => 0, 'min_range' => 0)));
try {
    $db = rl_db();
    if (!$db) { throw new RuntimeException('Database unavailable'); }
    $stmt = $db->prepare('SELECT id, customer_name, customer_phone, customer_email, customer_address, customer_id_number FROM invoices WHERE id > ? ORDER BY id ASC LIMIT 100');
    $stmt->execute(array($after));
    echo json_encode(array('customers' => $stmt->fetchAll(PDO::FETCH_ASSOC)), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(array('error' => 'Customer source unavailable'));
}
