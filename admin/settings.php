<?php
// Deprecated: This page is now split into multiple settings pages.
header('Location: contact-settings.php');
exit;
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_settings');

$pageTitle = 'Contact Details';
$pageSubtitle = 'Manage business contact data and website settings.';
$activeMenu = 'settings';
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
                'ga_tracking_id' => $_POST['ga_tracking_id'] ?? '',
                'gtm_container_id' => $_POST['gtm_container_id'] ?? '',
                'og_image_url' => $_POST['og_image_url'] ?? '',
                'gold_api_key' => $_POST['gold_api_key'] ?? '',
                'security_session_timeout_minutes' => $_POST['security_session_timeout_minutes'] ?? '45',
                'security_password_max_age_days' => $_POST['security_password_max_age_days'] ?? '90',
            ];
            // Only update SMTP password when a new value is entered
            if (!empty($_POST['smtp_pass'])) {
                $smtpSettings['smtp_pass'] = (string) $_POST['smtp_pass'];
            }
            rl_save_settings(array_merge([
                'business_name' => $_POST['business_name'] ?? '',
                'phone_primary' => $_POST['phone_primary'] ?? '',
                'phone_secondary' => $_POST['phone_secondary'] ?? '',
                'whatsapp_number' => $_POST['whatsapp_number'] ?? '',
                'whatsapp_channel_url' => $_POST['whatsapp_channel_url'] ?? '',
                'email' => $_POST['email'] ?? '',
                'address' => $_POST['address'] ?? '',
                'office_hours' => $_POST['office_hours'] ?? '',
                'map_embed_html' => $_POST['map_embed_html'] ?? '',
                'facebook_url' => $_POST['facebook_url'] ?? '',
                'instagram_url' => $_POST['instagram_url'] ?? '',
                'youtube_url' => $_POST['youtube_url'] ?? '',
                'footer_text' => $_POST['footer_text'] ?? '',
            ], $smtpSettings));
            rl_audit_log('save_settings', 'site_settings', 0, 'Updated contact and site settings');
            $flash = ['type' => 'success', 'message' => 'Settings updated successfully.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Settings save error: ' . $exception->getMessage());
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
    <h2>Contact Details and Site Settings</h2>
    <p>These values feed the contact page, footer, and WhatsApp links.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">
    <div class="col-md-6"><label class="form-label">Business Name</label><input class="form-control" type="text" name="business_name" value="<?php echo rl_h($settings['business_name']); ?>"></div>
    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?php echo rl_h($settings['email']); ?>"></div>
    <div class="col-md-4"><label class="form-label">Primary Phone</label><input class="form-control" type="text" name="phone_primary" value="<?php echo rl_h($settings['phone_primary']); ?>"></div>
    <div class="col-md-4"><label class="form-label">Secondary Phone</label><input class="form-control" type="text" name="phone_secondary" value="<?php echo rl_h($settings['phone_secondary']); ?>"></div>
    <div class="col-md-4"><label class="form-label">WhatsApp Number</label><input class="form-control" type="text" name="whatsapp_number" value="<?php echo rl_h($settings['whatsapp_number']); ?>"></div>
    <div class="col-12"><label class="form-label">WhatsApp Channel URL <small class="text-muted">(optional, overrides number-based links)</small></label><input class="form-control" type="url" name="whatsapp_channel_url" value="<?php echo rl_h($settings['whatsapp_channel_url'] ?? ''); ?>" placeholder="https://api.whatsapp.com/send?phone=..."></div>
    <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" rows="2" name="address"><?php echo rl_h($settings['address']); ?></textarea></div>
    <div class="col-12"><label class="form-label">Office Hours</label><input class="form-control" type="text" name="office_hours" value="<?php echo rl_h($settings['office_hours']); ?>"></div>
    <div class="col-md-4"><label class="form-label">Facebook URL</label><input class="form-control" type="text" name="facebook_url" value="<?php echo rl_h($settings['facebook_url']); ?>"></div>
    <div class="col-md-4"><label class="form-label">Instagram URL</label><input class="form-control" type="text" name="instagram_url" value="<?php echo rl_h($settings['instagram_url']); ?>"></div>
    <div class="col-md-4"><label class="form-label">YouTube URL</label><input class="form-control" type="text" name="youtube_url" value="<?php echo rl_h($settings['youtube_url']); ?>"></div>
    <div class="col-12"><label class="form-label">Footer Text</label><textarea class="form-control" rows="2" name="footer_text"><?php echo rl_h($settings['footer_text']); ?></textarea></div>
    <div class="col-12">
      <label class="form-label">Map Embed HTML</label>
      <textarea class="form-control" rows="4" name="map_embed_html"><?php echo rl_h($settings['map_embed_html']); ?></textarea>
      <small class="text-muted">You can paste an iframe embed, a Google Maps share URL, or a plain address. The website will auto-convert it to an embeddable map.</small>
    </div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Settings</button></div>
  </form>
</section>

<section class="admin-section-card mt-4">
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

<section class="admin-section-card mt-4">
  <div class="admin-section-head">
    <h2>Analytics & Tracking</h2>
    <p>Google Analytics / Tag Manager and social sharing settings.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">
    <div class="col-md-6"><label class="form-label">Google Analytics ID <small class="text-muted">(e.g. G-XXXXXXXXXX)</small></label><input class="form-control" type="text" name="ga_tracking_id" placeholder="G-XXXXXXXXXX" value="<?php echo rl_h($settings['ga_tracking_id'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Google Tag Manager ID <small class="text-muted">(e.g. GTM-XXXXXXX)</small></label><input class="form-control" type="text" name="gtm_container_id" placeholder="GTM-XXXXXXX" value="<?php echo rl_h($settings['gtm_container_id'] ?? ''); ?>"></div>
    <div class="col-md-8"><label class="form-label">Default OG Image URL <small class="text-muted">(for social sharing)</small></label><input class="form-control" type="url" name="og_image_url" placeholder="https://ranlankagold.lk/assets/images/og-image.jpg" value="<?php echo rl_h($settings['og_image_url'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">Gold Price API Key <small class="text-muted">(metalpriceapi.com)</small></label><input class="form-control" type="text" name="gold_api_key" placeholder="your_api_key_here" value="<?php echo rl_h($settings['gold_api_key'] ?? ''); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Tracking Settings</button></div>
  </form>
</section>

<section class="admin-section-card mt-4">
  <div class="admin-section-head">
    <h2>Security Settings</h2>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="form_action" value="save_settings">
    <div class="col-md-6"><label class="form-label">Session Timeout (minutes)</label><input class="form-control" type="number" min="10" max="240" name="security_session_timeout_minutes" value="<?php echo rl_h($settings['security_session_timeout_minutes'] ?? '45'); ?>"></div>
    <div class="col-md-6"><label class="form-label">Password Max Age (days)</label><input class="form-control" type="number" min="30" max="365" name="security_password_max_age_days" value="<?php echo rl_h($settings['security_password_max_age_days'] ?? '90'); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Security Settings</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
