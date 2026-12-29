<?php
require_once __DIR__ . '/includes/app.php';
$settings = rl_site_settings();
$phone = (string) ($settings['phone_primary'] ?? '0114 544 644');
$whatsapp = (string) ($settings['whatsapp_number'] ?? $phone);
rl_track_event('page_view', 'door-to-door-service');
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Door to Door Gold Service Sri Lanka | Ran Lanka</title>
  <meta name="description" content="Request Ran Lanka door-to-door service guidance for eligible gold, diamonds, silver and luxury watches. Call first to confirm location availability, documents and safe next steps.">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/seo-service.css?v=<?php echo filemtime(__DIR__ . '/assets/css/seo-service.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link rel="stylesheet" href="assets/css/door-to-door-service.css?v=<?php echo filemtime(__DIR__ . '/assets/css/door-to-door-service.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style id="door-service-maroon-critical">
    body.door-service-page main > .door-service-hero,
    html body.door-service-page .door-service-hero {
      background: #ffffff !important;
      background-color: #ffffff !important;
      background-image: none !important;
      border: 2px solid #760039 !important;
    }
    body.door-service-page .door-service-hero h1,
    body.door-service-page .door-service-hero p {
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
    }
    body.door-service-page .door-service-hero-card h2,
    body.door-service-page .door-service-hero-card p {
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
    }
  </style>
</head>
<body class="door-service-page">
<?php include __DIR__ . '/includes/navbar.php'; ?>

<main id="main-content">
  <section class="door-service-hero" style="background:#ffffff !important;background-color:#ffffff !important;background-image:none !important;border:2px solid #760039 !important;">
  <div class="hero-bg-icons" aria-hidden="true">
    <i class="bi bi-coin icon-coin-1"></i>
    <i class="bi bi-cash-coin icon-coin-2"></i>
    <i class="bi bi-gem icon-coin-3"></i>
    <i class="bi bi-credit-card-2-front icon-coin-4"></i>
    <i class="bi bi-circle icon-coin-5"></i>
  </div>

    <div class="container">
      <div class="door-service-hero-grid">
        <div class="door-service-hero-copy">
          <span class="page-badge">Door to Door Service</span>
          <h1 style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Door to door gold service with Ran Lanka</h1>
          <p style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Customers can request doorstep guidance for eligible gold, diamonds, silver and selected luxury watches. Call first so our team can confirm availability, location coverage and required documents before arranging the safest next step.</p>
          <div class="door-service-actions">
            <a class="btn btn-brand" href="tel:<?php echo rl_h(preg_replace('/[^0-9+]/', '', $phone)); ?>">Call <?php echo rl_h($phone); ?></a>
            <a class="btn btn-outline-light-custom" href="<?php echo rl_h(rl_whatsapp_link($whatsapp, 'I want to request door to door service.')); ?>" target="_blank" rel="noopener">WhatsApp Us</a>
          </div>
        </div>
        <div class="door-service-hero-card">
          <i class="bi bi-house-check" aria-hidden="true"></i>
          <h2>Call before you travel</h2>
          <p>Door-to-door service depends on item type, location, team availability and verification needs. Final valuation or offer is confirmed only after professional inspection.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="door-service-section">
    <div class="container">
      <div class="section-title text-center">
        <h2>How door to door service works</h2>
        <p>Simple steps for customers who prefer support before visiting a branch.</p>
      </div>
      <div class="door-service-grid">
        <article class="door-service-card"><span>01</span><h3>Contact Ran Lanka</h3><p>Call or WhatsApp with your city, item type and approximate weight or details if available.</p></article>
        <article class="door-service-card"><span>02</span><h3>Confirm eligibility</h3><p>Our team checks whether door-to-door guidance is suitable for your item and location.</p></article>
        <article class="door-service-card"><span>03</span><h3>Prepare documents</h3><p>Keep identification and any purchase bill, certificate, warranty card or related document ready.</p></article>
        <article class="door-service-card"><span>04</span><h3>Safe next step</h3><p>We guide you on a doorstep visit, branch visit or another safe verification route.</p></article>
      </div>
    </div>
  </section>

  <section class="door-service-section door-service-light">
    <div class="container">
      <div class="door-service-two-col">
        <div>
          <span class="page-badge">Items</span>
          <h2>Services that can be discussed</h2>
          <ul class="door-service-list">
            <li><i class="bi bi-check2-circle"></i> Gold jewellery, coins, bars, old gold and broken gold</li>
            <li><i class="bi bi-check2-circle"></i> Diamond jewellery and eligible loose diamonds</li>
            <li><i class="bi bi-check2-circle"></i> Silver items, coins and selected silver valuables</li>
            <li><i class="bi bi-check2-circle"></i> Selected branded watches with documents where available</li>
          </ul>
        </div>
        <div class="door-service-note">
          <h3>Important</h3>
          <p>Door-to-door service is arranged only after confirmation by the Ran Lanka team. Availability can change by location, item type, value, staff schedule and security requirements.</p>
          <a class="btn btn-brand" href="contact">Contact Ran Lanka</a>
        </div>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>


