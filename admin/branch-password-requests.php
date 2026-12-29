<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_users');
if (!rl_admin_is_head_office()) { http_response_code(403); exit('Head Office access only.'); }

$db = rl_db();
rl_ensure_branch_password_reset_requests_table();
rl_ensure_admin_user_password_updated_at_column();
$flash = ['type' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        rl_review_branch_password_reset_request((int) ($_POST['request_id'] ?? 0), (string) ($_POST['decision'] ?? ''));
        $flash = ['type' => 'success', 'message' => 'Password reset request updated.'];
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}
$requests = $db->query('SELECT r.*, u.username, u.full_name, u.email, u.branch_slug, u.password_updated_at
    FROM branch_password_reset_requests r JOIN admin_users u ON u.id = r.admin_user_id
    ORDER BY FIELD(r.status, "pending", "approved", "denied"), r.created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
$pageTitle = 'Branch Password Requests';
$pageSubtitle = 'Approve or reject Branch user password reset requests.';
$activeMenu = 'branch-password-requests';
include __DIR__ . '/partials/top.php';
?>
<section class="admin-section-card">
  <div class="admin-section-head"><div><h2>Branch Password Reset Requests</h2><p>Only Head Office users can approve these requests.</p></div></div>
  <?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>User</th><th>Branch</th><th>Password status</th><th>Requested</th><th>Status</th><th>Access</th></tr></thead><tbody>
  <?php if (!$requests): ?><tr><td colspan="6" class="text-muted">No password requests.</td></tr><?php endif; ?>
  <?php foreach ($requests as $request): ?><tr><td><strong><?php echo rl_h($request['full_name']); ?></strong><br><small><?php echo rl_h($request['username']); ?> · <?php echo rl_h($request['email']); ?></small></td><td><?php echo rl_h(rl_branch_label($request['branch_slug'])); ?></td><td><?php echo !empty($request['password_updated_at']) ? 'Changed ' . rl_h($request['password_updated_at']) : 'Not recorded'; ?></td><td><?php echo rl_h($request['created_at']); ?></td><td><span class="badge text-bg-<?php echo $request['status'] === 'pending' ? 'warning' : ($request['status'] === 'approved' ? 'success' : 'secondary'); ?>"><?php echo rl_h(ucfirst($request['status'])); ?></span></td><td><?php if ($request['status'] === 'pending'): ?><form method="post" class="d-inline"><?php echo rl_csrf_field(); ?><input type="hidden" name="request_id" value="<?php echo (int) $request['id']; ?>"><button class="btn btn-sm btn-success" name="decision" value="approved">Yes / Approve</button> <button class="btn btn-sm btn-outline-danger" name="decision" value="denied">No / Reject</button></form><?php else: ?><span class="text-muted">Reviewed</span><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php include __DIR__ . '/partials/bottom.php'; ?>
