<?php
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_login();
rl_admin_require_permission('manage_payroll');
header('Cache-Control: private, no-store');
require_once __DIR__ . '/../includes/employment-confirmations.php';
$db = rl_db();
if (!$db) { http_response_code(503); exit('Database connection is required.'); }
rl_ec_schema($db);
$id = max(0, (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
$doc = $id ? rl_ec_load($db, $id) : rl_ec_defaults();
if (!$doc) { http_response_code(404); exit('Employment confirmation not found.'); }
$error = '';
$action = (string) ($_GET['action'] ?? '');
if (in_array($action, ['preview', 'pdf'], true)) {
    if (!$id) { http_response_code(404); exit('Save a letter before opening it.'); }
    if ($action === 'pdf') {
        require_once __DIR__ . '/../includes/dompdf/autoload.inc.php';
        $pdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml(rl_ec_html($doc, true));
        $pdf->setPaper('A4');
        $pdf->render();
        rl_audit_log('download', 'employment_confirmation', $id, 'Downloaded employment confirmation PDF');
        $pdf->stream('Employment-Confirmation-' . $id . '.pdf', ['Attachment' => true]);
    } else { echo rl_ec_html($doc); }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try { rl_csrf_verify_or_fail(); }
    catch (RuntimeException $e) { http_response_code(403); exit('Security token mismatch. Please refresh the page and try again.'); }
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            if (!$id) throw new InvalidArgumentException('Choose a saved letter to delete.');
            $q = $db->prepare('DELETE FROM employment_confirmations WHERE id = ?');
            $q->execute([$id]);
            rl_audit_log('delete', 'employment_confirmation', $id, 'Deleted employment confirmation');
            header('Location: employment-confirmations.php?deleted=1'); exit;
        }
        if (($_POST['action'] ?? '') !== 'save') throw new InvalidArgumentException('Unknown action.');
        $data = rl_ec_validate($_POST);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if ($id) {
            $q = $db->prepare('UPDATE employment_confirmations SET employee_name=?, letter_date=?, details_json=? WHERE id=?');
            $q->execute([$data['employee_name'], $data['letter_date'], $json, $id]);
        } else {
            $q = $db->prepare('INSERT INTO employment_confirmations (employee_name,letter_date,details_json,created_by,created_at) VALUES (?,?,?,?,?)');
            $q->execute([$data['employee_name'], $data['letter_date'], $json, rl_admin_user()['id'] ?? null, date('Y-m-d H:i:s')]);
            $id = (int) $db->lastInsertId();
        }
        rl_audit_log('save', 'employment_confirmation', $id, 'Saved employment confirmation');
        header('Location: employment-confirmations.php?id=' . $id . '&saved=1'); exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
        foreach (rl_ec_defaults() as $key => $value) if (isset($_POST[$key]) && is_scalar($_POST[$key])) $doc[$key] = (string) $_POST[$key];
        $doc['show_salary'] = empty($_POST['show_salary']) ? '0' : '1';
    } catch (Throwable $e) {
        rl_log_error('Employment confirmation save failed: ' . $e->getMessage());
        $error = 'The letter could not be saved. Please try again.';
    }
}
$employees = [];
$table = $db->query("SHOW TABLES LIKE 'employees'")->fetchColumn();
if ($table) {
    $hasPaysheets = (bool) $db->query("SHOW TABLES LIKE 'employee_paysheets'")->fetchColumn();
    $payColumns = $hasPaysheets ? ', p.gross_earnings, p.pay_period' : ', NULL AS gross_earnings, NULL AS pay_period';
    $payJoin = $hasPaysheets ? " LEFT JOIN employee_paysheets p ON p.id = (SELECT p2.id FROM employee_paysheets p2 WHERE p2.employee_id=e.id AND p2.payment_status <> 'voided' ORDER BY p2.pay_period DESC, p2.id DESC LIMIT 1)" : '';
    $employees = $db->query('SELECT e.id,e.employee_code,e.full_name,e.designation,e.department,e.branch_name,e.phone,e.email,e.joined_date,e.basic_salary,e.is_active' . $payColumns . ' FROM employees e' . $payJoin . ' ORDER BY e.is_active DESC,e.full_name')->fetchAll(PDO::FETCH_ASSOC);
}
$search = trim((string) ($_GET['q'] ?? ''));
$q = $db->prepare('SELECT id,employee_name,letter_date,updated_at FROM employment_confirmations WHERE employee_name LIKE ? ORDER BY id DESC LIMIT 100');
$q->execute(['%' . $search . '%']);
$letters = $q->fetchAll(PDO::FETCH_ASSOC);
$pageTitle = 'Employment Confirmation';
$pageSubtitle = 'Create a branded A4 employment letter with a background logo watermark.';
$activeMenu = 'employment-confirmations';
require __DIR__ . '/partials/top.php';
function rl_ec_field(string $key, string $label, array $doc, string $type = 'text', bool $required = false): void {
    ?><div class="col-md-6"><label class="form-label" for="ec-<?php echo $key; ?>"><?php echo rl_h($label); ?></label><input class="form-control" id="ec-<?php echo $key; ?>" name="<?php echo $key; ?>" type="<?php echo $type; ?>" value="<?php echo rl_h($doc[$key] ?? ''); ?>" maxlength="250" <?php echo $required ? 'required' : ''; ?>></div><?php
}
?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?php echo rl_h($error); ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Letter saved. Preview it before signing or downloading.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Letter deleted.</div><?php endif; ?>
<section class="admin-section-card mb-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><div><h2 class="h4 mb-1"><?php echo $id ? 'Edit letter #' . $id : 'New employment letter'; ?></h2><p class="text-muted mb-0">Letterhead, watermark and signature space are included automatically.</p></div><div class="d-flex flex-wrap gap-2"><a href="employment-confirmations.php" class="btn btn-outline-secondary">New letter</a><?php if ($id): ?><a href="?action=preview&amp;id=<?php echo $id; ?>" target="_blank" rel="noopener" class="btn btn-outline-primary">Preview / Print</a><a href="?action=pdf&amp;id=<?php echo $id; ?>" class="btn btn-admin-primary">Download PDF</a><?php endif; ?></div></div>
<form method="post" class="row g-3" id="employmentForm">
<?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo $id; ?>">
<div class="col-12"><h3 class="h5">Employee details</h3></div>
<div class="col-12"><label for="ec-employee-picker" class="form-label">Select a saved employee</label><select class="form-select" id="ec-employee-picker"><option value="">Select employee / enter manually</option><?php foreach ($employees as $index => $employee): ?><option value="<?php echo $index; ?>" <?php echo $doc['employee_code'] === $employee['employee_code'] ? 'selected' : ''; ?>><?php echo rl_h($employee['full_name'] . ' - ' . $employee['employee_code'] . (empty($employee['is_active']) ? ' (Inactive)' : '')); ?></option><?php endforeach; ?></select><small class="text-muted"><?php echo $employees ? 'Selecting an employee fills the letter fields below. All fields remain editable.' : 'No employees are saved in this database yet.'; ?> <a href="payroll.php">Open employee register</a></small></div>
<div class="col-12" id="ec-employee-details" hidden><div class="border rounded p-3"><h4 class="h6">Saved employee details</h4><dl class="row mb-0" id="ec-employee-summary"></dl><p class="small mb-0 mt-2" id="ec-salary-source" role="status"></p></div></div>
<?php rl_ec_field('employee_name', 'Full name (include Mr. / Ms. if wanted)', $doc, 'text', true); rl_ec_field('employee_code', 'Employee ID', $doc, 'text', true); rl_ec_field('designation', 'Position / designation', $doc, 'text', true); rl_ec_field('joined_date', 'Employment start date', $doc, 'date', true);  ?>
<div class="col-md-6"><label class="form-label" for="ec-letter_date">Letter date</label><input class="form-control" id="ec-letter_date" name="letter_date" type="date" value="<?php echo rl_h($doc['letter_date']); ?>" required><small class="text-muted">Choose the date to show at the top of the letter.</small></div>
<div class="col-12 mt-4"><h3 class="h5">Salary and letter wording</h3><div class="form-check"><input class="form-check-input" type="checkbox" id="ec-show-salary" name="show_salary" value="1" <?php echo $doc['show_salary'] === '1' ? 'checked' : ''; ?>><label class="form-check-label" for="ec-show-salary">Include gross monthly salary</label></div></div>
<?php rl_ec_field('salary', 'Gross monthly salary (LKR)', $doc); rl_ec_field('salary_words', 'Salary in words (optional)', $doc); ?>
<div class="col-12"><label class="form-label" for="ec-duties">Responsibilities paragraph (optional)</label><textarea class="form-control" rows="3" maxlength="1800" id="ec-duties" name="duties" placeholder="In this role, the employee is responsible for…"><?php echo rl_h($doc['duties']); ?></textarea></div>
<div class="col-12"><label class="form-label" for="ec-purpose">Purpose paragraph</label><textarea class="form-control" rows="3" maxlength="1800" id="ec-purpose" name="purpose" required><?php echo rl_h($doc['purpose']); ?></textarea></div>
<div class="col-12 mt-4"><h3 class="h5">Signature</h3></div>
<?php rl_ec_field('signatory_name', 'Signatory name (optional)', $doc); rl_ec_field('signatory_title', 'Signatory title', $doc, 'text', true); ?>
<div class="col-12 mt-4"><details><summary class="fw-bold mb-3">Company letterhead details</summary><div class="row g-3">
<?php rl_ec_field('company_name', 'Company name', $doc, 'text', true); rl_ec_field('company_address', 'Head office address', $doc, 'text', true); rl_ec_field('company_phone', 'Telephone', $doc, 'text', true); rl_ec_field('company_email', 'Email', $doc, 'email', true); rl_ec_field('company_website', 'Website', $doc, 'text', true); ?>
</div></details></div>
<div class="col-12 mt-4"><button class="btn btn-admin-primary" type="submit"><i class="bi bi-floppy" aria-hidden="true"></i> Save letter</button><span class="text-muted ms-2">Then preview, print or download the PDF.</span></div>
</form></section>
<section class="admin-section-card"><div class="d-flex flex-wrap justify-content-between gap-3 mb-3"><h2 class="h4">Saved letters</h2><form method="get" class="d-flex gap-2"><input class="form-control" name="q" aria-label="Search employee name" placeholder="Search employee name" value="<?php echo rl_h($search); ?>"><button class="btn btn-outline-secondary">Search</button></form></div><p class="text-muted">Showing up to 100 most recent matching letters.</p><div class="table-responsive"><table class="table admin-table"><thead><tr><th>Letter</th><th>Employee</th><th>Date</th><th>Actions</th></tr></thead><tbody>
<?php if (!$letters): ?><tr><td colspan="4">No employment letters found.</td></tr><?php endif; ?>
<?php foreach ($letters as $letter): $letterId = (int) $letter['id']; ?><tr><td>#<?php echo $letterId; ?></td><td><?php echo rl_h($letter['employee_name']); ?></td><td><?php echo rl_h($letter['letter_date']); ?></td><td><div class="d-flex flex-wrap gap-2"><a href="?id=<?php echo $letterId; ?>" class="btn btn-sm btn-outline-primary">Edit</a><a href="?action=preview&amp;id=<?php echo $letterId; ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Preview / Print</a><a href="?action=pdf&amp;id=<?php echo $letterId; ?>" class="btn btn-sm btn-outline-success">PDF</a><form method="post" action="employment-confirmations.php" onsubmit="return confirm('Delete this employment confirmation letter?');"><?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $letterId; ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<script<?php echo rl_csp_nonce_attr(); ?>>
const employmentEmployees = <?php echo json_encode($employees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const employeePicker = document.getElementById('ec-employee-picker');
function displayEmploymentEmployee(fillFields) {
  const panel = document.getElementById('ec-employee-details');
  if (employeePicker.value === '') { panel.hidden = true; return; }
  const employee = employmentEmployees[Number(employeePicker.value)];
  if (!employee) return;
  panel.hidden = false;
  const summary = document.getElementById('ec-employee-summary');
  summary.replaceChildren();
  const money = value => 'LKR ' + Number(value || 0).toLocaleString('en-LK', {minimumFractionDigits:2,maximumFractionDigits:2});
  const details = {'Name':employee.full_name,'Employee ID':employee.employee_code,'Position':employee.designation,'Department':employee.department,'Branch':employee.branch_name,'Joined':employee.joined_date,'Phone':employee.phone,'Email':employee.email,'Basic salary':money(employee.basic_salary),'Status':Number(employee.is_active) ? 'Active' : 'Inactive'};
  if (employee.gross_earnings !== null) details['Latest paysheet gross'] = money(employee.gross_earnings) + ' (' + employee.pay_period.slice(0,7) + ')';
  for (const [label,value] of Object.entries(details)) {
    const term = document.createElement('dt'); term.className = 'col-sm-4'; term.textContent = label;
    const detail = document.createElement('dd'); detail.className = 'col-sm-8 text-break'; detail.textContent = value || 'Not recorded';
    summary.append(term,detail);
  }
  const hasGross = employee.gross_earnings !== null && Number(employee.gross_earnings) > 0;
  document.getElementById('ec-salary-source').textContent = (Number(employee.is_active) ? '' : 'This employee is inactive. Confirm their current employment status before issuing this letter. ') + (hasGross ? 'Salary comes from the latest non-voided paysheet (' + employee.pay_period.slice(0,7) + '). Confirm it is still the current gross monthly amount.' : 'Only the basic salary is recorded. Enter the confirmed gross monthly amount below, or turn off the salary paragraph.');
  if (!fillFields) return;
  for (const [field, source] of Object.entries({employee_name:'full_name',employee_code:'employee_code',designation:'designation',joined_date:'joined_date'})) document.getElementById('ec-' + field).value = employee[source] || '';
  document.getElementById('ec-salary').value = hasGross ? Number(employee.gross_earnings).toFixed(2) : '';
  document.getElementById('ec-salary_words').value = '';
}
employeePicker.addEventListener('change', () => displayEmploymentEmployee(true));
displayEmploymentEmployee(false);
function updateEmploymentSalary() {
  const enabled = document.getElementById('ec-show-salary').checked;
  document.getElementById('ec-salary').required = enabled;
  for (const id of ['ec-salary','ec-salary_words']) document.getElementById(id).disabled = !enabled;
}
document.getElementById('ec-show-salary').addEventListener('change', updateEmploymentSalary);
updateEmploymentSalary();
</script>
<?php require __DIR__ . '/partials/bottom.php'; ?>
