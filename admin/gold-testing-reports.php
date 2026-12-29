<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');
rl_ensure_gold_testing_reports_table();

$pageTitle = 'Gold Testing Reports';
$pageSubtitle = 'Create secure XRF gold testing reports with coin images and QR verification.';
$activeMenu = 'gold-testing';
$flash = ['type' => '', 'message' => ''];

function rl_gtr_upload(string $field, string $existing = ''): string
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $existing;
    if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('The selected image could not be uploaded.');
    if ((int) ($file['size'] ?? 0) > 50 * 1024 * 1024) throw new RuntimeException('Each image must be 50 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/bmp' => 'bmp', 'image/x-ms-bmp' => 'bmp', 'image/avif' => 'avif'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Unsupported image. Use JPG, JPEG, PNG, WebP, GIF, BMP, AVIF, HEIC, or HEIF. HEIC/HEIF files are converted to JPG before upload.');
    $directory = __DIR__ . '/../uploads/gold-testing-reports';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) throw new RuntimeException('Gold testing upload folder could not be created.');
    $name = $field . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
    $absolutePath = $directory . '/' . $name;
    if (!move_uploaded_file((string) $file['tmp_name'], $absolutePath)) throw new RuntimeException('The image could not be saved.');
    return 'uploads/gold-testing-reports/' . $name;
}

function rl_gtr_prepare_coin_image(string $sourcePath, string $directory, string $stem): string
{
    if (!extension_loaded('gd')) return 'uploads/gold-testing-reports/' . basename($sourcePath);
    $info = @getimagesize($sourcePath);
    if (!$info) return 'uploads/gold-testing-reports/' . basename($sourcePath);
    if ($info['mime'] === 'image/jpeg') $source = @imagecreatefromjpeg($sourcePath);
    elseif ($info['mime'] === 'image/png') $source = @imagecreatefrompng($sourcePath);
    elseif ($info['mime'] === 'image/webp' && function_exists('imagecreatefromwebp')) $source = @imagecreatefromwebp($sourcePath);
    else $source = false;
    if (!$source) return 'uploads/gold-testing-reports/' . basename($sourcePath);

    $width = imagesx($source); $height = imagesy($source);
    $mask = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($mask, 255, 255, 255);
    imagefill($mask, 0, 0, $white);
    $rowCounts = array_fill(0, $height, 0); $columnCounts = array_fill(0, $width, 0);
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($source, $x, $y);
            $red = ($rgb >> 16) & 255; $green = ($rgb >> 8) & 255; $blue = $rgb & 255;
            $max = max($red, $green, $blue); $min = min($red, $green, $blue);
            $saturation = $max > 0 ? (($max - $min) / $max) : 0;
            $isGold = $red > 105 && $green > 65 && $red > ($blue * 1.28) && $green > ($blue * 1.08) && $saturation > 0.16;
            if ($isGold) {
                imagesetpixel($mask, $x, $y, ($red << 16) | ($green << 8) | $blue);
                $rowCounts[$y]++; $columnCounts[$x]++;
            }
        }
    }
    imagedestroy($source);
    $minimumColumnDensity = max(5, (int) round($height * 0.018));
    $minimumRowDensity = max(5, (int) round($width * 0.018));
    $denseBounds = static function (array $counts, int $minimumDensity): array {
        $peak = (int) array_search(max($counts), $counts, true);
        $lower = $peak; $upper = $peak; $gap = 0; $maximumGap = max(12, (int) round(count($counts) * 0.025));
        for ($index = $peak; $index >= 0; $index--) {
            if ($counts[$index] >= $minimumDensity) { $lower = $index; $gap = 0; } elseif (++$gap > $maximumGap) break;
        }
        $gap = 0;
        for ($index = $peak; $index < count($counts); $index++) {
            if ($counts[$index] >= $minimumDensity) { $upper = $index; $gap = 0; } elseif (++$gap > $maximumGap) break;
        }
        return [$lower, $upper];
    };
    [$minX, $maxX] = $denseBounds($columnCounts, $minimumColumnDensity);
    [$minY, $maxY] = $denseBounds($rowCounts, $minimumRowDensity);
    if ($maxX < $minX || $maxY < $minY) { imagedestroy($mask); return 'uploads/gold-testing-reports/' . basename($sourcePath); }

    $padding = (int) round(max($maxX - $minX, $maxY - $minY) * 0.08);
    $cropX = max(0, $minX - $padding); $cropY = max(0, $minY - $padding);
    $cropW = min($width - $cropX, ($maxX - $minX + 1) + ($padding * 2));
    $cropH = min($height - $cropY, ($maxY - $minY + 1) + ($padding * 2));
    $cropped = imagecrop($mask, ['x' => $cropX, 'y' => $cropY, 'width' => $cropW, 'height' => $cropH]);
    imagedestroy($mask);
    if (!$cropped) return 'uploads/gold-testing-reports/' . basename($sourcePath);

    $canvasSize = 1000; $canvas = imagecreatetruecolor($canvasSize, $canvasSize);
    $canvasWhite = imagecolorallocate($canvas, 255, 255, 255); imagefill($canvas, 0, 0, $canvasWhite);
    $available = 880; $scale = min($available / imagesx($cropped), $available / imagesy($cropped));
    $targetW = max(1, (int) round(imagesx($cropped) * $scale)); $targetH = max(1, (int) round(imagesy($cropped) * $scale));
    $targetX = (int) (($canvasSize - $targetW) / 2); $targetY = (int) (($canvasSize - $targetH) / 2);
    imagecopyresampled($canvas, $cropped, $targetX, $targetY, 0, 0, $targetW, $targetH, imagesx($cropped), imagesy($cropped));
    imagedestroy($cropped);
    $centerX = $targetX + ($targetW / 2); $centerY = $targetY + ($targetH / 2);
    $radiusX = max(1, $targetW * 0.47); $radiusY = max(1, $targetH * 0.47);
    for ($y = 0; $y < $canvasSize; $y++) {
        for ($x = 0; $x < $canvasSize; $x++) {
            $distance = ((($x - $centerX) * ($x - $centerX)) / ($radiusX * $radiusX)) + ((($y - $centerY) * ($y - $centerY)) / ($radiusY * $radiusY));
            if ($distance > 1.0) imagesetpixel($canvas, $x, $y, $canvasWhite);
        }
    }
    $outputName = $stem . '-white.jpg';
    imagejpeg($canvas, $directory . '/' . $outputName, 94); imagedestroy($canvas);
    return 'uploads/gold-testing-reports/' . $outputName;
}

