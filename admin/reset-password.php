<?php
require_once __DIR__ . '/../includes/app.php';

if (rl_admin_user()) {
    header('Location: index.php');
    exit;
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        if ($newPassword !== $confirmPassword) {
            throw new RuntimeException('Passwords do not match.');
        }

        rl_reset_password_by_token($token, $newPassword);
        $flash = ['type' => 'success', 'message' => 'Password reset successful. You can now login.'];
    } catch (Throwable $exception) {
        rl_log_error('Reset password error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password | Ran Lanka Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/css/admin.css?v=20260417-3">
</head>
<body class="admin-login-body">
  <div class="admin-login-shell">
    <div class="admin-login-card">
      <div class="admin-brand-mark">Ran Lanka Admin</div>
      <h1>Reset Password</h1>

      <?php if ($flash['message'] !== ''): ?>
        <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
      <?php endif; ?>

      <form method="post" class="admin-login-form">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="token" value="<?php echo rl_h($token); ?>">

        <label class="form-label" for="new_password">New Password</label>
        <input class="form-control" type="password" id="new_password" name="new_password" minlength="8" required>

        <label class="form-label mt-3" for="confirm_password">Confirm Password</label>
        <input class="form-control" type="password" id="confirm_password" name="confirm_password" minlength="8" required>

        <button class="btn btn-admin-primary w-100 mt-4" type="submit">Reset Password</button>
      </form>

      <div class="mt-3"><a href="login.php">Back to Login</a></div>
    </div>
  </div>
</body>
</html>