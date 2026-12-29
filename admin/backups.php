<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_backups');

$pageTitle = 'Backups';
$pageSubtitle = 'Create, download, and restore database snapshots.';
$activeMenu = 'backups';
$flash = ['type' => '', 'message' => ''];

// Handle backup file download
if (!empty($_GET['download'])) {
  $safeName = basename((string) $_GET['download']);
  if (!preg_match('/^backup-[\d\-]+\.sql$/', $safeName)) {
    rl_log_error('Backup download error: Invalid filename requested: ' . $safeName);
    http_response_code(400);
    echo '<div class="alert alert-danger">Invalid backup file requested.</div>';
    exit;
  }
  $path = rl_backup_directory() . DIRECTORY_SEPARATOR . $safeName;
  if (!is_file($path)) {
    rl_log_error('Backup download error: File not found: ' . $safeName);
    http_response_code(404);
    echo '<div class="alert alert-danger">Backup file not found. It may have been deleted or moved.</div>';
    exit;
  }
  rl_audit_log('download_backup', 'system_backups', 0, 'Downloaded backup: ' . $safeName);
  header('Content-Type: application/octet-stream');
  header('Content-Disposition: attachment; filename="' . $safeName . '"');
  header('Content-Length: ' . filesize($path));
  readfile($path);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'create_backup');

        if ($action === 'create_backup') {
            $fileName = rl_create_backup();
            // Prune: keep only most recent N backups on disk
            $retainCount = max(5, (int) rl_setting('backup_retain_count', '10'));
            $allBackups = rl_list_backups();
            $count = 0;
            foreach ($allBackups as $backup) {
                $count++;
                if ($count > $retainCount) {
                    $oldPath = rl_backup_directory() . DIRECTORY_SEPARATOR . basename((string) $backup['file_name']);
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            }
            rl_audit_log('create_backup', 'system_backups', 0, 'Created backup file ' . $fileName);
            $flash = ['type' => 'success', 'message' => 'Backup created: ' . $fileName];

        } elseif ($action === 'restore_backup') {
            $fileName = (string) ($_POST['file_name'] ?? '');
            rl_restore_backup($fileName);
            rl_audit_log('restore_backup', 'system_backups', 0, 'Restored backup file ' . $fileName);
            $flash = ['type' => 'success', 'message' => 'Backup restored: ' . $fileName];

        } elseif ($action === 'save_backup_settings') {
            $retainCount = max(3, min(50, (int) ($_POST['backup_retain_count'] ?? 10)));
            rl_save_settings(['backup_retain_count' => (string) $retainCount]);
            $flash = ['type' => 'success', 'message' => 'Backup retention setting saved.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Backup action error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$backups = rl_list_backups();
$retainCount = max(3, (int) rl_setting('backup_retain_count', '10'));
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <!-- Create Backup -->
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head">
        <h2>Create New Backup</h2>
        <p>Generate a SQL snapshot of all key business tables.</p>
      </div>
      <form method="post">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="action" value="create_backup">
        <button class="btn btn-admin-primary" type="submit">
          <i class="bi bi-cloud-arrow-up"></i> Create Backup Now
        </button>
        <p class="text-muted small mt-2 mb-0">Old backups are automatically pruned once the retention limit is reached.</p>
      </form>
    </section>
  </div>

  <!-- Retention Settings -->
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head">
        <h2>Retention Policy</h2>
        <p>Keep the most recent N backups on disk; older ones are deleted automatically on next backup.</p>
      </div>
      <form method="post" class="row g-2 align-items-end">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="action" value="save_backup_settings">
        <div class="col-md-7">
          <label class="form-label">Keep last <strong><?php echo (int) $retainCount; ?></strong> backups</label>
          <input class="form-control" type="number" name="backup_retain_count" min="3" max="50"
                 value="<?php echo (int) $retainCount; ?>">
        </div>
        <div class="col-md-5">
          <button class="btn btn-admin-primary w-100" type="submit">Save</button>
        </div>
      </form>
      <div class="alert alert-info mt-3 mb-0 small">
        <i class="bi bi-info-circle"></i>
        For automated scheduled backups, set up a server cron job:<br>
        <code>0 2 * * * php <?php echo rl_h(dirname(__DIR__)); ?>/admin/cli-backup.php</code>
      </div>
    </section>
  </div>
</div>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Available Backups (<?php echo count($backups); ?>)</h2>
  </div>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr><th>File</th><th>Size</th><th>Created</th><th>By</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$backups): ?>
          <tr><td colspan="5">No backups created yet.</td></tr>
        <?php else: ?>
          <?php foreach ($backups as $idx => $backup): ?>
            <tr class="<?php echo $idx >= $retainCount ? 'table-warning' : ''; ?>">
              <td>
                <?php echo rl_h((string) $backup['file_name']); ?>
                <?php if ($idx >= $retainCount): ?>
                  <span class="badge bg-warning text-dark ms-1" title="Will be deleted on next backup">Over limit</span>
                <?php endif; ?>
              </td>
              <td><?php echo number_format((int) $backup['file_size']); ?> bytes</td>
              <td><?php echo rl_h((string) $backup['created_at']); ?></td>
              <td><?php echo rl_h((string) ($backup['username'] ?? 'system')); ?></td>
              <td class="d-flex gap-1 flex-wrap">
                <a href="backups.php?download=<?php echo urlencode((string) $backup['file_name']); ?>"
                   class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-download"></i> Download
                </a>
                <form method="post" onsubmit="return confirm('Restore this backup now? This overwrites current content tables.');">
                  <?php echo rl_csrf_field(); ?>
                  <input type="hidden" name="action" value="restore_backup">
                  <input type="hidden" name="file_name" value="<?php echo rl_h((string) $backup['file_name']); ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">
                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>