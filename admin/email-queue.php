<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$pageTitle = 'Email Queue';
$pageSubtitle = 'Monitor outbound notification emails and retry failed deliveries.';
$activeMenu = 'email_queue';
$flash = ['type' => '', 'message' => ''];

$statusFilter = (string) ($_GET['status'] ?? 'all');
if (!in_array($statusFilter, ['all', 'sent', 'failed', 'pending'], true)) {
    $statusFilter = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'retry') {
            $notifId = (int) ($_POST['notification_id'] ?? 0);
            $success = rl_email_queue_retry($notifId);
            if ($success) {
                rl_audit_log('email_queue_retry', 'admin_notifications', $notifId, 'Retried failed email notification');
                $flash = ['type' => 'success', 'message' => 'Email resent successfully.'];
            } else {
                $flash = ['type' => 'danger', 'message' => 'Retry failed — check SMTP settings.'];
            }
        } elseif ($action === 'retry_all_failed') {
            $failed = rl_email_queue_list('failed', 100);
            $ok = 0;
            foreach ($failed as $item) {
                if (rl_email_queue_retry((int) $item['id'])) {
                    $ok++;
                }
            }
            $flash = ['type' => 'success', 'message' => 'Retried ' . $ok . ' failed email(s).'];
        }
    } catch (Throwable $exception) {
      rl_log_error('Email queue action error: ' . $exception->getMessage());
      $flash = ['type' => 'danger', 'message' => 'An error occurred while processing the email queue. Please try again or contact support.'];
    }
}

$stats = rl_email_queue_stats();
$items = rl_email_queue_list($statusFilter, 100);

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="alert alert-info mb-0 text-center">
      <div class="fs-3 fw-bold"><?php echo (int) ($stats['total'] ?? 0); ?></div>
      Total Emails
    </div>
  </div>
  <div class="col-md-3">
    <div class="alert alert-success mb-0 text-center">
      <div class="fs-3 fw-bold"><?php echo (int) ($stats['sent'] ?? 0); ?></div>
      Sent
    </div>
  </div>
  <div class="col-md-3">
    <div class="alert alert-danger mb-0 text-center">
      <div class="fs-3 fw-bold"><?php echo (int) ($stats['failed'] ?? 0); ?></div>
      Failed
    </div>
  </div>
  <div class="col-md-3">
    <div class="alert alert-warning mb-0 text-center">
      <div class="fs-3 fw-bold"><?php echo (int) ($stats['pending'] ?? 0); ?></div>
      Pending / Queued
    </div>
  </div>
</div>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Email Queue</h2>
  </div>

  <div class="d-flex gap-2 mb-3 flex-wrap align-items-center">
    <div>Filter:</div>
    <?php foreach (['all' => 'All', 'sent' => 'Sent', 'failed' => 'Failed', 'pending' => 'Pending'] as $val => $label): ?>
      <a class="btn btn-sm <?php echo $statusFilter === $val ? 'btn-admin-primary' : 'btn-outline-secondary'; ?>"
         href="?status=<?php echo urlencode($val); ?>">
        <?php echo $label; ?>
      </a>
    <?php endforeach; ?>

    <?php if ((int) ($stats['failed'] ?? 0) > 0): ?>
      <form method="post" class="ms-auto">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="action" value="retry_all_failed">
        <button class="btn btn-sm btn-danger" type="submit"
                onclick="return confirm('Retry all <?php echo (int) $stats['failed']; ?> failed emails?');">
          <i class="bi bi-arrow-repeat"></i> Retry All Failed
        </button>
      </form>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr><th>Time</th><th>To</th><th>Subject</th><th>Status</th><th>Attempts</th><th>Error</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php if (!$items): ?>
          <tr><td colspan="7">No email records match the current filter.</td></tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
            <?php
              $st = (string) ($item['status'] ?? 'pending');
              $rowClass = $st === 'failed' ? 'table-danger' : ($st === 'pending' ? 'table-warning' : '');
              $badgeClass = $st === 'sent' ? 'bg-success' : ($st === 'failed' ? 'bg-danger' : 'bg-warning text-dark');
            ?>
            <tr class="<?php echo $rowClass; ?>">
              <td><?php echo rl_h((string) ($item['created_at'] ?? '')); ?></td>
              <td><?php echo rl_h((string) ($item['recipient_email'] ?? '—')); ?></td>
              <td><?php echo rl_h(substr((string) ($item['subject'] ?? ''), 0, 60)); ?></td>
              <td><span class="badge <?php echo $badgeClass; ?>"><?php echo rl_h(ucfirst($st)); ?></span></td>
              <td><?php echo (int) ($item['attempts'] ?? 0); ?></td>
              <td class="small text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?php echo rl_h(substr((string) ($item['error_message'] ?? ''), 0, 100)); ?>
              </td>
              <td>
                <?php if ($st === 'failed' || $st === 'pending'): ?>
                  <form method="post">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="retry">
                    <input type="hidden" name="notification_id" value="<?php echo (int) $item['id']; ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">
                      <i class="bi bi-arrow-repeat"></i> Retry
                    </button>
                  </form>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
