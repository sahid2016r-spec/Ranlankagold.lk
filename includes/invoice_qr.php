<?php
require_once __DIR__ . '/qr/QRCode.php';

function rl_invoice_qr_details(array $invoice, array $settings): array
{
    $token = trim((string) ($invoice['public_token'] ?? ''));
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $token = rl_invoice_public_token((int) ($invoice['id'] ?? 0));
    }
    $base = rtrim((string) ($settings['canonical_url'] ?? 'https://ranlankagold.lk'), '/');
    if (!preg_match('~^https?://~i', $base)) $base = 'https://ranlankagold.lk';
    $url = $base . '/admin/invoices.php?public_token=' . rawurlencode($token) . '&public_pdf=1';
    $svg = \splitbrain\phpQRCode\QRCode::svg($url, ['s' => 'qrm']);
    // Add the four-module white quiet zone required for reliable scanning.
    if (!preg_match('/viewBox="0 0 (\d+) (\d+)"/', $svg, $size)) {
        throw new RuntimeException('Invoice QR code could not be generated.');
    }
    $scale = 5;
    $width = ((int) $size[1] + 8) * $scale;
    $height = ((int) $size[2] + 8) * $scale;
    $pixels = array_fill(0, $height, str_repeat("\xff", $width));
    preg_match_all('/<rect x="(\d+)" y="(\d+)" width="1" height="1"\s*\/>/', $svg, $modules, PREG_SET_ORDER);
    foreach ($modules as $module) {
        $x = ((int) $module[1] + 4) * $scale;
        $y = ((int) $module[2] + 4) * $scale;
        for ($dy = 0; $dy < $scale; $dy++) $pixels[$y + $dy] = substr_replace($pixels[$y + $dy], str_repeat("\0", $scale), $x, $scale);
    }
    $chunk = static function (string $type, string $data): string {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    };
    $png = "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
        . $chunk('IDAT', gzcompress("\0" . implode("\0", $pixels))) . $chunk('IEND', '');
    return ['url' => $url, 'image' => 'data:image/png;base64,' . base64_encode($png)];
}
