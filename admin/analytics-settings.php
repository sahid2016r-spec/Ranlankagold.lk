<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_settings');
$pageTitle = 'Analytics & Tracking';
$pageSubtitle = 'Google Analytics / Tag Manager and social sharing settings.';
$activeMenu = 'analytics-settings';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        rl_save_settings([
            'ga_tracking_id' => $_POST['ga_tracking_id'] ?? '',
            'gtm_container_id' => $_POST['gtm_container_id'] ?? '',
            'og_image_url' => $_POST['og_image_url'] ?? '',
            'gold_api_key' => $_POST['gold_api_key'] ?? '',
        ]);
        rl_audit_log('save_settings', 'analytics_settings', 0, 'Updated analytics settings');
        $flash = ['type' => 'success', 'message' => 'Analytics settings updated successfully.'];
    } catch (Throwable $exception) {
        rl_log_error('Analytics settings save error: ' . $exception->getMessage());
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
    <h2>Analytics & Tracking</h2>
    <p>Google Analytics / Tag Manager and social sharing settings.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <div class="col-md-6"><label class="form-label">Google Analytics ID <small class="text-muted">(e.g. G-XXXXXXXXXX)</small></label><input class="form-control" type="text" name="ga_tracking_id" placeholder="G-XXXXXXXXXX" value="<?php echo rl_h($settings['ga_tracking_id'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Google Tag Manager ID <small class="text-muted">(e.g. GTM-XXXXXXX)</small></label><input class="form-control" type="text" name="gtm_container_id" placeholder="GTM-XXXXXXX" value="<?php echo rl_h($settings['gtm_container_id'] ?? ''); ?>"></div>
    <div class="col-md-8"><label class="form-label">Default OG Image URL <small class="text-muted">(for social sharing)</small></label><input class="form-control" type="url" name="og_image_url" placeholder="https://ranlankagold.lk/assets/images/og-image.jpg" value="<?php echo rl_h($settings['og_image_url'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">Gold Price API Key <small class="text-muted">(metalpriceapi.com)</small></label><input class="form-control" type="text" name="gold_api_key" placeholder="your_api_key_here" value="<?php echo rl_h($settings['gold_api_key'] ?? ''); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Tracking Settings</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
