<?php
require_once __DIR__ . '/../includes/app.php';

// Only reachable mid-login when a 2FA pending session exists
if (empty($_SESSION['rl_2fa_pending_user_id'])) {
    header('Location: login.php');
    exit;
}
if (rl_admin_user()) {
    header('Location: ' . rl_admin_landing_page());
    exit;
}

$pendingUserId = (int) $_SESSION['rl_2fa_pending_user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $code = trim((string) ($_POST['otp_code'] ?? ''));

        if (!preg_match('/^\d{6}$/', $code)) {
            throw new RuntimeException('Please enter a valid 6-digit code.');
        }

        if (!rl_2fa_verify_otp($pendingUserId, $code)) {
            throw new RuntimeException('Invalid or expired code. Please request a new login.');
        }

        // OTP correct — load user into session
        $db = rl_db();
        $row = null;
        if ($db) {
          rl_ensure_admin_user_status_column();
            $stmt = $db->prepare('SELECT * FROM admin_users WHERE id = :id AND is_active = 1 LIMIT 1');
            $stmt->execute(['id' => $pendingUserId]);
            $row = $stmt->fetch();
        }
        if (!$row) {
            throw new RuntimeException('User account not found or inactive.');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
          session_regenerate_id(true);
        }

        unset($_SESSION['rl_2fa_pending_user_id']);
        $_SESSION['rl_admin_user'] = $row;
        $_SESSION['rl_admin_last_activity'] = time();
        rl_admin_session_register();
        rl_audit_log('2fa_verified', 'admin_users', $pendingUserId, '2FA OTP verified successfully');

        header('Location: ' . rl_admin_landing_page());
        exit;

    } catch (Throwable $exception) {
        rl_log_error('2FA verify error: ' . $exception->getMessage());
        $error = $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Two-Factor Authentication | Ran Lanka Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/css/admin.css?v=20260417-2">
</head>
<body class="admin-login-body">
  <div class="admin-login-shell">
    <div class="admin-login-card">
      <div class="admin-brand-mark">Ran Lanka Admin</div>
      <h1>Two-Factor Verification</h1>
      <p>A 6-digit code has been sent to your registered admin email address. Enter it below to complete sign-in.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo rl_h($error); ?></div>
      <?php endif; ?>

      <form method="post" class="admin-login-form">
        <?php echo rl_csrf_field(); ?>
        <label class="form-label" for="otp_code">6-digit OTP Code</label>
        <input class="form-control text-center" type="text" id="otp_code" name="otp_code"
               maxlength="6" pattern="\d{6}" placeholder="000000"
               autocomplete="one-time-code" autofocus required>
        <button class="btn btn-admin-primary w-100 mt-4" type="submit">Verify Code</button>
      </form>

      <div class="mt-3 text-center small text-muted">
        Code expires in 10 minutes. <a href="login.php">Back to login</a>
      </div>
    </div>
  </div>
</body>
</html>
