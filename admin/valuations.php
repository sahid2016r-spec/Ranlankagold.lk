<?php
require_once __DIR__ . '/../includes/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');
rl_ensure_valuation_reports_table();

$pageTitle = 'Valuation Reports';
$pageSubtitle = 'Create jewellery valuation reports and download PDF copies.';
$activeMenu = 'valuations';
$flash = ['type' => '', 'message' => ''];
$siteSettings = rl_site_settings();

function rl_val_money(float $amount): string
{
    return number_format($amount, 2);
}

function rl_val_parse_amount($value): float
{
    return (float) str_replace(',', '', trim((string) $value));
}

function rl_val_form_money($value): string
{
    $amount = rl_val_parse_amount($value);
    return $amount > 0 ? rtrim(rtrim(number_format($amount, 2), '0'), '.') : '';
}

function rl_val_trim_number(float $number, int $decimals = 3): string
{
    return rtrim(rtrim(number_format($number, $decimals, '.', ''), '0'), '.');
}

function rl_val_rows_from_record(array $report): array
{
    $rawJson = trim((string) ($report['item_rows_json'] ?? ''));
    if ($rawJson === '') {
        return [];
    }

    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        return [];
    }

    $rows = [];
    foreach ($decoded as $row) {
        if (!is_array($row)) {
            continue;
        }
        $description = trim((string) ($row['description'] ?? ''));
        $qty = max(0, (float) ($row['qty'] ?? 0));
        $weight = max(0, (float) ($row['weight'] ?? 0));
        $value = max(0, rl_val_parse_amount($row['value'] ?? 0));
        if ($description === '' || ($qty <= 0 && $weight <= 0 && $value <= 0)) {
            continue;
        }
        $rows[] = [
            'description' => $description,
            'qty' => $qty,
            'weight' => $weight,
            'value' => $value,
        ];
    }

    return $rows;
}

function rl_val_payload_from_post(): array
{
    $descriptions = (array) ($_POST['item_description'] ?? []);
    $qtys = (array) ($_POST['item_qty'] ?? []);
    $weights = (array) ($_POST['item_weight'] ?? []);
    $values = (array) ($_POST['item_value'] ?? []);

    $rows = [];
    $totalWeight = 0.0;
    $totalValue = 0.0;
    $maxRows = max(count($descriptions), count($qtys), count($weights), count($values));

    for ($i = 0; $i < $maxRows; $i++) {
        $description = trim((string) ($descriptions[$i] ?? ''));
        $qty = max(0, (float) ($qtys[$i] ?? 0));
        $weight = max(0, (float) ($weights[$i] ?? 0));
        $value = max(0, rl_val_parse_amount($values[$i] ?? 0));
        if ($description === '' || ($qty <= 0 && $weight <= 0 && $value <= 0)) {
            continue;
        }
        $rows[] = [
            'description' => $description,
            'qty' => $qty,
            'weight' => $weight,
            'value' => $value,
        ];
        $totalWeight += $weight;
        $totalValue += $value;
    }

    if (!$rows) {
        throw new RuntimeException('Please add at least one valuation item row.');
    }

    return [
        'report_number' => (string) ($_POST['report_number'] ?? ''),
        'report_date' => (string) ($_POST['report_date'] ?? date('Y-m-d')),
        'customer_name' => (string) ($_POST['customer_name'] ?? ''),
        'customer_address' => (string) ($_POST['customer_address'] ?? ''),
        'customer_phone' => (string) ($_POST['customer_phone'] ?? ''),
        'customer_id_number' => (string) ($_POST['customer_id_number'] ?? ''),
        'passport_number' => (string) ($_POST['passport_number'] ?? ''),
        'bank_name' => (string) ($_POST['bank_name'] ?? ''),
        'bank_account_number' => (string) ($_POST['bank_account_number'] ?? ''),
        'purpose' => (string) ($_POST['purpose'] ?? ''),
        'item_rows_json' => json_encode($rows),
        'total_weight' => $totalWeight,
        'total_value' => $totalValue,
        'remarks' => (string) ($_POST['remarks'] ?? ''),
        'valid_until' => (string) ($_POST['valid_until'] ?? ''),
    ];
}

