<?php
// Dompdf integration for PDF export
require_once __DIR__ . '/../includes/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
require_once __DIR__ . '/../includes/app.php';

rl_ensure_invoices_table();

$pageTitle = 'Ran Lanka Invoice Test';
$pageSubtitle = 'Separate test invoice page for the Ran Lanka layout.';
$activeMenu = 'invoices';
$flash = ['type' => '', 'message' => ''];
$siteSettings = rl_site_settings();

function rl_invoice_money(float $amount): string
{
    return number_format($amount, 2);
}

function rl_invoice_parse_amount($value): float
{
    return (float) str_replace(',', '', trim((string) $value));
}

function rl_invoice_form_money($value, bool $showZero = false): string
{
    $amount = rl_invoice_parse_amount($value);
    if ($amount <= 0) {
        return $showZero ? '0' : '';
    }

    return rtrim(rtrim(number_format($amount, 2), '0'), '.');
}

function rl_invoice_customer_whatsapp_link(string $phone, string $message): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strpos($digits, '00') === 0) {
        $digits = substr($digits, 2);
    }
    if (strpos($digits, '0') === 0) {
        $digits = '94' . substr($digits, 1);
    } elseif (strlen($digits) === 9 && strpos($digits, '7') === 0) {
        $digits = '94' . $digits;
    }
    if (!preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
        return '';
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

function rl_invoice_bambalapitiya_address(): string
{
    return (string) rl_branch_contact_settings()['address'];
}

function rl_invoice_company_name(): string
{
    return 'Ran Lanka Gem & Jewellery (PVT) LTD.';
}

function rl_invoice_company_phone(): string
{
    $settings = rl_branch_contact_settings();
    return implode(' / ', array_values(array_filter([(string) ($settings['phone_primary'] ?? ''), (string) ($settings['phone_secondary'] ?? '')])));
}

function rl_invoice_company_email(): string
{
    return (string) rl_branch_contact_settings()['email'];
}

function rl_invoice_company_websites(): string
{
    return 'www.ranlanka.lk / www.ranlankagoldbuyer.com';
}

function rl_invoice_pdf_escape(string $text): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
}

function rl_invoice_rows_from_record(array $invoice): array
{
  $rawJson = trim((string) ($invoice['item_rows_json'] ?? ''));
  if ($rawJson !== '') {
    $decoded = json_decode($rawJson, true);
    if (is_array($decoded)) {
      $rows = [];
      foreach ($decoded as $row) {
        if (!is_array($row)) {
          continue;
        }
        $name = trim((string) ($row['name'] ?? ''));
        $qty = max(0, (float) ($row['qty'] ?? 0));
        $gram = max(0, (float) ($row['gram'] ?? 0));
        $price = max(0, rl_invoice_parse_amount($row['price'] ?? 0));
        $line_total = max(0, rl_invoice_parse_amount($row['line_total'] ?? 0));
        if ($name === '' || ($qty <= 0 && $gram <= 0)) {
          continue;
        }
        $rows[] = [
          'name' => $name,
          'qty' => $qty,
          'gram' => $gram,
          'price' => $price,
          'line_total' => $line_total,
        ];
      }
      if ($rows) {
        return $rows;
      }
    }
  }

  return [[
    'name' => trim((string) ($invoice['item_description'] ?? '')) ?: 'Item',
    'qty' => 1,
    'gram' => 0,
    'price' => (float) ($invoice['amount'] ?? 0),
    'line_total' => (float) ($invoice['amount'] ?? 0),
  ]];
}

function rl_invoice_total_grams(array $itemRows): float
{
    $total = 0.0;
    foreach ($itemRows as $row) {
        $total += max(0, (float) ($row['gram'] ?? 0));
    }
    return $total;
}

