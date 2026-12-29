<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/app.php';
rl_admin_require_permission('manage_payroll');

$db = rl_db();
if (!$db) {
    throw new RuntimeException('Database connection is not available.');
}

foreach ([
    'photo_path' => 'VARCHAR(255) NULL AFTER is_active',
    'signature_path' => 'VARCHAR(255) NULL AFTER photo_path',
    'id_card_issued_at' => 'DATETIME NULL AFTER signature_path',
] as $column => $definition) {
    try {
        $db->exec('ALTER TABLE employees ADD COLUMN ' . $column . ' ' . $definition);
    } catch (Throwable $exception) {
        // Existing installations already have this column.
    }
}

function rl_id_card_upload(string $field, string $employeeCode, string $kind): ?string
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ((int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The ' . $kind . ' upload failed.');
    }
    if ((int) ($_FILES[$field]['size'] ?? 0) > 4 * 1024 * 1024) {
        throw new RuntimeException('The ' . $kind . ' must be 4 MB or smaller.');
    }
    $tmp = (string) ($_FILES[$field]['tmp_name'] ?? '');
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('The ' . $kind . ' must be a JPG, PNG, or WebP image.');
    }
    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'employee-id';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The employee ID upload folder could not be created.');
    }
    $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '-', $employeeCode) ?: 'employee';
    $name = $safeCode . '-' . $kind . '-' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
    $target = $directory . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('The ' . $kind . ' could not be saved.');
    }
    return 'assets/uploads/employee-id/' . $name;
}

