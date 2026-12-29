
<?php
require_once __DIR__ . '/includes/app.php';
$meta = rl_page_meta('about', 'About RanLanka - Sri Lanka\'s Trusted Gold Buying Service', 'Learn about RanLanka and why thousands of customers trust our transparent gold valuation and buying services since 2010.');
$aboutContent = rl_page_contents('about');
rl_track_event('page_view', 'about');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($meta['title']); ?></title>
  <meta name="description" content="<?php echo rl_h($meta['description']); ?>">
  <?php if ($meta['canonical'] !== ''): ?><link rel="canonical" href="<?php echo rl_h(rtrim($meta['canonical'], '/')); ?>/about"><?php endif; ?>
  <meta name="robots" content="<?php echo rl_h($meta['robots']); ?>">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=20260410-6">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/about.css?v=<?php echo filemtime(__DIR__ . '/assets/css/about.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php include 'includes/navbar.php'; ?>

<!-- About Banner -->
<section class="about-banner">
  <div class="hero-bg-icons" aria-hidden="true">
    <i class="bi bi-coin icon-coin-1"></i>
    <i class="bi bi-cash-coin icon-coin-2"></i>
    <i class="bi bi-gem icon-coin-3"></i>
    <i class="bi bi-credit-card-2-front icon-coin-4"></i>
    <i class="bi bi-wallet2 icon-coin-5"></i>
  </div>
  <div class="container">
    <div class="about-banner-content">
      <span class="page-badge">About Ran Lanka</span>
      <h1><?php echo rl_h($aboutContent['hero_title'] ?? 'Sri Lanka’s Trusted Gold Buying Service'); ?></h1>
      <p>
        <?php echo rl_h($aboutContent['hero_subtitle'] ?? 'Ran Lanka Gem & Jewellery is a modern gold buying company focused on transparency, fair valuation, and customer trust across Sri Lanka.'); ?>
      </p>
    </div>
  </div>
</section>

<!-- CEO Section -->



        </div>
      </div>

    </div>
  </div>
</section>

<!-- Mission / Vision -->




<!-- Vision & Mission Modern Split Layout -->
<section class="mission-vision-section modern-mv-section">
  <div class="container">
    <div class="section-title text-center">
      <h2 style="font-size:2.4rem; font-weight:800; letter-spacing:-1px; margin-bottom:10px;">Vision & Mission</h2>
      <p style="font-size:1.15rem; color:#7a0649;">Our direction is clear: trusted growth, customer value, and service excellence.</p>
    </div>
    <div class="modern-mv-row">
      <!-- Mission -->
      <div class="modern-mv-box mission-modern">
        <div class="modern-mv-icon mission-icon">
          <i class="bi bi-bullseye"></i>
        </div>
        <div class="modern-mv-content">
          <h3>Our Mission</h3>
          <p>Our mission is to provide a secure, reliable, and customer-focused experience for individuals looking to sell gold, jewellery, diamonds, and other valuable assets. Every transaction is handled with the highest level of care, ensuring fair valuations and exceptional service.</p>
        </div>
      </div>
      <div class="modern-mv-divider"></div>
      <!-- Vision -->
      <div class="modern-mv-box vision-modern">
        <div class="modern-mv-icon vision-icon">
          <i class="bi bi-eye-fill"></i>
        </div>
        <div class="modern-mv-content">
          <h3>Our Vision</h3>
          <p>Our vision is to inspire every Sri Lankan to see gold not only as jewellery, but as a meaningful form of savings, security, and long-term value.</p>
          <div class="vision-more-content" id="visionMoreContent" hidden>
            <p>At Ran Lanka, we are committed to making gold ownership more accessible, transparent, and rewarding for people across the country. By offering beautifully crafted ready-made jewellery with modern designs, fair pricing, and lower wastage and making charges, we help customers purchase with confidence while reducing unnecessary costs.</p>
            <p>Beyond business, our purpose is society-driven. We aim to encourage smarter financial choices, strengthen trust in the gold industry, and contribute positively to Sri Lanka’s economic growth.</p>
            <p>Through integrity, affordability, and lasting value, Ran Lanka continues to serve customers with a vision that benefits individuals, families, and the nation.</p>
          </div>
          <button type="button" class="vision-see-more-btn" id="visionSeeMoreBtn" aria-expanded="false" aria-controls="visionMoreContent">See more</button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Why Choose Us -->
