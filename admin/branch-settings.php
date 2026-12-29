<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_branch_settings');

$isHeadOffice = rl_admin_is_head_office();
$branchSlug = $isHeadOffice ? trim((string) ($_GET['branch'] ?? $_POST['branch_slug'] ?? 'head-office')) : rl_admin_branch_slug();
$branchNames = ['head-office' => 'Head Office'];
foreach (rl_branch_directory() as $slug => $branch) {
    if ($slug === 'bambalapitiya-branch') continue;
    $branchNames[$slug] = (string) ($branch['area'] ?? $branch['name'] ?? $slug);
}
if (!isset($branchNames[$branchSlug])) $branchSlug = 'head-office';
$flash = ['type' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        rl_save_branch_contact_settings($branchSlug, [
            'address' => $_POST['address'] ?? '',
            'phone_primary' => $_POST['phone_primary'] ?? '',
            'phone_secondary' => $_POST['phone_secondary'] ?? '',
            'whatsapp_number' => $_POST['whatsapp_number'] ?? '',
            'email' => $_POST['email'] ?? '',
            'office_hours' => $_POST['office_hours'] ?? '',
        ]);
        $flash = ['type' => 'success', 'message' => 'Branch contact settings saved successfully.'];
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}
$branchSettings = rl_branch_contact_settings($branchSlug);
$pageTitle = 'Branch Settings';
$pageSubtitle = $isHeadOffice ? 'Manage address and phone details for each branch.' : 'Manage the address and phone details shown on this branch\'s documents.';
$activeMenu = 'branch-settings';
include __DIR__ . '/partials/top.php';
?>
<section class="admin-section-card">
  <div class="admin-section-head"><div><h2>Branch Contact Settings</h2><p><?php echo rl_h($pageSubtitle); ?></p></div></div>
  <?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>
  <?php if ($isHeadOffice): ?><form method="get" class="row g-2 mb-4"><div class="col-md-6"><label class="form-label">Select branch</label><select class="form-select" name="branch" onchange="this.form.submit()"><?php foreach ($branchNames as $slug => $name): ?><option value="<?php echo rl_h($slug); ?>" <?php echo $branchSlug === $slug ? 'selected' : ''; ?>><?php echo rl_h($name); ?></option><?php endforeach; ?></select></div></form><?php endif; ?>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?><input type="hidden" name="branch_slug" value="<?php echo rl_h($branchSlug); ?>">
    <div class="col-12"><label class="form-label">Branch Address</label><textarea class="form-control" name="address" rows="3" required><?php echo rl_h($branchSettings['address']); ?></textarea></div>
    <div class="col-md-4"><label class="form-label">Primary Phone</label><input class="form-control" name="phone_primary" value="<?php echo rl_h($branchSettings['phone_primary']); ?>" required></div>
    <div class="col-md-4"><label class="form-label">Secondary Phone</label><input class="form-control" name="phone_secondary" value="<?php echo rl_h($branchSettings['phone_secondary']); ?>"></div>
    <div class="col-md-4"><label class="form-label">WhatsApp Number</label><input class="form-control" name="whatsapp_number" value="<?php echo rl_h($branchSettings['whatsapp_number']); ?>"></div>
    <div class="col-md-6"><label class="form-label">Branch Email</label><input class="form-control" type="email" name="email" value="<?php echo rl_h($branchSettings['email']); ?>"></div>
    <div class="col-md-6"><label class="form-label">Opening Hours</label><input class="form-control" name="office_hours" value="<?php echo rl_h($branchSettings['office_hours']); ?>"></div>
    <div class="col-12"><button class="btn btn-admin-primary" type="submit">Save Branch Settings</button></div>
  </form>
</section>
<?php include __DIR__ . '/partials/bottom.php'; ?>
