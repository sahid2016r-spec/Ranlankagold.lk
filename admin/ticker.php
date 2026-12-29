<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_cms');

$pageTitle = 'Sold Ticker Manager';
$pageSubtitle = 'Manage the scrolling sold-item updates shown across all pages.';
$activeMenu = 'ticker';
$flash = ['type' => '', 'message' => ''];

rl_seed_sold_ticker_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'save_item');

        if ($action === 'delete_item') {
            $itemId = (int) ($_POST['item_id'] ?? 0);
            rl_delete_sold_ticker_item($itemId);
            rl_audit_log('delete_ticker_item', 'sold_ticker_item', $itemId, 'Deleted sold ticker item');
            $flash = ['type' => 'success', 'message' => 'Ticker item deleted.'];
        } else {
            $itemId = (int) ($_POST['item_id'] ?? 0);
            $imagePath = trim((string) ($_POST['existing_image_path'] ?? ''));
            $uploadedImage = rl_handle_upload('item_image', 'ticker', 'ticker');
            if ($uploadedImage) {
                $imagePath = $uploadedImage;
            }

            $savedId = rl_save_sold_ticker_item([
                'id' => $itemId ?: null,
                'item_name' => $_POST['item_name'] ?? '',
                'status_text' => $_POST['status_text'] ?? '',
                'image_path' => $imagePath,
                'is_active' => $_POST['is_active'] ?? '',
                'sort_order' => $_POST['sort_order'] ?? 0,
            ]);

            rl_audit_log('save_ticker_item', 'sold_ticker_item', $savedId, 'Saved sold ticker item');
            $flash = ['type' => 'success', 'message' => 'Ticker item saved successfully.'];
        }
        } catch (Throwable $exception) {
                rl_log_error('Ticker save error: ' . $exception->getMessage());
                $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
        }
}

$items = rl_sold_ticker_items(false);
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
    <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
    <div class="admin-section-head">
        <h2>Live Sold Ticker Items</h2>
        <p>These cards appear in the auto-scrolling strip below the navbar on every page.</p>
    </div>

    <div class="admin-stack">
        <?php foreach ($items as $item): ?>
            <form method="post" enctype="multipart/form-data" class="admin-edit-card">
                <?php echo rl_csrf_field(); ?>
                <input type="hidden" name="action" value="save_item">
                <input type="hidden" name="item_id" value="<?php echo (int) ($item['id'] ?? 0); ?>">
                <input type="hidden" name="existing_image_path" value="<?php echo rl_h((string) ($item['image_path'] ?? '')); ?>">

                <div class="admin-card-head">
                    <h3><?php echo rl_h((string) ($item['item_name'] ?? 'Ticker Item')); ?></h3>
                    <button class="btn btn-outline-danger btn-sm" type="submit" name="action" value="delete_item" onclick="return confirm('Delete this ticker item?');">Delete</button>
                </div>

                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Item Name</label>
                        <input class="form-control" type="text" name="item_name" value="<?php echo rl_h((string) ($item['item_name'] ?? '')); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status Message</label>
                        <input class="form-control" type="text" name="status_text" value="<?php echo rl_h((string) ($item['status_text'] ?? '')); ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Sort</label>
                        <input class="form-control" type="number" name="sort_order" value="<?php echo (int) ($item['sort_order'] ?? 0); ?>">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" <?php echo !empty($item['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label">On</label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Image (upload new)</label>
                        <input class="form-control" type="file" name="item_image" accept=".jpg,.jpeg,.png,.webp,.gif">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Image Path (optional)</label>
                        <input class="form-control" type="text" name="existing_image_path" value="<?php echo rl_h((string) ($item['image_path'] ?? '')); ?>" placeholder="assets/images/...">
                    </div>

                    <?php if (!empty($item['image_path'])): ?>
                        <div class="col-12">
                            <img class="admin-preview-image" src="../<?php echo rl_h((string) $item['image_path']); ?>" alt="Ticker item image preview">
                        </div>
                    <?php endif; ?>

                    <div class="col-12">
                        <button class="btn btn-admin-primary" type="submit">Save Item</button>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data" class="admin-edit-card">
            <?php echo rl_csrf_field(); ?>
            <input type="hidden" name="action" value="save_item">

            <div class="admin-card-head"><h3>Add New Ticker Item</h3></div>

            <div class="row g-3">
                <div class="col-md-5"><input class="form-control" type="text" name="item_name" placeholder="Item name" required></div>
                <div class="col-md-4"><input class="form-control" type="text" name="status_text" placeholder="Status text (e.g. SOLD OUT)" required></div>
                <div class="col-md-2"><input class="form-control" type="number" name="sort_order" placeholder="Sort"></div>
                <div class="col-md-1 d-flex align-items-center"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label">On</label></div></div>
                <div class="col-md-6"><input class="form-control" type="file" name="item_image" accept=".jpg,.jpeg,.png,.webp,.gif"></div>
                <div class="col-md-6"><input class="form-control" type="text" name="existing_image_path" placeholder="Or use path: assets/images/... "></div>
                <div class="col-12"><button class="btn btn-admin-primary" type="submit">Add Item</button></div>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
