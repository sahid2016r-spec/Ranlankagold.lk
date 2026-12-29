<?php
require_once __DIR__ . '/includes/app.php';

$siteSettings = rl_site_settings();
$meta = rl_page_meta(
  'gold',
  'Gold Price Today Sri Lanka | 22K, 24K Live Gold Rate | Ran Lanka Gold',
  'Check today gold price in Sri Lanka for 24K, 22K, 21K and 18K gold. View live Ran Lanka Gold rates, calculate your gold value, and sell gold with free gold testing.'
);
$metaDescription = trim((string) ($meta['description'] ?? ''));
$meta['title'] = 'Gold Price Today Sri Lanka | 22K, 24K Live Gold Rate | Ran Lanka Gold';
$metaDescription = 'Check today gold price in Sri Lanka for 24K, 22K, 21K and 18K gold. View live Ran Lanka Gold rates, calculate your gold value, and sell gold with free gold testing.';
$metaKeywords = implode(', ', [
  'gold price today',
  'gold price today sri lanka',
  'gold price today in sri lanka',
  'today gold price sri lanka',
  'today gold price in sri lanka',
  'gold price sri lanka',
  'gold price in sri lanka',
  'current gold price sri lanka',
  'latest gold price sri lanka',
  'live gold price sri lanka',
  'gold rate today',
  'gold rate today sri lanka',
  'today gold rate sri lanka',
  'gold rates sri lanka',
  'gold buying price today',
  'gold selling price today',
  'gold buying price sri lanka',
  'gold selling price sri lanka',
  '24k gold price today',
  '24 carat gold price today',
  '24k gold price sri lanka',
  '22k gold price today',
  '22 carat gold price today',
  '22k gold price sri lanka',
  '21k gold price today',
  '21 carat gold price today',
  '18k gold price today',
  '18 carat gold price today',
  'gold price per gram sri lanka',
  'gold price per 8 grams sri lanka',
  '8 gram gold price sri lanka',
  '1 gram gold price sri lanka',
  'gold price calculator sri lanka',
  'gold rate calculator sri lanka',
  'gold price colombo',
  'gold rate colombo',
  'today gold price colombo',
]);
rl_track_event('page_view', 'gold-price-today');
$goldRates = rl_gold_rates();
$updatedLabel = date('F j, Y g:i A');
$updatedAt = rl_latest_gold_rate_updated_at();
if ($updatedAt) {
  $updatedLabel = date('F j, Y g:i A', strtotime($updatedAt));
}

