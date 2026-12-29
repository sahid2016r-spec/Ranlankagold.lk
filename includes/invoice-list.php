<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$deleteError = '';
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
$dateFrom = (string) ($_GET['date_from'] ?? '');
$dateTo = (string) ($_GET['date_to'] ?? '');
foreach (['dateFrom', 'dateTo'] as $dateField) {
    $date = DateTime::createFromFormat('!Y-m-d', $$dateField);
    if (!$date || $date->format('Y-m-d') !== $$dateField) { $$dateField = ''; }
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$invoicePage = rl_invoices_page($search, $page, $perPage, $dateFrom, $dateTo);
$invoices = $invoicePage['rows'] ?? $invoicePage['invoices'] ?? $invoicePage['items'] ?? $invoicePage['results'] ?? [];
$total = (int) ($invoicePage['total'] ?? count($invoices));
$pageCount = max(1, (int) ($invoicePage['pages'] ?? $invoicePage['total_pages'] ?? ceil($total / $perPage)));

function rl_invoice_list_fragment(array $invoices, int $total, int $page, int $pageCount): void
{
    global $search, $dateFrom, $dateTo;
    ?>
    <div class="invoice-list-meta" aria-live="polite">
        <span><?php echo (int) $total; ?> invoice<?php echo $total === 1 ? '' : 's'; ?> found</span>
        <span><?php echo $total ? 'Page ' . $page . ' of ' . $pageCount : 'Try another search'; ?></span>
    </div>
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Total</th><th>WhatsApp</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$invoices): ?>
                <tr><td colspan="6" class="text-center py-5 text-muted">No invoices match your search.</td></tr>
            <?php else: foreach ($invoices as $invoice): ?>
                <?php
                $shareToken = rl_invoice_public_token((int) ($invoice['id'] ?? 0));
                $goldTestingReport = rl_gold_testing_report_for_invoice((int) ($invoice['id'] ?? 0));
                $publicInvoiceUrl = rtrim((string) rl_setting('canonical_url', 'https://ranlankagold.lk'), '/') . '/admin/invoices.php?public_token=' . rawurlencode($shareToken);
                $customerPhone = (string) ($invoice['customer_phone'] ?? '');
                $customerDigits = preg_replace('/\D+/', '', $customerPhone);
                if (strpos($customerDigits, '00') === 0) { $customerDigits = substr($customerDigits, 2); }
                if (strpos($customerDigits, '0') === 0) { $customerDigits = '94' . substr($customerDigits, 1); }
                elseif (strlen($customerDigits) === 9 && strpos($customerDigits, '7') === 0) { $customerDigits = '94' . $customerDigits; }
                $whatsappMessage = 'Hello ' . (string) ($invoice['customer_name'] ?? '') . ",\n\nYour Ran Lanka invoice " . (string) ($invoice['invoice_number'] ?? '') . ' is ready.' . "\nTotal: LKR " . number_format((float) ($invoice['total'] ?? 0), 2) . "\nView and download the PDF here: " . $publicInvoiceUrl;
                $whatsappUrl = preg_match('/^[1-9][0-9]{7,14}$/', $customerDigits) ? 'https://wa.me/' . $customerDigits . '?text=' . rawurlencode($whatsappMessage) : '';
                ?>
                <tr>
                    <td><strong><?php echo rl_h((string) ($invoice['invoice_number'] ?? '')); ?></strong></td>
                    <td><?php echo rl_h((string) ($invoice['invoice_date'] ?? '')); ?></td>
                    <td><?php echo rl_h((string) ($invoice['customer_name'] ?? '')); ?><br><small class="text-muted"><?php echo rl_h((string) ($invoice['customer_phone'] ?? '')); ?><?php if (!empty($invoice['customer_phone_alt'])): ?><br><?php echo rl_h((string) $invoice['customer_phone_alt']); ?><?php endif; ?></small></td>
                    <td>LKR <?php echo number_format((float) ($invoice['total'] ?? 0), 2); ?></td>
                    <td><?php if ($whatsappUrl !== ''): ?><a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="<?php echo rl_h($whatsappUrl); ?>"><i class="bi bi-whatsapp"></i> Send PDF</a><?php else: ?><span class="text-muted small">No phone</span><?php endif; ?></td>
                    <td><div class="invoice-list-actions">
                        <a class="btn btn-sm btn-outline-primary" target="_blank" href="invoices.php?action=print&amp;invoice_id=<?php echo (int) $invoice['id']; ?>"><i class="bi bi-printer"></i> Print</a>
                        <?php if ($goldTestingReport): ?><button type="button" class="btn btn-sm btn-outline-success js-testing-report" data-print-url="../gold-testing-report.php?token=<?php echo rl_h(rawurlencode((string) $goldTestingReport['public_token'])); ?>&amp;print=1" data-edit-url="gold-testing-reports.php?action=edit&amp;id=<?php echo (int) $goldTestingReport['id']; ?>"><i class="bi bi-patch-check"></i> Testing Report</button><?php else: ?><a class="btn btn-sm btn-outline-secondary" href="gold-testing-reports.php?invoice_id=<?php echo (int) $invoice['id']; ?>"><i class="bi bi-patch-check"></i> Testing Reports</a><?php endif; ?>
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
.invoice-list-toolbar{display:flex;align-items:end;justify-content:space-between;gap:16px;flex-wrap:wrap}.invoice-list-search{position:relative;flex:1;min-width:280px}.invoice-list-search input{padding-right:42px}.invoice-list-search i{position:absolute;right:14px;bottom:12px;color:#8d7180}.invoice-list-status{font-size:12px;color:#8d7180;min-height:18px}.invoice-list-meta{display:flex;justify-content:space-between;gap:12px;padding:14px 2px;color:#735d69;font-size:13px}.invoice-list-actions{display:flex;flex-wrap:wrap;gap:6px}.invoice-list-pagination{display:flex;gap:6px;justify-content:center;padding:18px 0 4px}
</style>
<section class="admin-section-card">
    <?php if ($deleteError !== ''): ?><div class="alert alert-danger"><?php echo rl_h($deleteError); ?></div><?php endif; ?>
    <div class="admin-section-head"><div><h2>Invoice List</h2><p>Results update automatically while you type. This page does not refresh.</p></div><div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-secondary" href="gold-testing-reports.php"><i class="bi bi-patch-check me-1"></i> Gold Testing Reports</a><a class="btn btn-primary" href="invoices.php"><i class="bi bi-plus-lg me-1"></i> Create Invoice</a></div></div>
    <div class="invoice-list-toolbar mb-3"><label class="invoice-list-search mb-0" for="invoiceListSearch"><span class="visually-hidden">Search invoices</span><input class="form-control" id="invoiceListSearch" type="search" value="<?php echo rl_h($search); ?>" placeholder="Type invoice number, customer, phone, email or ID" autocomplete="off"><i class="bi bi-search" aria-hidden="true"></i></label><label class="mb-0">From date<input class="form-control" id="invoiceDateFrom" type="date" value="<?php echo rl_h($dateFrom); ?>"></label><label class="mb-0">To date<input class="form-control" id="invoiceDateTo" type="date" value="<?php echo rl_h($dateTo); ?>"></label><div class="invoice-list-status" id="invoiceListStatus" aria-live="polite">Ready</div></div>
    <div id="invoiceListResults"><?php rl_invoice_list_fragment($invoices, $total, $page, $pageCount); ?></div>
</section>
<dialog id="testingReportDialog" aria-labelledby="testingReportDialogTitle" style="border:0;border-radius:12px;padding:24px;box-shadow:0 12px 50px rgba(0,0,0,.25)">
    <h2 id="testingReportDialogTitle" class="h5">Testing Report</h2>
    <p>Choose an action for this testing report.</p>
    <div class="d-flex flex-wrap gap-2">
        <a id="testingReportPrint" class="btn btn-success" target="_blank" rel="noopener">Print</a>
        <a id="testingReportEdit" class="btn btn-primary">Edit</a>
        <button type="button" class="btn btn-outline-secondary" id="testingReportClose">Cancel</button>
    </div>
</dialog>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function(){
  var reportDialog=document.getElementById('testingReportDialog'), reportPrint=document.getElementById('testingReportPrint'), reportEdit=document.getElementById('testingReportEdit');
  document.getElementById('invoiceListResults').addEventListener('click',function(event){var button=event.target.closest('.js-testing-report');if(!button)return;reportPrint.href=button.dataset.printUrl;reportEdit.href=button.dataset.editUrl;reportDialog.showModal()});
  document.getElementById('testingReportClose').addEventListener('click',function(){reportDialog.close()});
  reportPrint.addEventListener('click',function(){reportDialog.close()});
  var input=document.getElementById('invoiceListSearch'), dateFrom=document.getElementById('invoiceDateFrom'), dateTo=document.getElementById('invoiceDateTo'), results=document.getElementById('invoiceListResults'), status=document.getElementById('invoiceListStatus'), timer, requestId=0;
  function load(page){
    clearTimeout(timer); status.textContent='Searching...';
    var q=input.value.trim(), current=++requestId, url='invoice-list.php?fragment=1&page='+(page||1)+'&q='+encodeURIComponent(q)+'&date_from='+encodeURIComponent(dateFrom.value)+'&date_to='+encodeURIComponent(dateTo.value);
    fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(response){if(!response.ok) throw new Error('Search failed'); return response.text();}).then(function(html){if(current!==requestId) return; results.innerHTML=html; status.textContent='Updated just now'; results.querySelectorAll('[data-invoice-page]').forEach(function(button){button.addEventListener('click',function(){load(button.getAttribute('data-invoice-page'));});});}).catch(function(){if(current===requestId) status.textContent='Unable to update results. Please try again.';});
  }
  input.addEventListener('input',function(){clearTimeout(timer); timer=setTimeout(function(){load(1);},220);});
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
