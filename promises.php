<?php
require_once __DIR__ . '/includes/app.php';

$meta = rl_page_meta(
  'promises',
  'Our Gold Buying Promise in Sri Lanka | Ran Lanka',
  'Learn about Ran Lanka\'s promises for transparent gold valuation, accurate purity testing, fair pricing, secure handling and fast payment across Sri Lanka.'
);
$metaDescription = trim((string) ($meta['description'] ?? ''));
$metaKeywords = implode(', ', [
  'Ran Lanka promises',
  'Ran Lanka customer promise',
  'gold buying promise Sri Lanka',
  'gold buyer service standards',
  'trusted gold buyer Sri Lanka',
  'reliable gold buyer Sri Lanka',
  'ethical gold buyer Sri Lanka',
  'customer-first gold buyer',
  'transparent gold buying process',
  'transparent gold valuation Sri Lanka',
  'transparent gold valuation Colombo',
  'fair gold valuation Sri Lanka',
  'professional gold appraisal Sri Lanka',
  'accurate gold appraisal',
  'gold purity testing Sri Lanka',
  'free gold testing Sri Lanka',
  'gold purity check',
  'fair gold price policy',
  'transparent gold pricing',
  'secure gold selling process',
  'instant payment for gold',
  'fast payment for gold',
  'gold buyer customer service',
  'gold jewellery valuation Sri Lanka',
  'gold exchange value Sri Lanka',
  'gold buyback policy Sri Lanka',
  'diamond valuation Sri Lanka',
  'diamond exchange Sri Lanka',
  'responsible gold sourcing',
  'secure gold handling',
]);
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
  <link rel="stylesheet" href="assets/css/promises.css?v=<?php echo filemtime(__DIR__ . '/assets/css/promises.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style id="promises-faq-gold-critical">
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question,
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question.collapsed,
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question:not(.collapsed),
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question:hover,
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question:focus {
      background: #d4af37 !important;
      background-color: #d4af37 !important;
      background-image: none !important;
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
      border: 0 !important;
      box-shadow: none !important;
    }
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question span:not(.faq-icon),
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question *:not(.faq-icon) {
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
    }
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question .faq-icon {
      background: #5a0336 !important;
      border: 2px solid #d4af37 !important;
      color: #d4af37 !important;
      -webkit-text-fill-color: #d4af37 !important;
    }
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question .faq-icon::before,
    html body .promises-faq-section .faq-wrapper .faq-item > button.faq-question .faq-icon::after {
      background: #d4af37 !important;
    }
  </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<!-- Banner/Hero Section -->
<section class="promises-hero">
  <div class="hero-bg-icons" aria-hidden="true">
    <i class="bi bi-coin icon-coin-1"></i>
    <i class="bi bi-cash-coin icon-coin-2"></i>
    <i class="bi bi-gem icon-coin-3"></i>
    <i class="bi bi-credit-card-2-front icon-coin-4"></i>
    <i class="bi bi-circle icon-coin-5"></i>
  </div>
  <div class="container">
    <div class="promises-hero-content">
      <span class="page-badge">Our Promises</span>
      <h1>Customer-First Promises You Can Trust</h1>
      <p>
        Ran Lanka is committed to clear pricing, responsible sourcing, quality checks,
        fair exchange, and professional service standards at every branch.
      </p>
    </div>
  </div>
</section>

