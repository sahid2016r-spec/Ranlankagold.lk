<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$isHeadOffice = rl_admin_is_head_office();
$today = (new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$defaultFrom = (new DateTime('first day of this month', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$yesterday = (new DateTime('yesterday', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$weekStart = (new DateTime('monday this week', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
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
.financial-report-header{background:linear-gradient(135deg,#5a0336,#8c1d5b);color:#fff;border-radius:18px;padding:1.4rem 1.5rem}.financial-report-header h2{margin:0}.financial-report-header p{margin:.35rem 0 0;opacity:.82}.financial-summary-card{border:1px solid #eadde4;border-radius:14px;padding:1rem;background:#fff;height:100%}.financial-summary-card span{display:block;color:#806070;font-size:.72rem;text-transform:uppercase;font-weight:800}.financial-summary-card strong{display:block;color:#5a0336;font-size:1.35rem;margin-top:.3rem}.financial-report-table th{white-space:nowrap}.financial-report-table td{vertical-align:middle}.financial-report-print-title{display:none}.financial-quick-filters{display:flex;gap:.5rem;flex-wrap:wrap}.financial-quick-filters .btn{border-radius:999px}@media print{@page{size:A4 portrait;margin:10mm 11mm}.admin-sidebar,.admin-topbar,.admin-nav-toggle,.financial-report-filters,.financial-report-actions,.no-print,.financial-report-header{display:none!important}body{background:#fff!important;color:#2f1a27!important}.admin-main{margin:0!important;padding:0!important;max-width:none!important}.financial-report-print-title{display:block;border-bottom:3px solid #c59b3d;padding:0 0 8px;margin-bottom:10px;position:relative}.financial-report-print-title:after{content:'CONFIDENTIAL BUSINESS REPORT';position:absolute;right:0;top:0;color:#8c1d5b;font-size:7px;font-weight:800;letter-spacing:.08em}.financial-report-print-title h1{font-size:19px;margin:0;color:#5a0336;letter-spacing:.01em}.financial-report-print-title p{margin:2px 0;font-size:9px;color:#66515c}.admin-section-card{box-shadow:none!important;border:0!important;padding:0!important;margin-bottom:9px!important}.admin-section-head{border-bottom:1px solid #d7b8c9;padding-bottom:4px;margin-bottom:5px}.admin-section-head h2{font-size:12px!important;color:#5a0336!important;margin:0!important}.admin-section-head p{font-size:8px!important;color:#806070!important;margin:2px 0!important}.financial-summary-card{border:1px solid #c9a6b8!important;border-top:3px solid #c59b3d!important;padding:6px!important;border-radius:3px!important;background:#fffaf4!important}.financial-summary-card span{font-size:7px;color:#6d5161}.financial-summary-card strong{font-size:10px;color:#5a0336;margin-top:1px}.admin-section-card table:not(.financial-report-table){border:1px solid #c9a6b8;border-collapse:collapse;width:100%;font-size:8px}.admin-section-card table:not(.financial-report-table) th{background:#f3e6ed!important;color:#5a0336!important;border:1px solid #d8bdca!important;padding:4px}.admin-section-card table:not(.financial-report-table) td{border:1px solid #ead8e1!important;padding:4px}.financial-report-table{font-size:7.5px;table-layout:fixed;width:100%;border:1px solid #5a0336!important;border-collapse:collapse}.financial-report-table th{background:#5a0336!important;color:#fff!important;border:1px solid #5a0336!important;font-weight:800;letter-spacing:.01em}.financial-report-table td{border:1px solid #d9c2ce!important;color:#2f1a27!important}.financial-report-table tbody tr:nth-child(even){background:#fbf5f8!important}.financial-report-table tfoot th{background:#f3dfaa!important;color:#5a0336!important;border:1px solid #c59b3d!important;font-weight:900}.financial-report-table th,.financial-report-table td{padding:3px 2px;white-space:normal;overflow-wrap:anywhere;line-height:1.2}.financial-report-table th:nth-child(1),.financial-report-table td:nth-child(1){width:10%}.financial-report-table th:nth-child(2),.financial-report-table td:nth-child(2){width:9%}.financial-report-table th:nth-child(3),.financial-report-table td:nth-child(3){width:18%}.financial-report-table th:nth-child(4),.financial-report-table td:nth-child(4){width:14%}.financial-report-table th:nth-child(5),.financial-report-table td:nth-child(5){width:14%}.financial-report-table th:nth-child(6),.financial-report-table td:nth-child(6){width:13%}.financial-report-table th:nth-child(7),.financial-report-table td:nth-child(7){width:11%}.financial-report-table th:nth-child(8),.financial-report-table td:nth-child(8){width:11%}.table-responsive{overflow:visible!important}.financial-report-table thead{display:table-header-group}.financial-report-table tr{page-break-inside:avoid}.badge{border:1px solid #8c1d5b!important;color:#5a0336!important;background:#f3e6ed!important}}
@media print{.financial-print-brand{display:grid;grid-template-columns:48px 1fr 180px;gap:10px;align-items:center}.financial-print-brand img{width:44px;height:44px;object-fit:contain}.financial-print-company h1{font-size:18px!important;margin:0!important;color:#5a0336!important}.financial-print-company p{font-size:8px!important;margin:1px 0!important;color:#66515c!important}.financial-print-meta{border-left:2px solid #c59b3d;padding-left:10px;display:grid;gap:2px;text-align:right;color:#66515c;font-size:8px}.financial-print-meta strong{color:#5a0336;font-size:10px;letter-spacing:.08em}}
@media print{.financial-report-print-title:after{display:none!important}.financial-summary-grid{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:7px!important;margin:0 0 9px!important}.financial-summary-grid>[class*="col-"]{width:auto!important;padding:0!important}.admin-section-card table:not(.financial-report-table){table-layout:fixed!important}.admin-section-card table:not(.financial-report-table) th,.admin-section-card table:not(.financial-report-table) td{width:25%!important}.financial-report-table th:nth-child(2),.financial-report-table td:nth-child(2){width:11%}.financial-report-table th:nth-child(3),.financial-report-table td:nth-child(3){width:17%}.financial-report-table th:nth-child(4),.financial-report-table td:nth-child(4){width:15%}.financial-report-table th:nth-child(5),.financial-report-table td:nth-child(5){width:14%}.financial-report-table th:nth-child(6),.financial-report-table td:nth-child(6){width:12%}.financial-report-table th:nth-child(7),.financial-report-table td:nth-child(7){width:11%}.financial-report-table th:nth-child(8),.financial-report-table td:nth-child(8){width:10%}}
.financial-report-header{position:relative;overflow:hidden;box-shadow:0 12px 30px rgba(90,3,54,.14)}.financial-report-header:after{content:'RL';position:absolute;right:25px;bottom:-38px;font-size:150px;line-height:1;color:rgba(255,255,255,.08);font-family:Georgia,serif;font-weight:700;transform:rotate(-12deg)}.financial-report-header p{max-width:620px}.financial-report-filters{border:1px solid #ead5e1;border-top:4px solid #c59b3d;background:linear-gradient(180deg,#fff,#fff9fc);border-radius:14px;box-shadow:0 8px 22px rgba(90,3,54,.06)}.financial-report-filters .form-label{font-size:.72rem;font-weight:800;letter-spacing:.03em;text-transform:uppercase;color:#6f5263}.financial-report-filters .form-control,.financial-report-filters .form-select{border-color:#dfcbd6;border-radius:9px;min-height:42px}.financial-quick-filters{padding-bottom:11px;border-bottom:1px solid #f0e3e9}.financial-quick-filters .btn{font-weight:700}.financial-summary-grid{margin-left:-.4rem;margin-right:-.4rem}.financial-summary-grid>[class*="col-"]{padding-left:.4rem;padding-right:.4rem}.financial-summary-card{position:relative;overflow:hidden;box-shadow:0 7px 18px rgba(90,3,54,.06);transition:transform .15s ease,box-shadow .15s ease}.financial-summary-card:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(90,3,54,.12)}.financial-summary-card:after{content:'';position:absolute;right:12px;bottom:-18px;width:58px;height:58px;border-radius:50%;background:#f7e9f0}.financial-summary-card strong,.financial-summary-card span{position:relative;z-index:1}.financial-report-table{border-collapse:separate;border-spacing:0;border:1px solid #ead5e1;border-radius:11px;overflow:hidden}.financial-report-table thead th{background:#5a0336;color:#fff;border:0;font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;padding:.75rem .65rem}.financial-report-table tbody td{border-color:#f0e3e9;padding:.7rem .65rem}.financial-report-table tbody tr:hover{background:#fff8fc}.financial-report-table tfoot th{border-color:#ead5e1;padding:.75rem .65rem}.financial-report-actions .btn{border-radius:9px;font-weight:700}.admin-section-card:has(.financial-report-table),.admin-section-card:has(.financial-report-table) .admin-section-head{border-radius:12px}.admin-section-card:has(.financial-report-table){border:1px solid #ead5e1;box-shadow:0 8px 22px rgba(90,3,54,.05)}
@media screen{.financial-report-table,.financial-report-table th,.financial-report-table td,.financial-report-table tfoot th,.admin-section-card table:not(.financial-report-table),.admin-section-card table:not(.financial-report-table) th,.admin-section-card table:not(.financial-report-table) td{border-color:#000!important;color:#000!important}.financial-report-table thead th{background:#fff!important;color:#000!important;border:1px solid #000!important}.financial-report-table tbody td,.financial-report-table tfoot th{border:1px solid #000!important}.admin-section-card table:not(.financial-report-table) th,.admin-section-card table:not(.financial-report-table) td{border:1px solid #000!important}}
@media print{.financial-report-table,.financial-report-table th,.financial-report-table td,.financial-report-table tfoot th,.admin-section-card table:not(.financial-report-table),.admin-section-card table:not(.financial-report-table) th,.admin-section-card table:not(.financial-report-table) td{border-color:#000!important;color:#000!important}.financial-report-table thead th{background:#fff!important;color:#000!important;border:1px solid #000!important}.financial-report-table tbody td,.financial-report-table tfoot th{border:1px solid #000!important}.admin-section-card table:not(.financial-report-table) th,.admin-section-card table:not(.financial-report-table) td{border:1px solid #000!important}}
</style>
<div class="financial-report-print-title"><div class="financial-print-brand"><img src="../assets/images/logo/icon-512.png" alt="Ran Lanka logo"><div class="financial-print-company"><h1>Ran Lanka Gem &amp; Jewellery (PVT) LTD.</h1><p><?php echo rl_h((string) rl_setting('address', 'Sri Lanka')); ?> · <?php echo rl_h((string) rl_setting('phone_primary', '')); ?></p><p><?php echo rl_h((string) rl_setting('email', '')); ?></p></div><div class="financial-print-meta"><strong>FINANCIAL REPORT</strong><span><?php echo rl_h($dateFrom ?: 'All dates'); ?> to <?php echo rl_h($dateTo ?: 'All dates'); ?></span><span><?php echo rl_h($branchNames[$branchFilter] ?? 'All branches'); ?></span><span>Generated <?php echo rl_h((new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d H:i')); ?></span><span>Confidential</span></div></div></div>
<section class="financial-report-header mb-4"><h2>Financial Reports</h2><p>Combined invoice and bill report for Head Office and branch records.</p></section>
<?php if ($queryError !== ''): ?><div class="alert alert-warning"><?php echo rl_h($queryError); ?></div><?php endif; ?>
<section class="admin-section-card financial-report-filters mb-4">
  <div class="financial-quick-filters mb-3" aria-label="Quick date filters">
    <span class="small text-muted align-self-center me-1">Quick dates:</span>
    <button type="button" class="btn btn-sm btn-outline-primary js-quick-date" data-from="<?php echo rl_h($today); ?>" data-to="<?php echo rl_h($today); ?>">Today</button>
    <button type="button" class="btn btn-sm btn-outline-success js-quick-view" data-type="all">Today Combined</button>
    <button type="button" class="btn btn-sm btn-outline-success js-quick-view" data-type="invoice">Today Invoices</button>
    <button type="button" class="btn btn-sm btn-outline-warning js-quick-view" data-type="bill">Today Bills</button>
    <button type="button" class="btn btn-sm btn-outline-primary js-quick-date" data-from="<?php echo rl_h($yesterday); ?>" data-to="<?php echo rl_h($yesterday); ?>">Yesterday</button>
    <button type="button" class="btn btn-sm btn-outline-primary js-quick-date" data-from="<?php echo rl_h($weekStart); ?>" data-to="<?php echo rl_h($today); ?>">This Week</button>
    <button type="button" class="btn btn-sm btn-outline-primary js-quick-date" data-from="<?php echo rl_h($defaultFrom); ?>" data-to="<?php echo rl_h($today); ?>">This Month</button>
    <button type="button" class="btn btn-sm btn-outline-secondary js-quick-date" data-from="" data-to="">All Dates</button>
  </div>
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
<div class="row g-3 mb-4 financial-summary-grid">
  <?php foreach (['Cash' => '#287a3e', 'Card' => '#1769aa', 'Bank Transfer' => '#6941c6', 'Exchange' => '#a35d00'] as $label => $color): ?><?php if ((float) ($summary[$label] ?? 0) > 0): ?><div class="col-6 col-lg-3"><div class="financial-summary-card" style="border-top:4px solid <?php echo $color; ?>"><span><?php echo rl_h($label); ?></span><strong>LKR <?php echo number_format((float) ($summary[$label] ?? 0), 2); ?></strong></div></div><?php endif; ?><?php endforeach; ?>
  <?php if (count($rows) > 0): ?><div class="col-6 col-lg-3"><div class="financial-summary-card"><span>Total Documents</span><strong><?php echo count($rows); ?></strong></div></div><?php endif; ?>
</div>
<section class="admin-section-card mb-4"><div class="admin-section-head"><div><h2>Category Summary</h2><p>Totals include both invoices and bills in the selected filters.</p></div><div class="financial-report-actions d-flex gap-2"><a class="btn btn-success" href="<?php echo rl_h('financial-reports.php?' . http_build_query(array_merge($_GET, ['export' => 'excel']))); ?>">Excel</a><button class="btn btn-outline-primary" type="button" onclick="window.print()">Print / PDF</button></div></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Category</th><th>Documents</th><th>Total</th><th>Paid / Reported</th></tr></thead><tbody><?php foreach ($categoryTotals as $category => $total): ?><tr><td><strong><?php echo rl_h($category); ?></strong></td><td><?php echo (int) $total['count']; ?></td><td>LKR <?php echo number_format($total['total'], 2); ?></td><td>LKR <?php echo number_format($total['paid'], 2); ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php $grandTotal = 0.0; $grandPaid = 0.0; foreach ($rows as $totalRow) { $grandTotal += (float) $totalRow['total']; $grandPaid += (float) $totalRow['paid']; } ?>
<section class="admin-section-card"><div class="admin-section-head"><div><h2>All Report Details</h2><p><?php echo count($rows); ?> documents matched. Totals recalculate with every filter.</p></div></div><div class="table-responsive"><table class="table admin-table financial-report-table"><thead><tr><th>Date</th><th>Type</th><th>Subcategory</th><th>Document</th><th>Branch</th><th>Payment</th><th class="text-end">Total</th><th class="text-end">Paid</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No records match the selected filters.</td></tr><?php endif; ?><?php foreach ($rows as $row): ?><tr><td><?php echo rl_h($row['date']); ?></td><td><span class="badge text-bg-<?php echo $row['category'] === 'Bill' ? 'warning' : 'primary'; ?>"><?php echo rl_h($row['category']); ?></span></td><td><?php echo rl_h($row['subcategory']); ?></td><td><?php echo rl_h($row['document_number']); ?></td><td><?php echo rl_h($row['branch_name']); ?></td><td><?php echo rl_h($row['payment']); ?></td><td class="text-end">LKR <?php echo number_format((float) $row['total'], 2); ?></td><td class="text-end">LKR <?php echo number_format((float) $row['paid'], 2); ?></td></tr><?php endforeach; ?></tbody><tfoot><tr class="table-light"><th colspan="6" class="text-end">Grand Total</th><th class="text-end">LKR <?php echo number_format($grandTotal, 2); ?></th><th class="text-end">LKR <?php echo number_format($grandPaid, 2); ?></th></tr></tfoot></table></div></section>
<script<?php echo rl_csp_nonce_attr(); ?>>document.querySelectorAll('.js-report-filter').forEach(function(input){input.addEventListener('change',function(){this.form.submit();});});document.querySelectorAll('.js-quick-date').forEach(function(button){button.addEventListener('click',function(){var form=document.querySelector('.financial-report-filters form');form.querySelector('[name="date_from"]').value=button.dataset.from;form.querySelector('[name="date_to"]').value=button.dataset.to;form.submit();});});document.querySelectorAll('.js-quick-view').forEach(function(button){button.addEventListener('click',function(){var form=document.querySelector('.financial-report-filters form');form.querySelector('[name="date_from"]').value='<?php echo rl_h($today); ?>';form.querySelector('[name="date_to"]').value='<?php echo rl_h($today); ?>';form.querySelector('[name="document_type"]').value=button.dataset.type;form.submit();});});</script>
<?php include __DIR__ . '/partials/bottom.php'; ?>
