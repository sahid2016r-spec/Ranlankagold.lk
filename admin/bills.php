<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$db = rl_db();
if (!$db) {
    throw new RuntimeException('Database connection is not available.');
}

$db->exec(
    'CREATE TABLE IF NOT EXISTS bills (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      bill_number VARCHAR(40) NOT NULL UNIQUE,
      bill_date DATE NOT NULL,
      branch_slug VARCHAR(120) NOT NULL DEFAULT "head-office",
      customer_name VARCHAR(150) NOT NULL,
      customer_phone VARCHAR(40) NULL,
      customer_address TEXT NULL,
      subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
      discount DECIMAL(12,2) NOT NULL DEFAULT 0,
      tax DECIMAL(12,2) NOT NULL DEFAULT 0,
      total DECIMAL(12,2) NOT NULL DEFAULT 0,
      paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
      balance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
      payment_method VARCHAR(40) NOT NULL DEFAULT "cash",
      payment_status VARCHAR(20) NOT NULL DEFAULT "unpaid",
      notes TEXT NULL,
      status VARCHAR(20) NOT NULL DEFAULT "active",
      created_by_admin_id INT UNSIGNED NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_bills_date (bill_date),
      INDEX idx_bills_customer (customer_name),
      INDEX idx_bills_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
$db->exec('ALTER TABLE bills ADD COLUMN IF NOT EXISTS branch_slug VARCHAR(120) NOT NULL DEFAULT "head-office" AFTER bill_date');
$db->exec(
    'CREATE TABLE IF NOT EXISTS bill_items (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      bill_id INT UNSIGNED NOT NULL,
      item_name VARCHAR(190) NOT NULL,
      karat VARCHAR(24) NULL,
      quantity DECIMAL(10,3) NOT NULL DEFAULT 1,
      unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
      line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
      sort_order INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_bill_items_bill (bill_id),
      CONSTRAINT fk_bill_items_bill FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$billKaratColumn = $db->query("SHOW COLUMNS FROM bill_items LIKE 'karat'")->fetch(PDO::FETCH_ASSOC);
if (!$billKaratColumn) {
    $db->exec('ALTER TABLE bill_items ADD COLUMN karat VARCHAR(24) NULL AFTER item_name');
} elseif (stripos((string) $billKaratColumn['Type'], 'varchar(24)') !== 0) {
    $db->exec('ALTER TABLE bill_items MODIFY COLUMN karat VARCHAR(24) NULL');
}

if (($_GET['action'] ?? '') === 'customer_search') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $phoneSearch = ($_GET['field'] ?? '') === 'phone';
    $query = trim((string) ($_GET['q'] ?? ''));
    $term = $phoneSearch ? preg_replace('/\D/', '', $query) : preg_replace('/\s+/u', '', $query);
    if (mb_strlen($term) < ($phoneSearch ? 4 : 2) || mb_strlen($term) > 150) {
        echo '[]';
        exit;
    }
    rl_ensure_invoices_table();
    $matches = [];
    foreach (['bills', 'invoices'] as $table) {
        $params = [];
        $alternate = $table === 'invoices' ? 'customer_phone_alt' : 'NULL';
        $sql = "SELECT customer_name AS name, customer_phone AS phone, $alternate AS alternate, customer_address AS address
                FROM $table WHERE customer_name <> ''";
        if (!rl_admin_is_head_office()) {
            $sql .= ' AND COALESCE(branch_slug, "head-office") = :branch';
            $params['branch'] = rl_admin_branch_slug();
        }
        if ($phoneSearch) {
            $sql .= " AND (REGEXP_REPLACE(customer_phone, '[^0-9]', '') LIKE :digits";
            $params['digits'] = '%' . substr($term, -9) . '%';
            if ($table === 'invoices') {
                $sql .= " OR REGEXP_REPLACE(customer_phone_alt, '[^0-9]', '') LIKE :alt";
                $params['alt'] = $params['digits'];
            }
            $sql .= ')';
        } else {
            $sql .= " AND LOWER(REGEXP_REPLACE(customer_name, '[[:space:]]', '')) LIKE LOWER(:term) ESCAPE '!'";
            $params['term'] = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        $stmt = $db->prepare($sql . ' ORDER BY id DESC LIMIT 100');
        $stmt->execute($params);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($phoneSearch && $row['alternate']) {
                $primary = preg_replace('/\D/', '', (string) $row['phone']);
                $alt = preg_replace('/\D/', '', $row['alternate']);
                $needle = substr($term, -9);
                if (strpos($alt, $needle) !== false && strpos($primary, $needle) === false) {
                    [$row['phone'], $row['alternate']] = [$row['alternate'], $row['phone']];
                }
            }
            $key = mb_strtolower(trim($row['name'])) . ':' . substr(preg_replace('/\D/', '', (string) $row['phone']), -9);
            if (!isset($matches[$key]) || (!$matches[$key]['address'] && $row['address'])) {
                $matches[$key] = $row;
            }
        }
    }
    echo json_encode(array_values($matches));
    exit;
}

function rl_bill_karat_options($selected = null): string
{
    $selected = (string) ($selected ?? '18 KT - 22 KT');
    if ($selected === '18 KT - 24 KT') $selected = '18 KT - 22 KT';
    $html = '';
    foreach (['18 KT - 22 KT', '18', '21', '22', '24'] as $value) {
        $label = is_numeric($value) ? $value . ' KT' : $value;
        $html .= '<option value="' . rl_h($value) . '"' . ($selected === $value ? ' selected' : '') . '>' . rl_h($label) . '</option>';
    }
    return $html;
}

function rl_bill_amount($value): float
{
    return max(0, (float) str_replace(',', '', trim((string) $value)));
}

function rl_bill_whatsapp_url(array $bill): string
{
    $digits = preg_replace('/\D+/', '', (string) ($bill['customer_phone'] ?? ''));
    if (strpos($digits, '00') === 0) {
        $digits = substr($digits, 2);
    }
    if (strpos($digits, '0') === 0) {
        $digits = '94' . substr($digits, 1);
    } elseif (strlen($digits) === 9) {
        $digits = '94' . $digits;
    }
    if ($digits === '') {
        return '';
    }
    $message = 'Ran Lanka Bill ' . (string) ($bill['bill_number'] ?? '') . "\n"
        . 'Customer: ' . (string) ($bill['customer_name'] ?? '') . "\n"
        . 'Total: LKR ' . rl_bill_money((float) ($bill['total'] ?? 0)) . "\n"
        . 'Paid: LKR ' . rl_bill_money((float) ($bill['paid_amount'] ?? 0)) . "\n"
        . 'Balance: LKR ' . rl_bill_money((float) ($bill['balance_amount'] ?? 0)) . "\n"
        . 'Bill copy: ' . rtrim((string) rl_setting('canonical_url', 'https://ranlankagold.lk'), '/') . '/admin/bills.php?print=' . (int) ($bill['id'] ?? 0);
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

function rl_bill_number(PDO $db): string
{
    $prefix = 'BILL-' . date('Ym') . '-';
    $statement = $db->prepare('SELECT bill_number FROM bills WHERE bill_number LIKE :prefix ORDER BY id DESC LIMIT 1');
    $statement->execute(['prefix' => $prefix . '%']);
    $last = (string) ($statement->fetchColumn() ?: '');
    $sequence = $last !== '' ? ((int) substr($last, -4)) + 1 : 1;
    return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
}

function rl_bill_record(PDO $db, int $billId): ?array
{
    $sql = 'SELECT * FROM bills WHERE id = :id';
    $params = ['id' => $billId];
    if (!rl_admin_is_head_office()) {
        $sql .= ' AND COALESCE(branch_slug, "head-office") = :branch_slug';
        $params['branch_slug'] = rl_admin_branch_slug();
    }
    $statement = $db->prepare($sql . ' LIMIT 1');
    $statement->execute($params);
    $bill = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$bill) {
        return null;
    }
    $items = $db->prepare('SELECT * FROM bill_items WHERE bill_id = :bill_id ORDER BY sort_order, id');
    $items->execute(['bill_id' => $billId]);
    $bill['items'] = $items->fetchAll(PDO::FETCH_ASSOC);
    return $bill;
}

function rl_bill_money($amount): string
{
    return number_format((float) $amount, 2);
}

$printId = max(0, (int) ($_GET['print'] ?? 0));
if ($printId > 0) {
    $bill = rl_bill_record($db, $printId);
    if (!$bill) {
        http_response_code(404);
        exit('Bill not found.');
    }
    $billBranchContact = rl_branch_contact_settings((string) ($bill['branch_slug'] ?? 'head-office'));
    $billLiveRates = [];
    try {
        $billLiveRates = rl_fetch_ranlanka_gold_rates()['rates'];
    } catch (Throwable $exception) {
        rl_log_error('Bill live gold prices: ' . $exception->getMessage());
    }
    $billPricesCheckedAt = date('d M Y, h:i A');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo rl_h($bill['bill_number']); ?> | Bill</title>
  <style>
    :root{--brand:#720541;--brand-dark:#4c022a;--gold:#d2aa32;--ink:#28232a;--muted:#746b72;--line:#e3d9df;--soft:#faf5f8}
    *{box-sizing:border-box}body{margin:0;background:#e9e6e8;font:13px "Segoe UI",Arial,sans-serif;color:var(--ink)}.bill{position:relative;width:210mm;min-height:277mm;margin:20px auto;padding:13mm 14mm 11mm;background:#fff;box-shadow:0 18px 50px rgba(42,19,32,.18);overflow:hidden}.bill::before{content:"";position:absolute;inset:0 0 auto;height:7px;background:linear-gradient(90deg,var(--brand-dark),var(--brand),var(--gold))}
    .head{display:grid;grid-template-columns:1fr auto;gap:28px;align-items:start;padding:8px 0 18px;border-bottom:1px solid var(--line)}.brand{display:grid;grid-template-columns:94px 1fr;gap:15px;align-items:center}.brand-logo{display:block;width:94px;height:94px;object-fit:cover;border-radius:50%;border:3px solid var(--gold);box-shadow:0 4px 14px rgba(90,3,54,.16)}.company-name{margin:0 0 6px;color:var(--brand);font-size:17px;font-weight:900;letter-spacing:0;white-space:nowrap}.company-subtitle{margin-bottom:8px;color:var(--gold);font-size:11px;font-weight:800;letter-spacing:.04em;white-space:nowrap}.head-office{line-height:1.5;color:var(--muted);font-size:11px}.head-office strong{color:var(--ink)}.head-office-address{font-weight:600}.company-contact{color:var(--brand);font-weight:800}.title{min-width:190px;text-align:right}.title-kicker{display:block;color:var(--muted);font-size:9px;font-weight:800;letter-spacing:.16em;text-transform:uppercase}.title h2{margin:2px 0 8px;color:var(--brand);font-size:36px;line-height:1;font-weight:900;letter-spacing:.06em}.bill-number{display:inline-block;padding:7px 10px;border-radius:7px;background:var(--soft);color:var(--brand);font-size:13px;font-weight:900}.bill-date{margin-top:7px;color:var(--muted);font-size:11px}
    .document-meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:18px 0}.meta-card{padding:13px 15px;border:1px solid var(--line);border-radius:10px;background:#fff}.meta-label{display:block;margin-bottom:5px;color:var(--muted);font-size:9px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}.meta-card strong{color:var(--brand);font-size:13px}.payment-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;background:#e9f7ef;color:#176b3a;font-size:10px;font-weight:900;text-transform:uppercase}.payment-pill.is-partial{background:#fff4d9;color:#8a5a00}.payment-pill.is-unpaid{background:#fbe9e9;color:#9b2929}.customer{margin:0 0 18px;padding:14px 16px;border:1px solid #e5d3dc;border-left:5px solid var(--brand);border-radius:9px;background:linear-gradient(135deg,#fff,var(--soft));line-height:1.55}.customer-label{display:block;margin-bottom:5px;color:var(--brand);font-size:9px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.customer-name{font-size:15px;font-weight:900}.customer-detail{color:var(--muted);font-size:11px}
    .items-title{display:flex;align-items:center;justify-content:space-between;margin:0 0 8px}.items-title strong{color:var(--brand);font-size:12px;text-transform:uppercase;letter-spacing:.08em}.items-title span{color:var(--muted);font-size:10px}table{width:100%;border-collapse:separate;border-spacing:0;overflow:hidden;border:1px solid var(--line);border-radius:9px}th,td{padding:9px 10px;text-align:left}th{border:0;background:var(--brand);color:#fff;font-size:9px;text-transform:uppercase;letter-spacing:.06em}td{border-bottom:1px solid #eee7eb;font-size:11px}tbody tr:nth-child(even){background:#fcf9fb}tbody tr:last-child td{border-bottom:0}.number{text-align:right}.item-name{font-weight:700;color:#382631}
    .summary-area{display:grid;grid-template-columns:1fr 310px;gap:24px;align-items:start;margin-top:17px}.notes{min-height:80px;padding:12px 14px;border:1px solid var(--line);border-radius:9px;color:var(--muted);font-size:11px;line-height:1.55}.notes strong{display:block;margin-bottom:5px;color:var(--ink)}.totals{width:100%;margin:0;padding:8px 12px;border:1px solid #dfd1d8;border-radius:10px;background:var(--soft)}.totals div{display:flex;justify-content:space-between;gap:12px;padding:6px 4px;color:var(--muted);font-size:11px}.totals div strong{color:var(--ink)}.totals .grand{margin:4px -4px;padding:10px 8px;border:0;border-radius:7px;background:var(--brand);color:#fff;font-size:15px;font-weight:900}.totals .grand span{color:#fff}.totals .balance{border-top:1px dashed #cdb8c3;color:var(--brand);font-weight:900}.totals .balance strong{color:var(--brand)}
    .terms{margin-top:20px;padding:11px 13px;border-radius:8px;background:#fafafa;color:#655d62;font-size:9px;line-height:1.45}.terms strong{display:block;margin-bottom:4px;color:var(--brand);font-size:10px}.bill-footer{display:flex;align-items:center;justify-content:space-between;margin-top:20px;padding-top:10px;border-top:1px solid var(--line);color:#8a8086;font-size:9px}.thank-you{color:var(--brand);font-weight:900;letter-spacing:.04em}.void-stamp{position:absolute;right:70px;top:145px;z-index:2;padding:9px 18px;border:4px solid #b82929;color:#b82929;font-size:28px;font-weight:900;letter-spacing:.1em;transform:rotate(-12deg);opacity:.75}
    .actions{display:flex;justify-content:center;gap:10px;margin:15px}.actions button,.actions a{display:inline-flex;align-items:center;justify-content:center;padding:10px 18px;border:0;border-radius:8px;background:var(--brand);color:#fff;text-decoration:none;font-weight:800;cursor:pointer}.actions a{background:#555}
    @page{size:A4 portrait;margin:0}@media print{html,body{width:210mm;margin:0;padding:0;background:#fff}.bill{width:210mm;min-height:297mm;margin:0;padding:12mm 14mm 10mm;box-shadow:none;font-size:13px;-webkit-print-color-adjust:exact;print-color-adjust:exact}.actions{display:none}.terms{break-inside:avoid}}
    @media screen and (max-width:800px){.bill{width:100%;min-height:0;margin:0;padding:22px 16px}.head{grid-template-columns:1fr}.title{text-align:left}.brand{grid-template-columns:78px 1fr}.brand-logo{width:78px;height:78px}.document-meta,.summary-area{grid-template-columns:1fr}.actions{position:sticky;top:0;z-index:5;margin:0;padding:10px;background:#fff}.title h2{font-size:29px}}
    .gold-prices{margin-top:14px;padding:8px 10px;border-top:2px solid var(--gold);border-bottom:1px solid var(--line);background:var(--soft);break-inside:avoid}.gold-prices-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:7px}.gold-prices-title{display:inline;margin:0;color:var(--brand);font-size:10px;font-weight:800}.gold-prices-unit{margin-left:6px;color:var(--muted);font-size:9px}.gold-prices-date{color:var(--muted);font-size:8px;text-align:right}.gold-prices-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0}.gold-price-card{padding:2px 6px;text-align:center;border-right:1px solid #dfcdd6;white-space:nowrap}.gold-price-card:last-child{border-right:0}.gold-price-karat{color:var(--brand);font-size:10px;font-weight:800;margin-right:5px}.gold-price-amount{color:var(--ink);font-size:11px;font-weight:700}.gold-price-amount small{font-size:8px;font-weight:500;color:var(--muted)}.gold-prices-source{margin-top:6px;color:var(--muted);font-size:7px}@media screen and (max-width:480px){.gold-prices{padding:7px 4px}.gold-prices-head{flex-wrap:wrap}.gold-price-card{padding:2px}.gold-price-karat{font-size:8px;margin-right:2px}.gold-price-amount{font-size:9px}.gold-price-amount small{font-size:7px}}
    .gold-prices,.gold-prices-title,.gold-prices-unit,.gold-prices-date,.gold-price-karat,.gold-price-amount,.gold-price-amount small,.gold-prices-source{color:#000}.gold-prices-title,.gold-price-karat,.gold-price-amount{font-size:9px}
    .bill-items-table th,.bill-items-table td{text-align:center;vertical-align:middle}
  </style>
</head>
<body>
  <div class="actions"><a href="bills.php">Back to Bills</a><button type="button" onclick="window.print()">Print / Save PDF</button></div>
  <article class="bill">
    <?php if ($bill['status'] === 'void'): ?><div class="void-stamp">VOID</div><?php endif; ?>
    <div class="head">
      <div class="brand">
        <img class="brand-logo" src="../assets/images/logo/ranlanka-logo.webp" alt="Ran Lanka Gold circular logo">
        <div>
          <div class="company-name">Ran Lanka Gem &amp; Jewellery (PVT) LTD</div>
          <div class="head-office">
            <span class="head-office-address"><?php echo nl2br(rl_h((string) ($billBranchContact['address'] ?? ''))); ?></span><br>
            <span class="company-contact"><strong>Phone:</strong> <?php echo rl_h(implode(' / ', array_values(array_filter([(string) ($billBranchContact['phone_primary'] ?? ''), (string) ($billBranchContact['phone_secondary'] ?? '')])))); ?><br>
            <strong>Email:</strong> <?php echo rl_h((string) ($billBranchContact['email'] ?? '')); ?><br>
            <strong>Website:</strong> www.ranlanka.lk / www.ranlankagoldbuyer.com</span>
          </div>
        </div>
      </div>
      <div class="title">
        <span class="title-kicker">Customer Document</span>
        <h2>BILL</h2>
        <span class="bill-number"><?php echo rl_h($bill['bill_number']); ?></span>
        <div class="bill-date">Issued: <?php echo rl_h(date('d M Y', strtotime($bill['bill_date']))); ?></div>
        <div class="bill-date">Branch: <?php echo rl_h(rl_branch_label((string) ($bill['branch_slug'] ?? 'head-office'))); ?></div>
      </div>
    </div>
    <div class="document-meta">
      <div class="meta-card"><span class="meta-label">Payment Method</span><strong><?php echo rl_h($bill['payment_method'] === 'cash_bank_transfer' ? 'Half Cash / Half Bank Transfer' : ucwords(str_replace('_', ' ', $bill['payment_method']))); ?></strong></div>
      <div class="meta-card">
        <span class="meta-label">Payment Status</span>
        <span class="payment-pill<?php echo $bill['payment_status'] === 'partial' ? ' is-partial' : ($bill['payment_status'] === 'unpaid' ? ' is-unpaid' : ''); ?>"><?php echo rl_h($bill['payment_status']); ?></span>
      </div>
    </div>
    <div class="customer">
      <span class="customer-label">Bill To</span>
      <div class="customer-name"><?php echo rl_h($bill['customer_name']); ?></div>
      <div class="customer-detail">
        <?php if ($bill['customer_phone'] !== ''): ?><?php echo rl_h($bill['customer_phone']); ?><br><?php endif; ?>
        <?php echo nl2br(rl_h((string) $bill['customer_address'])); ?>
      </div>
    </div>
    <div class="items-title"><strong>Bill Items</strong><span><?php echo count($bill['items']); ?> item(s)</span></div>
    <table class="bill-items-table">
      <thead><tr><th>#</th><th>Item</th><th>KT</th><th class="number">Weight (g)</th><th class="number">Amount</th></tr></thead>
      <tbody>
      <?php foreach ($bill['items'] as $index => $item): ?>
        <tr>
          <td><?php echo $index + 1; ?></td>
          <td class="item-name"><?php echo rl_h($item['item_name']); ?></td>
          <td style="white-space:nowrap"><?php $itemKarat = (string) ($item['karat'] ?? '18 KT - 22 KT'); if ($itemKarat === '18 KT - 24 KT') $itemKarat = '18 KT - 22 KT'; echo rl_h(is_numeric($itemKarat) ? $itemKarat . ' KT' : $itemKarat); ?></td>
          <td class="number"><?php echo rtrim(rtrim(number_format((float) $item['quantity'], 3), '0'), '.'); ?></td>
          <td class="number"><?php echo rl_bill_money($item['line_total']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="summary-area">
      <div class="notes"><strong>Notes</strong><?php echo trim((string) $bill['notes']) !== '' ? nl2br(rl_h((string) $bill['notes'])) : 'No additional notes.'; ?></div>
      <div class="totals">
        <div><span>Total Weight</span><strong><?php echo rtrim(rtrim(number_format(array_sum(array_column($bill['items'], 'quantity')), 3, '.', ''), '0'), '.'); ?> g</strong></div>
        <div><span>Subtotal</span><strong>LKR <?php echo rl_bill_money($bill['subtotal']); ?></strong></div>
        <?php if ((float) $bill['discount'] > 0): ?><div><span>Previous Amount Deduction</span><strong>- LKR <?php echo rl_bill_money($bill['discount']); ?></strong></div><?php endif; ?>
        <div><span>Tax</span><strong>LKR <?php echo rl_bill_money($bill['tax']); ?></strong></div>
        <div class="grand"><span>Grand Total</span><span>LKR <?php echo rl_bill_money($bill['total']); ?></span></div>
        <div><span>Amount Paid</span><strong>LKR <?php echo rl_bill_money($bill['paid_amount']); ?></strong></div>
        <div class="balance"><span>Balance Due</span><strong>LKR <?php echo rl_bill_money($bill['balance_amount']); ?></strong></div>
      </div>
    </div>
    <div class="terms">
      <strong>Terms &amp; Conditions:</strong>
      Gold buying prices are based on prevailing market rates. A standard 1.36% deduction is applied to the gold buying value as a purity adjustment. All gold and jewellery items are verified for weight, purity, and authenticity using industry standards. Customers must provide valid identification when selling gold. Once the valuation is accepted and payment is completed, the transaction is considered final, subject to applicable law. The company is not liable for market price fluctuations after the transaction. All transactions comply with Sri Lankan regulations. Terms and conditions are subject to change without prior notice.
    </div>
    <section class="gold-prices" aria-label="Today's live gold buying prices">
      <div class="gold-prices-head">
        <div><h3 class="gold-prices-title">Today's Live Gold Buying Prices</h3><span class="gold-prices-unit">8g Pawn Price</span></div>
        <span class="gold-prices-date"><?php echo rl_h($billPricesCheckedAt); ?></span>
      </div>
      <?php if ($billLiveRates): ?>
        <div class="gold-prices-grid">
            <?php foreach ($billLiveRates as $rate): ?>
              <div class="gold-price-card">
                <span class="gold-price-karat"><?php echo (int) $rate['karat']; ?> KT</span>
                <span class="gold-price-amount"><small>LKR</small> <?php echo number_format(round((float) $rate['buying_rate'] / 1000) * 1000, 0); ?></span>
              </div>
            <?php endforeach; ?>
        </div>
        <div class="gold-prices-source">Source: www.ranlankagoldbuyer.com.</div>
      <?php else: ?>
        <div>Live prices are temporarily unavailable. Please check www.ranlankagoldbuyer.com.</div>
      <?php endif; ?>
    </section>
    <footer class="bill-footer"><span class="thank-you">Thank you for choosing Ran Lanka Head office.</span></footer>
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
            $billId = max(0, (int) ($_POST['bill_id'] ?? 0));
            if (!rl_bill_record($db, $billId)) {
                throw new RuntimeException('Bill not found or you do not have access to it.');
            }
            $statement = $db->prepare('UPDATE bills SET status = "void" WHERE id = :id');
            $statement->execute(['id' => $billId]);
            rl_audit_log('bill_voided', 'bill', $billId, 'Bill marked void');
            $flash = ['type' => 'success', 'message' => 'Bill marked as void.'];
        } elseif ($action === 'delete') {
            $billId = max(0, (int) ($_POST['bill_id'] ?? 0));
            $billToDelete = rl_bill_record($db, $billId);
            if (!$billToDelete) {
                throw new RuntimeException('Bill was not found.');
            }
            $statement = $db->prepare('DELETE FROM bills WHERE id = :id');
            $statement->execute(['id' => $billId]);
            rl_audit_log('bill_deleted', 'bill', $billId, 'Permanently deleted ' . (string) $billToDelete['bill_number']);
            $flash = ['type' => 'success', 'message' => 'Bill deleted permanently.'];
        } else {
            $names = (array) ($_POST['item_name'] ?? []);
            $quantities = (array) ($_POST['quantity'] ?? []);
            $karats = (array) ($_POST['karat'] ?? []);
            $prices = (array) ($_POST['unit_price'] ?? []);
            $items = [];
            $subtotal = 0.0;
            foreach ($names as $index => $nameValue) {
                $name = trim((string) $nameValue);
                $quantity = round(rl_bill_amount($quantities[$index] ?? 0), 3);
                $unitPrice = rl_bill_amount($prices[$index] ?? 0);
                if ($name === '' || $quantity <= 0) {
                    continue;
                }
                $lineTotal = round($unitPrice, 2);
                $karatValue = trim((string) ($karats[$index] ?? '18 KT - 22 KT'));
                if (!in_array($karatValue, ['18 KT - 22 KT', '18', '19', '20', '21', '22', '23', '24'], true)) {
                    throw new RuntimeException('Please select a valid KT option.');
                }
                $subtotal += $lineTotal;
                $items[] = ['name' => $name, 'karat' => $karatValue, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'line_total' => $lineTotal];
            }
            $customerName = trim((string) ($_POST['customer_name'] ?? ''));
            if ($customerName === '' || !$items) {
                throw new RuntimeException('Customer name and at least one valid item are required.');
            }
            $discount = 0;
            $tax = rl_bill_amount($_POST['tax'] ?? 0);
            $total = round($subtotal + $tax, 2);
            $paymentMethod = (string) ($_POST['payment_method'] ?? 'cash');
            if (!in_array($paymentMethod, ['cash', 'card', 'bank_transfer', 'cash_bank_transfer', 'exchange', 'other'], true)) {
                $paymentMethod = 'other';
            }
            if (in_array($paymentMethod, ['card', 'bank_transfer', 'cash_bank_transfer'], true)) {
                $paid = $total;
                $balance = 0.0;
                $paymentStatus = 'paid';
            } else {
                $paid = min($total, rl_bill_amount($_POST['paid_amount'] ?? 0));
                $balance = max(0, $total - $paid);
                $paymentStatus = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            }
            $db->beginTransaction();
            $billData = [
                'bill_date' => (string) ($_POST['bill_date'] ?? date('Y-m-d')),
                'customer_name' => $customerName,
                'customer_phone' => trim((string) ($_POST['customer_phone'] ?? '')),
                'customer_address' => trim((string) ($_POST['customer_address'] ?? '')),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'paid_amount' => $paid,
                'balance_amount' => $balance,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'notes' => trim((string) ($_POST['notes'] ?? '')),
            ];
            if ($action === 'update') {
                $billId = max(0, (int) ($_POST['bill_id'] ?? 0));
                if (!rl_bill_record($db, $billId)) {
                    throw new RuntimeException('Bill was not found.');
                }
                $billData['id'] = $billId;
                $update = $db->prepare(
                    'UPDATE bills SET
                     bill_date=:bill_date,customer_name=:customer_name,customer_phone=:customer_phone,
                     customer_address=:customer_address,subtotal=:subtotal,discount=:discount,tax=:tax,
                     total=:total,paid_amount=:paid_amount,balance_amount=:balance_amount,
                     payment_method=:payment_method,payment_status=:payment_status,notes=:notes
                     WHERE id=:id'
                );
                $update->execute($billData);
                $deleteItems = $db->prepare('DELETE FROM bill_items WHERE bill_id = :bill_id');
                $deleteItems->execute(['bill_id' => $billId]);
            } else {
                $admin = rl_admin_user();
                $billData['bill_number'] = rl_bill_number($db);
                $billData['admin_id'] = (int) ($admin['id'] ?? 0) ?: null;
                $billData['branch_slug'] = rl_admin_branch_slug();
                $insert = $db->prepare(
                    'INSERT INTO bills
                     (bill_number,bill_date,branch_slug,customer_name,customer_phone,customer_address,subtotal,discount,tax,total,paid_amount,balance_amount,payment_method,payment_status,notes,created_by_admin_id)
                     VALUES
                     (:bill_number,:bill_date,:branch_slug,:customer_name,:customer_phone,:customer_address,:subtotal,:discount,:tax,:total,:paid_amount,:balance_amount,:payment_method,:payment_status,:notes,:admin_id)'
                );
                $insert->execute($billData);
                $billId = (int) $db->lastInsertId();
            }
            $itemInsert = $db->prepare(
                'INSERT INTO bill_items (bill_id,item_name,karat,quantity,unit_price,line_total,sort_order)
                 VALUES (:bill_id,:item_name,:karat,:quantity,:unit_price,:line_total,:sort_order)'
            );
            foreach ($items as $sort => $item) {
                $itemInsert->execute([
                    'bill_id' => $billId,
                    'item_name' => $item['name'],
                    'karat' => $item['karat'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                    'sort_order' => $sort,
                ]);
            }
            $db->commit();
            $wasUpdated = $action === 'update';
            rl_audit_log($wasUpdated ? 'bill_updated' : 'bill_created', 'bill', $billId, $wasUpdated ? 'Updated bill' : 'Created new bill');
            header('Location: ' . ($wasUpdated ? 'bills.php?updated=' . $billId : 'bills.php?print=' . $billId));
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
    $flash = ['type' => 'success', 'message' => 'Bill created successfully.'];
}
if (!empty($_GET['updated'])) {
    $flash = ['type' => 'success', 'message' => 'Bill updated successfully.'];
}
$editId = max(0, (int) ($_GET['edit'] ?? 0));
$editBill = $editId > 0 ? rl_bill_record($db, $editId) : null;
if ($editId > 0 && !$editBill) {
    $flash = ['type' => 'danger', 'message' => 'The bill selected for editing was not found.'];
    $editId = 0;
}
$formBill = $editBill ?: [
    'bill_date' => date('Y-m-d'),
    'customer_name' => '',
    'customer_phone' => '',
    'customer_address' => '',
    'discount' => 0,
    'tax' => 0,
    'paid_amount' => 0,
    'payment_method' => 'cash',
    'notes' => '',
];
$formItems = $editBill && !empty($editBill['items'])
    ? $editBill['items']
    : [['item_name' => 'Old Gold Jewellery Purchase', 'quantity' => 1, 'unit_price' => 0, 'line_total' => 0]];
$search = trim((string) ($_GET['q'] ?? ''));
$today = (new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$dateFrom = (string) ($_GET['date_from'] ?? '');
$dateTo = (string) ($_GET['date_to'] ?? '');
if (!array_key_exists('date_from', $_GET) && !array_key_exists('date_to', $_GET) && $search === '') {
    $dateFrom = $dateTo = $today;
}
foreach (['dateFrom', 'dateTo'] as $dateField) {
    $date = DateTime::createFromFormat('!Y-m-d', $$dateField);
    if (!$date || $date->format('Y-m-d') !== $$dateField) { $$dateField = ''; }
}
$conditions = [];
$params = [];
$branchFilter = rl_admin_is_head_office() ? trim((string) ($_GET['branch'] ?? '')) : '';
if ($search !== '') {
    $conditions[] = '(bill_number LIKE :q OR customer_name LIKE :q OR customer_phone LIKE :q)';
    $params['q'] = '%' . $search . '%';
}
if ($dateFrom !== '') { $conditions[] = 'bill_date >= :date_from'; $params['date_from'] = $dateFrom; }
if ($dateTo !== '') { $conditions[] = 'bill_date <= :date_to'; $params['date_to'] = $dateTo; }
if (!rl_admin_is_head_office()) { $conditions[] = 'COALESCE(branch_slug, "head-office") = :branch_slug'; $params['branch_slug'] = rl_admin_branch_slug(); }
elseif ($branchFilter !== '') { $conditions[] = 'COALESCE(branch_slug, "head-office") = :branch_slug'; $params['branch_slug'] = $branchFilter; }
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$list = $db->prepare('SELECT * FROM bills' . $where . ' ORDER BY bill_date DESC, id DESC');
$list->execute($params);
$bills = $list->fetchAll(PDO::FETCH_ASSOC);
$folderSql = 'SELECT bill_date, COUNT(*) AS bill_count FROM bills WHERE bill_date < :today';
$folderParams = ['today' => $today];
if (!rl_admin_is_head_office()) { $folderSql .= ' AND COALESCE(branch_slug, "head-office") = :branch_slug'; $folderParams['branch_slug'] = rl_admin_branch_slug(); }
elseif ($branchFilter !== '') { $folderSql .= ' AND COALESCE(branch_slug, "head-office") = :branch_slug'; $folderParams['branch_slug'] = $branchFilter; }
$folderSql .= ' GROUP BY bill_date ORDER BY bill_date DESC';
$folderStatement = $db->prepare($folderSql);
$folderStatement->execute($folderParams);
$monthFolders = [];
foreach ($folderStatement->fetchAll(PDO::FETCH_ASSOC) as $folder) {
    $monthFolders[substr((string) $folder['bill_date'], 0, 7)][] = $folder;
}

$pageTitle = 'Bills';
$pageSubtitle = 'Create and print customer bills separately from invoices.';
$activeMenu = 'bills';
include __DIR__ . '/partials/top.php';
?>

<style<?php echo rl_csp_nonce_attr(); ?>>
  .bill-workspace{--bill-primary:#7a0649;--bill-dark:#5a0336;--bill-gold:#d8b43f;--bill-soft:#fbf5f8}
  .bill-page-banner{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:22px 24px;margin-bottom:20px;border-radius:18px;background:linear-gradient(135deg,#5a0336,#8e145a);color:#fff;box-shadow:0 14px 32px rgba(90,3,54,.2)}
  .bill-page-banner-copy{display:flex;align-items:center;gap:16px}.bill-page-banner-icon{display:grid;place-items:center;width:54px;height:54px;flex:0 0 54px;border-radius:16px;background:rgba(255,255,255,.12);border:1px solid rgba(242,201,76,.5);font-size:25px;color:#f2c94c}
  .bill-page-banner h2{margin:0 0 4px;color:#fff;font-size:21px}.bill-page-banner p{margin:0;color:rgba(255,255,255,.78);font-size:13px}.bill-page-banner-note{padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.1);font-size:12px;font-weight:700;white-space:nowrap}
  .bill-editor-card,.bill-history-card{overflow:hidden;border:1px solid rgba(122,6,73,.12);border-radius:18px!important;box-shadow:0 12px 30px rgba(56,27,43,.08)}
  .bill-section-label{display:flex;align-items:center;gap:9px;margin:0 0 14px;color:var(--bill-dark);font-size:15px;font-weight:800}.bill-section-label i{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:#f7e7ef;color:var(--bill-primary)}
  .bill-customer-panel,.bill-payment-panel{padding:18px;border:1px solid #eadde4;border-radius:14px;background:linear-gradient(180deg,#fff,var(--bill-soft))}
  .bill-items-shell{margin-top:20px;padding:18px;border:1px solid #eadde4;border-radius:14px;background:#fff}.bill-items-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
  #billItems{margin:0;table-layout:fixed;min-width:700px}#billItems thead th{padding:10px 9px;border:0;background:#f7edf2;color:#5a0336;font-size:12px;text-transform:uppercase;letter-spacing:.04em}#billItems tbody td{padding:9px;vertical-align:middle}#billItems .form-control,#billItems .form-select{width:100%;min-width:0;min-height:43px;background:#fff;border:1px solid #dfd3da;box-shadow:none;border-radius:8px}#billItems .js-price{text-align:right}
  #billItems .form-control{min-height:43px;border-radius:10px}.bill-add-item{border-style:dashed!important;font-weight:700}.bill-remove-item{width:42px;height:42px;padding:0;border-radius:10px}
  .bill-summary-bar{position:sticky;bottom:10px;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:18px;margin-top:20px;padding:15px 18px;border-radius:14px;background:#43102f;color:#fff;box-shadow:0 12px 28px rgba(40,4,25,.28)}
  .bill-summary-values{display:flex;flex-wrap:wrap;gap:22px}.bill-summary-value span{display:block;color:rgba(255,255,255,.65);font-size:10px;text-transform:uppercase;letter-spacing:.08em}.bill-summary-value strong{display:block;margin-top:2px;color:#fff;font-size:17px}.bill-summary-value.is-balance strong{color:#f2c94c}
  .bill-save-btn{min-height:46px;padding:10px 22px!important;border:1px solid #f2c94c!important;border-radius:11px!important;background:linear-gradient(135deg,#f2c94c,#d8a928)!important;color:#3b0828!important;font-weight:800!important;box-shadow:0 6px 15px rgba(0,0,0,.18)}
  .bill-created-actions{display:flex;align-items:center;justify-content:space-between;gap:12px}.bill-created-actions .btn{white-space:nowrap}
  .bill-history-search{padding:14px;border-radius:13px;background:#f8f3f6}.bill-history-card .admin-table thead th{background:#f7edf2;color:#5a0336;border:0}.bill-number-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border-radius:8px;background:#f7e7ef;color:#6a073f;font-weight:800}
  .bill-action-group{display:flex;flex-wrap:wrap;gap:6px}.bill-empty{padding:36px 15px!important}.bill-empty i{display:block;margin-bottom:8px;font-size:30px;color:#b58a9f}
  @media(max-width:767px){
    .bill-page-banner{align-items:flex-start;padding:18px}.bill-page-banner-note{display:none}.bill-page-banner-icon{width:44px;height:44px;flex-basis:44px}.bill-page-banner h2{font-size:18px}
    .bill-customer-panel,.bill-payment-panel,.bill-items-shell{padding:14px}.bill-items-head{align-items:flex-start;flex-direction:column}.bill-add-item{width:100%}
    #billItems thead{display:none}#billItems,#billItems tbody,#billItems tr,#billItems td{display:block;width:100%}#billItems tr{position:relative;margin-bottom:14px;padding:12px 54px 12px 12px;border:1px solid #e6d4dd;border-radius:13px;background:#fff;box-shadow:0 5px 14px rgba(69,25,49,.07)}#billItems td{padding:5px 0;border:0}#billItems td::before{display:block;margin-bottom:4px;color:#79576a;font-size:10px;font-weight:800;text-transform:uppercase}#billItems td:nth-child(1)::before{content:"Item"}#billItems td:last-child{position:absolute;right:8px;top:8px;width:42px}
    #billItems{min-width:0;table-layout:auto}#billItems td:nth-child(2)::before{content:"KT"}#billItems td:nth-child(3)::before{content:"Weight (g)"}#billItems td:nth-child(4)::before{content:"Amount"}
    .bill-summary-bar{position:static;align-items:stretch;flex-direction:column}.bill-summary-values{display:grid;grid-template-columns:1fr 1fr}.bill-save-btn{width:100%}
    .bill-created-actions{align-items:stretch;flex-direction:column}.bill-created-actions .btn{width:100%}.bill-action-group{display:grid;grid-template-columns:1fr 1fr}.bill-action-group .btn,.bill-action-group form,.bill-action-group form button{width:100%}
  }
</style>

<div class="bill-workspace">
<section class="bill-page-banner">
  <div class="bill-page-banner-copy">
    <div class="bill-page-banner-icon"><i class="bi bi-receipt"></i></div>
    <div><h2>Customer Billing Workspace</h2><p>Create, collect payment, print, and safely retain every bill.</p></div>
  </div>
  <div class="bill-page-banner-note"><i class="bi bi-shield-check me-1"></i> Separate from invoices</div>
</section>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>">
    <?php if (!empty($_GET['created'])): ?>
      <div class="bill-created-actions"><span><i class="bi bi-check-circle-fill me-2"></i><?php echo rl_h($flash['message']); ?></span><a class="btn btn-sm btn-success" target="_blank" href="bills.php?print=<?php echo (int) $_GET['created']; ?>"><i class="bi bi-printer me-1"></i> Print New Bill</a></div>
    <?php else: ?>
      <?php echo rl_h($flash['message']); ?>
    <?php endif; ?>
  </div>
<?php endif; ?>

<section class="admin-section-card bill-editor-card mb-4" id="billEditor">
  <div class="admin-section-head">
    <div>
      <h2><?php echo $editBill ? 'Edit ' . rl_h($editBill['bill_number']) : 'Create New Bill'; ?></h2>
      <p><?php echo $editBill ? 'Update this saved bill without changing its bill number.' : 'This does not create or change an invoice.'; ?></p>
    </div>
    <?php if ($editBill): ?><a class="btn btn-sm btn-outline-secondary" href="bills.php"><i class="bi bi-x-lg me-1"></i> Cancel Edit</a><?php endif; ?>
  </div>
  <form method="post" id="billForm">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="<?php echo $editBill ? 'update' : 'create'; ?>">
    <?php if ($editBill): ?><input type="hidden" name="bill_id" value="<?php echo (int) $editBill['id']; ?>"><?php endif; ?>
    <div class="bill-customer-panel">
    <h3 class="bill-section-label"><i class="bi bi-person"></i> Customer Details</h3>
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Bill Date</label><input class="form-control" type="date" name="bill_date" value="<?php echo rl_h($formBill['bill_date']); ?>" required></div>
      <div class="col-md-3"><label class="form-label">Customer Name</label><input class="form-control" name="customer_name" maxlength="150" value="<?php echo rl_h($formBill['customer_name']); ?>" required></div>
      <div class="col-md-3"><label class="form-label">Phone</label><input class="form-control" name="customer_phone" maxlength="40" value="<?php echo rl_h($formBill['customer_phone']); ?>"></div>
      <div class="col-md-3"><label class="form-label">Address</label><input class="form-control" name="customer_address" maxlength="255" value="<?php echo rl_h($formBill['customer_address']); ?>"></div>
    </div>
    </div>
    <div class="bill-items-shell">
    <div class="bill-items-head"><h3 class="bill-section-label mb-0"><i class="bi bi-bag"></i> Bill Items</h3><button class="btn btn-outline-secondary bill-add-item" type="button" id="addBillItem"><i class="bi bi-plus-lg"></i> Add Another Item</button></div>
    <div class="table-responsive mt-4">
      <table class="table align-middle" id="billItems">
        <thead><tr><th style="width:36%">Item</th><th style="width:22%">KT</th><th style="width:16%">Weight (g)</th><th style="width:20%">Amount</th><th style="width:6%"></th></tr></thead>
        <tbody>
          <?php foreach ($formItems as $formItem): ?>
          <tr>
            <td><input class="form-control" name="item_name[]" value="<?php echo rl_h($formItem['item_name']); ?>" required></td>
            <td><select class="form-select" name="karat[]" aria-label="Item KT"><?php echo rl_bill_karat_options($formItem['karat'] ?? null); ?></select></td>
            <td><input class="form-control js-qty" type="number" name="quantity[]" min="0.001" step="0.001" value="<?php echo rl_h($formItem['quantity']); ?>" required></td>
            <td><input class="form-control js-price js-money-field" type="text" inputmode="decimal" name="unit_price[]" value="<?php echo rl_h(number_format((float) $formItem['unit_price'], 2, '.', ',')); ?>" required></td>
            <td><button class="btn btn-outline-danger js-remove bill-remove-item" type="button" aria-label="Remove item"><i class="bi bi-trash"></i></button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    </div>
    <div class="bill-payment-panel mt-3">
    <h3 class="bill-section-label"><i class="bi bi-wallet2"></i> Payment Details</h3>
    <div class="row g-3 mt-2">
      <div class="col-md-2"><label class="form-label">Tax</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="tax" value="<?php echo rl_h(number_format((float) $formBill['tax'], 2, '.', ',')); ?>"></div>
      <div class="col-md-2"><label class="form-label">Paid Amount</label><input class="form-control js-summary js-money-field" type="text" inputmode="decimal" name="paid_amount" value="<?php echo rl_h(number_format((float) $formBill['paid_amount'], 2, '.', ',')); ?>"></div>
      <div class="col-md-3"><label class="form-label">Payment Method</label><select class="form-select" name="payment_method" id="billPaymentMethod">
        <?php foreach (['cash' => 'Cash', 'card' => 'Card - Paid', 'bank_transfer' => 'Bank Transfer - Paid', 'cash_bank_transfer' => 'Half Cash / Half Bank Transfer', 'exchange' => 'Exchange', 'other' => 'Other'] as $methodValue => $methodLabel): ?>
          <option value="<?php echo rl_h($methodValue); ?>"<?php echo $formBill['payment_method'] === $methodValue ? ' selected' : ''; ?>><?php echo rl_h($methodLabel); ?></option>
        <?php endforeach; ?>
      </select><small class="form-text text-muted">Card and bank transfer are automatically marked paid.</small></div>
      <div class="col-md-3"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="500" value="<?php echo rl_h($formBill['notes']); ?>"></div>
    </div>
    </div>
    <div class="bill-summary-bar">
      <div class="bill-summary-values">
        <div class="bill-summary-value"><span>Total Weight</span><strong><span id="billTotalWeight">0</span> g</strong></div>
        <div class="bill-summary-value"><span>Grand Total</span><strong>LKR <span id="billGrandTotal">0.00</span></strong></div>
        <div class="bill-summary-value is-balance"><span>Balance Due</span><strong>LKR <span id="billBalance">0.00</span></strong></div>
      </div>
      <button class="btn bill-save-btn" type="submit"><i class="bi bi-check2-circle me-1"></i> <?php echo $editBill ? 'Save Bill Changes' : 'Save &amp; Create Bill'; ?></button>
    </div>
  </form>
</section>

<section class="admin-section-card bill-history-card">
  <div class="admin-section-head"><div><h2>Bill History</h2><p>Search, edit, print, void, or delete saved bills.</p></div></div>
  <form class="row g-2 mb-3 bill-history-search" method="get" action="bills.php#billHistory"><div class="col-md-4"><label for="billSearch">Search bills</label><input class="form-control" id="billSearch" name="q" value="<?php echo rl_h($search); ?>" placeholder="Search bill number, customer, or phone"></div><div class="col-md-2"><label for="billDateFrom">From date</label><input class="form-control" id="billDateFrom" type="date" name="date_from" value="<?php echo rl_h($dateFrom); ?>"></div><div class="col-md-2"><label for="billDateTo">To date</label><input class="form-control" id="billDateTo" type="date" name="date_to" value="<?php echo rl_h($dateTo); ?>"></div><div class="col-auto align-self-end"><button class="btn btn-outline-secondary">Search</button></div></form>
  <div id="billHistory" class="mb-3"><a class="btn btn-sm btn-outline-primary" href="?date_from=<?php echo rl_h($today); ?>&amp;date_to=<?php echo rl_h($today); ?>#billHistory">Today</a> <a class="btn btn-sm btn-outline-secondary" href="?date_from=&amp;date_to=#billHistory">All dates</a></div>
  <details class="mb-3"><summary>Previous months (<?php echo count($monthFolders); ?>)</summary><div class="mt-2"><?php foreach ($monthFolders as $month => $folders): ?><details class="mb-2"><summary><?php echo rl_h(date('F Y', strtotime($month . '-01'))); ?> (<?php echo (int) array_sum(array_column($folders, 'bill_count')); ?> bills)</summary><div class="d-flex flex-wrap gap-2 mt-2"><?php foreach ($folders as $folder): $folderDate = (string) $folder['bill_date']; ?><a class="btn btn-sm btn-outline-secondary" href="?date_from=<?php echo rl_h($folderDate); ?>&amp;date_to=<?php echo rl_h($folderDate); ?>#billHistory">&#128193; <?php echo rl_h($folderDate); ?> (<?php echo (int) $folder['bill_count']; ?>)</a><?php endforeach; ?></div></details><?php endforeach; ?></div></details>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead><tr><th>Bill</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$bills): ?><tr><td colspan="7" class="text-center text-muted bill-empty"><i class="bi bi-receipt"></i>No bills found. Create your first bill above.</td></tr><?php endif; ?>
      <?php foreach ($bills as $bill): ?>
        <tr>
          <td data-label="Bill"><span class="bill-number-chip"><i class="bi bi-receipt"></i><?php echo rl_h($bill['bill_number']); ?></span><br><small class="text-muted">Issued by: <?php echo rl_h(rl_branch_label((string) ($bill['branch_slug'] ?? 'head-office'))); ?></small></td>
          <td data-label="Date"><?php echo rl_h($bill['bill_date']); ?></td>
          <td data-label="Customer"><?php echo rl_h($bill['customer_name']); ?><br><small><?php echo rl_h($bill['customer_phone']); ?></small></td>
          <td data-label="Total">LKR <?php echo rl_bill_money($bill['total']); ?><br><small>Balance: <?php echo rl_bill_money($bill['balance_amount']); ?></small></td>
          <td data-label="Payment"><span class="badge bg-<?php echo $bill['payment_status'] === 'paid' ? 'success' : ($bill['payment_status'] === 'partial' ? 'warning' : 'secondary'); ?>"><?php echo rl_h(ucfirst($bill['payment_status'])); ?></span></td>
          <td data-label="Status"><?php echo $bill['status'] === 'void' ? '<span class="badge bg-danger">Void</span>' : '<span class="badge bg-success">Active</span>'; ?></td>
          <td data-label="Actions"><div class="bill-action-group">
            <?php $whatsappBillUrl = rl_bill_whatsapp_url($bill); ?>
            <?php if ($whatsappBillUrl !== ''): ?><a class="btn btn-sm btn-success" href="<?php echo rl_h($whatsappBillUrl); ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Send WhatsApp</a><?php endif; ?>
            <a class="btn btn-sm btn-outline-primary" href="bills.php?print=<?php echo (int) $bill['id']; ?>" target="_blank"><i class="bi bi-printer"></i> Print</a>
            <a class="btn btn-sm btn-outline-secondary" href="bills.php?edit=<?php echo (int) $bill['id']; ?>#billEditor"><i class="bi bi-pencil-square"></i> Edit</a>
            <?php if ($bill['status'] !== 'void'): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Mark this bill as void?');">
              <?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="void"><input type="hidden" name="bill_id" value="<?php echo (int) $bill['id']; ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit">Void</button>
            </form>
            <?php endif; ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Permanently delete <?php echo rl_h($bill['bill_number']); ?> and all its items? This cannot be undone.');">
              <?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="bill_id" value="<?php echo (int) $bill['id']; ?>">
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

<template id="billItemTemplate">
  <tr>
    <td><input class="form-control" name="item_name[]" value="Old Gold Jewellery Purchase" required></td>
    <td><select class="form-select" name="karat[]" aria-label="Item KT"><?php echo rl_bill_karat_options(); ?></select></td>
    <td><input class="form-control js-qty" type="number" name="quantity[]" min="0.001" step="0.001" value="1" required></td>
    <td><input class="form-control js-price js-money-field" type="text" inputmode="decimal" name="unit_price[]" value="0.00" required></td>
    <td><button class="btn btn-outline-danger js-remove bill-remove-item" type="button" aria-label="Remove item"><i class="bi bi-trash"></i></button></td>
  </tr>
</template>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function(){
  const form = document.getElementById('billForm');
  const fields = {name: form.elements.customer_name, phone: form.elements.customer_phone, address: form.elements.customer_address};
  const choices = document.createElement('div');
  const details = document.createElement('div');
  details.className = 'col-12 small fw-semibold';
  details.setAttribute('role','status');
  details.hidden = true;
  fields.address.parentElement.after(details);
  function customerLabel(row){
    return [row.phone, row.alternate, row.name, row.address].filter(Boolean).join(' · ');
  }
  choices.className = 'list-group shadow position-absolute bg-white';
  choices.style.cssText = 'z-index:1050;max-width:min(420px,85vw);max-height:240px;overflow:auto';
  const auto = new Set();
  let timer, revision = 0;
  function closeChoices(){
    clearTimeout(timer);
    revision++;
    choices.remove();
  }
  function fillCustomer(row, source){
    closeChoices();
    details.textContent = customerLabel(row);
    details.hidden = false;
    for(const [key,input] of Object.entries(fields)){
      if(key === source || (source && input.value.trim())) continue;
      input.value = row[key] || '';
      auto.add(key);
    }
  }
  const normalizeName = value => value.replace(/\s/g,'').toLowerCase();
  const normalizePhone = value => (value || '').replace(/\D/g,'').replace(/^(?:0094|94|0)(?=\d{9}$)/,'');
  for(const [key,input] of Object.entries(fields)){
    input.autocomplete = 'off';
    input.addEventListener('input',()=>{
      closeChoices();
      details.hidden = true;
      auto.delete(key);
      if(key === 'address') return;
      for(const other of auto) fields[other].value = '';
      auto.clear();
      const value = input.value.trim(), ticket = revision;
      const phone = key === 'phone';
      const term = phone ? normalizePhone(value) : normalizeName(value);
      if(term.length < (phone ? 4 : 2)) return;
      timer = setTimeout(async ()=>{
        try {
          const response = await fetch('bills.php?' + new URLSearchParams({action:'customer_search',field:key,q:value}));
          const rows = await response.json();
          if(ticket !== revision || !rows.length) return;
          const exact = rows.filter(row => phone ? term.length >= 9 && normalizePhone(row.phone) === term : normalizeName(row.name) === term);
          if(exact.length === 1) return fillCustomer(exact[0],key);
          choices.replaceChildren();
          for(const row of (exact.length ? exact : rows).slice(0,20)){
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'list-group-item list-group-item-action';
            button.textContent = customerLabel(row);
            button.onclick = ()=>fillCustomer(row,null);
            choices.append(button);
          }
          input.after(choices);
        } catch(error){ console.warn('Customer lookup unavailable',error); }
      },250);
    });
  }
  document.addEventListener('pointerdown',event=>{
    if(!choices.contains(event.target) && !Object.values(fields).includes(event.target)) closeChoices();
  });
  form.addEventListener('keydown',event=>{ if(event.key === 'Escape') closeChoices(); });
  var tbody=document.querySelector('#billItems tbody'),template=document.getElementById('billItemTemplate');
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
    var totalWeight=0;
    tbody.querySelectorAll('tr').forEach(function(row){
      totalWeight+=amount(row.querySelector('.js-qty').value);
      var line=Math.round((amount(row.querySelector('.js-price').value)+Number.EPSILON)*100)/100;
      subtotal+=line;
    });
    var paidInput=document.querySelector('[name="paid_amount"]');
    var paymentMethod=document.getElementById('billPaymentMethod').value;
    var tax=amount(document.querySelector('[name="tax"]').value);
    var total=Math.round((subtotal+tax+Number.EPSILON)*100)/100;
    if(paymentMethod==='card'||paymentMethod==='bank_transfer'||paymentMethod==='cash_bank_transfer'){
      paidInput.value=displayMoney(total);
      paidInput.readOnly=true;
      paidInput.dataset.autoPaid='1';
    }else{
      paidInput.readOnly=false;
      if(paymentMethod==='cash' && (paidInput.dataset.autoPaid==='1' || amount(paidInput.value)===0)){
        paidInput.value=displayMoney(total);
        paidInput.dataset.autoPaid='1';
      }else if(paidInput.dataset.autoPaid==='1'){
        paidInput.value='0.00';
        delete paidInput.dataset.autoPaid;
      }
    }
    var paid=amount(paidInput.value);
    document.getElementById('billTotalWeight').textContent=totalWeight.toFixed(3).replace(/\.?0+$/,'');
    document.getElementById('billGrandTotal').textContent=displayMoney(total);
    document.getElementById('billBalance').textContent=displayMoney(Math.max(0,total-paid));
  }
  document.getElementById('addBillItem').addEventListener('click',function(){tbody.appendChild(template.content.cloneNode(true));calculate()});
  document.getElementById('billForm').addEventListener('input',function(event){
    if(event.target.classList.contains('js-money-field'))event.target.value=formatMoneyInput(event.target.value);
    if(event.target.name==='paid_amount')event.target.dataset.autoPaid='0';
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
