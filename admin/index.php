<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
if (!rl_admin_has_permission('view_dashboard')) {
    header('Location: ' . (rl_admin_has_permission('manage_messages') ? 'invoice-list.php' : 'call-center.php'));
    exit;
}

$db = rl_db();
$dashboardStats = ['invoices' => 0, 'invoice_total' => 0, 'bills' => 0, 'calls_today' => 0, 'callbacks_due' => 0];
if ($db) {
    try {
        $invoiceWhere = rl_admin_is_head_office() ? '' : ' WHERE COALESCE(branch_slug, "head-office") = :branch_slug';
        $invoiceParams = rl_admin_is_head_office() ? [] : ['branch_slug' => rl_admin_branch_slug()];
        $statement = $db->prepare('SELECT COUNT(*) FROM invoices' . $invoiceWhere);
        $statement->execute($invoiceParams);
        $dashboardStats['invoices'] = (int) $statement->fetchColumn();
        $statement = $db->prepare('SELECT COALESCE(SUM(total), 0) FROM invoices' . $invoiceWhere);
        $statement->execute($invoiceParams);
        $dashboardStats['invoice_total'] = (float) $statement->fetchColumn();
        $billWhere = rl_admin_is_head_office() ? '' : ' WHERE COALESCE(branch_slug, "head-office") = :branch_slug';
        $statement = $db->prepare('SELECT COUNT(*) FROM bills' . $billWhere);
        $statement->execute($invoiceParams);
        $dashboardStats['bills'] = (int) $statement->fetchColumn();
    } catch (Throwable $exception) {
        // Optional invoice table may not exist on a fresh installation.
    }
    try {
        $today = date('Y-m-d');
        $statement = $db->prepare('SELECT COUNT(*) FROM call_center_calls WHERE call_date = :today');
        $statement->execute(['today' => $today]);
        $dashboardStats['calls_today'] = (int) $statement->fetchColumn();
        $statement = $db->prepare('SELECT COUNT(*) FROM call_center_calls WHERE callback_status = "pending" AND callback_date IS NOT NULL AND callback_date <= :today');
        $statement->execute(['today' => $today]);
        $dashboardStats['callbacks_due'] = (int) $statement->fetchColumn();
    } catch (Throwable $exception) {
        // Optional call-center tables may not exist on a fresh installation.
    }
}

