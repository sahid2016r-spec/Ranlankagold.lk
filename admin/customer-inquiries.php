<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$pageTitle = 'Tracked Requests';
$pageSubtitle = 'Update customer inquiry statuses and notes for the public tracking page.';
$activeMenu = 'inquiries';
$flash = ['type' => '', 'message' => ''];
$status = (string) ($_GET['status'] ?? 'all');
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $inquiryId = (int) ($_POST['inquiry_id'] ?? 0);
        rl_update_customer_inquiry($inquiryId, (string) ($_POST['status_label'] ?? 'received'), (string) ($_POST['admin_note'] ?? ''));
        rl_audit_log('customer_inquiry_updated', 'customer_inquiry', $inquiryId, 'Updated tracked request status');
        $flash = ['type' => 'success', 'message' => 'Tracked request updated.'];
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$data = rl_customer_inquiries_page($search, $status, $page, 20);
$items = $data['items'];
$totalPages = max(1, (int) ceil(((int) $data['total']) / max(1, (int) $data['perPage'])));
require __DIR__ . '/partials/top.php';
?>
<?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>
<section class="admin-section-card">
  <div class="admin-section-head"><h2>Customer Inquiry Tracking</h2><p>Manage the statuses customers see on the track request page.</p></div>
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3"><select class="form-select" name="status"><option value="all">All statuses</option><?php foreach (['received','in_review','awaiting_customer','valuation_ready','completed','closed'] as $option): ?><option value="<?php echo $option; ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_',' ',$option)); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-7"><input class="form-control" type="text" name="q" value="<?php echo rl_h($search); ?>" placeholder="Search code, name, phone, email, branch"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-admin-primary" type="submit">Filter</button></div>
  </form>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead><tr><th>Code</th><th>Customer</th><th>Service</th><th>Status</th><th>Admin Note</th><th>Save</th></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="6">No tracked requests found.</td></tr>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><strong><?php echo rl_h((string) $item['inquiry_code']); ?></strong><br><small><?php echo rl_h((string) $item['created_at']); ?></small></td>
            <td><?php echo rl_h((string) $item['full_name']); ?><br><small><?php echo rl_h((string) $item['phone']); ?> / <?php echo rl_h((string) $item['email']); ?></small></td>
            <td><?php echo rl_h((string) $item['service_type']); ?><br><small><?php echo rl_h((string) $item['branch_name']); ?></small></td>
            <td colspan="3">
              <form method="post" class="row g-2">
                <?php echo rl_csrf_field(); ?>
                <input type="hidden" name="inquiry_id" value="<?php echo (int) $item['id']; ?>">
                <div class="col-md-3"><select class="form-select form-select-sm" name="status_label"><?php foreach (['received','in_review','awaiting_customer','valuation_ready','completed','closed'] as $option): ?><option value="<?php echo $option; ?>" <?php echo (string) $item['status_label'] === $option ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_',' ',$option)); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-7"><input class="form-control form-control-sm" type="text" name="admin_note" value="<?php echo rl_h((string) ($item['admin_note'] ?? '')); ?>" placeholder="Customer-visible note"></div>
                <div class="col-md-2 d-grid"><button class="btn btn-sm btn-outline-primary" type="submit">Save</button></div>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Tracked request pagination"><ul class="pagination mb-0"><?php for ($i = 1; $i <= $totalPages; $i++): ?><li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?status=<?php echo urlencode($status); ?>&q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</section>
<?php require __DIR__ . '/partials/bottom.php'; ?>