<!-- Meet Our Team Section -->
<section class="promises-main-section py-5" style="background:#D4CBC4;">
  <div class="container">
    <h3 class="mb-4" style="color:#7A0649;">Meet Our Team & Their Promises</h3>
    <?php
    $team_members = [
      [
        'id' => 1,
        'name' => 'Imthiyas',
        'title' => 'Managing Director',
        'desc' => 'Guiding Ran Lanka with a vision for trust and innovation.',
        'img' => 'assets/images/Imthiyas.webp',
        'promise' => 'I promise to uphold the highest standards of integrity and customer care in every transaction.'
      ],
    ];    foreach ($team_members as $member): ?>
      <div class="row align-items-center team-row-box mb-4 p-3 rounded shadow-sm" style="background:#D4CBC4; border:2px solid #7A0649;">
        <div class="col-3 col-md-2 text-center">
          <img src="<?= $member['img'] ?>" alt="<?= htmlspecialchars($member['name']) ?>" class="rounded-circle" width="64" height="64" style="object-fit:cover; border:2px solid #7A0649;">
        </div>
        <div class="col-7 col-md-8">
          <h5 class="mb-1" style="color:#7A0649; font-weight:600;"><?= htmlspecialchars($member['name']) ?></h5>
          <div class="small text-muted mb-1"><?= htmlspecialchars($member['title']) ?></div>
          <div class="small mb-1"><?= htmlspecialchars($member['desc']) ?></div>
        </div>
        <div class="col-2 col-md-2 text-end">
          <a href="promise-detail?id=<?= $member['id'] ?>" class="btn btn-outline-primary" style="border-color:#7A0649; color:#7A0649;">View Promise</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
  <section class="promises-intro-section">
  <div class="container">
    <div class="promises-intro-grid">
      <div class="promises-intro-image">
        <img src="assets/images/about/about-home.jpg" alt="Ran Lanka promise standards">
      </div>

      <div class="promises-intro-text">
        <div class="section-title section-left">
          <h2>Why Our Promise Framework Matters</h2>
          <p>
            Every policy is designed to protect customer value and make the selling
            process easy, clear, and reliable.
          </p>
        </div>

        <p>
          From transparent invoicing to secure handling and fair labour practices,
          our promise framework helps customers engage with complete confidence.
        </p>

        <div class="promises-mini-points">
          <div class="mini-info-box"><i class="bi bi-check2-circle"></i><span>Transparent</span></div>
          <div class="mini-info-box"><i class="bi bi-shield-check"></i><span>Secure</span></div>
          <div class="mini-info-box"><i class="bi bi-stars"></i><span>Trusted</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="promises-grid-section">
  <div class="container">
    <div class="section-title text-center">
      <h2>Ran Lanka Promise Standards</h2>
      <p>These standards guide every valuation, exchange, and customer interaction.</p>
    </div>

    <div class="promises-grid">
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-receipt"></i></div><h3>Complete Transparency</h3><p>Every transaction includes clear weight, purity, and pricing details.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-tools"></i></div><h3>Lifetime Service Support</h3><p>We provide long-term support and guidance beyond the initial transaction.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-arrow-repeat"></i></div><h3>Strong Gold Exchange Value</h3><p>Fair exchange standards with customer-first valuation policy.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-gem"></i></div><h3>Diamond Exchange Support</h3><p>Professional diamond checks and clear exchange guidance.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-patch-check"></i></div><h3>Tested & Certified Quality</h3><p>Quality checks are done before confirmation and pricing.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-cash-stack"></i></div><h3>Guaranteed Buyback Options</h3><p>Customer-friendly buyback policies for eligible items.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-shield-lock"></i></div><h3>Complimentary Protection</h3><p>Protection-focused handling standards and customer-care safeguards.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-award"></i></div><h3>Purity Commitment</h3><p>Gold purity checks follow strict and consistent procedures.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-globe2"></i></div><h3>Responsible Sourcing</h3><p>We prioritize responsible and compliant procurement channels.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-people"></i></div><h3>Fair Labour Practices</h3><p>Respectful working standards and ethical treatment in our process chain.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-tag"></i></div><h3>Fair Price Policy</h3><p>Transparent charges with value-focused pricing for customers.</p></article>
      <article class="promise-card"><div class="promise-icon"><i class="bi bi-calendar2-check"></i></div><h3>Advance Plan Support</h3><p>Flexible planning options for future purchase and exchange needs.</p></article>
    </div>
  </div>
</section>

<section class="promises-highlight-section">
  <div class="container">
    <div class="promises-highlight-box">
      <div class="highlight-item"><h3>100%</h3><p>Transparent Process</p></div>
      <div class="highlight-item"><h3>Fast</h3><p>Evaluation & Payment</p></div>
      <div class="highlight-item"><h3>Ethical</h3><p>Business Standards</p></div>
      <div class="highlight-item"><h3>Trusted</h3><p>Customer Experience</p></div>
    </div>
  </div>
</section>

<section class="promises-faq-section">
  <div class="container">
    <div class="section-title text-center">
      <span class="faq-tag">FAQ</span>
      <h2>Questions About Our Promise Policies</h2>
      <p>Quick answers to common questions from customers.</p>
    </div>

    <div class="faq-wrapper">
      <div class="faq-item">
        <button class="faq-question" style="background:#d4af37 !important;background-color:#d4af37 !important;background-image:none !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:0 !important;box-shadow:none !important;" type="button" data-bs-toggle="collapse" data-bs-target="#promiseFaqOne" aria-expanded="true" aria-controls="promiseFaqOne">
          <span>What does complete transparency include?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="promiseFaqOne" class="collapse show faq-answer-wrap"><div class="faq-answer">It includes clear weight, purity, rate explanation, and a detailed transaction summary.</div></div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" style="background:#d4af37 !important;background-color:#d4af37 !important;background-image:none !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:0 !important;box-shadow:none !important;" type="button" data-bs-toggle="collapse" data-bs-target="#promiseFaqTwo" aria-expanded="false" aria-controls="promiseFaqTwo">
          <span>Are these promises available at every branch?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="promiseFaqTwo" class="collapse faq-answer-wrap"><div class="faq-answer">Yes. Our branches follow shared service standards to keep quality and customer trust consistent.</div></div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" style="background:#d4af37 !important;background-color:#d4af37 !important;background-image:none !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;border:0 !important;box-shadow:none !important;" type="button" data-bs-toggle="collapse" data-bs-target="#promiseFaqThree" aria-expanded="false" aria-controls="promiseFaqThree">
          <span>How do I use exchange or buyback support?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="promiseFaqThree" class="collapse faq-answer-wrap"><div class="faq-answer">Visit your nearest branch with the item and documents, and our team will guide you through eligibility and valuation.</div></div>
      </div>
    </div>
  </div>
</section>

<section class="promises-cta-section">
  <div class="container">
    <div class="promises-cta-box">
      <h2>Experience Our Promise Standards in Person</h2>
      <p>Visit a branch or contact our team for a secure and transparent service experience.</p>
      <div class="about-cta-buttons">
        <a href="contact" class="btn btn-brand">Contact Us</a>
        <a href="branches" class="btn btn-outline-light-custom">View Branches</a>
      </div>
    </div>
  </div>
</section>


<?php include 'includes/footer.php'; ?>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
  window.addEventListener('scroll', function () {
    const navbar = document.querySelector('.custom-navbar');
    if (navbar) {
      if (window.scrollY > 20) {
        navbar.classList.add('sticky-active');
      } else {
        navbar.classList.remove('sticky-active');
      }
    }
  });
</script>

</body>
</html>
