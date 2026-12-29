<?php
$contactWhatsApp = preg_replace('/\D+/', '', (string) rl_setting('whatsapp_number', '94712714714'));
if ($contactWhatsApp === '') {
    $contactWhatsApp = '94712714714';
}
if (strpos($contactWhatsApp, '0') === 0) {
    $contactWhatsApp = '94' . substr($contactWhatsApp, 1);
}
$contactArea = (string) ($branchArea ?? $locationName ?? '');
$contactCall = preg_replace('/[^0-9+]/', '', (string) ($phoneLink ?? $headOfficePhone ?? '0114 544 644'));
$contactWhatsAppUrl = 'https://wa.me/' . $contactWhatsApp . '?text=' . rawurlencode('Hi Ran Lanka, I would like to sell gold near ' . $contactArea . '. Please help me.');
?>
<div class="location-contact-actions" aria-label="Contact Ran Lanka">
  <a class="location-contact-button location-contact-whatsapp" data-track-event="whatsapp_click" href="<?php echo rl_h($contactWhatsAppUrl); ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i><span>WhatsApp Now</span></a>
  <a class="location-contact-button" data-track-event="call_click" href="tel:<?php echo rl_h($contactCall); ?>"><i class="bi bi-telephone" aria-hidden="true"></i><span>Call Now</span></a>
</div>