function rl_valuation_report_html(array $report, array $settings, bool $forPrint = false, bool $embedAssets = false, bool $autoPrint = false): string
{
    $logoPath = '../assets/images/logo/ranlanka-logo.png';
    $watermarkPath = '../assets/images/logo/ran-lanka-board-watermark.webp';
    if ($embedAssets) {
        $logoFile = __DIR__ . '/../assets/images/logo/ranlanka-logo.png';
        if (is_file($logoFile)) {
            $logoBinary = @file_get_contents($logoFile);
            if ($logoBinary !== false) {
                $logoPath = 'data:image/png;base64,' . base64_encode($logoBinary);
            }
        }
        $watermarkFile = __DIR__ . '/../assets/images/logo/ran-lanka-board-watermark.webp';
        if (is_file($watermarkFile)) {
            $watermarkBinary = @file_get_contents($watermarkFile);
            if ($watermarkBinary !== false) {
                $watermarkPath = 'data:image/webp;base64,' . base64_encode($watermarkBinary);
            }
        }
    }

    $rows = rl_val_rows_from_record($report);
    $companyName = 'Ran Lanka Gem & Jewellery (Pvt) Ltd.';
    $companyAddress = "No. 123, McLaren's Buildings, (2nd Floor,) Bauddhaloka Mawatha, Colombo 04";
    $companyEmail = 'info@ranlanka.lk';
    $companyPhone = '0114 544 644 / 0711 714 714';

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo rl_h((string) ($report['report_number'] ?? 'Valuation Report')); ?></title>
  <style>
    @page { size: A4 portrait; margin: 2mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #f5f1ec; color: #231722; font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; }
    .sheet { position: relative; width: 100%; min-height: 293mm; max-width: 900px; margin: 0 auto; background: #fff; border: 2px solid #7a0649; outline: 2px solid #d99312; outline-offset: -6px; padding: 9mm; }
    .sheet::before { content: ""; position: absolute; inset: 9px; border: 1px solid #7a0649; pointer-events: none; }
    .sheet::after { content: "◆"; position: absolute; top: 1px; left: 50%; width: 34px; margin-left: -17px; background: #fff; color: #d99312; text-align: center; font-size: 16px; line-height: 16px; }
    .sheet > * { position: relative; z-index: 1; }
    .watermark { position: absolute; z-index: 0; top: 40%; left: 9%; width: 82%; opacity: .24; text-align: center; }
    .watermark img { display: block; width: 100%; height: auto; }
    .head { display: table; width: 100%; border-bottom: 3px solid #7a0649; padding-bottom: 14px; margin-bottom: 18px; }
    .brand, .meta { display: table-cell; vertical-align: top; }
    .brand { width: 32%; }
    .brand img { width: 160px; height: auto; margin-bottom: 8px; }
    .brand h1 { margin: 0 0 5px; color: #7a0649; font-size: 23px; }
    .brand p, .meta p { margin: 3px 0; line-height: 1.45; }
    .meta { width: 68%; text-align: right; }
    .meta h1 { margin: 10px 0 5px; color: #7a0649; font-size: 19px; }
    .meta .title { display: inline-block; background: #7a0649; color: #fff; padding: 11px 16px; font-size: 18px; font-weight: 700; letter-spacing: .7px; }
    .meta a { color: #6c0d42; text-decoration: none; }
    .section { margin-top: 16px; border: 1px solid #eadfd6; }
    .section h2 { margin: 0; background: #f7ece8; color: #6c0d42; font-size: 14px; padding: 9px 11px; }
    .section-body { padding: 11px; }
    .grid { display: table; width: 100%; }
    .col { display: table-cell; width: 50%; vertical-align: top; padding-right: 18px; }
    .line { margin: 5px 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th, td { border: 1px solid #d9c9c1; padding: 8px; vertical-align: top; }
    th { background: #7a0649; color: #fff; text-align: left; font-size: 11px; }
    .text-center { text-align: center; }
    .text-end { text-align: right; }
    .totals { width: 330px; margin-left: auto; margin-top: 14px; border: 1px solid #d9c9c1; }
    .totals div { display: table; width: 100%; border-bottom: 1px solid #d9c9c1; }
    .totals div:last-child { border-bottom: 0; background: #f7ece8; font-weight: 700; color: #6c0d42; }
    .totals span { display: table-cell; padding: 8px 10px; }
    .totals span:last-child { text-align: right; }
    .remarks { margin-top: 16px; border: 1px solid #eadfd6; padding: 11px; line-height: 1.55; }
    .note { margin-top: 14px; color: #5d4a55; font-size: 11px; line-height: 1.5; }
    .print-btn { display: inline-block; margin-top: 16px; padding: 10px 14px; background: #7a0649; color: #fff; text-decoration: none; }
    @media screen { .sheet { width: 210mm; min-height: 297mm; } }
    .pdf-output .sheet { min-height: 270mm; }
    <?php if (!$embedAssets): ?>
    @media print {
      body:not(.pdf-output), body:not(.pdf-output) * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
      body:not(.pdf-output) { width: 210mm; margin: 0 !important; padding: 0 !important; background: #fff !important; }
      body:not(.pdf-output) .sheet { display: block !important; width: 100% !important; min-height: 293mm !important; max-width: none !important; margin: 0 !important; border: 2px solid #7a0649 !important; outline: 2px solid #d99312 !important; outline-offset: -6px !important; }
      body:not(.pdf-output) .watermark { display: block !important; visibility: visible !important; opacity: .24 !important; }
      body:not(.pdf-output) .meta .title, body:not(.pdf-output) th { background: #7a0649 !important; color: #fff !important; }
      body:not(.pdf-output) .section h2, body:not(.pdf-output) .totals div:last-child { background: #f7ece8 !important; color: #6c0d42 !important; }
      body:not(.pdf-output) .print-btn { display: none !important; }
    }
    <?php endif; ?>
  </style>
</head>
<body class="<?php echo $embedAssets ? 'pdf-output' : ''; ?>">
  <div class="sheet">
    <div class="watermark"><img src="<?php echo rl_h($watermarkPath); ?>" alt=""></div>
    <div class="head">
      <div class="brand">
        <img src="<?php echo rl_h($logoPath); ?>" alt="Ran Lanka">
      </div>
      <div class="meta">
        <span class="title">VALUATION REPORT</span>
        <h1><?php echo rl_h($companyName); ?></h1>
        <p><?php echo nl2br(rl_h($companyAddress)); ?></p>
        <?php if ($companyPhone !== ''): ?><p><strong>Phone:</strong> <?php echo rl_h($companyPhone); ?></p><?php endif; ?>
        <?php if ($companyEmail !== ''): ?><p><strong>Email:</strong> <?php echo rl_h($companyEmail); ?></p><?php endif; ?>
        <p><strong>Website:</strong> <a href="https://ranlanka.lk/">ranlanka.lk</a> / <a href="https://ranlankagoldbuyer.com/">ranlankagoldbuyer.com</a></p>
        <p><strong>Report No:</strong> <?php echo rl_h((string) ($report['report_number'] ?? '')); ?></p>
        <p><strong>Date:</strong> <?php echo rl_h((string) ($report['report_date'] ?? '')); ?></p>
        <?php if (!empty($report['valid_until'])): ?><p><strong>Valid Until:</strong> <?php echo rl_h((string) $report['valid_until']); ?></p><?php endif; ?>
      </div>
    </div>

    <div class="section">
      <h2>Customer Details</h2>
      <div class="section-body grid">
        <div class="col">
          <p class="line"><strong>Name:</strong> <?php echo rl_h((string) ($report['customer_name'] ?? '')); ?></p>
          <?php if (!empty($report['customer_id_number'])): ?><p class="line"><strong>ID Number:</strong> <?php echo rl_h((string) $report['customer_id_number']); ?></p><?php endif; ?>
          <?php if (!empty($report['passport_number'])): ?><p class="line"><strong>Passport Number:</strong> <?php echo rl_h((string) $report['passport_number']); ?></p><?php endif; ?>
          <?php if (!empty($report['customer_phone'])): ?><p class="line"><strong>Phone:</strong> <?php echo rl_h((string) $report['customer_phone']); ?></p><?php endif; ?>
        </div>
        <div class="col">
          <?php if (!empty($report['customer_address'])): ?><p class="line"><strong>Address:</strong> <?php echo nl2br(rl_h((string) $report['customer_address'])); ?></p><?php endif; ?>
          <?php if (!empty($report['purpose'])): ?><p class="line"><strong>Purpose:</strong> <?php echo rl_h((string) $report['purpose']); ?></p><?php endif; ?>
          <?php if (!empty($report['bank_name'])): ?><p class="line"><strong>Bank Name:</strong> <?php echo rl_h((string) $report['bank_name']); ?></p><?php endif; ?>
          <?php if (!empty($report['bank_account_number'])): ?><p class="line"><strong>Bank Account Number:</strong> <?php echo rl_h((string) $report['bank_account_number']); ?></p><?php endif; ?>
        </div>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th style="width:7%">No</th>
          <th style="width:45%">Description</th>
          <th style="width:12%">Qty</th>
          <th style="width:18%">Weight (g)</th>
          <th style="width:25%">Value</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $index => $row): ?>
          <tr>
            <td class="text-center"><?php echo (int) ($index + 1); ?></td>
            <td><?php echo nl2br(rl_h((string) $row['description'])); ?></td>
            <td class="text-center"><?php echo rl_h(rl_val_trim_number((float) $row['qty'], 2)); ?></td>
            <td class="text-end"><?php echo rl_h(rl_val_trim_number((float) $row['weight'], 3)); ?></td>
            <td class="text-end"><?php echo rl_h(rl_val_money((float) $row['value'])); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="totals">
      <div><span>Total Weight</span><span><?php echo rl_h(rl_val_trim_number((float) ($report['total_weight'] ?? 0), 3)); ?> g</span></div>
      <div><span>Estimated Value</span><span>LKR <?php echo rl_h(rl_val_money((float) ($report['total_value'] ?? 0))); ?></span></div>
    </div>

    <?php if (!empty($report['remarks'])): ?>
      <div class="remarks"><strong>Remarks:</strong><br><?php echo nl2br(rl_h((string) $report['remarks'])); ?></div>
    <?php endif; ?>

    <p class="note">This valuation report is issued based on the information and item condition available at the time of inspection. Market prices may change without prior notice. This document is for valuation reference only and is not a sale invoice.</p>

    <?php if ($forPrint): ?><a class="print-btn" href="#" onclick="window.print();return false;">Print / Save PDF</a><?php endif; ?>
  </div>
  <?php if ($autoPrint): ?>
    <script>window.addEventListener('load', function () { window.print(); });</script>
  <?php endif; ?>
</body>
</html>
    <?php
    return (string) ob_get_clean();
}

$action = (string) ($_GET['action'] ?? '');
$reportId = (int) ($_GET['report_id'] ?? 0);

if (($action === 'download_pdf' || $action === 'print') && $reportId > 0) {
    $report = rl_valuation_report_by_id($reportId);
    if (!$report) {
        http_response_code(404);
        echo 'Valuation report not found.';
        exit;
    }

    if ($action === 'download_pdf') {
        $safeNumber = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $report['report_number']);
        $dompdf = new Dompdf();
        $dompdf->loadHtml(rl_valuation_report_html($report, $siteSettings, false, true));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeNumber . '-valuation-report.pdf"');
        echo $dompdf->output();
        exit;
    }

    $autoPrint = ((string) ($_GET['auto_print'] ?? '0')) === '1';
    echo rl_valuation_report_html($report, $siteSettings, true, false, $autoPrint);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $postAction = (string) ($_POST['action'] ?? 'create_report');

        if ($postAction === 'create_report') {
            $createdId = rl_create_valuation_report(rl_val_payload_from_post());
            $created = rl_valuation_report_by_id($createdId);
            rl_audit_log('create_valuation_report', 'valuation_report', $createdId, 'Created valuation report ' . (string) ($created['report_number'] ?? ''));
            $flash = ['type' => 'success', 'message' => 'Valuation report created successfully.'];
        }

        if ($postAction === 'update_report') {
            $updateId = (int) ($_POST['report_id'] ?? 0);
            if ($updateId <= 0) {
                throw new RuntimeException('Invalid valuation report ID for update.');
            }
            rl_update_valuation_report($updateId, rl_val_payload_from_post());
            $updated = rl_valuation_report_by_id($updateId);
            rl_audit_log('update_valuation_report', 'valuation_report', $updateId, 'Updated valuation report ' . (string) ($updated['report_number'] ?? ''));
            $flash = ['type' => 'success', 'message' => 'Valuation report updated successfully.'];
            $action = '';
            $reportId = 0;
        }

        if ($postAction === 'delete_report') {
            $deleteId = (int) ($_POST['report_id'] ?? 0);
            if ($deleteId <= 0) {
                throw new RuntimeException('Invalid valuation report ID for deletion.');
            }
            rl_delete_valuation_report($deleteId);
            rl_audit_log('delete_valuation_report', 'valuation_report', $deleteId, 'Deleted valuation report ' . $deleteId);
            $flash = ['type' => 'success', 'message' => 'Valuation report deleted successfully.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Valuation report action error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$listData = rl_valuation_reports_page($search, $page, $perPage);
$reports = $listData['items'];
$totalRows = (int) $listData['total'];
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$nextReportNumber = rl_next_valuation_report_number();
$editingReport = null;
if ($action === 'edit' && $reportId > 0) {
    $editingReport = rl_valuation_report_by_id($reportId);
    if (!$editingReport) {
        $flash = ['type' => 'danger', 'message' => 'Valuation report not found for editing.'];
    }
}

$formReport = $editingReport ?: [
    'report_number' => $nextReportNumber,
    'report_date' => date('Y-m-d'),
    'customer_name' => '',
    'customer_address' => '',
    'customer_phone' => '',
    'customer_id_number' => '',
    'passport_number' => '',
    'bank_name' => '',
    'bank_account_number' => '',
    'purpose' => 'Valuation reference',
    'remarks' => '',
    'valid_until' => '',
];
$formRows = $editingReport ? rl_val_rows_from_record($editingReport) : [];
while (count($formRows) < 5) {
    $formRows[] = ['description' => '', 'qty' => '', 'weight' => '', 'value' => ''];
}

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2><?php echo $editingReport ? 'Edit Valuation Report' : 'Create Valuation Report'; ?></h2>
    <p>Enter customer details, item weights, and estimated values.</p>
  </div>

  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="<?php echo $editingReport ? 'update_report' : 'create_report'; ?>">
    <?php if ($editingReport): ?><input type="hidden" name="report_id" value="<?php echo (int) $editingReport['id']; ?>"><?php endif; ?>

    <div class="col-md-4">
      <label class="form-label">Report Number</label>
      <input class="form-control" type="text" name="report_number" value="<?php echo rl_h((string) ($formReport['report_number'] ?? '')); ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Report Date</label>
      <input class="form-control" type="date" name="report_date" value="<?php echo rl_h((string) ($formReport['report_date'] ?? date('Y-m-d'))); ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Valid Until <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="date" name="valid_until" value="<?php echo rl_h((string) ($formReport['valid_until'] ?? '')); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label">Customer Name</label>
      <input class="form-control" type="text" name="customer_name" value="<?php echo rl_h((string) ($formReport['customer_name'] ?? '')); ?>" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Customer Phone</label>
      <input class="form-control" type="text" name="customer_phone" value="<?php echo rl_h((string) ($formReport['customer_phone'] ?? '')); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">ID Number <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="text" name="customer_id_number" value="<?php echo rl_h((string) ($formReport['customer_id_number'] ?? '')); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Passport Number <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="text" name="passport_number" value="<?php echo rl_h((string) ($formReport['passport_number'] ?? '')); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Bank Name <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="text" name="bank_name" value="<?php echo rl_h((string) ($formReport['bank_name'] ?? '')); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Bank Account Number <small class="text-muted">(optional)</small></label>
      <input class="form-control" type="text" name="bank_account_number" value="<?php echo rl_h((string) ($formReport['bank_account_number'] ?? '')); ?>">
    </div>
    <div class="col-md-8">
      <label class="form-label">Customer Address</label>
      <input class="form-control" type="text" name="customer_address" value="<?php echo rl_h((string) ($formReport['customer_address'] ?? '')); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Purpose</label>
      <input class="form-control" type="text" name="purpose" value="<?php echo rl_h((string) ($formReport['purpose'] ?? '')); ?>">
    </div>

    <div class="col-12">
      <label class="form-label">Valuation Items</label>
      <div class="table-responsive">
        <table class="table table-sm admin-table align-middle mb-0">
          <thead>
            <tr>
              <th style="width:6%">No</th>
              <th style="width:48%">Description</th>
              <th style="width:12%">Qty</th>
              <th style="width:18%">Weight (g)</th>
              <th style="width:22%">Value</th>
            </tr>
          </thead>
          <tbody id="valuationItemRows">
            <?php foreach ($formRows as $index => $row): ?>
              <tr>
                <td><?php echo (int) ($index + 1); ?></td>
                <td><input class="form-control form-control-sm" type="text" name="item_description[]" value="<?php echo rl_h((string) ($row['description'] ?? '')); ?>"></td>
                <td><input class="form-control form-control-sm" type="number" min="0" step="1" name="item_qty[]" value="<?php echo rl_h((string) ($row['qty'] ?? '')); ?>"></td>
                <td><input class="form-control form-control-sm" type="number" min="0" step="0.001" name="item_weight[]" value="<?php echo rl_h((string) ($row['weight'] ?? '')); ?>"></td>
                <td><input class="form-control form-control-sm js-money-input" type="text" inputmode="decimal" name="item_value[]" value="<?php echo rl_h(rl_val_form_money($row['value'] ?? '')); ?>"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <small class="text-muted">A new blank row appears automatically when you start filling the last row. Money fields show commas while typing.</small>
    </div>

    <div class="col-12">
      <label class="form-label">Remarks</label>
      <textarea class="form-control" name="remarks" rows="3"><?php echo rl_h((string) ($formReport['remarks'] ?? '')); ?></textarea>
    </div>

    <div class="col-12">
      <button class="btn btn-admin-primary" type="submit"><i class="bi bi-file-earmark-medical me-1"></i><?php echo $editingReport ? 'Update Report' : 'Create Report'; ?></button>
      <?php if ($editingReport): ?><a class="btn btn-outline-secondary ms-2" href="valuations.php">Cancel Edit</a><?php endif; ?>
    </div>
  </form>
</section>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    function cleanMoney(value) {
      return String(value || '').replace(/,/g, '').replace(/[^\d.]/g, '');
    }
    function formatMoney(value) {
      var cleaned = cleanMoney(value);
      if (cleaned === '') return '';
      var parts = cleaned.split('.');
      var whole = (parts.shift() || '0').replace(/^0+(?=\d)/, '');
      var decimals = parts.join('').slice(0, 2);
      var formatted = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      return decimals !== '' ? formatted + '.' + decimals : formatted;
    }
    function bindMoneyInput(input) {
      input.value = formatMoney(input.value);
      input.addEventListener('input', function () { input.value = formatMoney(input.value); });
      input.addEventListener('blur', function () { input.value = formatMoney(input.value); });
    }
    document.querySelectorAll('.js-money-input').forEach(bindMoneyInput);
    var itemRows = document.getElementById('valuationItemRows');
    function ensureBlankItemRow() {
      var lastRow = itemRows.lastElementChild;
      if (!lastRow || !Array.from(lastRow.querySelectorAll('input')).some(function (input) {
        return input.value.trim() !== '';
      })) return;
      var newRow = lastRow.cloneNode(true);
      newRow.cells[0].textContent = itemRows.rows.length + 1;
      newRow.querySelectorAll('input').forEach(function (input) {
        input.value = '';
        input.defaultValue = '';
      });
      newRow.querySelectorAll('.js-money-input').forEach(bindMoneyInput);
      itemRows.appendChild(newRow);
    }
    if (itemRows) {
      itemRows.addEventListener('input', ensureBlankItemRow);
      itemRows.addEventListener('change', ensureBlankItemRow);
      ensureBlankItemRow();
    }
    document.querySelectorAll('form').forEach(function (form) {
      form.addEventListener('submit', function () {
        form.querySelectorAll('.js-money-input').forEach(function (input) {
          input.value = cleanMoney(input.value);
        });
      });
    });
  });
</script>

<section class="admin-section-card mt-4">
  <div class="admin-section-head">
    <h2>Valuation Report List</h2>
    <p>Search by report number, customer name, phone, or ID number.</p>
  </div>

  <form method="get" class="row g-2 mb-3" autocomplete="off">
    <div class="col-md-10">
      <input class="form-control" type="text" name="q" value="<?php echo rl_h($search); ?>" placeholder="Search valuation reports">
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-admin-primary" type="submit">Search</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Report</th>
          <th>Customer</th>
          <th>Totals</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$reports): ?>
          <tr><td colspan="4">No valuation reports found.</td></tr>
        <?php else: ?>
          <?php foreach ($reports as $report): ?>
            <tr>
              <td>
                <strong><?php echo rl_h((string) $report['report_number']); ?></strong><br>
                <small><?php echo rl_h((string) $report['report_date']); ?></small><br>
                <small class="text-muted">Created: <?php echo rl_h((string) $report['created_at']); ?></small>
              </td>
              <td>
                <strong><?php echo rl_h((string) $report['customer_name']); ?></strong><br>
                <?php if (!empty($report['customer_id_number'])): ?><small>ID: <?php echo rl_h((string) $report['customer_id_number']); ?></small><br><?php endif; ?>
                <?php if (!empty($report['customer_phone'])): ?><small><?php echo rl_h((string) $report['customer_phone']); ?></small><?php endif; ?>
              </td>
              <td>
                <small>Weight: <?php echo rl_h(rl_val_trim_number((float) $report['total_weight'], 3)); ?> g</small><br>
                <strong>LKR <?php echo rl_h(rl_val_money((float) $report['total_value'])); ?></strong>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                  <a class="btn btn-outline-secondary btn-sm" href="?action=edit&amp;report_id=<?php echo (int) $report['id']; ?>"><i class="bi bi-pencil-square me-1"></i>Edit</a>
                  <a class="btn btn-admin-primary btn-sm" href="?action=print&amp;report_id=<?php echo (int) $report['id']; ?>" target="_blank"><i class="bi bi-printer me-1"></i>Print</a>
                  <a class="btn btn-admin-primary btn-sm" href="?action=download_pdf&amp;report_id=<?php echo (int) $report['id']; ?>"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                  <form method="post" class="m-0 p-0" onsubmit="return confirm('Delete this valuation report?');">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="delete_report">
                    <input type="hidden" name="report_id" value="<?php echo (int) $report['id']; ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><i class="bi bi-trash me-1"></i>Delete</button>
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
    <nav class="mt-3" aria-label="Valuation report pagination">
      <ul class="pagination mb-0">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
            <a class="page-link" href="?q=<?php echo urlencode($search); ?>&amp;page=<?php echo $p; ?>"><?php echo $p; ?></a>
          </li>
        <?php endfor; ?>
      </ul>
    </nav>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
