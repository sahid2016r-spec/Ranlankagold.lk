<?php
require_once __DIR__ . '/includes/app.php';

$siteSettings = rl_site_settings();
$meta = rl_page_meta(
  'index',
  'Gold Buyer Sri Lanka | Sell Gold for Cash – Ran Lanka',
  'Sell gold in Sri Lanka with Ran Lanka Gem & Jewellery. Get competitive gold rates, free gold testing, transparent valuation and instant payment.'
);
$metaTitle = trim((string) ($meta['title'] ?? ''));
$metaDescription = trim((string) ($meta['description'] ?? ''));
$weakHomeTitles = [
  'Ran Lanka |  Gold Buyer Near Me',
  'Ran Lanka | Gold Buyer Near Me',
  'Gold Buy Colombo | Sell Gold for Best Rates | Ran Lanka',
  'Gold Buyer in Colombo & Sri Lanka | Ran Lanka',
  'Sell your old gold - Best buying rate | Ran Lanka',
];
if ($metaTitle === '' || in_array($metaTitle, $weakHomeTitles, true) || stripos($metaTitle, 'gold buyer sri lanka') === false) {
  $metaTitle = 'Gold Buyer Sri Lanka | Sell Gold for Cash – Ran Lanka';
}
if ($metaDescription === '' || stripos($metaDescription, 'sell gold in sri lanka') === false) {
  $metaDescription = 'Sell gold in Sri Lanka with Ran Lanka Gem & Jewellery. Get competitive gold rates, free gold testing, transparent valuation and instant payment.';
}
$metaKeywords = implode(', ', [
  'gold buyer',
  'gold rate today sri lanka',
  'live gold rate today',
  'today gold price sri lanka',
  '24k gold rate today',
  '22k gold rate today',
  '916 gold rate today',
  'gold buyers',
  'gold buyer near me',
  'gold buyers near me',
  'gold buyer colombo',
  'gold buyers colombo',
  'gold buyer in colombo',
  'gold buyers in colombo',
  'gold buyers in sri lanka',
  'gold buyer in sri lanka',
  'gold buyer sri lanka',
  'sell gold',
  'sell gold near me',
  'sell gold in colombo',
  'colombo gold buyers',
  'selling gold',
  'gold selling today',
  'gold selling near me',
  'cash gold near me',
  'cash for gold',
  'old gold buyer',
  'broken gold buyer',
  'gold jewellery buyer',
  'xrf gold testing',
  'gold valuation',
  'sell gold best place',
  'gold buyer near me',
  'gold buyers colombo',
  'gold buying network',
]);
$homeContent = rl_page_contents('home');
$homeHeroTitle = 'Trusted Gold Buyer in Sri Lanka – Sell Gold with Confidence';
rl_track_event('page_view', 'index');
$homeReviews = rl_reviews(3, true);
$homeReviews = array_values(array_filter($homeReviews, static function (array $review): bool {
  return !preg_match('/^Customer\s*\d*$/i', trim((string) ($review['reviewer_name'] ?? '')));
}));
$goldRates = rl_gold_rates();
$defaultRates = [
  24 => ['buying_rate' => 372000, 'selling_rate' => 392000],
  22 => ['buying_rate' => 340752, 'selling_rate' => 359072],
  21 => ['buying_rate' => 325500, 'selling_rate' => 343000],
  18 => ['buying_rate' => 279000, 'selling_rate' => 294000],
];
$rate24 = (!empty($goldRates[24]['buying_rate']) ? $goldRates[24] : $defaultRates[24]);
$rate22 = (!empty($goldRates[22]['buying_rate']) ? $goldRates[22] : $defaultRates[22]);
$rate21 = (!empty($goldRates[21]['buying_rate']) ? $goldRates[21] : $defaultRates[21]);
$rate18 = (!empty($goldRates[18]['buying_rate']) ? $goldRates[18] : $defaultRates[18]);
$latestRateUpdate = function_exists('rl_latest_gold_rate_updated_at') ? rl_latest_gold_rate_updated_at() : null;
$goldRateUpdatedLabel = $latestRateUpdate ? date('F j, Y g:i A', strtotime($latestRateUpdate)) : date('F j, Y g:i A');
if (!function_exists('rl_fmt_rate')) { function rl_fmt_rate($n) { return number_format($n, 0); } }
$homeRate24PerGram = (float) ($rate24['buying_rate'] ?? 0) / 8;
$homeRate22PerGram = (float) ($rate22['buying_rate'] ?? 0) / 8;
$homePhysicalBranchCount = count(array_filter(
  function_exists('rl_branch_directory') ? rl_branch_directory() : [],
  static function (array $branch): bool {
    return !empty($branch['active']) && trim((string) ($branch['google_business_profile_url'] ?? '')) !== '';
  }
));
$homeCityPageCount = function_exists('rl_service_area_lookup') ? count(rl_service_area_lookup()) : 231;
$homeBranchLinks = [
  ['label' => 'Bambalapitiya', 'url' => 'bambalapitiya-branch'],
  ['label' => 'Nugegoda', 'url' => 'nugegoda-branch'],
  ['label' => 'Kollupitiya', 'url' => 'kollupitiya-branch'],
  ['label' => 'Sea Street', 'url' => 'sea-street-branch'],
  ['label' => 'Wellawatte', 'url' => 'wellawatte-branch'],
  ['label' => 'Dehiwala', 'url' => 'dehiwala-branch'],
  ['label' => 'Mount Lavinia', 'url' => 'mount-lavinia-branch'],
  ['label' => 'Kohuwala', 'url' => 'kohuwala-branch'],
  ['label' => 'Nawala', 'url' => 'nawala-branch'],
  ['label' => 'Rajagiriya', 'url' => 'rajagiriya-branch'],
  ['label' => 'Bauddhaloka Mawatha', 'url' => 'bauddhaloka-mawatha-branch'],
  ['label' => 'Kalubowila', 'url' => 'kalubowila-branch'],
  ['label' => 'Bandaragama', 'url' => 'bandaragama-branch'],
  ['label' => 'Initium Road Dehiwala', 'url' => 'initium-road-branch'],
  ['label' => 'Alwis Place Dehiwala', 'url' => 'alwis-place-branch'],
  ['label' => 'Pepiliyana', 'url' => 'pepiliyana-branch'],
  ['label' => 'Majestic City', 'url' => 'majestic-city-branch'],
];
$homeHeadOfficeLink = $homeBranchLinks[0];
$homeMainBranchLinks = array_slice($homeBranchLinks, 1);
$homeHeadOffice = function_exists('rl_branch_directory')
  ? (rl_branch_directory()['bambalapitiya-branch'] ?? [])
  : [];