$rate18 = $goldRates[18];
$rate21 = $goldRates[21];
$rate22 = $goldRates[22];
$rate24 = $goldRates[24];
$GLOBALS['rl_social_meta_override'] = [
  'title' => (string) $meta['title'],
  'description' => $metaDescription,
  'url' => rl_absolute_url('gold-price-today'),
  'image' => rl_default_og_image_url(),
  'type' => 'website',
];
$GLOBALS['rl_breadcrumb_schema_override'] = [
  '@context' => 'https://schema.org',
  '@type' => 'BreadcrumbList',
  'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rl_absolute_url('')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Gold Price Today', 'item' => rl_absolute_url('gold-price-today')],
  ],
];
$goldPriceFaqs = [
  ['q' => 'What is the gold price today in Sri Lanka?', 'a' => 'The table shows the latest Ran Lanka reference buying and selling rates for 24K, 22K, 21K and 18K gold per 8 grams. Your final branch offer is confirmed after testing and weighing.'],
  ['q' => 'What is the 22K gold price today in Sri Lanka?', 'a' => 'The current 22K buying rate is shown in the live rate cards and comparison table above. Rates can change with the market, exchange rate, purity and the active branch rate.'],
  ['q' => 'What is the 24K gold price today in Sri Lanka?', 'a' => 'The current 24K reference rate is shown above per 8 grams. Contact Ran Lanka before travelling if you need the latest branch buying rate for your item.'],
  ['q' => 'What is the gold rate today in Sri Lanka?', 'a' => 'Gold rate means the current reference price for a stated purity and weight. This page shows 18K, 21K, 22K and 24K buying and selling rates in Sri Lankan rupees.'],
  ['q' => 'How is gold price calculated in Sri Lanka?', 'a' => 'Reference pricing considers international gold prices, the LKR exchange rate, karat purity, weight and the active buying or selling rate. Stones, solder and non-gold parts can affect a final valuation.'],
  ['q' => 'Is the online gold price final?', 'a' => 'No. Online rates are guidance. The final offer depends on XRF or other purity testing, payable gold weight, condition and the applicable rate when the branch assesses your item.'],
  ['q' => 'Can I sell old gold using today’s gold rate?', 'a' => 'Yes. Bring old jewellery, coins, bars or other eligible gold to a Ran Lanka branch. The team will test, weigh and explain the valuation before you decide.'],
  ['q' => 'Does Ran Lanka Gold offer free gold testing?', 'a' => 'Yes. Ran Lanka provides free gold testing and valuation guidance at its supported branches, with no obligation to accept a quotation.'],
];
$GLOBALS['rl_faq_schema_override'] = [
  '@context' => 'https://schema.org',
  '@type' => 'FAQPage',
  'mainEntity' => array_map(static function (array $faq): array {
    return ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]];
  }, $goldPriceFaqs),
];
$GLOBALS['rl_extra_schema_overrides'] = [
  [
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    '@id' => rl_absolute_url('gold-price-today') . '#webpage',
    'url' => rl_absolute_url('gold-price-today'),
    'name' => (string) $meta['title'],
    'description' => $metaDescription,
    'isPartOf' => ['@id' => 'https://ranlankagold.lk/#website'],
    'about' => ['@id' => 'https://ranlankagold.lk/#organization'],
    'breadcrumb' => ['@id' => rl_absolute_url('gold-price-today') . '#breadcrumb'],
    'inLanguage' => 'en-LK',
  ],
  [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    '@id' => rl_absolute_url('gold-price-today') . '#service',
    'name' => 'Gold price and rate guidance in Sri Lanka',
    'serviceType' => 'Gold rate guidance, gold price calculator and branch valuation support',
    'provider' => ['@id' => 'https://ranlankagold.lk/#organization'],
    'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
    'url' => rl_absolute_url('gold-price-today'),
  ],
  [
    '@context' => 'https://schema.org',
    '@type' => 'LocalBusiness',
    '@id' => rl_absolute_url('bambalapitiya-branch') . '#business',
    'name' => 'Ran Lanka Gold Buyer Head Office',
    'url' => rl_absolute_url('gold-price-today'),
    'telephone' => (string) ($siteSettings['phone_primary'] ?? '+94 71 171 4714'),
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
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($meta['title']); ?></title>
  <meta name="description" content="<?php echo rl_h($metaDescription); ?>">
  <meta name="keywords" content="<?php echo rl_h($metaKeywords); ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <meta name="author" content="Ran Lanka">

  <meta property="og:type" content="website">
  <meta property="og:locale" content="en_LK">
  <meta property="og:site_name" content="Ran Lanka">
  <meta property="og:title" content="<?php echo rl_h($meta['title']); ?>">
  <meta property="og:description" content="<?php echo rl_h($metaDescription); ?>">

  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="<?php echo rl_h($meta['title']); ?>">
  <meta name="twitter:description" content="<?php echo rl_h($metaDescription); ?>">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/goldprice.css?v=<?php echo filemtime(__DIR__ . '/assets/css/goldprice.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<?php $landingPageSlug = 'gold-price-today'; $landingPageKeyword = 'gold price today Sri Lanka'; include __DIR__ . '/includes/landing-conversion.php'; ?></head>
<body class="gold-price-page" data-landing-page="gold-price-today">
  <?php include 'includes/navbar.php'; ?>

  <main>

    <!-- Page Banner -->
    <section class="gp-banner">
      <div class="hero-bg-icons" aria-hidden="true">
        <i class="bi bi-coin icon-coin-1"></i>
        <i class="bi bi-cash-coin icon-coin-2"></i>
        <i class="bi bi-gem icon-coin-3"></i>
        <i class="bi bi-credit-card-2-front icon-coin-4"></i>
        <i class="bi bi-circle icon-coin-5"></i>
      </div>
      <div class="container">
        <div class="gp-banner-content">
          <div class="gp-banner-meta">
            <i class="bi bi-clock-history"></i>
            <span>Updated on: <?php echo rl_h($updatedLabel); ?></span>
          </div>
          <h1>Gold Price Today in Sri Lanka</h1>
          <div class="rl-landing-ctas"><a href="tel:0114544644" data-track-event="call_click" class="btn btn-brand">Call Now</a><a href="https://wa.me/94712714714" data-track-event="whatsapp_click" target="_blank" rel="noopener" class="btn btn-outline-brand">WhatsApp Now</a><a href="#gpCalculator" class="btn btn-outline-brand">Get Gold Rate</a><a href="branches" class="btn btn-outline-brand">Find Nearest Branch</a></div><ul class="rl-landing-trust" aria-label="Trust signals"><li>Free Gold Testing</li><li>Instant Cash Support</li><li>Transparent Weighing</li><li>Registered &amp; Licensed</li><li>Customer Reviews</li></ul>
          <p>
            Check today gold price in Sri Lanka for 24K, 22K, 21K and 18K gold. View buying and selling rates per 8 grams, calculate your gold value, and remember that the final offer depends on XRF testing, payable weight and purity.
          </p>
          <div class="gp-banner-actions">
            <a href="sell-gold" class="btn btn-brand"><i class="bi bi-cash-coin"></i> Sell Gold Today</a>
            <a href="#gpCalculator" class="btn btn-outline-brand"><i class="bi bi-calculator"></i> Calculate Gold Value</a>
            <a href="branches" class="btn btn-outline-brand"><i class="bi bi-geo-alt-fill"></i> Find Nearest Branch</a>
            <a href="<?php echo rl_h(rl_whatsapp_link($siteSettings['whatsapp_number'])); ?>" target="_blank" rel="noopener" class="btn btn-outline-brand"><i class="bi bi-whatsapp"></i> WhatsApp Today Rate</a>
          </div>
        </div>
      </div>
    </section>

    <!-- Live Rate Cards -->
    <section class="gp-rates-section">
      <div class="container">

        <div class="gp-rates-heading">
          <div class="gp-rates-updated">
            <i class="bi bi-broadcast"></i>
            Real Time Updated Gold Prices &nbsp;•&nbsp; Updated on: <?php echo rl_h($updatedLabel); ?>
          </div>
          <h2>Gold Buying Price in Sri Lanka </h2>
          <p>Reference prices per 8 grams. Final valuation at branch after testing.</p>
        </div>

        <div class="gp-rate-grid">
          <?php foreach ($goldRates as $karat => $rate): ?>
            <div class="gp-rate-card">
              <div class="gp-rate-card-icon">
                <i class="bi <?php echo $karat === 24 ? 'bi-coin' : ($karat === 22 ? 'bi-gem' : ($karat === 21 ? 'bi-brightness-high' : 'bi-brightness-low-fill')); ?>"></i>
              </div>
              <span class="gp-rate-card-kt"><?php echo rl_h((string) $karat); ?> KT</span>
              <div class="gp-rate-card-label">Buying Rate · Per 8g</div>
              <div class="gp-rate-card-price"><?php echo rl_h(rl_currency((float) $rate['buying_rate'])); ?></div>
              <div class="gp-rate-card-per"><?php echo rl_h((string) $karat); ?> Karat<?php echo $karat === 24 ? ' Pure Gold' : ' Gold'; ?></div>
            </div>
          <?php endforeach; ?>

        </div>

      </div>
    </section>

    <!-- Rate Table + Calculator -->
    <section class="gp-detail-section">
      <div class="container">
        <div class="gp-detail-shell">

          <!-- Rate Table -->
          <div class="gp-table-card">
            <div class="gp-table-card-header">
              <h3>Buying &amp; Selling Rates</h3>
              <p>Complete rate comparison per 8 grams for all karat types.</p>
            </div>
            <table class="gp-table">
              <thead>
                <tr>
                  <th>Purity</th>
                  <th>Buying Rate</th>
                  <th>Selling Rate</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><span class="gp-kt-badge">24 KT</span></td>
                  <td><span class="gp-buy-price"><?php echo rl_h(rl_currency((float) $rate24['buying_rate'])); ?></span></td>
                  <td><span class="gp-sell-price"><?php echo rl_h(rl_currency((float) $rate24['selling_rate'])); ?></span></td>
                </tr>
                <tr>
                  <td><span class="gp-kt-badge">22 KT</span></td>
                  <td><span class="gp-buy-price"><?php echo rl_h(rl_currency((float) $rate22['buying_rate'])); ?></span></td>
                  <td><span class="gp-sell-price"><?php echo rl_h(rl_currency((float) $rate22['selling_rate'])); ?></span></td>
                </tr>
                <tr>
                  <td><span class="gp-kt-badge">21 KT</span></td>
                  <td><span class="gp-buy-price"><?php echo rl_h(rl_currency((float) $rate21['buying_rate'])); ?></span></td>
                  <td><span class="gp-sell-price"><?php echo rl_h(rl_currency((float) $rate21['selling_rate'])); ?></span></td>
                </tr>
                <tr>
                  <td><span class="gp-kt-badge">18 KT</span></td>
                  <td><span class="gp-buy-price"><?php echo rl_h(rl_currency((float) $rate18['buying_rate'])); ?></span></td>
                  <td><span class="gp-sell-price"><?php echo rl_h(rl_currency((float) $rate18['selling_rate'])); ?></span></td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Gold Calculator -->
          <div class="gp-calc-card">
            <div class="gp-soft-badge">
              <i class="bi bi-calculator"></i> Gold Calculator
            </div>
            <h3>Estimate Your Value</h3>
            <p>Enter a custom karat and weight to estimate buying and selling value based on current 24KT rates.</p>

            <form id="gpCalculator" class="gold-calculator-form" novalidate>
              <label class="gold-field">
                <span>Purity (Custom Karat)</span>
                <input id="gpKaratInput" type="number" min="0" max="24" step="0.1" value="22" placeholder="Enter 0 to 24">
              </label>

              <label class="gold-field">
                <span>Weight</span>
                <div class="gold-input-group">
                  <input id="gpWeightInput" type="number" min="0" step="0.01" value="8" placeholder="Enter weight">
                  <span>g</span>
                </div>
              </label>

              <button type="submit" class="btn btn-brand">Calculate</button>
            </form>

            <div class="gold-result-grid">
              <div class="gold-result-card">
                <span>Buying Value</span>
                <strong id="gpBuyingResult"><?php echo rl_h(rl_currency((float) $rate22['buying_rate'])); ?></strong>
                <small id="gpBuyingHint">Based on 22KT and 8g</small>
              </div>
              <div class="gold-result-card gold-result-card-light">
                <span>Selling Value</span>
                <strong id="gpSellingResult"><?php echo rl_h(rl_currency((float) $rate22['selling_rate'])); ?></strong>
                <small id="gpSellingHint">Based on 22KT and 8g</small>
              </div>
            </div>

            <p id="gpCalcMessage" class="gold-calc-message">Enter valid karat between 0 and 24 and a weight above 0g.</p>
          </div>

          <?php if (false): ?>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Can I sell old gold using today’s gold rate?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. Bring old jewellery, coins, bars or other eligible gold to a Ran Lanka branch. The team will test, weigh and explain the valuation before you decide.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Does Ran Lanka Gold offer free gold testing?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. Ran Lanka provides free gold testing and valuation guidance at its supported branches, with no obligation to accept a quotation.
            </div>
          </div>

          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- About / SEO Section -->
    <section class="gp-about-section">
      <div class="container">
        <div class="gp-about-grid">

          <div class="gp-about-text">
            <h2>Why Trust Ran Lanka for Gold Prices in Sri Lanka?</h2>
            <p>
              Ran Lanka Gem &amp; Jewellery publishes its available buying rates for 18KT, 21KT, 22KT and 24KT gold. Final value is confirmed only after the item is weighed and tested at a branch.
            </p>
            <p>
              Customers can bring gold jewellery, coins, bars, or scrap gold for a clear assessment. The team explains the purity, weight, applicable rate, and offered amount before the customer decides whether to sell.
            </p>
            <ul>
              <li><i class="bi bi-check-circle-fill"></i> No hidden charges – transparent process</li>
              <li><i class="bi bi-check-circle-fill"></i> Free expert gold testing at every branch</li>
              <li><i class="bi bi-check-circle-fill"></i> Instant cash payments or secure bank transfers</li>
              <li><i class="bi bi-check-circle-fill"></i> Over 13 trusted branches across Colombo</li>
              <li><i class="bi bi-check-circle-fill"></i> From January 2026, gold selling also available</li>
            </ul>
            <a href="about" class="btn btn-brand">Learn More About Us</a>
            <a href="gold-buyer-colombo" class="btn btn-outline-brand">Gold Buyer Colombo</a>
          </div>

          <div class="gp-chart-box">
            <i class="bi bi-graph-up-arrow"></i>
            <h4>Current Reference Rates</h4>
            <p>Daily updated buying rates per 8 grams</p>
            <div class="gp-chart-rates">
              <div class="gp-chart-rate-chip">
                <span>18 KT</span>
                <strong><?php echo rl_h(rl_currency((float) $rate18['buying_rate'])); ?></strong>
              </div>
              <div class="gp-chart-rate-chip">
                <span>21 KT</span>
                <strong><?php echo rl_h(rl_currency((float) $rate21['buying_rate'])); ?></strong>
              </div>
              <div class="gp-chart-rate-chip">
                <span>22 KT</span>
                <strong><?php echo rl_h(rl_currency((float) $rate22['buying_rate'])); ?></strong>
              </div>
              <div class="gp-chart-rate-chip">
                <span>24 KT</span>
                <strong><?php echo rl_h(rl_currency((float) $rate24['buying_rate'])); ?></strong>
              </div>
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- Trust and Internal Links -->
    <section class="gp-trust-links-section" aria-labelledby="gp-trust-links-title">
      <div class="container">
        <div class="section-title text-center">
          <h2 id="gp-trust-links-title">A Clearer Way to Check and Sell Gold</h2>
          <p>Free gold testing, transparent weighing, instant cash or bank transfer, and branch support from the trusted Ran Lanka Gold service.</p>
        </div>
        <div class="gp-trust-links-grid">
          <a href="sell-gold"><i class="bi bi-cash-coin"></i><span>Sell gold in Sri Lanka</span></a>
          <a href="cash-for-gold"><i class="bi bi-wallet2"></i><span>Cash for gold</span></a>
          <a href="branches"><i class="bi bi-geo-alt-fill"></i><span>Gold buyer near me</span></a>
          <a href="gold-buyer-colombo"><i class="bi bi-building"></i><span>Gold buyer Colombo</span></a>
          <a href="gold-buyer-dehiwala"><i class="bi bi-pin-map-fill"></i><span>Sell gold Dehiwala</span></a>
          <a href="gold-buyer-negombo"><i class="bi bi-compass-fill"></i><span>Gold buyer Negombo</span></a>
        </div>
      </div>
    </section>

    <!-- FAQ Section -->
    <section id="gold-price-faq" class="gp-faq-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Gold Price FAQ</h2>
          <p>Common questions about gold rates and buying in Sri Lanka.</p>
        </div>

        <div class="gp-faq-list">
          <?php foreach ($goldPriceFaqs as $faq): ?>
            <div class="gp-faq-item">
              <button class="gp-faq-q" type="button" aria-expanded="false" style="background:#d4af37 !important;background-color:#d4af37 !important;background-image:none !important;color:#5a0336 !important;-webkit-text-fill-color:#5a0336 !important;border-color:#a47b12 !important;">
                <?php echo rl_h($faq['q']); ?>
                <i class="bi bi-plus-lg"></i>
              </button>
              <div class="gp-faq-a"><?php echo rl_h($faq['a']); ?></div>
            </div>
          <?php endforeach; ?>
          <?php if (false): ?>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              What is the gold price today in Sri Lanka?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              As of <?php echo rl_h($updatedLabel); ?>, the buying rate for 24KT gold per 8 grams is <?php echo rl_h(rl_currency((float) $rate24['buying_rate'])); ?>. Rates for 22KT, 21KT and 18KT are <?php echo rl_h(rl_currency((float) $rate22['buying_rate'])); ?>, <?php echo rl_h(rl_currency((float) $rate21['buying_rate'])); ?> and <?php echo rl_h(rl_currency((float) $rate18['buying_rate'])); ?> respectively. Prices use the current automatic or manual rate selected by the administrator.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              What is the 22K gold price today in Sri Lanka?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Gold prices in Sri Lanka are calculated based on the international gold spot price (USD/oz), converted to LKR using the current exchange rate, then adjusted per gram or per 8 grams for the specific karat purity. Ran Lanka updates rates automatically or manually according to the active admin setting.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              What is the 24K gold price today in Sri Lanka?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Visit a verified Ran Lanka branch such as Bambalapitiya, Sea Street, Kollupitiya, Nawala, Nugegoda, Dehiwala, Kohuwala or Wellawatte. Your final quotation is based on physical testing, payable gold weight and the applicable published buying rate.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              What is the gold rate today in Sri Lanka?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. All gold testing at Ran Lanka branches is completely free of charge. We use professional testing equipment to determine the exact purity of your gold before providing a fair valuation.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              How is gold price calculated in Sri Lanka?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              After testing and agreeing on the price, payment is made instantly at the branch — either in cash or via secure bank transfer, based on your preference. The entire process typically takes under 30 minutes.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Is the online gold price final?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              The online rate is guidance only. Purity, payable weight, stones, solder and the applicable branch buying rate affect the final quotation.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Can I sell old gold using today’s gold rate?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. Bring old jewellery, coins, bars or other eligible gold to a Ran Lanka branch. The team will test, weigh and explain the valuation before you decide.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Does Ran Lanka Gold offer free gold testing?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. Ran Lanka provides free gold testing and valuation guidance at its supported branches, with no obligation to accept a quotation.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Can I sell old gold using today’s gold rate?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. Bring old jewellery, coins, bars or other eligible gold to a Ran Lanka branch. The team will test, weigh and explain the valuation before you decide.
            </div>
          </div>

          <div class="gp-faq-item">
            <button class="gp-faq-q" type="button">
              Does Ran Lanka Gold offer free gold testing?
              <i class="bi bi-plus-lg"></i>
            </button>
            <div class="gp-faq-a">
              Yes. Ran Lanka provides free gold testing and valuation guidance at its supported branches, with no obligation to accept a quotation.
            </div>
          </div>

          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="gp-cta-section">
      <div class="container">
        <h2>Get the Best Value for Your Gold</h2>
        <p>
          Visit your nearest Ran Lanka branch today for a free gold assessment and instant payment. No obligations.
        </p>
        <div class="gp-cta-buttons">
          <a href="<?php echo rl_h(rl_tel_link($siteSettings['phone_primary'])); ?>" class="btn-cta-call">
            <i class="bi bi-telephone-fill"></i> Call Now
          </a>
          <a href="<?php echo rl_h(rl_whatsapp_link($siteSettings['whatsapp_number'])); ?>" target="_blank" rel="noopener" class="btn-cta-whatsapp">
            <i class="bi bi-whatsapp"></i> WhatsApp
          </a>
          <a href="branches" class="btn-cta-call">
            <i class="bi bi-geo-alt-fill"></i> Find a Branch
          </a>
          <a href="https://www.google.com/maps/dir/?api=1&amp;destination=Ran+Lanka+Gold+Buyer+Head+Office+Bambalapitiya" target="_blank" rel="noopener" class="btn-cta-call">
            <i class="bi bi-map-fill"></i> Directions
          </a>
        </div>
        <p style="margin-top:20px; font-size:12px; color:rgba(255,255,255,0.55);">
          Ran Lanka Gem &amp; Jewellery does not purchase stolen or counterfeit gold.
          Selling stolen or false gold is a criminal act and will be reported to authorities.
        </p>
      </div>
    </section>

  </main>


  <section class="rl-lead-section" id="lead-form"><div class="container rl-lead-grid"><div><span class="section-kicker">Get a quick response</span><h2>Ask about today's gold price</h2><p>Share your details for current-rate, testing and branch guidance.</p><div class="rl-landing-trust-card"><h3>Trusted gold support</h3><ul><li>Free testing and transparent weighing</li><li>Registered and licensed Ran Lanka service</li><li>Customer reviews and nearby branch directions</li></ul></div></div><form method="post" action="#lead-form" class="rl-lead-form"><input type="hidden" name="rl_landing_form" value="1"><?php echo rl_csrf_field(); ?><?php if ($landingPageFormSuccess !== ''): ?><div class="rl-lead-status"><?php echo rl_h($landingPageFormSuccess); ?></div><?php endif; ?><?php if ($landingPageFormError !== ''): ?><div class="rl-lead-status rl-lead-error"><?php echo rl_h($landingPageFormError); ?></div><?php endif; ?><div class="form-grid"><label>Name<input type="text" name="name" required></label><label>Phone<input type="tel" name="phone" required></label><label>City<input type="text" name="city"></label><label>Gold Weight<input type="text" name="gold_weight"></label><label class="full">Message<textarea name="message" rows="3"></textarea></label></div><button class="btn btn-brand" type="submit">Request a Call Back</button></form></div></section>
  <?php include 'includes/footer.php'; ?>
  <nav class="rl-mobile-cta" aria-label="Quick contact"><a href="tel:0114544644" data-track-event="call_click"><i class="bi bi-telephone-fill"></i>Call</a><a href="https://wa.me/94712714714" data-track-event="whatsapp_click" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i>WhatsApp</a><a href="branches" data-track-event="directions_click"><i class="bi bi-geo-alt-fill"></i>Directions</a></nav>

  <script src="assets/js/bootstrap.bundle.min.js"></script>

  <script>
  // Navbar sticky
  window.addEventListener('scroll', function () {
    const navbar = document.querySelector('.custom-navbar');
    if (navbar) {
      navbar.classList.toggle('sticky-active', window.scrollY > 20);
    }
  });

  // Gold price calculator
  (function () {
    const form = document.getElementById('gpCalculator');
    if (!form) return;

    const karatInput  = document.getElementById('gpKaratInput');
    const weightInput = document.getElementById('gpWeightInput');
    const buyResult   = document.getElementById('gpBuyingResult');
    const sellResult  = document.getElementById('gpSellingResult');
    const buyHint     = document.getElementById('gpBuyingHint');
    const sellHint    = document.getElementById('gpSellingHint');
    const msg         = document.getElementById('gpCalcMessage');

    const baseBuy8g  = <?php echo json_encode((float) $rate24['buying_rate']); ?>;
    const baseSell8g = <?php echo json_encode((float) $rate24['selling_rate']); ?>;
    const fmt = new Intl.NumberFormat('en-LK');

    function compute() {
      const k = Number(karatInput.value);
      const w = Number(weightInput.value);

      if (!Number.isFinite(k) || k <= 0 || k > 24) {
        buyResult.textContent  = 'Enter valid karat';
        sellResult.textContent = 'Enter valid karat';
        buyHint.textContent    = 'Purity must be between 0.1 and 24.';
        sellHint.textContent   = 'Purity must be between 0.1 and 24.';
        msg.textContent = 'Enter valid karat (0.1–24) and weight above 0g.';
        return;
      }
      if (!Number.isFinite(w) || w <= 0) {
        buyResult.textContent  = 'Enter valid weight';
        sellResult.textContent = 'Enter valid weight';
        buyHint.textContent    = 'Weight must be above 0g.';
        sellHint.textContent   = 'Weight must be above 0g.';
        msg.textContent = 'Enter valid karat (0.1–24) and weight above 0g.';
        return;
      }

      const p    = k / 24;
      const buy  = (baseBuy8g  / 8) * w * p;
      const sell = (baseSell8g / 8) * w * p;
      const note = 'Based on ' + (k % 1 === 0 ? k : k.toFixed(1)) + 'KT and ' + (w % 1 === 0 ? w : parseFloat(w.toFixed(2))) + 'g';

      buyResult.textContent  = 'LKR ' + fmt.format(Math.round(buy));
      sellResult.textContent = 'LKR ' + fmt.format(Math.round(sell));
      buyHint.textContent    = note;
      sellHint.textContent   = note;
      msg.textContent = 'Reference estimate only. Final value set at branch after assessment.';
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); compute(); });
    karatInput.addEventListener('input', compute);
    weightInput.addEventListener('input', compute);
    compute();
  })();

  // FAQ accordion
  document.querySelectorAll('.gp-faq-q').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const item = this.closest('.gp-faq-item');
      const isOpen = item.classList.contains('open');
      // close all
      document.querySelectorAll('.gp-faq-item.open').forEach(function (el) {
        el.classList.remove('open');
      });
      if (!isOpen) item.classList.add('open');
    });
  });
  </script>
</body>
</html>
