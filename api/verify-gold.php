<?php
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, max-age=0');
header('X-Content-Type-Options: nosniff');

function respond($status, $data)
{
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

// Change these only if your website uses a different domain.
$allowedOrigins = [
    'https://ranlankagoldbuyer.com',
    'https://www.ranlankagoldbuyer.com'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: GET, OPTIONS');

$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($method !== 'GET') {
    header('Allow: GET, OPTIONS');
    respond(405, ['ok' => false, 'message' => 'Method not allowed']);
}

$serial = $_GET['serial_number'] ?? '';

if (!is_string($serial)) {
    respond(400, ['ok' => false, 'message' => 'Invalid serial number']);
}

$serial = trim($serial);

if ($serial === '' || strlen($serial) > 100) {
    respond(400, [
        'ok' => false,
        'message' => 'Enter a valid serial number'
    ]);
}

try {
    // Limit requests per server-observed IP: 30 per minute.
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rateFile = sys_get_temp_dir() . '/rl_gold_' .
        hash('sha256', __DIR__ . $ip) . '.json';

    $handle = fopen($rateFile, 'c+');

    if (!$handle || !flock($handle, LOCK_EX)) {
        throw new RuntimeException('Rate limiter unavailable');
    }

    $rate = json_decode(stream_get_contents($handle), true);
    $now = time();

    if (!is_array($rate) || ($rate['until'] ?? 0) <= $now) {
        $rate = ['until' => $now + 60, 'count' => 0];
    }

    $rate['count']++;

    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($rate));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($rate['count'] > 30) {
        header('Retry-After: ' . max(1, $rate['until'] - $now));
        respond(429, [
            'ok' => false,
            'message' => 'Too many attempts. Please try again shortly.'
        ]);
    }

    require_once __DIR__ . '/../includes/data.php';

    $db = rl_db();

    if (!$db instanceof PDO) {
        throw new RuntimeException('Database unavailable');
    }

    $stmt = $db->prepare(
        'SELECT report_number, serial_number, customer_name,
                item_name, weight_grams, tested_at,
                average_ppt, average_karat, touch_result,
                ppt_readings_json, karat_readings_json, elements_json
         FROM gold_testing_reports
         WHERE serial_number = :serial
         LIMIT 2'
    );

    $stmt->execute(['serial' => $serial]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        respond(404, [
            'ok' => false,
            'message' => 'No matching report found'
        ]);
    }

    if (count($rows) > 1) {
        respond(409, [
            'ok' => false,
            'message' => 'Please contact Ran Lanka to verify this serial.'
        ]);
    }

    $report = $rows[0];

    // Return initials instead of the full customer name.
    $parts = preg_split(
        '/\s+/u',
        trim($report['customer_name']),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $initials = [];

    foreach ($parts ?: [] as $part) {
        if (preg_match('/^./u', $part, $match)) {
            $initials[] = $match[0] . '.';
        }
    }

    $report['customer_initials'] = implode(' ', $initials);
    unset($report['customer_name']);

    foreach (['ppt_readings', 'karat_readings', 'elements'] as $field) {
        $value = json_decode($report[$field . '_json'] ?? '[]', true);
        $report[$field] = is_array($value) ? $value : null;
        unset($report[$field . '_json']);
    }

    respond(200, ['ok' => true, 'report' => $report]);

} catch (Throwable $e) {
    respond(503, [
        'ok' => false,
        'message' => 'Verification is temporarily unavailable'
    ]);
}