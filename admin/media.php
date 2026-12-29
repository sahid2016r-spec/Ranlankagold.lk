<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_deals');

$pageTitle = 'Media Library';
$pageSubtitle = 'Browse and delete uploaded image files.';
$activeMenu = 'media';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'upload_media') {
            $uploaded = rl_handle_upload('media_file');
            if (!$uploaded) {
                throw new RuntimeException('No file selected or upload failed.');
            }
            rl_audit_log('upload_media', 'media', 0, 'Uploaded ' . $uploaded);
            $flash = ['type' => 'success', 'message' => 'File uploaded: ' . basename($uploaded)];

        } elseif ($action === 'delete_media') {
            $relativePath = (string) ($_POST['relative_path'] ?? '');
            rl_delete_uploaded_file($relativePath);
            rl_audit_log('delete_media', 'media', 0, 'Deleted ' . $relativePath);
            $flash = ['type' => 'success', 'message' => 'File deleted.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Media action error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$mediaFiles = rl_list_media_files();
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Upload New Image</h2>
    <p>JPG, PNG, WEBP, and GIF files. Uploaded files are available for use in deal cards.</p>
  </div>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="upload_media">
    <div class="col-md-8">
      <input class="form-control" type="file" name="media_file" accept="image/*" required>
    </div>
    <div class="col-md-4">
      <button class="btn btn-admin-primary w-100" type="submit">Upload Image</button>
    </div>
  </form>
</section>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Uploaded Images (<?php echo count($mediaFiles); ?>)</h2>
    <p>Click a path to copy it for use in deal image fields.</p>
  </div>

  <?php if (!$mediaFiles): ?>
    <p class="text-muted">No images uploaded yet.</p>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($mediaFiles as $file): ?>
        <div class="col-md-3 col-sm-4 col-6">
          <div class="card h-100 shadow-sm">
            <img src="../<?php echo rl_h($file['relative_path']); ?>" class="card-img-top" style="object-fit:cover;height:150px;" alt="<?php echo rl_h($file['file_name']); ?>" loading="lazy">
            <div class="card-body p-2">
              <p class="small mb-1 text-truncate" title="<?php echo rl_h($file['file_name']); ?>"><?php echo rl_h($file['file_name']); ?></p>
              <p class="small text-muted mb-1"><?php echo number_format((int) $file['file_size'] / 1024, 1); ?> KB</p>
              <code class="small d-block text-truncate mb-2" style="cursor:pointer;font-size:0.7rem;" onclick="navigator.clipboard.writeText(this.textContent)" title="Click to copy path"><?php echo rl_h($file['relative_path']); ?></code>
              <form method="post" class="d-grid">
                <?php echo rl_csrf_field(); ?>
                <input type="hidden" name="action" value="delete_media">
                <input type="hidden" name="relative_path" value="<?php echo rl_h($file['relative_path']); ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this image file? This cannot be undone.');">Delete</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
