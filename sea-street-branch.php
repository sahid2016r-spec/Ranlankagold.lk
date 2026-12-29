<?php
require_once __DIR__ . '/includes/app.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Sea Street Branch | Ran Lanka</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/branch-detail.css?v=<?php echo filemtime(__DIR__ . '/assets/css/branch-detail.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
  <?php include 'includes/navbar.php'; ?>
  <main>
    <section class="branch-detail-hero">
      <div class="hero-bg-icons" aria-hidden="true">
        <i class="bi bi-coin icon-coin-1"></i>
        <i class="bi bi-cash-coin icon-coin-2"></i>
        <i class="bi bi-gem icon-coin-3"></i>
        <i class="bi bi-credit-card-2-front icon-coin-4"></i>
        <i class="bi bi-circle icon-coin-5"></i>
      </div>
      <div class="container">
        <div class="branch-detail-hero-grid">
          <div class="branch-detail-hero-content">
            <span class="page-badge">Sea Street Branch</span>
            <h1>Visit Ran Lanka Sea Street Branch in Pettah, Colombo</h1>
            <p>Located in the heart of Sri Lanka's gold jewellery district. Professional support, quick testing, fair pricing, and fast payment.</p>
            <div class="branch-hero-actions">
              <a href="#branch-info" class="btn btn-brand">View Branch Info</a>
              <a href="tel:0114544644" class="btn btn-outline-brand">Call Branch</a>
            </div>
            <div class="branch-hero-highlights">
              <div class="hero-highlight-card"><strong>Open</strong><span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span></div>
              <div class="hero-highlight-card"><strong>Location</strong><span>Pettah, Colombo 11</span></div>
              <div class="hero-highlight-card"><strong>Services</strong><span>Gold, Jewellery, Watches</span></div>
            </div>
          </div>
          <div class="branch-detail-hero-media">
            <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Ran Lanka Sea Street Branch">
          </div>
        </div>
      </div>
    </section>

    <section class="branch-detail-nav-wrap">
      <div class="container">
        <nav class="branch-detail-nav" aria-label="Sea Street branch page navigation">
          <a href="#branch-info">Branch Info</a>
          <a href="#directions">Directions</a>
          <a href="#records">Purchase Records</a>
          <a href="#features">Why Choose Us</a>
          <a href="#feedback">Customer Feedback</a>
          <a href="#faq">FAQ</a>
        </nav>
      </div>
    </section>

    <section id="branch-info" class="branch-info-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Sea Street Branch Information</h2>
          <p>Everything you need before visiting our Sea Street branch.</p>
        </div>
        <div class="branch-info-grid">
          <div class="branch-info-card">
            <h3>Ran Lanka Sea Street Branch</h3>
            <ul class="branch-info-list">
              <li><i class="bi bi-geo-alt-fill"></i><div><strong>Address</strong><span>Sea Street, Pettah, Colombo 11, Sri Lanka</span></div></li>
              <li><i class="bi bi-clock-fill"></i><div><strong>Opening Hours</strong><span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span></div></li>
              <li><i class="bi bi-telephone-fill"></i><div><strong>Phone</strong><span>0114 544 644</span></div></li>
              <li><i class="bi bi-wallet2"></i><div><strong>Available Services</strong><span>Gold buying, valuation, free testing, and instant payment</span></div></li>
            </ul>
            <div class="branch-info-actions">
              <a href="contact" class="btn btn-brand">Contact This Branch</a>
              <a href="branches" class="btn branch-outline-btn">All Branches</a>
            </div>
          </div>
          <div class="branch-map-card">
            <iframe title="Sea Street Branch Map" src="https://www.google.com/maps?q=Sea%20Street%2C%20Pettah%2C%20Colombo%2011%2C%20Sri%20Lanka&z=15&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
        </div>
      </div>
    </section>

    <section id="directions" class="branch-directions-section">
      <div class="container">
        <div class="branch-directions-grid">
          <div class="branch-visual-card">
            <span class="visual-label">Branch View</span>
            <img src="assets/images/about/about-home.jpg" alt="Inside Ran Lanka Sea Street branch">
          </div>
          <div class="branch-steps-card">
            <div class="section-title section-left">
              <h2>How to Reach Our Sea Street Branch</h2>
              <p>Simple guidance to help customers find the branch in Pettah.</p>
            </div>
            <ol class="direction-steps">
              <li>Head toward Pettah, Colombo 11 along Main Street or Olcott Mawatha.</li>
              <li>Turn into Sea Street, the well-known jewellery and gold trading street.</li>
              <li>Look for the Ran Lanka signage along the gold jewellery district.</li>
              <li>Walk into the branch and our service team will assist you immediately.</li>
            </ol>
            <div class="mini-note-box"><i class="bi bi-info-circle-fill"></i><span>Sea Street is an established gold trading area. Visit us for a transparent assessment based on purity, weight, and the applicable rate.</span></div>
          </div>
        </div>
      </div>
    </section>

    <section id="records" class="branch-records-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Recent Purchase Records</h2>
          <p>Examples of items evaluated and purchased through our Sea Street branch.</p>
        </div>
        <div class="record-grid">
          <article class="record-card"><span class="record-category">Gold Purchase</span><h3>24K Gold Coin</h3><p>Verified purity and market-rate valuation with instant cash payment.</p><strong>Estimated Value: LKR 390,000</strong></article>
          <article class="record-card"><span class="record-category">Jewellery</span><h3>22K Gold Bangle Set</h3><p>Multiple bangles assessed and priced transparently on the same day.</p><strong>Estimated Value: LKR 475,000</strong></article>
          <article class="record-card"><span class="record-category">Gold Purchase</span><h3>Old Gold Scrap Items</h3><p>Broken jewellery melted and valued at current live gold market rate.</p><strong>Estimated Value: LKR 280,000</strong></article>
        </div>
        <p class="records-note">Values are sample references only and may change based on item condition, purity, and current market rates.</p>
      </div>
    </section>

    <section id="features" class="branch-features-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Why Customers Choose Sea Street Branch</h2>
          <p>Built around trust, speed, and a professional in-branch experience.</p>
        </div>
        <div class="feature-grid">
          <div class="feature-card"><div class="feature-icon"><i class="bi bi-lightning-charge-fill"></i></div><h3>Fast Valuation</h3><p>Efficient item checking and pricing without unnecessary delay.</p></div>
          <div class="feature-card"><div class="feature-icon"><i class="bi bi-shield-check"></i></div><h3>Secure Service</h3><p>Professional handling, clear communication, and customer privacy.</p></div>
          <div class="feature-card"><div class="feature-icon"><i class="bi bi-cash-stack"></i></div><h3>Instant Payment</h3><p>Receive payment promptly once evaluation and agreement are complete.</p></div>
        </div>
      </div>
    </section>

    <section id="feedback" class="branch-feedback-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Customer Feedback</h2>
          <p>What visitors appreciate about the Sea Street branch experience.</p>
        </div>
        <?php include __DIR__ . '/includes/branch-feedback-section.php'; ?>
        <div class="feedback-grid">
          <div class="feedback-card"><h3>Best Gold Price</h3><p>"Got the best price for my gold in the area. Transparent process and quick payment."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Trusted Team</h3><p>"The staff was knowledgeable and explained every step of the valuation clearly."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Convenient Location</h3><p>"Perfect location in Pettah - easy to reach and quick service."</p><span>Customer Review</span></div>
        </div>
      </div>
    </section>
