<?php
/** Shared lead capture, trust proof, sticky CTAs and conversion tracking for paid-search landing pages. */
$landingPageSlug = (string) ($landingPageSlug ?? 'landing-page');
$landingPageKeyword = (string) ($landingPageKeyword ?? 'gold buyer Sri Lanka');
$landingPageFormSuccess = '';
$landingPageFormError = '';
$landingPhone = (string) rl_setting('phone_primary', '0114 544 644');
$landingPhoneHref = preg_replace('/[^0-9+]/', '', $landingPhone);
$landingWhatsApp = preg_replace('/\D+/', '', (string) rl_setting('whatsapp_number', '94712714714'));
$landingWhatsAppUrl = 'https://wa.me/' . ($landingWhatsApp !== '' ? $landingWhatsApp : '94712714714') . '?text=' . rawurlencode('Hi Ran Lanka, I would like help with ' . $landingPageKeyword . '.');
$landingDirectionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode('Ran Lanka Gold Buyer Head Office Bambalapitiya');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['rl_landing_form'] ?? '') === '1') {
    try {
        rl_csrf_verify_or_fail();
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $weight = trim((string) ($_POST['gold_weight'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        if ($name === '' || $phone === '') {
            throw new RuntimeException('Please enter your name and phone number.');
        }
        $details = 'Landing page: ' . $landingPageSlug . "\nCity: " . $city . "\nApproximate gold weight: " . $weight . "\nMessage: " . $message;
        rl_save_contact_message([
            'full_name' => $name,
            'phone' => $phone,
            'email' => '',
            'subject' => 'Google Ads landing-page lead: ' . $landingPageKeyword,
            'message' => $details,
        ]);
        rl_track_event('form_submit', $landingPageSlug, 'landing_lead');
        $landingPageFormSuccess = 'Thank you. Our team will contact you shortly.';
    } catch (Throwable $landingException) {
        $landingPageFormError = $landingException->getMessage() ?: 'We could not send your request. Please call us directly.';
    }
}
?>
<link rel="stylesheet" href="assets/css/landing-conversion.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/landing-conversion.css'); ?>">
<script src="assets/js/landing-conversion.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/landing-conversion.js'); ?>" defer></script>
<script type="application/ld+json"><?php echo json_encode([
  '@context' => 'https://schema.org',
  '@type' => 'LocalBusiness',
  '@id' => rl_absolute_url($landingPageSlug) . '#localbusiness',
  'name' => 'Ran Lanka Gold Buyer',
  'url' => rl_absolute_url($landingPageSlug),
  'telephone' => $landingPhone,
  'priceRange' => 'LKR',
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Bambalapitiya', 'addressLocality' => 'Colombo', 'addressCountry' => 'LK'],
  'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
