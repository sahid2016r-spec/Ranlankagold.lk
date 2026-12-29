<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_settings');
$pageTitle = 'Email (SMTP) Settings';
$pageSubtitle = 'Configure outgoing email for admin alerts, contact form replies, and password resets.';
$activeMenu = 'email-settings';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['form_action'] ?? 'save_settings');
        if ($action === 'test_email') {
            $testRecipient = trim((string) ($_POST['test_email_to'] ?? ''));
            if ($testRecipient === '' || !filter_var($testRecipient, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid email address for the test.');
            }
            $sent = rl_send_notification_email($testRecipient, 'Ran Lanka Admin — Test Email', 'This is a test email from your Ran Lanka admin panel. If you received this, email sending is working correctly.');
            $flash = $sent
                ? ['type' => 'success', 'message' => 'Test email sent to ' . $testRecipient . '.']
                : ['type' => 'warning', 'message' => 'Test email could not be sent. Check SMTP settings and the notification log for error details.'];
        } else {
            $smtpSettings = [
                'smtp_host' => $_POST['smtp_host'] ?? '',
                'smtp_port' => $_POST['smtp_port'] ?? '587',
                'smtp_user' => $_POST['smtp_user'] ?? '',
                'smtp_from_email' => $_POST['smtp_from_email'] ?? '',
                'smtp_from_name' => $_POST['smtp_from_name'] ?? 'Ran Lanka',
                'admin_notify_email' => $_POST['admin_notify_email'] ?? '',
            ];
            if (!empty($_POST['smtp_pass'])) {
                $smtpSettings['smtp_pass'] = (string) $_POST['smtp_pass'];
            }
            rl_save_settings($smtpSettings);
            rl_audit_log('save_settings', 'email_settings', 0, 'Updated email settings');
            $flash = ['type' => 'success', 'message' => 'Email settings updated successfully.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Email settings save error: ' . $exception->getMessage());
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
    <h2>Email (SMTP) Configuration</h2>
    <p>Configure outgoing email for admin alerts, contact form replies, and password resets.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">
    <div class="col-md-6"><label class="form-label">SMTP Host</label><input class="form-control" type="text" name="smtp_host" placeholder="e.g. smtp.gmail.com" value="<?php echo rl_h($settings['smtp_host'] ?? ''); ?>"></div>
    <div class="col-md-2"><label class="form-label">SMTP Port</label><input class="form-control" type="number" name="smtp_port" placeholder="587" value="<?php echo rl_h($settings['smtp_port'] ?? '587'); ?>"></div>
    <div class="col-md-4"><label class="form-label">SMTP Username</label><input class="form-control" type="text" name="smtp_user" placeholder="your@email.com" value="<?php echo rl_h($settings['smtp_user'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">SMTP Password</label><input class="form-control" type="password" name="smtp_pass" placeholder="Leave blank to keep current" autocomplete="new-password"></div>
    <div class="col-md-4"><label class="form-label">From Email</label><input class="form-control" type="email" name="smtp_from_email" placeholder="no-reply@ranlanka.lk" value="<?php echo rl_h($settings['smtp_from_email'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">From Name</label><input class="form-control" type="text" name="smtp_from_name" value="<?php echo rl_h($settings['smtp_from_name'] ?? 'Ran Lanka'); ?>"></div>
    <div class="col-md-6"><label class="form-label">Admin Alert Email</label><input class="form-control" type="email" name="admin_notify_email" placeholder="admin@ranlanka.lk" value="<?php echo rl_h($settings['admin_notify_email'] ?? ''); ?>"></div>
    <div class="col-12 text-muted small">Use port 587 (STARTTLS) for most providers. Port 465 for SSL. Leave SMTP host empty to use the server's php.ini mail settings.</div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Email Settings</button></div>
  </form>
  <hr>
  <form method="post" class="row g-3 mt-1">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="form_action" value="test_email">
    <div class="col-md-6"><label class="form-label">Send Test Email To</label><input class="form-control" type="email" name="test_email_to" placeholder="your@email.com"></div>
    <div class="col-md-6 d-flex align-items-end"><button class="btn btn-outline-secondary" type="submit">Send Test Email</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
