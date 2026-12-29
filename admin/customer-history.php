<?php
require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/call_center.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$db = rl_db();
if (!$db) {
    http_response_code(503);
    exit('Database connection is required.');
}

function rl_ch_table_exists(PDO $db, string $table): bool
{
    try {
        return (bool) $db->query('SHOW TABLES LIKE ' . $db->quote($table))->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function rl_ch_digits(string $value): string
{
    return preg_replace('/\D+/', '', $value) ?? '';
}

function rl_ch_match_sql(array $columns, string $query, string $digits): array
{
    $parts = [];
    $params = [];
    $index = 0;
    foreach ($columns as $column) {
        $safe = preg_replace('/[^A-Za-z0-9_]/', '', $column);
        if ($query !== '') {
            $key = ':q' . $index++;
            $parts[] = "`{$safe}` LIKE {$key}";
            $params[$key] = '%' . $query . '%';
        }
        if ($digits !== '' && strlen($digits) >= 3) {
            $key = ':d' . $index++;
            $parts[] = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(`{$safe}`, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') LIKE {$key}";
            $params[$key] = '%' . $digits . '%';
        }
    }
    return [$parts ? '(' . implode(' OR ', $parts) . ')' : '1=1', $params];
}

function rl_ch_fetch(PDO $db, string $table, array $columns, string $dateColumn, string $select, string $query, string $digits): array
{
    if (!rl_ch_table_exists($db, $table)) {
        return [];
    }
    [$where, $params] = rl_ch_match_sql($columns, $query, $digits);
    $sql = "SELECT {$select} FROM `{$table}` WHERE {$where} ORDER BY `{$dateColumn}` DESC, id DESC";
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function rl_ch_money($amount): string
{
    return 'LKR ' . number_format((float) $amount, 2);
}

$search = trim((string) ($_GET['q'] ?? ''));
$digits = rl_ch_digits($search);
$searched = true;
$notice = '';
$events = [];

if ($searched && $search !== '' && strlen($search) < 3 && strlen($digits) < 3) {
    $notice = 'Enter at least 3 letters or 3 phone digits to search customer history.';
} elseif ($searched) {
    foreach (rl_ch_fetch($db, 'call_center_calls', ['customer_name', 'phone', 'description', 'remarks', 'branch_name'], 'call_date',
        'id, call_date, call_time, customer_name, phone, description, remarks, branch_name, outcome, visiting, visit_date, callback_date, callback_status, agent_name, updated_at',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['call_date'] . ' ' . (string) ($row['call_time'] ?? '00:00:00'),
            'type' => 'Call Center',
            'title' => trim((string) ($row['customer_name'] ?: $row['phone'] ?: 'Customer call')),
            'contact' => (string) $row['phone'],
            'amount' => '',
            'status' => ucwords((string) ($row['outcome'] ?? '')),
            'details' => trim('Branch: ' . (string) ($row['branch_name'] ?? '') . "\n" . 'Conversation: ' . (string) ($row['description'] ?? '') . "\n" . 'Remarks: ' . (string) ($row['remarks'] ?? '') . "\n" . (!empty($row['callback_date']) ? 'Callback: ' . (string) $row['callback_date'] . ' (' . (string) $row['callback_status'] . ')' : '')),
            'link' => 'call-center-edit.php?id=' . (int) $row['id'],
        ];
    }

    foreach (rl_ch_fetch($db, 'customer_inquiries', ['inquiry_code', 'full_name', 'phone', 'email', 'service_type', 'branch_name', 'item_summary'], 'created_at',
        'id, inquiry_code, full_name, phone, email, service_type, branch_name, item_summary, status_label, admin_note, created_at, updated_at',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['created_at'],
            'type' => 'Tracked Request',
            'title' => (string) $row['full_name'] . ' - ' . (string) $row['inquiry_code'],
            'contact' => trim((string) $row['phone'] . ' ' . (string) $row['email']),
            'amount' => '',
            'status' => ucwords(str_replace('_', ' ', (string) $row['status_label'])),
            'details' => trim('Service: ' . (string) $row['service_type'] . "\n" . 'Branch: ' . (string) $row['branch_name'] . "\n" . 'Item: ' . (string) $row['item_summary'] . "\n" . 'Admin note: ' . (string) $row['admin_note']),
            'link' => 'customer-inquiries.php?q=' . rawurlencode((string) $row['inquiry_code']),
        ];
    }

    foreach (rl_ch_fetch($db, 'contact_messages', ['full_name', 'phone', 'email', 'subject', 'message'], 'created_at',
        'id, full_name, phone, email, subject, message, workflow_stage, priority_level, is_reviewed, is_archived, admin_reply_note, created_at',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['created_at'],
            'type' => 'Contact Message',
            'title' => (string) $row['full_name'] . ' - ' . (string) $row['subject'],
            'contact' => trim((string) $row['phone'] . ' ' . (string) $row['email']),
            'amount' => '',
            'status' => !empty($row['is_archived']) ? 'Archived' : (!empty($row['is_reviewed']) ? 'Reviewed' : 'Inbox'),
            'details' => trim('Priority: ' . (string) $row['priority_level'] . "\n" . 'Stage: ' . (string) $row['workflow_stage'] . "\n" . 'Message: ' . (string) $row['message'] . "\n" . 'Admin note: ' . (string) $row['admin_reply_note']),
            'link' => 'messages.php?q=' . rawurlencode((string) $row['phone']),
        ];
    }

    foreach (rl_ch_fetch($db, 'valuation_reports', ['report_number', 'customer_name', 'customer_phone', 'customer_id_number', 'passport_number', 'customer_address'], 'report_date',
        'id, report_number, report_date, customer_name, customer_phone, customer_address, customer_id_number, passport_number, bank_name, bank_account_number, total_weight, total_value, purpose, remarks, updated_at',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['report_date'],
            'type' => 'Valuation Report',
            'customer_name' => (string) $row['customer_name'],
            'customer_phone' => (string) $row['customer_phone'],
            'title' => (string) $row['customer_name'] . ' - ' . (string) $row['report_number'],
            'contact' => (string) $row['customer_phone'],
            'amount' => rl_ch_money($row['total_value'] ?? 0),
            'status' => (string) ($row['purpose'] ?? 'Valuation'),
            'details' => trim('Address: ' . (string) $row['customer_address'] . "\nPassport: " . (string) $row['passport_number'] . "\nBank: " . (string) $row['bank_name'] . "\nAccount: " . (string) $row['bank_account_number'] . "\nWeight: " . number_format((float) ($row['total_weight'] ?? 0), 3) . " g\n" . 'ID: ' . (string) ($row['customer_id_number'] ?? '') . "\n" . 'Remarks: ' . (string) ($row['remarks'] ?? '')),
            'link' => 'valuations.php?action=edit&id=' . (int) $row['id'],
        ];
    }

    foreach (rl_ch_fetch($db, 'gold_testing_reports', ['report_number', 'customer_name', 'item_name', 'serial_number', 'remarks'], 'tested_at',
        'id, report_number, public_token, customer_name, item_name, weight_grams, serial_number, tested_at, average_karat, average_ppt, touch_result, remarks',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['tested_at'],
            'type' => 'Gold Testing',
            'title' => (string) $row['customer_name'] . ' - ' . (string) $row['report_number'],
            'contact' => (string) $row['serial_number'],
            'amount' => '',
            'status' => number_format((float) ($row['average_karat'] ?? 0), 2) . ' KT',
            'details' => trim('Item: ' . (string) $row['item_name'] . "\n" . 'Weight: ' . number_format((float) ($row['weight_grams'] ?? 0), 3) . " g\n" . 'Touch result: ' . (string) ($row['touch_result'] ?? '') . "\n" . 'Remarks: ' . (string) ($row['remarks'] ?? '')),
            'link' => 'gold-testing-reports.php?action=edit&id=' . (int) $row['id'],
        ];
    }

    foreach (rl_ch_fetch($db, 'invoices', ['invoice_number', 'customer_name', 'customer_phone', 'customer_phone_alt', 'customer_address', 'customer_email', 'customer_id_number', 'item_description'], 'invoice_date',
        'id, invoice_number, invoice_date, customer_name, customer_phone, customer_phone_alt, customer_address, customer_email, customer_id_number, item_description, total, paid_amount, balance_amount, payment_type, updated_at',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['invoice_date'],
            'type' => 'Invoice',
            'customer_name' => (string) $row['customer_name'],
            'customer_phone' => (string) $row['customer_phone'],
            'title' => (string) $row['customer_name'] . ' - ' . (string) $row['invoice_number'],
            'contact' => trim((string) $row['customer_phone'] . ' ' . (string) $row['customer_email']),
            'amount' => rl_ch_money($row['total'] ?? 0),
            'status' => 'Paid ' . rl_ch_money($row['paid_amount'] ?? 0) . ' / Balance ' . rl_ch_money($row['balance_amount'] ?? 0),
            'details' => trim('Address: ' . (string) $row['customer_address'] . "\nOther phone: " . (string) $row['customer_phone_alt'] . "\nPayment: " . (string) $row['payment_type'] . "\n" . 'ID: ' . (string) $row['customer_id_number'] . "\n" . 'Items: ' . (string) $row['item_description']),
            'link' => 'invoices.php?action=edit&invoice_id=' . (int) $row['id'],
        ];
    }

    foreach (rl_ch_fetch($db, 'bills', ['bill_number', 'customer_name', 'customer_phone', 'customer_address', 'notes'], 'bill_date',
        'id, bill_number, bill_date, customer_name, customer_phone, customer_address, total, paid_amount, balance_amount, payment_method, payment_status, status, notes, updated_at',
        $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['bill_date'],
            'type' => 'Bill',
            'customer_name' => (string) $row['customer_name'],
            'customer_phone' => (string) $row['customer_phone'],
            'title' => (string) $row['customer_name'] . ' - ' . (string) $row['bill_number'],
            'contact' => (string) $row['customer_phone'],
            'amount' => rl_ch_money($row['total'] ?? 0),
            'status' => ucwords((string) $row['payment_status']) . ' / ' . ucwords((string) $row['status']),
            'details' => trim('Address: ' . (string) $row['customer_address'] . "\nPayment: " . (string) $row['payment_method'] . "\n" . 'Paid: ' . rl_ch_money($row['paid_amount'] ?? 0) . "\n" . 'Balance: ' . rl_ch_money($row['balance_amount'] ?? 0) . "\n" . 'Notes: ' . (string) $row['notes']),
            'link' => 'bills.php?edit=' . (int) $row['id'],
        ];
    }
    foreach (rl_ch_fetch($db, 'gem_sell_invoices', ['invoice_number', 'customer_name', 'customer_phone', 'customer_address'], 'invoice_date',
        'id, invoice_number, invoice_date, customer_name, customer_phone, customer_address, total, paid_amount, balance_amount, payment_method, payment_status, status, notes', $search, $digits) as $row) {
        $events[] = [
            'date' => (string) $row['invoice_date'], 'type' => 'Gem Invoice',
            'customer_name' => (string) $row['customer_name'],
            'customer_phone' => (string) $row['customer_phone'],
            'title' => (string) $row['customer_name'] . ' - ' . (string) $row['invoice_number'],
            'contact' => (string) $row['customer_phone'], 'amount' => rl_ch_money($row['total']),
            'status' => ucwords((string) $row['payment_status']) . ' / ' . ucwords((string) $row['status']),
            'details' => 'Address: ' . (string) $row['customer_address'] . "\nPayment: " . (string) $row['payment_method'] . "\nPaid: " . rl_ch_money($row['paid_amount']) . "\nBalance: " . rl_ch_money($row['balance_amount']) . "\nNotes: " . (string) $row['notes'],
            'link' => 'gem-sell-invoices.php?edit=' . (int) $row['id'],
        ];
    }
}

// A customer is matched by name AND phone, never by a partial search term.
// Missing phones stay separate from records with a phone until staff confirm them.
function rl_ch_customer_key(string $name, string $phone): string
{
    $name = preg_replace('/\s+/u', ' ', trim($name));
    $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    $phone = rl_ch_digits($phone);
    if (strlen($phone) === 11 && substr($phone, 0, 2) === '94') $phone = '0' . substr($phone, 2);
    if (strlen($phone) === 13 && substr($phone, 0, 4) === '0094') $phone = '0' . substr($phone, 4);
    return hash('sha256', $name . "\n" . $phone);
}
$customers = [];
foreach ($events as &$event) {
    if (!isset($event['customer_name'])) continue;
    $key = rl_ch_customer_key($event['customer_name'], $event['customer_phone']);
    $event['customer_key'] = $key;
    if (!isset($customers[$key])) {
        $customers[$key] = ['name' => $event['customer_name'], 'phone' => $event['customer_phone'], 'counts' => [], 'latest' => ''];
    }
    $customers[$key]['counts'][$event['type']] = ($customers[$key]['counts'][$event['type']] ?? 0) + 1;
    if ($event['date'] > $customers[$key]['latest']) $customers[$key]['latest'] = $event['date'];
}
unset($event);
$sortOptions = [
    'name' => ['Customer Name (A–Z)', '', 'asc'],
    'invoice_desc' => ['Most Invoices', 'Invoice', 'desc'],
    'invoice_asc' => ['Fewest Invoices', 'Invoice', 'asc'],
    'bill_desc' => ['Most Bills', 'Bill', 'desc'],
    'bill_asc' => ['Fewest Bills', 'Bill', 'asc'],
    'valuation_desc' => ['Most Valuation Reports', 'Valuation Report', 'desc'],
    'valuation_asc' => ['Fewest Valuation Reports', 'Valuation Report', 'asc'],
    'gem_desc' => ['Most Gem Invoices', 'Gem Invoice', 'desc'],
    'gem_asc' => ['Fewest Gem Invoices', 'Gem Invoice', 'asc'],
    'total_desc' => ['Most Total Documents', '*', 'desc'],
    'total_asc' => ['Fewest Total Documents', '*', 'asc'],
];
$sort = (string) ($_GET['sort'] ?? 'name');
if (!isset($sortOptions[$sort])) $sort = 'name';
[, $sortType, $sortDirection] = $sortOptions[$sort];
uasort($customers, static function (array $a, array $b) use ($sortType, $sortDirection): int {
    if ($sortType !== '') {
        $aCount = $sortType === '*' ? array_sum($a['counts']) : ($a['counts'][$sortType] ?? 0);
        $bCount = $sortType === '*' ? array_sum($b['counts']) : ($b['counts'][$sortType] ?? 0);
        $comparison = $sortDirection === 'desc' ? $bCount <=> $aCount : $aCount <=> $bCount;
        if ($comparison !== 0) return $comparison;
    }
    return strcasecmp($a['name'], $b['name']);
});
$selectedCustomer = (string) ($_GET['customer'] ?? '');
$customer = $customers[$selectedCustomer] ?? null;
$events = $customer ? array_values(array_filter($events, static function (array $event) use ($selectedCustomer): bool {
    return ($event['customer_key'] ?? '') === $selectedCustomer;
})) : [];
$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');
foreach ([$from, $to] as $dateFilter) {
    if ($dateFilter !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateFilter) || date('Y-m-d', strtotime($dateFilter)) !== $dateFilter)) {
        $notice = 'Enter valid From and To dates.';
    }
}
if ($from !== '' && $to !== '' && $from > $to) $notice = 'From date must be before To date.';
$events = $notice !== '' ? [] : array_values(array_filter($events, static function (array $event) use ($from, $to): bool {
    $day = substr($event['date'], 0, 10);
    return ($from === '' || $day >= $from) && ($to === '' || $day <= $to);
}));
usort($events, static function (array $a, array $b): int {
    return strcmp((string) $b['date'], (string) $a['date']);
});

$sourceCounts = [];
$phoneSet = [];
$names = [];
foreach ($events as $event) {
    $sourceCounts[$event['type']] = ($sourceCounts[$event['type']] ?? 0) + 1;
    $phoneContact = preg_replace('/\S+@\S+/', '', (string) $event['contact']);
    $digitsFound = rl_ch_digits($phoneContact);
    if ($event['type'] !== 'Gold Testing' && $digitsFound !== '') {
        $phoneSet[$digitsFound] = true;
    }
    $name = trim((string) preg_replace('/\s+-\s+.*$/', '', (string) $event['title']));
    if ($name !== '') {
        $names[$name] = true;
    }
}

if (($_GET['export'] ?? '') === 'csv' && $notice === '' && $customer) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="customer-history.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Date', 'Source', 'Customer / Document', 'Contact', 'Value', 'Status', 'Details']);
    foreach ($events as $event) {
        $cells = [];
        foreach (['date', 'type', 'title', 'contact', 'amount', 'status', 'details'] as $key) {
            $value = (string) $event[$key];
            $cells[] = preg_match('/^[\s]*[=+@-]/u', $value) ? "'" . $value : $value;
        }
        fputcsv($output, $cells);
    }
    fclose($output);
    exit;
}
if (($_GET['export'] ?? '') === 'print' && $notice === '' && $customer) {
    header('Cache-Control: no-store');
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><title>Customer History Report</title>
    <style>body{font:12px Arial,sans-serif;color:#222;margin:24px}h1{font-size:22px}article{border-bottom:1px solid #ccc;padding:12px 0;break-inside:avoid}h2{font-size:15px}.details{white-space:pre-line;overflow-wrap:anywhere}@page{size:A4;margin:14mm}@media print{.actions{display:none}}</style></head><body>
    <div class="actions"><button onclick="window.print()">Print / Save PDF</button></div>
    <h1>Ran Lanka — Customer History Report</h1>
    <p>Search: <?php echo rl_h($search !== '' ? $search : 'All customers'); ?> | From: <?php echo rl_h($from ?: 'All dates'); ?> | To: <?php echo rl_h($to ?: 'All dates'); ?><br>Generated: <?php echo rl_h(date('Y-m-d H:i')); ?> | Records: <?php echo count($events); ?></p>
    <h2><?php echo rl_h($customer['name']); ?></h2><p>Phone: <?php echo rl_h($customer['phone'] ?: 'Not recorded'); ?></p>
    <p>Valuation values are estimates; document values are not combined as sales revenue.</p>
    <?php foreach ($events as $event): ?><article><h2><?php echo rl_h($event['title']); ?></h2><p><?php echo rl_h($event['date'] . ' | ' . $event['type'] . ' | ' . $event['contact']); ?><br><?php echo rl_h($event['amount'] . ' | ' . $event['status']); ?></p><div class="details"><?php echo rl_h($event['details']); ?></div></article><?php endforeach; ?>
    <?php if (!$events): ?><p>No matching records.</p><?php endif; ?></body></html><?php
    exit;
}
$pageTitle = 'Customer History';
$pageSubtitle = 'Search one customer and see calls, inquiries, valuations, reports, invoices and bills together.';
$activeMenu = 'customer-history';
require __DIR__ . '/partials/top.php';
?>
<style<?php echo rl_csp_nonce_attr(); ?>>
.customer-history-hero{display:flex;justify-content:space-between;gap:18px;align-items:center;padding:22px;border-radius:18px;background:linear-gradient(135deg,#5a0336,#8f145b);color:#fff}.customer-history-hero h2{margin:0 0 6px;color:#fff}.customer-history-hero p{margin:0;color:rgba(255,255,255,.78)}.customer-history-search{display:grid;grid-template-columns:minmax(220px,1fr) auto;gap:10px;min-width:min(460px,100%)}.customer-history-search .form-control,.customer-history-search .btn{min-height:48px}.customer-history-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.customer-history-stat{padding:16px;border:1px solid #eadde4;border-radius:14px;background:#fff}.customer-history-stat span{display:block;color:#806070;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.customer-history-stat strong{display:block;margin-top:5px;color:#7a0649;font-size:24px}.customer-history-tags{display:flex;flex-wrap:wrap;gap:8px}.customer-history-tags span{padding:6px 10px;border-radius:999px;background:#f7e7ef;color:#6a073f;font-size:12px;font-weight:800}.customer-history-event{position:relative;padding:17px 17px 17px 24px;border:1px solid #eadde4;border-radius:16px;background:#fff;box-shadow:0 8px 22px rgba(56,27,43,.06)}.customer-history-event:before{content:"";position:absolute;left:0;top:18px;bottom:18px;width:5px;border-radius:999px;background:#7a0649}.customer-history-event-head{display:flex;justify-content:space-between;gap:12px}.customer-history-event h3{margin:0;font-size:17px;color:#4b032c}.customer-history-meta{display:flex;flex-wrap:wrap;gap:7px;margin:9px 0}.customer-history-meta span{padding:5px 8px;border-radius:8px;background:#f8f3f6;font-size:12px}.customer-history-details{white-space:pre-line;color:#51414a}.customer-history-empty{padding:35px 20px;text-align:center;border:1px dashed #d8bdca;border-radius:16px;background:#fff9fc}@media(max-width:900px){.customer-history-hero{align-items:stretch;flex-direction:column}.customer-history-search{grid-template-columns:1fr}.customer-history-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.customer-history-event-head{display:block}}@media(max-width:520px){.customer-history-stats{grid-template-columns:1fr}}
</style>
<section class="customer-history-hero mb-4">
  <div>
    <h2>Customer History</h2>
    <p>All invoice, bill, valuation and gem customers, plus earlier contacts. Search by phone, name, email, NIC/passport or document number.</p>
  </div>
  <form class="customer-history-search" method="get">
    <?php if ($customer): ?><input type="hidden" name="customer" value="<?php echo rl_h($selectedCustomer); ?>"><?php endif; ?>
    <label class="visually-hidden" for="customerHistorySearch">Search customer history</label>
    <input class="form-control" id="customerHistorySearch" name="q" value="<?php echo rl_h($search); ?>" placeholder="071..., customer name, NIC, invoice, report">
    <label>From <input class="form-control" type="date" name="from" value="<?php echo rl_h($from); ?>"></label>
    <label>To <input class="form-control" type="date" name="to" value="<?php echo rl_h($to); ?>"></label>
    <?php if (!$customer): ?>
    <label>Order Customers By
      <select class="form-control" name="sort">
        <?php foreach ($sortOptions as $value => $option): ?><option value="<?php echo rl_h($value); ?>"<?php echo $sort === $value ? ' selected' : ''; ?>><?php echo rl_h($option[0]); ?></option><?php endforeach; ?>
      </select>
    </label>
    <?php endif; ?>
    <button class="btn btn-admin-primary" type="submit"><i class="bi bi-search"></i> Search</button>
  </form>
</section>

<?php if ($notice !== ''): ?><div class="alert alert-warning"><?php echo rl_h($notice); ?></div><?php endif; ?>

<?php if (!$customer): ?>
<section class="admin-section-card">
  <div class="admin-section-head"><h2>Customers (<?php echo count($customers); ?>)</h2><p>Select a customer to see every saved invoice, bill, valuation and gem invoice.</p></div>
  <p class="text-muted">Records are grouped by matching name and phone. Different or missing phone numbers remain separate.</p>
  <div class="table-responsive"><table class="table admin-table"><thead><tr><th>Customer</th><th>Phone</th><th>Invoices</th><th>Bills</th><th>Valuations</th><th>Gem Invoices</th><th>Latest Record</th><th></th></tr></thead><tbody>
  <?php foreach ($customers as $key => $entry): ?><tr>
    <td><?php echo rl_h($entry['name']); ?></td><td><?php echo rl_h($entry['phone'] ?: 'Not recorded'); ?></td>
    <?php foreach (['Invoice', 'Bill', 'Valuation Report', 'Gem Invoice'] as $type): ?><td><?php echo (int) ($entry['counts'][$type] ?? 0); ?></td><?php endforeach; ?>
    <td><?php echo rl_h(substr($entry['latest'], 0, 10)); ?></td>
    <td><a class="btn btn-sm btn-outline-primary" href="?<?php echo rl_h(http_build_query(['customer' => $key])); ?>">View History</a></td>
  </tr><?php endforeach; ?>
  <?php if (!$customers): ?><tr><td colspan="8">No customers found.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<?php if ($customer && $notice === ''): ?>
<h2><?php echo rl_h($customer['name']); ?></h2>
<p>Phone: <?php echo rl_h($customer['phone'] ?: 'Not recorded'); ?> · <a href="customer-history.php">Back to All Customers</a></p>
<div class="customer-history-tags mb-3"><?php foreach (['Invoice', 'Bill', 'Valuation Report', 'Gem Invoice'] as $type): ?><span><?php echo rl_h($type); ?>: <?php echo (int) ($sourceCounts[$type] ?? 0); ?></span><?php endforeach; ?></div>
<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" target="_blank" rel="noopener" href="?<?php echo rl_h(http_build_query(['customer' => $selectedCustomer, 'from' => $from, 'to' => $to, 'export' => 'print'])); ?>">Print / Save PDF Report</a>
  <a class="btn btn-outline-secondary" href="?<?php echo rl_h(http_build_query(['customer' => $selectedCustomer, 'from' => $from, 'to' => $to, 'export' => 'csv'])); ?>">Download CSV</a>
</div>
<p class="text-muted">Showing this customer's saved documents. Check ID details where available.</p>
<section class="customer-history-stats mb-4">
  <div class="customer-history-stat"><span>Total Records</span><strong><?php echo count($events); ?></strong></div>
  <div class="customer-history-stat"><span>Sources Found</span><strong><?php echo count($sourceCounts); ?></strong></div>
  <div class="customer-history-stat"><span>Phone Matches</span><strong><?php echo count($phoneSet); ?></strong></div>
  <div class="customer-history-stat"><span>Names Found</span><strong><?php echo count($names); ?></strong></div>
</section>

<section class="admin-section-card mb-4">
  <div class="admin-section-head"><h2>Customer Match Summary</h2><p>Use this before calling the customer so staff can see earlier contact and payment history.</p></div>
  <div class="row g-3">
    <div class="col-md-6"><strong>Possible names</strong><div class="customer-history-tags mt-2"><?php foreach (array_slice(array_keys($names), 0, 12) as $name): ?><span><?php echo rl_h($name); ?></span><?php endforeach; ?><?php if (!$names): ?><span>No name found</span><?php endif; ?></div></div>
    <div class="col-md-6"><strong>Sources</strong><div class="customer-history-tags mt-2"><?php foreach ($sourceCounts as $source => $count): ?><span><?php echo rl_h($source); ?>: <?php echo (int) $count; ?></span><?php endforeach; ?><?php if (!$sourceCounts): ?><span>No source found</span><?php endif; ?></div></div>
  </div>
</section>

<section class="admin-section-card">
  <div class="admin-section-head"><h2>Full Customer Timeline</h2><p><?php echo count($events); ?> record(s) matched “<?php echo rl_h($search); ?>”.</p></div>
  <?php if (!$events): ?>
    <div class="customer-history-empty"><i class="bi bi-person-x fs-2 d-block mb-2"></i>No customer history found. Try phone digits, name, NIC/passport, invoice number, bill number, or report number.</div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($events as $event): ?>
      <article class="customer-history-event">
        <div class="customer-history-event-head">
          <div><h3><?php echo rl_h($event['title']); ?></h3><small><?php echo rl_h($event['date']); ?></small></div>
          <div class="text-md-end"><strong><?php echo rl_h($event['amount']); ?></strong><br><a class="btn btn-sm btn-outline-primary mt-1" href="<?php echo rl_h($event['link']); ?>">Open</a></div>
        </div>
        <div class="customer-history-meta"><span><?php echo rl_h($event['type']); ?></span><?php if ($event['status'] !== ''): ?><span><?php echo rl_h($event['status']); ?></span><?php endif; ?><?php if ($event['contact'] !== ''): ?><span><?php echo rl_h($event['contact']); ?></span><?php endif; ?></div>
        <?php if (trim((string) $event['details']) !== ''): ?><div class="customer-history-details"><?php echo rl_h($event['details']); ?></div><?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/partials/bottom.php'; ?>
