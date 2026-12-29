<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_deals');

$pageTitle = 'Hot Deals';
$pageSubtitle = 'Upload images and manage deal popup content.';
$activeMenu = 'deals';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'save_deal');

    if ($action === 'delete_deal') {
            $dealId = (int) ($_POST['deal_id'] ?? 0);
            rl_delete_deal($dealId);
            rl_audit_log('delete_deal', 'deal', $dealId, 'Deleted hot deal');
            $flash = ['type' => 'success', 'message' => 'Deal deleted.'];
    } elseif ($action === 'duplicate_deal') {
      $dealsMap = rl_all_deals();
      $sourceId = (int) ($_POST['deal_id'] ?? 0);
      $sourceDeal = null;
      foreach ($dealsMap as $dealRow) {
        if ((int) ($dealRow['id'] ?? 0) === $sourceId) {
          $sourceDeal = $dealRow;
          break;
        }
      }
      if (!$sourceDeal) {
        throw new RuntimeException('Original deal not found for duplication.');
      }

      rl_save_deal([
        'title' => (string) ($sourceDeal['title'] ?? '') . ' (Copy)',
        'short_description' => $sourceDeal['short_description'] ?? '',
        'image_path' => $sourceDeal['image_path'] ?? '',
        'point_one' => $sourceDeal['point_one'] ?? '',
        'point_two' => $sourceDeal['point_two'] ?? '',
        'point_three' => $sourceDeal['point_three'] ?? '',
        'whatsapp_message' => $sourceDeal['whatsapp_message'] ?? '',
        'end_at' => $sourceDeal['end_at'] ?? null,
        'publish_at' => $sourceDeal['publish_at'] ?? null,
        'unpublish_at' => $sourceDeal['unpublish_at'] ?? null,
        'is_active' => $sourceDeal['is_active'] ?? 1,
        'sort_order' => ((int) ($sourceDeal['sort_order'] ?? 0)) + 1,
      ]);
      rl_audit_log('duplicate_deal', 'deal', $sourceId, 'Duplicated hot deal');
      $flash = ['type' => 'success', 'message' => 'Deal duplicated successfully.'];
        } else {
            $dealId = (int) ($_POST['deal_id'] ?? 0);
            $imagePath = trim((string) ($_POST['existing_image_path'] ?? ''));
            $uploadedImage = rl_handle_upload('deal_image');
            if ($uploadedImage) {
                $imagePath = $uploadedImage;
            }

            rl_save_deal([
                'id' => $_POST['deal_id'] ?? null,
                'title' => $_POST['title'] ?? '',
                'short_description' => $_POST['short_description'] ?? '',
                'image_path' => $imagePath,
                'point_one' => $_POST['point_one'] ?? '',
                'point_two' => $_POST['point_two'] ?? '',
                'point_three' => $_POST['point_three'] ?? '',
                'whatsapp_message' => $_POST['whatsapp_message'] ?? '',
                'end_at' => !empty($_POST['end_at']) ? date('Y-m-d H:i:s', strtotime((string) $_POST['end_at'])) : null,
                'publish_at' => !empty($_POST['publish_at']) ? date('Y-m-d H:i:s', strtotime((string) $_POST['publish_at'])) : null,
                'unpublish_at' => !empty($_POST['unpublish_at']) ? date('Y-m-d H:i:s', strtotime((string) $_POST['unpublish_at'])) : null,
                'is_active' => $_POST['is_active'] ?? '',
                'sort_order' => $_POST['sort_order'] ?? 0,
            ]);

            rl_audit_log('save_deal', 'deal', $dealId, 'Saved deal details');
            $flash = ['type' => 'success', 'message' => 'Deal saved successfully.'];
        }
    } catch (Throwable $exception) {
      rl_log_error('Deal save error: ' . $exception->getMessage());
      $flash = ['type' => 'danger', 'message' => 'Error: ' . $exception->getMessage()];
    }
}

