<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_cms');
$pageTitle = 'Edit Home Page Content';
$pageSubtitle = 'Edit hero, section, and intro content for the Home page.';
$activeMenu = 'cms-home';
$flash = ['type' => '', 'message' => ''];
$pageSlug = 'home';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $payload = [
            'hero_title' => $_POST['hero_title'] ?? '',
            'hero_subtitle' => $_POST['hero_subtitle'] ?? '',
            'section_title' => $_POST['section_title'] ?? '',
            'section_body' => $_POST['section_body'] ?? '',
            'cta_text' => $_POST['cta_text'] ?? '',
            'extra_note' => $_POST['extra_note'] ?? '',
            'intro_title' => $_POST['intro_title'] ?? '',
            'intro_lead' => $_POST['intro_lead'] ?? '',
            'intro_step_1_title' => $_POST['intro_step_1_title'] ?? '',
            'intro_step_1_text' => $_POST['intro_step_1_text'] ?? '',
            'intro_step_2_title' => $_POST['intro_step_2_title'] ?? '',
            'intro_step_2_text' => $_POST['intro_step_2_text'] ?? '',
            'intro_step_3_title' => $_POST['intro_step_3_title'] ?? '',
            'intro_step_3_text' => $_POST['intro_step_3_text'] ?? '',
            'intro_step_4_title' => $_POST['intro_step_4_title'] ?? '',
            'intro_step_4_text' => $_POST['intro_step_4_text'] ?? '',
            'intro_button_text' => $_POST['intro_button_text'] ?? '',
        ];
        rl_save_page_contents($pageSlug, $payload);
        rl_audit_log('save_cms_content', 'page_contents', 0, 'Saved CMS content for home');
        $flash = ['type' => 'success', 'message' => 'Home page content saved.'];
    } catch (Throwable $exception) {
        rl_log_error('CMS save error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}
$content = rl_page_contents($pageSlug);
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Edit Home Page Content</h2>
    <p>Edit hero, section, and intro content for the Home page.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <div class="col-12"><label class="form-label">Hero Title</label><input class="form-control" type="text" name="hero_title" value="<?php echo rl_h($content['hero_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Hero Subtitle</label><textarea class="form-control" name="hero_subtitle"><?php echo rl_h($content['hero_subtitle'] ?? ''); ?></textarea></div>
    <div class="col-12"><label class="form-label">Section Title</label><input class="form-control" type="text" name="section_title" value="<?php echo rl_h($content['section_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Section Body</label><textarea class="form-control" name="section_body"><?php echo rl_h($content['section_body'] ?? ''); ?></textarea></div>
    <div class="col-md-6"><label class="form-label">CTA Text</label><input class="form-control" type="text" name="cta_text" value="<?php echo rl_h($content['cta_text'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Extra Note</label><input class="form-control" type="text" name="extra_note" value="<?php echo rl_h($content['extra_note'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Intro Title</label><input class="form-control" type="text" name="intro_title" value="<?php echo rl_h($content['intro_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Intro Lead</label><input class="form-control" type="text" name="intro_lead" value="<?php echo rl_h($content['intro_lead'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 1 Title</label><input class="form-control" type="text" name="intro_step_1_title" value="<?php echo rl_h($content['intro_step_1_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 1 Text</label><input class="form-control" type="text" name="intro_step_1_text" value="<?php echo rl_h($content['intro_step_1_text'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 2 Title</label><input class="form-control" type="text" name="intro_step_2_title" value="<?php echo rl_h($content['intro_step_2_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 2 Text</label><input class="form-control" type="text" name="intro_step_2_text" value="<?php echo rl_h($content['intro_step_2_text'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 3 Title</label><input class="form-control" type="text" name="intro_step_3_title" value="<?php echo rl_h($content['intro_step_3_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 3 Text</label><input class="form-control" type="text" name="intro_step_3_text" value="<?php echo rl_h($content['intro_step_3_text'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 4 Title</label><input class="form-control" type="text" name="intro_step_4_title" value="<?php echo rl_h($content['intro_step_4_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 4 Text</label><input class="form-control" type="text" name="intro_step_4_text" value="<?php echo rl_h($content['intro_step_4_text'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Intro Button Text</label><input class="form-control" type="text" name="intro_button_text" value="<?php echo rl_h($content['intro_button_text'] ?? ''); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Home Content</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