function rl_gtr_number_list(array $values): array
{
    $rows = [];
    foreach ($values as $value) {
        $value = trim((string) $value);
        if ($value !== '' && is_numeric($value)) $rows[] = round(max(0, (float) $value), 2);
    }
    return $rows;
}

function rl_gtr_json_array($json): array
{
    $decoded = json_decode((string) $json, true);
    return is_array($decoded) ? $decoded : [];
}

$elements22Kt = [
    ['name' => 'Gold (Au)', 'value' => 91.60], ['name' => 'Silver (Ag)', 'value' => 0.30],
    ['name' => 'Copper (Cu)', 'value' => 7.60], ['name' => 'Zinc (Zn)', 'value' => 0.20],
    ['name' => 'Nickel (Ni)', 'value' => 0], ['name' => 'Cadmium (Cd)', 'value' => 0],
    ['name' => 'Platinum (Pt)', 'value' => 0], ['name' => 'Others', 'value' => 0.30],
    ['name' => 'Indium (In)', 'value' => 0], ['name' => 'Ruthenium (Ru)', 'value' => 0],
    ['name' => 'Rhodium (Rh)', 'value' => 0], ['name' => 'Tungsten (W)', 'value' => 0],
    ['name' => 'Tin (Sn)', 'value' => 0], ['name' => 'Lead (Pb)', 'value' => 0],
    ['name' => 'Palladium (Pd)', 'value' => 0],
];
$elements24Kt = [
    ['name' => 'Gold (Au)', 'value' => 99.99], ['name' => 'Silver (Ag)', 'value' => 0],
    ['name' => 'Copper (Cu)', 'value' => 0], ['name' => 'Zinc (Zn)', 'value' => 0],
    ['name' => 'Nickel (Ni)', 'value' => 0], ['name' => 'Cadmium (Cd)', 'value' => 0],
    ['name' => 'Platinum (Pt)', 'value' => 0], ['name' => 'Others', 'value' => 0.01],
    ['name' => 'Indium (In)', 'value' => 0], ['name' => 'Ruthenium (Ru)', 'value' => 0],
    ['name' => 'Rhodium (Rh)', 'value' => 0], ['name' => 'Tungsten (W)', 'value' => 0],
    ['name' => 'Tin (Sn)', 'value' => 0], ['name' => 'Lead (Pb)', 'value' => 0],
    ['name' => 'Palladium (Pd)', 'value' => 0],
];
$elementPresets = ['22' => $elements22Kt, '24' => $elements24Kt];
$action = (string) ($_GET['action'] ?? '');
$reportId = (int) ($_GET['id'] ?? 0);
$editing = $reportId > 0 ? rl_gold_testing_report_by_id($reportId) : null;
$invoiceId = (int) ($_GET['invoice_id'] ?? 0);
$invoiceForForm = (!$editing && $invoiceId > 0) ? rl_invoice_by_id($invoiceId) : null;

