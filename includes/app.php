<?php
require_once __DIR__ . '/error_logger.php';

date_default_timezone_set('Asia/Colombo');

if (session_status() === PHP_SESSION_NONE) {
    // Start session only if headers are still modifiable.
    if (!headers_sent()) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.use_strict_mode', '1');
        if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
            ini_set('session.cookie_secure', '1');
        }
        session_start();
    }
}

// ── Security Headers ──────────────────────────────────────────
if (!headers_sent()) {
    if (empty($GLOBALS['rl_csp_nonce'])) {
        $GLOBALS['rl_csp_nonce'] = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }
    $cspNonce = (string) $GLOBALS['rl_csp_nonce'];

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self' https: data: blob:; img-src 'self' https: data: blob:; style-src 'self' https: 'unsafe-inline'; script-src 'self' https: 'unsafe-inline'; font-src 'self' https: data:; connect-src 'self' https:; frame-src 'self' https:; object-src 'none'; base-uri 'self'; form-action 'self' https:");
    header('Permissions-Policy: accelerometer=(), autoplay=(), camera=(), geolocation=(), microphone=(), payment=(), usb=()');
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/smtp_mailer.php';