<section id="faq" class="branch-faq-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Frequently Asked Questions</h2>
          <p>Quick answers before you visit our Sea Street branch.</p>
        </div>
        <div class="branch-faq-wrap">
          <div class="faq-item-card">
            <button class="faq-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#seaFaqOne" aria-expanded="true" aria-controls="seaFaqOne">
              <span>Do I need an appointment before visiting?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="seaFaqOne" class="collapse show faq-answer-box"><p>No appointment is required, but calling ahead can help reduce waiting time during busy periods.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seaFaqTwo" aria-expanded="false" aria-controls="seaFaqTwo">
              <span>What items can I bring for valuation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="seaFaqTwo" class="collapse faq-answer-box"><p>You can bring gold jewellery, broken gold, old gold items, selected watches, and other approved valuables.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seaFaqThree" aria-expanded="false" aria-controls="seaFaqThree">
              <span>How is payment made after evaluation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="seaFaqThree" class="collapse faq-answer-box"><p>Payment can be arranged promptly after you accept the offer, subject to branch procedures and verification.</p></div>
          </div>
        </div>
      </div>
    </section>

    <section class="nearby-branches-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Other Nearby Branches</h2>
          <p>Explore more Ran Lanka locations if you want a branch closer to you.</p>
        </div>
        <div class="nearby-grid">
          <div class="nearby-card"><span>Colombo</span><p>Main branch at the heart of the city for fast and trusted service.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Colpetty</span><p>Convenient access along Galle Road, Colombo 03.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Bambalapitiya</span><p>Head office branch with full professional gold buying services.</p><a href="branches" class="nearby-link">View Branches</a></div>
        </div>
      </div>
    </section>

    <section class="branch-cta-section">
      <div class="container">
        <div class="branch-cta-box">
          <h2>Ready to Visit the Sea Street Branch?</h2>
          <p>Speak with our team today or walk in for professional valuation and transparent service.</p>
          <div class="branch-cta-actions">
            <a href="contact" class="btn btn-brand">Contact Us</a>
            <a href="tel:0114544644" class="btn btn-outline-light-custom">Call Now</a>
          </div>
        </div>
      </div>
    </section>
  </main>


  <?php include 'includes/footer.php'; ?>
  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script>
    window.addEventListener('scroll', function () {
      const navbar = document.querySelector('.custom-navbar');
      if (navbar) {
        if (window.scrollY > 20) navbar.classList.add('sticky-active');
        else navbar.classList.remove('sticky-active');
      }
    });
  </script>
</body>
</html>



