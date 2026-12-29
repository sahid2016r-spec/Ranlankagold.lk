<?php
function rl_ec_defaults(): array
{
    return ['letter_date' => date('Y-m-d'), 'employee_name' => '', 'employee_code' => '',
        'designation' => '', 'joined_date' => '', 'salary' => '', 'salary_words' => '',
        'duties' => '', 'purpose' => "This letter is issued at the employee's request as formal confirmation of their employment with Ran Lanka Gem & Jewellery (Pvt) Ltd for official purposes.",
        'signatory_name' => '', 'signatory_title' => 'Authorized Signatory',
        'company_name' => 'Ran Lanka Gem & Jewellery (Pvt) Ltd',
        'company_address' => 'Bambalapitiya Head Office - 123, Bauddhaloka Mawatha, Colombo 00400, Sri Lanka',
        'company_phone' => '0114 544 644', 'company_email' => 'info@ranlanka.lk',
        'company_website' => 'www.ranlankagold.lk', 'show_salary' => '1'];
}

function rl_ec_schema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS employment_confirmations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        employee_name VARCHAR(180) NOT NULL,
        letter_date DATE NOT NULL,
        details_json LONGTEXT NOT NULL,
        created_by INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_employment_date (letter_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function rl_ec_validate(array $input): array
{
    $data = [];
    foreach (rl_ec_defaults() as $key => $default) {
        if (isset($input[$key]) && !is_scalar($input[$key])) throw new InvalidArgumentException('Invalid field value.');
        $data[$key] = trim((string) ($input[$key] ?? ''));
        $limit = in_array($key, ['duties', 'purpose'], true) ? 1800 : 250;
        if (mb_strlen($data[$key]) > $limit) throw new InvalidArgumentException(ucwords(str_replace('_', ' ', $key)) . ' is too long.');
    }
    foreach (['employee_name','employee_code','designation','joined_date','letter_date','company_name','company_address','company_phone','company_email','company_website','purpose','signatory_title'] as $key) {
        if ($data[$key] === '') throw new InvalidArgumentException('Please enter ' . str_replace('_', ' ', $key) . '.');
    }
    foreach (['joined_date','letter_date'] as $key) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data[$key]);
        if (!$date || $date->format('Y-m-d') !== $data[$key]) throw new InvalidArgumentException('Enter a valid ' . str_replace('_', ' ', $key) . '.');
    }
    if ($data['joined_date'] > $data['letter_date']) throw new InvalidArgumentException('Joining date cannot be after the letter date.');
    $data['show_salary'] = empty($input['show_salary']) ? '0' : '1';
    $data['salary'] = str_replace(',', '', $data['salary']);
    if ($data['show_salary'] === '1' && (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $data['salary']) || (float) $data['salary'] <= 0)) {
        throw new InvalidArgumentException('Enter the confirmed gross monthly salary, or turn off the salary paragraph.');
    }
    return $data;
}