$homeHeadOfficeReviewUrl = trim((string) ($homeHeadOffice['google_business_profile_url'] ?? ''));
$GLOBALS['rl_social_meta_override'] = [
  'title' => $metaTitle,
  'description' => $metaDescription,
  'url' => rl_absolute_url(''),
  'image' => rl_default_og_image_url(),
  'type' => 'website',
];
$GLOBALS['rl_breadcrumb_schema_override'] = [
  '@context' => 'https://schema.org',
  '@type' => 'BreadcrumbList',
  'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rl_absolute_url('')],
  ],
];
$homeFaqs = [
  ['q' => 'Who is a trusted gold buyer in Sri Lanka?', 'a' => 'Ran Lanka Gem & Jewellery is a registered and NGJA-licensed gold buying business with verified branches, free testing guidance and customer support across Sri Lanka.'],
  ['q' => 'How can I check the gold price today in Sri Lanka?', 'a' => 'Open the Gold Price Today page for current 18K, 21K, 22K and 24K reference rates, then confirm the final branch buying rate after testing and weighing.'],
  ['q' => 'Where can I sell gold near me?', 'a' => 'Use the Ran Lanka branches page to search by city, compare branch details, call, WhatsApp or open Google Directions to a suitable verified location.'],
  ['q' => 'Can I sell old or broken gold jewellery?', 'a' => 'Yes. Eligible old, inherited, broken and mixed-karat jewellery can be inspected, tested and weighed before a no-obligation quotation is explained.'],
];
$GLOBALS['rl_faq_schema_override'] = [
  '@context' => 'https://schema.org',
  '@type' => 'FAQPage',
  'mainEntity' => array_map(static function (array $faq): array {
    return ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]];
  }, $homeFaqs),
];
$GLOBALS['rl_extra_schema_overrides'] = [
  [
    '@context' => 'https://schema.org',
    '@type' => 'LocalBusiness',
    '@id' => rl_absolute_url('bambalapitiya-branch') . '#business',
    'name' => 'Ran Lanka Gold Buyer Head Office',
    'url' => rl_absolute_url(''),
    'telephone' => (string) ($siteSettings['phone_primary'] ?? '0114 544 644'),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => '123 Bauddhaloka Mawatha', 'addressLocality' => 'Colombo 04', 'addressCountry' => 'LK'],
    'parentOrganization' => ['@id' => 'https://ranlankagold.lk/#organization'],
    'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
  ],
  [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    '@id' => rl_absolute_url('') . '#gold-buying-service',
    'name' => 'Gold buying and valuation service in Sri Lanka',
    'serviceType' => 'Gold buying, free testing, valuation and cash for gold',
    'provider' => ['@id' => 'https://ranlankagold.lk/#organization'],
    'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
    'url' => rl_absolute_url(''),
  ],
];
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($metaTitle); ?></title>
  <style id="home-bottom-seo-order-fix">
    body:has(.hero-section) main .home-reviews-section { order: 998 !important; }
    body:has(.hero-section) main .home-faq-section { order: 999 !important; }
    body:has(.hero-section) main .home-priority-seo-section { order: 1000 !important; }
    body:has(.hero-section) main .home-faq-section,
    body:has(.hero-section) main .home-priority-seo-section { width:100%; padding:56px 0 !important; background:#fffdf7 !important; }
    body:has(.hero-section) main .home-faq-section .container,
    body:has(.hero-section) main .home-priority-seo-section .container { max-width:1100px; margin:0 auto; padding:0 22px; }
    body:has(.hero-section) main .home-faq-section .section-title,
    body:has(.hero-section) main .home-priority-seo-section .section-title { margin-bottom:26px; }
    body:has(.hero-section) main .home-faq-section .section-kicker,
    body:has(.hero-section) main .home-priority-seo-section .section-kicker { display:inline-block; padding:6px 14px; border:1px solid #5a0336; border-radius:999px; background:#d4af37; color:#5a0336 !important; font-size:.72rem; font-weight:800; letter-spacing:.04em; }
    body:has(.hero-section) main .home-faq-section h2,
    body:has(.hero-section) main .home-priority-seo-section h2 { color:#5a0336 !important; margin:10px 0; }
    body:has(.hero-section) main .home-faq-section .home-faq-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; max-width:1000px; margin:0 auto; }
    body:has(.hero-section) main .home-faq-section .home-faq-grid details { overflow:hidden; padding:0 !important; border:1px solid #d4af37 !important; border-radius:14px !important; background:#fff !important; box-shadow:0 7px 18px rgba(90,3,54,.08); }
    body:has(.hero-section) main .home-faq-section .home-faq-grid summary { display:flex; align-items:center; min-height:52px; padding:14px 18px !important; background:linear-gradient(135deg,#fffdf5,#fff7d8) !important; color:#5a0336 !important; font-size:.95rem; font-weight:700; line-height:1.35; cursor:pointer; list-style:none; }
    body:has(.hero-section) main .home-faq-section .home-faq-grid summary::-webkit-details-marker { display:none; }
    body:has(.hero-section) main .home-faq-section .home-faq-grid summary::after { content:'+'; margin-left:auto; color:#5a0336; font-size:1.25rem; font-weight:700; }
    body:has(.hero-section) main .home-faq-section .home-faq-grid details[open] summary::after { content:'−'; }
    body:has(.hero-section) main .home-faq-section .home-faq-grid details p { margin:0 !important; padding:14px 18px 17px !important; background:#fff !important; color:#3f3440 !important; font-size:.9rem; line-height:1.6; }
    body:has(.hero-section) main .home-priority-seo-section { border-top:1px solid #ead8bf; }
    body:has(.hero-section) main .home-priority-seo-section .home-seo-link-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; max-width:1000px; margin:0 auto; }
    body:has(.hero-section) main .home-priority-seo-section .home-seo-link-grid a { display:flex; align-items:center; gap:12px; min-height:54px; padding:14px 16px !important; border:1px solid #d4af37 !important; border-radius:14px !important; background:#fff !important; color:#5a0336 !important; text-decoration:none; font-weight:700; box-shadow:0 7px 18px rgba(90,3,54,.07); }
    body:has(.hero-section) main .home-priority-seo-section .home-seo-link-grid a i { flex:0 0 32px; display:grid; place-items:center; width:32px; height:32px; border-radius:9px; background:#5a0336 !important; color:#d4af37 !important; }
    body:has(.hero-section) main .home-priority-actions { display:flex; flex-wrap:wrap; justify-content:center; gap:10px; margin-top:22px; }
    body:has(.hero-section) main .home-priority-actions a,
    body:has(.hero-section) main .home-priority-actions a.btn,
    body:has(.hero-section) main .home-priority-actions a.btn-outline-brand { display:inline-flex !important; align-items:center; justify-content:center; min-height:44px; padding:10px 18px !important; border:2px solid #5a0336 !important; border-radius:999px !important; background:#d4af37 !important; color:#5a0336 !important; -webkit-text-fill-color:#5a0336 !important; text-decoration:none; font-weight:800; box-shadow:0 4px 0 rgba(90,3,54,.25); opacity:1 !important; visibility:visible !important; }
    body:has(.hero-section) main .home-priority-actions a:hover,
    body:has(.hero-section) main .home-priority-actions a:focus-visible { background:#e1bd45 !important; color:#5a0336 !important; -webkit-text-fill-color:#5a0336 !important; border-color:#5a0336 !important; }
    @media (max-width:767px) {
      body:has(.hero-section) main .home-faq-section,
      body:has(.hero-section) main .home-priority-seo-section { padding:38px 0 !important; }
      body:has(.hero-section) main .home-faq-section .container,
      body:has(.hero-section) main .home-priority-seo-section .container { padding:0 14px; }
      body:has(.hero-section) main .home-faq-section .home-faq-grid,
      body:has(.hero-section) main .home-priority-seo-section .home-seo-link-grid { grid-template-columns:1fr; gap:10px; }
      body:has(.hero-section) main .home-faq-section .home-faq-grid summary { font-size:.88rem; }
      body:has(.hero-section) main .home-priority-actions a { flex:1 1 calc(50% - 10px); min-width:140px; }
    }
  </style>
  <!-- Fetch the actual LCP image before non-critical page assets. -->
  <link rel="preload" as="font" href="assets/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" type="font/woff2" crossorigin>
  <link rel="dns-prefetch" href="https://www.google-analytics.com">
  
  <!-- Layout CSS is render-blocking intentionally: applying mobile rules or icon
       metrics after first paint causes measurable layout shift. -->
  <link rel="stylesheet" href="assets/css/bootstrap.min.css?v=<?php echo filemtime(__DIR__ . '/assets/css/bootstrap.min.css'); ?>">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/index.css?v=<?php echo filemtime(__DIR__ . '/assets/css/index.css'); ?>">
  <?php if (!empty($GLOBALS['rl_home_v2_preview'])): ?>
  <link rel="stylesheet" href="assets/css/index-v2.css?v=<?php echo filemtime(__DIR__ . '/assets/css/index-v2.css'); ?>">
  <noscript><link rel="stylesheet" href="assets/css/index-v2.css?v=<?php echo filemtime(__DIR__ . '/assets/css/index-v2.css'); ?>"></noscript>
  <?php endif; ?>
  
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css?v=<?php echo filemtime(__DIR__ . '/assets/bootstrap-icons/bootstrap-icons.min.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">

  <!-- Gallery styling is below the fold and remains non-critical. -->
  <link rel="stylesheet" href="assets/css/cert-gallery.css?v=<?php echo filemtime(__DIR__ . '/assets/css/cert-gallery.css'); ?>" media="print" onload="this.media='all'">
  
  <!-- Fallback for browsers without JS -->
  <noscript>
    <link rel="stylesheet" href="assets/css/cert-gallery.css?v=<?php echo filemtime(__DIR__ . '/assets/css/cert-gallery.css'); ?>">
  </noscript><style id="mobile-hero-heading-fix">@media (max-width:767px){html body .hero-section .hero-content.hero-split-content{width:100%!important;min-width:0!important;padding-left:12px!important;padding-right:12px!important}html body .hero-section .hero-main-copy{width:100%!important;min-width:0!important;max-width:100%!important}html body .hero-section .hero-content h1{width:100%!important;max-width:100%!important;min-width:0!important;font-size:clamp(22px,7vw,28px)!important;line-height:1.08!important;letter-spacing:-.025em!important;white-space:normal!important;overflow-wrap:break-word!important;word-break:normal!important;}}</style><style id="hero-first-paint-fix">html body .hero-section .hero-box,html body .hero-section .hero-content,html body .hero-section .hero-main-copy,html body .hero-section .hero-content>*{opacity:1!important;visibility:visible!important;transform:none!important;animation:none!important;}</style><style id="navbar-first-paint-fix">html body .custom-navbar{display:block!important;min-height:66px!important;background:#5a0336!important;visibility:visible!important;opacity:1!important}html body .custom-navbar .navbar-wrapper{display:flex!important;align-items:center!important;min-height:66px!important;width:100%!important}html body .custom-navbar .navbar-brand,html body .custom-navbar .nav-toggle{visibility:visible!important;opacity:1!important}@media(max-width:991px){html body .custom-navbar .navbar-brand{display:inline-flex!important}html body .custom-navbar .nav-toggle{display:inline-flex!important;margin-left:auto!important}html body .custom-navbar .navbar-nav{display:flex!important}}</style></head>
<body class="<?php echo !empty($GLOBALS['rl_home_v2_preview']) ? 'v2-body v2-full-home' : ''; ?>">
  <?php include 'includes/navbar.php'; ?>
  
  <main id="main-content">

    <!-- Circle Links (Mobile/Tablet: before banner) -->
    <section class="subpages-section subpages-mobile-only">
      <div class="container">
        <div class="subpages-wrap">
          <a href="about" class="circle-link">
            <i class="bi bi-building"></i>
            <span>About</span>
          </a>
          <a href="services" class="circle-link">
            <i class="bi bi-briefcase"></i>
            <span>Services</span>
          </a>
          <a href="gold-price-today" class="circle-link">
            <i class="bi bi-cash-coin"></i>
            <span>Gold Price</span>
          </a>
          <a href="branches" class="circle-link">
            <i class="bi bi-geo-alt"></i>
            <span>Branches</span>
          </a>
          <a href="branches#service-areas" class="circle-link">
            <i class="bi bi-pin-map"></i>
            <span>Near Branch</span>
          </a>
          <a href="team" class="circle-link">
            <i class="bi bi-people"></i>
            <span>Team</span>
          </a>
          <a href="reviews" class="circle-link">
            <i class="bi bi-star"></i>
            <span>Reviews</span>
          </a>
          <a href="contact" class="circle-link">
            <i class="bi bi-envelope"></i>
            <span>Contact</span>
          </a>
        </div>
      </div>
    </section>

    <!-- Hero Banner -->
    <section class="hero-section">
      <div class="container">
        <div class="hero-box">
          <div class="hero-bg-icons" aria-hidden="true">
            <i class="bi bi-coin icon-coin-1"></i>
            <i class="bi bi-cash-coin icon-coin-2"></i>
            <i class="bi bi-gem icon-coin-3"></i>
            <i class="bi bi-credit-card-2-front icon-coin-4"></i>
            <i class="bi bi-circle icon-coin-5"></i>
          </div>
          <div class="hero-content hero-split-content">
            <div class="hero-main-copy">
              <span class="hero-badge">Gold buying and selling support across Sri Lanka.</span>
              <div class="hero-rate-chips" aria-label="Today per gram gold buying prices">
                <a href="https://ranlankagoldbuyer.com/" class="hero-rate-chip hero-rate-chip-combined" target="_blank" rel="noopener">
                  <span><small>24K / gram</small><strong>LKR <?php echo rl_fmt_rate($homeRate24PerGram); ?></strong></span>
                  <span><small>22K / gram</small><strong>LKR <?php echo rl_fmt_rate($homeRate22PerGram); ?></strong></span><em>See more karat</em>
                </a>
              </div>
              <h1><?php echo str_replace('&lt;br&gt;', '<br>', rl_h($homeHeroTitle)); ?></h1>
              <p>
                <?php echo rl_h($homeContent['hero_subtitle'] ?? 'Looking for gold buyers near you? Sell gold near you with confidence through fair pricing, free XRF testing, a clear value report, instant cash or bank transfer, and a professional customer experience.'); ?>
              </p>
              <div class="hero-trust-badges" aria-label="Ran Lanka trust highlights">
                <span><i class="bi bi-shield-check" aria-hidden="true"></i> Licensed Gold Buyer</span>
                <span><i class="bi bi-lightning-charge" aria-hidden="true"></i> Instant Payment</span>
                <span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Competitive Gold Rates</span>
              </div>
              <?php if ($homeHeadOfficeReviewUrl !== ''): ?>
              <a id="headOfficeReviewLink" href="<?php echo rl_h($homeHeadOfficeReviewUrl); ?>" target="_blank" rel="noopener" class="hero-review-proof" data-track-event="review_click" aria-label="Read genuine Google reviews for Ran Lanka Bambalapitiya Head Office">
                <span class="hero-review-text">Open Head Office Google Reviews</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
              </a>
              <div id="headOfficeReviewHelper" class="hero-review-helper" aria-label="Suggested Head Office review message" hidden>
                <p class="hero-review-note">Your review page is open. Copy this message, edit it to match your visit, then paste it into Google:</p>
                <p class="hero-review-message" id="headOfficeReviewMessage">I had a good experience at Ran Lanka Bambalapitiya Head Office. The team was professional, transparent and helpful.</p>
                <button type="button" class="hero-review-copy" id="headOfficeReviewCopy">Copy review message</button>
                <span class="hero-review-copy-status" role="status" aria-live="polite"></span>
              </div>
              <?php endif; ?>

              <div class="hero-buttons">
                <a href="tel:0114544644" class="btn btn-brand">Call Now</a>
                <a href="https://wa.me/94712714714" target="_blank" rel="noopener" class="btn btn-outline-brand">WhatsApp Now</a>
                <a href="gold-price-today" class="btn btn-outline-brand">Get Gold Rate</a>
              </div>
            </div>

          </div>
        </div>
      </div>
    </section>
    <style id="home-keyword-marquee-fallback">
      .home-keyword-marquee { width:100%; overflow:hidden; }
      .home-keyword-marquee-track { display:flex; width:max-content; animation:homeKeywordMarquee 32s linear infinite !important; }
      .home-keyword-marquee-group { display:flex; flex-shrink:0; }
      .home-keyword-marquee-group span, .home-keyword-marquee-group a { white-space:nowrap; padding:6px 18px; color:#5a0336; font-weight:800; text-decoration:none; }
      @media (max-width:767px) {
        body:has(.hero-section) .hero-section { order:0 !important; padding-bottom:0 !important; margin-bottom:0 !important; }
        body:has(.hero-section) .home-keyword-marquee { order:1 !important; margin:0 !important; padding-top:0 !important; }
      }
      @keyframes homeKeywordMarquee { from { transform:translateX(0); } to { transform:translateX(-50%); } }
    </style>
    <section class="home-keyword-marquee" aria-label="Ran Lanka gold buying services">
      <div class="home-keyword-marquee-track">
        <div class="home-keyword-marquee-group">
          <a href="branches.php">Gold Buyers Colombo</a>
          <a href="branches.php#service-areas">Gold Buyer Near Me</a>
          <a href="branches.php#service-areas">Sell Gold Near Me</a>
          <a href="sell-gold.php">Sell Gold</a>
          <a href="cash-for-gold.php">Cash for Gold</a>
          <a href="gold-buying.php">Gold Buying</a>
          <a href="about.php">Trusted Gold Buyer</a>
          <a href="branches.php">Ran Lanka Gold Buyer Near Me Branches</a>
        </div>
        <div class="home-keyword-marquee-group" aria-hidden="true">
          <a href="branches.php" tabindex="-1">Gold Buyers Colombo</a>
          <a href="branches.php#service-areas" tabindex="-1">Gold Buyer Near Me</a>
          <a href="branches.php#service-areas" tabindex="-1">Sell Gold Near Me</a>
          <a href="sell-gold.php" tabindex="-1">Sell Gold</a>
          <a href="cash-for-gold.php" tabindex="-1">Cash for Gold</a>
          <a href="gold-buying.php" tabindex="-1">Gold Buying</a>
          <a href="about.php" tabindex="-1">Trusted Gold Buyer</a>
          <a href="branches.php" tabindex="-1">Ran Lanka Gold Buyer Near Me Branches</a>
        </div>
      </div>
    </section>

    <!-- Circle Links (Desktop: after banner) -->
    <section class="subpages-section subpages-desktop-only">
      <div class="container">
        <div class="subpages-wrap">
          <a href="about" class="circle-link">
            <i class="bi bi-building"></i>
            <span>About</span>
          </a>
          <a href="services" class="circle-link">
            <i class="bi bi-briefcase"></i>
            <span>Services</span>
          </a>
          <a href="gold-price-today" class="circle-link">
            <i class="bi bi-cash-coin"></i>
            <span>Gold Price</span>
          </a>
          <a href="branches" class="circle-link">
            <i class="bi bi-geo-alt"></i>
            <span>Branches</span>
          </a>
          <a href="team" class="circle-link">
            <i class="bi bi-people"></i>
            <span>Team</span>
          </a>
          <a href="reviews" class="circle-link">
            <i class="bi bi-star"></i>
            <span>Reviews</span>
          </a>
          <a href="contact" class="circle-link">
            <i class="bi bi-envelope"></i>
            <span>Contact</span>
          </a>
        </div>
      </div>
    </section>

    <section class="valuation-guide-section" aria-labelledby="valuationGuideTitle">
      <div class="container valuation-guide-grid">
        <div class="valuation-guide-heading"><span class="section-kicker">At the valuation desk</span><h2 id="valuationGuideTitle">See what determines your gold offer</h2><p>Your quotation should be understandable before you decide. Our team checks the item, confirms the measurable details, and explains the result with no obligation to sell.</p><a href="services#testing-explained" class="valuation-guide-link">Explore testing and valuation <span aria-hidden="true">&rarr;</span></a></div>
        <div class="valuation-guide-steps">
          <article style="background:linear-gradient(135deg,#FFFFFF 0%,#FFFDF4 72%,#FFF4C9 100%) !important;background-color:#FFFDF4 !important;border:1.5px solid #C7A64B !important;color:#000000 !important;"><span style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">01</span><div><h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Purity is checked</h3><p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Professional testing helps identify the gold purity instead of relying on appearance alone.</p></div></article>
          <article style="background:linear-gradient(135deg,#FFFDF2 0%,#F8E8A9 52%,#E4BD45 100%) !important;background-color:#F8E8A9 !important;border:1.5px solid #B88A16 !important;color:#000000 !important;"><span style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">02</span><div><h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Weight is shown</h3><p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">The item is weighed and any stones or non-gold parts affecting payable weight are explained.</p></div></article>
          <article style="background:linear-gradient(135deg,#FFFFFF 0%,#FFFDF4 72%,#FFF4C9 100%) !important;background-color:#FFFDF4 !important;border:1.5px solid #C7A64B !important;color:#000000 !important;"><span style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">03</span><div><h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">The rate is applied</h3><p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Verified purity and payable gold weight are considered against the applicable buying rate.</p></div></article>
          <article style="background:linear-gradient(135deg,#FFFDF2 0%,#F8E8A9 52%,#E4BD45 100%) !important;background-color:#F8E8A9 !important;border:1.5px solid #B88A16 !important;color:#000000 !important;"><span style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">04</span><div><h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">You choose</h3><p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Review the final quotation and proceed only when you are comfortable with the offer.</p></div></article>
        </div>
      </div>
    </section>
    <section class="visit-ready-section" aria-labelledby="visitReadyTitle">
      <div class="container"><div class="section-title text-center"><span class="section-kicker">Plan a confident visit</span><h2 id="visitReadyTitle">A little preparation makes the process easier</h2></div>
        <div class="visit-ready-grid">
          <article><i class="bi bi-gem" aria-hidden="true"></i><h3>Bring your item</h3><p>Jewellery, eligible coins, bars, or broken gold can be assessed. Bring any available documents too.</p></article>
          <article><i class="bi bi-person-vcard" aria-hidden="true"></i><h3>Bring valid identification</h3><p>Identity checks support a secure, properly recorded transaction. Confirm requirements with your branch.</p></article>
          <article><i class="bi bi-shield-lock" aria-hidden="true"></i><h3>Keep items secure</h3><p>Carry valuable items discreetly and check the branch directions before travelling.</p></article>
          <article><i class="bi bi-chat-square-text" aria-hidden="true"></i><h3>Ask before you agree</h3><p>Ask how purity, weight, and the rate affected your quotation. You are free to decline.</p></article>
        </div>
      </div>
    </section>

   <!-- About -->
<section class="about-home-section">
  <div class="container">
    <div class="about-row">
      
      <div class="about-left">
        <div class="section-title section-left">
          <h2><?php echo rl_h($homeContent['section_title'] ?? 'About Our Company'); ?></h2>
          <p>
            <?php echo rl_h($homeContent['section_body'] ?? 'We are committed to fair gold valuation, honest service, and a secure customer experience across Sri Lanka.'); ?>
          </p>
        </div>

        <p>
          Our company is built on trust, professionalism, and fast service. We help customers sell their gold
          with confidence through transparent valuation, friendly support, and clean branch environments.
        </p>

        <p>
          From inquiry to final payment, our process is simple, reliable, and customer-focused.
        </p>

        <div class="text-center"><a href="about" class="btn btn-brand">Learn more about Ran Lanka</a></div>
      </div>

      <div class="about-right">
        <div class="about-image-box">
          <div class="about-gold-motion about-branch-slideshow about-branch-card-showcase" role="group" aria-label="Ran Lanka branch slideshow">
                        <a class="about-branch-card is-active" href="bambalapitiya-branch" aria-label="Open Bambalapitiya branch page">
              <img src="assets/images/branches/Bambalapitiya/1.webp" alt="Ran Lanka Bambalapitiya branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Bambalapitiya Head Office</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="nugegoda-branch" aria-label="Open Nugegoda branch page">
              <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Ran Lanka Nugegoda branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Nugegoda Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="kollupitiya-branch" aria-label="Open Kollupitiya branch page">
              <img src="assets/images/branches/Kollupitiya/11-home.webp" alt="Ran Lanka Kollupitiya branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Kollupitiya Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="sea-street-branch" aria-label="Open Sea Street branch page">
              <img src="assets/images/branches/branch-building-fallback.webp" alt="Representative building image for Ran Lanka Sea Street branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Sea Street Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="wellawatte-branch" aria-label="Open Wellawatte branch page">
              <img src="assets/images/branches/Wellawatte/31-home.webp" alt="Ran Lanka Wellawatte branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Wellawatte Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="dehiwala-branch" aria-label="Open Dehiwala branch page">
              <img src="assets/images/branches/Papiliyana/21-home.webp" alt="Ran Lanka Dehiwala branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Dehiwala Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="mount-lavinia-branch" aria-label="Open Mount Lavinia branch page">
              <img src="assets/images/branches/IMG_8753-hero.webp" alt="Ran Lanka Mount Lavinia branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Mount Lavinia Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="kohuwala-branch" aria-label="Open Kohuwala branch page">
              <img src="assets/images/branches/Kohuwala/6-home.webp" alt="Ran Lanka Kohuwala branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Kohuwala Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="nawala-branch" aria-label="Open Nawala branch page">
              <img src="assets/images/branches/Nawala/16-home.webp" alt="Ran Lanka Nawala branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Nawala Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="rajagiriya-branch" aria-label="Open Rajagiriya branch page">
              <img src="assets/images/branches/Rajagiriya/26-home.webp" alt="Ran Lanka Rajagiriya branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Rajagiriya Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="bauddhaloka-mawatha-branch" aria-label="Open Bauddhaloka Mawatha branch page">
              <img src="assets/images/branches/IMG_8742-hero.webp" alt="Ran Lanka Bauddhaloka Mawatha branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Bauddhaloka Mawatha</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="kalubowila-branch" aria-label="Open Kalubowila branch page">
              <img src="assets/images/branches/IMG_8746-hero.webp" alt="Ran Lanka Kalubowila branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Kalubowila Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="bandaragama-branch" aria-label="Open Bandaragama branch page">
              <img src="assets/images/branches/branch-building-fallback.webp" alt="Representative building image for Ran Lanka Bandaragama branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Bandaragama Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="initium-road-branch" aria-label="Open Initium Road Dehiwala branch page">
              <img src="assets/images/branches/IMG_8753-hero.webp" alt="Ran Lanka Initium Road Dehiwala branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Initium Road Dehiwala</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="alwis-place-branch" aria-label="Open Alwis Place Dehiwala branch page">
              <img src="assets/images/branches/Papiliyana/22-home.webp" alt="Ran Lanka Alwis Place Dehiwala branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Alwis Place Dehiwala</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="pepiliyana-branch" aria-label="Open Pepiliyana branch page">
              <img src="assets/images/branches/Papiliyana/RanlankaBranches-home.webp" alt="Ran Lanka Pepiliyana branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Pepiliyana Branch</span><small>Open branch page</small>
            </a>
            <a class="about-branch-card" href="majestic-city-branch" aria-label="Open Majestic City branch page">
              <img src="assets/images/branches/Bambalapitiya/2.webp" alt="Ran Lanka Majestic City branch" width="768" height="512" loading="lazy" decoding="async">
              <span>Majestic City Branch</span><small>Open branch page</small>
            </a>
            <div class="about-branch-progress" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

    <!-- Company Verification Details -->
    <section class="company-verification-section" aria-labelledby="companyVerificationTitle">
      <div class="container">
        <div class="section-title text-center">
          <span class="section-kicker">Verified company details</span>
          <h2 id="companyVerificationTitle">Registered, licensed and trusted gold buyer in Sri Lanka</h2>
          <p>Ran Lanka shares clear company information so customers can sell gold, buy gold and request gold valuation with confidence.</p>
        </div>

        <div class="experience-row">
          <div class="experience-box">
            <div class="stat-counter" data-target="1986">1986</div>
            <p>Company Founded</p>
          </div>

          <div class="experience-box">
            <div class="stat-counter" data-target="40" data-suffix="+">40+</div>
            <p>Years Experience</p>
          </div>

          <div class="experience-box">
            <div class="stat-counter" data-target="50000" data-suffix="+">50,000+</div>
            <p>Customers Served</p>
          </div>

          <div class="experience-box">
            <div class="stat-counter" data-target="<?php echo (int) $homePhysicalBranchCount; ?>"><?php echo (int) $homePhysicalBranchCount; ?></div>
            <p>Verified Branches</p>
          </div>
        </div>
        <div class="company-verification-grid">
          <article class="company-verification-card">
            <span class="company-verification-icon company-verification-icon-gold"><i class="bi bi-building" aria-hidden="true"></i></span>
            <div>
              <h3>Company Registration</h3>
              <p>Ran Lanka Gem &amp; Jewellery (Pvt) Ltd is a registered private limited company in Sri Lanka.</p>
              <div class="company-verification-value"><span>Registration Number</span><strong>PV00232215</strong></div>
            </div>
          </article>
          <article class="company-verification-card">
            <span class="company-verification-icon company-verification-icon-award"><i class="bi bi-award" aria-hidden="true"></i></span>
            <div>
              <h3>NGJA Licensed</h3>
              <p>Licensed by the National Gem &amp; Jewellery Authority of Sri Lanka for gold buying and selling.</p>
              <div class="company-verification-value is-warm"><span>License Number</span><strong>NGJA NO CB9957</strong></div>
            </div>
          </article>
          <article class="company-verification-card">
            <span class="company-verification-icon company-verification-icon-green"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
            <div>
              <h3>40+ Years Trust</h3>
              <p>Over four decades of excellence in gold buying with 50,000+ satisfied customers across Sri Lanka.</p>
              <div class="company-verification-proof"><i class="bi bi-check-circle" aria-hidden="true"></i><span>Established 1986</span></div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- CEO Message -->
    <section class="ceo-voice-section">
      <div class="container">
        <div class="ceo-voice-shell">
          <div class="ceo-voice-photo-wrap">
            <span class="ceo-voice-tag">CEO Message</span>
            <button type="button" class="ceo-voice-photo-trigger" id="ceoPhotoTrigger" aria-label="Open CEO image popup">
              <picture class="ceo-voice-picture">
                <img src="assets/images/ceo-message-trust.webp" alt="Ran Lanka CEO with the message A family legacy built on trust" class="ceo-voice-photo" id="ceoVoicePhoto" width="1536" height="864" loading="lazy" decoding="async">
              </picture>
            </button>
          </div>

          <div class="ceo-voice-content">
            <h2>A family legacy<br>built on trust</h2>
            <div class="ceo-voice-divider" aria-hidden="true"><span></span><i></i><span></span></div>
            <p class="ceo-banner-lead">Gold can be valued in a moment,<br>but trust takes generations to build.</p>
            <p class="ceo-banner-signoff"><strong>CEO,</strong> Ran Lanka Gem &amp; Jewellery (Pvt) Ltd</p>
          </div>
        </div>
        <div class="ceo-message-details" aria-labelledby="ceoMessageDetailsTitle">
          <h2 id="ceoMessageDetailsTitle">A family legacy built on trust</h2>
          <p>Taking forward my family's legacy is a true honour. Ran Lanka is more than a business; it is a trusted service built on honesty, transparency and customer care.</p>
          <p>Across every Ran Lanka branch, we remain committed to fair valuations, professional service and dependable support for customers who wish to sell gold with confidence.</p>
          <p class="ceo-message-details-signoff"><strong>CEO, Ran Lanka Gem &amp; Jewellery (Pvt) Ltd</strong></p>
        </div>
      </div>
    </section>

    <div class="ceo-image-lightbox" id="ceoImageLightbox" aria-hidden="true" inert>
      <div class="ceo-image-lightbox-backdrop" data-close-lightbox="true"></div>
      <div class="ceo-image-lightbox-dialog" role="dialog" aria-modal="true" aria-label="CEO image popup">
        <button type="button" class="ceo-image-lightbox-close" id="ceoLightboxClose" aria-label="Close popup">
          <i class="bi bi-x-lg"></i>
        </button>
        <picture class="ceo-lightbox-picture">
          <picture><source media="(max-width: 767px)" srcset="assets/images/ceo-message-trust-mobile.webp"><img src="assets/images/ceo-message-trust.webp" alt="Ran Lanka CEO message about trust, value and generations of service" class="ceo-image-lightbox-photo" id="ceoLightboxPhoto" width="1536" height="864" loading="lazy" decoding="async"></picture>
        </picture>
      </div>
    </div>


    <!-- Graduate Gemologist Certificate Slideshow -->
    <section class="cert-gallery-section">
      <div class="container">
        <div class="section-title text-center">
          <span class="cert-section-badge"><i class="bi bi-award-fill"></i> &nbsp;Certified</span>
          <h2>Graduate Gemologist (IGI)</h2>
          <div class="cert-person-circle" aria-hidden="true">
            <img src="assets/images/IMG_0251-480.webp" alt="Ran Lanka gold buyer team member" class="cert-person-circle-img" width="480" height="640" loading="lazy" decoding="async">
          </div>
          <p>Internationally certified expertise in gemology recognised by the International Gemological Institute.</p>

          <div class="cert-thumb-grid" id="certThumbGrid">
          <button type="button" class="cert-thumb-btn is-active" data-cert-index="0" aria-label="View certificate 1">
            <img src="assets/images/certificates/1-thumb.webp" alt="Graduate Gemologist Certificate 1" class="cert-thumb-img" width="360" height="293" loading="lazy" decoding="async">
            <div class="cert-thumb-overlay"><i class="bi bi-zoom-in"></i></div>
            <span class="cert-thumb-label">Diamond Graduate, D.G </span>
          </button>
          <button type="button" class="cert-thumb-btn" data-cert-index="1" aria-label="View certificate 2">
            <img src="assets/images/certificates/2-thumb.webp" alt="Graduate Gemologist Certificate 2" class="cert-thumb-img" width="360" height="293" loading="lazy" decoding="async">
            <div class="cert-thumb-overlay"><i class="bi bi-zoom-in"></i></div>
            <span class="cert-thumb-label">Colored Stone Graduate</span>
          </button>
          <button type="button" class="cert-thumb-btn" data-cert-index="2" aria-label="View certificate 3">
            <img src="assets/images/certificates/3-thumb.webp" alt="Graduate Gemologist Certificate 3" class="cert-thumb-img" width="360" height="293" loading="lazy" decoding="async">
            <div class="cert-thumb-overlay"><i class="bi bi-zoom-in"></i></div>
            <span class="cert-thumb-label">Graduate Gemologist, G.G</span>
          </button>
          <button type="button" class="cert-thumb-btn" data-cert-index="3" aria-label="View certificate 4">
            <img src="assets/images/certificates/4-thumb.webp" alt="Graduate Gemologist Certificate 4" class="cert-thumb-img" width="360" height="480" loading="lazy" decoding="async">
            <div class="cert-thumb-overlay"><i class="bi bi-zoom-in"></i></div>
            <span class="cert-thumb-label">Gemmology</span>
          </button>
        </div>
        </div>
      </div>
    </section>

    <!-- Certificate Lightbox -->
    <div class="cert-lightbox" id="certLightbox" aria-hidden="true">
      <div class="cert-lightbox-backdrop" id="certLightboxBackdrop"></div>
      <div class="cert-lightbox-dialog" role="dialog" aria-modal="true" aria-label="Certificate viewer">
        <button type="button" class="cert-lightbox-close" id="certLightboxClose" aria-label="Close certificate viewer">
          <i class="bi bi-x-lg"></i>
        </button>
        <div class="cert-lightbox-img-wrap">
          <img src="" alt="Graduate Gemologist Certificate" class="cert-lightbox-img" id="certLightboxImg">
        </div>
        <div class="cert-lightbox-nav">
          <button type="button" class="cert-lightbox-prev" id="certLightboxPrev" aria-label="Previous certificate">
            <i class="bi bi-chevron-left"></i>
          </button>
          <span class="cert-lightbox-counter" id="certLightboxCounter">1 / 4</span>
          <button type="button" class="cert-lightbox-next" id="certLightboxNext" aria-label="Next certificate">
            <i class="bi bi-chevron-right"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Process -->
    <section class="process-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Trusted Gold Buying Process</h2>
          <p>Simple step by step service for every customer.</p>
        </div>

        <div class="process-row">
          <div class="process-box">
            <div class="process-step-no">1</div>
            <h3>Bring Gold</h3>
            <p>Bring your gold item to our trusted branch.</p>
          </div>

          <div class="process-box">
            <div class="process-step-no">2</div>
            <h3>Check Purity</h3>
            <p>We inspect the quality with proper checking.</p>
          </div>

          <div class="process-box">
            <div class="process-step-no">3</div>
            <h3>Choose Your Payment</h3>
            <p>Review the clear valuation and choose cash or bank transfer when ready.</p>
          </div>
        </div>
      </div>
    </section>
<?php require_once __DIR__ . '/includes/home-carousel.php'; ?>
<!-- Services -->
    <section class="services-section home-services-section" id="home-services">
      <div class="container">
        <div class="section-title text-center">
          <h2>Our Services</h2>
          <p>Professional services designed for customer trust and convenience.</p>
        </div>

        <div class="promo-row">

      <!-- Gold -->
      <div class="promo-box promo-gold">
        <div class="promo-overlay"></div>
        <div class="promo-watermark" aria-hidden="true"><i class="bi bi-coin"></i></div>
        <div class="promo-content">
          <h3>Gold Jewelry</h3>
          <p>Best value and instant payment for your gold.</p>
          <a href="gold" class="btn btn-light-brand">See More</a>
        </div>
      </div>

      <!-- Diamond -->
      <div class="promo-box promo-diamond">
        <div class="promo-overlay"></div>
        <div class="promo-watermark" aria-hidden="true"><i class="bi bi-gem"></i></div>
        <div class="promo-content">
          <h3>Diamond & Gems</h3>
          <p>Professional diamond evaluation and clear valuation guidance.</p>
          <a href="diamond" class="btn btn-light-brand">See More</a>
        </div>
      </div>

      <!-- Watch -->
      <div class="promo-box promo-watch">
        <div class="promo-overlay"></div>
        <div class="promo-watermark" aria-hidden="true"><i class="bi bi-clock-history"></i></div>
        <div class="promo-content">
          <h3>Luxury Watches</h3>
          <p>Sell luxury watches with trusted valuation.</p>
          <a href="brand-watches" class="btn btn-light-brand">See More</a>
        </div>
      </div>

      <!-- Silver -->
      <div class="promo-box promo-silver">
        <div class="promo-overlay"></div>
        <div class="promo-watermark" aria-hidden="true"><i class="bi bi-award"></i></div>
        <div class="promo-content">
          <h3>Silver Jewelry</h3>
          <p>Quick and secure silver buying service.</p>
          <a href="silver" class="btn btn-light-brand">See More</a>
        </div>
      </div>

    </div>

        <div class="service-row">
          <div class="service-box" style="background:linear-gradient(135deg,#FFFFFF 0%,#FFFDF4 72%,#FFF4C9 100%) !important;background-color:#FFFDF4 !important;border:1.5px solid #C7A64B !important;">
            <div class="service-icon" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"><i class="bi bi-gem" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"></i></div>
            <h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Gold Buying</h3>
            <p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Trusted and professional gold buying service.</p>
          </div>

          <div class="service-box" style="background:linear-gradient(135deg,#FFFDF2 0%,#F8E8A9 52%,#E4BD45 100%) !important;background-color:#F8E8A9 !important;border:1.5px solid #B88A16 !important;">
            <div class="service-icon" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"><i class="bi bi-shield-check" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"></i></div>
            <h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Gold Valuation</h3>
            <p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Fair checking and transparent valuation process.</p>
          </div>

          <div class="service-box" style="background:linear-gradient(135deg,#FFFFFF 0%,#FFFDF4 72%,#FFF4C9 100%) !important;background-color:#FFFDF4 !important;border:1.5px solid #C7A64B !important;">
            <div class="service-icon" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"><i class="bi bi-geo" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"></i></div>
            <h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Branch Support</h3>
            <p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Friendly service and guidance in every branch.</p>
          </div>

          <div class="service-box" style="background:linear-gradient(135deg,#FFFDF2 0%,#F8E8A9 52%,#E4BD45 100%) !important;background-color:#F8E8A9 !important;border:1.5px solid #B88A16 !important;">
            <div class="service-icon" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"><i class="bi bi-headset" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"></i></div>
            <h3 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Customer Care</h3>
            <p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Fast support and trusted customer assistance.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="home-seo-links-section" aria-labelledby="homeSeoLinksTitle">
      <div class="container">
        <div class="home-seo-links-box">
          <div class="home-services-seo-panel">
          <div>
            <span class="section-kicker">Gold sell and buy services</span>
            <h2 id="homeSeoLinksTitle">Sell gold, buy gold and get cash for gold in Sri Lanka</h2>
            <p>Use these quick links to check today gold rate guidance, sell old gold, sell broken gold jewellery, buy gold, or find cash for gold support through Ran Lanka branches.</p>
          </div>
          <div class="home-seo-link-grid">
            <a href="sell-gold"><i class="bi bi-cash-coin" aria-hidden="true"></i><span>Sell Gold</span></a>
            <a href="buy-gold"><i class="bi bi-bag-check" aria-hidden="true"></i><span>Buy Gold</span></a>
            <a href="cash-for-gold"><i class="bi bi-wallet2" aria-hidden="true"></i><span>Cash for Gold</span></a>
            <a href="sell-old-gold"><i class="bi bi-gem" aria-hidden="true"></i><span>Sell Old Gold</span></a>
            <a href="sell-broken-gold"><i class="bi bi-tools" aria-hidden="true"></i><span>Sell Broken Gold</span></a>
            <a href="sell-gold-jewellery"><i class="bi bi-stars" aria-hidden="true"></i><span>Sell Gold Jewellery</span></a>
          </div>
          </div>
          <div class="home-city-seo-panel" aria-labelledby="homeCitySeoTitle">
            <div>
              <span class="section-kicker"><?php echo rl_h($homePhysicalBranchCount); ?> Ran Lanka physical branches</span>
              <h3 id="homeCitySeoTitle">Gold Buyers Colombo</h3>
              <p>Gold buyers Colombo across <?php echo rl_h($homePhysicalBranchCount); ?> Ran Lanka physical branches, covered by <?php echo rl_h($homeCityPageCount); ?> city pages for nearby branch guidance.</p>
            </div>
            <div class="home-city-branch-groups">
              <div class="home-city-branch-heading">Head Office</div>
              <div class="home-city-seo-grid home-city-head-office-grid">
                <a class="home-city-head-office-link" href="<?php echo rl_h($homeHeadOfficeLink['url']); ?>"><?php echo rl_h('Sell Gold ' . $homeHeadOfficeLink['label']); ?></a>
              </div>
              <div class="home-city-branch-heading home-city-main-heading">Main Branches</div>
              <div class="home-city-seo-grid home-city-main-branch-grid">
                <?php foreach ($homeMainBranchLinks as $homeBranchLink): ?>
                  <a href="<?php echo rl_h($homeBranchLink['url']); ?>"><?php echo rl_h('Sell Gold ' . $homeBranchLink['label']); ?></a>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Team -->
    <section class="team-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Our Team Members</h2>
          <p>Meet the professional people behind our trusted service.</p>
        </div>

        <div class="team-row" id="teamShowcaseSlider">
          
          <div class="team-box">
            <img src="assets/images/Ramzan-gold-buyer.webp" alt="Team Member 2" width="320" height="315" loading="lazy" decoding="async">
            <h3>Ramsan Haneef</h3>
            <span class="team-position">Nawala Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Irshad-gold-buyer.webp" alt="Team Member 3" width="261" height="320" loading="lazy" decoding="async">
            <h3>Irshad Haneef</h3>
            <span class="team-position">Kohuwala Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Ifthikar-gold-buyer.webp" alt="Team Member 4" width="290" height="320" loading="lazy" decoding="async">
            <h3>Ifthikar Haneef</h3>
            <span class="team-position">Dehiwala Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Inamul-gold-buyer.webp" alt="Team Member 5" width="320" height="294" loading="lazy" decoding="async">
            <h3>Inamul Hassan</h3>
            <span class="team-position">Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Hussain-Sally-gold-buyer.webp" alt="Team Member 6" width="249" height="320" loading="lazy" decoding="async">
            <h3>Hussain Sally</h3>
            <span class="team-position">Customer Relations Executive</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Asjadh-Imthiyas-gold-buyer.webp" alt="Team Member 7" width="240" height="320" loading="lazy" decoding="async">
            <h3>M.H Mohamed</h3>
            <span class="team-position">Wellawatta Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/MPM-Nahlan-gold-buyer.webp" alt="Team Member 8" width="320" height="296" loading="lazy" decoding="async">
            <h3>M.P.M Nahlan</h3>
            <span class="team-position">Accountant</span>
          </div>


          
        </div>

        <div class="team-slider-controls" role="group" aria-label="Team slider controls">
          <button type="button" class="team-slider-btn" id="teamSliderPrev" aria-label="Show previous team members">
            <i class="bi bi-chevron-left"></i>
          </button>
          <button type="button" class="team-slider-btn" id="teamSliderNext" aria-label="Show next team members">
            <i class="bi bi-chevron-right"></i>
          </button>
        </div>
      </div>
    </section>

    <!-- Reviews -->
    <section class="reviews-section home-reviews-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Google Reviews</h2>
          <p>What our customers say about our service.</p>
        </div>

        <div class="review-row">
          <?php if (!$homeReviews): ?>
            <div class="review-box">
              <h3>Read genuine branch feedback</h3>
              <p>Choose your nearest Ran Lanka branch to view its official profile, customer feedback and directions.</p>
              <a href="branches" class="btn btn-brand">View Branch Profiles</a>
            </div>
          <?php endif; ?>
          <?php foreach ($homeReviews as $review): ?>
            <div class="review-box">
              <h3><?php echo rl_h($review['review_title'] ?: rl_rating_stars((int) ($review['rating'] ?? 5))); ?></h3>
              <p><?php echo rl_h($review['review_text']); ?></p>
              <span>- <?php echo rl_h($review['reviewer_name']); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="home-faq-section" aria-labelledby="homeFaqTitle">
      <div class="container">
        <div class="section-title text-center">
          <span class="section-kicker">Gold buyer FAQ</span>
          <h2 id="homeFaqTitle">Common questions before you sell gold</h2>
        </div>
        <div class="home-faq-grid">
          <?php foreach ($homeFaqs as $index => $faq): ?>
            <details <?php echo $index === 0 ? 'open' : ''; ?>><summary><?php echo rl_h($faq['q']); ?></summary><p><?php echo rl_h($faq['a']); ?></p></details>
          <?php endforeach; ?>
        </div>
        <div class="home-priority-actions" aria-label="Gold buyer actions">
          <a href="gold-price-today" class="btn btn-brand">Check Gold Rate</a>
          <a href="sell-gold" class="btn btn-brand">Sell Gold</a>
          <a href="branches" class="btn btn-outline-brand">Find Directions</a>
          <a href="<?php echo rl_h(rl_tel_link($siteSettings['phone_primary'] ?? '0114 544 644')); ?>" class="btn btn-outline-brand">Call Ran Lanka</a>
          <a href="<?php echo rl_h(rl_whatsapp_link($siteSettings['whatsapp_number'] ?? '94712714714')); ?>" target="_blank" rel="noopener" class="btn btn-outline-brand">WhatsApp</a>
        </div>
      </div>
    </section>

    <section class="home-priority-seo-section" aria-labelledby="homePrioritySeoTitle">
      <div class="container">
        <div class="section-title text-center">
          <span class="section-kicker">Start with the right guide</span>
          <h2 id="homePrioritySeoTitle">Gold buyer, rates and branch guides</h2>
          <p>Use these focused pages to check the rate, plan a sale or find the nearest verified Ran Lanka gold buyer.</p>
        </div>
        <div class="home-seo-link-grid">
          <a href="gold-price-today"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span>Gold Price Today Sri Lanka</span></a>
          <a href="sell-gold"><i class="bi bi-cash-coin" aria-hidden="true"></i><span>Sell Gold Sri Lanka</span></a>
          <a href="branches"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>Gold Buyer Near Me</span></a>
          <a href="gold-buyer-colombo"><i class="bi bi-building" aria-hidden="true"></i><span>Gold Buyer Colombo</span></a>
          <a href="reviews"><i class="bi bi-star-fill" aria-hidden="true"></i><span>Customer Reviews</span></a>
        </div>
      </div>
    </section>

  </main>

  <!-- Footer -->
  <?php include 'includes/footer.php'; ?>

  <script src="assets/js/main.js?v=<?php echo filemtime(__DIR__ . '/assets/js/main.js'); ?>" defer></script>
  
  <script<?php echo rl_csp_nonce_attr(); ?>>
  // Navbar sticky effect
  window.addEventListener('scroll', function () {
    const navbar = document.querySelector('.custom-navbar');
    if (window.scrollY > 20) {
      navbar.classList.add('sticky-active');
    } else {
      navbar.classList.remove('sticky-active');
    }
  });

  // Smooth scroll for anchor links
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

  // Graduate Gemologist certificate thumbnails & protected lightbox
  (function () {
    var certImages = [
      'assets/images/certificates/1.png',
      'assets/images/certificates/2.png',
      'assets/images/certificates/3.png',
      'assets/images/certificates/4.png'
    ];

    var grid = document.getElementById('certThumbGrid');
    if (!grid) return;

    var thumbBtns = grid.querySelectorAll('.cert-thumb-btn');
    var autoTimer = null;
    var current = 0;

    var highlight = function (index) {
      current = (index + certImages.length) % certImages.length;
      for (var i = 0; i < thumbBtns.length; i++) {
        thumbBtns[i].classList.toggle('is-active', i === current);
      }
    };

    var startAuto = function () {
      stopAuto();
      autoTimer = setInterval(function () { highlight(current + 1); }, 2800);
    };

    var stopAuto = function () {
      if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
    };

    grid.addEventListener('mouseenter', stopAuto);
    grid.addEventListener('mouseleave', startAuto);

    startAuto();

    // Protected Lightbox
    var lightbox = document.getElementById('certLightbox');
    var lightboxImg = document.getElementById('certLightboxImg');
    var lightboxClose = document.getElementById('certLightboxClose');
    var lightboxBackdrop = document.getElementById('certLightboxBackdrop');
    var lightboxCounter = document.getElementById('certLightboxCounter');
    var lbPrev = document.getElementById('certLightboxPrev');
    var lbNext = document.getElementById('certLightboxNext');
    if (!lightbox || !lightboxImg) return;

    var lbCurrent = 0;

    var updateLightbox = function () {
      lightboxImg.src = certImages[lbCurrent];
      if (lightboxCounter) lightboxCounter.textContent = (lbCurrent + 1) + ' / ' + certImages.length;
    };

    var openLightbox = function (index) {
      lbCurrent = (index + certImages.length) % certImages.length;
      updateLightbox();
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
      lightbox.removeAttribute('inert');
      document.body.classList.add('lightbox-open');
      stopAuto();
    };

    var closeLightbox = function () {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('lightbox-open');
      lightboxImg.src = '';
      startAuto();
    };

    var lbGoTo = function (index) {
      lbCurrent = (index + certImages.length) % certImages.length;
      updateLightbox();
    };

    grid.addEventListener('click', function (e) {
      var btn = e.target.closest('.cert-thumb-btn');
      if (!btn) return;
      var idx = parseInt(btn.getAttribute('data-cert-index'), 10);
      if (Number.isFinite(idx)) openLightbox(idx);
    });

    if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
    if (lightboxBackdrop) lightboxBackdrop.addEventListener('click', closeLightbox);
    if (lbPrev) lbPrev.addEventListener('click', function () { lbGoTo(lbCurrent - 1); });
    if (lbNext) lbNext.addEventListener('click', function () { lbGoTo(lbCurrent + 1); });

    document.addEventListener('keydown', function (e) {
      if (!lightbox.classList.contains('is-open')) return;
      if (e.key === 'Escape') { closeLightbox(); return; }
      if (e.key === 'ArrowLeft') { lbGoTo(lbCurrent - 1); return; }
      if (e.key === 'ArrowRight') { lbGoTo(lbCurrent + 1); }
    });
  })();

</script>
<!-- Mobile shortcut boxes auto-slide - 2026-10-05 -->
<script>
(function () {
  var section = document.querySelector('.subpages-mobile-only');
  var wrap = section && section.querySelector('.subpages-wrap');
  var cards = wrap ? Array.prototype.slice.call(wrap.querySelectorAll('.circle-link')) : [];
  if (!wrap || cards.length < 2) return;

  var timer = null;
  var restartTimer = null;
  var mobileQuery = window.matchMedia('(max-width: 991px)');

  function stop() {
    if (timer) {
      window.clearInterval(timer);
      timer = null;
    }
    if (restartTimer) {
      window.clearTimeout(restartTimer);
      restartTimer = null;
    }
  }

  function stepSize() {
    var card = cards[0];
    var style = window.getComputedStyle(wrap);
    var gap = parseFloat(style.columnGap || style.gap || '8') || 8;
    return card.getBoundingClientRect().width + gap;
  }

  function advance() {
    if (!mobileQuery.matches || document.hidden) return;
    var maxScroll = wrap.scrollWidth - wrap.clientWidth;
    if (wrap.scrollLeft >= maxScroll - 4) {
      wrap.scrollTo({ left: 0, behavior: 'smooth' });
      return;
    }
    wrap.scrollBy({ left: stepSize(), behavior: 'smooth' });
  }

  function start() {
    stop();
    if (!mobileQuery.matches) return;
    timer = window.setInterval(advance, 2600);
  }

  function pauseAndResume() {
    stop();
    restartTimer = window.setTimeout(start, 4500);
  }

  wrap.addEventListener('mouseenter', stop);
  wrap.addEventListener('mouseleave', start);
  wrap.addEventListener('focusin', stop);
  wrap.addEventListener('focusout', start);
  wrap.addEventListener('touchstart', pauseAndResume, { passive: true });
  wrap.addEventListener('pointerdown', pauseAndResume, { passive: true });
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) stop(); else start();
  });
  window.addEventListener('resize', start);
  if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', start);
  else if (mobileQuery.addListener) mobileQuery.addListener(start);
  start();
})();
</script>
<!-- Final reliable branch slider script - 2026-09-28 -->
<script>
(function () {
  var sliders = document.querySelectorAll('.about-home-section .about-branch-card-showcase');
  sliders.forEach(function (slider) {
    var cards = Array.prototype.slice.call(slider.querySelectorAll('.about-branch-card'));
    if (!cards.length) return;
    var index = 0;
    var changeTime = 1200;
    var moveTime = 650;

    cards.forEach(function (card, i) {
      card.classList.remove('is-active', 'is-leaving');
      if (i === 0) card.classList.add('is-active');
    });

    setInterval(function () {
      var current = cards[index];
      index = (index + 1) % cards.length;
      var next = cards[index];

      current.classList.remove('is-active');
      current.classList.add('is-leaving');
      next.classList.remove('is-leaving');
      next.classList.add('is-active');

      setTimeout(function () {
        current.classList.remove('is-leaving');
      }, moveTime);
    }, changeTime);
  });
})();
</script>
<script>
(function () {
  var reviewLink = document.getElementById('headOfficeReviewLink');
  var helper = document.getElementById('headOfficeReviewHelper');
  var copyButton = document.getElementById('headOfficeReviewCopy');
  var message = document.getElementById('headOfficeReviewMessage');
  if (!reviewLink || !helper || !copyButton || !message) return;

  reviewLink.addEventListener('click', function () {
    helper.hidden = false;
    helper.classList.add('is-visible');
  });

  copyButton.addEventListener('click', function () {
    var status = helper.querySelector('.hero-review-copy-status');
    var text = message.textContent.trim();
    var done = function () {
      status.textContent = 'Copied. Edit it to match your real experience before posting.';
      copyButton.textContent = 'Copied';
      window.setTimeout(function () { copyButton.textContent = 'Copy review message'; }, 2200);
    };

    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done).catch(function () {
        status.textContent = 'Please select and copy the message manually.';
      });
      return;
    }

    var helperText = document.createElement('textarea');
    helperText.value = text;
    helperText.setAttribute('readonly', '');
    helperText.style.position = 'fixed';
    helperText.style.opacity = '0';
    document.body.appendChild(helperText);
    helperText.select();
    try {
      if (document.execCommand('copy')) done();
      else status.textContent = 'Please select and copy the message manually.';
    } catch (error) {
      status.textContent = 'Please select and copy the message manually.';
    }
    document.body.removeChild(helperText);
  });
})();
</script>
<style id="rl-navbar-maroon-gold-text-final">
  html body .custom-navbar .nav-link,
  html body .custom-navbar .nav-link i,
  html body .custom-navbar .dropdown-toggle,
  html body .custom-navbar .dropdown-toggle i,
  html body .custom-navbar .nav-right,
  html body .custom-navbar .location-text,
  html body .custom-navbar .location-box i {
    color: #D4AF37 !important;
    -webkit-text-fill-color: #D4AF37 !important;
  }
  html body .custom-navbar .nav-link:hover,
  html body .custom-navbar .nav-link:focus-visible,
  html body .custom-navbar .dropdown-toggle:hover,
  html body .custom-navbar .dropdown-toggle:focus-visible {
    color: #F4D96F !important;
    -webkit-text-fill-color: #F4D96F !important;
  }
  html body .custom-navbar .nav-link.active {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  html body .custom-navbar .dropdown-menu,
  html body .custom-navbar .dropdown-item {
    background: #5A0336 !important;
    color: #D4AF37 !important;
    -webkit-text-fill-color: #D4AF37 !important;
  }
  html body .custom-navbar .dropdown-item:hover,
  html body .custom-navbar .dropdown-item:focus-visible {
    background: #D4AF37 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }</style>
<div class="rl-home-ad-modal" id="rlHomeAdModal" role="dialog" aria-modal="true" aria-labelledby="rlHomeAdTitle" hidden>
  <div class="rl-home-ad-backdrop" data-ad-close></div>
  <section class="rl-home-ad-panel" role="document">
    <button class="rl-home-ad-close" type="button" aria-label="Close advertisement" data-ad-close>&times;</button>
    <div class="rl-home-ad-heading"><span>Ran Lanka Gold Buyer</span><h2 id="rlHomeAdTitle">Gold Coin Offers</h2><p>Buy with confidence. Sell with trust.</p></div>
    <div class="rl-home-ad-grid"><div class="rl-home-ad-track">
      <a href="https://wa.me/94710544644?text=<?php echo rawurlencode('Hello Ran Lanka, I am interested in the 22 KT 8g gold coins. Please send me the price and availability.'); ?>" target="_blank" rel="noopener" class="rl-home-ad-card"><img src="assets/images/ads/WhatsApp%20Image%202026-12-01%20at%203.41.56%20PM.jpeg" alt="22 KT 8g gold coins available"></a>
      <a href="https://wa.me/94710544644?text=<?php echo rawurlencode('Hello Ran Lanka, I am interested in the 22 KT and 24 KT gold coins and buyback guarantee. Please send me the details.'); ?>" target="_blank" rel="noopener" class="rl-home-ad-card"><img src="assets/images/ads/WhatsApp%20Image%202026-12-01%20at%203.42.03%20PM.jpeg" alt="22 KT and 24 KT gold coins with buyback guarantee"></a>
    </div></div>
    <a class="rl-home-ad-whatsapp" href="https://wa.me/94710544644?text=<?php echo rawurlencode('Hello Ran Lanka, I have an inquiry about the gold coin offers. Please contact me with the details.'); ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp us: 0710 544 644</a>
  </section>
</div>
<style id="rl-home-ad-popup-style">
  .rl-home-ad-modal[hidden]{display:none}.rl-home-ad-modal{position:fixed;inset:0;z-index:99999;display:grid;place-items:center;padding:18px;font-family:inherit}.rl-home-ad-backdrop{position:absolute;inset:0;background:rgba(22,3,15,.78);backdrop-filter:blur(4px)}.rl-home-ad-panel{position:relative;width:min(100%,980px);max-height:calc(100vh - 36px);overflow:auto;padding:28px;border:2px solid #d4af37;border-radius:22px;background:linear-gradient(145deg,#fffdf7,#fff);box-shadow:0 24px 80px rgba(0,0,0,.4)}.rl-home-ad-close{position:absolute;right:12px;top:10px;z-index:2;width:38px;height:38px;border:1px solid #d4af37;border-radius:50%;background:#5a0336;color:#d4af37;font-size:28px;line-height:1;cursor:pointer}.rl-home-ad-heading{text-align:center;color:#5a0336;margin:0 32px 18px}.rl-home-ad-heading span{display:inline-block;padding:5px 12px;border-radius:999px;background:#d4af37;color:#5a0336;font-size:.7rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase}.rl-home-ad-heading h2{margin:9px 0 2px;font-size:1.55rem}.rl-home-ad-heading p{margin:0;color:#765568;font-size:.9rem}.rl-home-ad-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.rl-home-ad-track{display:contents}.rl-home-ad-card{display:block;overflow:hidden;border:1px solid #d4af37;border-radius:14px;background:#30051d;box-shadow:0 8px 22px rgba(90,3,54,.15);transition:transform .2s ease,box-shadow .2s ease}.rl-home-ad-card:hover,.rl-home-ad-card:focus-visible{transform:translateY(-3px);box-shadow:0 14px 28px rgba(90,3,54,.25)}.rl-home-ad-card img{display:block;width:100%;height:auto;aspect-ratio:1/1;object-fit:cover}.rl-home-ad-whatsapp{display:flex;align-items:center;justify-content:center;gap:8px;width:max-content;max-width:100%;margin:17px auto 0;padding:10px 18px;border-radius:999px;background:#25d366;color:#073b1d!important;text-decoration:none;font-weight:900;box-shadow:0 4px 0 rgba(7,59,29,.2)}.rl-home-ad-whatsapp:hover,.rl-home-ad-whatsapp:focus-visible{background:#1fbd5b;color:#073b1d!important}.rl-home-ad-whatsapp i{font-size:1.15rem}@media(max-width:700px){.rl-home-ad-modal{padding:10px}.rl-home-ad-panel{padding:22px 12px 16px;border-radius:16px}.rl-home-ad-grid{display:block;overflow:hidden}.rl-home-ad-track{display:flex;width:100%;gap:0;transition:transform .45s ease}.rl-home-ad-card{min-width:100%;flex:0 0 100%}.rl-home-ad-heading h2{font-size:1.25rem}.rl-home-ad-card img{aspect-ratio:1/1}.rl-home-ad-close{right:8px;top:7px}}
</style>
<script>
(function(){
  var modal=document.getElementById('rlHomeAdModal');
  if(!modal)return;
  var grid=modal.querySelector('.rl-home-ad-track'), cards=grid?grid.querySelectorAll('.rl-home-ad-card'):[], slideIndex=0, slideTimer=null;
  var close=function(){modal.hidden=true;document.body.classList.remove('rl-home-ad-open');if(slideTimer)window.clearInterval(slideTimer);};
  modal.querySelectorAll('[data-ad-close]').forEach(function(button){button.addEventListener('click',close)});
  document.addEventListener('keydown',function(event){if(event.key==='Escape'&&!modal.hidden)close()});
  function startMobileSlider(){
    if(!grid||cards.length<2||window.matchMedia('(min-width:701px)').matches)return;
    if(slideTimer)window.clearInterval(slideTimer);
    slideTimer=window.setInterval(function(){slideIndex=(slideIndex+1)%cards.length;grid.style.transform='translateX(-'+(slideIndex*100)+'%)';},3500);
  }
  window.setTimeout(function(){modal.hidden=false;document.body.classList.add('rl-home-ad-open');startMobileSlider();},650);
  window.addEventListener('resize',function(){if(window.matchMedia('(min-width:701px)').matches){if(slideTimer)window.clearInterval(slideTimer);grid.style.transform='';}else{startMobileSlider();}});
})();
</script></body>
</html>



























