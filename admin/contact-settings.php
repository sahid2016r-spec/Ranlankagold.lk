<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_settings');
$pageTitle = 'Contact Details';
$pageSubtitle = 'Manage business contact data.';
$activeMenu = 'contact-settings';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        rl_save_settings([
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
        ]);
        rl_audit_log('save_settings', 'contact_settings', 0, 'Updated contact details');
        $flash = ['type' => 'success', 'message' => 'Contact details updated successfully.'];
    } catch (Throwable $exception) {
        rl_log_error('Contact settings save error: ' . $exception->getMessage());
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
    <h2>Contact Details</h2>
    <p>These values feed the contact page, footer, and WhatsApp links.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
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
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Contact Details</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
