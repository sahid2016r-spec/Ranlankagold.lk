<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_settings');

$pageTitle    = 'Themes & Appearance';
$pageSubtitle = 'Customise the admin panel and website colour scheme. Restore anytime.';
$activeMenu   = 'themes';
$flash = ['type' => '', 'message' => ''];

/* ---------------------------------------------------------------
   Theme definitions
   Each entry: label, sidebar/accent pair for admin OR primary/accent for website
--------------------------------------------------------------- */
$adminThemes = [
    'default' => [
        'label'       => 'Default (Maroon & Gold)',
        'sidebar_from' => '#4b032c',
        'sidebar_to'   => '#6c0d42',
        'highlight'    => '#f2c94c',
        'btn_primary'  => '#7a0649',
        'body_bg_a'    => '#f7efe3',
        'body_bg_b'    => '#f1e2c7',
        'text_color'   => '#1f2937',
        'heading_color' => '#111827',
        'link_color'   => '#7a0649',
    ],
    'navy' => [
        'label'       => 'Navy & Gold',
        'sidebar_from' => '#0a1628',
        'sidebar_to'   => '#1a3260',
        'highlight'    => '#f2c94c',
        'btn_primary'  => '#1a3a8a',
        'body_bg_a'    => '#eef2fb',
        'body_bg_b'    => '#dce5f7',
        'text_color'   => '#1f2937',
        'heading_color' => '#0a1628',
        'link_color'   => '#1a3a8a',
    ],
    'forest' => [
        'label'       => 'Forest & Amber',
        'sidebar_from' => '#0c2d10',
        'sidebar_to'   => '#1a5c22',
        'highlight'    => '#f59e0b',
        'btn_primary'  => '#166534',
        'body_bg_a'    => '#eefbee',
        'body_bg_b'    => '#d8f0da',
        'text_color'   => '#1f2937',
        'heading_color' => '#0c2d10',
        'link_color'   => '#166534',
    ],
    'slate' => [
        'label'       => 'Slate & Orange',
        'sidebar_from' => '#1e293b',
        'sidebar_to'   => '#334155',
        'highlight'    => '#f97316',
        'btn_primary'  => '#334155',
        'body_bg_a'    => '#f1f5f9',
        'body_bg_b'    => '#e2e8f0',
        'text_color'   => '#1f2937',
        'heading_color' => '#0f172a',
        'link_color'   => '#334155',
    ],
    'crimson' => [
        'label'       => 'Crimson & Silver',
        'sidebar_from' => '#7f1d1d',
        'sidebar_to'   => '#991b1b',
        'highlight'    => '#cbd5e1',
        'btn_primary'  => '#b91c1c',
        'body_bg_a'    => '#fff5f5',
        'body_bg_b'    => '#fee2e2',
        'text_color'   => '#1f2937',
        'heading_color' => '#7f1d1d',
        'link_color'   => '#b91c1c',
    ],
    'midnight' => [
        'label'       => 'Midnight Dark',
        'sidebar_from' => '#0f0f0f',
        'sidebar_to'   => '#1a1a2e',
        'highlight'    => '#f2c94c',
        'btn_primary'  => '#16213e',
        'body_bg_a'    => '#1a1a2e',
        'body_bg_b'    => '#16213e',
        'text_color'   => '#e5e7eb',
        'heading_color' => '#f3f4f6',
        'link_color'   => '#fbbf24',
    ],
];