function rl_invoice_saved_customers(): array
{
    $db = rl_db();
    if (!$db) {
        return [];
    }

    try {
        $statement = $db->query(
            'SELECT customer_name, customer_address, customer_email, customer_phone, customer_id_number
             FROM invoices
             WHERE customer_name <> ""
             ORDER BY created_at DESC, id DESC
             LIMIT 300'
        );
        $customers = [];
        $seen = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $name = trim((string) ($row['customer_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $key = strtolower(preg_replace('/\s+/', ' ', $name));
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $customers[] = [
                'name' => $name,
                'address' => (string) ($row['customer_address'] ?? ''),
                'email' => (string) ($row['customer_email'] ?? ''),
                'phone' => (string) ($row['customer_phone'] ?? ''),
                'id_number' => (string) ($row['customer_id_number'] ?? ''),
            ];
        }

        return $customers;
    } catch (Throwable $exception) {
        rl_log_error('Invoice customer autofill error: ' . $exception->getMessage());
        return [];
    }
}

// Keep note saving compatible with deployments using an older shared invoice writer.
function rl_invoice_ensure_notes_storage(): void
{
    $db = rl_db();
    if (!$db) throw new RuntimeException('Database connection is not available.');
    if (!$db->query("SHOW COLUMNS FROM invoices LIKE 'notes'")->fetch()) {
        $db->exec('ALTER TABLE invoices ADD COLUMN notes TEXT NULL AFTER item_rows_json');
    }
}

function rl_invoice_save_note(int $invoiceId, string $note): void
{
    $db = rl_db();
    if (!$db) throw new RuntimeException('Database connection is not available.');
    $note = trim($note);
    $statement = $db->prepare('UPDATE invoices SET notes = :notes WHERE id = :id');
    $statement->execute(['notes' => $note === '' ? null : $note, 'id' => $invoiceId]);
    $check = $db->prepare('SELECT notes FROM invoices WHERE id = :id');
    $check->execute(['id' => $invoiceId]);
    if (trim((string) $check->fetchColumn()) !== $note) {
        throw new RuntimeException('The invoice note could not be saved. Please try again.');
    }
}

function rl_invoice_payload_from_post(): array
{
    $itemNames = (array) ($_POST['item_name'] ?? []);
    $itemQtys = (array) ($_POST['item_qty'] ?? []);
    $itemGrams = (array) ($_POST['item_gram'] ?? []);
    $itemPrices = (array) ($_POST['item_price'] ?? []);
    $itemTotals = (array) ($_POST['item_total'] ?? []);

    $itemRows = [];
    $computedAmount = 0.0;
    $maxRows = max(count($itemNames), count($itemQtys), count($itemGrams), count($itemPrices), count($itemTotals));
    for ($i = 0; $i < $maxRows; $i++) {
      $name = trim((string) ($itemNames[$i] ?? ''));
      $qty = max(0, (float) ($itemQtys[$i] ?? 0));
      $gram = max(0, (float) ($itemGrams[$i] ?? 0));
      $price = max(0, rl_invoice_parse_amount($itemPrices[$i] ?? 0));
      $total = max(0, rl_invoice_parse_amount($itemTotals[$i] ?? 0));
      if ($name === '' || ($qty <= 0 && $gram <= 0)) {
        continue;
      }
      $itemRows[] = ['name' => $name, 'qty' => $qty, 'gram' => $gram, 'price' => $price, 'line_total' => $total];
      $computedAmount += $total;
    }

    if (!$itemRows) {
      throw new RuntimeException('Please add at least one invoice item row with QTY or gram and price.');
    }

    $itemSummary = implode(', ', array_map(static function (array $row): string {
      return (string) $row['name'];
    }, $itemRows));
    $discount = rl_invoice_parse_amount($_POST['discount'] ?? 0);
    $total = max(0, $computedAmount - $discount);
    $paymentType = (string) ($_POST['payment_type'] ?? '');
    $advancePaymentCashInput = trim((string) ($_POST['advance_payment_cash'] ?? ''));
    $advancePaymentCash = $advancePaymentCashInput !== ''
        ? rl_invoice_parse_amount($advancePaymentCashInput)
        : null;
    $advancePaymentType = trim((string) ($_POST['advance_payment_type'] ?? ''));

    return [
        'invoice_number' => (string) ($_POST['invoice_number'] ?? ''),
        'invoice_date' => (string) ($_POST['invoice_date'] ?? date('Y-m-d')),
        'company_name' => rl_invoice_company_name(),
        'company_address' => rl_invoice_bambalapitiya_address(),
        'company_email' => rl_invoice_company_email(),
        'company_phone' => rl_invoice_company_phone(),
        'customer_name' => (string) ($_POST['customer_name'] ?? ''),
        'customer_address' => (string) ($_POST['customer_address'] ?? ''),
        'customer_email' => (string) ($_POST['customer_email'] ?? ''),
        'customer_phone' => (string) ($_POST['customer_phone'] ?? ''),
        'customer_phone_alt' => (string) ($_POST['customer_phone_alt'] ?? ''),
        'customer_id_number' => (string) ($_POST['customer_id_number'] ?? ''),
        'payment_type' => (string) ($_POST['payment_type'] ?? ''),
        'advance_payment_type' => $advancePaymentType,
        'show_stamp' => !empty($_POST['show_stamp']) ? 1 : 0,
        'item_description' => $itemSummary,
        'notes' => trim((string) ($_POST['notes'] ?? '')),
        'item_rows_json' => json_encode($itemRows),
        'amount' => $computedAmount,
        'discount' => $discount,
        'paid_amount' => $advancePaymentCash,
    ];
}

function rl_invoice_pdf_from_record(array $invoice, array $settings): string
{
  $headerName = rl_invoice_company_name();
  $branchContact = rl_branch_contact_settings((string) ($invoice['branch_slug'] ?? 'head-office'));
  $address = (string) ($branchContact['address'] ?? '');
  $companyEmail = (string) ($branchContact['email'] ?? '');
  $companyPhone = implode(' / ', array_values(array_filter([(string) ($branchContact['phone_primary'] ?? ''), (string) ($branchContact['phone_secondary'] ?? '')])));

    $itemRows = rl_invoice_rows_from_record($invoice);
    $totalGrams = rl_invoice_total_grams($itemRows);
    $hasPaidAmount = (float) ($invoice['paid_amount'] ?? 0) > 0;
    $balanceAmount = $hasPaidAmount
      ? (float) ($invoice['balance_amount'] ?? max(0, (float) ($invoice['total'] ?? 0) - (float) ($invoice['paid_amount'] ?? 0)))
      : null;

    $lines = [
        $headerName,
        'Branch: ' . rl_branch_label((string) ($invoice['branch_slug'] ?? 'head-office')),
        $address,
      ($companyPhone !== '' ? 'Phone: ' . $companyPhone : ''),
      ($companyEmail !== '' ? 'Email: ' . $companyEmail : ''),
      'Website: ' . rl_invoice_company_websites(),
        'Invoice Number: ' . (string) ($invoice['invoice_number'] ?? ''),
        'Invoice Date: ' . (string) ($invoice['invoice_date'] ?? ''),
        str_repeat('-', 70),
        'Customer Name: ' . (string) ($invoice['customer_name'] ?? ''),
        trim((string) ($invoice['customer_id_number'] ?? '')) !== '' ? 'Customer ID: ' . (string) $invoice['customer_id_number'] : '',
        'Customer Address: ' . preg_replace('/\s+/', ' ', (string) ($invoice['customer_address'] ?? '')),
        'Customer Email: ' . (string) ($invoice['customer_email'] ?? ''),
        'Customer Phone: ' . (string) ($invoice['customer_phone'] ?? ''),
        str_repeat('-', 70),
        'No   Item                      Qty      Gram(g)    Price         Line Total',
        str_repeat('-', 70),
      ];

      foreach ($itemRows as $idx => $row) {
        $line = sprintf(
          '%-4s %-25s %-8s %-10s %-13s %-13s',
          (string) ($idx + 1),
          substr((string) $row['name'], 0, 25),
          rtrim(rtrim(number_format((float) $row['qty'], 2, '.', ''), '0'), '.'),
          rtrim(rtrim(number_format((float) $row['gram'], 2, '.', ''), '0'), '.'),
          number_format((float) $row['price'], 2, '.', ''),
          number_format((float) $row['line_total'], 2, '.', '')
        );
        $lines[] = $line;
      }

      $lines = array_values(array_filter($lines, static function ($line): bool {
        return trim((string) $line) !== '';
      }));

      $totalLines = [
        str_repeat('-', 70),
        'Total Grams: ' . rtrim(rtrim(number_format($totalGrams, 2, '.', ''), '0'), '.') . ' g',
        'Amount: ' . rl_invoice_money((float) ($invoice['amount'] ?? 0)),
        'Discount: ' . rl_invoice_money((float) ($invoice['discount'] ?? 0)),
        'Total: ' . rl_invoice_money((float) ($invoice['total'] ?? 0)),
        'Payment Type: ' . (string) ($invoice['payment_type'] ?? ''),
      ];
      if ($hasPaidAmount) {
        $totalLines[] = 'Advance Payment (' . (string) ($invoice['advance_payment_type'] ?? 'Cash') . '): ' . rl_invoice_money((float) ($invoice['paid_amount'] ?? 0));
        $totalLines[] = 'Balance: ' . rl_invoice_money((float) $balanceAmount);
      }
      $totalLines = array_merge($totalLines, [
        str_repeat('-', 70),
        'Authorized Signature: ____________________     Customer Signature: ____________________',
      ]);

      $lines = array_merge($lines, $totalLines);
      if (trim((string) ($invoice['notes'] ?? '')) !== '') {
          $lines[] = 'Notes:';
          foreach (explode("\n", wordwrap(str_replace(["\r\n", "\r"], "\n", (string) $invoice['notes']), 70, "\n", true)) as $noteLine) {
              $lines[] = $noteLine;
          }
      }

    $content = "BT\n/F1 12 Tf\n50 800 Td\n";
    foreach ($lines as $index => $line) {
        if ($index > 0) {
            $content .= "0 -18 Td\n";
        }
        $content .= '(' . rl_invoice_pdf_escape($line) . ") Tj\n";
    }
    $content .= "ET\n";

    $objects = [];
    $objects[] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';
    $objects[] = '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj';
    $objects[] = '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj';
    $objects[] = '4 0 obj << /Length ' . strlen($content) . ' >> stream' . "\n" . $content . 'endstream endobj';
    $objects[] = '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';

    $pdf = "%PDF-1.4\n";
    $offsets = [0];

    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object . "\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= 'xref' . "\n";
    $pdf .= '0 ' . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
    }

    $pdf .= 'trailer << /Size ' . (count($objects) + 1) . ' /Root 1 0 R >>' . "\n";
    $pdf .= 'startxref' . "\n";
    $pdf .= $xrefOffset . "\n";
    $pdf .= "%%EOF";

    return $pdf;
}

function rl_invoice_html(array $invoice, array $settings, bool $forPrint = false, bool $embedAssets = false, bool $autoPrint = false, string $publicDownloadUrl = ''): string
{
  $logoPath = '../assets/images/logo/ranlanka-logo.png';
  $stampPath = '../assets/images/invoice/ran-lanka-certified-stamp-gold.png';
  $watermarkPath = '../assets/images/logo/ran-lanka-watermark-no-tagline.webp';
  if ($embedAssets) {
    $logoFile = __DIR__ . '/../assets/images/logo/ranlanka-logo.png';
    if (is_file($logoFile)) {
      $logoBinary = @file_get_contents($logoFile);
      if ($logoBinary !== false) {
        $logoPath = 'data:image/png;base64,' . base64_encode($logoBinary);
      }
    }
    $stampFile = __DIR__ . '/../assets/images/invoice/ran-lanka-certified-stamp-gold.png';
    if (is_file($stampFile)) {
      $stampBinary = @file_get_contents($stampFile);
      if ($stampBinary !== false) {
        $stampPath = 'data:image/png;base64,' . base64_encode($stampBinary);
      }
    }
    $watermarkFile = __DIR__ . '/../assets/images/logo/ran-lanka-watermark-no-tagline.webp';
    if (is_file($watermarkFile)) {
      $watermarkBinary = @file_get_contents($watermarkFile);
      if ($watermarkBinary !== false) {
        $watermarkPath = 'data:image/webp;base64,' . base64_encode($watermarkBinary);
      }
    }
  }

  $itemRows = rl_invoice_rows_from_record($invoice);
  $totalGrams = rl_invoice_total_grams($itemRows);
  $companyName = rl_invoice_company_name();
  $branchContact = rl_branch_contact_settings((string) ($invoice['branch_slug'] ?? 'head-office'));
  $companyAddress = (string) ($branchContact['address'] ?? '');
  $companyEmail = (string) ($branchContact['email'] ?? '');
  $companyPhone = implode(' / ', array_values(array_filter([(string) ($branchContact['phone_primary'] ?? ''), (string) ($branchContact['phone_secondary'] ?? '')])));
  $hasPaidAmount = (float) ($invoice['paid_amount'] ?? 0) > 0;
  $balanceAmount = $hasPaidAmount
    ? (float) ($invoice['balance_amount'] ?? max(0, (float) ($invoice['total'] ?? 0) - (float) ($invoice['paid_amount'] ?? 0)))
    : null;

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo rl_h((string) ($invoice['invoice_number'] ?? 'Invoice')); ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .sheet {
      position: relative;
      max-width: 900px;
      margin: 0 auto;
      background: #fff;
      border-radius: 18px;
      border: 4px double #7a0649;
      padding: 32px;
      box-shadow: 0 8px 32px rgba(122,6,73,0.08);
    }
    .sheet::before {
      content: "";
      position: absolute;
      inset: 8px;
      border: 1px solid #d7a62b;
      border-radius: 11px;
      pointer-events: none;
      z-index: 3;
    }
    .invoice-watermark { position: absolute; z-index: 0; left: 10%; right: 10%; top: 42%; opacity: .14; pointer-events: none; }
    .invoice-watermark img { display: block; width: 100%; height: auto; }
    .sheet > :not(.invoice-watermark) { position: relative; z-index: 1; }
    .head { display: table; width:100%; border-bottom: 2.5px solid #7a0649; padding-bottom: 18px; margin-bottom: 18px; }
    .brand { display: table-cell; vertical-align:top; padding-right:18px; }
    .brand img { float:left; margin-right:16px; width:100px; height:auto; object-fit:contain; }
    .brand h2 { margin: 0 0 4px; font-size: 26px; color: #6c0d42; letter-spacing: 0.01em; }
    .brand p { margin: 0; color: #594a56; font-size: 15px; max-width: 420px; line-height: 1.5; }
    .brand .company-website { color:inherit; text-decoration:none; }
    .meta { display:table-cell; vertical-align:top; width:155px; text-align:right; }
    .meta strong { display: block; color: #7a0649; font-size: 17px; letter-spacing: 0.02em; }
    .meta span { display: block; font-size: 14px; color: #54465a; }
    .block { margin: 20px 0 18px 0; padding: 18px 16px; border: 1.5px solid #eadfd6; border-radius: 12px; background: #fff; box-shadow: 0 2px 8px rgba(122,6,73,0.03); }
    .block h3 { margin: 0 0 12px; font-size: 18px; color: #6c0d42; }
    .row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .line { margin: 6px 0; font-size: 15px; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #eadfd6; padding: 12px; font-size: 15px; vertical-align: top; }
    th { background: #720548; color: #fff; text-align: left; border-color: #720548; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .text-end { text-align: right; }
    .text-center { text-align: center; }
    .summary-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 36px; margin-top: 18px; page-break-inside: avoid; break-inside: avoid; }
    .summary-stamp { width: 140px; padding-left: 24px; }
    .summary-stamp img { display: block; width: 125px; height: 125px; object-fit: contain; transform: rotate(-4deg); }
    .totals { width: 380px; max-width: 100%; margin-left: auto; }
    .totals .line-item { display: flex; justify-content: space-between; padding: 10px 14px; border: 1px solid #eadfd6; border-top: 0; background: #fff; }
    .totals .line-item:first-child { border-top: 1px solid #eadfd6; }
    .totals .total { font-weight: 700; background: #f7ece8; color: #6c0d42; }
    .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-top: 56px; }
    .sign .slot { padding-top: 64px; border-top: 1.5px solid #6c5a63; text-align: center; font-size: 15px; color: #4a3b4a; min-height: 90px; }
    .privacy-policy { margin-top: 36px; font-size: 13px; color: #7a0649; background: #fff; border-radius: 8px; padding: 16px 18px; border: 1px solid #f7e2d6; box-shadow: 0 2px 8px rgba(122,6,73,0.04); }
    .print-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; align-items: center; }
    .print-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 12px 18px; background: #7a0649; color: #fff; text-decoration: none; border-radius: 10px; font-size: 15px; font-weight: 600; border: 1px solid #7a0649; }
    .print-btn:hover { background: #5f0538; color: #fff; }
    .print-btn.secondary { background: #fff; color: #7a0649; }
    .print-btn.secondary:hover { background: #f7ece8; color: #5f0538; }
    @page{size:A4 portrait;margin:0}
    html,body{margin:0;background:#fff;color:#000;font-family:'Times New Roman',Times,serif}
    .sheet{width:177.6mm;max-width:none;min-height:264mm;margin:5mm auto;box-sizing:content-box;border:1.2mm double #7a0649;border-radius:0;padding:10mm;box-shadow:none}
    .sheet::before{inset:2.2mm;border-radius:0;border-width:.3mm}.head{table-layout:fixed;padding-bottom:18px;margin-bottom:0}
    .brand{width:554px;padding-right:18px}.brand-layout{display:table;width:554px;table-layout:fixed}.brand-logo-cell{display:table-cell;width:140px;vertical-align:top;padding-right:16px}.brand-copy{display:table-cell;width:398px;vertical-align:top}
    .brand img{float:none;width:140px;margin:0}.brand h2{font-size:26px;line-height:1.15;max-width:360px}.brand p{font-size:15px;line-height:1.5;max-width:360px}.brand p strong{font-weight:normal}
    .meta{width:100px}.meta strong{font-size:17px;font-weight:normal}.meta span{font-size:14px}
    .block{padding:18px 16px;margin:20px 0 18px;box-shadow:none}.block h3{font-size:18px;margin-bottom:12px}
    .block .row{display:table;width:100%;table-layout:fixed}.block .row>div{display:table-cell;width:50%;vertical-align:top;padding-right:12px}
    .line{font-size:15px;margin:6px 0;line-height:1.15}.line strong{font-weight:normal}th,td{font-size:15px;padding:12px}th{font-weight:normal}
    .summary-row{display:table;width:100%;table-layout:fixed;margin-top:18px}.summary-stamp{display:table-cell;width:43.5%;padding-left:24px;vertical-align:top}
    .summary-stamp img{width:133px;height:133px}.totals{display:table-cell;width:56.5%;vertical-align:top;margin:0}
    .totals .line-item{display:table;box-sizing:border-box;width:100%;padding:10px 14px;font-size:16px;line-height:1.2}.totals .total{font-weight:normal;background:#fff}
    .totals .line-item>span{display:table-cell;vertical-align:top}.totals .line-item>span:last-child{text-align:right;white-space:nowrap}
    .privacy-policy{font-size:13px;line-height:1.25;padding:16px 18px;box-shadow:none}.privacy-policy strong{font-weight:normal}.invoice-watermark{opacity:.09}
    .head{display:block;position:relative;min-height:175px}
    .brand{display:block;width:auto;padding-right:100px}.brand-layout{display:block;width:auto}
    .brand-logo-cell{display:block;position:absolute;left:0;top:0;width:140px;padding:0}
    .brand-copy{display:block;width:360px;margin-left:156px}
    .brand-copy p:last-child{white-space:nowrap;font-size:13px}
    .meta{display:block;position:absolute;right:0;top:0;width:155px}
    .meta span{white-space:nowrap}
    @media print {
      @page {
        size: A4;
        margin: 0;
      }
      table thead th {
        background: #720548 !important;
        color: #fff !important;
        border-color: #720548 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
      body, html {
        width: 210mm;
        height: auto;
        margin: 0;
        padding: 0;
        background: #fff !important;
      }
      .sheet {
        box-sizing: content-box;
        width: 177.6mm !important;
        min-height: 264mm !important;
        max-width: none;
        border: 1.2mm double #7a0649 !important;
        border-radius: 0;
        box-shadow: none;
        margin: 5mm auto;
        padding: 10mm !important;
        page-break-after: auto;
        break-after: auto;
      }
      .sheet::before { inset: 2.2mm; border-radius: 0; border-width: .3mm; }
      .print-btn { display: none; }
    }
    .invoice-signatures { width: 100%; border-collapse: collapse; margin-top: 65px; page-break-inside: avoid; }
    .invoice-signatures td { width: 50%; vertical-align: bottom; padding: 0 24px 0 0; border: 0; }
    .invoice-signatures td:last-child { padding: 0 0 0 24px; }
    .invoice-signature-line { width: 160px; max-width: 100%; border-top: 1px solid #333; padding-top: 6px; font-size: 11px; }
  </style>
</head>
<body>
  <div class="sheet">
    <div class="invoice-watermark"><img src="<?php echo rl_h($watermarkPath); ?>" alt=""></div>
    <div class="head">
      <div class="brand">
        <div class="brand-layout"><div class="brand-logo-cell"><img src="<?php echo rl_h($logoPath); ?>" alt="Logo"></div>
        <div class="brand-copy">
          <h2><?php echo rl_h($companyName); ?></h2>
          <p><strong>Branch:</strong> <?php echo rl_h(rl_branch_label((string) ($invoice['branch_slug'] ?? 'head-office'))); ?></p>
          <p><?php echo nl2br(rl_h($companyAddress)); ?></p>
          <?php if ($companyPhone !== ''): ?><p><strong>Phone:</strong> <?php echo rl_h($companyPhone); ?></p><?php endif; ?>
          <?php if ($companyEmail !== ''): ?><p><strong>Email:</strong> <?php echo rl_h($companyEmail); ?></p><?php endif; ?>
          <p><strong>Website:</strong> <a class="company-website" href="https://www.ranlanka.lk/">www.ranlanka.lk</a> / <a class="company-website" href="https://www.ranlankagoldbuyer.com/">www.ranlankagoldbuyer.com</a></p>
        </div></div>
      </div>
      <div class="meta">
        <strong>INVOICE</strong>
        <span>No: <?php echo rl_h((string) ($invoice['invoice_number'] ?? '')); ?></span>
        <span>Date: <?php echo rl_h((string) ($invoice['invoice_date'] ?? '')); ?></span>
      </div>
    </div>

    <div class="block">
      <h3>Customer & Invoice Details</h3>
      <div class="row">
        <div>
          <p class="line"><strong>Name:</strong> <?php echo rl_h((string) ($invoice['customer_name'] ?? '')); ?></p>
          <?php if (trim((string) ($invoice['customer_id_number'] ?? '')) !== ''): ?>
            <p class="line"><strong>ID Number:</strong> <?php echo rl_h((string) $invoice['customer_id_number']); ?></p>
          <?php endif; ?>
          <p class="line"><strong>Address:</strong> <?php echo nl2br(rl_h((string) ($invoice['customer_address'] ?? ''))); ?></p>
          <?php if (trim((string) ($invoice['customer_email'] ?? '')) !== ''): ?>
            <p class="line"><strong>Email:</strong> <?php echo rl_h((string) ($invoice['customer_email'] ?? '')); ?></p>
          <?php endif; ?>
          <p class="line"><strong>Phone:</strong> <?php echo rl_h((string) ($invoice['customer_phone'] ?? '')); ?></p>
        </div>
        <div>
          <p class="line"><strong>Invoice Number:</strong> <?php echo rl_h((string) ($invoice['invoice_number'] ?? '')); ?></p>
          <p class="line"><strong>Date:</strong> <?php echo rl_h((string) ($invoice['invoice_date'] ?? '')); ?></p>
          <p class="line"><strong>Payment Type:</strong> <?php echo rl_h((string) ($invoice['payment_type'] ?? '')); ?></p>
          <?php if ($hasPaidAmount): ?>
            <p class="line"><strong>Advance Payment Method:</strong> <?php echo rl_h((string) ($invoice['advance_payment_type'] ?? 'Cash')); ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th style="width:8%">No</th>
          <th style="width:32%">Item</th>
          <th style="width:10%">QTY</th>
          <th style="width:14%">Gram (g)</th>
          <th style="width:14%">Price</th>
          <th style="width:16%">Total Price</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($itemRows as $idx => $row): ?>
          <tr>
            <td class="text-center"><?php echo (int) ($idx + 1); ?></td>
            <td><?php echo nl2br(rl_h((string) $row['name'])); ?></td>
            <td class="text-center"><?php echo isset($row['qty']) ? rl_h(rtrim(rtrim(number_format((float) $row['qty'], 2, '.', ''), '0'), '.')) : '-'; ?></td>
            <td class="text-center"><?php echo isset($row['gram']) ? rl_h(rtrim(rtrim(number_format((float) $row['gram'], 2, '.', ''), '0'), '.')) . ' g' : '-'; ?></td>
            <td class="text-end"><?php echo rl_h(rl_invoice_money((float) $row['price'])); ?></td>
            <td class="text-end"><?php echo rl_h(rl_invoice_money((float) $row['line_total'])); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="summary-row">
      <?php if (!isset($invoice['show_stamp']) || !empty($invoice['show_stamp'])): ?>
        <div class="summary-stamp">
          <img src="<?php echo rl_h($stampPath); ?>" alt="Ran Lanka certified company stamp">
        </div>
      <?php else: ?>
        <div class="summary-stamp" aria-hidden="true"></div>
      <?php endif; ?>
      <div class="totals">
        <div class="line-item"><span>Total Grams</span><span><?php echo rl_h(rtrim(rtrim(number_format($totalGrams, 2, '.', ''), '0'), '.')); ?> g</span></div>
        <div class="line-item"><span>Discount</span><span><?php echo rl_h(rl_invoice_money((float) ($invoice['discount'] ?? 0))); ?></span></div>
        <div class="line-item total"><span>Total Amount</span><span><?php echo 'LKR ' . rl_h(rl_invoice_money((float) ($invoice['total'] ?? 0))); ?></span></div>
        <?php if ($hasPaidAmount): ?>
          <div class="line-item"><span>Advance Payment (<?php echo rl_h((string) ($invoice['advance_payment_type'] ?? 'Cash')); ?>)</span><span><?php echo 'LKR ' . rl_h(rl_invoice_money((float) ($invoice['paid_amount'] ?? 0))); ?></span></div>
          <div class="line-item total"><span>Balance</span><span><?php echo 'LKR ' . rl_h(rl_invoice_money((float) $balanceAmount)); ?></span></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (trim((string) ($invoice['notes'] ?? '')) !== ''): ?>
      <div style="margin-top:18px;padding:10px 12px;border:1px solid #e3d9df;border-radius:6px;font-size:11px;line-height:1.5;overflow-wrap:anywhere;page-break-inside:avoid;">
        <strong>Notes</strong><br><?php echo nl2br(rl_h((string) $invoice['notes'])); ?>
      </div>
    <?php endif; ?>
    <div class="privacy-policy" style="margin-top:32px;">
      <strong>Terms & Conditions :</strong><br>
      Prices are aligned with current market rates. Full payment is required prior to release. All gold and jewellery items are verified for weight and purity using industry standards. Sales are final; however, quality-related concerns must be reported within 24 hours with a valid invoice. The company is not liable for market fluctuations after purchase. All transactions comply with Sri Lankan regulations. Terms are subject to change without prior notice.
    </div>
    <table class="invoice-signatures" role="presentation"><tr>
      <td><div class="invoice-signature-line">Authorized Signature</div></td>
      <td><div class="invoice-signature-line">Customer Signature</div></td>
    </tr></table>

    <?php if ($forPrint): ?>
      <div class="print-actions" aria-label="Invoice actions">
        <a class="print-btn" href="#" onclick="window.print();return false;">Print Invoice</a>
        <?php if ($publicDownloadUrl !== ''): ?>
          <a class="print-btn secondary" href="<?php echo rl_h($publicDownloadUrl); ?>">Download PDF</a>
        <?php else: ?>
          <a class="print-btn secondary" href="invoices.php">Create New Invoice</a>
          <a class="print-btn secondary" href="invoice-list.php">Invoice List</a>
          <a class="print-btn secondary" href="gold-testing-reports.php?invoice_id=<?php echo (int) $invoice['id']; ?>#report-list">Testing Reports</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($autoPrint): ?>
    <script>
      window.addEventListener('load', function () {
        window.print();
      });
    </script>
  <?php endif; ?>
</body>
</html>
    <?php
    return (string) ob_get_clean();
}

$publicToken = strtolower(trim((string) ($_GET['public_token'] ?? '')));
if ($publicToken !== '') {
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Referrer-Policy: no-referrer');
    $publicInvoice = rl_invoice_by_public_token($publicToken);
    if (!$publicInvoice) {
        http_response_code(404);
        echo '<!doctype html><html><head><meta name="robots" content="noindex"><title>Invoice not found</title></head><body style="font-family:Arial;padding:40px;text-align:center"><h1>Invoice link not found</h1><p>This private invoice link is invalid.</p></body></html>';
        exit;
    }

    if ((string) ($_GET['public_download'] ?? '') === '1' || (string) ($_GET['public_pdf'] ?? '') === '1') {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        $safeNumber = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $publicInvoice['invoice_number']);
        $dompdf = new Dompdf();
        $dompdf->loadHtml(rl_invoice_html($publicInvoice, $siteSettings, false, true));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream($safeNumber . '.pdf', ['Attachment' => (string) ($_GET['public_pdf'] ?? '') !== '1']);
        exit;
    }

    $downloadUrl = 'invoices.php?public_token=' . rawurlencode($publicToken) . '&public_download=1';
    echo rl_invoice_html($publicInvoice, $siteSettings, true, false, false, $downloadUrl);
    exit;
}

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

if (($_GET['action'] ?? '') === 'customer_name_search') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $term = preg_replace('/\s+/u', '', (string) ($_GET['q'] ?? ''));
    $matches = [];
    if (mb_strlen($term) >= 2 && mb_strlen($term) <= 100 && ($db = rl_db())) {
        $sql = 'SELECT customer_name, customer_address, customer_email, customer_phone, customer_id_number FROM invoices WHERE LOWER(REPLACE(REPLACE(REPLACE(customer_name, " ", ""), CHAR(9), ""), CHAR(10), "")) LIKE LOWER(:term)';
        $params = ['term' => '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%'];
        $sql .= " ESCAPE '!'";
        if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
            $sql .= ' AND COALESCE(branch_slug, "head-office") = :branch';
            $params['branch'] = rl_admin_branch_slug();
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $seenNames = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $name = trim((string) $row['customer_name']);
            $key = mb_strtolower($name);
            if ($name === '' || isset($seenNames[$key])) continue;
            $seenNames[$key] = true;
            $matches[] = ['name' => $name, 'address' => $row['customer_address'], 'email' => $row['customer_email'], 'phone' => $row['customer_phone'], 'id_number' => $row['customer_id_number']];
            if (count($matches) >= 20) break;
        }
        if (count($matches) < 20) {
            rl_ensure_gold_testing_reports_table();
            $sql = 'SELECT customer_name FROM gold_testing_reports WHERE LOWER(REPLACE(REPLACE(REPLACE(customer_name, " ", ""), CHAR(9), ""), CHAR(10), "")) LIKE LOWER(:term) ESCAPE \'!\'';
            if (isset($params['branch'])) $sql .= ' AND COALESCE(branch_slug, "head-office") = :branch';
            $sql .= ' ORDER BY id DESC LIMIT 100';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name = trim((string) $row['customer_name']);
                $key = mb_strtolower($name);
                if ($name === '' || isset($seenNames[$key])) continue;
                $seenNames[$key] = true;
                $matches[] = ['name' => $name, 'address' => '', 'email' => '', 'phone' => '', 'id_number' => ''];
                if (count($matches) >= 20) break;
            }
        }
    }
    echo json_encode($matches);
    exit;
}

if (($_GET['action'] ?? '') === 'customer_phone_lookup') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $phoneDigits = preg_replace('/\D+/', '', (string) ($_GET['phone'] ?? ''));
    if (strpos($phoneDigits, '00') === 0) $phoneDigits = substr($phoneDigits, 2);
    if (strlen($phoneDigits) === 10 && strpos($phoneDigits, '0') === 0) $phoneDigits = '94' . substr($phoneDigits, 1);
    if (strlen($phoneDigits) === 9 && strpos($phoneDigits, '7') === 0) $phoneDigits = '94' . $phoneDigits;
    $match = null;
    if (strlen($phoneDigits) >= 9 && strlen($phoneDigits) <= 15 && ($db = rl_db())) {
        $sql = 'SELECT customer_name, customer_address, customer_email, customer_phone, customer_phone_alt, customer_id_number FROM invoices WHERE customer_name <> "" AND (customer_phone <> "" OR customer_phone_alt <> "")';
        $params = [];
        if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
            $sql .= ' AND COALESCE(branch_slug, "head-office") = :branch';
            $params['branch'] = rl_admin_branch_slug();
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        while ($candidate = $stmt->fetch(PDO::FETCH_ASSOC)) {
            foreach (['customer_phone', 'customer_phone_alt'] as $field) {
                $digits = preg_replace('/\D+/', '', (string) ($candidate[$field] ?? ''));
                if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
                if (strlen($digits) === 10 && strpos($digits, '0') === 0) $digits = '94' . substr($digits, 1);
                if (strlen($digits) === 9 && strpos($digits, '7') === 0) $digits = '94' . $digits;
                if ($digits === $phoneDigits) { $match = $candidate; break 2; }
            }
        }
    }
    echo json_encode($match);
    exit;
}

$action = (string) ($_GET['action'] ?? '');
$invoiceId = (int) ($_GET['invoice_id'] ?? 0);
if ($action === '' && $invoiceId > 0) {
    $action = 'print';
}
if (($action === 'download_pdf' || $action === 'download_pdf_dompdf' || $action === 'download_styled' || $action === 'print') && $invoiceId > 0) {
    $invoice = rl_invoice_by_id($invoiceId);
    if (!$invoice) {
        http_response_code(404);
        echo 'Invoice not found.';
        exit;
    }


    if ($action === 'download_pdf_dompdf') {
      $safeNumber = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $invoice['invoice_number']);
      $dompdf = new Dompdf();
      $html = rl_invoice_html($invoice, $siteSettings, false, true);
      $dompdf->loadHtml($html);
      $dompdf->setPaper('A4', 'portrait');
      $dompdf->render();
      header('Content-Type: application/pdf');
      header('Content-Disposition: attachment; filename="' . $safeNumber . '.pdf"');
      echo $dompdf->output();
      exit;
    }

    if ($action === 'download_styled') {
      $safeNumber = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $invoice['invoice_number']);
      header('Content-Type: text/html; charset=UTF-8');
      header('Content-Disposition: attachment; filename="' . $safeNumber . '-styled.html"');
      echo rl_invoice_html($invoice, $siteSettings, true, true);
      exit;
    }

    if ($action === 'download_pdf') {
      $safeNumber = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $invoice['invoice_number']);
      header('Content-Type: text/html; charset=UTF-8');
      header('Content-Disposition: attachment; filename="' . $safeNumber . '-invoice.html"');
      echo rl_invoice_html($invoice, $siteSettings, false, true);
      exit;
    }

    $autoPrint = ((string) ($_GET['auto_print'] ?? '0')) === '1';
    echo rl_invoice_html($invoice, $siteSettings, true, false, $autoPrint);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $postAction = (string) ($_POST['action'] ?? 'create_invoice');

        if ($postAction === 'create_invoice') {
            rl_invoice_ensure_notes_storage();
            $createdId = rl_create_invoice(rl_invoice_payload_from_post());
            rl_invoice_save_note($createdId, (string) ($_POST['notes'] ?? ''));

            $createdInvoice = rl_invoice_by_id($createdId);
            rl_audit_log('create_invoice', 'invoice', $createdId, 'Created invoice ' . (string) ($createdInvoice['invoice_number'] ?? ''));
            header('Location: invoices.php?action=print&invoice_id=' . $createdId . '&auto_print=1');
            exit;
        }

        if ($postAction === 'update_invoice') {
            $updateId = (int) ($_POST['invoice_id'] ?? 0);
            if ($updateId <= 0) {
              throw new RuntimeException('Invalid invoice ID for update.');
            }
            rl_invoice_ensure_notes_storage();
            rl_update_invoice($updateId, rl_invoice_payload_from_post());
            rl_invoice_save_note($updateId, (string) ($_POST['notes'] ?? ''));
            $updatedInvoice = rl_invoice_by_id($updateId);
            rl_audit_log('update_invoice', 'invoice', $updateId, 'Updated invoice ' . (string) ($updatedInvoice['invoice_number'] ?? ''));
            $flash = ['type' => 'success', 'message' => 'Invoice updated successfully.'];
            $action = '';
            $invoiceId = 0;
        }

        if ($postAction === 'delete_invoice') {
          $deleteId = (int) ($_POST['invoice_id'] ?? 0);
          if ($deleteId > 0) {
            // You may want to add permission checks here
            rl_delete_invoice($deleteId);
            rl_audit_log('delete_invoice', 'invoice', $deleteId, 'Deleted invoice ' . $deleteId);
            $flash = ['type' => 'success', 'message' => 'Invoice deleted successfully.'];
          } else {
            $flash = ['type' => 'danger', 'message' => 'Invalid invoice ID for deletion.'];
          }
        }

        if ($postAction === 'send_invoice') {
            $sendId = (int) ($_POST['invoice_id'] ?? 0);
            $invoice = rl_invoice_by_id($sendId);
            if (!$invoice) {
                throw new RuntimeException('Invoice record not found.');
            }

            $invoicePdf = new Dompdf();
            $invoicePdf->loadHtml(rl_invoice_html($invoice, $siteSettings, false, true));
            $invoicePdf->setPaper('A4', 'portrait');
            $invoicePdf->render();
            $pdf = $invoicePdf->output();
            $subject = 'Invoice ' . (string) $invoice['invoice_number'] . ' from ' . (string) ($siteSettings['business_name'] ?? 'Ran Lanka');
            $body = "Dear " . (string) $invoice['customer_name'] . ",\n\n"
                . "Please find your invoice attached as a PDF file.\n"
                . "Invoice Number: " . (string) $invoice['invoice_number'] . "\n"
                . "Invoice Date: " . (string) $invoice['invoice_date'] . "\n"
                . "Total: " . rl_invoice_money((float) ($invoice['total'] ?? 0)) . "\n\n"
                . "Thank you.\n"
                . 'Ran Lanka';

            $sent = rl_send_notification_email_with_attachment(
                (string) $invoice['customer_email'],
                $subject,
                $body,
                (string) $invoice['invoice_number'] . '.pdf',
                $pdf,
                'application/pdf'
            );

            if ($sent) {
                rl_mark_invoice_email_status($sendId, true, null);
                rl_audit_log('send_invoice_email', 'invoice', $sendId, 'Invoice email sent to ' . (string) $invoice['customer_email']);
                $flash = ['type' => 'success', 'message' => 'Invoice email sent successfully.'];
            } else {
                rl_mark_invoice_email_status($sendId, false, 'Email sender returned false.');
                $flash = ['type' => 'danger', 'message' => 'Invoice email failed to send. Check SMTP settings.'];
            }
        }

    } catch (Throwable $exception) {
        rl_log_error('Invoice action error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$nextInvoiceNumber = rl_next_invoice_number();
$editingInvoice = null;
if ($action === 'edit' && $invoiceId > 0) {
    $editingInvoice = rl_invoice_by_id($invoiceId);
    if (!$editingInvoice) {
        $flash = ['type' => 'danger', 'message' => 'Invoice not found for editing.'];
    }
}
$formInvoice = $editingInvoice ?: [
    'invoice_number' => $nextInvoiceNumber,
    'invoice_date' => date('Y-m-d'),
    'company_address' => rl_invoice_bambalapitiya_address(),
    'company_email' => rl_invoice_company_email(),
    'company_phone' => rl_invoice_company_phone(),
    'customer_name' => '',
    'customer_address' => '',
    'customer_email' => '',
    'customer_phone' => '',
    'customer_phone_alt' => '',
    'customer_id_number' => '',
    'payment_type' => 'Cash',
    'advance_payment_type' => '',
    'show_stamp' => 1,
    'discount' => 0,
    'paid_amount' => null,
    'balance_amount' => null,
    'item_rows_json' => '',
    'item_description' => '',
    'amount' => 0,
];
$formInvoice['company_name'] = rl_invoice_company_name();
$formInvoice['company_address'] = rl_invoice_bambalapitiya_address();
$formInvoice['company_email'] = rl_invoice_company_email();
$formInvoice['company_phone'] = rl_invoice_company_phone();
$formItemRows = $editingInvoice ? rl_invoice_rows_from_record($editingInvoice) : [];
while (count($formItemRows) < 1) {
    $formItemRows[] = ['name' => $editingInvoice ? '' : '22 KT Gold Coins (8g)', 'qty' => '', 'gram' => '', 'price' => '', 'line_total' => ''];
}
$savedCustomers = rl_invoice_saved_customers();
$lastCoinPrice = null;
$lastBiscuitPrice = null;
$coinDb = rl_db();
if ($coinDb && !$editingInvoice) {
    rl_ensure_invoices_table();
    $coinSql = 'SELECT item_rows_json FROM invoices WHERE item_rows_json LIKE :coin';
    $coinParams = ['coin' => '%22 KT Gold Coins (8g)%'];
    if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
        $coinSql .= ' AND COALESCE(branch_slug, "head-office") = :branch';
        $coinParams['branch'] = rl_admin_branch_slug();
    }
    $coinSql .= ' ORDER BY created_at DESC, id DESC';
    $coinStmt = $coinDb->prepare($coinSql);
    $coinStmt->execute($coinParams);
    while ($coinRecord = $coinStmt->fetch()) {
        $coinRows = json_decode((string) $coinRecord['item_rows_json'], true);
        if (!is_array($coinRows)) continue;
        foreach (array_reverse($coinRows) as $coinRow) {
            if (strcasecmp(trim((string) ($coinRow['name'] ?? '')), '22 KT Gold Coins (8g)') === 0 && (float) ($coinRow['price'] ?? 0) > 0) {
                $lastCoinPrice = (float) $coinRow['price'];
                break 2;
            }
        }
    }
}

if ($coinDb && !$editingInvoice) {
    $biscuitSql = 'SELECT item_rows_json FROM invoices WHERE item_rows_json LIKE :item';
    $biscuitParams = ['item' => '%24%gold%'];
    if (function_exists('rl_admin_is_head_office') && !rl_admin_is_head_office()) {
        $biscuitSql .= ' AND COALESCE(branch_slug, "head-office") = :branch';
        $biscuitParams['branch'] = rl_admin_branch_slug();
    }
    $biscuitSql .= ' ORDER BY created_at DESC, id DESC';
    $biscuitStmt = $coinDb->prepare($biscuitSql);
    $biscuitStmt->execute($biscuitParams);
    while ($record = $biscuitStmt->fetch()) {
        $rows = json_decode((string) $record['item_rows_json'], true);
        if (!is_array($rows)) continue;
        foreach (array_reverse($rows) as $row) {
            if (preg_match('/^24\s*kt\s+gold\s+bis(?:cuit|ucit)\b/i', trim((string) ($row['name'] ?? ''))) && (float) ($row['price'] ?? 0) > 0) {
                $lastBiscuitPrice = (float) $row['price'];
                break 2;
            }
        }
    }
}

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2><?php echo $editingInvoice ? 'Edit Invoice' : 'Create Invoice'; ?></h2>
    <p><?php echo $editingInvoice ? 'Update customer details, optional ID number, item rows, payment type, and totals.' : 'Generate invoice with customer details, optional ID number, item rows, count, price, discount, and total.'; ?></p>
  </div>

  <form method="post" class="row g-3 admin-invoice-form">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="<?php echo $editingInvoice ? 'update_invoice' : 'create_invoice'; ?>">
    <?php if ($editingInvoice): ?>
      <input type="hidden" name="invoice_id" value="<?php echo (int) $editingInvoice['id']; ?>">
    <?php endif; ?>

    <div class="col-md-4">
      <label class="form-label">Invoice Number</label>
      <input class="form-control" type="text" name="invoice_number" value="<?php echo rl_h((string) ($formInvoice['invoice_number'] ?? '')); ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Invoice Date</label>
      <input class="form-control" type="date" name="invoice_date" value="<?php echo rl_h((string) ($formInvoice['invoice_date'] ?? date('Y-m-d'))); ?>" required>
    </div>


    <div class="col-md-6">
      <label class="form-label">Company Email</label>
      <input class="form-control" type="email" name="company_email" value="<?php echo rl_h((string) ($formInvoice['company_email'] ?? '')); ?>" placeholder="Company Email" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Company Phone</label>
      <input class="form-control" type="tel" name="company_phone" value="<?php echo rl_h((string) ($formInvoice['company_phone'] ?? '')); ?>" placeholder="Company Phone, e.g. +94 71 123 4567" maxlength="80" inputmode="tel" required>
    </div>

    <div class="col-md-6">
      <label class="form-label">Customer Name</label>
      <input class="form-control" type="text" name="customer_name" list="saved-customer-list" value="<?php echo rl_h((string) ($formInvoice['customer_name'] ?? '')); ?>" placeholder="Customer Name" required>
      <datalist id="saved-customer-list">
        <?php foreach ($savedCustomers as $savedCustomer): ?>
          <option value="<?php echo rl_h((string) $savedCustomer['name']); ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <div id="customer-name-suggestions" class="list-group" hidden></div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Customer Address</label>
      <input class="form-control" type="text" name="customer_address" value="<?php echo rl_h((string) ($formInvoice['customer_address'] ?? '')); ?>" placeholder="Customer Address" required>
    </div>

    <div class="col-md-6">
      <label class="form-label">Customer Email <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="email" name="customer_email" value="<?php echo rl_h((string) ($formInvoice['customer_email'] ?? '')); ?>" placeholder="Customer Email">
    </div>
    <div class="col-md-6">
      <label class="form-label">Customer Phone</label>
      <input class="form-control" type="tel" name="customer_phone" value="<?php echo rl_h((string) ($formInvoice['customer_phone'] ?? '')); ?>" placeholder="e.g. +94 71 123 4567 or +44 20 1234 5678" maxlength="80" inputmode="tel" required>
      <button class="btn btn-sm btn-outline-secondary mt-2" type="button" id="toggleSecondPhone" aria-expanded="<?php echo trim((string) ($formInvoice['customer_phone_alt'] ?? '')) !== '' ? 'true' : 'false'; ?>">+ Add second phone</button>
      <div id="secondPhoneWrap" class="mt-2" style="<?php echo trim((string) ($formInvoice['customer_phone_alt'] ?? '')) !== '' ? '' : 'display:none;'; ?>">
        <label class="form-label">Second Phone <span class="text-muted">(Optional)</span></label>
        <input class="form-control" type="tel" name="customer_phone_alt" value="<?php echo rl_h((string) ($formInvoice['customer_phone_alt'] ?? '')); ?>" placeholder="e.g. +94 71 123 4567 or +44 20 1234 5678" maxlength="80" inputmode="tel">
      </div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Customer ID Number <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="text" name="customer_id_number" value="<?php echo rl_h((string) ($formInvoice['customer_id_number'] ?? '')); ?>" placeholder="NIC / Passport / ID Number">
    </div>

    <div class="col-12">
      <label class="form-label">Invoice Items (No, Item, QTY, Price, Total Price)</label>
      <div class="table-responsive invoice-item-entry">
        <table class="table table-sm admin-table align-middle mb-0 admin-invoice-items-table">
          <thead>
            <tr>
              <th style="width:8%">No</th>
              <th style="width:40%">Item</th>
              <th style="width:10%">QTY</th>
              <th style="width:10%">Gram (g)</th>
              <th style="width:14%">Price</th>
              <th style="width:16%">Total Price</th>
            </tr>
          </thead>
          <tbody id="invoice-item-rows">
            <?php foreach ($formItemRows as $index => $row): ?>
              <?php $i = $index + 1; ?>
              <tr>
                <td data-label="No"><?php echo $i; ?></td>
                <td data-label="Item"><input class="form-control form-control-sm" type="text" name="item_name[]" value="<?php echo rl_h((string) ($row['name'] ?? '')); ?>" placeholder="Item <?php echo $i; ?>"></td>
                <td data-label="QTY"><input class="form-control form-control-sm" type="number" min="0" step="1" name="item_qty[]" value="<?php echo rl_h((string) ($row['qty'] ?? '')); ?>"></td>
                <td data-label="Gram (g)"><input class="form-control form-control-sm" type="number" min="0" step="0.001" name="item_gram[]" value="<?php echo rl_h((string) ($row['gram'] ?? '')); ?>"></td>
                <td data-label="Price"><input class="form-control form-control-sm js-money-input" type="text" inputmode="decimal" name="item_price[]" value="<?php echo rl_h(rl_invoice_form_money($row['price'] ?? '')); ?>"></td>
                <td data-label="Total Price"><input class="form-control form-control-sm js-money-input" type="text" inputmode="decimal" name="item_total[]" value="<?php echo rl_h(rl_invoice_form_money($row['line_total'] ?? '')); ?>"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button class="btn btn-outline-secondary mt-2 mb-2" type="button" id="addInvoiceItem">+ Add Item</button>
      <small class="text-muted d-block">Use + Add Item to add another row. Empty rows are ignored.</small>
      <small class="text-muted d-block">Enter the weight in the gold item name, for example 22 KT Gold Chain (5g). Total Price can be edited.</small>
      <small class="text-primary d-block"><strong>Testing Reports:</strong> QTY controls how many testing reports are generated for this invoice. Example: QTY 2 creates 2 reports with separate serial numbers.</small>
        <div class="col-md-4 admin-invoice-payment-field">
          <label class="form-label">Payment Type</label>
          <select class="form-control" name="payment_type" required>
            <?php foreach (['Cash', 'Card', 'Bank Transfer', 'Half Cash / Half Bank Transfer', 'Credit Card', 'Exchange'] as $paymentOption): ?>
              <option value="<?php echo rl_h($paymentOption); ?>" <?php echo (string) ($formInvoice['payment_type'] ?? 'Cash') === $paymentOption ? 'selected' : ''; ?>><?php echo rl_h($paymentOption); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4 admin-invoice-payment-field">
          <label class="form-label" for="advance-payment-cash">Advance Payment Amount</label>
          <input class="form-control js-money-input" type="text" inputmode="decimal" name="advance_payment_cash" id="advance-payment-cash" value="<?php echo rl_h(rl_invoice_form_money($formInvoice['paid_amount'] ?? '', false)); ?>" placeholder="Enter advance amount, if any">
          <small class="form-text text-muted">Leave blank if there is no advance payment to show on the invoice.</small>
        </div>
        <div class="col-md-4 admin-invoice-payment-field">
          <label class="form-label" for="advance-payment-type">Advance Payment Method</label>
          <select class="form-control" name="advance_payment_type" id="advance-payment-type">
            <option value="">Select method</option>
            <?php foreach (['Cash', 'Bank Transfer', 'Half Cash / Half Bank Transfer', 'Exchange'] as $advancePaymentOption): ?>
              <option value="<?php echo rl_h($advancePaymentOption); ?>" <?php echo (string) ($formInvoice['advance_payment_type'] ?? '') === $advancePaymentOption ? 'selected' : ''; ?>><?php echo rl_h($advancePaymentOption); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
    </div>

    <div class="col-md-4">
      <label class="form-label">Discount</label>
      <input class="form-control js-money-input" type="text" inputmode="decimal" name="discount" value="<?php echo rl_h(rl_invoice_form_money($formInvoice['discount'] ?? 0, true)); ?>" required>
    </div>

    <div class="col-12">
      <div class="p-3 rounded-3 border bg-light d-flex flex-wrap justify-content-end gap-4 text-dark" aria-live="polite">
        <div><small class="d-block text-muted">Amount</small><strong>LKR <span id="invoice-live-amount">0.00</span></strong></div>
        <div><small class="d-block text-muted">Discount</small><strong>- LKR <span id="invoice-live-discount">0.00</span></strong></div>
        <div><small class="d-block text-muted">Total</small><strong class="fs-5">LKR <span id="invoice-live-total">0.00</span></strong></div>
      </div>
    </div>

    <div class="col-12">
      <label class="form-label" for="invoice-notes">Notes <small class="text-muted">(optional)</small></label>
      <textarea class="form-control" id="invoice-notes" name="notes" rows="3" placeholder="Enter a note to include on this invoice"><?php echo rl_h((string) ($formInvoice['notes'] ?? '')); ?></textarea>
    </div>
    <div class="col-md-4 d-flex align-items-center">
      <div class="form-check form-switch mt-3">
        <input class="form-check-input" type="checkbox" name="show_stamp" value="1" id="invoice-show-stamp" <?php echo !isset($formInvoice['show_stamp']) || !empty($formInvoice['show_stamp']) ? 'checked' : ''; ?>>
        <label class="form-check-label" for="invoice-show-stamp">Include Company Stamp</label>
        <small class="text-muted d-block">Turn off when this customer does not need the stamp.</small>
      </div>
    </div>

    <div class="col-12">
      <button class="btn btn-admin-primary" type="submit"><i class="bi bi-receipt-cutoff me-1"></i><?php echo $editingInvoice ? 'Update Invoice' : 'Create Invoice'; ?></button>
      <?php if ($editingInvoice): ?>
        <a class="btn btn-outline-secondary ms-2" href="invoices.php">Cancel Edit</a>
      <?php endif; ?>
    </div>
</form>
</section>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var savedCustomers = <?php echo json_encode($savedCustomers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?> || [];
    var customerNameInput = document.querySelector('[name="customer_name"]');
    var customerFields = {
      customer_address: document.querySelector('[name="customer_address"]'),
      customer_email: document.querySelector('[name="customer_email"]'),
      customer_phone: document.querySelector('[name="customer_phone"]'),
      customer_phone_alt: document.querySelector('[name="customer_phone_alt"]'),
      customer_id_number: document.querySelector('[name="customer_id_number"]')
    };

    function normalizeCustomerName(value) {
      return String(value || '').replace(/\s+/g, '').toLowerCase();
    }

    function fillIfBlank(input, value) {
      if (input && String(input.value || '').trim() === '' && String(value || '').trim() !== '') {
        input.value = value;
      }
    }

    function formatPhone(value) {
      // Keep international prefixes and common readable separators intact.
      // The database supports up to 80 characters and must not force a local
      // Sri Lankan 10-digit format on foreign customer numbers.
      return String(value || '')
        .replace(/[^0-9+().\-\s]/g, '')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 80);
    }

    function formatPhoneInput(input) {
      if (input) input.value = formatPhone(input.value);
    }

    function autofillSavedCustomer() {
      if (!customerNameInput) {
        return;
      }

      var typedName = normalizeCustomerName(customerNameInput.value);
      if (typedName === '') {
        return;
      }

      var match = savedCustomers.find(function (customer) {
        return normalizeCustomerName(customer.name) === typedName;
      });
      if (!match) {
        return;
      }

      fillIfBlank(customerFields.customer_address, match.address);
      fillIfBlank(customerFields.customer_email, match.email);
      fillIfBlank(customerFields.customer_phone, match.phone);
      fillIfBlank(customerFields.customer_id_number, match.id_number);
      formatPhoneInput(customerFields.customer_phone);
    }

    var phoneLookupTimer, phoneLookupSequence = 0;
    function clearCustomerDetails() {
      clearTimeout(phoneLookupTimer);
      phoneLookupSequence++;
      if (customerNameInput) customerNameInput.value = '';
      Object.keys(customerFields).forEach(function (key) {
        if (customerFields[key]) customerFields[key].value = '';
      });
    }
    function lookupCustomerPhone() {
      var phone = customerFields.customer_phone.value;
      var sequence = ++phoneLookupSequence;
      clearTimeout(phoneLookupTimer);
      if (phone.replace(/\D/g, '').length < 9) return;
      phoneLookupTimer = setTimeout(function () {
        fetch('invoices.php?action=customer_phone_lookup&phone=' + encodeURIComponent(phone), {credentials: 'same-origin'})
          .then(function (response) { if (!response.ok) throw new Error('Lookup failed'); return response.json(); })
          .then(function (customer) {
            if (!customer || sequence !== phoneLookupSequence) return;
            fillIfBlank(customerNameInput, customer.customer_name);
            fillIfBlank(customerFields.customer_address, customer.customer_address);
            fillIfBlank(customerFields.customer_email, customer.customer_email);
            fillIfBlank(customerFields.customer_id_number, customer.customer_id_number);
          }).catch(function () {});
      }, 350);
    }

    formatPhoneInput(customerFields.customer_phone);
    formatPhoneInput(customerFields.customer_phone_alt);
    if (customerFields.customer_phone) {
      customerFields.customer_phone.addEventListener('input', function () {
        formatPhoneInput(customerFields.customer_phone);
        if (!customerFields.customer_phone.value.trim()) {
          clearCustomerDetails();
          return;
        }
        lookupCustomerPhone();
      });
      customerFields.customer_phone.addEventListener('blur', function () {
        formatPhoneInput(customerFields.customer_phone);
      });
    }
    if (customerFields.customer_phone_alt) {
      customerFields.customer_phone_alt.addEventListener('input', function () {
        formatPhoneInput(customerFields.customer_phone_alt);
      });
      customerFields.customer_phone_alt.addEventListener('blur', function () {
        formatPhoneInput(customerFields.customer_phone_alt);
      });
    }

    var secondPhoneToggle = document.getElementById('toggleSecondPhone');
    var secondPhoneWrap = document.getElementById('secondPhoneWrap');
    if (secondPhoneToggle && secondPhoneWrap) {
      secondPhoneToggle.addEventListener('click', function () {
        var isHidden = secondPhoneWrap.style.display === 'none';
        secondPhoneWrap.style.display = isHidden ? '' : 'none';
        secondPhoneToggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        secondPhoneToggle.textContent = isHidden ? 'âˆ’ Hide second phone' : '+ Add second phone';
        if (!isHidden && customerFields.customer_phone_alt) {
          customerFields.customer_phone_alt.value = '';
        }
      });
    }

    if (customerNameInput) {
      var nameLookupTimer, nameLookupSequence = 0;
      customerNameInput.addEventListener('input', function () {
        var term = customerNameInput.value.trim();
        var suggestions = document.getElementById('customer-name-suggestions');
        suggestions.replaceChildren();
        suggestions.hidden = true;
        var sequence = ++nameLookupSequence;
        clearTimeout(nameLookupTimer);
        if (!term) { clearCustomerDetails(); return; }
        if (term.length < 2) return;
        nameLookupTimer = setTimeout(function () {
          fetch('invoices.php?action=customer_name_search&q=' + encodeURIComponent(term), {credentials: 'same-origin'})
            .then(function (response) { if (!response.ok) throw new Error('Lookup failed'); return response.json(); })
            .then(function (matches) {
              if (sequence !== nameLookupSequence || !Array.isArray(matches)) return;
              savedCustomers = matches;
              var list = document.getElementById('saved-customer-list');
              list.replaceChildren();
              matches.forEach(function (customer) {
                var option = document.createElement('option');
                option.value = customer.name;
                list.appendChild(option);
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action';
                button.textContent = customer.name;
                button.addEventListener('click', function () {
                  customerNameInput.value = customer.name;
                  suggestions.hidden = true;
                  autofillSavedCustomer();
                });
                suggestions.appendChild(button);
              });
              suggestions.hidden = matches.length === 0;
              if (normalizeCustomerName(customerNameInput.value) === normalizeCustomerName(term)) autofillSavedCustomer();
            }).catch(function () {});
        }, 250);
      });
      customerNameInput.addEventListener('change', autofillSavedCustomer);
      customerNameInput.addEventListener('blur', autofillSavedCustomer);
    }

    var itemRowsBody = document.getElementById('invoice-item-rows');
    var lastCoinPrice = <?php echo json_encode($lastCoinPrice); ?>;
    var lastBiscuitPrice = <?php echo json_encode($lastBiscuitPrice); ?>;

    function refreshItemRowNumbers() {
      if (!itemRowsBody) {
        return;
      }

      Array.prototype.forEach.call(itemRowsBody.querySelectorAll('tr'), function (row, index) {
        var rowNumber = index + 1;
        var numberCell = row.querySelector('[data-label="No"]');
        var itemInput = row.querySelector('[name="item_name[]"]');
        if (numberCell) {
          numberCell.textContent = rowNumber;
        }
        if (itemInput) {
          itemInput.setAttribute('placeholder', 'Item ' + rowNumber);
        }
      });
    }

    function bindMoneyInput(input) {
      if (!input || input.dataset.moneyBound === '1') {
        return;
      }

      input.dataset.moneyBound = '1';
      input.value = formatMoney(input.value);
      input.addEventListener('input', function () {
        formatMoneyInput(input);
        updateInvoiceTotals();
      });
      input.addEventListener('blur', function () {
        input.value = formatMoney(input.value);
        updateInvoiceTotals();
      });
    }

    function bindItemRow(row) {
      var itemName = row.querySelector('[name="item_name[]"]');
      var itemQty = row.querySelector('[name="item_qty[]"]');
      var itemGram = row.querySelector('[name="item_gram[]"]');
      var itemPrice = row.querySelector('[name="item_price[]"]');
      var itemTotal = row.querySelector('[name="item_total[]"]');
      function goldItem() {
        var name = itemName.value.trim();
        var biscuit = name.match(/^24\s*kt\s+gold\s+bis(?:cuit|ucit)\s*\(+\s*(\d+(?:\.\d+)?)\s*g\s*\)+\s*$/i);
        if (biscuit) return {coin: false, biscuit: true, weight: Number(biscuit[1])};
        var match = name.match(/^22\s*kt\s+gold\s+(.+?)\s*\(+\s*(\d+(?:\.\d+)?)\s*g\s*\)+\s*$/i);
        return match ? {coin: /^coins?$/i.test(match[1].trim()), weight: Number(match[2])} : null;
      }
      function updateGoldItem(fromName) {
        var gold = goldItem();
        if (gold) {
          var qty = parseFloat(itemQty.value);
          if (fromName || gold.coin) itemGram.value = String(gold.coin && Number.isFinite(qty) && qty >= 0 ? Math.round(qty * gold.weight * 1000) / 1000 : gold.weight);
          var grams = parseFloat(itemGram.value);
          var multiplier = gold.coin ? qty : grams;
          if (!gold.coin) {
            itemTotal.value = Number.isFinite(grams) && grams >= 0 && cleanMoney(itemPrice.value) !== '' ? displayMoney(moneyNumber(itemPrice.value) / 8 * grams) : '';
          } else if (Number.isFinite(multiplier) && cleanMoney(itemPrice.value) !== '') {
            itemTotal.value = displayMoney(multiplier * moneyNumber(itemPrice.value));
          }
        }
        updateInvoiceTotals();
      }
      if (itemQty && itemQty.dataset.coinWeightBound !== '1') {
        itemQty.dataset.coinWeightBound = '1';
        itemQty.addEventListener('input', function () { updateGoldItem(false); });
        itemName.addEventListener('input', function () {
          var gold = goldItem();
          if (gold && gold.coin && (gold.weight === 8 || gold.weight === 4) && lastCoinPrice !== null) itemPrice.value = displayMoney(lastCoinPrice * gold.weight / 8);
          if (gold && gold.biscuit && lastBiscuitPrice !== null) itemPrice.value = displayMoney(lastBiscuitPrice);
          updateGoldItem(true);
        });
        itemPrice.addEventListener('input', function () { updateGoldItem(false); });
        itemGram.addEventListener('input', function () { updateGoldItem(false); });
      }
      Array.prototype.forEach.call(row.querySelectorAll('input'), function (input) {
        if (input.classList.contains('js-money-input')) {
          bindMoneyInput(input);
          return;
        }

        if (input.dataset.itemRowBound === '1') {
          return;
        }
        input.dataset.itemRowBound = '1';
        input.addEventListener('input', updateInvoiceTotals);
      });
    }

    function addBlankItemRow() {
      if (!itemRowsBody) {
        return;
      }

      var sourceRow = itemRowsBody.querySelector('tr:last-child');
      if (!sourceRow) {
        return;
      }

      var nextRow = sourceRow.cloneNode(true);
      Array.prototype.forEach.call(nextRow.querySelectorAll('input'), function (input) {
        input.value = '';
        delete input.dataset.moneyBound;
        delete input.dataset.itemRowBound;
        delete input.dataset.coinWeightBound;
      });
      itemRowsBody.appendChild(nextRow);
      refreshItemRowNumbers();
      bindItemRow(nextRow);
    }

    var addItemButton = document.getElementById('addInvoiceItem');
    if (addItemButton) {
      addItemButton.addEventListener('click', function () {
        addBlankItemRow();
        var itemInput = itemRowsBody.querySelector('tr:last-child [name="item_name[]"]');
        if (itemInput) itemInput.focus();
      });
    }

    function cleanMoney(value) {
      return String(value || '').replace(/,/g, '').replace(/[^\d.]/g, '');
    }

    function moneyNumber(value) {
      var amount = parseFloat(cleanMoney(value));
      return Number.isFinite(amount) ? Math.max(0, amount) : 0;
    }

    function displayMoney(value) {
      return value.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function updateInvoiceTotals() {
      var amount = 0;
      if (itemRowsBody) {
        Array.prototype.forEach.call(itemRowsBody.querySelectorAll('[name="item_total[]"]'), function (input) {
          amount += moneyNumber(input.value);
        });
      }
      var discountInput = document.querySelector('.admin-invoice-form [name="discount"]');
      var discount = Math.min(amount, moneyNumber(discountInput ? discountInput.value : 0));
      var total = Math.max(0, amount - discount);
      var amountOutput = document.getElementById('invoice-live-amount');
      var discountOutput = document.getElementById('invoice-live-discount');
      var totalOutput = document.getElementById('invoice-live-total');
      if (amountOutput) amountOutput.textContent = displayMoney(amount);
      if (discountOutput) discountOutput.textContent = displayMoney(discount);
      if (totalOutput) totalOutput.textContent = displayMoney(total);
    }

    function formatMoney(value) {
      var cleaned = cleanMoney(value);
      if (cleaned === '') {
        return '';
      }
      var parts = cleaned.split('.');
      var whole = parts.shift() || '0';
      var decimals = parts.join('').slice(0, 2);
      whole = whole.replace(/^0+(?=\d)/, '');
      var formatted = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      return decimals !== '' ? formatted + '.' + decimals : formatted;
    }

    function countDigits(value) {
      return (String(value || '').match(/\d/g) || []).length;
    }

    function caretForDigitCount(value, digitCount) {
      if (digitCount <= 0) {
        return 0;
      }

      var seen = 0;
      for (var i = 0; i < value.length; i++) {
        if (/\d/.test(value.charAt(i))) {
          seen++;
        }
        if (seen >= digitCount) {
          return i + 1;
        }
      }

      return value.length;
    }

    function formatMoneyInput(input) {
      var beforeCaret = input.value.slice(0, input.selectionStart || 0);
      var digitCount = countDigits(beforeCaret);
      input.value = formatMoney(input.value);
      var nextCaret = caretForDigitCount(input.value, digitCount);
      input.setSelectionRange(nextCaret, nextCaret);
    }

    document.querySelectorAll('.admin-invoice-items-table tbody tr').forEach(function (row) {
      bindItemRow(row);
    });
    if (lastCoinPrice !== null) {
      var firstCoinPrice = itemRowsBody.querySelector('[name="item_price[]"]');
      if (firstCoinPrice && firstCoinPrice.value === '') firstCoinPrice.value = displayMoney(lastCoinPrice);
    }
    document.querySelectorAll('.js-money-input').forEach(function (input) {
      bindMoneyInput(input);
    });
    updateInvoiceTotals();

    document.querySelectorAll('form').forEach(function (form) {
      form.addEventListener('submit', function () {
        form.querySelectorAll('.js-money-input').forEach(function (input) {
          input.value = cleanMoney(input.value);
        });
      });
    });
  });
</script>

<?php /* Invoice history is managed on the separate invoice-list.php page. */ ?>
<?php if (false): ?><section class="admin-section-card">
  <div class="admin-section-head"><h2>Invoice List</h2></div>
  <div class="table-responsive admin-invoice-list-wrap">
    <table class="table admin-table align-middle admin-invoice-list-table">
      <tbody>
        <?php if (!$invoices): ?>
          <tr><td colspan="5">No invoices found.</td></tr>
        <?php else: ?>
          <?php foreach ($invoices as $invoice): ?>
            <tr>
              <td data-label="Invoice">
                <strong><?php echo rl_h((string) $invoice['invoice_number']); ?></strong><br>
                <small><?php echo rl_h((string) $invoice['invoice_date']); ?></small><br>
                <small class="text-muted">Branch: <?php echo rl_h(rl_branch_label((string) ($invoice['branch_slug'] ?? 'head-office'))); ?></small><br>
                <small class="text-muted">Created: <?php echo rl_h((string) $invoice['created_at']); ?></small>
              </td>
              <td data-label="Customer">
                <strong><?php echo rl_h((string) $invoice['customer_name']); ?></strong><br>
                <?php if (trim((string) ($invoice['customer_id_number'] ?? '')) !== ''): ?>
                  <small>ID: <?php echo rl_h((string) $invoice['customer_id_number']); ?></small><br>
                <?php endif; ?>
                <?php if (trim((string) ($invoice['customer_email'] ?? '')) !== ''): ?>
                  <small><?php echo rl_h((string) $invoice['customer_email']); ?></small><br>
                <?php endif; ?>
                <small><?php echo rl_h((string) $invoice['customer_phone']); ?></small>
              </td>
              <td data-label="Item / Total">
                <?php $invoiceRows = rl_invoice_rows_from_record($invoice); ?>
                <?php $invoiceTotalGrams = rl_invoice_total_grams($invoiceRows); ?>
                <div class="small mb-1">
                  <?php echo rl_h((string) count($invoiceRows)); ?> row(s):
                  <?php echo rl_h((string) $invoiceRows[0]['name']); ?>
                  <?php if (count($invoiceRows) > 1): ?> and more<?php endif; ?>
                </div>
                <small>Total Grams: <?php echo rl_h(rtrim(rtrim(number_format($invoiceTotalGrams, 2, '.', ''), '0'), '.')); ?> g</small><br>
                <small>Amount: <?php echo rl_h(rl_invoice_money((float) $invoice['amount'])); ?></small><br>
                <small>Discount: <?php echo rl_h(rl_invoice_money((float) $invoice['discount'])); ?></small><br>
                <strong>Total: <?php echo 'LKR ' . rl_h(rl_invoice_money((float) $invoice['total'])); ?></strong>
                <?php if (array_key_exists('paid_amount', $invoice) && $invoice['paid_amount'] !== null && trim((string) $invoice['paid_amount']) !== ''): ?>
                  <br><small>Advance <?php echo rl_h((string) ($invoice['advance_payment_type'] ?? 'Cash')); ?>: <?php echo 'LKR ' . rl_h(rl_invoice_money((float) $invoice['paid_amount'])); ?></small>
                  <br><small>Balance: <?php echo 'LKR ' . rl_h(rl_invoice_money((float) ($invoice['balance_amount'] ?? 0))); ?></small>
                <?php endif; ?>
              </td>
              <td data-label="Email Status">
                <?php if ((string) ($invoice['email_send_status'] ?? 'pending') === 'sent' && !empty($invoice['email_sent_at'])): ?>
                  <span class="badge text-bg-success"><i class="bi bi-check-circle-fill me-1"></i>Sent</span><br>
                  <small><?php echo rl_h((string) $invoice['email_sent_at']); ?></small>
                <?php elseif ((string) ($invoice['email_send_status'] ?? 'pending') === 'failed'): ?>
                  <span class="badge text-bg-danger"><i class="bi bi-exclamation-circle-fill me-1"></i>Failed</span><br>
                  <small><?php echo rl_h((string) ($invoice['email_error_text'] ?? 'Unknown mail error')); ?></small>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Pending</span>
                <?php endif; ?>
              </td>
              <td data-label="Actions">
                <?php
                  $shareToken = rl_invoice_public_token((int) $invoice['id']);
                  $publicInvoiceUrl = rtrim((string) rl_setting('canonical_url', 'https://ranlankagold.lk'), '/')
                    . '/admin/invoices.php?public_token=' . rawurlencode($shareToken);
                  $customerWhatsAppLink = rl_invoice_customer_whatsapp_link(
                    (string) $invoice['customer_phone'],
                    'Hello ' . (string) $invoice['customer_name'] . ",\n\n"
                    . 'Your Ran Lanka invoice ' . (string) $invoice['invoice_number'] . " is ready.\n"
                    . 'View and download the PDF here: ' . $publicInvoiceUrl
                  );
                ?>
                <div class="d-flex flex-wrap gap-2 align-items-center admin-invoice-actions">
                  <!-- View and Print buttons removed -->
                  <a class="btn btn-outline-secondary btn-sm" href="?action=edit&amp;invoice_id=<?php echo (int) $invoice['id']; ?>" title="Edit Invoice"><i class="bi bi-pencil-square me-1"></i>Edit</a>
                                    <form method="post" class="m-0 p-0" onsubmit="return confirm('Are you sure you want to delete this invoice?');">
                                      <?php echo rl_csrf_field(); ?>
                                      <input type="hidden" name="action" value="delete_invoice">
                                      <input type="hidden" name="invoice_id" value="<?php echo (int) $invoice['id']; ?>">
                                      <button class="btn btn-danger btn-sm" type="submit" title="Delete Invoice"><i class="bi bi-trash me-1"></i>Delete</button>
                                    </form>
                  <a class="btn btn-admin-primary btn-sm" href="?action=download_styled&amp;invoice_id=<?php echo (int) $invoice['id']; ?>" title="Download Styled Invoice"><i class="bi bi-download me-1"></i>Download Styled</a>
                  <a class="btn btn-admin-primary btn-sm" href="?action=download_pdf&amp;invoice_id=<?php echo (int) $invoice['id']; ?>" title="Download Basic PDF"><i class="bi bi-file-earmark-text me-1"></i>Basic Download</a>
                  
                  
                  
                  
                  <form method="post" class="m-0 p-0">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="send_invoice">
                    <input type="hidden" name="invoice_id" value="<?php echo (int) $invoice['id']; ?>">
                    <button class="btn btn-admin-primary btn-sm" type="submit" title="Send Invoice Email"><i class="bi bi-send-fill me-1"></i>Send Email</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav class="mt-3" aria-label="Invoice pagination">
      <ul class="pagination mb-0">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
            <a class="page-link" href="?q=<?php echo urlencode($search); ?>&amp;page=<?php echo $p; ?>"><?php echo $p; ?></a>
          </li>
        <?php endfor; ?>
      </ul>
    </nav>
  <?php endif; ?>
</section><?php endif; ?>

<script>
  document.querySelectorAll('.js-copy-invoice-link').forEach(function (button) {
    button.addEventListener('click', function () {
      var url = String(button.dataset.invoiceUrl || '');
      if (!url) return;

      function showCopied() {
        var originalHtml = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check-circle me-1"></i>Link Copied';
        window.setTimeout(function () { button.innerHTML = originalHtml; }, 1800);
      }

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(showCopied).catch(function () {
          window.prompt('Copy this customer invoice link:', url);
        });
      } else {
        window.prompt('Copy this customer invoice link:', url);
      }
    });
  });
</script>

<?php require __DIR__ . '/partials/bottom.php'; ?>
