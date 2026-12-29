<?php
require_once __DIR__ . '/../includes/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_messages');

$db = rl_db();
if (!$db) {
    http_response_code(503);
    exit('Database connection is required.');
}

$db->exec("CREATE TABLE IF NOT EXISTS board_resolutions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_number VARCHAR(80) NOT NULL,
    document_date DATE NOT NULL,
    title VARCHAR(255) NOT NULL,
    company_name VARCHAR(255) NOT NULL,
    company_address TEXT NOT NULL,
    company_phone VARCHAR(160) NOT NULL DEFAULT '',
    company_website VARCHAR(190) NOT NULL DEFAULT '',
    body_one TEXT NOT NULL,
    body_two TEXT NOT NULL,
    body_three TEXT NOT NULL,
    body_sections_json LONGTEXT NULL,
    secretary_company VARCHAR(255) NOT NULL DEFAULT '',
    secretary_name VARCHAR(255) NOT NULL DEFAULT '',
    secretary_title VARCHAR(160) NOT NULL DEFAULT 'Company Secretaries',
    signers_json LONGTEXT NOT NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_board_resolution_number (document_number),
    KEY idx_board_resolution_date (document_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
try {
    $db->exec('ALTER TABLE board_resolutions ADD COLUMN body_sections_json LONGTEXT NULL AFTER body_three');
} catch (Throwable $ignored) {
    // Column already exists.
}

function rl_br_signers(array $record): array
{
    $rows = json_decode((string) ($record['signers_json'] ?? '[]'), true);
    return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
}

function rl_br_clean_body_html(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="rl-body-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $dom->getElementById('rl-body-root');
    if (!$root) return rl_h(strip_tags($html));
    $allowed = ['div', 'p', 'br', 'strong', 'b'];
    $nodes = [];
    foreach ($root->getElementsByTagName('*') as $node) $nodes[] = $node;
    foreach (array_reverse($nodes) as $node) {
        $tag = strtolower($node->nodeName);
        if (!in_array($tag, $allowed, true)) {
            while ($node->firstChild) $node->parentNode->insertBefore($node->firstChild, $node);
            $node->parentNode->removeChild($node);
            continue;
        }
        $align = strtolower((string) $node->getAttribute('align'));
        $style = strtolower((string) $node->getAttribute('style'));
        if (preg_match('/text-align\s*:\s*(left|center|right|justify)/', $style, $match)) $align = $match[1];
        while ($node->attributes && $node->attributes->length) $node->removeAttributeNode($node->attributes->item(0));
        if (in_array($align, ['left', 'center', 'right', 'justify'], true)) $node->setAttribute('style', 'text-align:' . $align);
    }
    $output = '';
    foreach ($root->childNodes as $child) $output .= $dom->saveHTML($child);
    return trim($output);
}

function rl_br_body_sections(array $record): array
{
    $decoded = json_decode((string) ($record['body_sections_json'] ?? ''), true);
    if (is_array($decoded) && $decoded) return array_values(array_filter(array_map('strval', $decoded), static function ($value) { return trim($value) !== ''; }));
    $legacy = [];
    foreach (['body_one', 'body_two', 'body_three'] as $key) {
        $text = trim((string) ($record[$key] ?? ''));
        if ($text !== '') $legacy[] = nl2br(rl_h($text));
    }
    return $legacy;
}

function rl_br_upload_signature(array $file, string $existing = ''): string
{
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $existing;
    if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('A signature image could not be uploaded.');
    if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) throw new RuntimeException('Each signature image must be 2 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    $exts = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if (!isset($exts[$mime])) throw new RuntimeException('Signature images must be PNG, JPG, or WebP.');
    $dir = __DIR__ . '/../uploads/board-signatures';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new RuntimeException('Signature upload folder could not be created.');
    $name = 'signature-' . date('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.' . $exts[$mime];
    if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Signature image could not be saved.');
    return '../uploads/board-signatures/' . $name;
}

function rl_br_post_signers(array $existingRows = []): array
{
    $names = (array) ($_POST['signer_name'] ?? []);
    $dates = (array) ($_POST['signer_date'] ?? []);
    $approvals = (array) ($_POST['signer_approval'] ?? []);
    $existingImages = (array) ($_POST['existing_signature'] ?? []);
    $files = $_FILES['signature_image'] ?? null;
    $rows = [];
    foreach ($names as $i => $rawName) {
        $name = trim((string) $rawName);
        if ($name === '') continue;
        $file = [];
        if (is_array($files)) {
            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key) $file[$key] = $files[$key][$i] ?? null;
        }
        $rows[] = [
            'name' => $name,
            'date' => trim((string) ($dates[$i] ?? '')),
            'approval' => trim((string) ($approvals[$i] ?? 'I approve')) ?: 'I approve',
            'signature' => rl_br_upload_signature($file, (string) ($existingImages[$i] ?? '')),
        ];
    }
    if (!$rows) throw new RuntimeException('Add at least one director/signatory.');
    return $rows;
}

function rl_br_asset_data(string $relativePath): string
{
    $clean = preg_replace('#^\.\./#', '', $relativePath);
    $file = realpath(__DIR__ . '/../' . $clean);
    $root = realpath(__DIR__ . '/..');
    if (!$file || !$root || strpos($file, $root) !== 0 || !is_file($file)) return '';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
    return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
}

function rl_br_company_details(): array
{
    return [
        'company_name' => 'Ran Lanka Gem & Jewellery (Pvt) Ltd.',
        'company_address' => "No. 123, McLaren's Buildings, (2nd Floor,) Bauddhaloka Mawatha, Colombo 04",
        'company_phone' => '0114 544 644 / 0711 714 714',
        'company_website' => 'ranlanka.lk / ranlankagoldbuyer.com',
    ];
}

function rl_br_document_html(array $doc, bool $embed = false, bool $autoPrint = false): string
{
    $doc = array_merge($doc, rl_br_company_details());
    $logo = '../assets/images/logo/ranlanka-logo.png';
    $qr = '../assets/images/logo/ranlankagoldbuyer-qr.png';
    $watermark = '../assets/images/logo/ran-lanka-board-watermark.webp';
    if ($embed) $logo = rl_br_asset_data($logo) ?: $logo;
    if ($embed) $qr = rl_br_asset_data($qr) ?: $qr;
    if ($embed) $watermark = rl_br_asset_data($watermark) ?: $watermark;
    $signers = rl_br_signers($doc);
    $bodySections = rl_br_body_sections($doc);
    ob_start(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><title><?php echo rl_h($doc['document_number']); ?></title>
<style>
@page{size:A4 portrait;margin:7mm}*{box-sizing:border-box}body{margin:0;color:#151515;font-family:"DejaVu Serif",Georgia,serif;font-size:10px;line-height:1.35}.sheet{width:100%;height:283mm;overflow:hidden;position:relative;border:2px solid #7a0649;outline:1px solid #d99312;outline-offset:-4px;padding:8mm 9mm 28mm}.sheet-content{position:relative;z-index:2}.watermark{position:absolute;z-index:1;left:14%;right:14%;top:39%;text-align:center;opacity:.075}.watermark img{width:100%;height:auto}.letterhead{display:table;width:100%;table-layout:fixed;border-bottom:2px solid #d99312;padding-bottom:8px}.logo,.contact{display:table-cell;vertical-align:middle}.logo{width:38%;text-align:left}.logo img{display:block;width:165px;max-height:95px;object-fit:contain}.contact{width:62%;text-align:right;font-family:"DejaVu Sans",Arial,sans-serif;font-size:10.5px;font-weight:600;line-height:1.4;overflow-wrap:anywhere}.contact strong{font-size:13px}.title{text-align:center;text-decoration:underline;font-weight:700;font-size:11.5px;margin:11px 0 12px;text-transform:uppercase}.lead{font-weight:700;margin:0 0 9px}.body-block{margin:0 0 7px;line-height:1.36;text-align:justify}.body-block p,.body-block div{margin:0 0 4px}.secretary{margin-top:10px}.secretary strong{display:block;margin-bottom:5px}.secretary-line{width:175px;border-bottom:1px dotted #333;height:15px}.signers{width:100%;border-collapse:collapse;margin-top:12px;table-layout:fixed}.signers th,.signers td{width:25%;text-align:left}.signers th{font-size:9.5px;padding:0 6px 6px;border-bottom:1px solid #7a0649}.signers td{height:38px;vertical-align:middle;padding:3px 6px;font-size:9px}.signers .name,.signers .signature,.signers .date,.signers .approval{width:25%;font-weight:700;text-align:left}.linebox{height:30px;border-bottom:1px dotted #222;display:flex;align-items:flex-end;justify-content:center;padding-bottom:3px;text-align:center}.sigbox img{max-width:110px;max-height:27px}.footer{position:absolute;z-index:2;bottom:0;left:0;right:0;border-bottom:9px solid #7a0649;border-top:3px solid #e4a11b;padding:5px;font-family:"DejaVu Sans",Arial,sans-serif;font-size:9px;font-weight:600;display:table;width:100%}.footer-item,.footer-qr{display:table-cell;vertical-align:middle;text-align:center}.footer-item{width:28%}.footer-qr{width:16%;font-size:7px;line-height:1.2}.footer-qr img{display:block;width:43px;height:43px;margin:0 auto 2px}@media screen{body{background:#eee}.sheet{width:196mm;margin:16px auto;background:#fff;box-shadow:0 4px 22px #999}}@media print{body{background:#fff}.sheet{box-shadow:none;page-break-after:avoid;page-break-inside:avoid}.no-print{display:none!important}}
@page{size:A4 portrait;margin:3mm}
.sheet{height:289mm;padding:6mm 7mm 25mm}
.sheet-content,.contact,.title,.lead,.body-block,.body-block p,.body-block div,.secretary,.signers,.footer{line-height:1.5}
.body-block{margin-bottom:8px}
.body-block p,.body-block div{margin-bottom:7px}
.watermark{left:7%;right:7%;top:38%;opacity:.24}
@media screen{.sheet{width:210mm;height:297mm}}
.pdf-output .sheet{width:100%;height:250mm}
@media print{
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  html,body{width:210mm;height:297mm;margin:0!important;padding:0!important;background:#fff!important}
  .sheet{display:block!important;width:100%!important;height:289mm!important;margin:0!important;box-shadow:none!important;border:2px solid #7a0649!important;outline:1px solid #d99312!important;outline-offset:-4px!important;overflow:hidden!important}
  .watermark{display:block!important;visibility:visible!important;left:7%!important;right:7%!important;top:38%!important;opacity:.24!important}
  .letterhead,.signers th,.linebox,.footer{border-color:#7a0649!important}
}
</style></head><body class="<?php echo $embed ? 'pdf-output' : ''; ?>"><div class="sheet"><div class="watermark"><img src="<?php echo rl_h($watermark); ?>" alt=""></div><div class="sheet-content">
<div class="letterhead"><div class="logo"><img src="<?php echo rl_h($logo); ?>" alt="Ran Lanka"></div><div class="contact"><strong><?php echo rl_h($doc['company_name']); ?></strong><br><?php echo nl2br(rl_h($doc['company_address'])); ?><br><?php echo rl_h($doc['company_phone']); ?><br><?php echo rl_h($doc['company_website']); ?></div></div>
<div class="title"><?php echo rl_h($doc['title']); ?><br><?php echo rl_h($doc['company_name']); ?></div>
<p class="lead">IT IS HEREBY RESOLVED THAT;</p>
<?php foreach ($bodySections as $section): ?><div class="body-block"><?php echo rl_br_clean_body_html($section); ?></div><?php endforeach; ?>
<div class="secretary"><strong>BY ORDER OF THE BOARD</strong><strong><?php echo rl_h($doc['secretary_company']); ?></strong><?php if ($doc['secretary_name'] !== ''): ?><div><?php echo rl_h($doc['secretary_name']); ?></div><?php endif; ?><div class="secretary-line"></div><div><?php echo rl_h($doc['secretary_title']); ?></div></div>
<table class="signers"><thead><tr><th>Name of Director</th><th>Signature</th><th>Date</th><th>I approve</th></tr></thead><tbody>
<?php foreach ($signers as $row): $sig = (string) ($row['signature'] ?? ''); if ($embed && $sig !== '') $sig = rl_br_asset_data($sig); ?>
<tr><td class="name"><div class="linebox"><?php echo rl_h((string) ($row['name'] ?? '')); ?></div></td><td class="signature"><div class="linebox sigbox"><?php if ($sig): ?><img src="<?php echo rl_h($sig); ?>" alt="Signature"><?php endif; ?></div></td><td class="date"><div class="linebox datebox"><?php echo rl_h((string) ($row['date'] ?? '')); ?></div></td><td class="approval"><div class="linebox"><?php echo rl_h((string) ($row['approval'] ?? 'I approve')); ?></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<div class="footer"><span class="footer-item"><?php echo rl_h($doc['company_phone']); ?></span><span class="footer-item"><?php echo rl_h($doc['company_website']); ?></span><span class="footer-item"><?php echo rl_h($doc['document_number']); ?></span><span class="footer-qr"><img src="<?php echo rl_h($qr); ?>" alt="QR code">ranlankagoldbuyer.com</span></div>
</div><?php if ($autoPrint): ?><script>window.addEventListener('load',function(){window.print();});</script><?php endif; ?></body></html>
<?php return (string) ob_get_clean();
}

$flash = ['type' => '', 'message' => ''];
$action = (string) ($_GET['action'] ?? '');
$id = (int) ($_GET['id'] ?? 0);
$doc = null;
if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM board_resolutions WHERE id = ?');
    $stmt->execute([$id]);
    $doc = $stmt->fetch() ?: null;
}
if (($action === 'print' || $action === 'pdf') && $doc) {
    if ($action === 'pdf') {
        $pdf = new Dompdf(); $pdf->loadHtml(rl_br_document_html($doc, true)); $pdf->setPaper('A4', 'portrait'); $pdf->render();
        $name = preg_replace('/[^A-Za-z0-9._-]/', '-', $doc['document_number']) . '.pdf';
        $pdf->stream($name, ['Attachment' => true]); exit;
    }
    echo rl_br_document_html($doc, false, ((string) ($_GET['auto_print'] ?? '0')) === '1'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $postAction = (string) ($_POST['action'] ?? 'save');
        if ($postAction === 'delete') {
            $deleteId = (int) ($_POST['id'] ?? 0);
            $stmt = $db->prepare('DELETE FROM board_resolutions WHERE id = ?'); $stmt->execute([$deleteId]);
            rl_audit_log('delete_board_resolution', 'board_resolution', $deleteId, 'Deleted board resolution');
            $flash = ['type' => 'success', 'message' => 'Document deleted.']; $doc = null; $id = 0; $action = '';
        } else {
            $editId = (int) ($_POST['id'] ?? 0);
            $signers = rl_br_post_signers($doc ? rl_br_signers($doc) : []);
            $bodySections = [];
            foreach ((array) ($_POST['body_section'] ?? []) as $bodyHtml) {
                $clean = rl_br_clean_body_html((string) $bodyHtml);
                if (trim(strip_tags($clean)) !== '') $bodySections[] = $clean;
            }
            if (!$bodySections) throw new RuntimeException('Add at least one body section.');
            $legacyBodies = array_pad(array_slice(array_map('strip_tags', $bodySections), 0, 3), 3, '');
            $fields = [trim((string) $_POST['document_number']), (string) $_POST['document_date'], trim((string) $_POST['title']), trim((string) $_POST['company_name']), trim((string) $_POST['company_address']), trim((string) $_POST['company_phone']), trim((string) $_POST['company_website']), $legacyBodies[0], $legacyBodies[1], $legacyBodies[2], json_encode($bodySections, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), trim((string) $_POST['secretary_company']), trim((string) $_POST['secretary_name']), trim((string) $_POST['secretary_title']), json_encode($signers, JSON_UNESCAPED_SLASHES)];
            if ($fields[0] === '' || $fields[1] === '' || $fields[2] === '' || $fields[3] === '') throw new RuntimeException('Document number, date, title, and company name are required.');
            if ($editId > 0) {
                $fields[] = $editId;
                $stmt = $db->prepare('UPDATE board_resolutions SET document_number=?,document_date=?,title=?,company_name=?,company_address=?,company_phone=?,company_website=?,body_one=?,body_two=?,body_three=?,body_sections_json=?,secretary_company=?,secretary_name=?,secretary_title=?,signers_json=? WHERE id=?');
                $stmt->execute($fields); $savedId = $editId;
            } else {
                $fields[] = (int) (rl_admin_user()['id'] ?? 0);
                $stmt = $db->prepare('INSERT INTO board_resolutions (document_number,document_date,title,company_name,company_address,company_phone,company_website,body_one,body_two,body_three,body_sections_json,secretary_company,secretary_name,secretary_title,signers_json,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute($fields); $savedId = (int) $db->lastInsertId();
            }
            rl_audit_log($editId ? 'update_board_resolution' : 'create_board_resolution', 'board_resolution', $savedId, 'Saved ' . $fields[0]);
            header('Location: board-resolutions.php?action=edit&id=' . $savedId . '&saved=1'); exit;
        }
    } catch (Throwable $e) { $flash = ['type' => 'danger', 'message' => $e->getMessage()]; }
}
if (isset($_GET['saved'])) $flash = ['type' => 'success', 'message' => 'Document saved successfully.'];
if ($action === 'edit' && $id > 0 && !$doc) $flash = ['type' => 'danger', 'message' => 'Document not found.'];

$settings = rl_site_settings();
$form = $doc ? array_merge($doc, rl_br_company_details()) : [
    'document_number' => 'BR-' . date('Ymd-His'), 'document_date' => date('Y-m-d'),
    'title' => 'Resolution of the Board of Directors of',
    'company_name' => rl_br_company_details()['company_name'],
    'company_address' => rl_br_company_details()['company_address'],
    'company_phone' => rl_br_company_details()['company_phone'],
    'company_website' => rl_br_company_details()['company_website'],
    'body_one' => "1. The Company do take on lease the premises described below for the agreed period and on the agreed terms and conditions.",
    'body_two' => "2. For this purpose the Company do enter into a Lease Agreement with the owner of the said property and its successors and assigns on the general terms and conditions applicable to all tenants.",
    'body_three' => "IT IS HEREBY FURTHER RESOLVED that the Indenture of Lease be executed under the Common Seal of the Company and that such sealing be attested by any two Directors of the Company or any Director and the Company Secretary.",
    'secretary_company' => 'J & A Management Systems (Private) Limited', 'secretary_name' => '', 'secretary_title' => 'Company Secretaries', 'signers_json' => '[]'
];
$signers = rl_br_signers($form);
if (!$signers) $signers = array_fill(0, 3, ['name' => '', 'date' => '', 'approval' => 'I approve', 'signature' => '']);
$bodySections = rl_br_body_sections($form);
$documents = $db->query('SELECT id,document_number,document_date,title,company_name,updated_at FROM board_resolutions ORDER BY id DESC LIMIT 100')->fetchAll();
$pageTitle = 'Board Resolution Documents'; $pageSubtitle = 'Create, sign, print, and download editable board resolutions.'; $activeMenu = 'board-resolutions';
require __DIR__ . '/partials/top.php';
?>
<?php if ($flash['message']): ?><div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div><?php endif; ?>
<section class="admin-section-card"><div class="admin-section-head"><h2><?php echo $doc ? 'Edit Board Resolution' : 'Create Board Resolution'; ?></h2><p>The three resolution body sections are separate and fully editable. Add as many directors and signature images as needed.</p></div>
<form method="post" enctype="multipart/form-data" id="resolutionForm" class="row g-3"><?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int) ($doc['id'] ?? 0); ?>">
<div class="col-md-4"><label class="form-label">Document Number</label><input class="form-control" name="document_number" required value="<?php echo rl_h($form['document_number']); ?>"></div><div class="col-md-4"><label class="form-label">Document Date</label><input class="form-control" type="date" name="document_date" required value="<?php echo rl_h($form['document_date']); ?>"></div><div class="col-md-4"><label class="form-label">Document Heading</label><input class="form-control" name="title" required value="<?php echo rl_h($form['title']); ?>"></div>
<div class="col-md-5"><label class="form-label">Company Name</label><input class="form-control" name="company_name" required value="<?php echo rl_h($form['company_name']); ?>"></div><div class="col-md-7"><label class="form-label">Company Address</label><textarea class="form-control" name="company_address" rows="2"><?php echo rl_h($form['company_address']); ?></textarea></div><div class="col-md-6"><label class="form-label">Phone Numbers</label><input class="form-control" name="company_phone" value="<?php echo rl_h($form['company_phone']); ?>"></div><div class="col-md-6"><label class="form-label">Website</label><input class="form-control" name="company_website" value="<?php echo rl_h($form['company_website']); ?>"></div>
<div class="col-12"><div class="d-flex justify-content-between align-items-center mb-2"><label class="form-label fw-bold mb-0">Document Body</label><button class="btn btn-outline-primary btn-sm" type="button" id="addBody"><i class="bi bi-plus-lg"></i> Add body section</button></div><div id="bodyRows"><?php foreach ($bodySections as $n => $section): ?><div class="body-editor-row border rounded p-2 mb-3"><div class="d-flex justify-content-between align-items-center mb-2"><strong>Body Part <span class="body-number"><?php echo $n + 1; ?></span></strong><button class="btn btn-sm btn-outline-danger remove-body" type="button"><i class="bi bi-trash"></i> Remove</button></div><div class="btn-toolbar gap-1 mb-2" role="toolbar" aria-label="Body text tools"><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="bold"><i class="bi bi-type-bold"></i> Bold</button><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="justifyLeft"><i class="bi bi-text-left"></i> Left</button><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="justifyCenter"><i class="bi bi-text-center"></i> Center</button><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="justifyRight"><i class="bi bi-text-right"></i> Right</button></div><div class="form-control body-rich-editor" contenteditable="true" style="min-height:120px"><?php echo rl_br_clean_body_html($section); ?></div><input type="hidden" name="body_section[]" class="body-hidden"></div><?php endforeach; ?></div></div>
<div class="col-md-5"><label class="form-label">Secretary Company</label><input class="form-control" name="secretary_company" value="<?php echo rl_h($form['secretary_company']); ?>"></div><div class="col-md-4"><label class="form-label">Secretary Name (optional)</label><input class="form-control" name="secretary_name" value="<?php echo rl_h($form['secretary_name']); ?>"></div><div class="col-md-3"><label class="form-label">Secretary Title</label><input class="form-control" name="secretary_title" value="<?php echo rl_h($form['secretary_title']); ?>"></div>
<div class="col-12"><div class="d-flex justify-content-between align-items-center mb-2"><label class="form-label fw-bold mb-0">Directors / Signatories</label><button class="btn btn-outline-primary btn-sm" type="button" id="addSigner"><i class="bi bi-plus-lg"></i> Add signer</button></div><div id="signerRows">
<?php foreach ($signers as $row): ?><div class="signer-row border rounded p-3 mb-2"><div class="row g-2 align-items-end"><div class="col-md-4"><label class="form-label">Name</label><input class="form-control" name="signer_name[]" value="<?php echo rl_h((string) ($row['name'] ?? '')); ?>"></div><div class="col-md-2"><label class="form-label">Date</label><input class="form-control" type="date" name="signer_date[]" value="<?php echo rl_h((string) ($row['date'] ?? '')); ?>"></div><div class="col-md-2"><label class="form-label">Approval Text</label><input class="form-control" name="signer_approval[]" value="<?php echo rl_h((string) ($row['approval'] ?? 'I approve')); ?>"></div><div class="col-md-3"><label class="form-label">Signature Image</label><input class="form-control" type="file" name="signature_image[]" accept="image/png,image/jpeg,image/webp"><input type="hidden" name="existing_signature[]" value="<?php echo rl_h((string) ($row['signature'] ?? '')); ?>"><?php if (!empty($row['signature'])): ?><small class="text-success">Saved signature attached</small><?php endif; ?></div><div class="col-md-1"><button class="btn btn-outline-danger w-100 remove-signer" type="button" aria-label="Remove signer"><i class="bi bi-trash"></i></button></div></div></div><?php endforeach; ?>
</div></div><div class="col-12 d-flex gap-2 flex-wrap"><button class="btn btn-admin-primary" type="submit"><i class="bi bi-save"></i> Save Document</button><?php if ($doc): ?><a class="btn btn-outline-secondary" target="_blank" href="?action=print&id=<?php echo (int) $doc['id']; ?>">Preview</a><a class="btn btn-outline-success" target="_blank" href="?action=print&amp;auto_print=1&amp;id=<?php echo (int) $doc['id']; ?>"><i class="bi bi-printer"></i> Print Document</a><a class="btn btn-outline-danger" href="?action=pdf&id=<?php echo (int) $doc['id']; ?>">Download PDF</a><a class="btn btn-outline-dark" href="board-resolutions.php">Create New</a><?php endif; ?></div></form></section>
<section class="admin-section-card mt-4"><div class="admin-section-head"><h2>Saved Documents</h2></div><div class="table-responsive"><table class="table admin-table"><thead><tr><th>Number</th><th>Date</th><th>Company</th><th>Updated</th><th>Actions</th></tr></thead><tbody><?php if (!$documents): ?><tr><td colspan="5" class="text-muted">No documents created yet.</td></tr><?php endif; ?><?php foreach ($documents as $row): ?><tr><td><?php echo rl_h($row['document_number']); ?></td><td><?php echo rl_h($row['document_date']); ?></td><td><?php echo rl_h($row['company_name']); ?></td><td><?php echo rl_h($row['updated_at']); ?></td><td class="d-flex gap-1 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="?action=edit&id=<?php echo (int) $row['id']; ?>">Edit</a><a class="btn btn-sm btn-outline-success" target="_blank" href="?action=print&amp;auto_print=1&amp;id=<?php echo (int) $row['id']; ?>"><i class="bi bi-printer"></i> Print</a><a class="btn btn-sm btn-outline-danger" href="?action=pdf&id=<?php echo (int) $row['id']; ?>">PDF</a><form method="post" onsubmit="return confirm('Delete this document?');"><?php echo rl_csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-sm btn-outline-dark">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<template id="signerTemplate"><div class="signer-row border rounded p-3 mb-2"><div class="row g-2 align-items-end"><div class="col-md-4"><label class="form-label">Name</label><input class="form-control" name="signer_name[]"></div><div class="col-md-2"><label class="form-label">Date</label><input class="form-control" type="date" name="signer_date[]"></div><div class="col-md-2"><label class="form-label">Approval Text</label><input class="form-control" name="signer_approval[]" value="I approve"></div><div class="col-md-3"><label class="form-label">Signature Image</label><input class="form-control" type="file" name="signature_image[]" accept="image/png,image/jpeg,image/webp"><input type="hidden" name="existing_signature[]" value=""></div><div class="col-md-1"><button class="btn btn-outline-danger w-100 remove-signer" type="button"><i class="bi bi-trash"></i></button></div></div></div></template>
<template id="bodyTemplate"><div class="body-editor-row border rounded p-2 mb-3"><div class="d-flex justify-content-between align-items-center mb-2"><strong>Body Part <span class="body-number"></span></strong><button class="btn btn-sm btn-outline-danger remove-body" type="button"><i class="bi bi-trash"></i> Remove</button></div><div class="btn-toolbar gap-1 mb-2"><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="bold"><i class="bi bi-type-bold"></i> Bold</button><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="justifyLeft">Left</button><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="justifyCenter">Center</button><button class="btn btn-sm btn-outline-secondary body-command" type="button" data-command="justifyRight">Right</button></div><div class="form-control body-rich-editor" contenteditable="true" style="min-height:120px"></div><input type="hidden" name="body_section[]" class="body-hidden"></div></template>
<script<?php echo rl_csp_nonce_attr(); ?>>(function(){var rows=document.getElementById('signerRows'),tpl=document.getElementById('signerTemplate'),bodyRows=document.getElementById('bodyRows'),bodyTpl=document.getElementById('bodyTemplate'),form=document.getElementById('resolutionForm');function numberBodies(){bodyRows.querySelectorAll('.body-number').forEach(function(el,i){el.textContent=i+1;});}document.getElementById('addSigner').addEventListener('click',function(){rows.appendChild(tpl.content.cloneNode(true));});rows.addEventListener('click',function(e){var b=e.target.closest('.remove-signer');if(b&&rows.querySelectorAll('.signer-row').length>1)b.closest('.signer-row').remove();});document.getElementById('addBody').addEventListener('click',function(){bodyRows.appendChild(bodyTpl.content.cloneNode(true));numberBodies();bodyRows.querySelector('.body-editor-row:last-child .body-rich-editor').focus();});bodyRows.addEventListener('mousedown',function(e){var button=e.target.closest('.body-command');if(button)e.preventDefault();});bodyRows.addEventListener('click',function(e){var command=e.target.closest('.body-command');if(command){var editor=command.closest('.body-editor-row').querySelector('.body-rich-editor');editor.focus();document.execCommand(command.dataset.command,false,null);return;}var remove=e.target.closest('.remove-body');if(remove&&bodyRows.querySelectorAll('.body-editor-row').length>1){remove.closest('.body-editor-row').remove();numberBodies();}});form.addEventListener('submit',function(){bodyRows.querySelectorAll('.body-editor-row').forEach(function(row){row.querySelector('.body-hidden').value=row.querySelector('.body-rich-editor').innerHTML;});});numberBodies();})();</script>
<?php require __DIR__ . '/partials/bottom.php'; ?>
