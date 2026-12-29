<?php
require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/call_center.php';
rl_admin_require_login();
// PDF recognition runs in this page's browser workers only.
header("Content-Security-Policy: default-src 'self' https: data: blob:; img-src 'self' https: data: blob:; style-src 'self' https: 'unsafe-inline'; script-src 'self' https://cdn.jsdelivr.net https://cdn.sheetjs.com 'unsafe-inline' 'wasm-unsafe-eval'; worker-src 'self' blob: https://cdn.jsdelivr.net; font-src 'self' https: data:; connect-src 'self' https:; frame-src 'self' https: blob:; object-src 'none'; base-uri 'self'; form-action 'self'");
$pageTitle = 'Review CRM Import';
$pageSubtitle = 'Choose a date and staff member, analyse your file, then review before importing.';
$activeMenu = 'call-center';
$error = '';
$descriptionShortcuts = ['Buy Jewellery', 'Sell Jewellry', 'Buy 22 KT', 'Sell 22 KT', 'Buy 24 KT', 'Sell 24 KT', 'Silver Buy', 'Silver Sell', 'Pawning', 'Location', 'No answer'];
$success = '';
$handlers = rl_call_center_handlers();
$draft = null;

function rl_crm_import_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        if (isset($_POST['preview'])) {
            $file = $_FILES['csv'] ?? [];
            $manualEntry = isset($_POST['manual_entry']);
            if (!$manualEntry && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 20971520)) {
                throw new RuntimeException('Choose a supported file smaller than 20 MB.');
            }
            $uploadDate = trim((string) ($_POST['upload_date'] ?? ''));
            $uploadHandler = (int) ($_POST['upload_handler'] ?? 0);
            $staffNames = array_column($handlers, 'name', 'id');
            if (!rl_crm_import_date($uploadDate) || !isset($staffNames[$uploadHandler])) throw new RuntimeException('Choose a valid date and CRM staff member.');
            $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            if ($manualEntry) {
                $count = filter_var($_POST['manual_count'] ?? '', FILTER_VALIDATE_INT);
                if ($count === false || $count < 1 || $count > 100) throw new RuntimeException('Choose 1–100 rows for your manual sheet.');
                $stream = fopen('php://temp', 'r+');
                fputcsv($stream, ['date','crm_staff','phone','duration_mm_ss','is_3cx','whatsapp','description']);
                for ($index = 0; $index < $count; $index++) fputcsv($stream, [$uploadDate, $staffNames[$uploadHandler], '', '', '', '', '']);
                rewind($stream);
            } elseif (in_array($extension, ['pdf','jpg','jpeg','png','webp','xlsx','xls','ods'], true)) {
                if ($extension === 'pdf' && file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-') throw new RuntimeException('The selected file is not a valid PDF.');
                if (in_array($extension, ['jpg','jpeg','png','webp'], true) && !getimagesize($file['tmp_name'])) throw new RuntimeException('The selected image could not be read.');
                $recognised = json_decode((string) ($_POST['pdf_rows'] ?? ''), true);
                if (!is_array($recognised) || !$recognised || count($recognised) > 100) throw new RuntimeException('Analyse the file first. If recognition fails, use the manual review option.');
                $stream = fopen('php://temp', 'r+');
                fputcsv($stream, ['date','crm_staff','phone','duration_mm_ss','is_3cx','whatsapp','description']);
                foreach ($recognised as $record) {
                    if (!is_array($record)) throw new RuntimeException('Invalid PDF review data.');
                    fputcsv($stream, [$uploadDate, $staffNames[$uploadHandler], (string) ($record['phone'] ?? ''), (string) ($record['duration'] ?? ''), (string) ($record['is_3cx'] ?? ''), (string) ($record['whatsapp'] ?? ''), (string) ($record['description'] ?? '')]);
                }
                rewind($stream);
            } elseif ($extension === 'csv') {
                $stream = fopen($file['tmp_name'], 'r');
            } else {
                throw new RuntimeException('Choose PDF, JPG, PNG, WEBP, XLSX, XLS, ODS or CSV.');
            }
            if (!$stream) throw new RuntimeException('Could not read the uploaded file.');
            $header = fgetcsv($stream);
            if (!$header) { fclose($stream); throw new RuntimeException('The CSV is empty.'); }
            $header = array_map(static function ($value) { return strtolower(trim((string) $value, "\xEF\xBB\xBF \t\r\n")); }, $header);
            if (!array_intersect(['phone', 'duration_mm_ss', 'description', 'is_3cx', 'whatsapp'], $header)) {
                fclose($stream);
                throw new RuntimeException('Include at least one CRM detail column.');
            }
            $rows = [];
            while (($values = fgetcsv($stream)) !== false) {
                if (count($values) === 1 && trim((string) $values[0]) === '') continue;
                if (count($values) !== count($header)) { fclose($stream); throw new RuntimeException('CSV row ' . (count($rows) + 2) . ' has the wrong number of columns.'); }
                $row = array_combine($header, $values) + ['phone' => '', 'duration_mm_ss' => ''];
                $digits = preg_replace('/[\s()+-]+/', '', (string) $row['phone']);
                if (!preg_match('/^\d{9,15}$/', $digits)) $row['phone'] = '';
                $time = str_replace(':', '.', trim((string) $row['duration_mm_ss']));
                $row['duration_mm_ss'] = preg_match('/^\d{1,6}(?:\.[0-5]\d)?$/', $time) ? $time : '';
                $handlerId = $uploadHandler;
                $positive = ['1', 'yes', 'y', 'true', '✓', '✔', '☑', '✅'];
                $cx = strtolower(trim((string) ($row['is_3cx'] ?? '')));
                $whatsapp = strtolower(trim((string) ($row['whatsapp'] ?? '')));
                if (in_array($cx, $positive, true)) $row['is_3cx'] = '1';
                if (in_array($whatsapp, $positive, true)) $whatsapp = 'yes';
                $rows[] = [
                    'date' => $uploadDate, 'handler_id' => $handlerId,
                    'phone' => strcasecmp(trim((string) $row['phone']), 'Unknown') === 0 ? '' : trim((string) $row['phone']),
                    'duration' => trim((string) $row['duration_mm_ss']),
                    'description' => trim((string) ($row['description'] ?? '')),
                    'is_3cx' => in_array(($row['is_3cx'] ?? ''), ['0','1'], true) ? $row['is_3cx'] : '',
                    'whatsapp' => in_array($whatsapp, ['yes', 'no'], true) ? $whatsapp : '',
                    'scan' => !$manualEntry && in_array($extension, ['pdf','jpg','jpeg','png','webp'], true),
                    'staff_source' => $staffNames[$uploadHandler], 'include' => '1',
                ];
                if (count($rows) > 100) { fclose($stream); throw new RuntimeException('Upload no more than 100 rows at a time.'); }
            }
            fclose($stream);
            if (!$rows) throw new RuntimeException('No data rows found.');
            $draft = ['manual' => $manualEntry, 'token' => bin2hex(random_bytes(16)), 'source' => $manualEntry ? hash('sha256', random_bytes(32)) : hash_file('sha256', $file['tmp_name']), 'rows' => $rows];
            $_SESSION['rl_crm_import_review'] = $draft;
        } elseif (isset($_POST['confirm_import'])) {
            $savedDraft = $_SESSION['rl_crm_import_review'] ?? null;
            if (!$savedDraft || !hash_equals((string) $savedDraft['token'], (string) ($_POST['review_token'] ?? ''))) {
                throw new RuntimeException('This review has expired or was already imported. Upload the CSV again.');
            }
            $draft = $savedDraft;
            $validHandlers = array_column($handlers, 'name', 'id');
            $selected = [];
            foreach ($draft['rows'] as $index => &$row) {
                $posted = (array) ($_POST['rows'][$index] ?? []);
                foreach (['is_3cx', 'whatsapp'] as $flag) {
                    $row['unknown'][$flag] = !empty($row['scan']) && $row[$flag] === ''
                        && !isset($posted[$flag]) && !isset($posted[$flag . '_edited'])
                        && ($row['unknown'][$flag] ?? true);
                }
                foreach (['date', 'phone', 'duration', 'is_3cx', 'whatsapp', 'description'] as $key) {
                    if ($key === 'date' && !empty($draft['manual'])) continue;
                    $row[$key] = trim((string) ($posted[$key] ?? ''));
                }
                $row['include'] = isset($posted['include']) ? '1' : '0';
            }
            unset($row);
            $_SESSION['rl_crm_import_review'] = $draft;
            foreach ($draft['rows'] as $index => $row) {
                if ($row['include'] !== '1') continue;
                if (($row['phone'] === '' || strcasecmp($row['phone'], 'Unknown') === 0) && $row['duration'] === '' && $row['description'] === '' && $row['is_3cx'] === '' && $row['whatsapp'] === '') continue;
                $prefix = 'Row ' . ($index + 1) . ': ';
                if (!rl_crm_import_date($row['date'])) throw new RuntimeException($prefix . 'select a valid date.');
                if (!isset($validHandlers[(int) $row['handler_id']])) throw new RuntimeException($prefix . 'the selected staff member is unavailable. Start a new upload.');
                $phone = preg_replace('/[\s()+-]+/', '', $row['phone']);
                if ($phone === '' || strcasecmp($phone, 'unknown') === 0) $phone = '';
                elseif (!preg_match('/^\d{9,15}$/', $phone)) throw new RuntimeException($prefix . 'correct the phone number or leave it blank.');
                if (!in_array($row['whatsapp'], ['', 'yes', 'no'], true) || !in_array($row['is_3cx'], ['', '0', '1'], true)) throw new RuntimeException($prefix . 'invalid selection.');
                $duration = $row['duration'] === '' ? null : rl_call_center_duration($row['duration']);
                if ($duration !== null && (float) $duration > 999999.59) throw new RuntimeException($prefix . 'duration is too large.');
                if (strlen($row['description']) > 10000) throw new RuntimeException($prefix . 'description is too long.');
                $selected[] = ['key' => hash('sha256', $draft['source'] . ':' . $index), 'date' => $row['date'], 'handler_id' => (int) $row['handler_id'], 'staff' => $validHandlers[(int) $row['handler_id']], 'phone' => $phone, 'description' => $row['description'], 'duration' => $duration, 'is_3cx' => $row['unknown']['is_3cx'] ? null : (int) ($row['is_3cx'] === '1'), 'whatsapp' => $row['unknown']['whatsapp'] ? null : (int) ($row['whatsapp'] === 'yes')];
            }
            if (!$selected) throw new RuntimeException('Select at least one row to import.');
            $db = rl_db();
            // Unknown scan fields stay NULL, rather than invented times or durations.
            $columns = $db->query('SHOW COLUMNS FROM call_center_calls')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($columns as $column) {
                $definitions = ['call_time' => 'TIME NULL', 'duration_minutes' => 'DECIMAL(8,2) UNSIGNED NULL DEFAULT 0.00', 'whatsapp_contacted' => 'TINYINT(1) NULL DEFAULT 0', 'is_3cx' => 'TINYINT(1) NULL DEFAULT 0'];
                if (isset($definitions[$column['Field']]) && $column['Null'] === 'NO') $db->exec('ALTER TABLE call_center_calls MODIFY ' . $column['Field'] . ' ' . $definitions[$column['Field']]);
            }
            $db->exec('CREATE TABLE IF NOT EXISTS call_center_import_rows (source_row_key CHAR(64) PRIMARY KEY, call_id BIGINT UNSIGNED NULL, imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
            $db->beginTransaction();
            // Lock the source row until commit. A deleted call must not block a retry.
            $claim = $db->prepare('INSERT INTO call_center_import_rows (source_row_key) VALUES (?) ON DUPLICATE KEY UPDATE source_row_key=source_row_key');
            $existing = $db->prepare('SELECT c.id FROM call_center_import_rows r JOIN call_center_calls c ON c.id=r.call_id WHERE r.source_row_key=? FOR UPDATE');
            $save = $db->prepare('INSERT INTO call_center_calls (call_date,call_time,agent_admin_id,agent_name,handler_id,direction,is_3cx,customer_name,phone,description,duration_minutes,whatsapp_contacted,outcome,remarks) VALUES (:date,NULL,:admin,:staff,:handler,"incoming",:cx,"",:phone,:description,:duration,:whatsapp,"pending",:remarks)');
            $sheet = $db->prepare('INSERT IGNORE INTO call_center_sheets (handler_id,sheet_date) VALUES (?,?)');
            $link = $db->prepare('UPDATE call_center_import_rows SET call_id=?, imported_at=CURRENT_TIMESTAMP WHERE source_row_key=?');
            $imported = 0; $skipped = 0;
            foreach ($selected as $row) {
                $claim->execute([$row['key']]);
                $existing->execute([$row['key']]);
                $callId = $existing->fetchColumn();
                $existing->closeCursor();
                if ($callId !== false) { $skipped++; continue; }
                $save->execute(['date' => $row['date'], 'admin' => rl_admin_user()['id'] ?? null, 'staff' => $row['staff'], 'handler' => $row['handler_id'], 'cx' => $row['is_3cx'], 'phone' => $row['phone'], 'description' => $row['description'], 'duration' => $row['duration'], 'whatsapp' => $row['whatsapp'], 'remarks' => 'Reviewed scan import. Call time unknown.']);
                $link->execute([(int) $db->lastInsertId(), $row['key']]);
                $sheet->execute([$row['handler_id'], $row['date']]);
                if (!$imported) $firstSaved = $row;
                $imported++;
            }
            $db->commit();
            if ($imported) $_SESSION['rl_crm_import_sheet'] = ['handler_id' => $firstSaved['handler_id'], 'day' => $firstSaved['date']];
            unset($_SESSION['rl_crm_import_review']);
            $_SESSION['rl_crm_import_result'] = $imported . ' calls imported; ' . $skipped . ' previously imported rows skipped.';
            rl_audit_log('call_center_import', 'call_center_calls', 0, $imported . ' reviewed calls imported');
            header('Location: call-center-import', true, 303); exit;
        }
    } catch (Throwable $exception) {
        if (isset($db) && $db->inTransaction()) $db->rollBack();
        $error = $exception->getMessage();
    }
}
$success = (string) ($_SESSION['rl_crm_import_result'] ?? '');
$savedSheet = $_SESSION['rl_crm_import_sheet'] ?? null;
unset($_SESSION['rl_crm_import_result'], $_SESSION['rl_crm_import_sheet']);
require __DIR__ . '/partials/top.php';
?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo rl_h($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo rl_h($success); ?> <?php if ($savedSheet): ?><a href="call-center?<?php echo rl_h(http_build_query($savedSheet)); ?>">View saved calls</a><?php endif; ?></div><?php endif; ?>
<section class="admin-section-card">
  <div class="admin-section-head"><div><h2>Upload &amp; Review CRM Data</h2><p>Choose the date and staff member, then upload a PDF, image, Excel spreadsheet or CSV. Save automatically or preview the rows first.</p></div><a class="btn btn-outline-secondary" href="call-center.php">Back to CRM</a></div>
  <form method="post" enctype="multipart/form-data" class="row g-3" id="crmUploadForm">
    <?php echo rl_csrf_field(); ?>
    <div class="col-md-4"><label class="form-label" for="crmUploadDate">Call date</label><input class="form-control" id="crmUploadDate" type="date" name="upload_date" value="<?php echo rl_h((string) ($_POST['upload_date'] ?? date('Y-m-d'))); ?>" required></div>
    <div class="col-md-4"><label class="form-label" for="crmUploadHandler">CRM staff</label><select class="form-select" id="crmUploadHandler" name="upload_handler" required><option value="">Select staff</option><?php foreach ($handlers as $handler): ?><option value="<?php echo (int) $handler['id']; ?>" <?php echo (int) ($_POST['upload_handler'] ?? 0) === (int) $handler['id'] ? 'selected' : ''; ?>><?php echo rl_h($handler['name']); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label" for="crmUploadFile">PDF / Image / Excel / CSV</label><input class="form-control" id="crmUploadFile" type="file" name="csv" accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.ods,.csv" required></div>
    <input type="hidden" name="pdf_rows" id="crmPdfRows"><input type="hidden" name="preview" value="1">
    <div class="col-12"><button type="submit" class="btn btn-admin-primary" id="crmAutoSave" hidden>Auto Import &amp; Save</button> <button class="btn btn-outline-secondary" id="crmAnalyseButton">Analyse &amp; Preview</button> <button class="btn btn-outline-secondary" type="button" id="crmManualPdf" hidden>Review file manually</button><label class="ms-2 small" id="crmManualCountLabel" hidden>Manual rows <input type="number" id="crmManualCount" min="1" max="100" value="35" style="width:70px"></label></div>
    <div class="col-12 border-top pt-3"><strong>Or type a manual sheet</strong><p class="small text-muted mb-2">Use the date and staff selected above. No file needed.</p><label class="small me-2" for="crmTypingCount">Number of rows</label><input type="number" id="crmTypingCount" name="manual_count" min="1" max="100" value="10" style="width:75px" class="me-2"><button class="btn btn-outline-secondary" type="submit" name="manual_entry" value="1" formnovalidate>Open Manual Entry Sheet</button></div>
    <div class="col-12" id="crmRecognitionStatus" role="status" aria-live="polite"></div>
  </form>
  <p class="small text-muted mt-2">Save the details available. Recheck is optional.</p>
  <div id="crmPdfReference" class="mt-3"></div>
</section>
<style>#crmReviewPanel .js-description-text[hidden] { display:none !important; }#crmReviewPanel .needs-check {outline:2px solid #b66a00;outline-offset:1px;}</style>
<?php if ($draft): ?>
<section class="admin-section-card mt-4" id="crmReviewPanel">
  <h2>Review <?php echo count($draft['rows']); ?> rows &mdash; <?php echo rl_h($draft['rows'][0]['staff_source'] ?? ''); ?></h2>
  <p>Save selected rows with any available details. Empty rows are skipped.</p>
  <form method="post">
    <?php echo rl_csrf_field(); ?><input type="hidden" name="review_token" value="<?php echo rl_h($draft['token']); ?>">
    <input type="hidden" name="confirm_import" value="1">
    <button class="btn btn-admin-primary mb-2" type="submit">Save</button>
    <button type="button" class="btn btn-outline-secondary mb-2" id="crmRecheck">Recheck</button>
    <span role="status" id="crmCheckStatus"></span>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Import</th><?php if (empty($draft['manual'])): ?><th>Date</th><?php endif; ?><th>3CX</th><th>Phone</th><th>Description</th><th>Duration (MM.SS)</th><th>WhatsApp</th></tr></thead><tbody>
    <?php foreach ($draft['rows'] as $index => $row): $base = 'rows[' . $index . ']'; ?>
      <tr>
        <td><input type="checkbox" name="<?php echo $base; ?>[include]" value="1" <?php echo $row['include'] === '1' ? 'checked' : ''; ?> aria-label="Import row <?php echo $index + 1; ?>"></td>
        <?php if (empty($draft['manual'])): ?><td><input class="form-control" style="min-width:145px" type="date" name="<?php echo $base; ?>[date]" value="<?php echo rl_h($row['date']); ?>" aria-label="Date row <?php echo $index + 1; ?>"></td><?php endif; ?>
        <td class="text-center"><input type="checkbox" class="form-check-input" name="<?php echo $base; ?>[is_3cx]" <?php if (!empty($row['scan']) && $row['is_3cx'] === '' && ($row['unknown']['is_3cx'] ?? true)) echo 'data-unclear'; ?> value="1" <?php echo $row['is_3cx'] === '1' ? 'checked' : ''; ?> aria-label="3CX row <?php echo $index + 1; ?>"></td>
        <td><input class="form-control" style="min-width:150px" name="<?php echo $base; ?>[phone]" value="<?php echo rl_h(strcasecmp((string) $row['phone'], 'Unknown') === 0 ? '' : $row['phone']); ?>" aria-label="Phone row <?php echo $index + 1; ?>"></td>
        <td>
          <?php $currentDescription = (string) ($row['description'] ?? ''); $selectedShortcut = ''; foreach ($descriptionShortcuts as $shortcut) { if (strcasecmp($shortcut, trim($currentDescription)) === 0) $selectedShortcut = $shortcut; } ?>
          <select class="form-select mb-2 js-description-shortcut" style="min-width:220px" aria-label="Description shortcut row <?php echo $index + 1; ?>">
            <option value="" <?php echo $currentDescription === '' ? 'selected' : ''; ?>>Select description</option>
            <?php foreach ($descriptionShortcuts as $shortcut): ?><option value="<?php echo rl_h($shortcut); ?>" <?php echo $selectedShortcut === $shortcut ? 'selected' : ''; ?>><?php echo rl_h($shortcut); ?></option><?php endforeach; ?>
            <option value="__custom__" <?php echo $currentDescription !== '' && $selectedShortcut === '' ? 'selected' : ''; ?>>Custom</option>
          </select>
          <textarea <?php echo $currentDescription === '' || $selectedShortcut !== '' ? 'hidden' : ''; ?> class="form-control js-description-text" style="min-width:220px" name="<?php echo $base; ?>[description]" rows="2" maxlength="10000" placeholder="Type a custom description" aria-label="Description row <?php echo $index + 1; ?>"><?php echo rl_h($currentDescription); ?></textarea>
        </td>
        <td><input class="form-control" style="min-width:120px" name="<?php echo $base; ?>[duration]" value="<?php echo rl_h($row['duration']); ?>" placeholder="MM.SS" aria-label="Duration row <?php echo $index + 1; ?>"></td>
        <td class="text-center"><input type="checkbox" class="form-check-input" name="<?php echo $base; ?>[whatsapp]" <?php if (!empty($row['scan']) && $row['whatsapp'] === '' && ($row['unknown']['whatsapp'] ?? true)) echo 'data-unclear'; ?> value="yes" <?php echo $row['whatsapp'] === 'yes' ? 'checked' : ''; ?> aria-label="WhatsApp row <?php echo $index + 1; ?>"></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <button class="btn btn-admin-primary" type="submit">Save</button>
  </form>
</section>
<?php endif; ?>
<script<?php echo rl_csp_nonce_attr(); ?> src="../assets/js/crm-pdf-import.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/crm-pdf-import.js'); ?>"></script>
<?php require __DIR__ . '/partials/bottom.php'; ?>