<section class="why-choose-section">
  <div class="container">

    <div class="section-title text-center">
      <h2>Why Choose Us</h2>
      <p>We make gold selling simple, secure, and transparent.</p>
    </div>

    <div class="why-choose-row">

      <div class="why-box">
        <i class="bi bi-cash-stack"></i>
        <h4>Fair Pricing</h4>
        <p>We offer competitive prices based on real market rates.</p>
      </div>

      <div class="why-box">
        <i class="bi bi-clock-history"></i>
        <h4>Fast Service</h4>
        <p>Quick and efficient process without unnecessary delays.</p>
      </div>

      <div class="why-box">
        <i class="bi bi-shield-lock"></i>
        <h4>Secure Process</h4>
        <p>Your valuables are handled with care and full security.</p>
      </div>

      <div class="why-box">
        <i class="bi bi-award-fill"></i>
        <h4>Professional Team</h4>
        <p>Experienced staff providing reliable and friendly service.</p>
      </div>

    </div>
  </div>
</section>

<!-- Experience -->
<section class="about-experience-section">
  <div class="container">

    <div class="section-title text-center">
      <h2>Our Journey</h2>
      <p>Built on trust, experience, and customer satisfaction.</p>
    </div>

    <div class="experience-timeline">

      <div class="timeline-box">
        <h3 class="stat-counter" data-target="1986">1986</h3>
        <p>Company Established</p>
      </div>

      <div class="timeline-box">
        <h3 class="stat-counter" data-target="8" data-suffix="+">8+</h3>
        <p>Branches</p>
      </div>

      <div class="timeline-box">
        <h3 class="stat-counter" data-target="100" data-suffix="K+">100K+</h3>
        <p>Customers</p>
      </div>

      <div class="timeline-box">
        <h3 class="stat-counter" data-target="40" data-suffix="+">40+</h3>
        <p>Years Experience</p>
      </div>

    </div>
  </div>
</section>

<!-- FAQ -->
<!-- FAQ Section -->
<section class="about-faq-section">
  <div class="container">
    <div class="section-title text-center">
      <span class="faq-tag">FAQ</span>
      <h2>Frequently Asked Questions</h2>
      <p>
        Find clear answers to common questions about our valuation process,
        customer service, and branch visits.
      </p>
    </div>

    <div class="faq-wrapper">

      <div class="faq-item">
        <button class="faq-question" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne" aria-expanded="true" aria-controls="faqOne">
          <span>What items do you buy or evaluate?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="faqOne" class="collapse show faq-answer-wrap">
          <div class="faq-answer">
            We evaluate and buy gold jewellery, selected silver items, diamonds,
            and luxury branded watches depending on condition, authenticity,
            and current market value.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">
          <span>How do you calculate the value of an item?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="faqTwo" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            Our team checks purity, weight, condition, authenticity, and relevant
            market factors before providing a fair and transparent valuation.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree" aria-expanded="false" aria-controls="faqThree">
          <span>Do I need an appointment before visiting?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="faqThree" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            Walk-ins are welcome, but you may also contact us in advance for a
            smoother and faster service experience at your preferred branch.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour" aria-expanded="false" aria-controls="faqFour">
          <span>Is the valuation process secure and private?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="faqFour" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            Yes. We handle every customer with care, privacy, and professionalism.
            Your items and information are checked through a secure process.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFive" aria-expanded="false" aria-controls="faqFive">
          <span>How long does the process usually take?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="faqFive" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            In many cases the process is quick and straightforward. The exact time
            depends on the type of item and the checks needed for accurate valuation.
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- CTA -->
<section class="about-cta-section">
  <div class="container">
    <div class="about-cta-box">
      <h2>Visit Us Today</h2>
      <p>Experience trusted gold buying service with confidence.</p>

      <div class="about-cta-buttons">
        <a href="contact" class="btn btn-brand">Contact Us</a>
        <a href="branches" class="btn btn-outline-light-custom">View Branches</a>
      </div>
    </div>
  </div>
</section>

  <?php include 'includes/footer.php'; ?>

  <script src="assets/js/bootstrap.bundle.min.js"></script>

  <script src="assets/js/about-tabs.js?v=<?php echo filemtime(__DIR__ . '/assets/js/about-tabs.js'); ?>"></script>
  <script src="assets/js/ceo-modal.js"></script>
</body>
</html>
