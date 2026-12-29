<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_seo');

$pageTitle = 'SEO Settings';
$pageSubtitle = 'Manage meta tags, canonical URL, and robots directives.';
$activeMenu = 'seo';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['seo_action'] ?? 'save_meta');

        if ($action === 'generate_sitemap') {
          file_put_contents(dirname(__DIR__) . '/sitemap.xml', rl_generate_sitemap_xml());
            rl_audit_log('generate_sitemap', 'seo', 0, 'Generated sitemap.xml');
          $flash = ['type' => 'success', 'message' => 'Dynamic sitemap endpoint is active and sitemap.xml fallback was regenerated successfully.'];

        } elseif ($action === 'generate_robots') {
            $baseUrl = rtrim(rl_setting('canonical_url', 'https://ranlankagold.lk'), '/');
          $robotsContent = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /logs/\nDisallow: /backups/\nSitemap: {$baseUrl}/sitemap.php\n";
            file_put_contents(dirname(__DIR__) . '/robots.txt', $robotsContent);
            rl_audit_log('generate_robots', 'seo', 0, 'Generated robots.txt');
            $flash = ['type' => 'success', 'message' => 'robots.txt generated at site root.'];

        } else {
            $canonicalUrl = trim((string) ($_POST['canonical_url'] ?? ''));
            if ($canonicalUrl === '' || strpos($canonicalUrl, 'ranlanka.lk') !== false) {
                $canonicalUrl = 'https://ranlankagold.lk';
            }

            rl_save_settings([
                'canonical_url' => $canonicalUrl,
                'robots_content' => $_POST['robots_content'] ?? 'index,follow',
                'seo_default_title' => $_POST['seo_default_title'] ?? '',
                'seo_default_description' => $_POST['seo_default_description'] ?? '',
                'seo_index_title' => $_POST['seo_index_title'] ?? '',
                'seo_index_description' => $_POST['seo_index_description'] ?? '',
                'seo_contact_title' => $_POST['seo_contact_title'] ?? '',
                'seo_contact_description' => $_POST['seo_contact_description'] ?? '',
                'seo_gold_title' => $_POST['seo_gold_title'] ?? '',
                'seo_gold_description' => $_POST['seo_gold_description'] ?? '',
                'seo_about_title' => $_POST['seo_about_title'] ?? '',
                'seo_about_description' => $_POST['seo_about_description'] ?? '',
                'seo_services_title' => $_POST['seo_services_title'] ?? '',
                'seo_services_description' => $_POST['seo_services_description'] ?? '',
                'seo_faq_title' => $_POST['seo_faq_title'] ?? '',
                'seo_faq_description' => $_POST['seo_faq_description'] ?? '',
                'seo_privacy_title' => $_POST['seo_privacy_title'] ?? '',
                'seo_privacy_description' => $_POST['seo_privacy_description'] ?? '',
                'seo_terms_title' => $_POST['seo_terms_title'] ?? '',
                'seo_terms_description' => $_POST['seo_terms_description'] ?? '',
            ]);
            rl_audit_log('save_seo', 'site_settings', 0, 'Updated SEO settings');
            $flash = ['type' => 'success', 'message' => 'SEO settings saved successfully.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('SEO save error: ' . $exception->getMessage());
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
    <h2>SEO Metadata</h2>
    <p>Set per-page titles and descriptions for search engines.</p>
  </div>

  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="seo_action" value="save_meta">
    <div class="col-md-6"><label class="form-label">Canonical URL</label><input class="form-control" type="text" name="canonical_url" value="<?php echo rl_h($settings['canonical_url'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Robots</label><input class="form-control" type="text" name="robots_content" value="<?php echo rl_h($settings['robots_content'] ?? 'index,follow'); ?>"></div>

    <div class="col-md-6"><label class="form-label">Default Title</label><input class="form-control" type="text" name="seo_default_title" value="<?php echo rl_h($settings['seo_default_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Default Description</label><textarea class="form-control" rows="2" name="seo_default_description"><?php echo rl_h($settings['seo_default_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Home Title</label><input class="form-control" type="text" name="seo_index_title" value="<?php echo rl_h($settings['seo_index_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Home Description</label><textarea class="form-control" rows="2" name="seo_index_description"><?php echo rl_h($settings['seo_index_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Contact Title</label><input class="form-control" type="text" name="seo_contact_title" value="<?php echo rl_h($settings['seo_contact_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Contact Description</label><textarea class="form-control" rows="2" name="seo_contact_description"><?php echo rl_h($settings['seo_contact_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Gold Price Title</label><input class="form-control" type="text" name="seo_gold_title" value="<?php echo rl_h($settings['seo_gold_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Gold Price Description</label><textarea class="form-control" rows="2" name="seo_gold_description"><?php echo rl_h($settings['seo_gold_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">About Title</label><input class="form-control" type="text" name="seo_about_title" value="<?php echo rl_h($settings['seo_about_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">About Description</label><textarea class="form-control" rows="2" name="seo_about_description"><?php echo rl_h($settings['seo_about_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Services Title</label><input class="form-control" type="text" name="seo_services_title" value="<?php echo rl_h($settings['seo_services_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Services Description</label><textarea class="form-control" rows="2" name="seo_services_description"><?php echo rl_h($settings['seo_services_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">FAQ Title</label><input class="form-control" type="text" name="seo_faq_title" value="<?php echo rl_h($settings['seo_faq_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">FAQ Description</label><textarea class="form-control" rows="2" name="seo_faq_description"><?php echo rl_h($settings['seo_faq_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Privacy Title</label><input class="form-control" type="text" name="seo_privacy_title" value="<?php echo rl_h($settings['seo_privacy_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Privacy Description</label><textarea class="form-control" rows="2" name="seo_privacy_description"><?php echo rl_h($settings['seo_privacy_description'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Terms Title</label><input class="form-control" type="text" name="seo_terms_title" value="<?php echo rl_h($settings['seo_terms_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Terms Description</label><textarea class="form-control" rows="2" name="seo_terms_description"><?php echo rl_h($settings['seo_terms_description'] ?? ''); ?></textarea></div>

    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save SEO Settings</button></div>
  </form>
</section>

<section class="admin-section-card mt-4">
  <div class="admin-section-head">
    <h2>Sitemap &amp; Robots.txt</h2>
    <p>Generate sitemap.xml and robots.txt files at the website root.</p>
  </div>
  <div class="d-flex gap-3 flex-wrap">
    <form method="post">
      <?php echo rl_csrf_field(); ?>
      <input type="hidden" name="seo_action" value="generate_sitemap">
      <button class="btn btn-admin-primary" type="submit">Generate sitemap.xml</button>
    </form>
    <form method="post">
      <?php echo rl_csrf_field(); ?>
      <input type="hidden" name="seo_action" value="generate_robots">
      <button class="btn btn-outline-secondary" type="submit">Generate robots.txt</button>
    </form>
  </div>
  <p class="text-muted small mt-2">
    Dynamic sitemap endpoint: <span class="text-success">sitemap.php</span>
    &nbsp;&nbsp;fallback sitemap.xml status: <?php echo file_exists(dirname(__DIR__) . '/sitemap.xml') ? '<span class="text-success">Exists (' . date('Y-m-d H:i', filemtime(dirname(__DIR__) . '/sitemap.xml')) . ')</span>' : '<span class="text-warning">Not generated yet</span>'; ?>
    &nbsp;&nbsp;robots.txt status: <?php echo file_exists(dirname(__DIR__) . '/robots.txt') ? '<span class="text-success">Exists (' . date('Y-m-d H:i', filemtime(dirname(__DIR__) . '/robots.txt')) . ')</span>' : '<span class="text-warning">Not generated yet</span>'; ?>
  </p>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
