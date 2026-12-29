<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$pageTitle = 'Branch Feedback';
$pageSubtitle = 'Moderate branch-level feedback submissions from customers.';
$activeMenu = 'branch-feedback';
$flash = ['type' => '', 'message' => ''];
$state = (string) ($_GET['state'] ?? 'all');
$branch = trim((string) ($_GET['branch'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $feedbackId = (int) ($_POST['feedback_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? 'review');
        if ($action === 'delete') {
            rl_delete_branch_feedback($feedbackId);
            rl_audit_log('branch_feedback_deleted', 'branch_feedback', $feedbackId, 'Deleted branch feedback');
            $flash = ['type' => 'success', 'message' => 'Feedback deleted.'];
        } else {
            rl_set_branch_feedback_reviewed($feedbackId, $action === 'review' ? 1 : 0);
            rl_audit_log('branch_feedback_reviewed', 'branch_feedback', $feedbackId, 'Updated branch feedback review state');
            $flash = ['type' => 'success', 'message' => 'Feedback state updated.'];
        }
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$data = rl_branch_feedback_page($branch, $state, $page, 20);
$items = $data['items'];
$totalPages = max(1, (int) ceil(((int) $data['total']) / max(1, (int) $data['perPage'])));
require __DIR__ . '/partials/top.php';
?>
<?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>
<section class="admin-section-card">
  <div class="admin-section-head"><h2>Branch Feedback Moderation</h2><p>Review customer feedback submitted on branch pages.</p></div>
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-4"><input class="form-control" type="text" name="branch" value="<?php echo rl_h($branch); ?>" placeholder="Branch slug filter"></div>
    <div class="col-md-4"><select class="form-select" name="state"><option value="all">All</option><option value="pending" <?php echo $state === 'pending' ? 'selected' : ''; ?>>Pending</option><option value="reviewed" <?php echo $state === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option></select></div>
    <div class="col-md-4 d-grid"><button class="btn btn-admin-primary" type="submit">Filter</button></div>
  </form>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead><tr><th>Branch</th><th>Customer</th><th>Rating</th><th>Feedback</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="5">No branch feedback found.</td></tr>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><strong><?php echo rl_h((string) $item['branch_name']); ?></strong><br><small><?php echo rl_h((string) $item['branch_slug']); ?></small></td>
            <td><?php echo rl_h((string) $item['customer_name']); ?><br><small><?php echo rl_h((string) $item['customer_phone']); ?></small></td>
            <td><?php echo rl_h(rl_rating_stars((int) $item['rating'])); ?></td>
            <td><?php echo nl2br(rl_h((string) $item['feedback_text'])); ?></td>
            <td>
              <div class="d-grid gap-2">
                <form method="post"><?php echo rl_csrf_field(); ?><input type="hidden" name="feedback_id" value="<?php echo (int) $item['id']; ?>"><input type="hidden" name="action" value="<?php echo !empty($item['is_reviewed']) ? 'unreview' : 'review'; ?>"><button class="btn btn-sm btn-outline-primary" type="submit"><?php echo !empty($item['is_reviewed']) ? 'Mark Pending' : 'Mark Reviewed'; ?></button></form>
                <form method="post" onsubmit="return confirm('Delete this feedback?');"><?php echo rl_csrf_field(); ?><input type="hidden" name="feedback_id" value="<?php echo (int) $item['id']; ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Branch feedback pagination"><ul class="pagination mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?state=<?php echo urlencode($state); ?>&branch=<?php echo urlencode($branch); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</section>
<?php require __DIR__ . '/partials/bottom.php'; ?>
