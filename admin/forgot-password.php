<?php
require_once __DIR__ . '/../includes/app.php';

if (rl_admin_user()) {
    header('Location: index.php');
    exit;
}

$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $value = trim((string) ($_POST['username_or_email'] ?? ''));
        $branchRequest = rl_branch_password_reset_request($value);
        if (!$branchRequest) {
            $branchRequest = rl_create_branch_password_reset_request($value);
        }
        $reset = null;
        if ($branchRequest) {
            if ((string) ($branchRequest['status'] ?? '') === 'approved') {
                $reset = rl_create_password_reset($value);
            }
        } else {
            $reset = rl_create_password_reset($value);
        }
        if ($reset) {
            $resetLink = rl_absolute_url('admin/reset-password.php?token=' . urlencode($reset['token']));
            $recipient = (string) ($reset['user']['email'] ?? '');
            $mailBody = "A password reset was requested for your Ran Lanka admin account.\n\nReset link: " . $resetLink . "\n\nThis link expires at: " . $reset['expires_at'];
            if ($recipient !== '') {
                rl_send_notification_email($recipient, 'Ran Lanka Admin Password Reset', $mailBody);
            }
        }
        $flash = ['type' => 'success', 'message' => $reset ? 'A password reset link was created for the account email.' : 'If this is a Branch account, the request was sent to Head Office for approval. Return here after approval to receive the reset link.'];
    } catch (Throwable $exception) {
        rl_log_error('Forgot password error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password | Ran Lanka Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/css/admin.css?v=20260417-3">
</head>
<body class="admin-login-body">
  <div class="admin-login-shell">
    <div class="admin-login-card">
      <div class="admin-brand-mark">Ran Lanka Admin</div>
      <h1>Forgot Password</h1>

      <?php if ($flash['message'] !== ''): ?>
        <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
      <?php endif; ?>

      <form method="post" class="admin-login-form">
        <?php echo rl_csrf_field(); ?>
        <label class="form-label" for="username_or_email">Username or Email</label>
        <input class="form-control" type="text" id="username_or_email" name="username_or_email" required>
        <button class="btn btn-admin-primary w-100 mt-4" type="submit">Create Reset Link</button>
      </form>

      <div class="mt-3"><a href="login.php">Back to Login</a></div>
    </div>
  </div>
</body>
</html>
