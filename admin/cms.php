<?php
// Deprecated: This page is now split into modular content editors.
header('Location: cms-home.php');
exit;
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_cms');

$pageTitle = 'CMS Content';
$pageSubtitle = 'Edit key website sections without touching code.';
$activeMenu = 'cms';
$flash = ['type' => '', 'message' => ''];

$pageGroups = [
  'Main Pages' => ['home', 'about', 'services', 'branches', 'team', 'contact', 'promises', 'reviews', 'blogs', 'blog-post', 'faq', 'privacy', 'terms', 'track'],
  'Gold & Product Pages' => ['gold', 'gold-buying', 'gold-price-today', 'old-gold', 'free-gold-testing', 'online-gold-selling', 'gold-partners', 'diamond', 'silver', 'brand-watches'],
  'Branch Pages' => ['bambalapitiya', 'bandaragama', 'colombo', 'kollupitiya', 'dehiwala', 'kohuwala', 'maharagama', 'nawala', 'negombo', 'nugegoda', 'orion-city', 'rajagiriya', 'sea-street', 'wellawatte'],
];
$allAllowed = array_merge(...array_values($pageGroups));
$currentPage = (string) ($_GET['page_slug'] ?? 'home');
if (!in_array($currentPage, $allAllowed, true)) {
    $currentPage = 'home';
}

// History view
$showHistory = !empty($_GET['history']);
$historyItems = $showHistory ? rl_content_history_list('cms_page', 0, 30) : [];
// Filter to this page slug (stored in entity_label prefix)
if ($showHistory) {
    $filtered = [];
    foreach ($historyItems as $h) {
        if (strpos((string) ($h['entity_label'] ?? ''), 'cms:' . $currentPage) === 0) {
            $filtered[] = $h;
        }
    }
    $historyItems = $filtered;
}

// Pending CMS drafts
$pendingDrafts = rl_cms_drafts_pending();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $pageSlug = (string) ($_POST['page_slug'] ?? 'home');
        if (!in_array($pageSlug, $allAllowed, true)) {
            throw new RuntimeException('Invalid page selection.');
        }

        $action = (string) ($_POST['action'] ?? 'publish');

        $payload = [
            'hero_title'         => $_POST['hero_title'] ?? '',
            'hero_subtitle'      => $_POST['hero_subtitle'] ?? '',
            'section_title'      => $_POST['section_title'] ?? '',
            'section_body'       => $_POST['section_body'] ?? '',
            'cta_text'           => $_POST['cta_text'] ?? '',
            'extra_note'         => $_POST['extra_note'] ?? '',
            'intro_title'        => $_POST['intro_title'] ?? '',
            'intro_lead'         => $_POST['intro_lead'] ?? '',
            'intro_step_1_title' => $_POST['intro_step_1_title'] ?? '',
            'intro_step_1_text'  => $_POST['intro_step_1_text'] ?? '',
            'intro_step_2_title' => $_POST['intro_step_2_title'] ?? '',
            'intro_step_2_text'  => $_POST['intro_step_2_text'] ?? '',
            'intro_step_3_title' => $_POST['intro_step_3_title'] ?? '',
            'intro_step_3_text'  => $_POST['intro_step_3_text'] ?? '',
            'intro_step_4_title' => $_POST['intro_step_4_title'] ?? '',
            'intro_step_4_text'  => $_POST['intro_step_4_text'] ?? '',
            'intro_button_text'  => $_POST['intro_button_text'] ?? '',
        ];

        if ($action === 'save_draft') {
            rl_cms_draft_save($pageSlug, $payload, 'draft');
            rl_audit_log('cms_save_draft', 'cms_drafts', 0, 'Saved draft for ' . $pageSlug);
            $flash = ['type' => 'success', 'message' => 'Draft saved for ' . $pageSlug . '. Submit for review or approve to publish.'];

        } elseif ($action === 'submit_for_review') {
            rl_cms_draft_save($pageSlug, $payload, 'pending_review');
            rl_audit_log('cms_submit_review', 'cms_drafts', 0, 'Submitted draft for review: ' . $pageSlug);
            $flash = ['type' => 'success', 'message' => 'Draft submitted for review.'];

        } elseif ($action === 'approve_draft') {
            $note = (string) ($_POST['reviewer_note'] ?? '');
            rl_cms_draft_approve($pageSlug, $note);
            rl_audit_log('cms_approve_draft', 'page_contents', 0, 'Approved and published draft for ' . $pageSlug);
            $flash = ['type' => 'success', 'message' => 'Draft approved and published.'];

        } elseif ($action === 'reject_draft') {
            $note = (string) ($_POST['reviewer_note'] ?? '');
            rl_cms_draft_reject($pageSlug, $note);
            rl_audit_log('cms_reject_draft', 'cms_drafts', 0, 'Rejected draft for ' . $pageSlug);
            $flash = ['type' => 'success', 'message' => 'Draft rejected.'];

        } else {
            // Publish immediately — save history snapshot first
            $existing = rl_page_contents($pageSlug);
            rl_content_history_push('cms_page', 0, 'cms:' . $pageSlug . ' - ' . date('Y-m-d H:i'), $existing);
            rl_save_page_contents($pageSlug, $payload);
            rl_audit_log('save_cms_content', 'page_contents', 0, 'Saved CMS content for ' . $pageSlug);
            $flash = ['type' => 'success', 'message' => 'CMS content published for ' . $pageSlug . '.'];
        }

        $currentPage = $pageSlug;
    } catch (Throwable $exception) {
      rl_log_error('CMS save error: ' . $exception->getMessage());
      $flash = ['type' => 'danger', 'message' => 'An error occurred while saving the CMS content. Please try again or contact support.'];
    }
}