$flash = ['type' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $employeeId = max(0, (int) ($_POST['employee_id'] ?? 0));
        $employeeStatement = $db->prepare('SELECT * FROM employees WHERE id = :id LIMIT 1');
        $employeeStatement->execute(['id' => $employeeId]);
        $employee = $employeeStatement->fetch(PDO::FETCH_ASSOC);
        if (!$employee) {
            throw new RuntimeException('Employee was not found.');
        }
        $photo = rl_id_card_upload('employee_photo', (string) $employee['employee_code'], 'photo');
        $signature = rl_id_card_upload('authorized_signature', (string) $employee['employee_code'], 'signature');
        $sets = ['id_card_issued_at = NOW()'];
        $params = ['id' => $employeeId];
        if ($photo !== null) {
            $sets[] = 'photo_path = :photo_path';
            $params['photo_path'] = $photo;
        }
        if ($signature !== null) {
            $sets[] = 'signature_path = :signature_path';
            $params['signature_path'] = $signature;
        }
        $db->prepare('UPDATE employees SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);
        rl_audit_log('employee_id_card_issued', 'employee', $employeeId, 'Issued employee ID card for ' . (string) $employee['employee_code']);
        header('Location: employee-id-cards.php?saved=' . $employeeId);
        exit;
    } catch (Throwable $exception) {
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$printId = max(0, (int) ($_GET['print'] ?? 0));
if ($printId > 0) {
    $statement = $db->prepare('SELECT * FROM employees WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $printId]);
    $employee = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$employee) {
        http_response_code(404);
        exit('Employee not found.');
    }
    $photo = trim((string) ($employee['photo_path'] ?? ''));
    $signature = trim((string) ($employee['signature_path'] ?? ''));
    ob_start(static function (string $html): string {
        $css = '.card-content{padding:3mm}.brand-row{gap:2mm;padding-bottom:1.5mm}.logo{width:10mm;height:10mm}.brand-name{font-size:10px}.brand-sub{font-size:5.4px;margin-top:.7mm}.front-main{grid-template-columns:21mm 1fr;gap:2.5mm;margin-top:2.8mm;align-items:start}.photo{width:21mm;height:25mm}.photo-placeholder{font-size:7px}.name{font-size:10.5px;line-height:1.05;overflow-wrap:anywhere}.role{margin-top:1mm;font-size:7px}.id{margin-top:2mm;padding:1.1mm 1.7mm;font-size:7px}.details{gap:1mm;margin-top:2.5mm}.detail{gap:1.5mm;font-size:6.4px;line-height:1.1}.detail strong{width:14mm;font-size:5.4px}.back-title{margin-top:4mm;font-size:11px}.back-copy{margin-top:2mm;font-size:6.2px;line-height:1.25;max-width:65mm}.back-list{margin:2.5mm 0 0;padding-left:3mm;font-size:6.2px;line-height:1.35}.signature{right:4mm;bottom:8.5mm;width:23mm;font-size:5.4px}.signature img{width:23mm;height:6mm}.signature-line{height:6mm}.footer{left:3mm;right:3mm;bottom:2mm;padding-top:1.2mm;font-size:5.2px;white-space:nowrap}.footer strong{font-size:5.4px}';
        return preg_replace('#</style>#', $css . '</style>', $html, 1) ?: $html;
    });
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo rl_h($employee['employee_code']); ?> | Employee ID Card</title><style>
    :root{--brand:#720541;--dark:#43022b;--gold:#d5ad35;--cream:#fffaf0;--ink:#291d25}*{box-sizing:border-box}body{margin:0;background:#ede8eb;color:var(--ink);font:12px Arial,sans-serif}.actions{display:flex;justify-content:center;gap:10px;padding:18px}.actions button,.actions a{border:0;border-radius:7px;padding:10px 16px;background:var(--brand);color:#fff;text-decoration:none;font-weight:700;cursor:pointer}.actions a{background:#5e5660}.cards{display:flex;flex-wrap:wrap;justify-content:center;gap:22px;padding:10px 20px 30px}.card{position:relative;width:85.6mm;height:54mm;overflow:hidden;border-radius:4mm;background:linear-gradient(135deg,#fff,#fbf3f7);box-shadow:0 10px 28px #3b1b2d33}.card:after{content:"";position:absolute;inset:0;background:linear-gradient(135deg,transparent 55%,#d5ad3522);pointer-events:none}.card-watermark{position:absolute;inset:15% 9%;display:grid;place-items:center;opacity:.09}.card-watermark img{width:100%;height:auto}.card-content{position:relative;z-index:1;height:100%;padding:4mm}.brand-row{display:flex;align-items:center;gap:2.5mm;border-bottom:1px solid #d5ad3566;padding-bottom:2mm}.logo{width:12mm;height:12mm;object-fit:contain}.brand-name{color:var(--brand);font-size:11px;font-weight:900;letter-spacing:.04em}.brand-sub{color:#806878;font-size:6px;margin-top:1mm}.front-main{display:grid;grid-template-columns:22mm 1fr;gap:3mm;align-items:center;margin-top:4mm}.photo{width:22mm;height:27mm;object-fit:cover;border:1px solid var(--gold);border-radius:2mm;background:#f0e7eb}.photo-placeholder{display:grid;place-items:center;color:#a48c98;font-size:8px;text-align:center}.name{color:var(--brand);font-size:13px;font-weight:900;line-height:1.1}.role{margin-top:1.5mm;color:#6b5361;font-size:8px;font-weight:700}.id{display:inline-block;margin-top:3mm;padding:1.5mm 2mm;border-radius:1.5mm;background:var(--brand);color:#fff;font-size:8px;font-weight:800;letter-spacing:.08em}.details{display:grid;gap:1.5mm;margin-top:4mm}.detail{display:flex;gap:2mm;font-size:7px}.detail strong{width:16mm;color:#866b78;font-size:6px;text-transform:uppercase}.detail span{font-weight:700}.back-title{margin-top:6mm;color:var(--brand);font-size:12px;font-weight:900}.back-copy{margin-top:3mm;color:#634f5b;font-size:7px;line-height:1.45}.back-list{margin:4mm 0 0;padding-left:4mm;color:#634f5b;font-size:7px;line-height:1.65}.signature{position:absolute;right:5mm;bottom:5mm;width:25mm;text-align:center;color:#806878;font-size:6px}.signature img{display:block;width:25mm;height:8mm;object-fit:contain;margin:auto;border-bottom:1px solid #806878}.signature-line{height:8mm;border-bottom:1px solid #806878}.footer{position:absolute;left:4mm;right:4mm;bottom:4mm;padding-top:2mm;border-top:1px solid #d5ad3566;color:#806878;font-size:6px}.footer strong{color:var(--brand)}@page{size:A4;margin:12mm}@media print{body{background:#fff}.actions{display:none}.cards{padding:0;gap:12mm}.card{box-shadow:none;break-inside:avoid}}
    </style></head><body><div class="actions"><a href="employee-id-cards.php">Back to Employee ID Cards</a><button onclick="window.print()">Print / Save PDF</button></div><div class="cards"><article class="card"><div class="card-watermark"><img src="../assets/images/logo/ran-lanka-watermark-no-tagline.webp" alt=""></div><div class="card-content"><div class="brand-row"><img class="logo" src="../assets/images/logo/ranlanka-logo.png" alt="Ran Lanka"><div><div class="brand-name">RAN LANKA</div><div class="brand-sub">GEM &amp; JEWELLERY (PVT) LTD</div></div></div><div class="front-main"><?php if ($photo !== ''): ?><img class="photo" src="../<?php echo rl_h($photo); ?>" alt="Employee photo"><?php else: ?><div class="photo photo-placeholder">Employee<br>Photo</div><?php endif; ?><div><div class="name"><?php echo rl_h((string) $employee['full_name']); ?></div><div class="role"><?php echo rl_h((string) ($employee['designation'] ?: 'Employee')); ?></div><div class="id"><?php echo rl_h((string) $employee['employee_code']); ?></div></div></div><div class="details"><div class="detail"><strong>Department</strong><span><?php echo rl_h((string) ($employee['department'] ?: '—')); ?></span></div><div class="detail"><strong>Branch</strong><span><?php echo rl_h((string) ($employee['branch_name'] ?: 'Ran Lanka')); ?></span></div></div></div></article><article class="card"><div class="card-watermark"><img src="../assets/images/logo/ran-lanka-watermark-no-tagline.webp" alt=""></div><div class="card-content"><div class="brand-row"><img class="logo" src="../assets/images/logo/ranlanka-logo.png" alt="Ran Lanka"><div><div class="brand-name">RAN LANKA</div><div class="brand-sub">EMPLOYEE IDENTIFICATION CARD</div></div></div><div class="back-title">Employee Verification</div><div class="back-copy">This card remains the property of Ran Lanka Gem &amp; Jewellery (Pvt) Ltd. If found, please return it to the company.</div><div class="back-list"><div><strong>Employee ID:</strong> <?php echo rl_h((string) $employee['employee_code']); ?></div><div><strong>Phone:</strong> <?php echo rl_h((string) ($employee['phone'] ?? '')); ?></div><div><strong>NIC:</strong> <?php echo rl_h((string) ($employee['nic_number'] ?? '')); ?></div><div><strong>Issued:</strong> <?php echo rl_h((string) ($employee['id_card_issued_at'] ?? date('Y-m-d'))); ?></div></div><div class="signature"><?php if ($signature !== ''): ?><img src="../<?php echo rl_h($signature); ?>" alt="Authorized signature"><?php else: ?><div class="signature-line"></div><?php endif; ?><span>Authorized Signature</span></div><div class="footer"><strong>Ran Lanka</strong> · 123 Bauddhaloka Mawatha, Colombo 04 · 0114 544 644</div></div></article></div></body></html><?php exit;
}

if (!empty($_GET['saved'])) {
    $flash = ['type' => 'success', 'message' => 'Employee ID card details saved.'];
}
$employees = $db->query('SELECT * FROM employees ORDER BY is_active DESC, full_name ASC')->fetchAll(PDO::FETCH_ASSOC);
$editId = max(0, (int) ($_GET['employee'] ?? 0));
$selected = null;
foreach ($employees as $employee) {
    if ((int) $employee['id'] === $editId) { $selected = $employee; break; }
}
$pageTitle = 'Employee ID Cards';
$pageSubtitle = 'Create, preview, and print professional Ran Lanka employee ID cards.';
$activeMenu = 'employee-id-cards';
require __DIR__ . '/partials/top.php';
?>
<div class="admin-section-card mb-4"><div class="admin-section-head"><div><h2>Employee ID Card</h2><p>Reuse the official invoice logo and watermark for every staff card.</p></div></div><?php if ($flash['message'] !== ''): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?><form method="post" enctype="multipart/form-data" class="row g-3"><input type="hidden" name="csrf_token" value="<?php echo rl_h(rl_csrf_token()); ?>"><div class="col-md-5"><label class="form-label fw-bold">Employee *</label><select class="form-select" name="employee_id" required><option value="">Select employee</option><?php foreach ($employees as $employee): ?><option value="<?php echo (int) $employee['id']; ?>"<?php echo $selected && (int) $selected['id'] === (int) $employee['id'] ? ' selected' : ''; ?>><?php echo rl_h($employee['employee_code'] . ' — ' . $employee['full_name']); ?></option><?php endforeach; ?></select></div><div class="col-md-3"><label class="form-label fw-bold">Employee Photo</label><input class="form-control" type="file" name="employee_photo" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG, PNG, or WebP up to 4 MB.</small></div><div class="col-md-3"><label class="form-label fw-bold">Authorized Signature</label><input class="form-control" type="file" name="authorized_signature" accept="image/jpeg,image/png,image/webp"><small class="text-muted">Optional transparent PNG recommended.</small></div><div class="col-md-1 d-flex align-items-end"><button class="btn btn-admin-primary w-100" type="submit" title="Save ID card details"><i class="bi bi-save"></i></button></div></form></div><div class="admin-section-card"><div class="admin-section-head"><div><h2>Employee Card List</h2><p>Print or update each employee card.</p></div></div><div class="table-responsive"><table class="table admin-table align-middle"><thead><tr><th>Employee</th><th>Designation</th><th>Branch</th><th>Photo</th><th>Card</th><th>Action</th></tr></thead><tbody><?php if (!$employees): ?><tr><td colspan="6" class="text-center py-4 text-muted">Add employees in Payroll first.</td></tr><?php endif; ?><?php foreach ($employees as $employee): ?><tr><td><strong><?php echo rl_h($employee['full_name']); ?></strong><br><small><?php echo rl_h($employee['employee_code']); ?></small></td><td><?php echo rl_h($employee['designation']); ?></td><td><?php echo rl_h($employee['branch_name']); ?></td><td><?php echo !empty($employee['photo_path']) ? '<span class="badge bg-success">Uploaded</span>' : '<span class="badge bg-secondary">Missing</span>'; ?></td><td><?php echo !empty($employee['id_card_issued_at']) ? rl_h(date('Y-m-d', strtotime($employee['id_card_issued_at']))) : '<span class="text-muted">Not issued</span>'; ?></td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="employee-id-cards.php?employee=<?php echo (int) $employee['id']; ?>">Edit Assets</a><a class="btn btn-sm btn-success" target="_blank" href="employee-id-cards.php?print=<?php echo (int) $employee['id']; ?>"><i class="bi bi-printer me-1"></i>Print Card</a></div></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/partials/bottom.php'; ?>