$deals = rl_all_deals();
$activeDealsCount = 0;
foreach ($deals as $dealRow) {
  if (!empty($dealRow['is_active'])) {
    $activeDealsCount += 1;
  }
}
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<?php if ($activeDealsCount === 0): ?>
  <div class="alert alert-warning">No active deals right now. The homepage popup is hidden until at least one deal is active.</div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Hot Deals</h2>
    <p>Each deal has its own image, message, end date, and order.</p>
  </div>

  <div class="admin-stack">
    <?php foreach ($deals as $deal): ?>
      <form method="post" enctype="multipart/form-data" class="admin-edit-card">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="action" value="save_deal">
        <input type="hidden" name="deal_id" value="<?php echo rl_h((string) ($deal['id'] ?? '')); ?>">
        <input type="hidden" name="existing_image_path" value="<?php echo rl_h($deal['image_path'] ?? ''); ?>">
        <div class="admin-card-head">
          <h3><?php echo rl_h($deal['title'] ?? 'New Deal'); ?></h3>
          <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" type="submit" name="action" value="duplicate_deal">Duplicate</button>
            <button class="btn btn-outline-danger btn-sm" type="submit" name="action" value="delete_deal" onclick="return confirm('Delete this deal?');">Delete</button>
          </div>
        </div>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Title</label><input class="form-control" type="text" name="title" value="<?php echo rl_h($deal['title'] ?? ''); ?>" required>
            <div class="form-text">Enter a short, attention-grabbing title for the deal popup.</div>
          </div>
          <div class="col-md-3"><label class="form-label">Sort Order</label><input class="form-control" type="number" name="sort_order" value="<?php echo rl_h((string) ($deal['sort_order'] ?? 0)); ?>">
            <div class="form-text">Lower numbers show first. Use to control deal order in the popup.</div>
          </div>
          <div class="col-md-3 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" <?php echo !empty($deal['is_active']) ? 'checked' : ''; ?>><label class="form-check-label">Active</label></div>
            <div class="form-text">Enable to show this deal on the homepage popup.</div>
          </div>
          <div class="col-12"><label class="form-label">Short Description</label><textarea class="form-control" rows="2" name="short_description"><?php echo rl_h($deal['short_description'] ?? ''); ?></textarea>
            <div class="form-text">Brief summary shown under the deal title. 1-2 sentences recommended.</div>
          </div>
          <div class="col-md-4"><label class="form-label">Point One</label><input class="form-control" type="text" name="point_one" value="<?php echo rl_h($deal['point_one'] ?? ''); ?>">
            <div class="form-text">Highlight a key benefit or feature (e.g., "Lowest price guaranteed").</div>
          </div>
          <div class="col-md-4"><label class="form-label">Point Two</label><input class="form-control" type="text" name="point_two" value="<?php echo rl_h($deal['point_two'] ?? ''); ?>">
            <div class="form-text">Add another benefit or selling point.</div>
          </div>
          <div class="col-md-4"><label class="form-label">Point Three</label><input class="form-control" type="text" name="point_three" value="<?php echo rl_h($deal['point_three'] ?? ''); ?>">
            <div class="form-text">Optional: Add a third highlight or leave blank.</div>
          </div>
          <div class="col-md-6"><label class="form-label">WhatsApp Message</label><textarea class="form-control" rows="3" name="whatsapp_message"><?php echo rl_h($deal['whatsapp_message'] ?? ''); ?></textarea>
            <div class="form-text">Message sent to WhatsApp when user clicks "Connect on WhatsApp". Personalize for each deal.</div>
          </div>
          <div class="col-md-3"><label class="form-label">End At</label><input class="form-control" type="datetime-local" name="end_at" value="<?php echo !empty($deal['end_at']) ? rl_h(date('Y-m-d\\TH:i', strtotime((string) $deal['end_at']))) : ''; ?>">
            <div class="form-text">Date/time when this deal expires and is hidden from popup.</div>
          </div>
          <div class="col-md-3"><label class="form-label">Publish At</label><input class="form-control" type="datetime-local" name="publish_at" value="<?php echo !empty($deal['publish_at']) ? rl_h(date('Y-m-d\\TH:i', strtotime((string) $deal['publish_at']))) : ''; ?>">
            <div class="form-text">Optional: Schedule when this deal should become visible.</div>
          </div>
          <div class="col-md-3"><label class="form-label">Unpublish At</label><input class="form-control" type="datetime-local" name="unpublish_at" value="<?php echo !empty($deal['unpublish_at']) ? rl_h(date('Y-m-d\\TH:i', strtotime((string) $deal['unpublish_at']))) : ''; ?>">
            <div class="form-text">Optional: Date/time to automatically hide this deal.</div>
          </div>
          <div class="col-md-3"><label class="form-label">Deal Image</label><input class="form-control" type="file" name="deal_image" accept=".jpg,.jpeg,.png,.webp,.gif">
            <div class="form-text">Upload a clear, attractive image (JPG, PNG, WEBP, GIF). Recommended: 1200x720px.</div>
          </div>
          <?php if (!empty($deal['image_path'])): ?><div class="col-12"><img class="admin-preview-image" src="../<?php echo rl_h($deal['image_path']); ?>" alt="Deal image preview"></div><?php endif; ?>
          <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Deal</button></div>
        </div>
      </form>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="admin-edit-card">
      <?php echo rl_csrf_field(); ?>
      <input type="hidden" name="action" value="save_deal">
      <div class="admin-card-head"><h3>Add New Deal</h3></div>
      <div class="row g-3">
        <div class="col-md-6"><input class="form-control" type="text" name="title" placeholder="Title" required></div>
        <div class="col-md-3"><input class="form-control" type="number" name="sort_order" placeholder="Sort order"></div>
        <div class="col-md-3 d-flex align-items-center"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label">Active</label></div></div>
        <div class="col-12"><textarea class="form-control" rows="2" name="short_description" placeholder="Short description"></textarea></div>
        <div class="col-md-4"><input class="form-control" type="text" name="point_one" placeholder="Point one"></div>
        <div class="col-md-4"><input class="form-control" type="text" name="point_two" placeholder="Point two"></div>
        <div class="col-md-4"><input class="form-control" type="text" name="point_three" placeholder="Point three"></div>
        <div class="col-md-6"><textarea class="form-control" rows="3" name="whatsapp_message" placeholder="WhatsApp message"></textarea></div>
        <div class="col-md-3"><input class="form-control" type="datetime-local" name="end_at"></div>
        <div class="col-md-3"><input class="form-control" type="file" name="deal_image" accept=".jpg,.jpeg,.png,.webp,.gif"></div>
        <div class="col-12"><button class="btn btn-admin-primary" type="submit">Add Deal</button></div>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