// Reuse the most recently saved image for each side on new reports.
$defaultImages = ['front_image_path' => '', 'back_image_path' => ''];
$imageDb = rl_db();
if ($imageDb) {
    foreach (array_keys($defaultImages) as $imageColumn) {
        $imageRows = $imageDb->query("SELECT DISTINCT {$imageColumn}, id FROM gold_testing_reports WHERE {$imageColumn} <> '' ORDER BY id DESC");
        while ($imageRow = $imageRows->fetch(PDO::FETCH_ASSOC)) {
            $imagePath = (string) $imageRow[$imageColumn];
            if (strpos($imagePath, 'uploads/gold-testing-reports/') === 0 && strpos($imagePath, '..') === false && is_file(__DIR__ . '/../' . $imagePath)) {
                $defaultImages[$imageColumn] = $imagePath;
                break;
            }
        }
        $imageRows->closeCursor();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $postAction = (string) ($_POST['action'] ?? 'save');
        if ($postAction === 'delete') {
            $deleteId = (int) ($_POST['id'] ?? 0);
            rl_delete_gold_testing_report($deleteId);
            rl_audit_log('delete_gold_testing_report', 'gold_testing_report', $deleteId, 'Deleted gold testing report');
            $flash = ['type' => 'success', 'message' => 'Gold testing report deleted.'];
            $editing = null;
        } else {
            $saveId = (int) ($_POST['id'] ?? 0);
            $existing = $saveId > 0 ? rl_gold_testing_report_by_id($saveId) : null;
            $ppt = rl_gtr_number_list((array) ($_POST['ppt_reading'] ?? []));
            $karat = rl_gtr_number_list((array) ($_POST['karat_reading'] ?? []));
            $purityKarat = (string) ($_POST['purity_karat'] ?? '22');
            if (!isset($elementPresets[$purityKarat])) throw new RuntimeException('Select a valid Elements karat preset.');
            $elements = $elementPresets[$purityKarat];
            $testedAt = str_replace('T', ' ', trim((string) ($_POST['tested_at'] ?? '')));
            if (strlen($testedAt) === 16) $testedAt .= ':00';
            $payload = [
                'report_number' => trim((string) ($_POST['report_number'] ?? '')),
                'customer_name' => trim((string) ($_POST['customer_name'] ?? '')),
                'item_name' => trim((string) ($_POST['item_name'] ?? 'Coin')),
                'weight_grams' => (float) ($_POST['weight_grams'] ?? 0),
                'serial_number' => trim((string) ($_POST['serial_number'] ?? '')),
                'tested_at' => $testedAt,
                'ppt_readings_json' => json_encode($ppt),
                'karat_readings_json' => json_encode($karat),
                'elements_json' => json_encode($elements),
                'average_ppt' => (float) ($_POST['average_ppt'] ?? ($ppt ? array_sum($ppt) / count($ppt) : 0)),
                'average_karat' => (float) ($_POST['average_karat'] ?? ($karat ? array_sum($karat) / count($karat) : 0)),
                'touch_result' => trim((string) ($_POST['touch_result'] ?? '')),
                'remarks' => trim((string) ($_POST['remarks'] ?? '')),
                'front_image_path' => rl_gtr_upload('front_image', (string) ($existing['front_image_path'] ?? $defaultImages['front_image_path'])),
                'back_image_path' => rl_gtr_upload('back_image', (string) ($existing['back_image_path'] ?? $defaultImages['back_image_path'])),
            ];
            if ($payload['front_image_path'] === '' || $payload['back_image_path'] === '') throw new RuntimeException('Upload both front and back images.');
            $linkedInvoiceId = (int) ($_POST['invoice_id'] ?? 0);
            $linkedInvoice = $linkedInvoiceId > 0 ? rl_invoice_by_id($linkedInvoiceId) : null;
            if ($saveId === 0 && $linkedInvoiceId > 0 && !$linkedInvoice) throw new RuntimeException('The linked invoice could not be found.');
            if ($linkedInvoice) {
                $payload['branch_slug'] = (string) ($linkedInvoice['branch_slug'] ?? 'head-office');
            }
            if ($saveId > 0 && !empty($existing['branch_slug'])) {
                $payload['branch_slug'] = (string) $existing['branch_slug'];
            }
            $savedId = rl_save_gold_testing_report($payload, $saveId);
            if ($saveId === 0 && $linkedInvoiceId > 0) {
                $linkStatement = rl_db()->prepare('UPDATE gold_testing_reports SET invoice_id = :invoice_id WHERE id = :id');
                $linkStatement->execute(['invoice_id' => $linkedInvoiceId, 'id' => $savedId]);
            }
            rl_audit_log($saveId > 0 ? 'update_gold_testing_report' : 'create_gold_testing_report', 'gold_testing_report', $savedId, 'Saved ' . $payload['report_number']);
            $savedReport = rl_gold_testing_report_by_id($savedId);
            header('Location: ../gold-testing-report.php?token=' . rawurlencode((string) $savedReport['public_token']) . '&print=1');
            exit;
        }
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

if (isset($_GET['saved'])) $flash = ['type' => 'success', 'message' => 'Gold testing report saved successfully.'];
if ($reportId > 0) $editing = rl_gold_testing_report_by_id($reportId);
$form = $editing ?: [
    'report_number' => rl_next_gold_testing_report_number(), 'customer_name' => '', 'item_name' => 'Coin',
    'weight_grams' => '8', 'serial_number' => rl_next_gold_testing_serial_number(), 'tested_at' => date('Y-m-d H:i:s'),
    'ppt_readings_json' => '[916,916,916]', 'karat_readings_json' => '[22,22,22]', 'elements_json' => json_encode($elements22Kt),
    'average_ppt' => '916.00', 'average_karat' => '22.00', 'touch_result' => '22 KT', 'remarks' => '',
    'front_image_path' => $defaultImages['front_image_path'], 'back_image_path' => $defaultImages['back_image_path'],
];
if (!$editing && $invoiceForForm) {
    $missingItems = rl_missing_testing_items($invoiceForForm, rl_gold_testing_reports_for_invoice($invoiceId));
    $nextItem = $missingItems[0] ?? rl_invoice_testing_items($invoiceForForm)[0];
    $form['customer_name'] = (string) ($invoiceForForm['customer_name'] ?? '');
    $form['item_name'] = $nextItem['item_name'];
    $form['weight_grams'] = (string) $nextItem['weight_grams'];
}
$savedElements = rl_gtr_json_array($form['elements_json'] ?? '[]');
$savedGoldValue = isset($savedElements[0]['value']) ? (float) $savedElements[0]['value'] : 91.60;
$selectedPurityKarat = $savedGoldValue >= 99 ? '24' : '22';
$pptRows = array_pad(rl_gtr_json_array($form['ppt_readings_json'] ?? '[]'), 3, '');
$karatRows = array_pad(rl_gtr_json_array($form['karat_readings_json'] ?? '[]'), 3, '');
$search = trim((string) ($_GET['q'] ?? ''));
$list = rl_gold_testing_reports_page($search, 1, 100, $invoiceId);
$baseUrl = rtrim((string) rl_setting('canonical_url', 'https://ranlankagold.lk'), '/');

require __DIR__ . '/partials/top.php';
?>
<?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>

<section class="admin-section-card">
  <div class="admin-section-head"><h2><?php echo $editing ? 'Edit Gold Testing Report' : 'Create Gold Testing Report'; ?></h2><p>Record XRF readings, upload both sides of the coin, and issue a secure QR-verifiable report.</p></div>
  <form method="post" enctype="multipart/form-data" class="row g-3" id="goldTestingForm">
    <?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>"><input type="hidden" name="invoice_id" value="<?php echo $invoiceForForm ? (int) $invoiceId : 0; ?>">
    <div class="col-md-4"><label class="form-label">Report Number</label><input class="form-control" name="report_number" required value="<?php echo rl_h((string) $form['report_number']); ?>"></div>
    <div class="col-md-4"><label class="form-label">Serial Number</label><input class="form-control" name="serial_number" required value="<?php echo rl_h((string) $form['serial_number']); ?>"><div class="form-text">Generated automatically for new reports; you can change it for each coin.</div></div>
    <div class="col-md-4"><label class="form-label">Test Date & Time</label><input class="form-control" type="datetime-local" name="tested_at" required value="<?php echo rl_h(date('Y-m-d\TH:i', strtotime((string) $form['tested_at']))); ?>"></div>
    <div class="col-md-5"><label class="form-label">Customer Name</label><input class="form-control" name="customer_name" required autocomplete="off" value="<?php echo rl_h((string) $form['customer_name']); ?>"><div id="gtr-customer-suggestions" class="list-group" hidden></div></div>
    <div class="col-md-4"><label class="form-label">Item</label><input class="form-control" name="item_name" required value="<?php echo rl_h((string) $form['item_name']); ?>"></div>
    <div class="col-md-3"><label class="form-label">Weight (g)</label><input class="form-control" type="number" min="0" step="0.001" name="weight_grams" required value="<?php echo rl_h(rtrim(rtrim(number_format((float) $form['weight_grams'], 3, '.', ''), '0'), '.')); ?>"></div>

    <div class="col-lg-6"><div class="border rounded p-3 h-100"><h3 class="h6">PPT Values</h3><div class="row g-2"><?php foreach (array_slice($pptRows, 0, 3) as $i => $value): ?><div class="col-4"><label class="form-label">Value <?php echo $i + 1; ?> (&plusmn;4.0)</label><input class="form-control js-ppt" type="number" min="0" step="0.01" name="ppt_reading[]" value="<?php echo rl_h((string) $value); ?>"></div><?php endforeach; ?></div><label class="form-label mt-2">Average PPT</label><input class="form-control" id="averagePpt" type="number" min="0" step="0.01" name="average_ppt" value="<?php echo rl_h((string) $form['average_ppt']); ?>"></div></div>
    <div class="col-lg-6"><div class="border rounded p-3 h-100"><h3 class="h6">Karat Values</h3><div class="row g-2"><?php foreach (array_slice($karatRows, 0, 3) as $i => $value): ?><div class="col-4"><label class="form-label">Value <?php echo $i + 1; ?></label><input class="form-control js-karat" type="number" min="0" step="0.01" name="karat_reading[]" value="<?php echo rl_h((string) $value); ?>"></div><?php endforeach; ?></div><label class="form-label mt-2">Average Karat</label><input class="form-control" id="averageKarat" type="number" min="0" step="0.01" name="average_karat" value="<?php echo rl_h((string) $form['average_karat']); ?>"></div></div>

    <div class="col-md-4"><label class="form-label" for="purityKarat">Elements Karat</label><select class="form-select" id="purityKarat" name="purity_karat"><option value="22" <?php echo $selectedPurityKarat === '22' ? 'selected' : ''; ?>>22 KT</option><option value="24" <?php echo $selectedPurityKarat === '24' ? 'selected' : ''; ?>>24 KT</option></select></div>
    <div class="col-md-8"><div class="alert alert-light border mb-0 h-100 d-flex align-items-center" id="elementsSummary" aria-live="polite"></div></div>
    <div class="col-md-4"><label class="form-label">Touch Result</label><input class="form-control" name="touch_result" value="<?php echo rl_h((string) $form['touch_result']); ?>" placeholder="Optional"></div>
    <div class="col-md-8"><label class="form-label">Remarks</label><input class="form-control" name="remarks" value="<?php echo rl_h((string) $form['remarks']); ?>" placeholder="Optional"></div>
    <div class="col-md-6"><label class="form-label">Front Image </label><input class="form-control js-gtr-image" type="file" name="front_image" accept="image/*,.heic,.heif,.avif,.bmp" <?php echo $form['front_image_path'] ? '' : 'required'; ?>><div class="form-text">Maximum 50 MB. JPG, JPEG, PNG, WebP, GIF, BMP, AVIF, HEIC or HEIF. iPhone images convert automatically.</div><?php if ($form['front_image_path']): ?><div class="form-text">Leave empty to use the image shown below.</div><?php endif; ?><?php if ($form['front_image_path']): ?><img class="img-thumbnail mt-2" style="max-height:150px" src="../<?php echo rl_h((string) $form['front_image_path']); ?>" alt="Current front image"><?php endif; ?></div>
    <div class="col-md-6"><label class="form-label">Back Image </label><input class="form-control js-gtr-image" type="file" name="back_image" accept="image/*,.heic,.heif,.avif,.bmp" <?php echo $form['back_image_path'] ? '' : 'required'; ?>><div class="form-text">Maximum 50 MB. JPG, JPEG, PNG, WebP, GIF, BMP, AVIF, HEIC or HEIF. iPhone images convert automatically.</div><?php if ($form['back_image_path']): ?><div class="form-text">Leave empty to use the image shown below.</div><?php endif; ?><?php if ($form['back_image_path']): ?><img class="img-thumbnail mt-2" style="max-height:150px" src="../<?php echo rl_h((string) $form['back_image_path']); ?>" alt="Current back image"><?php endif; ?></div>
    <div class="col-12 d-none" id="gtrProgress" aria-live="polite">
      <div class="border rounded p-3 bg-light">
        <div class="d-flex justify-content-between gap-3 mb-2"><strong id="gtrProgressText">Preparing images...</strong><span id="gtrProgressPercent">0%</span></div>
        <div class="progress" role="progressbar" aria-label="Gold testing report upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="height:12px">
          <div class="progress-bar progress-bar-striped progress-bar-animated" id="gtrProgressBar" style="width:0%"></div>
        </div>
        <small class="text-muted d-block mt-2">Please keep this page open until the report is saved.</small>
      </div>
    </div>
    <div class="col-12 d-flex gap-2 flex-wrap"><button class="btn btn-admin-primary" type="submit"><i class="bi bi-save"></i> Save Report</button><?php if ($editing): ?><a class="btn btn-outline-success" target="_blank" href="../gold-testing-report.php?token=<?php echo rl_h((string) $editing['public_token']); ?>"><i class="bi bi-qr-code"></i> Open Public Report</a><a class="btn btn-outline-secondary" href="gold-testing-reports.php">Create New</a><?php endif; ?></div>
  </form>
</section>

<section class="admin-section-card mt-4" id="report-list"><div class="admin-section-head"><div><h2>Gold Testing Report List</h2><p>Automatic reports are linked to their invoices.</p></div><div class="d-flex gap-2 flex-wrap"><?php if ($invoiceId > 0 && $list['total'] > 0): ?><a class="btn btn-outline-primary" target="_blank" href="../gold-testing-report.php?invoice_id=<?php echo $invoiceId; ?>&amp;print=1">Print All</a><?php endif; ?><a class="btn btn-outline-secondary" href="invoice-list.php">Invoice List</a></div></div>
  <form class="row g-2 mb-3"><input type="hidden" name="invoice_id" value="<?php echo $invoiceId; ?>"><div class="col-md-10"><input class="form-control" name="q" value="<?php echo rl_h($search); ?>" placeholder="Search report, customer, or serial number"></div><div class="col-md-2 d-grid"><button class="btn btn-admin-primary">Search</button></div></form>
  <div class="table-responsive"><table class="table admin-table align-middle"><thead><tr><th>Report</th><th>Customer / Item</th><th>Result</th><th>Actions</th></tr></thead><tbody>
  <?php if (!$list['items']): ?><tr><td colspan="4">No gold testing reports found.</td></tr><?php endif; ?>
  <?php foreach ($list['items'] as $row): ?><?php $linkedInvoice = !empty($row['invoice_id']) ? rl_invoice_by_id((int) $row['invoice_id']) : null; ?><tr><td><strong><?php echo rl_h((string) $row['report_number']); ?></strong><br><small>Serial: <?php echo rl_h((string) ($row['serial_number'] ?? '')); ?></small><br><small><?php echo rl_h((string) $row['tested_at']); ?></small></td><td><strong><?php echo rl_h((string) $row['customer_name']); ?></strong><?php if ($linkedInvoice): ?><br><small class="text-primary">Invoice: <?php echo rl_h((string) ($linkedInvoice['invoice_number'] ?? ('#' . (int) $row['invoice_id']))); ?></small><br><a class="btn btn-sm btn-outline-secondary mt-1" href="invoice-list.php?q=<?php echo rawurlencode((string) $row['invoice_id']); ?>">View Invoice</a><?php endif; ?><br><small><?php echo rl_h((string) $row['item_name']); ?> · <?php echo rl_h(rtrim(rtrim(number_format((float) $row['weight_grams'], 3, '.', ''), '0'), '.')); ?> g</small></td><td><strong><?php echo rl_h(number_format((float) $row['average_karat'], 2)); ?> KT</strong><br><small><?php echo rl_h(number_format((float) $row['average_ppt'], 2)); ?> PPT</small></td><td><div class="d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="?action=edit&id=<?php echo (int) $row['id']; ?>">Edit</a><?php if (!empty($row['invoice_id'])): ?><a class="btn btn-sm btn-outline-secondary" href="invoice-list.php?q=<?php echo rawurlencode((string) $row['invoice_id']); ?>">Invoice</a><?php endif; ?><a class="btn btn-sm btn-outline-success" target="_blank" href="../gold-testing-report.php?token=<?php echo rl_h((string) $row['public_token']); ?>">View / Print / QR</a><form method="post" onsubmit="return confirm('Delete this gold testing report?');"><?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<script<?php echo rl_csp_nonce_attr(); ?>>(function(){function avg(selector,target){var values=Array.from(document.querySelectorAll(selector)).map(function(i){return parseFloat(i.value)}).filter(Number.isFinite);if(values.length)document.querySelector(target).value=(values.reduce(function(a,b){return a+b},0)/values.length).toFixed(2)}document.querySelectorAll('.js-ppt').forEach(function(i){i.addEventListener('input',function(){avg('.js-ppt','#averagePpt')})});document.querySelectorAll('.js-karat').forEach(function(i){i.addEventListener('input',function(){avg('.js-karat','#averageKarat')})});var purity=document.getElementById('purityKarat'),summary=document.getElementById('elementsSummary'),touch=document.querySelector('[name="touch_result"]');var presets={22:{ppt:'916',karat:'22',summary:'<strong>916 Elements composition.</strong>&nbsp;Gold 91.60%, Silver 0.30%, Copper 7.60%, Zinc 0.20%, Others 0.30%; remaining listed elements are 0.00%.'},24:{ppt:'999.9',karat:'24',summary:'<strong>999.9 Elements composition.</strong>&nbsp;Gold 99.99%, Others 0.01%; remaining listed elements are 0.00%.'}};function applyPurity(changeValues){var preset=presets[purity.value]||presets[22];summary.innerHTML=preset.summary;if(!changeValues)return;document.querySelectorAll('.js-ppt').forEach(function(input){input.value=preset.ppt});document.querySelectorAll('.js-karat').forEach(function(input){input.value=preset.karat});document.getElementById('averagePpt').value=Number(preset.ppt).toFixed(2);document.getElementById('averageKarat').value=Number(preset.karat).toFixed(2);touch.value=purity.value+' KT'}purity.addEventListener('change',function(){applyPurity(true)});applyPurity(false)})();</script>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function () {
  var input = document.querySelector('[name="customer_name"]'), list = document.getElementById('gtr-customer-suggestions');
  if (!input || !list) return;
  var timer, sequence = 0;
  input.addEventListener('input', function () {
    var term = input.value.trim(), request = ++sequence;
    clearTimeout(timer); list.replaceChildren(); list.hidden = true;
    if (term.replace(/\s/g, '').length < 2) return;
    timer = setTimeout(function () {
      fetch('invoices.php?action=customer_name_search&q=' + encodeURIComponent(term), {credentials: 'same-origin'})
        .then(function (response) { if (!response.ok) throw new Error('Lookup failed'); return response.json(); })
        .then(function (matches) {
          if (request !== sequence || !Array.isArray(matches)) return;
          matches.forEach(function (customer) {
            var button = document.createElement('button');
            button.type = 'button'; button.className = 'list-group-item list-group-item-action'; button.textContent = customer.name;
            button.addEventListener('click', function () { input.value = customer.name; list.hidden = true; });
            list.appendChild(button);
          });
          list.hidden = matches.length === 0;
        }).catch(function () {});
    }, 250);
  });
})();
</script>
<script src="../assets/js/heic2any.min.js"></script>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function(){
  var form=document.getElementById('goldTestingForm'),submitting=false,progressTimer=null;
  var progress=document.getElementById('gtrProgress'),bar=document.getElementById('gtrProgressBar'),text=document.getElementById('gtrProgressText'),percent=document.getElementById('gtrProgressPercent');
  function setProgress(value,message){
    value=Math.max(0,Math.min(100,Math.round(value)));
    progress.classList.remove('d-none');bar.style.width=value+'%';bar.parentElement.setAttribute('aria-valuenow',String(value));percent.textContent=value+'%';text.textContent=message;
  }
  function animateProgress(from,to,message,speed){
    clearInterval(progressTimer);var value=from;setProgress(value,message);
    progressTimer=setInterval(function(){if(value>=to){clearInterval(progressTimer);return}value+=1;setProgress(value,message)},speed||180);
  }
  function isHeic(file){return /\.(heic|heif)$/i.test(file.name)||/image\/(heic|heif)/i.test(file.type)}
  async function convertInput(input){
    var source=input.files[0];
    var converted=await heic2any({blob:source,toType:'image/jpeg',quality:.80});
    if(Array.isArray(converted))converted=converted[0];
    var transfer=new DataTransfer(),name=source.name.replace(/\.(heic|heif)$/i,'')+'.jpg';
    transfer.items.add(new File([converted],name,{type:'image/jpeg',lastModified:Date.now()}));
    input.files=transfer.files;
  }
  if(!form)return;
  form.addEventListener('submit',async function(event){
    if(submitting)return;
    var inputs=Array.from(form.querySelectorAll('.js-gtr-image'));
    var heicInputs=inputs.filter(function(input){return input.files[0]&&isHeic(input.files[0])});
    if(!heicInputs.length)return;
    event.preventDefault();
    var button=form.querySelector('[type="submit"]'),oldText=button.innerHTML;
    button.disabled=true;
    button.textContent='Preparing '+heicInputs.length+' iPhone image'+(heicInputs.length>1?'s':'')+'...';
    progress.scrollIntoView({behavior:'smooth',block:'nearest'});
    animateProgress(5,70,'Converting iPhone image'+(heicInputs.length>1?'s':'')+'...',220);
    try{
      await Promise.all(heicInputs.map(convertInput));
      clearInterval(progressTimer);setProgress(75,'Images prepared. Starting upload...');
      submitting=true;
      button.textContent='Uploading report...';
      animateProgress(76,95,'Uploading and saving report...',300);
      form.requestSubmit();
    }catch(error){
      clearInterval(progressTimer);setProgress(0,'Image preparation failed. Please try again.');bar.classList.remove('progress-bar-animated');bar.classList.add('bg-danger');
      alert('HEIC/HEIF conversion failed. Please try again or select a JPG image.');
      button.disabled=false;
      button.innerHTML=oldText;
    }
  });
})();
</script>
<?php require __DIR__ . '/partials/bottom.php'; ?>
