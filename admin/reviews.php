<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_reviews');

$pageTitle = 'Manual Reviews';
$pageSubtitle = 'Manage which customer reviews appear on the home page.';
$activeMenu = 'reviews';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'save_review');

        if ($action === 'delete_review') {
            $reviewId = (int) ($_POST['review_id'] ?? 0);
            rl_delete_review($reviewId);
            rl_audit_log('delete_review', 'review', $reviewId, 'Deleted review');
            $flash = ['type' => 'success', 'message' => 'Review deleted.'];
        } elseif ($action === 'bulk_reviews') {
            $selectedIds = array_map('intval', (array) ($_POST['selected_ids'] ?? []));
            $selectedIds = array_filter($selectedIds, static function (int $id): bool { return $id > 0; });
            $bulkOp = (string) ($_POST['bulk_op'] ?? '');
            if (!$selectedIds) {
                throw new RuntimeException('No reviews selected.');
            }
            $count = 0;
            foreach ($selectedIds as $rid) {
                if ($bulkOp === 'show') {
                    rl_set_review_visibility($rid, 1);
                    $count++;
                } elseif ($bulkOp === 'hide') {
                    rl_set_review_visibility($rid, 0);
                    $count++;
                } elseif ($bulkOp === 'delete') {
                    rl_delete_review($rid);
                    $count++;
                }
            }
            rl_audit_log('bulk_reviews', 'review', 0, "Bulk {$bulkOp} on {$count} reviews");
            $flash = ['type' => 'success', 'message' => ucfirst($bulkOp) . " applied to {$count} review(s)."];
        } else {
            $reviewId = (int) ($_POST['review_id'] ?? 0);
            rl_save_review([
                'id' => $_POST['review_id'] ?? null,
                'reviewer_name' => $_POST['reviewer_name'] ?? '',
                'review_title' => $_POST['review_title'] ?? '',
                'review_text' => $_POST['review_text'] ?? '',
                'rating' => $_POST['rating'] ?? 5,
                'is_visible' => $_POST['is_visible'] ?? '',
                'sort_order' => $_POST['sort_order'] ?? 0,
            ]);
            rl_audit_log('save_review', 'review', $reviewId, 'Saved review details');
            $flash = ['type' => 'success', 'message' => 'Review saved successfully.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Review save error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$reviews = rl_reviews();
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Reviews</h2>
    <p>Edit and manually control review visibility and order.</p>
  </div>

  <!-- Bulk Actions Toolbar -->
  <form method="post" id="bulkReviewForm" class="mb-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="bulk_reviews">
    <div class="d-flex gap-2 align-items-center flex-wrap">
      <select class="form-select form-select-sm w-auto" name="bulk_op">
        <option value="">— Bulk Action —</option>
        <option value="show">Show Selected</option>
        <option value="hide">Hide Selected</option>
        <option value="delete">Delete Selected</option>
      </select>
      <button class="btn btn-sm btn-outline-secondary" type="submit" onclick="return confirm('Apply bulk action to selected reviews?');">Apply</button>
      <button type="button" class="btn btn-sm btn-link" onclick="document.querySelectorAll('.review-check').forEach(c => c.checked = true);">Select All</button>
      <button type="button" class="btn btn-sm btn-link" onclick="document.querySelectorAll('.review-check').forEach(c => c.checked = false);">Deselect All</button>
    </div>

    <div class="admin-stack mt-3">
      <?php foreach ($reviews as $review): ?>
        <div class="admin-edit-card">
          <div class="d-flex align-items-center gap-2 mb-2">
            <input class="form-check-input review-check" type="checkbox" name="selected_ids[]" value="<?php echo (int) ($review['id'] ?? 0); ?>">
            <strong><?php echo rl_h($review['reviewer_name'] ?? 'Review'); ?></strong>
            <span class="badge <?php echo !empty($review['is_visible']) ? 'bg-success' : 'bg-secondary'; ?>"><?php echo !empty($review['is_visible']) ? 'Visible' : 'Hidden'; ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </form>

  <div class="admin-stack">
    <?php foreach ($reviews as $review): ?>
      <form method="post" class="admin-edit-card">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="action" value="save_review">
        <input type="hidden" name="review_id" value="<?php echo rl_h((string) ($review['id'] ?? '')); ?>">
        <div class="admin-card-head">
          <h3><?php echo rl_h($review['reviewer_name'] ?? 'Review'); ?></h3>
          <button class="btn btn-outline-danger btn-sm" type="submit" name="action" value="delete_review" onclick="return confirm('Delete this review?');">Delete</button>
        </div>
        <div class="row g-3">
          <div class="col-md-4"><input class="form-control" type="text" name="reviewer_name" placeholder="Reviewer name" value="<?php echo rl_h($review['reviewer_name'] ?? ''); ?>"></div>
          <div class="col-md-4"><input class="form-control" type="text" name="review_title" placeholder="Title or stars" value="<?php echo rl_h($review['review_title'] ?? ''); ?>"></div>
          <div class="col-md-2"><input class="form-control" type="number" name="rating" min="1" max="5" value="<?php echo rl_h((string) ($review['rating'] ?? 5)); ?>"></div>
          <div class="col-md-2"><input class="form-control" type="number" name="sort_order" placeholder="Sort" value="<?php echo rl_h((string) ($review['sort_order'] ?? 0)); ?>"></div>
          <div class="col-12"><textarea class="form-control" rows="3" name="review_text"><?php echo rl_h($review['review_text'] ?? ''); ?></textarea></div>
          <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_visible" value="1" <?php echo !empty($review['is_visible']) ? 'checked' : ''; ?>><label class="form-check-label">Visible on website</label></div></div>
          <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Review</button></div>
        </div>
      </form>
    <?php endforeach; ?>

    <form method="post" class="admin-edit-card">
      <?php echo rl_csrf_field(); ?>
      <input type="hidden" name="action" value="save_review">
      <div class="admin-card-head"><h3>Add New Review</h3></div>
      <div class="row g-3">
        <div class="col-md-4"><input class="form-control" type="text" name="reviewer_name" placeholder="Reviewer name"></div>
        <div class="col-md-4"><input class="form-control" type="text" name="review_title" placeholder="Title or stars"></div>
        <div class="col-md-2"><input class="form-control" type="number" name="rating" min="1" max="5" value="5"></div>
        <div class="col-md-2"><input class="form-control" type="number" name="sort_order" placeholder="Sort order"></div>
        <div class="col-12"><textarea class="form-control" rows="3" name="review_text" placeholder="Review text"></textarea></div>
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_visible" value="1" checked><label class="form-check-label">Visible on website</label></div></div>
        <div class="col-12"><button class="btn btn-admin-primary" type="submit">Add Review</button></div>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
