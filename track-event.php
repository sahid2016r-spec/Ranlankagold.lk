<?php
/**
 * AJAX endpoint - record social button click events.
 * Called via fetch()/sendBeacon() from frontend JS.
 */
require_once __DIR__ . '/includes/app.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

if (rl_rate_limit_hit('track_event_' . md5(rl_client_ip()), 80, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Rate limit exceeded']);
    exit;
}

$raw = (string) file_get_contents('php://input');
$data = json_decode($raw, true);
$action = trim((string) ($data['action'] ?? ''));
$page = trim((string) ($data['page'] ?? 'unknown'));

$allowed = [
    'facebook_follow',
    'facebook_share',
    'whatsapp_channel',
    'whatsapp_chat',
    'whatsapp_float',
    'whatsapp_social',
    'call_click',
    'whatsapp_click',
    'form_submit',
    'directions_click',
    'calculator_use',
];

if (!in_array($action, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid action']);
    exit;
}

rl_track_event(in_array($action, ['form_submit'], true) ? 'form_submit' : 'button_click', $page, $action);
echo json_encode(['ok' => true]);