function rl_ec_load(PDO $db, int $id): ?array
{
    $q = $db->prepare('SELECT * FROM employment_confirmations WHERE id = ?');
    $q->execute([$id]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    return $row ? array_merge(rl_ec_defaults(), json_decode($row['details_json'], true) ?: [], ['id' => (int) $row['id'], 'letter_date' => $row['letter_date']]) : null;
}

function rl_ec_asset(string $name): string
{
    $path = __DIR__ . '/../assets/images/logo/' . $name;
    return 'data:' . mime_content_type($path) . ';base64,' . base64_encode(file_get_contents($path));
}

function rl_ec_html(array $doc, bool $pdf = false): string
{
    $doc = array_merge(rl_ec_defaults(), $doc);
    $logo = rl_ec_asset('ranlanka-logo.png');
    ob_start();
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Employment Confirmation - <?php echo rl_h($doc['employee_name']); ?></title>
<style>
@page{size:A4 portrait;margin:23mm 25mm 22mm}*{box-sizing:border-box}body{margin:0;color:#262626;font-family:Arial,Helvetica,sans-serif;font-size:10.5pt;line-height:1.55}.page-frame{position:fixed;top:-13mm;bottom:-12mm;left:-15mm;right:-15mm;border:1px solid #c49220;outline:1px solid #dfb3cd;outline-offset:-5px}.watermark{position:fixed;top:76mm;left:29mm;width:102mm;opacity:.065;z-index:-1}.letterhead{width:100%;border-collapse:collapse;border-bottom:2px solid #c49220;margin-bottom:7mm}.letterhead td{vertical-align:middle;padding-bottom:4mm}.logo{width:30mm}.logo img{width:27mm;height:27mm}.company{font-size:8pt;line-height:1.4}.company strong{font-size:12pt;color:#8b004f;text-transform:uppercase}.tagline{font-size:7pt;color:#a97500}.date{font-size:9pt;margin-bottom:6mm}h1{text-align:center;font-size:14pt;line-height:1.25;margin:0 0 1mm}.salutation{text-align:center;font-size:9pt;color:#8b004f;font-weight:bold;margin:0 0 6mm}p{margin:0 0 3.5mm;overflow-wrap:break-word}.sign-off{margin-top:9mm;page-break-inside:avoid}.signature-table{width:100%;border-collapse:collapse;margin-top:17mm;font-size:9pt}.signature-table td{width:50%;border-top:1px solid #888;vertical-align:top;padding-top:2mm}.signature-company{font-size:9pt;margin-top:3mm}.footer{position:fixed;bottom:-7mm;left:-5mm;right:-5mm;text-align:center;border-top:1px solid #c49220;padding-top:2mm;font-size:6.5pt;color:#777}.toolbar{padding:14px;text-align:center;background:#4b032c;color:white;margin-bottom:20px}.toolbar a,.toolbar button{display:inline-block;background:white;color:#4b032c;padding:8px 14px;border:0;border-radius:5px;text-decoration:none;font:inherit;margin:3px;cursor:pointer}
<?php if (!$pdf): ?>
@media screen{body{background:#e9e6e3}.sheet{position:relative;background:white;width:210mm;min-height:297mm;margin:20px auto;padding:23mm 25mm 22mm;box-shadow:0 5px 25px #0002}.page-frame{position:absolute;top:10mm;bottom:10mm;left:10mm;right:10mm;pointer-events:none}.watermark{position:absolute;top:99mm;left:54mm;z-index:0;pointer-events:none}.content{position:relative}.footer{position:absolute;bottom:15mm;left:20mm;right:20mm}.preview-scroll{overflow-x:auto}}
@media print{@page{margin:0}.toolbar{display:none}.sheet{margin:0;padding:23mm 25mm 22mm;width:210mm;min-height:296mm}.page-frame{top:10mm;bottom:10mm;left:10mm;right:10mm}.watermark{top:99mm;left:54mm;z-index:-1}.footer{bottom:15mm;left:20mm;right:20mm}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
<?php endif; ?>
</style></head><body>
<?php if (!$pdf): ?><div class="toolbar"><a href="employment-confirmations.php?id=<?php echo (int) ($doc['id'] ?? 0); ?>">Edit letter</a><button onclick="window.print()">Print letter</button><a href="employment-confirmations.php?action=pdf&amp;id=<?php echo (int) ($doc['id'] ?? 0); ?>">Download PDF</a></div><div class="preview-scroll"><?php endif; ?>
<div class="sheet"><div class="page-frame"></div><img class="watermark" src="<?php echo $logo; ?>" alt=""><div class="footer"><?php echo rl_h(strtoupper($doc['company_name'])); ?> &nbsp; | &nbsp; EMPLOYMENT CONFIRMATION</div><div class="content">
<table class="letterhead"><tr><td class="logo"><img src="<?php echo $logo; ?>" alt="Ran Lanka"></td><td class="company"><strong><?php echo rl_h($doc['company_name']); ?></strong><br><span class="tagline">MOST TRUSTED GOLD BUYER IN SRI LANKA</span><br><?php echo rl_h($doc['company_address']); ?><br>Tel: <?php echo rl_h($doc['company_phone']); ?> &nbsp; | &nbsp; Email: <?php echo rl_h($doc['company_email']); ?><br><?php echo rl_h($doc['company_website']); ?></td></tr></table>
<p class="date"><strong>Date:</strong> <?php echo rl_h(date('d F Y', strtotime($doc['letter_date']))); ?></p><h1>EMPLOYMENT CONFIRMATION</h1><p class="salutation">TO WHOM IT MAY CONCERN</p>
<p>This is to certify that <strong><?php echo rl_h($doc['employee_name']); ?></strong> (Employee ID: <strong><?php echo rl_h($doc['employee_code']); ?></strong>) is employed by <strong><?php echo rl_h($doc['company_name']); ?></strong> in the position of <strong><?php echo rl_h($doc['designation']); ?></strong>.</p>
<p><?php echo rl_h($doc['employee_name']); ?> commenced employment with the Company on <strong><?php echo rl_h(date('d F Y', strtotime($doc['joined_date']))); ?></strong> and, as at the date of this letter, continues to serve in the above capacity.</p>
<?php if ($doc['show_salary'] === '1'): ?><p>The employee's current gross monthly remuneration is <strong>LKR <?php echo number_format((float) $doc['salary'], 2); ?></strong><?php if ($doc['salary_words'] !== ''): ?> (<?php echo rl_h($doc['salary_words']); ?>)<?php endif; ?>.</p><?php endif; ?>
<?php if ($doc['duties'] !== ''): ?><p><?php echo nl2br(rl_h($doc['duties'])); ?></p><?php endif; ?>
<p><?php echo nl2br(rl_h($doc['purpose'])); ?></p><p>For any further verification regarding this employment, please contact the Company through the official contact details stated above.</p>
<div class="sign-off"><p>Yours faithfully,</p><table class="signature-table"><tr><td><?php if ($doc['signatory_name'] !== ''): ?><strong><?php echo rl_h($doc['signatory_name']); ?></strong><br><?php endif; ?><?php echo rl_h($doc['signatory_title']); ?></td><td><strong>Company Seal / Stamp</strong></td></tr></table><p class="signature-company">For <?php echo rl_h($doc['company_name']); ?></p></div>
</div></div><?php if (!$pdf): ?></div><?php endif; ?></body></html>
    <?php return (string) ob_get_clean();
}