$content = rl_page_contents($currentPage);
$currentDraft = rl_cms_draft_get($currentPage);
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<?php if ($pendingDrafts): ?>
  <section class="admin-section-card mb-4 border-warning">
    <div class="admin-section-head"><h2><i class="bi bi-hourglass-split text-warning"></i> Pending CMS Drafts (<?php echo count($pendingDrafts); ?>)</h2></div>
    <div class="table-responsive">
      <table class="table admin-table align-middle">
        <thead><tr><th>Page</th><th>Submitted By</th><th>Submitted At</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($pendingDrafts as $d): ?>
            <tr>
              <td><?php echo rl_h(ucwords(str_replace('-', ' ', (string) $d['page_slug']))); ?></td>
              <td><?php echo rl_h((string) ($d['full_name'] ?? $d['username'] ?? '—')); ?></td>
              <td><?php echo rl_h((string) ($d['submitted_at'] ?? '—')); ?></td>
              <td>
                <form method="post" class="d-flex gap-1 align-items-start flex-wrap">
                  <?php echo rl_csrf_field(); ?>
                  <input type="hidden" name="page_slug" value="<?php echo rl_h((string) $d['page_slug']); ?>">
                  <input class="form-control form-control-sm" type="text" name="reviewer_note"
                         placeholder="Reviewer note" style="max-width:180px;">
                  <button class="btn btn-sm btn-success" type="submit" name="action" value="approve_draft">Approve</button>
                  <button class="btn btn-sm btn-danger" type="submit" name="action" value="reject_draft">Reject</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Content Editor</h2>
    <p>Manage hero text, section headlines, and key copy for all pages without editing PHP files.</p>
  </div>

  <?php if ($currentDraft): ?>
    <div class="alert alert-warning">
      <i class="bi bi-pencil-square"></i>
      <strong>Draft exists</strong> for this page (status: <strong><?php echo rl_h((string) ($currentDraft['status'] ?? '')); ?></strong>).
      The live content shown below may differ from the draft.
      <a class="btn btn-sm btn-outline-warning ms-2" href="?page_slug=<?php echo urlencode($currentPage); ?>&history=1">View History</a>
    </div>
  <?php endif; ?>

  <?php if ($showHistory): ?>
    <div class="mb-3">
      <h5>History: <?php echo rl_h(ucwords(str_replace('-', ' ', $currentPage))); ?></h5>
      <a class="btn btn-sm btn-outline-secondary mb-2" href="cms.php?page_slug=<?php echo urlencode($currentPage); ?>">Hide History</a>
      <?php if (!$historyItems): ?>
        <p class="text-muted">No history recorded for this page yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table admin-table align-middle">
            <thead><tr><th>#</th><th>Snapshot</th><th>Admin</th><th>Time</th></tr></thead>
            <tbody>
              <?php foreach ($historyItems as $h): ?>
                <tr>
                  <td><?php echo (int) $h['id']; ?></td>
                  <td><?php echo rl_h((string) $h['entity_label']); ?></td>
                  <td><?php echo rl_h((string) ($h['full_name'] ?? $h['username'] ?? 'System')); ?></td>
                  <td><?php echo rl_h((string) $h['changed_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <div class="col-md-5">
      <label class="form-label">Page</label>
      <select class="form-select" name="page_slug" onchange="this.form.method='get';this.form.action='';this.form.submit();this.form.method='post';">
        <?php foreach ($pageGroups as $groupLabel => $pages): ?>
          <optgroup label="<?php echo rl_h($groupLabel); ?>">
            <?php foreach ($pages as $ps): ?>
              <option value="<?php echo rl_h($ps); ?>" <?php echo $currentPage === $ps ? 'selected' : ''; ?>><?php echo ucwords(str_replace('-', ' ', $ps)); ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex align-items-end gap-2">
      <a class="btn btn-outline-info btn-sm" href="?page_slug=<?php echo urlencode($currentPage); ?>&history=1">
        <i class="bi bi-clock-history"></i> History
      </a>
    </div>
    <div class="col-12">
      <p class="text-muted small mb-0">Editing: <strong><?php echo rl_h(ucwords(str_replace('-', ' ', $currentPage))); ?></strong></p>
    </div>
    <div class="col-12"><label class="form-label">Hero Title</label><input class="form-control" type="text" name="hero_title" placeholder="Page main heading" value="<?php echo rl_h($content['hero_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Hero Subtitle</label><textarea class="form-control" rows="2" name="hero_subtitle" placeholder="Subtitle shown below the main heading"><?php echo rl_h($content['hero_subtitle'] ?? ''); ?></textarea></div>
    <div class="col-12"><label class="form-label">Section Title</label><input class="form-control" type="text" name="section_title" placeholder="Middle section heading" value="<?php echo rl_h($content['section_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Section Body</label><textarea class="form-control" rows="4" name="section_body" placeholder="Main descriptive paragraph"><?php echo rl_h($content['section_body'] ?? ''); ?></textarea></div>
    <div class="col-md-6"><label class="form-label">CTA Text</label><input class="form-control" type="text" name="cta_text" placeholder="Call-to-action button label" value="<?php echo rl_h($content['cta_text'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Extra Note</label><input class="form-control" type="text" name="extra_note" placeholder="Optional small print / note" value="<?php echo rl_h($content['extra_note'] ?? ''); ?>"></div>

    <div class="col-12 mt-3">
      <h5 class="mb-1">Intro Popup Content (Per Page)</h5>
      <p class="text-muted small mb-0">Fill these fields to show custom page-by-page guidance on first visit.</p>
    </div>
    <div class="col-12"><label class="form-label">Intro Title</label><input class="form-control" type="text" name="intro_title" placeholder="Example: Welcome Guide" value="<?php echo rl_h($content['intro_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Intro Lead</label><textarea class="form-control" rows="2" name="intro_lead" placeholder="Short guidance message for this page"><?php echo rl_h($content['intro_lead'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 1 Title</label><input class="form-control" type="text" name="intro_step_1_title" value="<?php echo rl_h($content['intro_step_1_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 1 Text</label><textarea class="form-control" rows="2" name="intro_step_1_text"><?php echo rl_h($content['intro_step_1_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 2 Title</label><input class="form-control" type="text" name="intro_step_2_title" value="<?php echo rl_h($content['intro_step_2_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 2 Text</label><textarea class="form-control" rows="2" name="intro_step_2_text"><?php echo rl_h($content['intro_step_2_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 3 Title</label><input class="form-control" type="text" name="intro_step_3_title" value="<?php echo rl_h($content['intro_step_3_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 3 Text</label><textarea class="form-control" rows="2" name="intro_step_3_text"><?php echo rl_h($content['intro_step_3_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 4 Title</label><input class="form-control" type="text" name="intro_step_4_title" value="<?php echo rl_h($content['intro_step_4_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 4 Text</label><textarea class="form-control" rows="2" name="intro_step_4_text"><?php echo rl_h($content['intro_step_4_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Intro Button Text</label><input class="form-control" type="text" name="intro_button_text" placeholder="Example: Start Browsing" value="<?php echo rl_h($content['intro_button_text'] ?? ''); ?>"></div>

    <div class="col-12 d-flex gap-2 flex-wrap">
      <button class="btn btn-admin-primary" type="submit" name="action" value="publish">Publish Now</button>
      <button class="btn btn-outline-warning" type="submit" name="action" value="save_draft">Save as Draft</button>
      <button class="btn btn-outline-secondary" type="submit" name="action" value="submit_for_review">Submit for Review</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>

$pageGroups = [
  'Main Pages' => ['home', 'about', 'services', 'branches', 'team', 'contact', 'promises', 'reviews', 'blogs', 'blog-post', 'faq', 'privacy', 'terms', 'track'],
  'Gold & Product Pages' => ['gold', 'gold-buying', 'gold-price-today', 'old-gold', 'free-gold-testing', 'online-gold-selling', 'gold-partners', 'diamond', 'silver', 'brand-watches'],
    'Branch Pages' => ['bambalapitiya', 'bandaragama', 'colombo', 'kollupitiya', 'dehiwala', 'kohuwala', 'maharagama', 'nawala', 'negombo', 'nugegoda', 'orion-city', 'rajagiriya', 'sea-street', 'wellawatte'],
];
$allAllowed = array_merge(...array_values($pageGroups));
$currentPage = (string) ($_GET['page_slug'] ?? 'home');
if (!in_array($currentPage, $allAllowed, true)) {
    $currentPage = 'home';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $pageSlug = (string) ($_POST['page_slug'] ?? 'home');
        if (!in_array($pageSlug, $allAllowed, true)) {
            throw new RuntimeException('Invalid page selection.');
        }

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
        rl_audit_log('save_cms_content', 'page_contents', 0, 'Saved CMS content for ' . $pageSlug);
        $flash = ['type' => 'success', 'message' => 'CMS content saved for ' . $pageSlug . '.'];
        $currentPage = $pageSlug;
    } catch (Throwable $exception) {
        rl_log_error('CMS save error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$content = rl_page_contents($currentPage);
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Content Editor</h2>
    <p>Manage hero text, section headlines, and key copy for all pages without editing PHP files.</p>
  </div>

  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <div class="col-md-5">
      <label class="form-label">Page</label>
      <select class="form-select" name="page_slug" onchange="this.form.method='get';this.form.action='';this.form.submit();this.form.method='post';">
        <?php foreach ($pageGroups as $groupLabel => $pages): ?>
          <optgroup label="<?php echo rl_h($groupLabel); ?>">
            <?php foreach ($pages as $ps): ?>
              <option value="<?php echo rl_h($ps); ?>" <?php echo $currentPage === $ps ? 'selected' : ''; ?>><?php echo ucwords(str_replace('-', ' ', $ps)); ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12">
      <p class="text-muted small mb-0">Editing: <strong><?php echo rl_h(ucwords(str_replace('-', ' ', $currentPage))); ?></strong></p>
    </div>
    <div class="col-12"><label class="form-label">Hero Title</label><input class="form-control" type="text" name="hero_title" placeholder="Page main heading" value="<?php echo rl_h($content['hero_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Hero Subtitle</label><textarea class="form-control" rows="2" name="hero_subtitle" placeholder="Subtitle shown below the main heading"><?php echo rl_h($content['hero_subtitle'] ?? ''); ?></textarea></div>
    <div class="col-12"><label class="form-label">Section Title</label><input class="form-control" type="text" name="section_title" placeholder="Middle section heading" value="<?php echo rl_h($content['section_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Section Body</label><textarea class="form-control" rows="4" name="section_body" placeholder="Main descriptive paragraph"><?php echo rl_h($content['section_body'] ?? ''); ?></textarea></div>
    <div class="col-md-6"><label class="form-label">CTA Text</label><input class="form-control" type="text" name="cta_text" placeholder="Call-to-action button label" value="<?php echo rl_h($content['cta_text'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Extra Note</label><input class="form-control" type="text" name="extra_note" placeholder="Optional small print / note" value="<?php echo rl_h($content['extra_note'] ?? ''); ?>"></div>

    <div class="col-12 mt-3">
      <h5 class="mb-1">Intro Popup Content (Per Page)</h5>
      <p class="text-muted small mb-0">This popup appears one time per page for each visitor. Fill these fields to show custom page-by-page guidance.</p>
    </div>
    <div class="col-12"><label class="form-label">Intro Title</label><input class="form-control" type="text" name="intro_title" placeholder="Example: Welcome Guide" value="<?php echo rl_h($content['intro_title'] ?? ''); ?>"></div>
    <div class="col-12"><label class="form-label">Intro Lead</label><textarea class="form-control" rows="2" name="intro_lead" placeholder="Short guidance message for this page"><?php echo rl_h($content['intro_lead'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 1 Title</label><input class="form-control" type="text" name="intro_step_1_title" value="<?php echo rl_h($content['intro_step_1_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 1 Text</label><textarea class="form-control" rows="2" name="intro_step_1_text"><?php echo rl_h($content['intro_step_1_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 2 Title</label><input class="form-control" type="text" name="intro_step_2_title" value="<?php echo rl_h($content['intro_step_2_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 2 Text</label><textarea class="form-control" rows="2" name="intro_step_2_text"><?php echo rl_h($content['intro_step_2_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 3 Title</label><input class="form-control" type="text" name="intro_step_3_title" value="<?php echo rl_h($content['intro_step_3_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 3 Text</label><textarea class="form-control" rows="2" name="intro_step_3_text"><?php echo rl_h($content['intro_step_3_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Step 4 Title</label><input class="form-control" type="text" name="intro_step_4_title" value="<?php echo rl_h($content['intro_step_4_title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Step 4 Text</label><textarea class="form-control" rows="2" name="intro_step_4_text"><?php echo rl_h($content['intro_step_4_text'] ?? ''); ?></textarea></div>

    <div class="col-md-6"><label class="form-label">Intro Button Text</label><input class="form-control" type="text" name="intro_button_text" placeholder="Example: Start Browsing" value="<?php echo rl_h($content['intro_button_text'] ?? ''); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save CMS Content</button></div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
