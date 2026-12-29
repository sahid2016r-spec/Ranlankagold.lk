<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_settings');
$pageTitle = 'Security Settings';
$pageSubtitle = 'Session and password security settings.';
$activeMenu = 'security-settings';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        rl_save_settings([
            'security_session_timeout_minutes' => $_POST['security_session_timeout_minutes'] ?? '45',
            'security_password_max_age_days' => $_POST['security_password_max_age_days'] ?? '90',
        ]);
        rl_audit_log('save_settings', 'security_settings', 0, 'Updated security settings');
        $flash = ['type' => 'success', 'message' => 'Security settings updated successfully.'];
    } catch (Throwable $exception) {
        rl_log_error('Security settings save error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$settings = rl_site_settings();
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Security Settings</h2>
    <p>Session and password security settings.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <div class="col-md-6"><label class="form-label">Session Timeout (minutes)</label><input class="form-control" type="number" min="10" max="240" name="security_session_timeout_minutes" value="<?php echo rl_h($settings['security_session_timeout_minutes'] ?? '45'); ?>"></div>
    <div class="col-md-6"><label class="form-label">Password Max Age (days)</label><input class="form-control" type="number" min="30" max="365" name="security_password_max_age_days" value="<?php echo rl_h($settings['security_password_max_age_days'] ?? '90'); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Security Settings</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
