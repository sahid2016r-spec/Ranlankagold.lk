<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$deleteError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['print_testing_report', 'repair_testing_reports'], true)) {
    try {
        rl_csrf_verify_or_fail();
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $invoice = rl_invoice_by_id($invoiceId);
        if (!$invoice) throw new RuntimeException('Invoice not found.');
        if ($_POST['action'] === 'repair_testing_reports') {
            rl_repair_invoice_testing_reports($invoice);
            rl_audit_log('repair_testing_reports', 'invoice', $invoiceId, 'Matched automatic reports to invoice items');
            header('Location: gold-testing-reports.php?invoice_id=' . $invoiceId . '#report-list');
            exit;
        }
        $reportId = rl_auto_create_gold_testing_report_for_invoice($invoiceId, $invoice);
        $report = $reportId ? rl_gold_testing_report_by_id($reportId) : null;
        if (!$report) throw new RuntimeException('The testing report could not be prepared.');
        header('Location: ../gold-testing-report.php?invoice_id=' . $invoiceId . '&print=1');
        exit;
    } catch (Throwable $exception) {
        $deleteError = $exception->getMessage();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'set_reservation') {
    try {
        rl_csrf_verify_or_fail();
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $invoice = rl_invoice_by_id($invoiceId);
        $type = (string) ($_POST['invoice_type'] ?? '');
        if (!$invoice || !in_array($type, ['invoice', 'reservation'], true)) throw new RuntimeException('Invalid invoice or selection.');
        $stmt = rl_db()->prepare('UPDATE invoices SET is_reservation = :reservation WHERE id = :id');
        $stmt->execute(['reservation' => $type === 'reservation' ? 1 : 0, 'id' => $invoiceId]);
        rl_audit_log('set_reservation', 'invoice', $invoiceId, 'Set invoice list type to ' . $type);
        header('Location: invoice-list.php' . (($_POST['return_view'] ?? '') === 'reservation' ? '?view=reservation' : ''));
        exit;
    } catch (Throwable $exception) {
        $deleteError = $exception->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'delete_invoice') {
    try {
        rl_csrf_verify_or_fail();
        $deleteId = (int) ($_POST['invoice_id'] ?? 0);
        $invoiceToDelete = $deleteId > 0 ? rl_invoice_by_id($deleteId) : null;
        if (!$invoiceToDelete) {
            throw new RuntimeException('Invoice not found or already deleted.');
        }
        if (!rl_delete_invoice($deleteId)) {
            throw new RuntimeException('The invoice could not be deleted.');
        }
        rl_audit_log('delete_invoice', 'invoice', $deleteId, 'Deleted invoice ' . (string) ($invoiceToDelete['invoice_number'] ?? $deleteId));
        $returnQuery = trim((string) ($_POST['return_q'] ?? ''));
        $returnParams = array_filter(['q' => $returnQuery, 'date_from' => (string) ($_POST['return_date_from'] ?? ''), 'date_to' => (string) ($_POST['return_date_to'] ?? '')], 'strlen');
        header('Location: invoice-list.php' . ($returnParams ? '?' . http_build_query($returnParams) : ''));
        exit;
    } catch (Throwable $exception) {
        $deleteError = $exception->getMessage();
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$reservationView = ($_GET['view'] ?? '') === 'reservation';
$dateFrom = (string) ($_GET['date_from'] ?? '');
$dateTo = (string) ($_GET['date_to'] ?? '');
if (!$reservationView && !array_key_exists('date_from', $_GET) && !array_key_exists('date_to', $_GET) && $search === '') {
    $dateFrom = $dateTo = (new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
}
foreach (['dateFrom', 'dateTo'] as $dateField) {
    $date = DateTime::createFromFormat('!Y-m-d', $$dateField);
    if (!$date || $date->format('Y-m-d') !== $$dateField) { $$dateField = ''; }
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$branchFilter = rl_admin_is_head_office() ? trim((string) ($_GET['branch'] ?? '')) : '';
$invoicePage = rl_invoices_page($search, $page, $perPage, $dateFrom, $dateTo, $branchFilter, $reservationView);
$invoices = $invoicePage['rows'] ?? $invoicePage['invoices'] ?? $invoicePage['items'] ?? $invoicePage['results'] ?? [];
$total = (int) ($invoicePage['total'] ?? count($invoices));
$pageCount = max(1, (int) ($invoicePage['pages'] ?? $invoicePage['total_pages'] ?? ceil($total / $perPage)));

function rl_invoice_list_fragment(array $invoices, int $total, int $page, int $pageCount): void
{
    global $search, $dateFrom, $dateTo, $reservationView;
    $branchPalette = ['#7a0649', '#1769aa', '#a35d00', '#287a3e', '#6941c6', '#b42318', '#087f8c', '#8b5e34'];
    $branchColor = static function (string $slug) use ($branchPalette): string {
        if ($slug === 'head-office') return $branchPalette[0];
        return $branchPalette[1 + (abs(crc32($slug)) % (count($branchPalette) - 1))];
    };
    $visibleBranches = [];
    foreach ($invoices as $invoice) {
        $slug = trim((string) ($invoice['branch_slug'] ?? 'head-office')) ?: 'head-office';
        $visibleBranches[$slug] = rl_branch_label($slug);
    }
    ?>
    <div class="invoice-list-meta" aria-live="polite">
        <span><?php echo (int) $total; ?> invoice<?php echo $total === 1 ? '' : 's'; ?> found</span>
        <span><?php echo $total ? 'Page ' . $page . ' of ' . $pageCount : 'Try another search'; ?></span>
    </div>
    <?php if (rl_admin_is_head_office() && $visibleBranches): ?><div class="invoice-branch-legend" aria-label="Invoice branch colors">
        <span class="invoice-branch-legend-title">Branch colors:</span>
        <?php foreach ($visibleBranches as $legendSlug => $legendName): ?><span class="invoice-branch-badge" style="--branch-color: <?php echo rl_h($branchColor($legendSlug)); ?>"><i aria-hidden="true"></i><?php echo rl_h($legendName); ?></span><?php endforeach; ?>
    </div><?php endif; ?>
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Total</th><th>WhatsApp</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$invoices): ?>
                <tr><td colspan="6" class="text-center py-5 text-muted">No invoices match your search.</td></tr>
            <?php else: foreach ($invoices as $invoice): ?>
                <?php
                $shareToken = rl_invoice_public_token((int) ($invoice['id'] ?? 0));
                $goldTestingReports = rl_gold_testing_reports_for_invoice((int) ($invoice['id'] ?? 0));
                $goldTestingReport = $goldTestingReports[0] ?? null;
                $invoiceBranchSlug = trim((string) ($invoice['branch_slug'] ?? 'head-office')) ?: 'head-office';
                $invoiceBranchName = rl_branch_label($invoiceBranchSlug);
                $invoiceItems = json_decode((string) ($invoice['item_rows_json'] ?? ''), true);
                $invoiceItems = is_array($invoiceItems) ? array_values(array_filter($invoiceItems, static function ($item) { return is_array($item) && trim((string) ($item['name'] ?? '')) !== ''; })) : [];
                $publicInvoiceUrl = rtrim((string) rl_setting('canonical_url', 'https://ranlankagold.lk'), '/') . '/admin/invoices.php?public_token=' . rawurlencode($shareToken);
                $customerPhone = (string) ($invoice['customer_phone'] ?? '');
                $customerDigits = preg_replace('/\D+/', '', $customerPhone);
                if (strpos($customerDigits, '00') === 0) { $customerDigits = substr($customerDigits, 2); }
                if (strpos($customerDigits, '0') === 0) { $customerDigits = '94' . substr($customerDigits, 1); }
                elseif (strlen($customerDigits) === 9 && strpos($customerDigits, '7') === 0) { $customerDigits = '94' . $customerDigits; }
                $whatsappMessage = 'Hello ' . (string) ($invoice['customer_name'] ?? '') . ",\n\nYour Ran Lanka invoice " . (string) ($invoice['invoice_number'] ?? '') . ' is ready.' . "\nTotal: LKR " . number_format((float) ($invoice['total'] ?? 0), 2) . "\nView and download the PDF here: " . $publicInvoiceUrl;
                $whatsappUrl = preg_match('/^[1-9][0-9]{7,14}$/', $customerDigits) ? 'https://wa.me/' . $customerDigits . '?text=' . rawurlencode($whatsappMessage) : '';
                ?>
                <tr class="invoice-branch-row" style="--branch-color: <?php echo rl_h($branchColor($invoiceBranchSlug)); ?>">
                    <td><strong><?php echo rl_h((string) ($invoice['invoice_number'] ?? '')); ?></strong><br><span class="invoice-branch-badge" style="--branch-color: <?php echo rl_h($branchColor($invoiceBranchSlug)); ?>"><i aria-hidden="true"></i><?php echo rl_h($invoiceBranchName); ?></span></td>
                    <td><?php echo rl_h((string) ($invoice['invoice_date'] ?? '')); ?></td>
                    <td><?php echo rl_h((string) ($invoice['customer_name'] ?? '')); ?><br><small class="text-muted"><?php echo rl_h((string) ($invoice['customer_phone'] ?? '')); ?><?php if (!empty($invoice['customer_phone_alt'])): ?><br><?php echo rl_h((string) $invoice['customer_phone_alt']); ?><?php endif; ?></small><div class="small mt-1"><?php if ($invoiceItems): foreach ($invoiceItems as $item): ?><div><strong>Description:</strong> <?php echo rl_h((string) $item['name']); ?> &nbsp; <strong>Qty:</strong> <?php echo isset($item['qty']) && is_numeric($item['qty']) ? rl_h((string) $item['qty']) : '—'; ?></div><?php endforeach; else: ?><div><strong>Description:</strong> <?php echo rl_h(trim((string) ($invoice['item_description'] ?? '')) ?: '—'); ?> &nbsp; <strong>Qty:</strong> —</div><?php endif; ?><div><strong>Payment Type:</strong> <?php echo rl_h(trim((string) ($invoice['payment_type'] ?? '')) ?: '—'); ?></div></div></td>
                    <td>LKR <?php echo number_format((float) ($invoice['total'] ?? 0), 2); ?></td>
                    <td><?php if ($whatsappUrl !== ''): ?><a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="<?php echo rl_h($whatsappUrl); ?>"><i class="bi bi-whatsapp"></i> Send PDF</a><?php else: ?><span class="text-muted small">No phone</span><?php endif; ?></td>
                    <td><div class="invoice-list-actions">
                        <form method="post" class="d-flex gap-1 align-items-center"><?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="set_reservation"><input type="hidden" name="invoice_id" value="<?php echo (int) $invoice['id']; ?>"><input type="hidden" name="return_view" value="<?php echo $reservationView ? 'reservation' : 'invoice'; ?>"><label class="visually-hidden" for="invoiceType<?php echo (int) $invoice['id']; ?>">List type</label><select class="form-select form-select-sm" id="invoiceType<?php echo (int) $invoice['id']; ?>" name="invoice_type"><option value="invoice" <?php echo empty($invoice['is_reservation']) ? 'selected' : ''; ?>>Invoice</option><option value="reservation" <?php echo !empty($invoice['is_reservation']) ? 'selected' : ''; ?>>Reservation</option></select><button class="btn btn-sm btn-outline-primary" type="submit">Save</button></form>
                        <a class="btn btn-sm btn-outline-primary" target="_blank" href="invoices.php?action=print&amp;invoice_id=<?php echo (int) $invoice['id']; ?>"><i class="bi bi-printer"></i> Print</a>
                        <button type="button" class="btn btn-sm btn-outline-success js-testing-report" data-invoice-id="<?php echo (int) $invoice['id']; ?>" data-needs-match="<?php echo $goldTestingReports && rl_missing_testing_items($invoice, $goldTestingReports) ? 1 : 0; ?>" data-report-count="<?php echo count($goldTestingReports); ?>" data-print-url="<?php echo $goldTestingReports ? '../gold-testing-report.php?invoice_id=' . (int) $invoice['id'] . '&amp;print=1' : ''; ?>" data-edit-url="<?php echo count($goldTestingReports) > 1 ? 'gold-testing-reports.php?invoice_id=' . (int) $invoice['id'] . '#report-list' : ($goldTestingReport ? 'gold-testing-reports.php?action=edit&amp;id=' . (int) $goldTestingReport['id'] : 'gold-testing-reports.php?invoice_id=' . (int) $invoice['id']); ?>"><i class="bi bi-patch-check"></i> Testing Reports<?php echo count($goldTestingReports) > 0 ? ' (' . count($goldTestingReports) . ')' : ''; ?></button>
                        <a class="btn btn-sm btn-outline-secondary" href="invoices.php?action=edit&amp;invoice_id=<?php echo (int) $invoice['id']; ?>"><i class="bi bi-pencil-square"></i> Edit</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Delete invoice <?php echo rl_h((string) ($invoice['invoice_number'] ?? '')); ?> permanently? This cannot be undone.');">
                            <?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="delete_invoice"><input type="hidden" name="invoice_id" value="<?php echo (int) $invoice['id']; ?>"><input type="hidden" name="return_q" value="<?php echo rl_h($search); ?>"><input type="hidden" name="return_date_from" value="<?php echo rl_h($dateFrom); ?>"><input type="hidden" name="return_date_to" value="<?php echo rl_h($dateTo); ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pageCount > 1): ?>
    <nav class="invoice-list-pagination" aria-label="Invoice pages">
        <?php for ($i = 1; $i <= $pageCount; $i++): ?><button type="button" class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : 'btn-outline-secondary'; ?>" data-invoice-page="<?php echo $i; ?>"><?php echo $i; ?></button><?php endfor; ?>
    </nav>
    <?php endif;
}

if (isset($_GET['fragment'])) {
    rl_invoice_list_fragment($invoices, $total, $page, $pageCount);
    exit;
}

$pageTitle = 'Invoice List';
$pageSubtitle = 'Search and manage saved customer invoices.';
$activeMenu = 'invoice-list';
require __DIR__ . '/partials/top.php';
?>
<style>
.invoice-list-toolbar{display:flex;align-items:end;justify-content:space-between;gap:16px;flex-wrap:wrap}.invoice-list-search{position:relative;flex:1;min-width:280px}.invoice-list-search input{padding-right:42px}.invoice-list-search i{position:absolute;right:14px;bottom:12px;color:#8d7180}.invoice-list-status{font-size:12px;color:#8d7180;min-height:18px}.invoice-list-meta{display:flex;justify-content:space-between;gap:12px;padding:14px 2px;color:#735d69;font-size:13px}.invoice-list-actions{display:flex;flex-wrap:wrap;gap:6px}.invoice-list-pagination{display:flex;gap:6px;justify-content:center;padding:18px 0 4px}.invoice-branch-legend{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 12px;padding:10px 12px;border:1px solid #eadde4;border-radius:10px;background:#fff}.invoice-branch-legend-title{font-size:12px;font-weight:800;color:#735d69}.invoice-branch-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 8px;border-radius:999px;background:#fff;color:var(--branch-color);font-size:11px;font-weight:800;white-space:nowrap}.invoice-branch-badge i{width:8px;height:8px;border-radius:50%;background:var(--branch-color);display:inline-block}.invoice-branch-row>td:first-child{border-left:4px solid var(--branch-color)}
</style>
<section class="admin-section-card">
    <?php if ($deleteError !== ''): ?><div class="alert alert-danger"><?php echo rl_h($deleteError); ?></div><?php endif; ?>
    <div class="admin-section-head"><div><h2><?php echo $reservationView ? 'Reservation List' : 'Invoice List'; ?></h2><p>Results update automatically while you type. This page does not refresh.</p></div><div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-secondary" href="gold-testing-reports.php"><i class="bi bi-patch-check me-1"></i> Gold Testing Reports</a><a class="btn btn-primary" href="invoices.php"><i class="bi bi-plus-lg me-1"></i> Create Invoice</a></div></div>
    <div class="mb-3"><a class="btn btn-sm <?php echo !$reservationView ? 'btn-primary' : 'btn-outline-primary'; ?>" href="invoice-list.php">Invoice List</a> <a class="btn btn-sm <?php echo $reservationView ? 'btn-primary' : 'btn-outline-primary'; ?>" href="invoice-list.php?view=reservation">Reservation List</a></div>
    <div class="invoice-list-toolbar mb-3"><label class="invoice-list-search mb-0" for="invoiceListSearch"><span class="visually-hidden">Search invoices</span><input class="form-control" id="invoiceListSearch" type="search" value="<?php echo rl_h($search); ?>" placeholder="Type invoice number, customer, phone, email or ID" autocomplete="off"><i class="bi bi-search" aria-hidden="true"></i></label><label class="mb-0">From date<input class="form-control" id="invoiceDateFrom" type="date" value="<?php echo rl_h($dateFrom); ?>"></label><label class="mb-0">To date<input class="form-control" id="invoiceDateTo" type="date" value="<?php echo rl_h($dateTo); ?>"></label><div class="invoice-list-status" id="invoiceListStatus" aria-live="polite">Ready</div></div>
    <?php $folderToday = (new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d'); $folderDb = rl_db(); $dateFolders = []; if ($folderDb) { $folderSql = 'SELECT invoice_date, COUNT(*) AS invoice_count FROM invoices WHERE invoice_date < :today'; $folderParams = ['today' => $folderToday]; if (!rl_admin_is_head_office()) { $folderSql .= ' AND COALESCE(branch_slug, "head-office") = :branch_slug'; $folderParams['branch_slug'] = rl_admin_branch_slug(); } elseif ($branchFilter !== '') { $folderSql .= ' AND COALESCE(branch_slug, "head-office") = :branch_slug'; $folderParams['branch_slug'] = $branchFilter; } $folderSql .= ' GROUP BY invoice_date ORDER BY invoice_date DESC'; $folderStmt = $folderDb->prepare($folderSql); $folderStmt->execute($folderParams); $dateFolders = $folderStmt->fetchAll(); } ?>
    <div class="mb-3"><button type="button" class="btn btn-sm btn-outline-primary js-invoice-date" data-date="<?php echo rl_h($folderToday); ?>">Today</button> <button type="button" class="btn btn-sm btn-outline-secondary js-invoice-date" data-date="">All dates</button></div>
    <?php $monthFolders = []; foreach ($dateFolders as $folder) { $monthFolders[substr((string) $folder['invoice_date'], 0, 7)][] = $folder; } ?>
    <details class="mb-3"><summary>Previous months (<?php echo count($monthFolders); ?>)</summary><div class="mt-2"><?php foreach ($monthFolders as $month => $folders): ?><details class="mb-2"><summary><?php echo rl_h(date('F Y', strtotime($month . '-01'))); ?> (<?php echo array_sum(array_column($folders, 'invoice_count')); ?> invoices)</summary><div class="d-flex flex-wrap gap-2 mt-2"><?php foreach ($folders as $folder): ?><button type="button" class="btn btn-sm btn-outline-secondary js-invoice-date" data-date="<?php echo rl_h((string) $folder['invoice_date']); ?>">&#128193; <?php echo rl_h((string) $folder['invoice_date']); ?> (<?php echo (int) $folder['invoice_count']; ?>)</button><?php endforeach; ?></div></details><?php endforeach; ?></div></details>
    <div id="invoiceListResults"><?php rl_invoice_list_fragment($invoices, $total, $page, $pageCount); ?></div>
</section>
<dialog id="testingReportDialog" aria-labelledby="testingReportDialogTitle" style="border:0;border-radius:12px;padding:24px;box-shadow:0 12px 50px rgba(0,0,0,.25)">
    <h2 id="testingReportDialogTitle" class="h5">Testing Report</h2>
    <p>Choose an action for this invoice's testing reports.</p>
    <p id="testingReportMissing" hidden>No reports are linked yet. Print creates reports using defaults; check the details and test results before use.</p>
    <div class="d-flex flex-wrap gap-2">
        <a id="testingReportPrint" class="btn btn-success" target="_blank" rel="noopener">Print All</a>
        <form id="testingReportCreatePrint" method="post" target="_blank" hidden><?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="print_testing_report"><input type="hidden" name="invoice_id" id="testingReportInvoiceId"><button class="btn btn-success" type="submit">Print All</button></form>
        <a id="testingReportEdit" class="btn btn-primary">Edit</a>
        <form method="post">
            <?php echo rl_csrf_field(); ?>
            <input type="hidden" name="action" value="repair_testing_reports">
            <button class="btn btn-outline-primary" name="invoice_id" id="repairTestingReports">Match reports to invoice items</button>
        </form>
        <button type="button" class="btn btn-outline-secondary" id="testingReportClose">Cancel</button>
    </div>
</dialog>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function(){
  var reportDialog=document.getElementById('testingReportDialog'), reportPrint=document.getElementById('testingReportPrint'), reportEdit=document.getElementById('testingReportEdit');
  document.getElementById('invoiceListResults').addEventListener('click', function(event) {
    var button = event.target.closest('.js-testing-report');
    if (!button) return;
    var count = Number(button.dataset.reportCount);
    reportPrint.style.display = count ? '' : 'none';
    if (count) reportPrint.href = button.dataset.printUrl;
    else reportPrint.removeAttribute('href');
    document.getElementById('testingReportCreatePrint').hidden = count > 0;
    document.getElementById('testingReportInvoiceId').value = button.dataset.invoiceId;
    document.getElementById('testingReportMissing').hidden = count > 0;
    reportEdit.textContent = count > 1 ? 'View ' + count + ' Reports' : (count ? 'Edit Report' : 'New Report');
    reportEdit.href = button.dataset.editUrl;
    var repair = document.getElementById('repairTestingReports');
    repair.form.hidden = button.dataset.needsMatch !== '1';
    repair.value = button.dataset.invoiceId;
    reportDialog.showModal();
  });
  document.getElementById('testingReportClose').addEventListener('click',function(){reportDialog.close()});
  reportPrint.addEventListener('click',function(){reportDialog.close()});
  var input=document.getElementById('invoiceListSearch'), dateFrom=document.getElementById('invoiceDateFrom'), dateTo=document.getElementById('invoiceDateTo'), results=document.getElementById('invoiceListResults'), status=document.getElementById('invoiceListStatus'), timer, requestId=0;
  document.querySelectorAll('.js-invoice-date').forEach(function(button){button.addEventListener('click',function(){dateFrom.value=button.dataset.date;dateTo.value=button.dataset.date;load(1);});});
  function load(page){
    clearTimeout(timer); status.textContent='Searching...';
    var q=input.value.trim(), current=++requestId, url='invoice-list.php?fragment=1&view=<?php echo $reservationView ? 'reservation' : 'invoice'; ?>&branch=<?php echo rawurlencode($branchFilter); ?>&page='+(page||1)+'&q='+encodeURIComponent(q)+'&date_from='+encodeURIComponent(dateFrom.value)+'&date_to='+encodeURIComponent(dateTo.value);
    fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(response){if(!response.ok) throw new Error('Search failed'); return response.text();}).then(function(html){if(current!==requestId) return; results.innerHTML=html; status.textContent='Updated just now'; results.querySelectorAll('[data-invoice-page]').forEach(function(button){button.addEventListener('click',function(){load(button.getAttribute('data-invoice-page'));});});}).catch(function(){if(current===requestId) status.textContent='Unable to update results. Please try again.';});
  }
  input.addEventListener('input',function(){if(input.value.trim()){dateFrom.value='';dateTo.value='';} clearTimeout(timer); timer=setTimeout(function(){load(1);},220);});
  dateFrom.addEventListener('change',function(){load(1);});
  dateTo.addEventListener('change',function(){load(1);});
  results.querySelectorAll('[data-invoice-page]').forEach(function(button){button.addEventListener('click',function(){load(button.getAttribute('data-invoice-page'));});});
})();
</script>
<?php
$adminFooter = __DIR__ . '/partials/bottom.php';
if (!is_file($adminFooter)) {
    $adminFooter = __DIR__ . '/partials/footer.php';
}
if (is_file($adminFooter)) {
    require $adminFooter;
}
?>
