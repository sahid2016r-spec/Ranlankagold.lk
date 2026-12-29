<?php

require_once __DIR__ . '/../includes/data.php';

require_once __DIR__ . '/../includes/app.php';

// Use the controller directory even when this page is opened as /admin.
$adminBasePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/admin/login.php'))), '/') . '/';

if (rl_admin_user()) {
    header('Location: ' . $adminBasePath . rl_admin_landing_page());
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    try {
        rl_csrf_verify_or_fail();

        if (!rl_db_ready()) {
            $error = 'Database is not connected. Import the SQL file and confirm config.php values.';
        } else {
            $status = rl_admin_login_lock_status($username);
            if (!empty($status['locked'])) {
                $error = 'Too many failed attempts. Try again in about 15 minutes.';
            } elseif (!rl_admin_login($username, $password)) {
                $error = 'Invalid username or password.';
            } else {
                // Check if 2FA is enabled for this user
                $db = rl_db();
                $twoFaRow = null;
                if ($db) {
                    try {
                        $stmt = $db->prepare(
                            'SELECT id, two_fa_enabled, email FROM admin_users WHERE username = :u LIMIT 1'
                        );
                        $stmt->execute(['u' => $username]);
                        $twoFaRow = $stmt->fetch();
                    } catch (Throwable $e) {
                        // column may not exist yet — skip 2FA
                    }
                }

                // Log successful login attempt (before 2FA)
                if (isset($_SESSION['rl_admin_user']) && is_array($_SESSION['rl_admin_user'])) {
                    $admin = $_SESSION['rl_admin_user'];
                    rl_audit_log('login', 'admin_user', (int)$admin['id'], 'Admin login successful');
                }

                if ($twoFaRow && !empty($twoFaRow['two_fa_enabled'])) {
                    $otp = rl_2fa_generate_otp((int) $twoFaRow['id']);
                    $adminEmail = trim((string) ($twoFaRow['email'] ?? ''));
                    if ($adminEmail !== '') {
                        rl_send_notification_email(
                            $adminEmail,
                            'Ran Lanka Admin — 2FA Login Code',
                            "Your one-time login code is: <strong>" . $otp . "</strong><br><br>This code expires in 10 minutes.<br>If you did not attempt to log in, please contact the system administrator."
                        );
                    }
                    // Park the user ID in session pending OTP verification
                    $_SESSION['rl_2fa_pending_user_id'] = (int) $twoFaRow['id'];
                    // Undo the admin login set by rl_admin_login() until OTP is verified
                    unset($_SESSION['rl_admin_user']);
                    header('Location: ' . $adminBasePath . 'verify-2fa.php');
                    exit;
                }

                header('Location: ' . $adminBasePath . rl_admin_landing_page());
                exit;
            }
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        rl_log_error('Login error: ' . $error);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | Ran Lanka</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?php echo rl_h($adminBasePath); ?>../assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?php echo rl_h($adminBasePath); ?>../assets/css/admin.css?v=20260417-1">
</head>
<body class="admin-login-body">
  <div class="admin-login-shell">
    <div class="admin-login-card">
      <div class="admin-brand-mark">Ran Lanka Admin</div>
      <h1>Admin Panel</h1>
      <p>Manage deals, contact details, reviews, and gold prices from one place.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo rl_h($error); ?></div>
      <?php endif; ?>

      <form method="post" action="<?php echo rl_h($adminBasePath); ?>login" class="admin-login-form">
        <?php echo rl_csrf_field(); ?>
        <label class="form-label" for="username">Username</label>
        <input class="form-control" type="text" id="username" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required>

        <label class="form-label mt-3" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>

        <button class="btn btn-admin-primary w-100 mt-4" type="submit">Sign In</button>
      </form>

      <div class="mt-3 text-center">
        <a href="<?php echo rl_h($adminBasePath); ?>forgot-password.php">Forgot password?</a>
      </div>
    </div>
  </div>
</body>
</html>
