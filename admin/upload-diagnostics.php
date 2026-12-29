<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_deals');

$pageTitle = 'Upload Diagnostics';
$pageSubtitle = 'Test upload settings and troubleshoot issues.';
$activeMenu = 'deals';

// Collect system info
$diagnostics = [
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit'),
    'file_uploads' => ini_get('file_uploads') ? 'ON' : 'OFF',
    'max_file_uploads' => ini_get('max_file_uploads'),
    'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir(),
];

// Check uploads/deals folder
$uploadsDir = __DIR__ . '/../uploads/deals';
$diagnostics['uploads_deals_exists'] = is_dir($uploadsDir) ? 'Yes' : 'No';
$diagnostics['uploads_deals_writable'] = is_writable($uploadsDir) ? 'Yes' : 'No';
$diagnostics['uploads_deals_path'] = $uploadsDir;

// List recent uploads
$recentFiles = [];
if (is_dir($uploadsDir)) {
    $files = array_reverse(array_filter(glob($uploadsDir . '/*'), 'is_file'));
    $recentFiles = array_slice($files, 0, 5);
}

// Test upload
$testResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['test_file'])) {
    try {
        if ($_FILES['test_file']['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize (' . ini_get('upload_max_filesize') . ')',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds form MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write to disk',
                UPLOAD_ERR_EXTENSION => 'Upload stopped by extension',
            ];
            throw new Exception('Upload error: ' . ($errorMessages[$_FILES['test_file']['error']] ?? 'Unknown error'));
        }

        $testFile = $uploadsDir . '/test-' . time() . '.txt';
        if (move_uploaded_file($_FILES['test_file']['tmp_name'], $testFile)) {
            $testResult = ['success' => true, 'message' => 'Test file uploaded successfully!', 'file' => $testFile];
            unlink($testFile);
        } else {
            throw new Exception('Failed to move uploaded file to destination');
        }
    } catch (Exception $e) {
        $testResult = ['success' => false, 'message' => $e->getMessage()];
    }
}

require __DIR__ . '/partials/top.php';
?>

<style>
.diag-box { background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 10px 0; border-left: 4px solid #0d6efd; }
.diag-box.ok { border-left-color: #198754; }
.diag-box.warning { border-left-color: #ffc107; }
.diag-box.error { border-left-color: #dc3545; }
.diag-label { font-weight: 600; color: #333; }
.diag-value { color: #666; font-family: monospace; }
</style>

<h2>Upload Diagnostics</h2>
<p>This page shows PHP upload configuration and allows you to test if uploads are working.</p>

<?php if ($testResult): ?>
    <div class="alert alert-<?php echo $testResult['success'] ? 'success' : 'danger'; ?>">
        <strong><?php echo $testResult['success'] ? 'Test Passed' : 'Test Failed'; ?>:</strong> <?php echo rl_h($testResult['message']); ?>
    </div>
<?php endif; ?>

<h3>PHP Configuration</h3>
<div class="diag-box <?php echo $diagnostics['file_uploads'] === 'ON' ? 'ok' : 'error'; ?>">
    <div class="diag-label">File Uploads Enabled:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['file_uploads']); ?></div>
</div>

<div class="diag-box <?php echo (str_replace('M', '', $diagnostics['upload_max_filesize']) >= 10) ? 'ok' : 'warning'; ?>">
    <div class="diag-label">Max Upload File Size:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['upload_max_filesize']); ?></div>
    <small>Recommended: 10M or higher for deal images</small>
</div>

<div class="diag-box <?php echo (str_replace('M', '', $diagnostics['post_max_size']) >= 10) ? 'ok' : 'warning'; ?>">
    <div class="diag-label">POST Max Size:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['post_max_size']); ?></div>
    <small>Should be larger than upload_max_filesize</small>
</div>

<div class="diag-box">
    <div class="diag-label">Max Files Per Request:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['max_file_uploads']); ?></div>
</div>

<div class="diag-box">
    <div class="diag-label">Memory Limit:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['memory_limit']); ?></div>
</div>

<div class="diag-box">
    <div class="diag-label">Temp Upload Directory:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['upload_tmp_dir']); ?></div>
</div>

<h3>Upload Folder Status</h3>
<div class="diag-box <?php echo $diagnostics['uploads_deals_exists'] === 'Yes' ? 'ok' : 'error'; ?>">
    <div class="diag-label">Folder Exists (uploads/deals):</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['uploads_deals_exists']); ?></div>
    <div class="diag-value" style="font-size:0.9em; color:#999;"><?php echo rl_h($diagnostics['uploads_deals_path']); ?></div>
</div>

<div class="diag-box <?php echo $diagnostics['uploads_deals_writable'] === 'Yes' ? 'ok' : 'error'; ?>">
    <div class="diag-label">Folder is Writable:</div>
    <div class="diag-value"><?php echo rl_h($diagnostics['uploads_deals_writable']); ?></div>
</div>

<?php if (!empty($recentFiles)): ?>
    <h3>Recent Uploads (Last 5)</h3>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>File Name</th>
                    <th>Size</th>
                    <th>Modified</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentFiles as $file): ?>
                    <tr>
                        <td><code><?php echo rl_h(basename($file)); ?></code></td>
                        <td><?php echo number_format(filesize($file) / 1024, 2); ?> KB</td>
                        <td><?php echo rl_h(date('Y-m-d H:i:s', filemtime($file))); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h3>Test Upload</h3>
<form method="post" enctype="multipart/form-data">
    <div class="mb-3">
        <label class="form-label">Upload a test file (any image, max 50MB):</label>
        <input class="form-control" type="file" name="test_file" accept="image/*">
        <small class="form-text text-muted">This test file will be deleted automatically after upload succeeds.</small>
    </div>
    <button class="btn btn-primary" type="submit">Test Upload</button>
</form>

<?php require __DIR__ . '/partials/bottom.php'; ?>