$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Overview of invoices, customer calls, and follow-up work.';
$activeMenu = 'dashboard';
require __DIR__ . '/partials/top.php';
?>
<style>
.dashboard-welcome{padding:24px;border-radius:18px;background:linear-gradient(135deg,#5a0336,#8b175b);color:#fff;box-shadow:0 14px 32px rgba(90,3,54,.18)}.dashboard-welcome h2{margin:0 0 6px;color:#fff;font-size:24px}.dashboard-welcome p{margin:0;color:rgba(255,255,255,.78)}
.dashboard-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin:20px 0}.dashboard-stat{padding:20px;border:1px solid #eadde4;border-radius:16px;background:#fff;box-shadow:0 8px 22px rgba(76,20,49,.07)}.dashboard-stat span{display:block;color:#806a76;font-size:12px;text-transform:uppercase;letter-spacing:.06em}.dashboard-stat strong{display:block;margin-top:8px;color:#5a0336;font-size:27px}.dashboard-stat small{color:#8b7180}
.dashboard-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.dashboard-action{display:flex;align-items:center;gap:14px;padding:18px;border:1px solid #eadde4;border-radius:16px;background:#fff;color:#5a0336;text-decoration:none;box-shadow:0 8px 22px rgba(76,20,49,.06)}.dashboard-action:hover{color:#7a0649;border-color:#d8b43f;transform:translateY(-2px)}.dashboard-action i{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;background:#f7e7ef;color:#7a0649;font-size:20px}.dashboard-action strong{display:block}.dashboard-action small{display:block;margin-top:3px;color:#806a76}@media(max-width:900px){.dashboard-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-actions{grid-template-columns:1fr 1fr}}@media(max-width:575px){.dashboard-stat-grid,.dashboard-actions{grid-template-columns:1fr}.dashboard-welcome{padding:20px}}
</style>
<section class="dashboard-welcome"><h2><?php echo rl_admin_is_head_office() ? 'Welcome to the Ran Lanka Admin Dashboard' : 'Welcome to the Branch Dashboard'; ?></h2><p><?php echo rl_admin_is_head_office() ? 'View the complete Head Office and branch operation.' : 'View only this branch\'s invoices and bills.'; ?></p></section>
<section class="dashboard-stat-grid" aria-label="Dashboard summary"><div class="dashboard-stat"><span>Saved invoices</span><strong><?php echo number_format($dashboardStats['invoices']); ?></strong><small>This branch only</small></div><div class="dashboard-stat"><span>Invoice value</span><strong>LKR <?php echo number_format($dashboardStats['invoice_total'], 2); ?></strong><small>This branch only</small></div><?php if (rl_admin_is_head_office()): ?><div class="dashboard-stat"><span>Calls today</span><strong><?php echo number_format($dashboardStats['calls_today']); ?></strong><small>Recorded in Call Center</small></div><div class="dashboard-stat"><span>Callbacks due</span><strong><?php echo number_format($dashboardStats['callbacks_due']); ?></strong><small>Pending customer follow-ups</small></div><?php else: ?><div class="dashboard-stat"><span>Saved bills</span><strong><?php echo number_format($dashboardStats['bills']); ?></strong><small>This branch only</small></div><?php endif; ?></section>
<section class="admin-section-card"><div class="admin-section-head"><div><h2>Quick Actions</h2><p><?php echo rl_admin_is_head_office() ? 'Open the main admin tools directly.' : 'Open this branch\'s document tools.'; ?></p></div></div><div class="dashboard-actions"><?php if (rl_admin_has_permission('manage_messages')): ?><a class="dashboard-action" href="invoice-list.php"><i class="bi bi-list-ul"></i><span><strong>Invoice List</strong><small>Search invoices as you type</small></span></a><a class="dashboard-action" href="invoices.php"><i class="bi bi-plus-circle"></i><span><strong>Create Invoice</strong><small>Make a new customer invoice</small></span></a><a class="dashboard-action" href="bills.php"><i class="bi bi-receipt"></i><span><strong>Bills</strong><small>View this branch\'s bills</small></span></a><a class="dashboard-action" href="gold-testing-reports.php"><i class="bi bi-patch-check"></i><span><strong>Testing Reports</strong><small>Issue branch testing reports</small></span></a><?php endif; ?><?php if (rl_admin_is_head_office()): ?><a class="dashboard-action" href="call-center.php"><i class="bi bi-headset"></i><span><strong>Call Center</strong><small>Record calls and follow-ups</small></span></a><?php endif; ?></div></section>
<?php require __DIR__ . '/partials/bottom.php'; exit; ?>

// The admin entry point must never render the public homepage.
if (!rl_admin_user()) {
  header('Location: login.php');
  exit;
}
header('Location: ' . (rl_admin_has_permission('manage_messages') ? 'invoice-list.php' : 'call-center.php'));
exit;

$siteSettings = rl_site_settings();
$meta = rl_page_meta(
  'index',
  'Gold Rate Today Sri Lanka | Sell Gold, Buy Gold & Gold Buyer',
  'Check live gold rate today in Sri Lanka for 24K, 22K, 21K and 18K. Ran Lanka helps customers sell gold, buy gold, value old gold, broken gold jewellery and get cash for gold with XRF testing.'
);
$metaTitle = trim((string) ($meta['title'] ?? ''));
$metaDescription = trim((string) ($meta['description'] ?? ''));
$weakHomeTitles = [
  'Ran Lanka |  Gold Buyer Near Me',
  'Ran Lanka | Gold Buyer Near Me',
  'Gold Buy Colombo | Sell Gold for Best Rates | Ran Lanka',
  'Best Gold Buyer in Colombo & Sri Lanka | Ran Lanka',
  'Sell your old gold - Best buying rate | Ran Lanka',
];
if ($metaTitle === '' || in_array($metaTitle, $weakHomeTitles, true) || stripos($metaTitle, 'gold rate today') === false) {
  $metaTitle = 'Gold Rate Today Sri Lanka | Sell Gold, Buy Gold & Gold Buyer';
}
if ($metaDescription === '' || stripos($metaDescription, 'live gold rate today') === false) {
  $metaDescription = 'Check live gold rate today in Sri Lanka for 24K, 22K, 21K and 18K. Ran Lanka helps customers sell gold, buy gold, value old gold, broken gold jewellery and get cash for gold with XRF testing.';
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
  'best gold buyer near me',
  'best gold buyers colombo',
  'largest gold buyer network',
]);
$homeContent = rl_page_contents('home');
$homeHeroTitle = trim((string) ($homeContent['hero_title'] ?? ''));
if ($homeHeroTitle === '' || preg_match('/\b(?:no\.?\s*1|number\s*one|#1)\b/i', $homeHeroTitle)) {
  $homeHeroTitle = 'Trusted Gold Buyer in Sri Lanka';
}
rl_track_event('page_view', 'index');
$homeReviews = rl_reviews(3, true);
$homeReviews = array_values(array_filter($homeReviews, static function (array $review): bool {
  return !preg_match('/^Customer\s*\d*$/i', trim((string) ($review['reviewer_name'] ?? '')));
}));
$hotDeals = array_values(rl_active_deals());
$firstDealEnd = !empty($hotDeals[0]['end_at']) ? date(DATE_ATOM, strtotime((string) $hotDeals[0]['end_at'])) : '';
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
$homePhysicalBranchCount = 17;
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
$GLOBALS['rl_social_meta_override'] = [
  'title' => $metaTitle,
  'description' => $metaDescription,
  'url' => rl_absolute_url(''),
  'image' => rl_default_og_image_url(),
  'type' => 'website',
];
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base href="../">
  <?php include __DIR__ . '/../includes/pwa-head.php'; ?>
  <title><?php echo rl_h($metaTitle); ?></title>
  <meta name="description" content="<?php echo rl_h($metaDescription); ?>">
  <meta name="keywords" content="<?php echo rl_h($metaKeywords); ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <meta name="author" content="Ran Lanka">

  <meta property="og:type" content="website">
  <meta property="og:locale" content="en_LK">
  <meta property="og:site_name" content="Ran Lanka">
  <meta property="og:title" content="<?php echo rl_h($metaTitle); ?>">
  <meta property="og:description" content="<?php echo rl_h($metaDescription); ?>">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo rl_h($metaTitle); ?>">
  <meta name="twitter:description" content="<?php echo rl_h($metaDescription); ?>">

  <!-- Fetch the actual LCP image before non-critical page assets. -->
  <link rel="preload" as="image" href="assets/images/branches/IMG_8753-hero.webp" type="image/webp" fetchpriority="high">
  <link rel="preload" as="font" href="assets/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" type="font/woff2" crossorigin>
  <link rel="dns-prefetch" href="https://www.google-analytics.com">
  
  <!-- Layout CSS is render-blocking intentionally: applying mobile rules or icon
       metrics after first paint causes measurable layout shift. -->
  <link rel="stylesheet" href="assets/css/bootstrap.min.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/bootstrap.min.css'); ?>">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/index.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/index.css'); ?>">
  <?php if (!empty($GLOBALS['rl_home_v2_preview'])): ?>
  <link rel="stylesheet" href="assets/css/index-v2.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/index-v2.css'); ?>">
  <?php endif; ?>
  
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css?v=<?php echo filemtime(__DIR__ . '/../assets/bootstrap-icons/bootstrap-icons.min.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/responsive.css'); ?>">
  <!-- Gallery styling is below the fold and remains non-critical. -->
  <link rel="stylesheet" href="assets/css/cert-gallery.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/cert-gallery.css'); ?>" media="print" onload="this.media='all'">
  
  <!-- Fallback for browsers without JS -->
  <noscript>
    <link rel="stylesheet" href="assets/css/cert-gallery.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/cert-gallery.css'); ?>">
  </noscript>

</head>
<body<?php echo !empty($GLOBALS['rl_home_v2_preview']) ? ' class="v2-body v2-full-home"' : ''; ?>>
  <?php include __DIR__ . '/../includes/navbar.php'; ?>
  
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
              <span class="hero-badge">Trusted • Secure • Professional</span>
              <h1><?php echo rl_h($homeHeroTitle); ?></h1>
              <p>
                <?php echo rl_h($homeContent['hero_subtitle'] ?? 'Sell your gold with confidence through fair pricing, free testing, quick payment, and a professional customer experience.'); ?>
              </p>
              <div class="hero-live-rate-box" aria-label="Live gold rate today in Sri Lanka">
                <span>Live gold rate today in Sri Lanka</span>
                <strong>24K buying: LKR <?php echo rl_fmt_rate($rate24['buying_rate']); ?> / 8g</strong>
                <strong>22K buying: LKR <?php echo rl_fmt_rate($rate22['buying_rate']); ?> / 8g</strong>
                <small>Check our live rate today before you sell gold, sell old gold, value broken gold jewellery, get cash for gold, or buy gold. Updated <?php echo rl_h($goldRateUpdatedLabel); ?> with Ran Lanka buying and selling rate guidance.</small>
              </div>
              <div class="hero-buttons">
                <a href="contact" class="btn btn-brand">Get Started</a>
                <a href="gold-price-today" class="btn btn-outline-brand">Today Gold Rate</a>
              </div>
            </div>

            <div id="indexBranchCarousel" class="index-branch-carousel">
              <div class="carousel-inner">
                <div class="carousel-item is-active">
                  <a href="bambalapitiya-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8753-hero.webp" class="d-block w-100" alt="Bambalapitiya Head Office on Bauddhaloka Mawatha" width="880" height="760" fetchpriority="high" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Bambalapitiya Head Office</strong>
                      <span>Bauddhaloka Mawatha, Colombo 04</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="sea-street-branch" class="index-branch-slide-link">
                    <img src="assets/images/banners/branch-placeholder-hero.webp" class="d-block w-100" alt="Sea Street Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Sea Street Branch</strong>
                      <span>Sea Street, Pettah, Colombo 11</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="kollupitiya-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8742-hero.webp" class="d-block w-100" alt="Kollupitiya Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Kollupitiya Branch</strong>
                      <span>Galle Road, Colombo 03</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="rajagiriya-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8733-hero.webp" class="d-block w-100" alt="Rajagiriya Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Rajagiriya Branch</strong>
                      <span>Rajagiriya</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="nawala-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8727-hero.webp" class="d-block w-100" alt="Nawala Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Nawala Branch</strong>
                      <span>Nawala Road, Kotte</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="kohuwala-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8719-hero.webp" class="d-block w-100" alt="Kohuwala Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Kohuwala Branch</strong>
                      <span>Dutugemunu Street, Kohuwala</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="dehiwala-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8682-hero.webp" class="d-block w-100" alt="Dehiwala Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Dehiwala Branch</strong>
                      <span>Galle Road, Dehiwala</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="nugegoda-branch" class="index-branch-slide-link">
                    <img src="assets/images/banners/branch-placeholder-hero.webp" class="d-block w-100" alt="Nugegoda Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Nugegoda Branch</strong>
                      <span>High Level Road, Nugegoda</span>
                    </div>
                  </a>
                </div>

               

                <div class="carousel-item">
                  <a href="wellawatte-branch" class="index-branch-slide-link">
                    <img src="assets/images/branches/IMG_8746-hero.webp" class="d-block w-100" alt="Wellawatte Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Wellawatte Branch</strong>
                      <span>Galle Road, Colombo 06</span>
                    </div>
                  </a>
                </div>

                <div class="carousel-item">
                  <a href="bandaragama-branch" class="index-branch-slide-link">
                    <img src="assets/images/banners/branch-placeholder-hero.webp" class="d-block w-100" alt="Bandaragama Branch" width="880" height="760" loading="lazy" decoding="async">
                    <div class="index-branch-detail">
                      <strong>Bandaragama Branch</strong>
                      <span>Marawa Atulugama Rd, Bandaragama 12530</span>
                    </div>
                  </a>
                </div>

              </div>
            </div>
          </div>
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

    <!-- Gold Live Rate -->
    <section class="gold-rate-section">
      <div class="container">
        <div class="gold-rate-shell">
          <div class="gold-rate-board">
            <?php
            ?>
            <div class="gold-rate-heading">
              <span class="gold-rate-badge">Updated on <?php echo rl_h($goldRateUpdatedLabel); ?></span>
              <h2>Live Gold Rate Today in Sri Lanka</h2>
              <p>Check the live rate today before you sell gold or buy gold. We show today gold price, 24K gold rate, 22K gold rate, 916 gold rate, gold buying rate and gold selling rate per 8g, so you can estimate cash for gold, old gold and broken gold jewellery value before visiting a branch.</p>
            </div>

           

            <div class="gold-rate-table-wrap">
              <div class="gold-rate-table-head gold-rate-table-row">
                <span>Purity</span>
                <span>Buying</span>
                <span>Selling</span>
              </div>
              <div class="gold-rate-table-row">
                <span class="purity-tag">24KT</span>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate24['buying_rate']; ?>">LKR <?php echo rl_fmt_rate($rate24['buying_rate']); ?></strong>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate24['selling_rate']; ?>">LKR <?php echo rl_fmt_rate($rate24['selling_rate']); ?></strong>
              </div>
              <div class="gold-rate-table-row">
                <span class="purity-tag">22KT</span>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate22['buying_rate']; ?>">LKR <?php echo rl_fmt_rate($rate22['buying_rate']); ?></strong>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate22['selling_rate']; ?>">LKR <?php echo rl_fmt_rate($rate22['selling_rate']); ?></strong>
              </div>
              <div class="gold-rate-table-row">
                <span class="purity-tag">21KT</span>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate21['buying_rate']; ?>">LKR <?php echo rl_fmt_rate($rate21['buying_rate']); ?></strong>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate21['selling_rate']; ?>">LKR <?php echo rl_fmt_rate($rate21['selling_rate']); ?></strong>
              </div>
              <div class="gold-rate-table-row">
                <span class="purity-tag">18KT</span>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate18['buying_rate']; ?>">LKR <?php echo rl_fmt_rate($rate18['buying_rate']); ?></strong>
                <strong class="live-gold-rate" data-base-rate="<?php echo (int) $rate18['selling_rate']; ?>">LKR <?php echo rl_fmt_rate($rate18['selling_rate']); ?></strong>
              </div>
            </div>

             <div class="gold-rate-highlights">
              <div class="gold-rate-highlight">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Live market aligned</span>
              </div>
              <div class="gold-rate-highlight">
                <i class="bi bi-shield-check"></i>
                <span>Transparent buying and selling</span>
              </div>
              <div class="gold-rate-highlight">
                <i class="bi bi-lightning-charge"></i>
                <span>Fast same-day valuation</span>
              </div>
            </div>

            <p class="gold-rate-note">Tell us your karat and weight, or check the live rate today on this page before visiting. Ran Lanka uses current buying and selling rate guidance with XRF testing, digital weighing and transparent valuation for customers who want to sell gold, buy gold, sell old gold, value broken gold, or get cash for gold. From January 2026, Ran Lanka Gem and Jewellery (Pvt) Ltd offers gold selling services in addition to gold buying. All gold sales include VAT and are conducted in compliance with Sri Lankan legal and regulatory requirements.</p>
          </div>

          <aside class="gold-calculator-card">
            <div class="gold-calculator-top">
              <span class="gold-rate-badge gold-rate-badge-soft">Gold Calculator</span>
              <h3>Estimate your value</h3>
              <p>Enter a custom karat and weight to estimate buying and selling value based on current 24KT rates.</p>
              <div class="gold-image-help">
                <button type="button" class="gold-image-inline-trigger" id="goldImageHelpToggle" aria-expanded="false" aria-controls="goldImageHelpPanel">Need a more accurate estimate?</button>
                <div class="gold-image-help-panel" id="goldImageHelpPanel" hidden>
                  <p class="gold-image-help-text">Send your jewellery photos on WhatsApp with a note. We usually respond within <strong>30 minutes</strong>.</p>
                  <button type="button" class="btn btn-outline-brand gold-image-trigger" id="goldImagePopupOpen">
                    <i class="bi bi-whatsapp"></i>
                    Open Image Send Form
                  </button>
                </div>
              </div>
            </div>

            <form id="goldRateCalculator" class="gold-calculator-form" novalidate onsubmit="return false;"
              data-buying="<?php echo (int) $rate24['buying_rate']; ?>"
              data-selling="<?php echo (int) $rate24['selling_rate']; ?>">
              <label class="gold-field">
                <span>Metal</span>
                <select id="goldMetalType">
                  <option value="gold" selected>Gold</option>
                </select>
              </label>

              <label class="gold-field">
                <span>Purity (Custom Karat)</span>
                <input id="goldKaratInput" type="number" min="0" max="24" step="0.1" value="22" placeholder="Enter 0 to 24">
              </label>

              <label class="gold-field">
                <span>Weight</span>
                <div class="gold-input-group">
                  <input id="goldWeightInput" type="number" min="0" step="0.01" value="8" placeholder="Enter weight">
                  <span>g</span>
                </div>
              </label>

              <button type="button" class="btn btn-brand" id="goldCalcBtn">Calculate</button>
            </form>

            <div class="gold-result-grid">
              <div class="gold-result-card">
                <span>Buying Value</span>
                <strong id="goldBuyingResult">LKR 357,500</strong>
                <small id="goldBuyingHint">Based on 22KT and 8g</small>
              </div>
              <div class="gold-result-card gold-result-card-light">
                <span>Selling Value</span>
                <strong id="goldSellingResult">LKR 366,667</strong>
                <small id="goldSellingHint">Based on 22KT and 8g</small>
              </div>
            </div>

            <p id="goldCalcMessage" class="gold-calc-message">Enter valid karat between 0 and 24 and a weight above 0g.</p>
          </aside>

          <div class="gold-image-modal" id="goldImageModal" aria-hidden="true" inert data-wa="94712714714">
            <div class="gold-image-modal-backdrop" data-close-gold-image-modal="true"></div>
            <div class="gold-image-modal-dialog" role="dialog" aria-modal="true" aria-label="Send jewellery images on WhatsApp">
              <button type="button" class="gold-image-modal-close" id="goldImageModalClose" aria-label="Close image sending popup">
                <i class="bi bi-x-lg"></i>
              </button>
              <h4>Send Jewellery Images</h4>
              <p class="gold-image-modal-intro">Add your note, choose jewellery photos, then tap the button below. Your phone share list will open — select <strong>WhatsApp</strong> to share the note and images together to <strong>+94 71 271 4714</strong>.</p>
              <p class="gold-image-response-time">Expected response time: <strong id="goldImageCountdown">30:00</strong></p>

              <label class="gold-image-field" for="goldImageNote">Note for our team</label>
              <textarea id="goldImageNote" rows="3" placeholder="Example: 22KT chain, about 15g, need today price."></textarea>

              <label class="gold-image-field" for="goldImageFiles">Select jewellery images</label>
              <input id="goldImageFiles" type="file" accept="image/*" multiple>
              <small class="gold-image-file-hint" id="goldImageFileHint">No images selected yet.</small>

              <div class="gold-image-actions">
                <button type="button" class="btn btn-outline-brand" id="goldImageCancelBtn">Cancel</button>
                <button type="button" class="btn btn-brand" id="goldImageSendBtn">Share to WhatsApp</button>
              </div>
              <p class="gold-image-send-note" id="goldImageSendNote">Tip: Tap <strong>Share to WhatsApp</strong>, then choose WhatsApp from the share list.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="valuation-guide-section" aria-labelledby="valuationGuideTitle">
      <div class="container valuation-guide-grid">
        <div class="valuation-guide-heading"><span class="section-kicker">At the valuation desk</span><h2 id="valuationGuideTitle">See what determines your gold offer</h2><p>Your quotation should be understandable before you decide. Our team checks the item, confirms the measurable details, and explains the result with no obligation to sell.</p><a href="services#testing-explained" class="valuation-guide-link">Explore testing and valuation <span aria-hidden="true">&rarr;</span></a></div>
        <div class="valuation-guide-steps">
          <article><span>01</span><div><h3>Purity is checked</h3><p>Professional testing helps identify the gold purity instead of relying on appearance alone.</p></div></article>
          <article><span>02</span><div><h3>Weight is shown</h3><p>The item is weighed and any stones or non-gold parts affecting payable weight are explained.</p></div></article>
          <article><span>03</span><div><h3>The rate is applied</h3><p>Verified purity and payable gold weight are considered against the applicable buying rate.</p></div></article>
          <article><span>04</span><div><h3>You choose</h3><p>Review the final quotation and proceed only when you are comfortable with the offer.</p></div></article>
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
          <div class="about-company-details" aria-label="Ran Lanka company details">
            <div class="about-company-details-heading">
              <span class="about-company-eyebrow"><i class="bi bi-shield-check" aria-hidden="true"></i> Verified company details</span>
              <h3>Ran Lanka Gem &amp; Jewellery (Pvt) Ltd</h3>
              <p>A trusted Sri Lankan gold buying company built on transparent valuation, professional service, and customer confidence.</p>
            </div>
            <div class="about-company-detail-list">
              <div class="about-company-detail-item"><i class="bi bi-building" aria-hidden="true"></i><span><small>Company registration</small><strong>PV00232215</strong></span></div>
              <div class="about-company-detail-item"><i class="bi bi-award" aria-hidden="true"></i><span><small>NGJA licence</small><strong>NGJA NO CB9957</strong></span></div>
              <div class="about-company-detail-item"><i class="bi bi-calendar-check" aria-hidden="true"></i><span><small>Established</small><strong>1986 - 40+ years of trust</strong></span></div>
            </div>
            <a href="about" class="about-company-details-link">View company profile <span aria-hidden="true">&rarr;</span></a>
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
                <img src="assets/images/IMG_7120.png" alt="Ran Lanka CEO seated at his office desk" class="ceo-voice-photo" id="ceoVoicePhoto" width="3024" height="4032" loading="lazy" decoding="async">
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
          <h2 id="ceoMessageDetailsTitle">A family legacy built on trust, value and service</h2>
          <p>Continuing a family legacy across generations is an honour. Ran Lanka is built on honest communication, transparent valuation and attentive customer care.</p>
          <p>Our team supports customers with careful testing, clear quotations and professional service when they choose to sell eligible gold.</p>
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
          <img src="assets/images/IMG_7120.png" alt="Ran Lanka CEO seated at his office desk" class="ceo-image-lightbox-photo" id="ceoLightboxPhoto" width="3024" height="4032" loading="lazy" decoding="async">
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
            <img src="assets/images/IMG_0251-480.webp" alt="" class="cert-person-circle-img" width="480" height="640" loading="lazy" decoding="async">
          </div>
          <p>Internationally certified expertise in gemology recognised by the International Gemological Institute.</p>
        </div>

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
    </section>

    <!-- Certificate Lightbox -->
    <div class="cert-lightbox" id="certLightbox" aria-hidden="true" inert>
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
            <h3>Valuation</h3>
            <p>Get fair and transparent gold price instantly.</p>
          </div>

          <div class="process-box">
            <div class="process-step-no">4</div>
            <h3>Payment</h3>
            <p>Receive your payment quickly and securely.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Promo -->
   <section class="promo-section">
  <div class="container">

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
          <p>Professional diamond evaluation and best price.</p>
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

  </div>
</section>

    <!-- Services -->
    <section class="services-section home-services-section" id="home-services">
      <div class="container">
        <div class="section-title text-center">
          <h2>Our Services</h2>
          <p>Professional services designed for customer trust and convenience.</p>
        </div>

        <div class="service-row">
          <div class="service-box">
            <div class="service-icon"><i class="bi bi-gem"></i></div>
            <h3>Gold Buying</h3>
            <p>Trusted and professional gold buying service.</p>
          </div>

          <div class="service-box">
            <div class="service-icon"><i class="bi bi-shield-check"></i></div>
            <h3>Gold Valuation</h3>
            <p>Fair checking and transparent valuation process.</p>
          </div>

          <div class="service-box">
            <div class="service-icon"><i class="bi bi-geo"></i></div>
            <h3>Branch Support</h3>
            <p>Friendly service and guidance in every branch.</p>
          </div>

          <div class="service-box">
            <div class="service-icon"><i class="bi bi-headset"></i></div>
            <h3>Customer Care</h3>
            <p>Fast support and trusted customer assistance.</p>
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
            <div class="home-city-seo-grid">
              <?php foreach ($homeBranchLinks as $homeBranchLink): ?>
                <a href="<?php echo rl_h($homeBranchLink['url']); ?>"><?php echo rl_h('Sell Gold ' . $homeBranchLink['label']); ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Experience -->
    <section class="experience-section">
      <div class="container">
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
            <div class="stat-counter" data-target="10" data-suffix="K+">10K+</div>
            <p>Happy Customers</p>
          </div>

          <div class="experience-box">
            <div class="stat-counter" data-target="100" data-suffix="%">100%</div>
            <p>Trusted Service</p>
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
            <img src="assets/images/Ramsan-team.webp" alt="Team Member 2" width="320" height="315" loading="lazy" decoding="async">
            <h3>Ramsan Haneef</h3>
            <span class="team-position">Nawala Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Irshad-team.webp" alt="Team Member 3" width="261" height="320" loading="lazy" decoding="async">
            <h3>Irshad Haneef</h3>
            <span class="team-position">Kohuwala Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Ifthikar-team.webp" alt="Team Member 4" width="290" height="320" loading="lazy" decoding="async">
            <h3>Ifthikar Haneef</h3>
            <span class="team-position">Dehiwala Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Inamul-team.webp" alt="Team Member 5" width="320" height="294" loading="lazy" decoding="async">
            <h3>Inamul Hassan</h3>
            <span class="team-position">Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/Hussain-team.webp" alt="Team Member 6" width="249" height="320" loading="lazy" decoding="async">
            <h3>Hussain Sally</h3>
            <span class="team-position">Customer Relations Executive</span>
          </div>

          <div class="team-box">
            <img src="assets/images/mohamed-team.webp" alt="Team Member 7" width="240" height="320" loading="lazy" decoding="async">
            <h3>M.H Mohamed</h3>
            <span class="team-position">Wellawatta Branch Director</span>
          </div>

          <div class="team-box">
            <img src="assets/images/M.P.M-team.webp" alt="Team Member 8" width="320" height="296" loading="lazy" decoding="async">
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

    <!-- Social Connect -->
    <section class="facebook-preview-section">
      <div class="container">
        <div class="social-professional-panel">
          <div class="social-professional-copy">
            <span class="social-professional-kicker">Official Channels</span>
            <h2>Follow &amp; Connect With Us</h2>
            <p>Stay close to Ran Lanka for trusted gold updates, service announcements, branch news, and fast customer support.</p>
          </div>

          <nav class="social-professional-actions" aria-label="Ran Lanka social links">
            <a href="https://www.facebook.com/ranlankagold.lk" target="_blank" rel="noopener" class="social-professional-card social-professional-card-facebook" data-track="facebook_follow">
              <span class="social-professional-icon"><i class="bi bi-facebook"></i></span>
              <span class="social-professional-text">
                <strong>Facebook</strong>
                <small>Latest offers, updates, and announcements</small>
              </span>
              <span class="social-professional-cta">Follow</span>
            </a>
            <a href="<?php echo rl_whatsapp_link(rl_setting('whatsapp_number','94712714714')); ?>" target="_blank" rel="noopener" class="social-professional-card social-professional-card-whatsapp" data-track="whatsapp_channel">
              <span class="social-professional-icon"><i class="bi bi-whatsapp"></i></span>
              <span class="social-professional-text">
                <strong>WhatsApp</strong>
                <small>Quick support and gold selling guidance</small>
              </span>
              <span class="social-professional-cta">Connect</span>
            </a>
          </nav>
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

    <!-- Highlight -->

  </main>

  <?php if ($hotDeals): ?>
  <aside class="hot-deal-popup" id="hotDealPopup" data-end="<?php echo rl_h($firstDealEnd); ?>" data-wa="<?php echo rl_h((string) ($siteSettings['whatsapp_number'] ?? '94712714714')); ?>" aria-live="polite" aria-label="Hot deal popup">
    <button type="button" class="hot-deal-close" id="hotDealClose" aria-label="Cancel hot deal popup">
      <i class="bi bi-x-circle"></i>
      Cancel
    </button>

    <div class="hot-deal-cards-container" id="hotDealCardsContainer">
      <?php foreach ($hotDeals as $index => $deal): ?>
        <div class="hot-deal-card <?php echo $index === 0 ? 'hot-deal-card-active' : ''; ?>" data-deal-id="<?php echo $index + 1; ?>" data-end="<?php echo !empty($deal['end_at']) ? rl_h(date(DATE_ATOM, strtotime((string) $deal['end_at']))) : ''; ?>">
          <span class="hot-deal-badge"><i class="bi bi-fire"></i> Hot Deal</span>
          <h3><?php echo rl_h($deal['title']); ?></h3>
          <p><?php echo rl_h($deal['short_description']); ?></p>

          <div class="hot-deal-media">
            <?php
              $dealImagePath = (string) $deal['image_path'] === 'assets/images/about/about-home.jpg'
                ? 'assets/images/about/about-home-768.webp'
                : (string) $deal['image_path'];
              $dealCardCandidate = preg_replace('/\.[^.\/]+$/', '-card.webp', $dealImagePath);
              if (is_string($dealCardCandidate) && is_file(__DIR__ . '/' . ltrim($dealCardCandidate, '/'))) {
                $dealImagePath = $dealCardCandidate;
              }
            ?>
            <img src="<?php echo rl_h($dealImagePath); ?>" alt="<?php echo rl_h($deal['title']); ?>" loading="lazy" decoding="async">
          </div>

          <ul class="hot-deal-points">
            <li><i class="bi bi-check-circle-fill"></i> <?php echo rl_h($deal['point_one']); ?></li>
            <li><i class="bi bi-check-circle-fill"></i> <?php echo rl_h($deal['point_two']); ?></li>
            <li><i class="bi bi-check-circle-fill"></i> <?php echo rl_h($deal['point_three']); ?></li>
          </ul>

          <div class="hot-deal-timer deal-timer" role="timer" aria-live="polite">
            <div><strong class="timer-hours">00</strong><span>Hours</span></div>
            <div><strong class="timer-minutes">00</strong><span>Minutes</span></div>
            <div><strong class="timer-seconds">00</strong><span>Seconds</span></div>
          </div>

          <a
            href="<?php echo rl_h(rl_whatsapp_link($siteSettings['whatsapp_number'], (string) $deal['whatsapp_message'])); ?>"
            class="hot-deal-whatsapp"
            target="_blank"
            rel="noopener noreferrer"
          >
            <i class="bi bi-whatsapp"></i>
            Connect on WhatsApp
          </a>

          <small class="hot-deal-note">Offer valid until countdown ends.</small>
        </div>
      <?php endforeach; ?>
    </div>

      <!-- Mobile manual slide popup message -->
      <div id="hotDealManualSlideMsg" class="hot-deal-manual-msg">
        <span><i class="bi bi-hand-index-thumb"></i> Slide to see more deals!</span>
      </div>

    <!-- Deal Navigation Indicators -->
    <div class="hot-deal-indicators" id="hotDealIndicators">
      <?php foreach ($hotDeals as $index => $deal): ?>
        <button class="hot-deal-indicator <?php echo $index === 0 ? 'is-active' : ''; ?>" data-deal="<?php echo $index + 1; ?>" aria-label="Show deal <?php echo $index + 1; ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>"></button>
      <?php endforeach; ?>
    </div>
  </aside>

  <button type="button" class="hot-deal-launcher is-visible" id="hotDealLauncher" aria-label="Show hot deal popup">
    <i class="bi bi-fire"></i>
    <span class="hot-deal-launcher-label">Hot Deal</span>
  </button>
  <?php else: ?>
  <section class="container py-3" aria-live="polite">
    <div class="alert alert-warning text-center mb-3">
      <strong>Hot deals are not available right now.</strong> Please check back soon.
    </div>
  </section>
  <?php endif; ?>

  <!-- Footer -->
  <?php include __DIR__ . '/../includes/footer.php'; ?>

  <script src="assets/js/main.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/main.js'); ?>" defer></script>
  
  <script<?php echo rl_csp_nonce_attr(); ?>>
  // Hot Deal manual slide popup message (mobile only)
  // Hot Deal manual slide popup message (all devices)
  document.addEventListener('DOMContentLoaded', function () {
    var msg = document.getElementById('hotDealManualSlideMsg');
    if (!msg) return;
    if (window.sessionStorage.getItem('hotDealManualMsgShown')) {
      msg.style.display = 'none';
      return;
    }
    msg.style.display = 'block';
    setTimeout(function () {
      msg.style.opacity = '1';
      setTimeout(function () {
        msg.style.opacity = '0';
        setTimeout(function () { msg.style.display = 'none'; }, 600);
      }, 3200);
    }, 400);
    window.sessionStorage.setItem('hotDealManualMsgShown', '1');
  });

  // Hot Deal manual slide (touch, mouse drag, and indicator click)
  document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('hotDealCardsContainer');
    var cards = container ? container.querySelectorAll('.hot-deal-card') : [];
    var indicators = document.getElementById('hotDealIndicators')?.querySelectorAll('.hot-deal-indicator') || [];
    var current = 0;
    if (!container || cards.length < 2) return;

    // Indicator click
    indicators.forEach(function(btn, idx) {
      btn.addEventListener('click', function() {
        showCard(idx);
      });
    });

    // Touch events for mobile
    var startX = 0, endX = 0;
    container.addEventListener('touchstart', function(e) {
      startX = e.touches[0].clientX;
    });
    container.addEventListener('touchmove', function(e) {
      endX = e.touches[0].clientX;
    });
    container.addEventListener('touchend', function() {
      var diff = endX - startX;
      if (Math.abs(diff) > 40) {
        if (diff < 0) showCard((current + 1) % cards.length);
        else showCard((current - 1 + cards.length) % cards.length);
      }
      startX = endX = 0;
    });

    // Mouse drag for desktop
    var mouseDown = false, mouseStartX = 0, mouseEndX = 0;
    container.addEventListener('mousedown', function(e) {
      mouseDown = true;
      mouseStartX = e.clientX;
    });
    container.addEventListener('mousemove', function(e) {
      if (!mouseDown) return;
      mouseEndX = e.clientX;
    });
    container.addEventListener('mouseup', function(e) {
      if (!mouseDown) return;
      var diff = mouseEndX - mouseStartX;
      if (Math.abs(diff) > 40) {
        if (diff < 0) showCard((current + 1) % cards.length);
        else showCard((current - 1 + cards.length) % cards.length);
      }
      mouseDown = false;
      mouseStartX = mouseEndX = 0;
    });
    container.addEventListener('mouseleave', function() {
      mouseDown = false;
      mouseStartX = mouseEndX = 0;
    });

    function showCard(idx) {
      cards[current].classList.remove('hot-deal-card-active');
      indicators[current]?.classList.remove('is-active');
      cards[idx].classList.add('hot-deal-card-active');
      indicators[idx]?.classList.add('is-active');
      current = idx;
    }
  });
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

  // Branch hero slider: show one branch card at a time and auto-loop
  const branchCarouselEl = document.getElementById('indexBranchCarousel');
  if (branchCarouselEl) {
    const branchItems = branchCarouselEl.querySelectorAll('.carousel-item');
    if (branchItems.length > 1) {
      let activeIndex = 0;
      let branchCarouselTimer = null;
      const advanceBranchSlide = function () {
        if (document.hidden) return;
        branchItems[activeIndex].classList.remove('is-active');
        activeIndex = (activeIndex + 1) % branchItems.length;
        branchItems[activeIndex].classList.add('is-active');
      };
      // Keep the initial LCP image stable. Autoplay begins only after the
      // initial load/performance measurement has comfortably completed.
      window.addEventListener('load', function () {
        window.setTimeout(function () {
          branchCarouselTimer = window.setInterval(advanceBranchSlide, 5000);
        }, 12000);
      }, { once: true });
    }
  }

  // CEO image popup
  (function () {
    const trigger = document.getElementById('ceoPhotoTrigger');
    const lightbox = document.getElementById('ceoImageLightbox');
    const closeBtn = document.getElementById('ceoLightboxClose');
    if (!trigger || !lightbox || !closeBtn) return;

    const openPopup = function () {
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
      lightbox.removeAttribute('inert');
      document.body.classList.add('lightbox-open');
    };

    const closePopup = function () {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
      lightbox.setAttribute('inert', '');
      document.body.classList.remove('lightbox-open');
    };

    trigger.addEventListener('click', openPopup);
    closeBtn.addEventListener('click', closePopup);
    lightbox.addEventListener('click', function (event) {
      if (event.target && event.target.getAttribute('data-close-lightbox') === 'true') {
        closePopup();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && lightbox.classList.contains('is-open')) {
        closePopup();
      }
    });
  })();

  // Visual live ticker: only the last three displayed digits move.
  (function () {
    var cells = document.querySelectorAll('.live-gold-rate');
    if (!cells.length) return;

    var formatter = new Intl.NumberFormat('en-LK');
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    cells.forEach(function (cell) {
      var baseRate = parseInt(cell.getAttribute('data-base-rate'), 10);
      if (!baseRate) return;
      cell.setAttribute('data-prefix', String(Math.floor(baseRate / 1000) * 1000));
      cell.setAttribute('data-live-suffix', String(baseRate % 1000));
    });

    window.setInterval(function () {
      cells.forEach(function (cell) {
        var prefix = parseInt(cell.getAttribute('data-prefix'), 10);
        var oldSuffix = parseInt(cell.getAttribute('data-live-suffix'), 10) || 0;
        var direction = Math.random() >= 0.5 ? 1 : -1;
        var step = (Math.floor(Math.random() * 9) + 1) * 10;
        var nextSuffix = oldSuffix + (direction * step);

        if (nextSuffix < 0 || nextSuffix > 999) {
          nextSuffix = oldSuffix - (direction * step);
        }
        if (nextSuffix < 0 || nextSuffix > 999 || nextSuffix === oldSuffix) {
          nextSuffix = Math.min(999, Math.max(0, oldSuffix + (oldSuffix < 500 ? step : -step)));
        }

        var nextRate = prefix + nextSuffix;
        cell.classList.remove('is-rate-up', 'is-rate-down', 'is-rate-moving');
        if (!reduceMotion) void cell.offsetWidth;
        cell.classList.add(nextSuffix > oldSuffix ? 'is-rate-up' : 'is-rate-down');
        if (!reduceMotion) cell.classList.add('is-rate-moving');
        cell.setAttribute('data-live-suffix', String(nextSuffix));
        cell.textContent = 'LKR ' + formatter.format(nextRate);
      });
    }, 2600);
  })();

  // Gold rate calculator
  (function () {
    const form = document.getElementById('goldRateCalculator');
    if (!form) return;

    const karatInput = document.getElementById('goldKaratInput');
    const weightInput = document.getElementById('goldWeightInput');
    const buyingResult = document.getElementById('goldBuyingResult');
    const sellingResult = document.getElementById('goldSellingResult');
    const buyingHint = document.getElementById('goldBuyingHint');
    const sellingHint = document.getElementById('goldSellingHint');
    const message = document.getElementById('goldCalcMessage');

    const baseBuyingPer8g = parseInt(form.dataset.buying, 10) || <?php echo (int) $rate24['buying_rate']; ?> || 372000;
    const baseSellingPer8g = parseInt(form.dataset.selling, 10) || <?php echo (int) $rate24['selling_rate']; ?> || 392000;
    const formatter = new Intl.NumberFormat('en-LK');

    const renderResult = function () {
      const karat = Number(karatInput.value);
      const weight = Number(weightInput.value);

      if (!Number.isFinite(karat) || karat <= 0 || karat > 24) {
        buyingResult.textContent = 'Enter valid karat';
        sellingResult.textContent = 'Enter valid karat';
        buyingHint.textContent = 'Purity must be between 0.1 and 24.';
        sellingHint.textContent = 'Purity must be between 0.1 and 24.';
        message.textContent = 'Enter valid karat between 0 and 24 and a weight above 0g.';
        return;
      }

      if (!Number.isFinite(weight) || weight <= 0) {
        buyingResult.textContent = 'Enter valid weight';
        sellingResult.textContent = 'Enter valid weight';
        buyingHint.textContent = 'Weight must be above 0g.';
        sellingHint.textContent = 'Weight must be above 0g.';
        message.textContent = 'Enter valid karat between 0 and 24 and a weight above 0g.';
        return;
      }

      const purityFactor = karat / 24;
      const buyingValue = (baseBuyingPer8g / 8) * weight * purityFactor;
      const sellingValue = (baseSellingPer8g / 8) * weight * purityFactor;
      const summaryText = 'Based on ' + karat.toFixed(1).replace(/\.0$/, '') + 'KT and ' + weight.toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1') + 'g';

      buyingResult.textContent = 'LKR ' + formatter.format(Math.round(buyingValue));
      sellingResult.textContent = 'LKR ' + formatter.format(Math.round(sellingValue));
      buyingHint.textContent = summaryText;
      sellingHint.textContent = summaryText;
      message.textContent = 'Reference estimate only. Final value depends on item condition, testing, and current branch verification.';
      var resultGrid = document.querySelector('.gold-result-grid');
      if (resultGrid) resultGrid.classList.add('is-visible');
    };

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      renderResult();
    });

    var calcBtn = document.getElementById('goldCalcBtn');
    if (calcBtn) calcBtn.addEventListener('click', renderResult);

    karatInput.addEventListener('input', renderResult);
    karatInput.addEventListener('change', renderResult);
    weightInput.addEventListener('input', renderResult);
    weightInput.addEventListener('change', renderResult);
  })();

  // Gold image WhatsApp popup
  (function () {
    const helpToggle = document.getElementById('goldImageHelpToggle');
    const helpPanel = document.getElementById('goldImageHelpPanel');
    const popup = document.getElementById('goldImageModal');
    const openBtn = document.getElementById('goldImagePopupOpen');
    const closeBtn = document.getElementById('goldImageModalClose');
    const cancelBtn = document.getElementById('goldImageCancelBtn');
    const sendBtn = document.getElementById('goldImageSendBtn');
    const noteInput = document.getElementById('goldImageNote');
    const fileInput = document.getElementById('goldImageFiles');
    const fileHint = document.getElementById('goldImageFileHint');
    const countdownEl = document.getElementById('goldImageCountdown');
    const sendNote = document.getElementById('goldImageSendNote');

    if (!helpToggle || !helpPanel || !popup || !openBtn || !closeBtn || !cancelBtn || !sendBtn || !noteInput || !fileInput || !fileHint || !countdownEl || !sendNote) return;
    const toggleHelpPanel = function () {
      const isOpen = !helpPanel.hasAttribute('hidden');
      if (isOpen) {
        helpPanel.setAttribute('hidden', 'hidden');
        helpToggle.setAttribute('aria-expanded', 'false');
        return;
      }
      helpPanel.removeAttribute('hidden');
      helpToggle.setAttribute('aria-expanded', 'true');
    };


    const whatsappRaw = String(popup.getAttribute('data-wa') || '94712714714');
    const whatsappNumber = whatsappRaw.replace(/[^0-9]/g, '') || '94712714714';
    const countdownSeconds = 30 * 60;
    let timeLeft = countdownSeconds;
    let timer = null;

    const formatCountdown = function (seconds) {
      const minutes = Math.floor(seconds / 60);
      const remain = seconds % 60;
      return String(minutes).padStart(2, '0') + ':' + String(remain).padStart(2, '0');
    };

    const updateCountdown = function () {
      countdownEl.textContent = formatCountdown(timeLeft);
    };

    const startCountdown = function () {
      if (timer) window.clearInterval(timer);
      timeLeft = countdownSeconds;
      updateCountdown();
      timer = window.setInterval(function () {
        if (timeLeft <= 0) {
          window.clearInterval(timer);
          timer = null;
          return;
        }
        timeLeft -= 1;
        updateCountdown();
      }, 1000);
    };

    const updateFileHint = function () {
      const files = Array.from(fileInput.files || []);
      if (!files.length) {
        fileHint.textContent = 'No images selected yet.';
        return;
      }
      const names = files.slice(0, 3).map(function (file) { return file.name; }).join(', ');
      fileHint.textContent = files.length + ' image(s) selected: ' + names + (files.length > 3 ? ' ...' : '');
    };

    const buildWhatsappMessage = function () {
      const note = String(noteInput.value || '').trim();
      const files = Array.from(fileInput.files || []);
      const fileNames = files.slice(0, 5).map(function (file) { return file.name; });

      let message = 'Hi Ran Lanka, I need a jewellery valuation estimate.';
      if (note !== '') {
        message += '\nNote: ' + note;
      }
      if (files.length > 0) {
        message += '\nSelected image(s): ' + fileNames.join(', ');
      }
      message += '\nPlease respond within about 30 minutes if possible.';
      message += '\nPlease check the jewellery images I shared.';

      return message;
    };

    const buildWhatsappLink = function (messageText) {
      const finalMessage = String(messageText || buildWhatsappMessage());
      return 'https://wa.me/' + encodeURIComponent(whatsappNumber) + '?text=' + encodeURIComponent(finalMessage);
    };

    const openPopup = function () {
      popup.classList.add('is-open');
      popup.setAttribute('aria-hidden', 'false');
      popup.removeAttribute('inert');
      document.body.classList.add('gold-image-modal-open');
      sendNote.innerHTML = '📱 Add your note and images, then tap <strong>Share to WhatsApp</strong> and choose WhatsApp from the list.';
      updateFileHint();
      startCountdown();
    };

    const closePopup = function () {
      popup.classList.remove('is-open');
      popup.setAttribute('aria-hidden', 'true');
      popup.setAttribute('inert', '');
      document.body.classList.remove('gold-image-modal-open');
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    };

    helpToggle.addEventListener('click', toggleHelpPanel);
    openBtn.addEventListener('click', openPopup);
    closeBtn.addEventListener('click', closePopup);
    cancelBtn.addEventListener('click', closePopup);
    fileInput.addEventListener('change', updateFileHint);

    popup.addEventListener('click', function (event) {
      const target = event.target;
      if (target && target.getAttribute('data-close-gold-image-modal') === 'true') {
        closePopup();
      }
    });

    sendBtn.addEventListener('click', async function () {
      const files = Array.from(fileInput.files || []);
      const message = buildWhatsappMessage();

      if (navigator.share && navigator.canShare) {
        const sharePayload = {
          title: 'Ran Lanka Jewellery Estimate',
          text: message,
          files: files,
        };

        let canShareFiles = false;
        try {
          canShareFiles = navigator.canShare(sharePayload);
        } catch (error) {
          canShareFiles = false;
        }

        if (canShareFiles) {
          try {
            await navigator.share(sharePayload);
            sendNote.innerHTML = '✅ Share sheet opened successfully.<br>📱 Select <strong>WhatsApp</strong> from the list to send your note and ' + files.length + ' image(s).';
            return;
          } catch (error) {
            if (error && error.name === 'AbortError') {
              sendNote.innerHTML = 'Share cancelled. Tap <strong>Share to WhatsApp</strong> again, then select WhatsApp from the list.';
              return;
            }
          }
        }
      }

      const whatsappLink = buildWhatsappLink(message);
      window.open(whatsappLink, '_blank', 'noopener');
      if (files.length > 0) {
        sendNote.innerHTML = 'Your browser does not support file sharing here.<br>✅ WhatsApp opened with your note.<br>📝 Attach your ' + files.length + ' image(s) manually in WhatsApp after it opens.';
      } else {
        sendNote.innerHTML = '✅ WhatsApp opened with your note. You can send it directly now.';
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && popup.classList.contains('is-open')) {
        closePopup();
      }
    });
  })();

  // Stat counter animation
  (function () {
    const counters = document.querySelectorAll('.stat-counter');
    if (!counters.length) return;

    const animateCounter = function (el) {
      const target = Number(el.getAttribute('data-target') || '0');
      const suffix = el.getAttribute('data-suffix') || '';
      const duration = 1400;
      const startTime = performance.now();

      const update = function (now) {
        const progress = Math.min((now - startTime) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = Math.round(target * eased);
        el.textContent = value + suffix;
        if (progress < 1) requestAnimationFrame(update);
      };

      requestAnimationFrame(update);
    };

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        animateCounter(entry.target);
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.45 });

    counters.forEach(function (counter) {
      observer.observe(counter);
    });
  })();

  // Team small-box slideshow
  (function () {
    const slider = document.getElementById('teamShowcaseSlider');
    const prevBtn = document.getElementById('teamSliderPrev');
    const nextBtn = document.getElementById('teamSliderNext');
    if (!slider) return;

    const cards = slider.querySelectorAll('.team-box');
    if (cards.length < 2) return;

    let timer = null;

    const getStep = function () {
      const firstCard = slider.firstElementChild;
      if (!firstCard) return 0;

      const sliderStyle = window.getComputedStyle(slider);
      const rawGap = parseFloat(sliderStyle.columnGap || sliderStyle.gap || '0');
      const gap = Number.isFinite(rawGap) ? rawGap : 0;
      return firstCard.getBoundingClientRect().width + gap;
    };

    const stop = function () {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    };

    const goNext = function () {
      const step = getStep();
      if (!step) return;
      const end = slider.scrollWidth - slider.clientWidth;
      slider.scrollTo({left: slider.scrollLeft >= end - 4 ? 0 : slider.scrollLeft + step, behavior:'smooth'});
    };

    const goPrev = function () {
      const step = getStep();
      if (!step) return;
      const end = slider.scrollWidth - slider.clientWidth;
      slider.scrollTo({left: slider.scrollLeft <= 4 ? end : slider.scrollLeft - step, behavior:'smooth'});
    };

    const start = function () {
      stop();
      timer = setInterval(goNext, 3200);
    };

    const handlePrev = function () {
      goPrev();
      start();
    };

    const handleNext = function () {
      goNext();
      start();
    };

    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    slider.addEventListener('touchstart', stop, { passive: true });
    slider.addEventListener('touchend', start, { passive: true });

    if (prevBtn) {
      prevBtn.addEventListener('click', handlePrev);
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', handleNext);
    }

    start();
  })();

  // Mobile shortcut ticker auto-slide
  (function () {
    const slider = document.querySelector('.subpages-mobile-only .subpages-wrap');
    if (!slider) return;

    const cards = Array.from(slider.querySelectorAll('.circle-link'));
    if (cards.length < 2) return;

    let timer = null;
    let resumeTimer = null;
    let activeIndex = 0;

    const isMobileView = function () {
      return window.matchMedia('(max-width: 991px)').matches;
    };

    const getStep = function () {
      const firstCard = slider.querySelector('.circle-link');
      if (!firstCard) return 0;

      const rawGap = parseFloat(window.getComputedStyle(slider).columnGap || window.getComputedStyle(slider).gap || '0');
      const gap = Number.isFinite(rawGap) ? rawGap : 0;
      return firstCard.getBoundingClientRect().width + gap;
    };

    const setActive = function (index) {
      activeIndex = ((index % cards.length) + cards.length) % cards.length;
      cards.forEach(function (card, cardIndex) {
        card.classList.toggle('is-ticker-active', cardIndex === activeIndex);
      });
    };

    const scrollToIndex = function (index, smooth) {
      if (!isMobileView()) return;

      const step = getStep();
      if (!step) return;

      setActive(index);
      slider.scrollTo({
        left: Math.max(0, activeIndex * step),
        behavior: smooth ? 'smooth' : 'auto'
      });
    };

    const syncActiveFromScroll = function () {
      const step = getStep();
      if (!step) return;
      setActive(Math.round(slider.scrollLeft / step));
    };

    const goNext = function () {
      if (!isMobileView()) return;
      const nextIndex = activeIndex >= cards.length - 1 ? 0 : activeIndex + 1;
      scrollToIndex(nextIndex, true);
    };

    const start = function () {
      if (timer) clearInterval(timer);
      if (!isMobileView()) return;

      timer = setInterval(goNext, 2000);
    };

    const stop = function () {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
      if (resumeTimer) {
        clearTimeout(resumeTimer);
        resumeTimer = null;
      }
    };

    const pauseThenResume = function () {
      stop();
      resumeTimer = setTimeout(start, 2400);
    };

    slider.addEventListener('touchstart', stop, { passive: true });
    slider.addEventListener('touchend', pauseThenResume, { passive: true });
    slider.addEventListener('pointerdown', stop, { passive: true });
    slider.addEventListener('pointerup', pauseThenResume, { passive: true });
    slider.addEventListener('scroll', function () {
      if (!isMobileView()) return;
      window.requestAnimationFrame(syncActiveFromScroll);
    }, { passive: true });

    window.addEventListener('resize', function () {
      stop();
      scrollToIndex(activeIndex, false);
      start();
    });

    setActive(0);
    start();
  })();

  // Process boxes auto-slide on mobile only
  (function () {
    const processRow = document.querySelector('.process-row');
    if (!processRow) return;

    const processCards = processRow.querySelectorAll('.process-box');
    if (processCards.length < 2) return;

    let processTimer = null;

    const isMobileView = function () {
      return window.matchMedia('(max-width: 767px)').matches;
    };

    const getStep = function () {
      const firstCard = processRow.querySelector('.process-box');
      if (!firstCard) return 0;

      const rawGap = parseFloat(window.getComputedStyle(processRow).columnGap || window.getComputedStyle(processRow).gap || '0');
      const gap = Number.isFinite(rawGap) ? rawGap : 0;
      return firstCard.getBoundingClientRect().width + gap;
    };

    const goNext = function () {
      if (!isMobileView()) return;

      const step = getStep();
      if (!step) return;

      const maxScrollLeft = processRow.scrollWidth - processRow.clientWidth;
      const currentLeft = processRow.scrollLeft;

      if (currentLeft >= maxScrollLeft - 2) {
        processRow.scrollTo({ left: 0, behavior: 'smooth' });
        return;
      }

      const nextLeft = Math.min(currentLeft + step, maxScrollLeft);
      processRow.scrollTo({ left: nextLeft, behavior: 'smooth' });
    };

    const start = function () {
      if (processTimer) clearInterval(processTimer);
      if (!isMobileView()) return;

      processTimer = setInterval(goNext, 2400);
    };

    const stop = function () {
      if (processTimer) {
        clearInterval(processTimer);
        processTimer = null;
      }
    };

    processRow.addEventListener('touchstart', stop, { passive: true });
    processRow.addEventListener('touchend', start, { passive: true });
    processRow.addEventListener('mouseenter', stop);
    processRow.addEventListener('mouseleave', start);
    window.addEventListener('resize', start);

    start();
  })();

  // Reviews auto-slide on mobile only
  (function () {
    const reviewRow = document.querySelector('.home-reviews-section .review-row');
    if (!reviewRow) return;

    const reviewCards = reviewRow.querySelectorAll('.review-box');
    if (reviewCards.length < 2) return;

    let reviewTimer = null;

    const isMobileView = function () {
      return window.matchMedia('(max-width: 767px)').matches;
    };

    const getStep = function () {
      const firstCard = reviewRow.querySelector('.review-box');
      if (!firstCard) return 0;

      const styles = window.getComputedStyle(reviewRow);
      const rawGap = parseFloat(styles.columnGap || styles.gap || '0');
      const gap = Number.isFinite(rawGap) ? rawGap : 0;
      return firstCard.getBoundingClientRect().width + gap;
    };

    const goNext = function () {
      if (!isMobileView()) return;

      const step = getStep();
      if (!step) return;

      const maxScrollLeft = reviewRow.scrollWidth - reviewRow.clientWidth;
      const currentLeft = reviewRow.scrollLeft;

      if (currentLeft >= maxScrollLeft - 2) {
        reviewRow.scrollTo({ left: 0, behavior: 'smooth' });
        return;
      }

      const nextLeft = Math.min(currentLeft + step, maxScrollLeft);
      reviewRow.scrollTo({ left: nextLeft, behavior: 'smooth' });
    };

    const start = function () {
      if (reviewTimer) clearInterval(reviewTimer);
      if (!isMobileView()) return;

      reviewTimer = setInterval(goNext, 2600);
    };

    const stop = function () {
      if (reviewTimer) {
        clearInterval(reviewTimer);
        reviewTimer = null;
      }
    };

    reviewRow.addEventListener('touchstart', stop, { passive: true });
    reviewRow.addEventListener('touchend', start, { passive: true });
    reviewRow.addEventListener('mouseenter', stop);
    reviewRow.addEventListener('mouseleave', start);
    window.addEventListener('resize', start);

    start();
  })();

  // Hot deal side popup with countdown and WhatsApp action
  (function () {
    const popup = document.getElementById('hotDealPopup');
    const closeBtn = document.getElementById('hotDealClose');
    const launcherBtn = document.getElementById('hotDealLauncher');
    const cardsContainer = document.getElementById('hotDealCardsContainer');
    const indicatorsContainer = document.getElementById('hotDealIndicators');

    if (!popup || !closeBtn || !launcherBtn || !cardsContainer || !indicatorsContainer) return;

    const whatsappRaw = String(popup.getAttribute('data-wa') || '94712714714');
    const whatsappNumber = whatsappRaw.replace(/[^0-9]/g, '') || '94712714714';

    const cards = Array.from(cardsContainer.querySelectorAll('.hot-deal-card'));
    const indicators = Array.from(indicatorsContainer.querySelectorAll('.hot-deal-indicator'));

    let currentDealId = 1;
    let autoSlideTimer = null;
    const autoSlideDelay = 4500;

    const switchDeal = function (dealId) {
      cards.forEach(card => {
        card.classList.remove('hot-deal-card-active');
      });

      indicators.forEach(indicator => {
        indicator.classList.remove('is-active');
        indicator.setAttribute('aria-pressed', 'false');
      });

      const activeCard = cardsContainer.querySelector(`[data-deal-id="${dealId}"]`);
      const activeIndicator = indicatorsContainer.querySelector(`[data-deal="${dealId}"]`);

      if (activeCard) {
        activeCard.classList.add('hot-deal-card-active');
      }

      if (activeIndicator) {
        activeIndicator.classList.add('is-active');
        activeIndicator.setAttribute('aria-pressed', 'true');
      }

      currentDealId = dealId;
    };

    const switchToNextDeal = function () {
      const totalDeals = cards.length;
      if (totalDeals < 2) return;
      const nextDealId = currentDealId >= totalDeals ? 1 : currentDealId + 1;
      switchDeal(nextDealId);
    };

    const stopAutoSlide = function () {
      if (autoSlideTimer) {
        window.clearInterval(autoSlideTimer);
        autoSlideTimer = null;
      }
    };

    const buildWhatsappLink = function (message) {
      return 'https://wa.me/' + encodeURIComponent(whatsappNumber) + '?text=' + encodeURIComponent(message);
    };

    const getDealMessage = function (card) {
      const title = (card.querySelector('h3')?.textContent || '').trim();
      const description = (card.querySelector('p')?.textContent || '').trim();
      const imageSrc = card.querySelector('.hot-deal-media img')?.getAttribute('src') || '';
      const imageUrl = imageSrc ? new URL(imageSrc, window.location.href).href : '';
      const points = Array.from(card.querySelectorAll('.hot-deal-points li')).map(function (li) {
        return (li.textContent || '').trim().replace(/^\s*•?\s*/, '');
      }).filter(Boolean);

      let message = 'Hi Ran Lanka, I am interested in this hot deal.';
      if (title) message += '\nDeal: ' + title;
      if (description) message += '\nDetails: ' + description;
      if (points.length) message += '\nHighlights:\n- ' + points.join('\n- ');
      if (imageUrl) message += '\nDeal image: ' + imageUrl;
      return message;
    };

    const tryShareDealImage = async function (card, message) {
      if (!navigator.share || !navigator.canShare) {
        return false;
      }

      const imageEl = card.querySelector('.hot-deal-media img');
      if (!imageEl) {
        return false;
      }

      const imageSrc = imageEl.getAttribute('src') || imageEl.src;
      if (!imageSrc) {
        return false;
      }

      try {
        const imageUrl = new URL(imageSrc, window.location.href).href;
        const response = await fetch(imageUrl, { credentials: 'same-origin' });
        if (!response.ok) {
          return false;
        }

        const blob = await response.blob();
        const match = /\.([a-zA-Z0-9]+)(?:$|\?)/.exec(imageUrl);
        const ext = match ? match[1].toLowerCase() : 'jpg';
        const dealId = card.getAttribute('data-deal-id') || String(Date.now());
        const mimeType = blob.type || (ext === 'png' ? 'image/png' : ext === 'webp' ? 'image/webp' : 'image/jpeg');
        const file = new File([blob], 'hot-deal-' + dealId + '.' + ext, { type: mimeType });

        const payload = {
          title: 'Ran Lanka Hot Deal',
          text: message,
          files: [file]
        };

        if (!navigator.canShare(payload)) {
          return false;
        }

        await navigator.share(payload);
        return true;
      } catch (error) {
        if (error && error.name === 'AbortError') {
          return true;
        }
        return false;
      }
    };

    const startAutoSlide = function () {
      stopAutoSlide();
      if (!popup.classList.contains('is-open') || popup.classList.contains('is-ended') || cards.length < 2) return;
      autoSlideTimer = window.setInterval(switchToNextDeal, autoSlideDelay);
    };

    cards.forEach(function (card) {
      const whatsappBtn = card.querySelector('.hot-deal-whatsapp');
      if (!whatsappBtn) return;

      whatsappBtn.addEventListener('click', async function (event) {
        event.preventDefault();
        const message = getDealMessage(card);
        const shared = await tryShareDealImage(card, message);
        if (!shared) {
          window.open(buildWhatsappLink(message), '_blank', 'noopener');
        }
      });
    });

    const setTimeForCard = function (card, hours, minutes, seconds) {
      const timer = card.querySelector('.deal-timer');
      if (!timer) return;

      const hoursEl = timer.querySelector('.timer-hours');
      const minutesEl = timer.querySelector('.timer-minutes');
      const secondsEl = timer.querySelector('.timer-seconds');

      if (hoursEl) hoursEl.textContent = String(hours).padStart(2, '0');
      if (minutesEl) minutesEl.textContent = String(minutes).padStart(2, '0');
      if (secondsEl) secondsEl.textContent = String(seconds).padStart(2, '0');
    };

    const markCardEnded = function (card) {
      if (card.classList.contains('is-ended')) return;

      card.classList.add('is-ended');
      setTimeForCard(card, 0, 0, 0);

      const whatsappBtn = card.querySelector('.hot-deal-whatsapp');
      const note = card.querySelector('.hot-deal-note');

      if (whatsappBtn) {
        whatsappBtn.classList.remove('is-disabled');
        whatsappBtn.setAttribute('aria-disabled', 'false');
      }

      if (note) {
        note.textContent = 'This hot deal has ended. Contact us on WhatsApp for the next offer.';
      }
    };

    const tickCard = function (card) {
      const endText = card.getAttribute('data-end');
      const endTime = endText ? new Date(endText).getTime() : NaN;

      if (!Number.isFinite(endTime)) {
        markCardEnded(card);
        return true;
      }

      const distance = endTime - Date.now();
      if (distance <= 0) {
        markCardEnded(card);
        return true;
      }

      const totalHours = Math.floor(distance / (1000 * 60 * 60));
      const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
      const seconds = Math.floor((distance % (1000 * 60)) / 1000);
      setTimeForCard(card, totalHours, minutes, seconds);
      // Error suppressed for backend use
      return;
    };

    const tickAllCards = function () {
      let activeDeals = 0;

      cards.forEach(card => {
        if (!tickCard(card)) {
          activeDeals += 1;
        }
      });

      if (activeDeals === 0) {
        popup.classList.add('is-ended');
        stopAutoSlide();
        return true;
      }

      popup.classList.remove('is-ended');
      return;
    };

    const shouldOpenFromQuery = (new URLSearchParams(window.location.search)).get('hot_deal') === '1';

    if (shouldOpenFromQuery) {
      popup.classList.add('is-open');
      launcherBtn.classList.remove('is-visible');
    } else {
      popup.classList.remove('is-open');
      launcherBtn.classList.add('is-visible');
    }

    closeBtn.addEventListener('click', function () {
      popup.classList.remove('is-open');
      launcherBtn.classList.add('is-visible');
      stopAutoSlide();
    });

    launcherBtn.addEventListener('click', function () {
      popup.classList.add('is-open');
      launcherBtn.classList.remove('is-visible');
      startAutoSlide();
    });

    // Deal indicator clicks using event delegation
    indicatorsContainer.addEventListener('click', function (e) {
      if (e.target.classList.contains('hot-deal-indicator')) {
        const dealId = parseInt(e.target.getAttribute('data-deal'), 10);
        if (Number.isFinite(dealId)) {
          switchDeal(dealId);
          startAutoSlide();
        }
      }
    });

    popup.addEventListener('mouseenter', stopAutoSlide);
    popup.addEventListener('mouseleave', startAutoSlide);
    popup.addEventListener('focusin', stopAutoSlide);
    popup.addEventListener('focusout', startAutoSlide);

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        stopAutoSlide();
      } else {
        startAutoSlide();
      }
    });

    if (tickAllCards()) return;
    const timer = window.setInterval(function () {
      if (tickAllCards()) {
        window.clearInterval(timer);
        stopAutoSlide();
      }
    }, 1000);

    if (popup.classList.contains('is-open')) {
      startAutoSlide();
    }
  })();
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
      lightbox.setAttribute('inert', '');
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
</body>
</html>









