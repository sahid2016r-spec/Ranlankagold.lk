<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_messages');
if (!rl_admin_is_head_office()) {
    http_response_code(403);
    exit('Head Office access only.');
}

$db = rl_db();
$branchRows = [];
$branchNames = ['head-office' => 'Head Office'];
foreach (rl_branch_directory() as $slug => $branch) {
    if ($slug === 'bambalapitiya-branch') continue;
    $branchNames[$slug] = (string) ($branch['area'] ?? $branch['name'] ?? $slug);
}
$ensureBranchRow = static function (string $slug) use (&$branchRows, $branchNames): void {
    if (!isset($branchRows[$slug])) {
        $branchRows[$slug] = [
            'name' => $branchNames[$slug] ?? ucwords(str_replace('-', ' ', $slug)),
            'invoices' => 0,
            'bills' => 0,
        ];
    }
};
try {
    $invoiceCounts = $db->query('SELECT COALESCE(branch_slug, "head-office") AS branch_slug, COUNT(*) AS total FROM invoices GROUP BY COALESCE(branch_slug, "head-office")')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($invoiceCounts as $row) {
        $slug = (string) $row['branch_slug'];
        $ensureBranchRow($slug);
        $branchRows[$slug]['invoices'] = (int) $row['total'];
    }
    $billCounts = $db->query('SELECT COALESCE(branch_slug, "head-office") AS branch_slug, COUNT(*) AS total FROM bills GROUP BY COALESCE(branch_slug, "head-office")')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($billCounts as $row) {
        $slug = (string) $row['branch_slug'];
        $ensureBranchRow($slug);
        $branchRows[$slug]['bills'] = (int) $row['total'];
    }
} catch (Throwable $exception) {
    $pageError = 'Branch totals are unavailable until the invoice and bill tables are initialized.';
}

$pageTitle = 'Branch Data';
$pageSubtitle = 'Separate Head Office and branch invoice and bill totals.';
$activeMenu = 'branch-data';
include __DIR__ . '/partials/top.php';
?>
<section class="admin-section-card">
  <div class="admin-section-head"><div><h2>Branch Data</h2><p>Head Office can review each branch separately. Branch users cannot open this page.</p></div></div>
  <?php if (!empty($pageError)): ?><div class="alert alert-warning"><?php echo rl_h($pageError); ?></div><?php endif; ?>
  <?php if (!$branchRows && empty($pageError)): ?><div class="alert alert-info">No branches have created invoices or bills yet.</div><?php endif; ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Branch</th><th class="text-end">Invoices</th><th class="text-end">Bills</th><th class="text-end">Open</th></tr></thead>
      <tbody>
      <?php foreach ($branchRows as $slug => $row): ?>
        <tr><td><strong><?php echo rl_h($row['name']); ?></strong><br><small class="text-muted"><?php echo rl_h($slug); ?></small></td><td class="text-end"><?php echo (int) $row['invoices']; ?></td><td class="text-end"><?php echo (int) $row['bills']; ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="invoice-list.php?branch=<?php echo rawurlencode($slug); ?>">Invoice List</a> <a class="btn btn-sm btn-outline-secondary" href="bills.php?branch=<?php echo rawurlencode($slug); ?>">Bill History</a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php include __DIR__ . '/partials/bottom.php'; ?>
