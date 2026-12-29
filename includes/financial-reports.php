<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$isHeadOffice = rl_admin_is_head_office();
$today = (new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$defaultFrom = (new DateTime('first day of this month', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$dateFrom = trim((string) ($_GET['date_from'] ?? $defaultFrom));
$dateTo = trim((string) ($_GET['date_to'] ?? $today));
$documentType = trim((string) ($_GET['document_type'] ?? 'all'));
$paymentFilter = trim((string) ($_GET['payment'] ?? 'all'));
$categoryFilter = trim((string) ($_GET['category'] ?? 'all'));
$subcategoryFilter = trim((string) ($_GET['subcategory'] ?? 'all'));
$branchFilter = $isHeadOffice ? trim((string) ($_GET['branch'] ?? 'all')) : rl_admin_branch_slug();

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';
if (!in_array($documentType, ['all', 'invoice', 'bill'], true)) $documentType = 'all';

$db = rl_db();
$rows = [];
$queryError = '';
$normalisePayment = static function (string $value): string {
    $value = strtolower(trim($value));
    if (in_array($value, ['cash', 'cash payment'], true)) return 'Cash';
    if (in_array($value, ['card', 'credit card', 'card - paid'], true)) return 'Card';
    if (in_array($value, ['bank_transfer', 'bank transfer', 'bank transfer - paid'], true)) return 'Bank Transfer';
    if (in_array($value, ['cash_bank_transfer', 'half cash / half bank transfer'], true)) return 'Cash / Bank Transfer';
    if ($value === 'exchange') return 'Exchange';
    if ($value === 'credit') return 'Credit';
    return $value !== '' ? ucwords(str_replace('_', ' ', $value)) : 'Other';
};
$addRow = static function (array $row) use (&$rows, $normalisePayment, $branchFilter, $isHeadOffice, $dateFrom, $dateTo, $documentType, $paymentFilter, $categoryFilter, $subcategoryFilter): void {
    $date = (string) ($row['date'] ?? '');
    if ($dateFrom !== '' && $date < $dateFrom) return;
    if ($dateTo !== '' && $date > $dateTo) return;
    if ($branchFilter !== 'all' && (string) ($row['branch_slug'] ?? 'head-office') !== $branchFilter) return;
    if ($documentType !== 'all' && (string) ($row['category_key'] ?? '') !== $documentType) return;
    $payment = $normalisePayment((string) ($row['payment_raw'] ?? ''));
    if ($paymentFilter !== 'all' && $payment !== $paymentFilter) return;
    $category = (string) ($row['category'] ?? 'Other');
    $subcategory = trim((string) ($row['subcategory'] ?? '')) ?: 'Uncategorized';
    if ($categoryFilter !== 'all' && $category !== $categoryFilter) return;
    if ($subcategoryFilter !== 'all' && $subcategory !== $subcategoryFilter) return;
    $total = (float) ($row['total'] ?? 0);
    $paid = ($row['paid_amount'] === null || $row['paid_amount'] === '') ? $total : (float) $row['paid_amount'];
    $rows[] = array_merge($row, [
        'payment' => $payment,
        'category' => $category,
        'subcategory' => $subcategory,
        'paid' => $paid,
        'branch_name' => rl_branch_label((string) ($row['branch_slug'] ?? 'head-office')),
    ]);
};

if ($db) {
    try {
        if ($documentType !== 'bill') {
            $sql = 'SELECT id, invoice_number AS document_number, invoice_date AS date, branch_slug, total, paid_amount, payment_type AS payment_raw, item_description, item_rows_json FROM invoices';
            $params = [];
            $where = [];
            if ($dateFrom !== '') { $where[] = 'invoice_date >= :invoice_from'; $params['invoice_from'] = $dateFrom; }
            if ($dateTo !== '') { $where[] = 'invoice_date <= :invoice_to'; $params['invoice_to'] = $dateTo; }
            if (!$isHeadOffice) { $where[] = 'COALESCE(branch_slug, "head-office") = :invoice_branch'; $params['invoice_branch'] = rl_admin_branch_slug(); }
            elseif ($branchFilter !== 'all') { $where[] = 'COALESCE(branch_slug, "head-office") = :invoice_branch'; $params['invoice_branch'] = $branchFilter; }
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY invoice_date DESC, id DESC';
            $statement = $db->prepare($sql); $statement->execute($params);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $invoice) {
                $items = json_decode((string) ($invoice['item_rows_json'] ?? ''), true);
                $names = [];
                if (is_array($items)) foreach ($items as $item) if (is_array($item) && trim((string) ($item['name'] ?? '')) !== '') $names[] = trim((string) $item['name']);
                $addRow([
                    'category_key' => 'invoice', 'category' => 'Invoice',
                    'subcategory' => $names ? implode(', ', array_unique($names)) : ((string) ($invoice['item_description'] ?? '') ?: 'Invoice Items'),
                    'document_number' => $invoice['document_number'], 'date' => $invoice['date'], 'branch_slug' => $invoice['branch_slug'] ?: 'head-office',
                    'total' => $invoice['total'], 'paid_amount' => $invoice['paid_amount'], 'payment_raw' => $invoice['payment_raw'],
                ]);
            }
        }
        if ($documentType !== 'invoice') {
            $sql = 'SELECT b.id, b.bill_number AS document_number, b.bill_date AS date, b.branch_slug, b.total, b.paid_amount, b.payment_method AS payment_raw, GROUP_CONCAT(DISTINCT bi.item_name ORDER BY bi.id SEPARATOR ", ") AS subcategory FROM bills b LEFT JOIN bill_items bi ON bi.bill_id = b.id';
            $params = [];
            $where = [];
            if ($dateFrom !== '') { $where[] = 'b.bill_date >= :bill_from'; $params['bill_from'] = $dateFrom; }
            if ($dateTo !== '') { $where[] = 'b.bill_date <= :bill_to'; $params['bill_to'] = $dateTo; }
            if (!$isHeadOffice) { $where[] = 'COALESCE(b.branch_slug, "head-office") = :bill_branch'; $params['bill_branch'] = rl_admin_branch_slug(); }
            elseif ($branchFilter !== 'all') { $where[] = 'COALESCE(b.branch_slug, "head-office") = :bill_branch'; $params['bill_branch'] = $branchFilter; }
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' GROUP BY b.id ORDER BY b.bill_date DESC, b.id DESC';
            $statement = $db->prepare($sql); $statement->execute($params);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $bill) {
                $addRow([
                    'category_key' => 'bill', 'category' => 'Bill', 'subcategory' => $bill['subcategory'] ?: 'Bill Items',
                    'document_number' => $bill['document_number'], 'date' => $bill['date'], 'branch_slug' => $bill['branch_slug'] ?: 'head-office',
                    'total' => $bill['total'], 'paid_amount' => $bill['paid_amount'], 'payment_raw' => $bill['payment_raw'],
                ]);
            }
        }
    } catch (Throwable $exception) {
        $queryError = 'Some report data could not be loaded: ' . $exception->getMessage();
    }
}

$categories = ['Invoice', 'Bill'];
$subcategories = [];
$payments = ['Cash', 'Card', 'Bank Transfer', 'Cash / Bank Transfer', 'Exchange', 'Credit', 'Other'];
foreach ($rows as $row) $subcategories[(string) $row['subcategory']] = true;
$summary = ['Cash' => 0, 'Card' => 0, 'Bank Transfer' => 0, 'Exchange' => 0, 'Cash / Bank Transfer' => 0, 'Credit' => 0, 'Other' => 0];
$categoryTotals = ['Invoice' => ['count' => 0, 'total' => 0, 'paid' => 0], 'Bill' => ['count' => 0, 'total' => 0, 'paid' => 0]];
foreach ($rows as $row) {
    $amount = (float) $row['paid'];
    if ($row['payment'] === 'Cash / Bank Transfer') { $summary['Cash'] += $amount / 2; $summary['Bank Transfer'] += $amount / 2; }
    else { $summary[$row['payment']] = ($summary[$row['payment']] ?? 0) + $amount; }
    $categoryTotals[$row['category']]['count']++;
    $categoryTotals[$row['category']]['total'] += (float) $row['total'];
    $categoryTotals[$row['category']]['paid'] += $amount;
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $fileName = 'financial-report-' . ($dateFrom ?: 'all') . '-to-' . ($dateTo ?: 'all') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Category', 'Subcategory', 'Document', 'Branch', 'Payment', 'Total', 'Paid / Reported Amount']);
    foreach ($rows as $row) fputcsv($output, [$row['date'], $row['category'], $row['subcategory'], $row['document_number'], $row['branch_name'], $row['payment'], number_format((float) $row['total'], 2, '.', ''), number_format((float) $row['paid'], 2, '.', '')]);
    fclose($output); exit;
}

$branchNames = ['all' => 'All branches', 'head-office' => 'Head Office'];
foreach (rl_branch_directory() as $slug => $branch) if ($slug !== 'bambalapitiya-branch') $branchNames[$slug] = (string) ($branch['area'] ?? $branch['name'] ?? $slug);
$pageTitle = 'Financial Reports';
$pageSubtitle = 'Invoices and bills with payment, category, branch, Excel, and PDF reporting.';
$activeMenu = 'financial-reports';
require __DIR__ . '/partials/top.php';
?>
<style>
.financial-report-header{background:linear-gradient(135deg,#5a0336,#8c1d5b);color:#fff;border-radius:18px;padding:1.4rem 1.5rem}.financial-report-header h2{margin:0}.financial-report-header p{margin:.35rem 0 0;opacity:.82}.financial-summary-card{border:1px solid #eadde4;border-radius:14px;padding:1rem;background:#fff;height:100%}.financial-summary-card span{display:block;color:#806070;font-size:.72rem;text-transform:uppercase;font-weight:800}.financial-summary-card strong{display:block;color:#5a0336;font-size:1.35rem;margin-top:.3rem}.financial-report-table th{white-space:nowrap}.financial-report-table td{vertical-align:middle}.financial-report-print-title{display:none}@media print{.admin-sidebar,.admin-topbar,.admin-nav-toggle,.financial-report-filters,.financial-report-actions,.no-print{display:none!important}.admin-main{margin:0!important;padding:0!important}.financial-report-print-title{display:block}.admin-section-card{box-shadow:none!important;border:0!important;padding:0!important}.financial-report-header{background:#fff;color:#000;border:1px solid #999;border-radius:0}.financial-summary-card{border:1px solid #999}.financial-report-table{font-size:10px}}
</style>
<section class="financial-report-header mb-4"><h2>Financial Reports</h2><p>Combined invoice and bill report for Head Office and branch records.</p></section>
<?php if ($queryError !== ''): ?><div class="alert alert-warning"><?php echo rl_h($queryError); ?></div><?php endif; ?>
<section class="admin-section-card financial-report-filters mb-4">
  <form class="row g-3 align-items-end">
    <div class="col-md-2"><label class="form-label">From date</label><input class="form-control js-report-filter" type="date" name="date_from" value="<?php echo rl_h($dateFrom); ?>"></div>
    <div class="col-md-2"><label class="form-label">To date</label><input class="form-control js-report-filter" type="date" name="date_to" value="<?php echo rl_h($dateTo); ?>"></div>
    <div class="col-md-2"><label class="form-label">Documents</label><select class="form-select js-report-filter" name="document_type"><option value="all">Invoices + Bills</option><option value="invoice"<?php echo $documentType === 'invoice' ? ' selected' : ''; ?>>Invoices only</option><option value="bill"<?php echo $documentType === 'bill' ? ' selected' : ''; ?>>Bills only</option></select></div>
    <?php if ($isHeadOffice): ?><div class="col-md-2"><label class="form-label">Branch</label><select class="form-select js-report-filter" name="branch"><?php foreach ($branchNames as $slug => $name): ?><option value="<?php echo rl_h($slug); ?>"<?php echo $branchFilter === $slug ? ' selected' : ''; ?>><?php echo rl_h($name); ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="col-md-2"><label class="form-label">Payment</label><select class="form-select js-report-filter" name="payment"><option value="all">All payments</option><?php foreach ($payments as $payment): ?><option value="<?php echo rl_h($payment); ?>"<?php echo $paymentFilter === $payment ? ' selected' : ''; ?>><?php echo rl_h($payment); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label">Category</label><select class="form-select js-report-filter" name="category"><option value="all">All categories</option><?php foreach ($categories as $category): ?><option value="<?php echo rl_h($category); ?>"<?php echo $categoryFilter === $category ? ' selected' : ''; ?>><?php echo rl_h($category); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Subcategory</label><select class="form-select js-report-filter" name="subcategory"><option value="all">All subcategories</option><?php foreach (array_keys($subcategories) as $subcategory): ?><option value="<?php echo rl_h($subcategory); ?>"<?php echo $subcategoryFilter === $subcategory ? ' selected' : ''; ?>><?php echo rl_h($subcategory); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Filter</button><a class="btn btn-outline-secondary" href="financial-reports.php">Reset</a></div>
  </form>
</section>
<div class="row g-3 mb-4">
  <?php foreach (['Cash' => '#287a3e', 'Card' => '#1769aa', 'Bank Transfer' => '#6941c6', 'Exchange' => '#a35d00'] as $label => $color): ?><div class="col-6 col-lg-3"><div class="financial-summary-card" style="border-top:4px solid <?php echo $color; ?>"><span><?php echo rl_h($label); ?></span><strong>LKR <?php echo number_format((float) ($summary[$label] ?? 0), 2); ?></strong></div></div><?php endforeach; ?>
  <div class="col-6 col-lg-3"><div class="financial-summary-card"><span>Total Documents</span><strong><?php echo count($rows); ?></strong></div></div>
</div>
<section class="admin-section-card mb-4"><div class="admin-section-head"><div><h2>Category Summary</h2><p>Totals include both invoices and bills in the selected filters.</p></div><div class="financial-report-actions d-flex gap-2"><a class="btn btn-success" href="<?php echo rl_h('financial-reports.php?' . http_build_query(array_merge($_GET, ['export' => 'excel']))); ?>">Excel</a><button class="btn btn-outline-primary" type="button" onclick="window.print()">Print / PDF</button></div></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Category</th><th>Documents</th><th>Total</th><th>Paid / Reported</th></tr></thead><tbody><?php foreach ($categoryTotals as $category => $total): ?><tr><td><strong><?php echo rl_h($category); ?></strong></td><td><?php echo (int) $total['count']; ?></td><td>LKR <?php echo number_format($total['total'], 2); ?></td><td>LKR <?php echo number_format($total['paid'], 2); ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php $grandTotal = 0.0; $grandPaid = 0.0; foreach ($rows as $totalRow) { $grandTotal += (float) $totalRow['total']; $grandPaid += (float) $totalRow['paid']; } ?>
<section class="admin-section-card"><div class="financial-report-print-title"><h1>Financial Report</h1><p><?php echo rl_h($dateFrom ?: 'All dates'); ?> to <?php echo rl_h($dateTo ?: 'All dates'); ?></p></div><div class="admin-section-head"><div><h2>All Report Details</h2><p><?php echo count($rows); ?> documents matched. Totals recalculate with every filter.</p></div></div><div class="table-responsive"><table class="table admin-table financial-report-table"><thead><tr><th>Date</th><th>Category</th><th>Subcategory</th><th>Document</th><th>Branch</th><th>Payment</th><th class="text-end">Total</th><th class="text-end">Paid / Reported</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No records match the selected filters.</td></tr><?php endif; ?><?php foreach ($rows as $row): ?><tr><td><?php echo rl_h($row['date']); ?></td><td><span class="badge text-bg-<?php echo $row['category'] === 'Bill' ? 'warning' : 'primary'; ?>"><?php echo rl_h($row['category']); ?></span></td><td><?php echo rl_h($row['subcategory']); ?></td><td><?php echo rl_h($row['document_number']); ?></td><td><?php echo rl_h($row['branch_name']); ?></td><td><?php echo rl_h($row['payment']); ?></td><td class="text-end">LKR <?php echo number_format((float) $row['total'], 2); ?></td><td class="text-end">LKR <?php echo number_format((float) $row['paid'], 2); ?></td></tr><?php endforeach; ?></tbody><tfoot><tr class="table-light"><th colspan="6" class="text-end">Grand Total</th><th class="text-end">LKR <?php echo number_format($grandTotal, 2); ?></th><th class="text-end">LKR <?php echo number_format($grandPaid, 2); ?></th></tr></tfoot></table></div></section>
<script<?php echo rl_csp_nonce_attr(); ?>>document.querySelectorAll('.js-report-filter').forEach(function(input){input.addEventListener('change',function(){this.form.submit();});});</script>
<?php include __DIR__ . '/partials/bottom.php'; ?>
