<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$pageTitle = 'Contact Messages';
$pageSubtitle = 'Review, add internal admin notes, and archive contact submissions.';
$activeMenu = 'messages';
$flash = ['type' => '', 'message' => ''];

$status = (string) ($_GET['status'] ?? 'inbox');
if (!in_array($status, ['inbox', 'reviewed', 'archived'], true)) {
    $status = 'inbox';
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$admins = rl_admin_users();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'mark_reviewed');
        $messageId = (int) ($_POST['message_id'] ?? 0);

    if ($action === 'bulk') {
      $bulkIds = (array) ($_POST['bulk_ids'] ?? []);
      $bulkAction = (string) ($_POST['bulk_action'] ?? 'archive');
      $count = rl_contact_message_bulk_action($bulkIds, $bulkAction);
      rl_audit_log('message_bulk_' . $bulkAction, 'contact_message', 0, 'Bulk action affected ' . $count . ' rows');
      $flash = ['type' => 'success', 'message' => 'Bulk action completed for ' . $count . ' messages.'];
    } elseif ($action === 'mark_reviewed') {
            rl_mark_contact_message_reviewed($messageId);
            rl_audit_log('message_reviewed', 'contact_message', $messageId, 'Marked contact message reviewed');
            $flash = ['type' => 'success', 'message' => 'Message marked as reviewed.'];
        } elseif ($action === 'archive') {
            rl_archive_contact_message($messageId);
            rl_audit_log('message_archived', 'contact_message', $messageId, 'Archived contact message');
            $flash = ['type' => 'success', 'message' => 'Message archived.'];
        } elseif ($action === 'unarchive') {
            rl_unarchive_contact_message($messageId);
            rl_audit_log('message_unarchived', 'contact_message', $messageId, 'Unarchived contact message');
            $flash = ['type' => 'success', 'message' => 'Message restored to inbox.'];
        } elseif ($action === 'save_reply') {
          $replyText = (string) ($_POST['admin_reply'] ?? '');
          rl_add_contact_reply_note($messageId, $replyText);
            rl_audit_log('message_reply_saved', 'contact_message', $messageId, 'Saved admin reply note');
            $flash = ['type' => 'success', 'message' => 'Admin note saved.'];
        } elseif ($action === 'save_workflow') {
          $assigned = isset($_POST['assigned_to_admin_id']) && $_POST['assigned_to_admin_id'] !== ''
            ? (int) $_POST['assigned_to_admin_id']
            : null;
          rl_update_contact_message_workflow(
            $messageId,
            (string) ($_POST['priority_level'] ?? 'normal'),
            (string) ($_POST['workflow_stage'] ?? 'new'),
            $assigned
          );
          rl_audit_log('message_workflow_updated', 'contact_message', $messageId, 'Updated message workflow attributes');
          $flash = ['type' => 'success', 'message' => 'Workflow details updated.'];
        } elseif ($action === 'delete') {
            rl_delete_contact_message($messageId);
            rl_audit_log('message_deleted', 'contact_message', $messageId, 'Deleted contact message');
            $flash = ['type' => 'success', 'message' => 'Message deleted.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Messages action error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$statusMap = ['inbox' => 'pending', 'reviewed' => 'reviewed', 'archived' => 'archived'];
try {
    $messagesData = rl_contact_messages_page($search, $statusMap[$status] ?? 'pending', $page, $perPage);
    $messages = $messagesData['items'];
    $totalRows = (int) $messagesData['total'];
} catch (Throwable $exception) {
    rl_log_error('Messages listing error: ' . $exception->getMessage());
    $flash = ['type' => 'danger', 'message' => 'Please run the latest database SQL migration, then refresh this page.'];
    $messages = [];
    $totalRows = 0;
}
$totalPages = max(1, (int) ceil($totalRows / $perPage));

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
  $csv = rl_export_messages_csv($messages);
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename="messages-' . date('Ymd-His') . '.csv"');
  echo $csv;
  exit;
}

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Contact Form Messages</h2>
    <p>Filter by inbox status, search by keyword, and manage each inquiry.</p>
  </div>

  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
      <select name="status" class="form-select">
        <option value="inbox" <?php echo $status === 'inbox' ? 'selected' : ''; ?>>Inbox (not reviewed)</option>
        <option value="reviewed" <?php echo $status === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
        <option value="archived" <?php echo $status === 'archived' ? 'selected' : ''; ?>>Archived</option>
      </select>
    </div>
    <div class="col-md-7">
      <input class="form-control" type="text" name="q" value="<?php echo rl_h($search); ?>" placeholder="Search name, email, phone, subject or message">
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-admin-primary" type="submit">Filter</button>
    </div>
    <div class="col-md-2 d-grid">
      <a class="btn btn-outline-dark" href="?status=<?php echo urlencode($status); ?>&q=<?php echo urlencode($search); ?>&export=csv">Export CSV</a>
    </div>
  </form>

  <form method="post" class="mb-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="bulk">
    <div class="row g-2">
      <div class="col-md-4">
        <select class="form-select" name="bulk_action">
          <option value="review">Mark Reviewed</option>
          <option value="archive">Archive</option>
          <option value="unarchive">Unarchive</option>
          <option value="delete">Delete</option>
        </select>
      </div>
      <div class="col-md-8">
        <button class="btn btn-outline-primary" type="submit">Run Bulk Action on Selected Rows</button>
      </div>
    </div>

  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr><th>Select</th><th>Name</th><th>Contact</th><th>Subject / SLA</th><th>Message</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$messages): ?>
          <tr><td colspan="6">No messages found for this filter.</td></tr>
        <?php else: ?>
          <?php foreach ($messages as $message): ?>
            <?php
              $slaStatus = rl_contact_message_sla_status($message);
              $slaBadge  = ['ok' => 'bg-success', 'at_risk' => 'bg-warning text-dark', 'breached' => 'bg-danger', 'resolved' => 'bg-secondary'];
              $slaLabel  = ['ok' => 'On Time', 'at_risk' => 'At Risk', 'breached' => 'SLA Breached', 'resolved' => 'Resolved'];
            ?>
            <tr class="<?php echo $slaStatus === 'breached' ? 'table-danger' : ($slaStatus === 'at_risk' ? 'table-warning' : ''); ?>">
              <td><input class="form-check-input" type="checkbox" name="bulk_ids[]" value="<?php echo (int) $message['id']; ?>"></td>
              <td>
                <strong><?php echo rl_h($message['full_name']); ?></strong><br>
                <small><?php echo rl_h($message['created_at']); ?></small>
              </td>
              <td><?php echo rl_h($message['phone']); ?><br><?php echo rl_h($message['email']); ?></td>
              <td>
                <?php echo rl_h($message['subject']); ?><br>
                <small class="text-muted">Priority: <?php echo rl_h((string) ($message['priority_level'] ?? 'normal')); ?> | Stage: <?php echo rl_h((string) ($message['workflow_stage'] ?? 'new')); ?></small><br>
                <span class="badge <?php echo $slaBadge[$slaStatus] ?? 'bg-secondary'; ?> mt-1">
                  <?php echo $slaLabel[$slaStatus] ?? $slaStatus; ?>
                </span>
              </td>
              <td class="admin-message-cell">
                <?php
                  // Show uploaded image if present
                  if (!empty($message['image_path'])) {
                    $imgSrc = $message['image_path'];
                    if (strpos($imgSrc, 'http://') !== 0 && strpos($imgSrc, 'https://') !== 0 && strpos($imgSrc, '/') !== 0) {
                      $imgSrc = '/' . ltrim($imgSrc, '/');
                    }
                    echo '<div><img src="' . rl_h($imgSrc) . '" alt="Customer Upload" class="admin-msg-thumb" style="max-width:180px;max-height:180px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.08);margin:6px 0;cursor:pointer;"></div>';
                  }
                  $msg = trim($message['message']);
                  $imgPattern = '/((?:https?:\/\/|\/)?[^\s]+\.(?:jpg|jpeg|png|webp|gif))/i';
                  $hasImage = preg_match_all($imgPattern, $msg, $matches);
                  $msgText = preg_replace($imgPattern, '', $msg);
                  if (trim($msgText) !== '') {
                    echo nl2br(rl_h($msgText));
                  }
                  if ($hasImage) {
                    foreach ($matches[1] as $imgPath) {
                      $isAbsolute = (strpos($imgPath, 'http://') === 0 || strpos($imgPath, 'https://') === 0);
                      $isRoot = (strpos($imgPath, '/') === 0);
                      $src = $imgPath;
                      if (!$isAbsolute && !$isRoot) {
                        $src = '/' . ltrim($imgPath, '/');
                      }
                      echo '<div><img src="' . rl_h($src) . '" alt="Customer Upload" class="admin-msg-thumb" style="max-width:180px;max-height:180px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.08);margin:6px 0;cursor:pointer;"></div>';
                    }
                  }
                ?>
                <?php if (!empty($message['admin_reply_note'])): ?>
                  <div class="mt-2"><strong>Admin note (internal only):</strong> <?php echo nl2br(rl_h($message['admin_reply_note'])); ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-grid gap-2">
                  <?php if (empty($message['is_reviewed'])): ?>
                    <form method="post">
                      <?php echo rl_csrf_field(); ?>
                      <input type="hidden" name="action" value="mark_reviewed">
                      <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                      <button class="btn btn-sm btn-outline-primary" type="submit">Mark Reviewed</button>
                    </form>
                  <?php endif; ?>

                  <?php if (empty($message['is_archived'])): ?>
                    <form method="post">
                      <?php echo rl_csrf_field(); ?>
                      <input type="hidden" name="action" value="archive">
                      <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                      <button class="btn btn-sm btn-outline-secondary" type="submit">Archive</button>
                    </form>
                  <?php else: ?>
                    <form method="post">
                      <?php echo rl_csrf_field(); ?>
                      <input type="hidden" name="action" value="unarchive">
                      <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                      <button class="btn btn-sm btn-outline-success" type="submit">Unarchive</button>
                    </form>
                  <?php endif; ?>

                  <form method="post">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="save_reply">
                    <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                    <textarea class="form-control form-control-sm" name="admin_reply" rows="2" placeholder="Admin internal note (not shown to customer)"><?php echo rl_h((string) ($message['admin_reply_note'] ?? '')); ?></textarea>
                    <button class="btn btn-sm btn-outline-dark mt-1" type="submit">Save Admin Note</button>
                  </form>

                  <form method="post">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="save_workflow">
                    <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                    <div class="row g-1">
                      <div class="col-12">
                        <select class="form-select form-select-sm" name="priority_level">
                          <?php foreach (['low', 'normal', 'high', 'urgent'] as $priority): ?>
                            <option value="<?php echo $priority; ?>" <?php echo ($message['priority_level'] ?? 'normal') === $priority ? 'selected' : ''; ?>>Priority: <?php echo ucfirst($priority); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="col-12">
                        <select class="form-select form-select-sm" name="workflow_stage">
                          <?php foreach (['new', 'in_progress', 'waiting', 'resolved'] as $stage): ?>
                            <option value="<?php echo $stage; ?>" <?php echo ($message['workflow_stage'] ?? 'new') === $stage ? 'selected' : ''; ?>>Stage: <?php echo ucwords(str_replace('_', ' ', $stage)); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="col-12">
                        <select class="form-select form-select-sm" name="assigned_to_admin_id">
                          <option value="">Unassigned</option>
                          <?php foreach ($admins as $adminRow): ?>
                            <option value="<?php echo (int) $adminRow['id']; ?>" <?php echo (int) ($message['assigned_to_admin_id'] ?? 0) === (int) $adminRow['id'] ? 'selected' : ''; ?>><?php echo rl_h($adminRow['username']); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <button class="btn btn-sm btn-outline-info mt-1" type="submit">Save Workflow</button>
                  </form>

                  <form method="post" onsubmit="return confirm('Delete this message permanently?');">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  </form>

  <?php if ($totalPages > 1): ?>
    <nav class="mt-3" aria-label="Message pagination">
      <ul class="pagination mb-0">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
            <a class="page-link" href="?status=<?php echo urlencode($status); ?>&q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
          </li>
        <?php endfor; ?>
      </ul>
    </nav>
  <?php endif; ?>
