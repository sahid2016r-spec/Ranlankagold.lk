<?php
require_once __DIR__ . '/includes/app.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Orion City Branch | RanLanka</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=20260410-6">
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
        <i class="bi bi-wallet2 icon-coin-5"></i>
      </div>
      <div class="container">
        <div class="branch-detail-hero-grid">
          <div class="branch-detail-hero-content">
            <span class="page-badge">Orion City Branch</span>
            <h1>Visit RanLanka Orion City Branch in Colombo 10</h1>
            <p>Located inside the Orion City complex, Station Road, Colombo 10. Fast, professional gold buying service with fair pricing and instant payment.</p>
            <div class="branch-hero-actions">
              <a href="#branch-info" class="btn btn-brand">View Branch Info</a>
              <a href="tel:0114544644" class="btn btn-outline-brand">Call Branch</a>
            </div>
            <div class="branch-hero-highlights">
              <div class="hero-highlight-card"><strong>Open</strong><span>9:00 AM - 5:00 PM</span></div>
              <div class="hero-highlight-card"><strong>Location</strong><span>Colombo 10</span></div>
              <div class="hero-highlight-card"><strong>Services</strong><span>Gold, Jewellery, Watches</span></div>
            </div>
          </div>
          <div class="branch-detail-hero-media">
            <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="RanLanka Orion City Branch">
          </div>
        </div>
      </div>
    </section>

    <section class="branch-detail-nav-wrap">
      <div class="container">
        <nav class="branch-detail-nav" aria-label="Orion City branch page navigation">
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
          <h2>Orion City Branch Information</h2>
          <p>Everything you need before visiting our Orion City branch.</p>
        </div>
        <div class="branch-info-grid">
          <div class="branch-info-card">
            <h3>RanLanka Orion City Branch</h3>
            <ul class="branch-info-list">
              <li><i class="bi bi-geo-alt-fill"></i><div><strong>Address</strong><span>Orion City, 969, Station Road, Colombo 10, Sri Lanka</span></div></li>
                <li><i class="bi bi-clock-fill"></i><div><strong>Opening Hours</strong><span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span></div></li>
              <li><i class="bi bi-telephone-fill"></i><div><strong>Phone</strong><span>011 454 4644</span></div></li>
              <li><i class="bi bi-wallet2"></i><div><strong>Available Services</strong><span>Gold buying, valuation, free testing, and instant payment</span></div></li>
            </ul>
            <div class="branch-info-actions">
              <a href="contact" class="btn btn-brand">Contact This Branch</a>
              <a href="branches" class="btn branch-outline-btn">All Branches</a>
            </div>
          </div>
          <div class="branch-map-card">
            <iframe title="Orion City Branch Map" src="https://www.google.com/maps?q=Orion%20City%2C%20969%2C%20Station%20Road%2C%20Colombo%2010%2C%20Sri%20Lanka&z=15&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
        </div>
      </div>
    </section>

    <section id="directions" class="branch-directions-section">
      <div class="container">
        <div class="branch-directions-grid">
          <div class="branch-visual-card">
            <span class="visual-label">Branch View</span>
            <img src="assets/images/about/about-home.jpg" alt="Inside RanLanka Orion City branch">
          </div>
          <div class="branch-steps-card">
            <div class="section-title section-left">
              <h2>How to Reach Our Orion City Branch</h2>
              <p>Simple guidance to help customers find the Orion City location.</p>
            </div>
            <ol class="direction-steps">
              <li>Head to Station Road, Colombo 10 near the Maradana area.</li>
              <li>Look for the Orion City building at No. 969, Station Road.</li>
              <li>Enter the complex and follow directions to the RanLanka outlet.</li>
              <li>Our team is ready to assist you with gold valuation and payment.</li>
            </ol>
            <div class="mini-note-box"><i class="bi bi-info-circle-fill"></i><span>Orion City offers ample parking - call ahead for faster assistance during busy hours.</span></div>
          </div>
        </div>
      </div>
    </section>

    <section id="records" class="branch-records-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Recent Purchase Records</h2>
          <p>Examples of items evaluated and purchased through our Orion City branch.</p>
        </div>
        <div class="record-grid">
          <article class="record-card"><span class="record-category">Gold Purchase</span><h3>18K Gold Ring Set</h3><p>Evaluated and priced at current market rate with instant payment.</p><strong>Estimated Value: LKR 295,000</strong></article>
          <article class="record-card"><span class="record-category">Luxury Watch</span><h3>Branded Automatic Watch</h3><p>Condition, model, and market demand reviewed by our team.</p><strong>Estimated Value: LKR 640,000</strong></article>
          <article class="record-card"><span class="record-category">Jewellery</span><h3>22K Gold Earring Set</h3><p>Multiple items assessed transparently on the same visit.</p><strong>Estimated Value: LKR 360,000</strong></article>
        </div>
        <p class="records-note">Values are sample references only and may change based on item condition, purity, and current market rates.</p>
      </div>
    </section>

    <section id="features" class="branch-features-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Why Customers Choose Orion City Branch</h2>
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
          <p>What visitors appreciate about the Orion City branch experience.</p>
        </div>
        <?php include __DIR__ . '/includes/branch-feedback-section.php'; ?>
        <div class="feedback-grid">
          <div class="feedback-card"><h3>Modern Facility</h3><p>"Clean, professional, and very well-organized. I felt safe throughout the process."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Fair Pricing</h3><p>"Got a good rate - transparent process and fast payment. Highly recommend."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Convenient Access</h3><p>"Orion City is easy to reach and the parking is convenient. Great service."</p><span>Customer Review</span></div>
        </div>
      </div>
    </section>
<section id="faq" class="branch-faq-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Frequently Asked Questions</h2>
          <p>Quick answers before you visit our Orion City branch.</p>
        </div>
        <div class="branch-faq-wrap">
          <div class="faq-item-card">
            <button class="faq-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#orionFaqOne" aria-expanded="true" aria-controls="orionFaqOne">
              <span>Do I need an appointment before visiting?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="orionFaqOne" class="collapse show faq-answer-box"><p>No appointment is required, but calling ahead can help reduce waiting time during busy periods.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orionFaqTwo" aria-expanded="false" aria-controls="orionFaqTwo">
              <span>What items can I bring for valuation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="orionFaqTwo" class="collapse faq-answer-box"><p>You can bring gold jewellery, broken gold, old gold items, selected watches, and other approved valuables.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#orionFaqThree" aria-expanded="false" aria-controls="orionFaqThree">
              <span>How is payment made after evaluation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="orionFaqThree" class="collapse faq-answer-box"><p>Payment can be arranged promptly after you accept the offer, subject to branch procedures and verification.</p></div>
          </div>
        </div>
      </div>
    </section>

    <section class="nearby-branches-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Other Nearby Branches</h2>
          <p>Explore more RanLanka locations if you want a branch closer to you.</p>
        </div>
        <div class="nearby-grid">
          <div class="nearby-card"><span>Sea Street</span><p>Branch in the heart of Pettah gold jewellery district, Colombo 11.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Colombo</span><p>Main branch at the heart of the city for fast and trusted service.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Nawala</span><p>Convenient access for customers around the Kotte and Nawala area.</p><a href="branches" class="nearby-link">View Branches</a></div>
        </div>
      </div>
    </section>

    <section class="branch-cta-section">
      <div class="container">
        <div class="branch-cta-box">
          <h2>Ready to Visit the Orion City Branch?</h2>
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