$websiteThemes = [
    'default' => [
        'label'         => 'Default (Maroon & Gold)',
        'primary'       => '#7a0649',
        'primary_dark'  => '#5a0336',
        'accent'        => '#f2c94c',
        'accent_light'  => '#fff4cc',
        'text_color'    => '#1f2937',
        'heading_color' => '#111827',
    ],
    'royal_blue' => [
        'label'         => 'Royal Blue & Gold',
        'primary'       => '#1a3a8a',
        'primary_dark'  => '#0e2461',
        'accent'        => '#f2c94c',
        'accent_light'  => '#fff4cc',
        'text_color'    => '#1f2937',
        'heading_color' => '#0e2461',
    ],
    'emerald' => [
        'label'         => 'Emerald & Gold',
        'primary'       => '#065f46',
        'primary_dark'  => '#034732',
        'accent'        => '#f59e0b',
        'accent_light'  => '#fef3c7',
        'text_color'    => '#1f2937',
        'heading_color' => '#034732',
    ],
    'crimson' => [
        'label'         => 'Crimson & Silver',
        'primary'       => '#b91c1c',
        'primary_dark'  => '#991b1b',
        'accent'        => '#94a3b8',
        'accent_light'  => '#f1f5f9',
        'text_color'    => '#1f2937',
        'heading_color' => '#7f1d1d',
    ],
    'purple' => [
        'label'         => 'Purple & Gold',
        'primary'       => '#5b21b6',
        'primary_dark'  => '#3b0764',
        'accent'        => '#f2c94c',
        'accent_light'  => '#fff4cc',
        'text_color'    => '#1f2937',
        'heading_color' => '#3b0764',
    ],
    'midnight' => [
        'label'         => 'Midnight & Gold',
        'primary'       => '#1e293b',
        'primary_dark'  => '#0f172a',
        'accent'        => '#f2c94c',
        'accent_light'  => '#fff4cc',
        'text_color'    => '#e5e7eb',
        'heading_color' => '#f3f4f6',
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'save_themes');

        if ($action === 'restore_admin') {
            rl_save_settings(['admin_theme' => 'default']);
            rl_audit_log('restore_admin_theme', 'settings', 0, 'Restored admin theme to default');
            $flash = ['type' => 'success', 'message' => 'Admin theme restored to default.'];

        } elseif ($action === 'restore_website') {
            rl_save_settings(['website_theme' => 'default']);
            rl_audit_log('restore_website_theme', 'settings', 0, 'Restored website theme to default');
            $flash = ['type' => 'success', 'message' => 'Website theme restored to default.'];

        } elseif ($action === 'restore_all') {
            rl_save_settings(['admin_theme' => 'default', 'website_theme' => 'default']);
            rl_audit_log('restore_all_themes', 'settings', 0, 'Restored all themes to default');
            $flash = ['type' => 'success', 'message' => 'All themes restored to default.'];

        } else {
            $chosenAdmin   = (string) ($_POST['admin_theme'] ?? 'default');
            $chosenWebsite = (string) ($_POST['website_theme'] ?? 'default');
            if (!isset($adminThemes[$chosenAdmin]))   { $chosenAdmin   = 'default'; }
            if (!isset($websiteThemes[$chosenWebsite])){ $chosenWebsite = 'default'; }
            rl_save_settings([
                'admin_theme'   => $chosenAdmin,
                'website_theme' => $chosenWebsite,
            ]);
            rl_audit_log('save_themes', 'settings', 0, 'Saved admin theme: ' . $chosenAdmin . ', website theme: ' . $chosenWebsite);
            $flash = ['type' => 'success', 'message' => 'Theme settings saved. Reload any tab to see changes.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Theme save error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$currentAdminTheme   = rl_setting('admin_theme', 'default');
$currentWebsiteTheme = rl_setting('website_theme', 'default');
if (!isset($adminThemes[$currentAdminTheme]))    { $currentAdminTheme   = 'default'; }
if (!isset($websiteThemes[$currentWebsiteTheme])){ $currentWebsiteTheme = 'default'; }

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<form method="post">
  <?php echo rl_csrf_field(); ?>
  <input type="hidden" name="action" value="save_themes">

  <!-- Admin Theme -->
  <section class="admin-section-card mb-4">
    <div class="admin-section-head">
      <h2>Admin Panel Theme</h2>
      <p>Changes the sidebar colour, button colour, and background of the admin panel.</p>
    </div>
    <div class="row g-3">
      <?php foreach ($adminThemes as $key => $theme): ?>
        <?php $isActive = ($key === $currentAdminTheme); ?>
        <div class="col-md-4 col-sm-6">
          <label class="theme-card <?php echo $isActive ? 'theme-card--active' : ''; ?>"
                 style="cursor:pointer;display:block;border-radius:14px;border:3px solid <?php echo $isActive ? $theme['highlight'] : '#e2e8f0'; ?>;overflow:hidden;transition:border-color .2s;">
            <input type="radio" name="admin_theme" value="<?php echo rl_h($key); ?>"
                   <?php echo $isActive ? 'checked' : ''; ?>
                   data-highlight="<?php echo rl_h($theme['highlight']); ?>"
                   style="position:absolute;width:0;height:0;opacity:0;overflow:hidden;"
                   class="admin-theme-radio">
            <!-- Theme preview -->
            <div style="display:flex;height:90px;">
              <div style="width:38%;background:linear-gradient(180deg, <?php echo $theme['sidebar_from']; ?> 0%, <?php echo $theme['sidebar_to']; ?> 100%);padding:8px 6px;">
                <div style="background:<?php echo $theme['highlight']; ?>;border-radius:4px;height:8px;margin-bottom:5px;"></div>
                <?php for($i=0;$i<4;$i++): ?>
                  <div style="background:rgba(255,255,255,0.25);border-radius:3px;height:6px;margin-bottom:4px;"></div>
                <?php endfor; ?>
              </div>
              <div style="flex:1;background:linear-gradient(135deg, <?php echo $theme['body_bg_a']; ?> 0%, <?php echo $theme['body_bg_b']; ?> 100%);padding:8px;">
                <div style="background:<?php echo $theme['btn_primary']; ?>;border-radius:4px;height:8px;width:60%;margin-bottom:5px;"></div>
                <div style="background:#e2e8f0;border-radius:3px;height:5px;margin-bottom:4px;"></div>
                <div style="background:#e2e8f0;border-radius:3px;height:5px;width:80%;"></div>
              </div>
            </div>
            <div style="padding:8px 10px;background:#fff;display:flex;align-items:center;gap:6px;">
              <?php if ($isActive): ?>
                <span style="background:<?php echo $theme['highlight']; ?>;color:#000;font-size:10px;font-weight:700;padding:1px 6px;border-radius:4px;">ACTIVE</span>
              <?php endif; ?>
              <span style="font-size:13px;font-weight:600;"><?php echo rl_h($theme['label']); ?></span>
            </div>
          </label>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-admin-primary" type="submit">Apply Admin Theme</button>
      <?php if ($currentAdminTheme !== 'default'): ?>
        <button class="btn btn-outline-secondary" type="submit" name="action" value="restore_admin"
                onclick="return confirm('Restore admin theme to default?');">
          <i class="bi bi-arrow-counterclockwise"></i> Restore Default
        </button>
      <?php else: ?>
        <span class="btn btn-outline-secondary disabled">Already Default</span>
      <?php endif; ?>
    </div>
  </section>

  <!-- Website Theme -->
  <section class="admin-section-card">
    <div class="admin-section-head">
      <h2>Website Theme</h2>
      <p>Changes the primary brand colour and accent colour shown to visitors across all public pages.</p>
    </div>
    <div class="row g-3">
      <?php foreach ($websiteThemes as $key => $theme): ?>
        <?php $isActive = ($key === $currentWebsiteTheme); ?>
        <div class="col-md-4 col-sm-6">
          <label class="theme-card <?php echo $isActive ? 'theme-card--active' : ''; ?>"
                 style="cursor:pointer;display:block;border-radius:14px;border:3px solid <?php echo $isActive ? $theme['accent'] : '#e2e8f0'; ?>;overflow:hidden;transition:border-color .2s;">
            <input type="radio" name="website_theme" value="<?php echo rl_h($key); ?>"
                   <?php echo $isActive ? 'checked' : ''; ?>
                   data-accent="<?php echo rl_h($theme['accent']); ?>"
                   style="position:absolute;width:0;height:0;opacity:0;overflow:hidden;"
                   class="website-theme-radio">
            <!-- Colour swatches preview -->
            <div style="height:70px;display:flex;">
              <div style="flex:1;background:<?php echo $theme['primary']; ?>;"></div>
              <div style="flex:1;background:<?php echo $theme['primary_dark']; ?>;"></div>
              <div style="flex:1;background:<?php echo $theme['accent']; ?>;"></div>
              <div style="flex:1;background:<?php echo $theme['accent_light']; ?>;border-left:1px solid #e2e8f0;"></div>
            </div>
            <div style="padding:8px 10px;background:#fff;display:flex;align-items:center;gap:6px;">
              <?php if ($isActive): ?>
                <span style="background:<?php echo $theme['accent']; ?>;color:#000;font-size:10px;font-weight:700;padding:1px 6px;border-radius:4px;">ACTIVE</span>
              <?php endif; ?>
              <span style="font-size:13px;font-weight:600;"><?php echo rl_h($theme['label']); ?></span>
            </div>
          </label>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-admin-primary" type="submit">Apply Website Theme</button>
      <?php if ($currentWebsiteTheme !== 'default'): ?>
        <button class="btn btn-outline-secondary" type="submit" name="action" value="restore_website"
                onclick="return confirm('Restore website theme to default?');">
          <i class="bi bi-arrow-counterclockwise"></i> Restore Default
        </button>
      <?php else: ?>
        <span class="btn btn-outline-secondary disabled">Already Default</span>
      <?php endif; ?>
    </div>
  </section>
</form>

<?php if ($currentAdminTheme !== 'default' || $currentWebsiteTheme !== 'default'): ?>
  <div class="mt-3">
    <form method="post">
      <?php echo rl_csrf_field(); ?>
      <input type="hidden" name="action" value="restore_all">
      <button class="btn btn-danger" type="submit"
              onclick="return confirm('Restore ALL themes to default?');">
        <i class="bi bi-arrow-counterclockwise"></i> Restore Everything to Default
      </button>
    </form>
  </div>
<?php endif; ?>

<script>
// Admin theme cards
document.querySelectorAll('.admin-theme-radio').forEach(function(radio) {
  radio.addEventListener('change', function() {
    document.querySelectorAll('.admin-theme-radio').forEach(function(r) {
      r.closest('label').style.borderColor = r.checked ? (r.getAttribute('data-highlight') || '#e2e8f0') : '#e2e8f0';
    });
  });
});
// Website theme cards
document.querySelectorAll('.website-theme-radio').forEach(function(radio) {
  radio.addEventListener('change', function() {
    document.querySelectorAll('.website-theme-radio').forEach(function(r) {
      r.closest('label').style.borderColor = r.checked ? (r.getAttribute('data-accent') || '#e2e8f0') : '#e2e8f0';
    });
  });
});
// Ensure label clicks propagate to hidden radio
document.querySelectorAll('.admin-theme-radio, .website-theme-radio').forEach(function(radio) {
  radio.closest('label').addEventListener('click', function() {
    radio.checked = true;
    radio.dispatchEvent(new Event('change', { bubbles: true }));
  });
});

</script>

<?php require __DIR__ . '/partials/bottom.php'; ?>