</section>


<!-- Image preview modal for admin messages -->
<style>
.admin-msg-modal-bg {
  display:none; position:fixed; z-index:9999; left:0; top:0; width:100vw; height:100vh; background:rgba(0,0,0,0.7); align-items:center; justify-content:center;
}
.admin-msg-modal-bg.active { display:flex; }
.admin-msg-modal-img { max-width:90vw; max-height:90vh; border-radius:16px; box-shadow:0 8px 32px rgba(0,0,0,0.25); background:#fff; padding:8px; }
.admin-msg-modal-bg:after { content:"✕"; position:absolute; top:24px; right:40px; color:#fff; font-size:2.5rem; font-weight:bold; cursor:pointer; }
</style>
<div class="admin-msg-modal-bg" id="adminMsgModal" onclick="this.classList.remove('active');">
  <img class="admin-msg-modal-img" id="adminMsgModalImg" src="" alt="Preview">
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.admin-msg-thumb').forEach(function(img) {
    img.addEventListener('click', function(e) {
      e.stopPropagation();
      var modal = document.getElementById('adminMsgModal');
      var modalImg = document.getElementById('adminMsgModalImg');
      modalImg.src = this.src;
      modal.classList.add('active');
    });
  });
  document.getElementById('adminMsgModal').addEventListener('click', function() {
    this.classList.remove('active');
    document.getElementById('adminMsgModalImg').src = '';
  });
});
</script>

