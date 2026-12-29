<?php
require_once __DIR__ . '/includes/app.php';
header('Location: branch-details?branch=bandaragama-branch', true, 302); exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Bandaragama Branch | Ran Lanka</title>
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
            <span class="page-badge">Bandaragama Branch</span>
            <h1>Visit Ran Lanka Bandaragama Branch for Trusted Gold Buying</h1>
            <p>Serving customers in the Bandaragama area with fair pricing, free testing, and instant cash payment in a secure environment.</p>
            <div class="branch-hero-actions">
              <a href="#branch-info" class="btn btn-brand">View Branch Info</a>
              <a href="tel:0114544644" class="btn btn-outline-brand">Call Branch</a>
            </div>
            <div class="branch-hero-highlights">
              <div class="hero-highlight-card"><strong>Open</strong><span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span></div>
              <div class="hero-highlight-card"><strong>Location</strong><span>Bandaragama</span></div>
              <div class="hero-highlight-card"><strong>Services</strong><span>Gold, Jewellery, Watches</span></div>
            </div>
          </div>
          <div class="branch-detail-hero-media">
            <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Ran Lanka Bandaragama Branch">
          </div>
        </div>
      </div>
    </section>

    <section class="branch-detail-nav-wrap">
      <div class="container">
        <nav class="branch-detail-nav" aria-label="Bandaragama branch page navigation">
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
          <h2>Bandaragama Branch Information</h2>
          <p>Everything you need before visiting our Bandaragama branch.</p>
        </div>
        <div class="branch-info-grid">
          <div class="branch-info-card">
            <h3>Ran Lanka Bandaragama Branch</h3>
            <ul class="branch-info-list">
              <li><i class="bi bi-geo-alt-fill"></i><div><strong>Address</strong><span>Ran Lanka, Marawa Atulugama Rd, Bandaragama 12530</span></div></li>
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
            <iframe title="Bandaragama Branch Map" src="https://www.google.com/maps?q=Ran%20Lanka%2C%20Marawa%20Atulugama%20Rd%2C%20Bandaragama%2012530&z=15&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
        </div>
      </div>
    </section>

    <section id="directions" class="branch-directions-section">
      <div class="container">
        <div class="branch-directions-grid">
          <div class="branch-visual-card">
            <span class="visual-label">Branch View</span>
            <img src="assets/images/about/about-home.jpg" alt="Inside Ran Lanka Bandaragama branch">
          </div>
          <div class="branch-steps-card">
            <div class="section-title section-left">
              <h2>How to Reach Our Bandaragama Branch</h2>
              <p>Simple guidance to help customers find the branch.</p>
            </div>
            <ol class="direction-steps">
              <li>Travel along the Horana Road or Southern Expressway toward Bandaragama.</li>
              <li>Head into Bandaragama town center along the main road.</li>
              <li>Look for the Ran Lanka signage near the commercial area.</li>
              <li>Our team is ready to assist you with gold valuation and payment.</li>
            </ol>
            <div class="mini-note-box"><i class="bi bi-info-circle-fill"></i><span>Call ahead during peak hours for faster service at our Bandaragama branch.</span></div>
          </div>
        </div>
      </div>
    </section>

    <section id="records" class="branch-records-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Recent Purchase Records</h2>
          <p>Examples of items evaluated and purchased through our Bandaragama branch.</p>
        </div>
        <div class="record-grid">
          <article class="record-card"><span class="record-category">Gold Purchase</span><h3>22K Gold Chain</h3><p>Clean evaluation, transparent pricing, and same-day payment.</p><strong>Estimated Value: LKR 465,000</strong></article>
          <article class="record-card"><span class="record-category">Jewellery</span><h3>Gold Bangle Set</h3><p>Multiple items tested together for one fast settlement.</p><strong>Estimated Value: LKR 320,000</strong></article>
          <article class="record-card"><span class="record-category">Gold Purchase</span><h3>Old Gold Scrap Items</h3><p>Broken jewellery assessed and valued at current market rates.</p><strong>Estimated Value: LKR 210,000</strong></article>
        </div>
        <p class="records-note">Values are sample references only and may change based on item condition, purity, and current market rates.</p>
      </div>
    </section>

    <section id="features" class="branch-features-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Why Customers Choose Bandaragama Branch</h2>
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
          <p>What visitors appreciate about the Bandaragama branch experience.</p>
        </div>
        <?php include __DIR__ . '/includes/branch-feedback-section.php'; ?>
        <div class="feedback-grid">
          <div class="feedback-card"><h3>Local Service</h3><p>"Great to have a trusted gold buyer close to home. Professional and fast service."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Fair Pricing</h3><p>"I got the best price in the area. Transparent evaluation and same-day payment."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Easy Process</h3><p>"Simple, clean, and trustworthy. Exactly what you want from a gold buyer."</p><span>Customer Review</span></div>
        </div>
      </div>
    </section>
<section id="faq" class="branch-faq-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Frequently Asked Questions</h2>
          <p>Quick answers before you visit our Bandaragama branch.</p>
        </div>
        <div class="branch-faq-wrap">
          <div class="faq-item-card">
            <button class="faq-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#bandaFaqOne" aria-expanded="true" aria-controls="bandaFaqOne">
              <span>Do I need an appointment before visiting?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="bandaFaqOne" class="collapse show faq-answer-box"><p>No appointment is required, but calling ahead can help reduce waiting time during busy periods.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#bandaFaqTwo" aria-expanded="false" aria-controls="bandaFaqTwo">
              <span>What items can I bring for valuation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="bandaFaqTwo" class="collapse faq-answer-box"><p>You can bring gold jewellery, broken gold, old gold items, selected watches, and other approved valuables.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#bandaFaqThree" aria-expanded="false" aria-controls="bandaFaqThree">
              <span>How is payment made after evaluation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="bandaFaqThree" class="collapse faq-answer-box"><p>Payment can be arranged promptly after you accept the offer, subject to branch procedures and verification.</p></div>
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
          <div class="nearby-card"><span>Maharagama</span><p>Branch serving the Maharagama and surrounding southern areas.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Nugegoda</span><p>Convenient access along High Level Road, Nugegoda.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Dehiwala</span><p>Professional branch with quick valuation along Galle Road.</p><a href="branches" class="nearby-link">View Branches</a></div>
        </div>
      </div>
    </section>

    <section class="branch-cta-section">
      <div class="container">
        <div class="branch-cta-box">
          <h2>Ready to Visit the Bandaragama Branch?</h2>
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



