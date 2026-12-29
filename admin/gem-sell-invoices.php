<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$db = rl_db();
if (!$db) {
    throw new RuntimeException('Database connection is not available.');
}

$db->exec(
    'CREATE TABLE IF NOT EXISTS gem_sell_invoices (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      invoice_number VARCHAR(40) NOT NULL UNIQUE,
      invoice_date DATE NOT NULL,
      customer_name VARCHAR(150) NOT NULL,
      customer_phone VARCHAR(40) NULL,
      customer_address TEXT NULL,
      subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
      discount DECIMAL(12,2) NOT NULL DEFAULT 0,
      tax DECIMAL(12,2) NOT NULL DEFAULT 0,
      total DECIMAL(12,2) NOT NULL DEFAULT 0,
      paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
      cash_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
      card_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
      balance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
      payment_method VARCHAR(40) NOT NULL DEFAULT "cash",
      payment_status VARCHAR(20) NOT NULL DEFAULT "unpaid",
      notes TEXT NULL,
      status VARCHAR(20) NOT NULL DEFAULT "active",
      created_by_admin_id INT UNSIGNED NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_gem_sell_invoices_date (invoice_date),
      INDEX idx_gem_sell_invoices_customer (customer_name),
      INDEX idx_gem_sell_invoices_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
$db->exec(
    'CREATE TABLE IF NOT EXISTS gem_sell_invoice_items (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      invoice_id INT UNSIGNED NOT NULL,
      item_name VARCHAR(190) NOT NULL,
      weight VARCHAR(80) NULL,
      color VARCHAR(80) NULL,
      shape VARCHAR(80) NULL,
      dimensions VARCHAR(100) NULL,
      variety VARCHAR(100) NULL,
      species VARCHAR(100) NULL,
      certificate_number VARCHAR(100) NULL,
      image_path VARCHAR(255) NULL,
      quantity DECIMAL(10,3) NOT NULL DEFAULT 1,
      unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
      line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
      sort_order INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_gem_sell_invoice_items_invoice (invoice_id),
      CONSTRAINT fk_gem_sell_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES gem_sell_invoices(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$gemInvoiceColumns = [
    'cash_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER paid_amount',
    'card_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER cash_amount',
];
foreach ($gemInvoiceColumns as $column => $definition) {
    try {
        $db->exec('ALTER TABLE gem_sell_invoices ADD COLUMN ' . $column . ' ' . $definition);
    } catch (Throwable $ignored) {}
}

$gemInvoiceItemColumns = [
    'weight' => 'VARCHAR(80) NULL AFTER item_name',
    'color' => 'VARCHAR(80) NULL AFTER weight',
    'shape' => 'VARCHAR(80) NULL AFTER color',
    'dimensions' => 'VARCHAR(100) NULL AFTER shape',
    'variety' => 'VARCHAR(100) NULL AFTER dimensions',
    'species' => 'VARCHAR(100) NULL AFTER variety',
    'certificate_number' => 'VARCHAR(100) NULL AFTER species',
    'image_path' => 'VARCHAR(255) NULL AFTER certificate_number',
];
foreach ($gemInvoiceItemColumns as $column => $definition) {
    try {
        $db->exec('ALTER TABLE gem_sell_invoice_items ADD COLUMN ' . $column . ' ' . $definition);
    } catch (Throwable $ignored) {}
}

function rl_gem_invoice_upload_item_image(string $fieldName, int $index, string $existingPath = ''): string
{
    if (empty($_FILES[$fieldName]['name'][$index])) {
        return $existingPath;
    }
    $error = (int) ($_FILES[$fieldName]['error'][$index] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return $existingPath;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gem image upload failed. Please try again.');
    }
    $tmpName = (string) ($_FILES[$fieldName]['tmp_name'][$index] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Invalid gem image upload.');
    }
    $size = (int) ($_FILES[$fieldName]['size'][$index] ?? 0);
    if ($size > 8 * 1024 * 1024) {
        throw new RuntimeException('Gem image must be 8 MB or smaller.');
    }
    $original = (string) ($_FILES[$fieldName]['name'][$index] ?? '');
    $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($extension, $allowed, true)) {
        throw new RuntimeException('Only JPG, PNG, WEBP and GIF gem images are allowed.');
    }
    $uploadDir = __DIR__ . '/../uploads/gem-invoices';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Unable to create gem invoice upload folder.');
    }
    $fileName = 'gem-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $target = $uploadDir . '/' . $fileName;
    if (!move_uploaded_file($tmpName, $target)) {
        throw new RuntimeException('Unable to save gem image.');
    }
    return 'uploads/gem-invoices/' . $fileName;
}

function rl_gem_invoice_amount($value): float
{
    return max(0, (float) str_replace(',', '', trim((string) $value)));
}

function rl_gem_invoice_number(PDO $db): string
{
    $prefix = 'GSI-' . date('Ym') . '-';
    $statement = $db->prepare('SELECT invoice_number FROM gem_sell_invoices WHERE invoice_number LIKE :prefix ORDER BY id DESC LIMIT 1');
    $statement->execute(['prefix' => $prefix . '%']);
    $last = (string) ($statement->fetchColumn() ?: '');
    $sequence = $last !== '' ? ((int) substr($last, -4)) + 1 : 1;
    return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
}

function rl_gem_invoice_record(PDO $db, int $billId): ?array
{
    $statement = $db->prepare('SELECT * FROM gem_sell_invoices WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $billId]);
    $bill = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$bill) {
        return null;
    }
    $items = $db->prepare('SELECT * FROM gem_sell_invoice_items WHERE invoice_id = :invoice_id ORDER BY sort_order, id');
    $items->execute(['invoice_id' => $billId]);
    $bill['items'] = $items->fetchAll(PDO::FETCH_ASSOC);
    return $bill;
}

function rl_gem_invoice_money($amount): string
{
    return number_format((float) $amount, 2);
}

$printId = max(0, (int) ($_GET['print'] ?? 0));
if ($printId > 0) {
    $bill = rl_gem_invoice_record($db, $printId);
    if (!$bill) {
        http_response_code(404);
        exit('Bill not found.');
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo rl_h($bill['invoice_number']); ?> | Bill</title>
  <style>
    :root{--brand:#720541;--brand-dark:#4c022a;--gold:#d2aa32;--ink:#28232a;--muted:#746b72;--line:#e3d9df;--soft:#faf5f8}
    *{box-sizing:border-box}body{margin:0;background:#e9e6e8;font:13px "Segoe UI",Arial,sans-serif;color:var(--ink)}.bill{position:relative;width:210mm;min-height:277mm;margin:20px auto;padding:13mm 14mm 11mm;background:#fff;box-shadow:0 18px 50px rgba(42,19,32,.18);overflow:hidden}.bill::before{content:"";position:absolute;inset:0 0 auto;height:7px;background:linear-gradient(90deg,var(--brand-dark),var(--brand),var(--gold))}
    .head{display:grid;grid-template-columns:1fr auto;gap:28px;align-items:start;padding:8px 0 18px;border-bottom:1px solid var(--line)}.brand{display:grid;grid-template-columns:94px 1fr;gap:15px;align-items:center}.brand-logo{display:block;width:94px;height:94px;object-fit:cover;border-radius:50%;border:3px solid var(--gold);box-shadow:0 4px 14px rgba(90,3,54,.16)}.company-name{margin:0 0 6px;color:var(--brand);font-size:17px;font-weight:900;letter-spacing:0;white-space:nowrap}.company-subtitle{margin-bottom:8px;color:var(--gold);font-size:11px;font-weight:800;letter-spacing:.04em;white-space:nowrap}.head-office{line-height:1.5;color:var(--muted);font-size:11px}.head-office strong{color:var(--ink)}.head-office-address{font-weight:600}.company-contact{color:var(--brand);font-weight:800}.title{min-width:190px;text-align:right}.title-kicker{display:block;color:var(--muted);font-size:9px;font-weight:800;letter-spacing:.16em;text-transform:uppercase}.title h2{margin:2px 0 8px;color:var(--brand);font-size:36px;line-height:1;font-weight:900;letter-spacing:.06em}.bill-number{display:inline-block;padding:7px 10px;border-radius:7px;background:var(--soft);color:var(--brand);font-size:13px;font-weight:900}.bill-date{margin-top:7px;color:var(--muted);font-size:11px}
    .document-meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:18px 0}.meta-card{padding:13px 15px;border:1px solid var(--line);border-radius:10px;background:#fff}.meta-label{display:block;margin-bottom:5px;color:var(--muted);font-size:9px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}.meta-card strong{color:var(--brand);font-size:13px}.payment-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;background:#e9f7ef;color:#176b3a;font-size:10px;font-weight:900;text-transform:uppercase}.payment-pill.is-partial{background:#fff4d9;color:#8a5a00}.payment-pill.is-unpaid{background:#fbe9e9;color:#9b2929}.customer{margin:0 0 18px;padding:14px 16px;border:1px solid #e5d3dc;border-left:5px solid var(--brand);border-radius:9px;background:linear-gradient(135deg,#fff,var(--soft));line-height:1.55}.customer-label{display:block;margin-bottom:5px;color:var(--brand);font-size:9px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.customer-name{font-size:15px;font-weight:900}.customer-detail{color:var(--muted);font-size:11px}
    .items-title{display:flex;align-items:center;justify-content:space-between;margin:0 0 8px}.items-title strong{color:var(--brand);font-size:12px;text-transform:uppercase;letter-spacing:.08em}.items-title span{color:var(--muted);font-size:10px}table{width:100%;border-collapse:separate;border-spacing:0;overflow:hidden;border:1px solid var(--line);border-radius:9px}th,td{padding:9px 10px;text-align:left}th{border:0;background:var(--brand);color:#fff;font-size:9px;text-transform:uppercase;letter-spacing:.06em}td{border-bottom:1px solid #eee7eb;font-size:11px}tbody tr:nth-child(even){background:#fcf9fb}tbody tr:last-child td{border-bottom:0}.number{text-align:right}.item-name{font-weight:700;color:#382631}
    .summary-area{display:grid;grid-template-columns:1fr 310px;gap:24px;align-items:start;margin-top:17px}.notes{min-height:80px;padding:12px 14px;border:1px solid var(--line);border-radius:9px;color:var(--muted);font-size:11px;line-height:1.55}.notes strong{display:block;margin-bottom:5px;color:var(--ink)}.totals{width:100%;margin:0;padding:8px 12px;border:1px solid #dfd1d8;border-radius:10px;background:var(--soft)}.totals div{display:flex;justify-content:space-between;gap:12px;padding:6px 4px;color:var(--muted);font-size:11px}.totals div strong{color:var(--ink)}.totals .grand{margin:4px -4px;padding:10px 8px;border:0;border-radius:7px;background:var(--brand);color:#fff;font-size:15px;font-weight:900}.totals .grand span{color:#fff}.totals .balance{border-top:1px dashed #cdb8c3;color:var(--brand);font-weight:900}.totals .balance strong{color:var(--brand)}
    .terms{margin-top:20px;padding:11px 13px;border-radius:8px;background:#fafafa;color:#655d62;font-size:9px;line-height:1.45}.terms strong{display:block;margin-bottom:4px;color:var(--brand);font-size:10px}.gem-invoice-footer{display:flex;align-items:center;justify-content:space-between;margin-top:20px;padding-top:10px;border-top:1px solid var(--line);color:#8a8086;font-size:9px}.thank-you{color:var(--brand);font-weight:900;letter-spacing:.04em}.void-stamp{position:absolute;right:70px;top:145px;z-index:2;padding:9px 18px;border:4px solid #b82929;color:#b82929;font-size:28px;font-weight:900;letter-spacing:.1em;transform:rotate(-12deg);opacity:.75}
    .actions{display:flex;justify-content:center;gap:10px;margin:15px}.actions button,.actions a{display:inline-flex;align-items:center;justify-content:center;padding:10px 18px;border:0;border-radius:8px;background:var(--brand);color:#fff;text-decoration:none;font-weight:800;cursor:pointer}.actions a{background:#555}
    @page{size:A4 portrait;margin:0}@media print{html,body{width:210mm;margin:0;padding:0;background:#fff}.bill{width:210mm;min-height:297mm;margin:0;padding:12mm 14mm 10mm;box-shadow:none;font-size:13px;-webkit-print-color-adjust:exact;print-color-adjust:exact}.actions{display:none}.terms{break-inside:avoid}}
    @media screen and (max-width:800px){.bill{width:100%;min-height:0;margin:0;padding:22px 16px}.head{grid-template-columns:1fr}.title{text-align:left}.brand{grid-template-columns:78px 1fr}.brand-logo{width:78px;height:78px}.document-meta,.summary-area{grid-template-columns:1fr}.actions{position:sticky;top:0;z-index:5;margin:0;padding:10px;background:#fff}.title h2{font-size:29px}}
  </style>
</head>
<body>
  <div class="actions"><a href="gem-sell-invoices.php">Back to Gem Sell Invoices</a><button type="button" onclick="window.print()">Print / Save PDF</button></div>
  <article class="bill">
    <?php if ($bill['status'] === 'void'): ?><div class="void-stamp">VOID</div><?php endif; ?>
    <div class="head">
      <div class="brand">
        <img class="brand-logo" src="../assets/images/logo/ranlanka-logo.webp" alt="Ran Lanka Gold circular logo">
        <div>
          <div class="company-name">Ran Lanka Gem &amp; Jewellery (Pvt) Ltd</div>
          <div class="head-office">
            <span class="head-office-address">No. 123, McLaren&rsquo;s Building, (2nd Floor,)<br>Bauddhaloka Mawatha, Colombo 04, Sri Lanka.</span><br>
            <span class="company-contact">www.ranlanka.lk<br>0114 544 644 / 0711 714 714</span>
          </div>
        </div>
      </div>
      <div class="title">
        <span class="title-kicker">Gem Sale Document</span>
        <h2>GEM INVOICE</h2>
        <span class="bill-number"><?php echo rl_h($bill['invoice_number']); ?></span>
        <div class="bill-date">Issued: <?php echo rl_h(date('d M Y', strtotime($bill['invoice_date']))); ?></div>
      </div>
    </div>
    <div class="document-meta">
      <div class="meta-card"><span class="meta-label">Payment Method</span><strong><?php echo rl_h(ucwords(str_replace('_', ' ', $bill['payment_method']))); ?></strong></div>
      <div class="meta-card">
        <span class="meta-label">Payment Status</span>
        <span class="payment-pill<?php echo $bill['payment_status'] === 'partial' ? ' is-partial' : ($bill['payment_status'] === 'unpaid' ? ' is-unpaid' : ''); ?>"><?php echo rl_h($bill['payment_status']); ?></span>
      </div>
    </div>
    <div class="customer">
      <span class="customer-label">Sold To</span>
      <div class="customer-name"><?php echo rl_h($bill['customer_name']); ?></div>
      <div class="customer-detail">
        <?php if ($bill['customer_phone'] !== ''): ?><?php echo rl_h($bill['customer_phone']); ?><br><?php endif; ?>
        <?php echo nl2br(rl_h((string) $bill['customer_address'])); ?>
      </div>
    </div>
    <div class="items-title"><strong>Gem Sale Items</strong><span><?php echo count($bill['items']); ?> item(s)</span></div>
    <table>
      <thead><tr><th>#</th><th>Item</th><th class="number">Qty</th><th class="number">Unit Price</th><th class="number">Amount</th></tr></thead>
      <tbody>
      <?php foreach ($bill['items'] as $index => $item): ?>
        <tr>
          <td><?php echo $index + 1; ?></td>
                    <td class="item-name">
            <?php if (!empty($item['image_path'])): ?><img src="../<?php echo rl_h($item['image_path']); ?>" alt="Gem image" style="width:54px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #e3d9df;margin:0 8px 6px 0;vertical-align:middle"><?php endif; ?>
            <?php echo rl_h($item['item_name']); ?>
            <?php
              $gemDetails = [];
              foreach (['weight' => 'Weight', 'color' => 'Color', 'shape' => 'Shape', 'dimensions' => 'Dimensions', 'variety' => 'Variety', 'species' => 'Species', 'certificate_number' => 'Certificate'] as $field => $label) {
                  if (!empty($item[$field])) {
                      $gemDetails[] = $label . ': ' . $item[$field];
                  }
              }
            ?>
            <?php if ($gemDetails): ?><br><small><?php echo rl_h(implode(' | ', $gemDetails)); ?></small><?php endif; ?>
          </td>
          <td class="number"><?php echo rtrim(rtrim(number_format((float) $item['quantity'], 3), '0'), '.'); ?></td>
          <td class="number"><?php echo rl_gem_invoice_money($item['unit_price']); ?></td>
          <td class="number"><?php echo rl_gem_invoice_money($item['line_total']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="summary-area">
      <div class="notes"><strong>Notes</strong><?php echo trim((string) $bill['notes']) !== '' ? nl2br(rl_h((string) $bill['notes'])) : 'No additional notes.'; ?></div>
      <div class="totals">
        <div><span>Subtotal</span><strong>LKR <?php echo rl_gem_invoice_money($bill['subtotal']); ?></strong></div>
        <div><span>Discount</span><strong>- LKR <?php echo rl_gem_invoice_money($bill['discount']); ?></strong></div>
        <div><span>Tax</span><strong>LKR <?php echo rl_gem_invoice_money($bill['tax']); ?></strong></div>
        <div class="grand"><span>Grand Total</span><span>LKR <?php echo rl_gem_invoice_money($bill['total']); ?></span></div>
        <?php if ($bill['payment_method'] === 'cash_card'): ?>
        <div><span>Cash Paid</span><strong>LKR <?php echo rl_gem_invoice_money($bill['cash_amount'] ?? 0); ?></strong></div>
        <div><span>Card Paid</span><strong>LKR <?php echo rl_gem_invoice_money($bill['card_amount'] ?? 0); ?></strong></div>
        <?php endif; ?>
        <div><span>Amount Paid</span><strong>LKR <?php echo rl_gem_invoice_money($bill['paid_amount']); ?></strong></div>
        <div class="balance"><span>Balance Due</span><strong>LKR <?php echo rl_gem_invoice_money($bill['balance_amount']); ?></strong></div>
      </div>
    </div>
    <div class="terms">
      <strong>Terms &amp; Conditions:</strong>
      Gem and jewellery sale details are recorded according to the item description, agreed price and payment status at the time of invoice. Please check item description, quantity, price and customer details before printing. Sales terms, exchange support and after-sale handling follow Ran Lanka policy and the details confirmed with the customer.
    </div>
    <footer class="gem-invoice-footer"><span class="thank-you">Thank you for choosing Ran Lanka Head office.</span></footer>
  </article>
</body>
</html>
    <?php
    exit;
}

$flash = ['type' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'create');
        if ($action === 'void') {
            $billId = max(0, (int) ($_POST['invoice_id'] ?? 0));
            $statement = $db->prepare('UPDATE gem_sell_invoices SET status = "void" WHERE id = :id');
            $statement->execute(['id' => $billId]);
            rl_audit_log('bill_voided', 'bill', $billId, 'Bill marked void');
            $flash = ['type' => 'success', 'message' => 'Gem sell invoice marked as void.'];
        } elseif ($action === 'delete') {
            $billId = max(0, (int) ($_POST['invoice_id'] ?? 0));
            $billToDelete = rl_gem_invoice_record($db, $billId);
            if (!$billToDelete) {
                throw new RuntimeException('Gem sell invoice was not found.');
            }
            $statement = $db->prepare('DELETE FROM gem_sell_invoices WHERE id = :id');
            $statement->execute(['id' => $billId]);
            rl_audit_log('bill_deleted', 'bill', $billId, 'Permanently deleted ' . (string) $billToDelete['invoice_number']);
            $flash = ['type' => 'success', 'message' => 'Gem sell invoice deleted permanently.'];
        } else {
            $names = (array) ($_POST['item_name'] ?? []);
            $weights = (array) ($_POST['weight'] ?? []);
            $colors = (array) ($_POST['color'] ?? []);
            $shapes = (array) ($_POST['shape'] ?? []);
            $dimensions = (array) ($_POST['dimensions'] ?? []);
            $varieties = (array) ($_POST['variety'] ?? []);
            $speciesValues = (array) ($_POST['species'] ?? []);
            $certificates = (array) ($_POST['certificate_number'] ?? []);
            $existingImages = (array) ($_POST['existing_image_path'] ?? []);
            $quantities = (array) ($_POST['quantity'] ?? []);
            $prices = (array) ($_POST['unit_price'] ?? []);
            $items = [];
            $subtotal = 0.0;
            foreach ($names as $index => $nameValue) {
                $name = trim((string) $nameValue);
                $quantity = rl_gem_invoice_amount($quantities[$index] ?? 0);
                $unitPrice = rl_gem_invoice_amount($prices[$index] ?? 0);
                if ($name === '' || $quantity <= 0) {
                    continue;
                }
                $lineTotal = round($quantity * $unitPrice, 2);
                $subtotal += $lineTotal;
                $items[] = ['name' => $name, 'weight' => trim((string) ($weights[$index] ?? '')), 'color' => trim((string) ($colors[$index] ?? '')), 'shape' => trim((string) ($shapes[$index] ?? '')), 'dimensions' => trim((string) ($dimensions[$index] ?? '')), 'variety' => trim((string) ($varieties[$index] ?? '')), 'species' => trim((string) ($speciesValues[$index] ?? '')), 'certificate_number' => trim((string) ($certificates[$index] ?? '')), 'image_path' => rl_gem_invoice_upload_item_image('item_image', $index, trim((string) ($existingImages[$index] ?? ''))), 'quantity' => $quantity, 'unit_price' => $unitPrice, 'line_total' => $lineTotal];
            }
            $customerName = trim((string) ($_POST['customer_name'] ?? ''));
            if ($customerName === '' || !$items) {
                throw new RuntimeException('Customer name and at least one valid item are required.');
            }
            $discount = min($subtotal, rl_gem_invoice_amount($_POST['discount'] ?? 0));
            $tax = rl_gem_invoice_amount($_POST['tax'] ?? 0);
            $total = max(0, $subtotal - $discount + $tax);
            $paymentMethod = (string) ($_POST['payment_method'] ?? 'cash');
            if (!in_array($paymentMethod, ['cash', 'card', 'cash_card', 'bank_transfer', 'other'], true)) {
                $paymentMethod = 'other';
            }
            $cashAmount = 0.0;
            $cardAmount = 0.0;
            if ($paymentMethod === 'cash_card') {
                $cashAmount = rl_gem_invoice_amount($_POST['cash_amount'] ?? 0);
                $cardAmount = rl_gem_invoice_amount($_POST['card_amount'] ?? 0);
                $paid = min($total, $cashAmount + $cardAmount);
                $balance = max(0, $total - $paid);
                $paymentStatus = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            } elseif (in_array($paymentMethod, ['card', 'bank_transfer'], true)) {
                $paid = $total;
                $cardAmount = $total;
                $balance = 0.0;
                $paymentStatus = 'paid';
            } else {
                $paid = min($total, rl_gem_invoice_amount($_POST['paid_amount'] ?? 0));
                if ($paymentMethod === 'cash') {
                    $cashAmount = $paid;
                }
                $balance = max(0, $total - $paid);
                $paymentStatus = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            }
            $db->beginTransaction();
            $billData = [
                'invoice_date' => (string) ($_POST['invoice_date'] ?? date('Y-m-d')),
                'customer_name' => $customerName,
                'customer_phone' => trim((string) ($_POST['customer_phone'] ?? '')),
                'customer_address' => trim((string) ($_POST['customer_address'] ?? '')),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'paid_amount' => $paid,
                'cash_amount' => $cashAmount,
                'card_amount' => $cardAmount,
                'balance_amount' => $balance,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'notes' => trim((string) ($_POST['notes'] ?? '')),
            ];
            if ($action === 'update') {
                $billId = max(0, (int) ($_POST['invoice_id'] ?? 0));
                if (!rl_gem_invoice_record($db, $billId)) {
                    throw new RuntimeException('Gem sell invoice was not found.');
                }
                $billData['id'] = $billId;
                $update = $db->prepare(
                    'UPDATE gem_sell_invoices SET
                     invoice_date=:invoice_date,customer_name=:customer_name,customer_phone=:customer_phone,
                     customer_address=:customer_address,subtotal=:subtotal,discount=:discount,tax=:tax,
                     total=:total,paid_amount=:paid_amount,cash_amount=:cash_amount,card_amount=:card_amount,balance_amount=:balance_amount,
                     payment_method=:payment_method,payment_status=:payment_status,notes=:notes
                     WHERE id=:id'
                );
                $update->execute($billData);
                $deleteItems = $db->prepare('DELETE FROM gem_sell_invoice_items WHERE invoice_id = :invoice_id');
                $deleteItems->execute(['invoice_id' => $billId]);
            } else {
                $admin = rl_admin_user();
                $billData['invoice_number'] = rl_gem_invoice_number($db);
                $billData['admin_id'] = (int) ($admin['id'] ?? 0) ?: null;
                $insert = $db->prepare(
                    'INSERT INTO gem_sell_invoices
                     (invoice_number,invoice_date,customer_name,customer_phone,customer_address,subtotal,discount,tax,total,paid_amount,cash_amount,card_amount,balance_amount,payment_method,payment_status,notes,created_by_admin_id)
                     VALUES
                     (:invoice_number,:invoice_date,:customer_name,:customer_phone,:customer_address,:subtotal,:discount,:tax,:total,:paid_amount,:cash_amount,:card_amount,:balance_amount,:payment_method,:payment_status,:notes,:admin_id)'
                );
                $insert->execute($billData);
                $billId = (int) $db->lastInsertId();
            }
            $itemInsert = $db->prepare(
                'INSERT INTO gem_sell_invoice_items (invoice_id,item_name,weight,color,shape,dimensions,variety,species,certificate_number,image_path,quantity,unit_price,line_total,sort_order)
                 VALUES (:invoice_id,:item_name,:weight,:color,:shape,:dimensions,:variety,:species,:certificate_number,:image_path,:quantity,:unit_price,:line_total,:sort_order)'
            );
            foreach ($items as $sort => $item) {
                $itemInsert->execute([
                    'invoice_id' => $billId,
                    'item_name' => $item['name'],
                    'weight' => $item['weight'],
                    'color' => $item['color'],
                    'shape' => $item['shape'],
                    'dimensions' => $item['dimensions'],
                    'variety' => $item['variety'],
                    'species' => $item['species'],
                    'certificate_number' => $item['certificate_number'],
                    'image_path' => $item['image_path'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                    'sort_order' => $sort,
                ]);
            }
            $db->commit();
            $wasUpdated = $action === 'update';
            rl_audit_log($wasUpdated ? 'bill_updated' : 'bill_created', 'bill', $billId, $wasUpdated ? 'Updated bill' : 'Created new bill');
            header('Location: gem-sell-invoices.php?' . ($wasUpdated ? 'updated' : 'created') . '=' . $billId);
            exit;
        }
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

if (!empty($_GET['created'])) {
    $flash = ['type' => 'success', 'message' => 'Gem sell invoice created successfully.'];
}
if (!empty($_GET['updated'])) {
    $flash = ['type' => 'success', 'message' => 'Gem sell invoice updated successfully.'];
}
$editId = max(0, (int) ($_GET['edit'] ?? 0));
$editBill = $editId > 0 ? rl_gem_invoice_record($db, $editId) : null;
if ($editId > 0 && !$editBill) {
    $flash = ['type' => 'danger', 'message' => 'The gem sell invoice selected for editing was not found.'];
    $editId = 0;
}
$formBill = $editBill ?: [
    'invoice_date' => date('Y-m-d'),
    'customer_name' => '',
    'customer_phone' => '',
    'customer_address' => '',
    'discount' => 0,
    'tax' => 0,
    'paid_amount' => 0,
    'cash_amount' => 0,
    'card_amount' => 0,
    'payment_method' => 'cash',
    'notes' => '',
];
$formItems = $editBill && !empty($editBill['items'])
    ? $editBill['items']
    : [['item_name' => '', 'weight' => '', 'color' => '', 'shape' => '', 'dimensions' => '', 'variety' => '', 'species' => '', 'certificate_number' => '', 'image_path' => '', 'quantity' => 1, 'unit_price' => 0, 'line_total' => 0]];
$search = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($search !== '') {
    $where = ' WHERE invoice_number LIKE :q OR customer_name LIKE :q OR customer_phone LIKE :q';
    $params['q'] = '%' . $search . '%';
}
$list = $db->prepare('SELECT * FROM gem_sell_invoices' . $where . ' ORDER BY invoice_date DESC, id DESC LIMIT 200');
$list->execute($params);
$gem_sell_invoices = $list->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Gem Sell Invoices';
$pageSubtitle = 'Create and print customer invoices for gem, diamond and jewellery sales.';
$activeMenu = 'gem-sell-invoices';
include __DIR__ . '/partials/top.php';
?>

<style<?php echo rl_csp_nonce_attr(); ?>>
  .gem-invoice-workspace{--bill-primary:#7a0649;--bill-dark:#5a0336;--bill-gold:#d8b43f;--bill-soft:#fbf5f8}
  .gem-invoice-page-banner{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:22px 24px;margin-bottom:20px;border-radius:18px;background:linear-gradient(135deg,#5a0336,#8e145a);color:#fff;box-shadow:0 14px 32px rgba(90,3,54,.2)}
  .gem-invoice-page-banner-copy{display:flex;align-items:center;gap:16px}.gem-invoice-page-banner-icon{display:grid;place-items:center;width:54px;height:54px;flex:0 0 54px;border-radius:16px;background:rgba(255,255,255,.12);border:1px solid rgba(242,201,76,.5);font-size:25px;color:#f2c94c}
  .gem-invoice-page-banner h2{margin:0 0 4px;color:#fff;font-size:21px}.gem-invoice-page-banner p{margin:0;color:rgba(255,255,255,.78);font-size:13px}.gem-invoice-page-banner-note{padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.1);font-size:12px;font-weight:700;white-space:nowrap}
  .gem-invoice-editor-card,.gem-invoice-history-card{overflow:hidden;border:1px solid rgba(122,6,73,.12);border-radius:18px!important;box-shadow:0 12px 30px rgba(56,27,43,.08)}
  .gem-invoice-section-label{display:flex;align-items:center;gap:9px;margin:0 0 14px;color:var(--bill-dark);font-size:15px;font-weight:800}.gem-invoice-section-label i{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:#f7e7ef;color:var(--bill-primary)}
  .gem-invoice-customer-panel,.gem-invoice-payment-panel{padding:18px;border:1px solid #eadde4;border-radius:14px;background:linear-gradient(180deg,#fff,var(--bill-soft))}
  .gem-invoice-items-shell{margin-top:20px;padding:18px;border:1px solid #eadde4;border-radius:14px;background:#fff}.gem-invoice-items-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
  #gemInvoiceItems{margin:0}#gemInvoiceItems thead th{padding:10px 9px;border:0;background:#f7edf2;color:#5a0336;font-size:12px;text-transform:uppercase;letter-spacing:.04em}#gemInvoiceItems tbody td{padding:9px;vertical-align:middle}
  #gemInvoiceItems .form-control{min-height:43px;border-radius:10px}.gem-invoice-add-item{border-style:dashed!important;font-weight:700}.gem-invoice-remove-item{width:42px;height:42px;padding:0;border-radius:10px}
  .gem-invoice-summary-bar{position:sticky;bottom:10px;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:18px;margin-top:20px;padding:15px 18px;border-radius:14px;background:#43102f;color:#fff;box-shadow:0 12px 28px rgba(40,4,25,.28)}
  .gem-invoice-summary-values{display:flex;flex-wrap:wrap;gap:22px}.gem-invoice-summary-value span{display:block;color:rgba(255,255,255,.65);font-size:10px;text-transform:uppercase;letter-spacing:.08em}.gem-invoice-summary-value strong{display:block;margin-top:2px;color:#fff;font-size:17px}.gem-invoice-summary-value.is-balance strong{color:#f2c94c}
  .gem-invoice-save-btn{min-height:46px;padding:10px 22px!important;border:1px solid #f2c94c!important;border-radius:11px!important;background:linear-gradient(135deg,#f2c94c,#d8a928)!important;color:#3b0828!important;font-weight:800!important;box-shadow:0 6px 15px rgba(0,0,0,.18)}
  .gem-invoice-created-actions{display:flex;align-items:center;justify-content:space-between;gap:12px}.gem-invoice-created-actions .btn{white-space:nowrap}
  .gem-invoice-history-search{padding:14px;border-radius:13px;background:#f8f3f6}.gem-invoice-history-card .admin-table thead th{background:#f7edf2;color:#5a0336;border:0}.gem-invoice-number-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border-radius:8px;background:#f7e7ef;color:#6a073f;font-weight:800}
  .gem-invoice-action-group{display:flex;flex-wrap:wrap;gap:6px}.gem-invoice-empty{padding:36px 15px!important}.gem-invoice-empty i{display:block;margin-bottom:8px;font-size:30px;color:#b58a9f}
  .gem-invoice-item-list{display:grid;gap:18px;margin-top:16px}
  .gem-invoice-item-card{position:relative;padding:18px;border:1px solid #eadde4;border-radius:16px;background:linear-gradient(180deg,#fff,#fffafc);box-shadow:0 10px 22px rgba(76,20,49,.07)}
  .gem-invoice-item-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px;align-items:end}
  .gem-invoice-field{display:flex;flex-direction:column;gap:6px}.gem-invoice-field label{margin:0;color:#5a0336;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.04em}.gem-invoice-field-main{grid-column:span 4}.gem-invoice-field-small{grid-column:span 2}.gem-invoice-field-medium{grid-column:span 3}.gem-invoice-field-image{grid-column:span 3}.gem-invoice-field-action{grid-column:span 1;align-self:end}.gem-invoice-current-image{display:block;max-height:72px;width:auto;margin-top:8px;border-radius:10px;border:1px solid #eadde4}.gem-invoice-remove-item{width:100%;height:46px}.gem-invoice-items-shell .table-responsive{overflow:visible}.gem-invoice-items-shell table#gemInvoiceItems{display:block}.gem-invoice-items-shell table#gemInvoiceItems thead{display:none}.gem-invoice-items-shell table#gemInvoiceItems tbody{display:grid;gap:18px}.gem-invoice-items-shell table#gemInvoiceItems tr{display:block;padding:18px;border:1px solid #eadde4;border-radius:16px;background:linear-gradient(180deg,#fff,#fffafc);box-shadow:0 10px 22px rgba(76,20,49,.07)}.gem-invoice-items-shell table#gemInvoiceItems td{display:block;padding:0;border:0}.gem-invoice-items-shell table#gemInvoiceItems td::before{display:block;margin:0 0 6px;color:#5a0336;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.04em}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(1)::before{content:"Gem / Item"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(2)::before{content:"Weight"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(3)::before{content:"Color"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(4)::before{content:"Shape"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(5)::before{content:"Dimensions"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(6)::before{content:"Variety"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(7)::before{content:"Species"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(8)::before{content:"Certificate"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(9)::before{content:"Image"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(10)::before{content:"Qty"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(11)::before{content:"Unit Price"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(12)::before{content:"Line Total"}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(13)::before{content:""}.gem-invoice-items-shell table#gemInvoiceItems tr{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px;align-items:end}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(1){grid-column:span 4}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(2),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(3),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(4),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(10){grid-column:span 2}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(5),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(6),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(7),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(8),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(9),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(11),.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(12){grid-column:span 3}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(13){grid-column:span 1}.gem-invoice-items-shell table#gemInvoiceItems .form-control{width:100%;min-width:0}
  @media(max-width:1100px){#gemInvoiceItems tr{grid-template-columns:repeat(6,minmax(0,1fr))}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(n){grid-column:span 3}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(1){grid-column:span 6}.gem-invoice-items-shell table#gemInvoiceItems td:nth-child(13){grid-column:span 6}}
  @media(max-width:767px){
    .gem-invoice-page-banner{align-items:flex-start;padding:18px}.gem-invoice-page-banner-note{display:none}.gem-invoice-page-banner-icon{width:44px;height:44px;flex-basis:44px}.gem-invoice-page-banner h2{font-size:18px}
    .gem-invoice-customer-panel,.gem-invoice-payment-panel,.gem-invoice-items-shell{padding:14px}.gem-invoice-items-head{align-items:flex-start;flex-direction:column}.gem-invoice-add-item{width:100%}
    #gemInvoiceItems tr{grid-template-columns:1fr!important}#gemInvoiceItems td{grid-column:1 / -1!important}#gemInvoiceItems td:last-child{width:100%}.gem-invoice-remove-item{width:100%}
    .gem-invoice-summary-bar{position:static;align-items:stretch;flex-direction:column}.gem-invoice-summary-values{display:grid;grid-template-columns:1fr 1fr}.gem-invoice-save-btn{width:100%}
    .gem-invoice-created-actions{align-items:stretch;flex-direction:column}.gem-invoice-created-actions .btn{width:100%}.gem-invoice-action-group{display:grid;grid-template-columns:1fr 1fr}.gem-invoice-action-group .btn,.gem-invoice-action-group form,.gem-invoice-action-group form button{width:100%}
  }
</style>

<div class="gem-invoice-workspace">
<section class="gem-invoice-page-banner">
  <div class="gem-invoice-page-banner-copy">
    <div class="gem-invoice-page-banner-icon"><i class="bi bi-receipt"></i></div>
    <div><h2>Gem Sell Invoice Workspace</h2><p>Create, collect payment, print, and safely retain every gem sell invoice.</p></div>
  </div>
  <div class="gem-invoice-page-banner-note"><i class="bi bi-shield-check me-1"></i> Gem sales document</div>
</section>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>">
    <?php if (!empty($_GET['created'])): ?>
      <div class="gem-invoice-created-actions"><span><i class="bi bi-check-circle-fill me-2"></i><?php echo rl_h($flash['message']); ?></span><a class="btn btn-sm btn-success" target="_blank" href="gem-sell-invoices.php?print=<?php echo (int) $_GET['created']; ?>"><i class="bi bi-printer me-1"></i> Print New Invoice</a></div>
    <?php else: ?>
      <?php echo rl_h($flash['message']); ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<section class="admin-section-card gem-invoice-editor-card mb-4" id="gemInvoiceEditor">
  <div class="admin-section-head">
    <div>
      <h2><?php echo $editBill ? 'Edit ' . rl_h($editBill['invoice_number']) : 'Create New Gem Sell Invoice'; ?></h2>
      <p><?php echo $editBill ? 'Update this saved bill without changing its bill number.' : 'Create a customer invoice for gem or jewellery sales.'; ?></p>
    </div>
    <?php if ($editBill): ?><a class="btn btn-sm btn-outline-secondary" href="gem-sell-invoices.php"><i class="bi bi-x-lg me-1"></i> Cancel Edit</a><?php endif; ?>
  </div>
  <form method="post" enctype="multipart/form-data" id="gemInvoiceForm">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="<?php echo $editBill ? 'update' : 'create'; ?>">
    <?php if ($editBill): ?><input type="hidden" name="invoice_id" value="<?php echo (int) $editBill['id']; ?>"><?php endif; ?>
    <div class="gem-invoice-customer-panel">
    <h3 class="gem-invoice-section-label"><i class="bi bi-person"></i> Customer Details</h3>
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Invoice Date</label><input class="form-control" type="date" name="invoice_date" value="<?php echo rl_h($formBill['invoice_date']); ?>" required></div>
      <div class="col-md-3"><label class="form-label">Customer Name</label><input class="form-control" name="customer_name" maxlength="150" value="<?php echo rl_h($formBill['customer_name']); ?>" required></div>
      <div class="col-md-3"><label class="form-label">Phone</label><input class="form-control" name="customer_phone" maxlength="40" value="<?php echo rl_h($formBill['customer_phone']); ?>"></div>
      <div class="col-md-3"><label class="form-label">Address</label><input class="form-control" name="customer_address" maxlength="255" value="<?php echo rl_h($formBill['customer_address']); ?>"></div>
    </div>
    </div>
    <div class="gem-invoice-items-shell">
    <div class="gem-invoice-items-head"><h3 class="gem-invoice-section-label mb-0"><i class="bi bi-bag"></i> Gem Sale Items</h3><button class="btn btn-outline-secondary gem-invoice-add-item" type="button" id="addBillItem"><i class="bi bi-plus-lg"></i> Add Another Item</button></div>
    <div class="table-responsive mt-4">
      <table class="table align-middle" id="gemInvoiceItems">
        <thead><tr><th>Gem / Item</th><th>Weight</th><th>Color</th><th>Shape</th><th>Dimensions</th><th>Variety</th><th>Species</th><th><strong>Certificate</strong></th><th style="width:170px">Image</th><th style="width:100px">Qty</th><th style="width:150px">Unit Price</th><th style="width:150px">Line Total</th><th style="width:60px"></th></tr></thead>
        <tbody>
          <?php foreach ($formItems as $formItem): ?>
          <tr>
            <td><input class="form-control" name="item_name[]" value="<?php echo rl_h($formItem['item_name']); ?>" placeholder="Blue sapphire, ruby, diamond" required></td>
            <td><input class="form-control" name="weight[]" value="<?php echo rl_h($formItem['weight'] ?? ''); ?>" placeholder="2.15 ct"></td>
            <td><input class="form-control" name="color[]" value="<?php echo rl_h($formItem['color'] ?? ''); ?>" placeholder="Royal blue"></td>
            <td><input class="form-control" name="shape[]" value="<?php echo rl_h($formItem['shape'] ?? ''); ?>" placeholder="Oval"></td>
            <td><input class="form-control" name="dimensions[]" value="<?php echo rl_h($formItem['dimensions'] ?? ''); ?>" placeholder="8 x 6 mm"></td>
            <td><input class="form-control" name="variety[]" value="<?php echo rl_h($formItem['variety'] ?? ''); ?>" placeholder="Blue Sapphire"></td>
            <td><input class="form-control" name="species[]" value="<?php echo rl_h($formItem['species'] ?? ''); ?>" placeholder="Corundum"></td>
            <td><input class="form-control" name="certificate_number[]" value="<?php echo rl_h($formItem['certificate_number'] ?? ''); ?>" placeholder="Certificate no."></td>
            <td><input type="hidden" name="existing_image_path[]" value="<?php echo rl_h($formItem['image_path'] ?? ''); ?>"><input class="form-control" type="file" name="item_image[]" accept="image/*"><?php if (!empty($formItem['image_path'])): ?><img src="../<?php echo rl_h($formItem['image_path']); ?>" alt="Current gem image" class="img-thumbnail mt-2" style="max-height:70px"><?php endif; ?></td>
            <td><input class="form-control js-qty" type="number" name="quantity[]" min="0.001" step="0.001" value="<?php echo rl_h($formItem['quantity']); ?>" required></td>
            <td><input class="form-control js-price js-money-field" type="text" inputmode="decimal" name="unit_price[]" value="<?php echo rl_h(number_format((float) $formItem['unit_price'], 2, '.', ',')); ?>" required></td>
            <td><input class="form-control js-line" value="<?php echo rl_h(number_format((float) $formItem['line_total'], 2, '.', ',')); ?>" readonly></td>
            <td><button class="btn btn-outline-danger js-remove gem-invoice-remove-item" type="button" aria-label="Remove item"><i class="bi bi-trash"></i></button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    </div>
    <div class="gem-invoice-payment-panel mt-3">
    <h3 class="gem-invoice-section-label"><i class="bi bi-wallet2"></i> Payment Details</h3>
    <div class="row g-3 mt-2">
      <div class="col-md-2"><label class="form-label">Discount</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="discount" value="<?php echo rl_h(number_format((float) $formBill['discount'], 2, '.', ',')); ?>"></div>
      <div class="col-md-2"><label class="form-label">Tax</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="tax" value="<?php echo rl_h(number_format((float) $formBill['tax'], 2, '.', ',')); ?>"></div>
      <div class="col-md-2"><label class="form-label">Paid Amount</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="paid_amount" value="<?php echo rl_h(number_format((float) $formBill['paid_amount'], 2, '.', ',')); ?>"></div>
      <div class="col-md-2"><label class="form-label">Cash Amount</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="cash_amount" value="<?php echo rl_h(number_format((float) ($formBill['cash_amount'] ?? 0), 2, '.', ',')); ?>"></div>
      <div class="col-md-2"><label class="form-label">Card Amount</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="card_amount" value="<?php echo rl_h(number_format((float) ($formBill['card_amount'] ?? 0), 2, '.', ',')); ?>"></div>
      <div class="col-md-3"><label class="form-label">Payment Method</label><select class="form-select" name="payment_method" id="gemInvoicePaymentMethod">
        <?php foreach (['cash' => 'Cash', 'card' => 'Card - Paid', 'cash_card' => 'Half Cash / Half Card', 'bank_transfer' => 'Bank Transfer - Paid', 'other' => 'Other'] as $methodValue => $methodLabel): ?>
          <option value="<?php echo rl_h($methodValue); ?>"<?php echo $formBill['payment_method'] === $methodValue ? ' selected' : ''; ?>><?php echo rl_h($methodLabel); ?></option>
        <?php endforeach; ?>
      </select><small class="form-text text-muted">Choose Half Cash / Half Card to split the payment.</small></div>
      <div class="col-md-3"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="500" value="<?php echo rl_h($formBill['notes']); ?>"></div>
    </div>
    </div>
    <div class="gem-invoice-summary-bar">
      <div class="gem-invoice-summary-values">
        <div class="gem-invoice-summary-value"><span>Grand Total</span><strong>LKR <span id="gemInvoiceGrandTotal">0.00</span></strong></div>
        <div class="gem-invoice-summary-value is-balance"><span>Balance Due</span><strong>LKR <span id="gemInvoiceBalance">0.00</span></strong></div>
      </div>
      <button class="btn gem-invoice-save-btn" type="submit"><i class="bi bi-check2-circle me-1"></i> <?php echo $editBill ? 'Save Invoice Changes' : 'Save &amp; Create Invoice'; ?></button>
    </div>
  </form>
</section>

<section class="admin-section-card gem-invoice-history-card">
  <div class="admin-section-head"><div><h2>Gem Sell Invoice History</h2><p>Search, edit, print, void, or delete saved gem sell invoices.</p></div></div>
  <form class="row g-2 mb-3 gem-invoice-history-search" method="get"><div class="col-md-6"><label class="visually-hidden" for="gemInvoiceSearch">Search gem sell invoices</label><input class="form-control" id="gemInvoiceSearch" name="q" value="<?php echo rl_h($search); ?>" placeholder="Search invoice number, customer, or phone"></div><div class="col-auto"><button class="btn btn-outline-secondary"><i class="bi bi-search me-1"></i> Search</button></div><?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-outline-secondary" href="gem-sell-invoices.php">Clear</a></div><?php endif; ?></form>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$gem_sell_invoices): ?><tr><td colspan="7" class="text-center text-muted gem-invoice-empty"><i class="bi bi-receipt"></i>No gem sell invoices found. Create your first invoice above.</td></tr><?php endif; ?>
      <?php foreach ($gem_sell_invoices as $bill): ?>
        <tr>
          <td data-label="Invoice"><span class="gem-invoice-number-chip"><i class="bi bi-receipt"></i><?php echo rl_h($bill['invoice_number']); ?></span></td>
          <td data-label="Date"><?php echo rl_h($bill['invoice_date']); ?></td>
          <td data-label="Customer"><?php echo rl_h($bill['customer_name']); ?><br><small><?php echo rl_h($bill['customer_phone']); ?></small></td>
          <td data-label="Total">LKR <?php echo rl_gem_invoice_money($bill['total']); ?><br><small>Balance: <?php echo rl_gem_invoice_money($bill['balance_amount']); ?></small></td>
          <td data-label="Payment"><span class="badge bg-<?php echo $bill['payment_status'] === 'paid' ? 'success' : ($bill['payment_status'] === 'partial' ? 'warning' : 'secondary'); ?>"><?php echo rl_h(ucfirst($bill['payment_status'])); ?></span></td>
          <td data-label="Status"><?php echo $bill['status'] === 'void' ? '<span class="badge bg-danger">Void</span>' : '<span class="badge bg-success">Active</span>'; ?></td>
          <td data-label="Actions"><div class="gem-invoice-action-group">
            <a class="btn btn-sm btn-outline-primary" href="gem-sell-invoices.php?print=<?php echo (int) $bill['id']; ?>" target="_blank"><i class="bi bi-printer"></i> Print</a>
            <a class="btn btn-sm btn-outline-secondary" href="gem-sell-invoices.php?edit=<?php echo (int) $bill['id']; ?>#gemInvoiceEditor"><i class="bi bi-pencil-square"></i> Edit</a>
            <?php if ($bill['status'] !== 'void'): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Mark this gem sell invoice as void?');">
              <?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="void"><input type="hidden" name="invoice_id" value="<?php echo (int) $bill['id']; ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
            </form>
            <?php endif; ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Permanently delete <?php echo rl_h($bill['invoice_number']); ?> and all its items? This cannot be undone.');">
              <?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="invoice_id" value="<?php echo (int) $bill['id']; ?>">
              <button class="btn btn-sm btn-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
</div>

<template id="gemInvoiceItemTemplate">
  <tr>
    <td><input class="form-control" name="item_name[]" placeholder="Blue sapphire, ruby, diamond" required></td>
    <td><input class="form-control" name="weight[]" placeholder="2.15 ct"></td>
    <td><input class="form-control" name="color[]" placeholder="Royal blue"></td>
    <td><input class="form-control" name="shape[]" placeholder="Oval"></td>
    <td><input class="form-control" name="dimensions[]" placeholder="8 x 6 mm"></td>
    <td><input class="form-control" name="variety[]" placeholder="Blue Sapphire"></td>
    <td><input class="form-control" name="species[]" placeholder="Corundum"></td>
    <td><input class="form-control" name="certificate_number[]" placeholder="Certificate no."></td>
    <td><input type="hidden" name="existing_image_path[]" value=""><input class="form-control" type="file" name="item_image[]" accept="image/*"></td>
    <td><input class="form-control js-qty" type="number" name="quantity[]" min="0.001" step="0.001" value="1" required></td>
    <td><input class="form-control js-price js-money-field" type="text" inputmode="decimal" name="unit_price[]" value="0.00" required></td>
    <td><input class="form-control js-line" value="0.00" readonly></td>
    <td><button class="btn btn-outline-danger js-remove gem-invoice-remove-item" type="button" aria-label="Remove item"><i class="bi bi-trash"></i></button></td>
  </tr>
</template>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function(){
  var tbody=document.querySelector('#gemInvoiceItems tbody'),template=document.getElementById('gemInvoiceItemTemplate');
  function amount(value){var number=parseFloat(String(value||'').replace(/,/g,''));return Number.isFinite(number)?Math.max(0,number):0}
  function displayMoney(value){return amount(value).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}
  function formatMoneyInput(value){
    var raw=String(value||'').replace(/,/g,'').replace(/[^\d.]/g,'');
    if(raw==='')return '';
    var dot=raw.indexOf('.'),whole=dot>=0?raw.slice(0,dot):raw,decimal=dot>=0?raw.slice(dot+1).replace(/\./g,'').slice(0,2):'';
    whole=(whole||'0').replace(/^0+(?=\d)/,'');
    return whole.replace(/\B(?=(\d{3})+(?!\d))/g,',')+(dot>=0?'.'+decimal:'');
  }
  function calculate(){
    var subtotal=0;
    tbody.querySelectorAll('tr').forEach(function(row){
      var line=amount(row.querySelector('.js-qty').value)*amount(row.querySelector('.js-price').value);
      row.querySelector('.js-line').value=displayMoney(line);subtotal+=line;
    });
    var discount=amount(document.querySelector('[name="discount"]').value);
    var tax=amount(document.querySelector('[name="tax"]').value);
    var paidInput=document.querySelector('[name="paid_amount"]');
    var cashInput=document.querySelector('[name="cash_amount"]');
    var cardInput=document.querySelector('[name="card_amount"]');
    var paymentMethod=document.getElementById('gemInvoicePaymentMethod').value;
    var total=Math.max(0,subtotal-discount+tax);
    cashInput.closest('.col-md-2').style.display=paymentMethod==='cash_card'?'block':'none';
    cardInput.closest('.col-md-2').style.display=paymentMethod==='cash_card'?'block':'none';
    if(paymentMethod==='card'||paymentMethod==='bank_transfer'){
      paidInput.value=displayMoney(total);
      paidInput.readOnly=true;
      cashInput.value='0.00';
      cardInput.value=displayMoney(total);
      paidInput.dataset.autoPaid='1';
    }else if(paymentMethod==='cash_card'){
      paidInput.value=displayMoney(amount(cashInput.value)+amount(cardInput.value));
      paidInput.readOnly=true;
      paidInput.dataset.autoPaid='1';
    }else{
      paidInput.readOnly=false;
      if(paidInput.dataset.autoPaid==='1'){
        paidInput.value='0.00';
        delete paidInput.dataset.autoPaid;
      }
      if(paymentMethod==='cash'){
        cashInput.value=paidInput.value;
        cardInput.value='0.00';
      }
    }
    var paid=amount(paidInput.value);
    document.getElementById('gemInvoiceGrandTotal').textContent=displayMoney(total);
    document.getElementById('gemInvoiceBalance').textContent=displayMoney(Math.max(0,total-paid));
  }
  document.getElementById('addBillItem').addEventListener('click',function(){tbody.appendChild(template.content.cloneNode(true));calculate()});
  document.getElementById('gemInvoiceForm').addEventListener('input',function(event){
    if(event.target.classList.contains('js-money-field'))event.target.value=formatMoneyInput(event.target.value);
    calculate();
  });
  tbody.addEventListener('click',function(event){
    var button=event.target.closest('.js-remove');if(!button)return;
    if(tbody.rows.length>1)button.closest('tr').remove();else button.closest('tr').querySelectorAll('input').forEach(function(input){input.value=input.classList.contains('js-qty')?'1':'0'});
    calculate();
  });
  calculate();
})();
</script>
<?php include __DIR__ . '/partials/bottom.php'; ?>
