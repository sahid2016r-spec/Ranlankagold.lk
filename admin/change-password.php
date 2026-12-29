<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();

$flash = ['type' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        if ($newPassword !== $confirmPassword) {
            throw new RuntimeException('New password and confirmation do not match.');
        }
        rl_admin_change_password(
            (int) (rl_admin_user()['id'] ?? 0),
            (string) ($_POST['current_password'] ?? ''),
            $newPassword
        );
        $flash = ['type' => 'success', 'message' => 'Your password was changed successfully.'];
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$pageTitle = 'Change Password';
$pageSubtitle = 'Update your private login password.';
$activeMenu = 'change-password';
include __DIR__ . '/partials/top.php';
?>
<section class="admin-section-card" style="max-width:720px">
  <div class="admin-section-head"><div><h2>Change Password</h2><p>Passwords are private and are never displayed to another user.</p></div></div>
  <?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?php echo rl_csrf_field(); ?>
    <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" autocomplete="current-password" required></div>
    <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password" required><div class="form-text">Minimum 8 characters.</div></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></div>
    <button class="btn btn-primary" type="submit">Change Password</button>
  </form>
</section>
<?php include __DIR__ . '/partials/bottom.php'; ?>
