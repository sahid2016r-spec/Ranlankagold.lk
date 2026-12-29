<?php
require_once __DIR__ . '/includes/app.php';
$meta = rl_page_meta('gold-partners', 'Gold Partners | Ran Lanka', 'Explore trusted gold buying partner brands connected with Ran Lanka in Sri Lanka.');
rl_track_event('page_view', 'gold-partners');

$partners = [
    ['name' => 'Bullion Gold Lanka',  'logo' => 'partner-bullion-gold.webp',       'tone' => 'tone-bgl', 'url' => 'https://bulliongold.lk/'],
    ['name' => 'Cash For Gold',        'logo' => 'partner-cash-for-gold.webp',      'tone' => 'tone-cfg', 'url' => 'https://cashforgold.lk/'],
    ['name' => 'Cash Gold Lanka',      'logo' => 'partner-cash-gold-lanka.webp',    'tone' => 'tone-cgl', 'url' => 'https://cashgoldlanka.lk/'],
    ['name' => 'Cash My Gold',         'logo' => 'partner-cash-my-gold.webp',       'tone' => 'tone-cmg', 'url' => 'https://cashmygold.lk/'],
    ['name' => 'Colombo Gold Buyer',   'logo' => 'partner-colombo-gold.webp',       'tone' => 'tone-cgb', 'url' => 'https://colombogold.lk/'],
    ['name' => 'Gold Buyer Colombo',   'logo' => 'partner-gold-buyer-colombo.webp', 'tone' => 'tone-gbc', 'url' => 'https://goldbuyercolombo.com/'],
    ['name' => 'Goldbuyer.lk',         'logo' => 'partner-gold-buyer-lk.webp',      'tone' => 'tone-gbl', 'url' => 'https://goldbuyer.lk/'],
    ['name' => 'Jewell Exchange',      'logo' => 'partner-jewell-exchange.webp',    'tone' => 'tone-je',  'url' => 'https://jewellexchange.lk/'],
    ['name' => 'Sell Gold',            'logo' => 'partner-sell-gold.webp',          'tone' => 'tone-sg',  'url' => 'https://sellgold.lk/'],
    ['name' => 'We Buy Gold',          'logo' => 'partner-we-buy-gold.webp',        'tone' => 'tone-bg',  'url' => 'https://webuygold.lk/'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($meta['title']); ?></title>
  <meta name="description" content="<?php echo rl_h($meta['description']); ?>">
  <?php if ($meta['canonical'] !== ''): ?><link rel="canonical" href="<?php echo rl_h(rtrim($meta['canonical'], '/')); ?>/gold-partners"><?php endif; ?>
  <meta name="robots" content="<?php echo rl_h($meta['robots']); ?>">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/gold-partners.css?v=<?php echo filemtime(__DIR__ . '/assets/css/gold-partners.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <style id="gold-partners-hero-maroon-critical">
    main .gp-hero {
      background:
        radial-gradient(circle at 12% 18%, rgba(212, 175, 55, 0.28), transparent 28%),
        radial-gradient(circle at 92% 12%, rgba(212, 175, 55, 0.16), transparent 30%),
        linear-gradient(125deg, #5a0336 0%, #7a0649 55%, #8d1459 100%) !important;
      background-color: #5a0336 !important;
      border-bottom: 3px solid #d4af37 !important;
      color: #000000 !important;
    }
    main .gp-hero .container {
      position: relative !important;
      z-index: 2 !important;
    }
    main .gp-hero .gp-hero-content,
    main .gp-hero .gp-hero-content *,
    main .gp-hero h1,
    main .gp-hero p {
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
      text-shadow: none !important;
    }
  </style>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
  <?php include 'includes/navbar.php'; ?>
  <main>
    <section class="gp-hero" style="background:radial-gradient(circle at 12% 18%, rgba(212,175,55,.28), transparent 28%), radial-gradient(circle at 92% 12%, rgba(212,175,55,.16), transparent 30%), linear-gradient(125deg,#5a0336 0%,#7a0649 55%,#8d1459 100%) !important; background-color:#5a0336 !important; border-bottom:3px solid #d4af37 !important;">
      <div class="hero-bg-icons" aria-hidden="true">
        <i class="bi bi-coin icon-coin-1"></i>
        <i class="bi bi-cash-coin icon-coin-2"></i>
        <i class="bi bi-gem icon-coin-3"></i>
        <i class="bi bi-credit-card-2-front icon-coin-4"></i>
        <i class="bi bi-circle icon-coin-5"></i>
      </div>
      <div class="container">
        <div class="gp-hero-content">
          <span class="page-badge">Partner Network</span>
          <h1>Our Reputed Gold Buying Partners in Sri Lanka</h1>
          <p>Trusted brands under the Ran Lanka Group delivering reliable service, fair valuation, and customer confidence across the island.</p>
        </div>
      </div>
    </section>
    <section class="gp-partners-section" id="partnerGrid">
      <div class="container">
        <div class="section-title text-center">
          <h2>Trusted Gold Buyer Circle</h2>
          <p>One network. Multiple trusted names. Shared commitment to transparent gold buying.</p>
        </div>
        <div class="gp-grid">
          <?php foreach ($partners as $partner): ?>
            <article class="gp-card" aria-label="<?php echo htmlspecialchars($partner['name']); ?>">
              <a href="<?php echo htmlspecialchars($partner['url']); ?>" class="gp-card-link" aria-label="Visit <?php echo htmlspecialchars($partner['name']); ?> website"></a>
              <div class="gp-card-logo-area">
                <img src="assets/images/partners/<?php echo htmlspecialchars($partner['logo']); ?>"
                     alt="<?php echo htmlspecialchars($partner['name']); ?> logo"
                     loading="lazy"
                     onerror="this.onerror=null;this.src='assets/images/about/about-home.jpg';this.style.background='#eee';">
              </div>
              <div class="gp-card-body">
                <h3><?php echo htmlspecialchars($partner['name']); ?></h3>
                <span class="gp-visit-btn"><i class="bi bi-globe"></i> Visit Website</span>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <section class="gp-cta-section">
      <div class="container">
        <div class="gp-cta-box">
          <h2>Need a Verified Gold Buyer?</h2>
          <p>Visit any Ran Lanka branch and we will guide you to the most suitable trusted partner service.</p>
          <div class="gp-cta-actions">
            <a href="branches" class="btn btn-brand">View Branches</a>
            <a href="contact" class="btn btn-outline-light-custom">Contact Us</a>
          </div>
        </div>
      </div>
    </section>
  </main>
  <?php include 'includes/footer.php'; ?>
  <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
  
