<?php
require_once __DIR__ . '/app.php';

$seoService = $seoService ?? [];
$slug = (string) ($seoService['slug'] ?? 'sell-gold');
$title = (string) ($seoService['title'] ?? 'Sell Gold Sri Lanka | Ran Lanka');
$description = (string) ($seoService['description'] ?? 'Sell gold in Sri Lanka with Ran Lanka for transparent testing, valuation and payment support.');
$h1 = (string) ($seoService['h1'] ?? 'Sell Gold in Sri Lanka');
$badge = (string) ($seoService['badge'] ?? 'Gold service');
$intro = (string) ($seoService['intro'] ?? '');
$primary = (array) ($seoService['primary_keywords'] ?? []);
$items = (array) ($seoService['items'] ?? []);
$faqs = (array) ($seoService['faqs'] ?? []);
$documents = (array) ($seoService['documents'] ?? ['Valid NIC or passport', 'Gold item or jewellery', 'Any bill, certificate or receipt if available', 'Bank details if you prefer bank transfer']);
$acceptedItems = (array) ($seoService['accepted_items'] ?? ['Rings, chains, bangles and bracelets', 'Necklaces, pendants and earrings', 'Old, broken or damaged gold jewellery', 'Gold coins, bars and mixed-karat items']);
$paymentMethods = (array) ($seoService['payment_methods'] ?? ['Cash payment where available', 'Bank transfer after verification', 'Clear final amount before approval']);
$safetyNotes = (array) ($seoService['safety_notes'] ?? ['Bring identification for secure record keeping', 'Carry valuables safely when travelling', 'Ran Lanka does not purchase stolen or counterfeit gold', 'Final value depends on physical testing and branch confirmation']);
$image = (string) ($seoService['image'] ?? 'assets/images/banners/gold-services-valuation-source.png');
$serviceAreaLinkGroups = [];
if (function_exists('rl_service_area_groups')) {
    foreach (rl_service_area_groups() as $provinceLabel => $cityNames) {
        $serviceAreaLinkGroups[(string) $provinceLabel] = array_values(array_filter(array_map('strval', (array) $cityNames)));
    }
}
$currentScript = preg_replace('/[^a-z0-9-]/', '', $slug);
$settings = rl_site_settings();
$phone = (string) ($settings['phone_primary'] ?? '0114 544 644');
$phoneHref = preg_replace('/[^0-9+]/', '', $phone);
$whatsappNumber = preg_replace('/\D+/', '', (string) ($settings['whatsapp_number'] ?? '94712714714'));
$whatsappUrl = 'https://wa.me/' . ($whatsappNumber !== '' ? $whatsappNumber : '94712714714') . '?text=' . rawurlencode('Hi Ran Lanka, I would like to sell gold. Please guide me.');
$landingPageSlug = $slug;
$landingPageKeyword = $primary[0] ?? $h1;
$GLOBALS['rl_social_meta_override'] = [
    'title' => $title,
    'description' => $description,
    'url' => rl_absolute_url($slug),
    'image' => rl_default_og_image_url(),
    'type' => 'website',
];
$GLOBALS['rl_breadcrumb_schema_override'] = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rl_absolute_url('')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => rl_absolute_url('services')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $h1, 'item' => rl_absolute_url($slug)],
    ],
];
if ($faqs) {
    $GLOBALS['rl_faq_schema_override'] = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static function (array $faq): array {
            return [
                '@type' => 'Question',
                'name' => (string) ($faq['q'] ?? ''),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => (string) ($faq['a'] ?? ''),
                ],
            ];
        }, $faqs),
    ];
}
$GLOBALS['rl_extra_schema_overrides'] = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        '@id' => rl_absolute_url($slug) . '#service',
        'name' => $h1,
        'description' => $description,
        'serviceType' => 'Gold buying, gold testing, valuation and payment support',
        'provider' => ['@id' => 'https://ranlankagold.lk/#organization'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
        'url' => rl_absolute_url($slug),
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        '@id' => rl_absolute_url('bambalapitiya-branch') . '#business',
        'name' => 'Ran Lanka Gold Buyer Head Office',
        'url' => rl_absolute_url($slug),
        'telephone' => $phone,
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Bambalapitiya, Colombo', 'addressCountry' => 'LK'],
        'parentOrganization' => ['@id' => 'https://ranlankagold.lk/#organization'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/pwa-head.php'; ?>
  <title><?php echo rl_h($title); ?></title>
  <meta name="description" content="<?php echo rl_h($description); ?>">
  <meta name="keywords" content="<?php echo rl_h(implode(', ', $primary)); ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/seo-service.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/seo-service.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/responsive.css'); ?>">
  <?php include __DIR__ . '/landing-conversion.php'; ?>
</head>
<body class="seo-service-page" data-landing-page="<?php echo rl_h($landingPageSlug); ?>">
<?php include __DIR__ . '/navbar.php'; ?>
<main>
  <nav class="rl-breadcrumb container" aria-label="Breadcrumb"><a href="index">Home</a><span>/</span><a href="services">Services</a><span>/</span><span><?php echo rl_h($h1); ?></span></nav>
  <section class="seo-service-hero" style="background:#ffffff !important;background-image:none !important;color:#000000 !important;border:2px solid #760039 !important;"><div class="hero-bg-icons seo-service-bg-icons" aria-hidden="true"><i class="bi bi-coin icon-coin-1"></i><i class="bi bi-cash-coin icon-coin-2"></i><i class="bi bi-gem icon-coin-3"></i><i class="bi bi-credit-card-2-front icon-coin-4"></i><i class="bi bi-circle icon-coin-5"></i></div>
    <div class="container seo-service-hero-grid">
      <div>
        <span class="seo-service-badge"><?php echo rl_h($badge); ?></span>
        <h1 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;text-shadow:none !important;"><?php echo rl_h($h1); ?></h1>
        <p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;text-shadow:none !important;"><?php echo rl_h($intro); ?></p>
        <div class="seo-service-actions">
          <a href="tel:<?php echo rl_h($phoneHref); ?>" data-track-event="call_click" class="btn btn-brand">Call Now</a>
          <a href="<?php echo rl_h($whatsappUrl); ?>" data-track-event="whatsapp_click" target="_blank" rel="noopener" class="btn seo-outline-btn">WhatsApp Now</a>
          <a href="gold-price-today" class="btn seo-outline-btn">Get Gold Rate</a>
          <a href="branches" class="btn seo-outline-btn">Find Nearest Branch</a>
        </div>
        <ul class="rl-landing-trust" aria-label="Ran Lanka trust signals"><li>Free Gold Testing</li><li>Instant Cash Support</li><li>Transparent Weighing</li><li>Registered &amp; Licensed</li><li>Customer Reviews</li></ul>
      </div>
      <div class="seo-service-media">
        <img src="<?php echo rl_h($image); ?>" alt="<?php echo rl_h($h1 . ' - sell gold, buy gold and XRF testing guidance'); ?>" title="<?php echo rl_h($h1); ?>" width="1536" height="1024" loading="eager" decoding="async">
      </div>
    </div>
  </section>

  <section class="rl-lead-section" id="lead-form" aria-labelledby="landingLeadTitle"><div class="container rl-lead-grid"><div><span class="section-kicker">Get a quick response</span><h2 id="landingLeadTitle">Ask about <?php echo rl_h($landingPageKeyword); ?></h2><p>Share a few details and Ran Lanka will guide you on the nearest branch, current gold rate, free testing and the next step.</p><div class="rl-landing-trust-card"><h3>Why customers choose Ran Lanka</h3><ul><li>Free XRF gold testing and clear weighing</li><li>Registered company and NGJA licensed service</li><li>Branch directions and payment guidance</li><li>Read our <a href="reviews" style="color:#f3d46f">customer reviews</a></li></ul></div></div><form method="post" action="#lead-form" class="rl-lead-form" data-lead-form><input type="hidden" name="rl_landing_form" value="1"><?php echo rl_csrf_field(); ?><?php if ($landingPageFormSuccess !== ''): ?><div class="rl-lead-status"><?php echo rl_h($landingPageFormSuccess); ?></div><?php endif; ?><?php if ($landingPageFormError !== ''): ?><div class="rl-lead-status rl-lead-error"><?php echo rl_h($landingPageFormError); ?></div><?php endif; ?><div class="form-grid"><label>Name<input type="text" name="name" required autocomplete="name"></label><label>Phone<input type="tel" name="phone" required autocomplete="tel"></label><label>City<input type="text" name="city" autocomplete="address-level2"></label><label>Gold Weight<input type="text" name="gold_weight" placeholder="Approx. grams"></label><label class="full">Message<textarea name="message" rows="3" placeholder="Tell us what you would like to sell or ask"></textarea></label></div><button type="submit" class="btn btn-brand">Request a Call Back</button></form></div></section>

  <section class="seo-service-link-strip" aria-label="Gold service links" style="background:#ffffff !important;border-top:1px solid #ead8bf !important;border-bottom:1px solid #ead8bf !important;">
    <div class="container">
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="sell-gold">Sell Gold</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="buy-gold">Buy Gold</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="cash-for-gold">Cash for Gold</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="sell-old-gold">Sell Old Gold</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="sell-broken-gold">Sell Broken Gold</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="sell-gold-jewellery">Sell Gold Jewellery</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="sell-gold-coins">Sell Gold Coins</a>
      <a style="background:#D4AF37 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:1px solid #5A0336 !important;" href="sell-gold-bars">Sell Gold Bars</a>
    </div>
  </section>

  <section class="seo-service-section">
    <div class="container">
      <div class="section-title text-center">
        <span class="section-kicker">Gold sell and buy guidance</span>
        <h2><?php echo rl_h((string) ($seoService['section_title'] ?? 'Transparent gold service with Ran Lanka')); ?></h2>
        <p><?php echo rl_h((string) ($seoService['section_intro'] ?? 'Use this guide before visiting a branch for testing, weighing, rate confirmation and payment support.')); ?></p>
      </div>
      <div class="seo-service-grid">
        <?php foreach ($items as $item): ?>
          <article class="seo-service-card">
            <i class="bi <?php echo rl_h((string) ($item['icon'] ?? 'bi-check-circle')); ?>" aria-hidden="true"></i>
            <h3><?php echo rl_h((string) ($item['title'] ?? 'Gold service')); ?></h3>
            <p><?php echo rl_h((string) ($item['text'] ?? '')); ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="seo-service-section seo-service-soft">
    <div class="container seo-service-two-col">
      <div>
        <span class="section-kicker">How value is confirmed</span>
        <h2>Testing, weighing and gold rate confirmation</h2>
        <p>Ran Lanka explains purity, payable weight and the applicable buying or selling rate before the customer makes a decision. Online text is guidance only; the final quotation or selling price is confirmed by the branch after checking the item or stock availability.</p>
        <ul class="seo-check-list">
          <li><i class="bi bi-check2-circle"></i> XRF surface testing and professional item review</li>
          <li><i class="bi bi-check2-circle"></i> Digital weighing and payable weight explanation</li>
          <li><i class="bi bi-check2-circle"></i> Current 22K, 24K and 916 gold rate guidance</li>
          <li><i class="bi bi-check2-circle"></i> Clear branch direction, WhatsApp and call support</li>
        </ul>
      </div>
      <aside class="seo-service-cta-card">
        <h3>Need help today?</h3>
        <p>Call Ran Lanka before travelling. Our team can guide you on the closest branch, current rate guidance, required documents and service availability.</p>
        <a href="contact" class="btn btn-brand">Contact Ran Lanka</a>
      </aside>
    </div>
  </section>



  <section class="seo-service-section seo-trust-section" aria-labelledby="seoTrustTitle">
    <div class="container">
      <div class="section-title text-center">
        <span class="section-kicker">Trust and verification</span>
        <h2 id="seoTrustTitle">Registered, licensed and trusted gold service</h2>
        <p>Ran Lanka gives customers clear company information, professional testing guidance and branch support before they sell gold, buy gold or request cash-for-gold service.</p>
      </div>
      <div class="seo-trust-grid">
        <article class="seo-trust-card">
          <i class="bi bi-building" aria-hidden="true"></i>
          <h3>Company Registration</h3>
          <p>Ran Lanka Gem &amp; Jewellery (Pvt) Ltd is a registered private limited company in Sri Lanka.</p>
          <strong>PV00232215</strong>
        </article>
        <article class="seo-trust-card">
          <i class="bi bi-award" aria-hidden="true"></i>
          <h3>NGJA Licensed</h3>
          <p>Licensed by the National Gem &amp; Jewellery Authority of Sri Lanka for gold buying and selling.</p>
          <strong>NGJA NO CB9957</strong>
        </article>
        <article class="seo-trust-card">
          <i class="bi bi-shield-check" aria-hidden="true"></i>
          <h3>40+ Years Trust</h3>
          <p>Over four decades of experience in gold buying, valuation guidance and customer support.</p>
          <strong>Established 1986</strong>
        </article>
        <article class="seo-trust-card">
          <i class="bi bi-patch-check" aria-hidden="true"></i>
          <h3>XRF Testing</h3>
          <p>Professional item review, XRF surface testing and digital weighing help explain purity and value.</p>
          <strong>Transparent Valuation</strong>
        </article>
        <article class="seo-trust-card">
          <i class="bi bi-cash-stack" aria-hidden="true"></i>
          <h3>Payment Support</h3>
          <p>Final value, payable weight and payment options are explained before the customer decides.</p>
          <strong>Prompt Guidance</strong>
        </article>
        <article class="seo-trust-card">
          <i class="bi bi-star-fill" aria-hidden="true"></i>
          <h3>Customer Confidence</h3>
          <p>Customers can call, WhatsApp or visit a branch for clear gold rate guidance and service support.</p>
          <strong>Trusted Service</strong>
        </article>
      </div>
    </div>
  </section>

  <section class="seo-service-section seo-service-deep-section">
    <div class="container">
      <div class="section-title text-center">
        <span class="section-kicker">Before you visit</span>
        <h2>Documents, accepted items and payment guidance</h2>
        <p>Prepare these details before visiting a Ran Lanka branch for faster gold testing, selling, buying or cash-for-gold support.</p>
      </div>
      <div class="seo-deep-grid">
        <article class="seo-deep-card">
          <i class="bi bi-person-vcard" aria-hidden="true"></i>
          <h3>Documents to bring</h3>
          <ul><?php foreach ($documents as $document): ?><li><?php echo rl_h((string) $document); ?></li><?php endforeach; ?></ul>
        </article>
        <article class="seo-deep-card">
          <i class="bi bi-gem" aria-hidden="true"></i>
          <h3>Gold items we can guide on</h3>
          <ul><?php foreach ($acceptedItems as $acceptedItem): ?><li><?php echo rl_h((string) $acceptedItem); ?></li><?php endforeach; ?></ul>
        </article>
        <article class="seo-deep-card">
          <i class="bi bi-bank" aria-hidden="true"></i>
          <h3>Payment and rate support</h3>
          <ul><?php foreach ($paymentMethods as $paymentMethod): ?><li><?php echo rl_h((string) $paymentMethod); ?></li><?php endforeach; ?></ul>
        </article>
        <article class="seo-deep-card">
          <i class="bi bi-shield-lock" aria-hidden="true"></i>
          <h3>Safety and legal notes</h3>
          <ul><?php foreach ($safetyNotes as $safetyNote): ?><li><?php echo rl_h((string) $safetyNote); ?></li><?php endforeach; ?></ul>
        </article>
      </div>
    </div>
  </section>

  <section class="seo-service-section seo-service-soft">
    <div class="container seo-process-wrap">
      <div class="section-title text-center">
        <span class="section-kicker">Step by step</span>
        <h2>How Ran Lanka handles gold sell and buy requests</h2>
      </div>
      <div class="seo-process-grid">
        <article><span>01</span><h3>Contact or visit</h3><p>Call, WhatsApp or visit a branch. Share your city, item type and approximate weight if you know it.</p></article>
        <article><span>02</span><h3>Test and weigh</h3><p>The team checks the item, purity, payable weight and any stones or non-gold parts that can affect value.</p></article>
        <article><span>03</span><h3>Confirm rate</h3><p>Current buying or selling rate guidance is explained clearly before the final decision.</p></article>
        <article><span>04</span><h3>Complete safely</h3><p>After verification and customer approval, payment, invoice or branch guidance is completed professionally.</p></article>
      </div>
    </div>
  </section>

  <section class="seo-service-section">
    <div class="container">
      <div class="section-title text-center">
        <span class="section-kicker">Popular searches</span>
        <h2>Gold sell and buy searches we support</h2>
      </div>
      <div class="seo-keyword-cloud">
        <?php foreach ($primary as $keyword): ?><span><?php echo rl_h($keyword); ?></span><?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php if ($serviceAreaLinkGroups): ?>
  <section class="seo-service-section">
    <div class="container">
      <div class="section-title text-center">
        <span class="section-kicker">City service pages</span>
        <h2>Sell gold and buy gold support by city</h2>
        <p>Choose any city page for gold buyer, sell gold, buy gold, cash for gold, old gold, broken gold, jewellery valuation, current-rate guidance and the recommended Ran Lanka branch options for that area.</p>
      </div>
      <div class="seo-city-group-list">
        <?php foreach ($serviceAreaLinkGroups as $provinceLabel => $cityNames): ?>
          <details class="seo-city-group" <?php echo $provinceLabel === 'Western Province' ? 'open' : ''; ?>>
            <summary><?php echo rl_h($provinceLabel); ?> <span><?php echo rl_h((string) count($cityNames)); ?> areas</span></summary>
            <div class="seo-city-link-grid">
              <?php foreach ($cityNames as $cityName): ?>
                <a href="<?php echo rl_h(rl_service_area_url($cityName)); ?>">
                  <span><?php echo rl_h('Sell Gold ' . $cityName); ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="seo-service-section seo-guide-link-section" aria-labelledby="seoGoldGuidesTitle">
    <div class="container">
      <div class="section-title text-center">
        <span class="section-kicker">Gold guides</span>
        <h2 id="seoGoldGuidesTitle">Helpful articles before you sell or buy gold</h2>
        <p>Read practical Ran Lanka guides about selling gold safely, city branch guidance, cash-for-gold documents and old or broken gold valuation.</p>
      </div>
      <div class="seo-guide-link-grid">
        <a href="blog-post?slug=how-to-sell-gold-in-sri-lanka-safely"><strong>How to Sell Gold Safely</strong><span>Testing, ID and payment guidance</span></a>
        <a href="blog-post?slug=sell-gold-in-galle-testing-rate-branch-guidance"><strong>Sell Gold in Galle</strong><span>City testing and branch guidance</span></a>
        <a href="blog-post?slug=gold-buyer-colombo-how-to-choose-trusted-buyer"><strong>Gold Buyer Colombo</strong><span>How to choose a trusted buyer</span></a>
        <a href="blog-post?slug=cash-for-gold-negombo-what-to-bring-before-visiting"><strong>Cash for Gold Negombo</strong><span>Documents and visit checklist</span></a>
        <a href="blog-post?slug=sell-old-gold-vs-broken-gold-how-value-is-calculated"><strong>Old Gold vs Broken Gold</strong><span>How value is calculated</span></a>
        <a href="blog-post?slug=sell-gold-kandy-gold-testing-valuation-guide"><strong>Sell Gold Kandy</strong><span>Testing and valuation guide</span></a>
      </div>
    </div>
  </section>

  <section class="seo-service-section seo-service-soft">
    <div class="container">
      <div class="section-title text-center"><span class="section-kicker">FAQ</span><h2>Common questions</h2></div>
      <div class="seo-faq-grid">
        <?php foreach ($faqs as $index => $faq): ?>
          <details <?php echo $index === 0 ? 'open' : ''; ?>>
            <summary><?php echo rl_h((string) ($faq['q'] ?? 'Question')); ?></summary>
            <p><?php echo rl_h((string) ($faq['a'] ?? '')); ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
<nav class="rl-mobile-cta" aria-label="Quick contact"><a href="tel:<?php echo rl_h($phoneHref); ?>" data-track-event="call_click"><i class="bi bi-telephone-fill"></i>Call</a><a href="<?php echo rl_h($whatsappUrl); ?>" data-track-event="whatsapp_click" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i>WhatsApp</a><a href="<?php echo rl_h('branches'); ?>" data-track-event="directions_click"><i class="bi bi-geo-alt-fill"></i>Directions</a></nav>
<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>