<!-- Image preview modal for admin messages -->
<style>
.admin-msg-modal-bg {
  display:none; position:fixed; z-index:9999; left:0; top:0; width:100vw; height:100vh; background:rgba(0,0,0,0.7); align-items:center; justify-content:center;
}
.admin-msg-modal-bg.active { display:flex; }
.admin-msg-modal-img { max-width:90vw; max-height:90vh; border-radius:16px; box-shadow:0 8px 32px rgba(0,0,0,0.25); background:#fff; padding:8px; }
.admin-msg-modal-bg:after { content:"✕"; position:absolute; top:24px; right:40px; color:#fff; font-size:2.5rem; font-weight:bold; cursor:pointer; }
</style>
<div class="admin-msg-modal-bg" id="adminMsgModal" onclick="this.classList.remove('active');">
  <img class="admin-msg-modal-img" id="adminMsgModalImg" src="" alt="Preview">
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.admin-msg-thumb').forEach(function(img) {
    img.addEventListener('click', function(e) {
      e.stopPropagation();
      var modal = document.getElementById('adminMsgModal');
      var modalImg = document.getElementById('adminMsgModalImg');
      modalImg.src = this.src;
      modal.classList.add('active');
    });
  });
  document.getElementById('adminMsgModal').addEventListener('click', function() {
    this.classList.remove('active');
    document.getElementById('adminMsgModalImg').src = '';
  });
});
</script>
<?php require __DIR__ . '/partials/bottom.php'; ?>
