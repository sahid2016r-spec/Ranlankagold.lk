<?php
require_once __DIR__ . '/includes/app.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Bambalapitiya Branch | RanLanka</title>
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
            <span class="page-badge">Bambalapitiya Branch</span>
            <h1>Visit RanLanka Bambalapitiya Branch - Head Office</h1>
            <p>Our flagship head office location in McLarens Building, Colombo 04. Professional support, quick testing, fair pricing, and fast payment.</p>
            <div class="branch-hero-actions">
              <a href="#branch-info" class="btn btn-brand">View Branch Info</a>
              <a href="tel:0114544644" class="btn btn-outline-brand">Call Branch</a>
            </div>
            <div class="branch-hero-highlights">
              <div class="hero-highlight-card"><strong>Open</strong><span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span></div>
              <div class="hero-highlight-card"><strong>Location</strong><span>Colombo 04</span></div>
              <div class="hero-highlight-card"><strong>Services</strong><span>Gold, Jewellery, Watches</span></div>
            </div>
          </div>
          <div class="branch-detail-hero-media">
            <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="RanLanka Bambalapitiya Branch">
          </div>
        </div>
      </div>
    </section>

    <section class="branch-detail-nav-wrap">
      <div class="container">
        <nav class="branch-detail-nav" aria-label="Bambalapitiya branch page navigation">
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
          <h2>Bambalapitiya Branch Information</h2>
          <p>Everything you need before visiting our Bambalapitiya head office.</p>
        </div>
        <div class="branch-info-grid">
          <div class="branch-info-card">
            <h3>RanLanka Bambalapitiya Head Office</h3>
            <ul class="branch-info-list">
              <li><i class="bi bi-geo-alt-fill"></i><div><strong>Address</strong><span>McLarens Building, 2nd Floor, Bauddhaloka Mawatha, Colombo 04, Sri Lanka</span></div></li>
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
            <iframe title="Bambalapitiya Branch Map" src="https://www.google.com/maps?q=McLarens%20Building%2C%202nd%20Floor%2C%20Bauddhaloka%20Mawatha%2C%20Colombo%2004%2C%20Sri%20Lanka&z=15&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
        </div>
      </div>
    </section>

    <section id="directions" class="branch-directions-section">
      <div class="container">
        <div class="branch-directions-grid">
          <div class="branch-visual-card">
            <span class="visual-label">Directions to Our Head Office</span>
            <button type="button" class="branch-main-image-btn" id="bambaMainImageBtn" aria-label="Open branch image popup">
              <img id="bambaMainDirectionImage" src="assets/images/branches/Bambalapitiya/1.webp" alt="Front view of RanLanka Bambalapitiya head office">
            </button>
            <div class="branch-thumb-row" id="bambaDirectionThumbs">
              <button type="button" class="branch-thumb-btn is-active" data-image="assets/images/branches/Bambalapitiya/1.webp" data-alt="Front view of RanLanka Bambalapitiya head office" aria-label="Show front view image">
                <img src="assets/images/branches/Bambalapitiya/1.webp" alt="Bambalapitiya front thumbnail">
              </button>
              <button type="button" class="branch-thumb-btn" data-image="assets/images/branches/Bambalapitiya/2.webp" data-alt="Roadside view near RanLanka Bambalapitiya head office" aria-label="Show roadside view image">
                <img src="assets/images/branches/Bambalapitiya/2.webp" alt="Bambalapitiya roadside thumbnail">
              </button>
              <button type="button" class="branch-thumb-btn" data-image="assets/images/branches/Bambalapitiya/3.webp" data-alt="Interior atmosphere of RanLanka head office" aria-label="Show interior view image">
                <img src="assets/images/branches/Bambalapitiya/3.webp" alt="Bambalapitiya interior thumbnail">
              </button>
              <button type="button" class="branch-thumb-btn" data-image="assets/images/branches/Bambalapitiya/4.webp" data-alt="Customer service counter at RanLanka Bambalapitiya head office" aria-label="Show customer service area image">
                <img src="assets/images/branches/Bambalapitiya/4.webp" alt="Bambalapitiya service area thumbnail">
              </button>
            </div>
          </div>
          <div class="branch-steps-card">
            <div class="section-title section-left">
              <h2>Directions to Our Head Office</h2>
              <p>Simple guidance to help customers find the head office without confusion.</p>
            </div>
            <div class="direction-step-grid">
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 01</span>
                <p>Head to Bauddhaloka Mawatha, Colombo 04.</p>
              </div>
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 02</span>
                <p>Look for the McLarens Building (HSBC bank building).</p>
              </div>
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 03</span>
                <p>Use the escalator to go to the 2nd floor, then turn right.</p>
              </div>
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 04</span>
                <p>Welcome to RanLanka Head Office. Our team will assist you.</p>
              </div>
            </div>
            <div class="mini-note-box"><i class="bi bi-info-circle-fill"></i><span>Customers are encouraged to call ahead during peak hours for faster service.</span></div>
          </div>
        </div>
      </div>
    </section>

    <div class="branch-image-lightbox" id="bambaImageLightbox" aria-hidden="true">
      <div class="branch-image-lightbox-backdrop" data-close-branch-lightbox="true"></div>
      <div class="branch-image-lightbox-dialog" role="dialog" aria-modal="true" aria-label="Bambalapitiya branch image popup">
        <button type="button" class="branch-image-lightbox-close" id="bambaImageLightboxClose" aria-label="Close popup">
          <i class="bi bi-x-lg"></i>
        </button>
        <img id="bambaLightboxImage" src="assets/images/branches/Bambalapitiya/1.webp" alt="Front view of RanLanka Bambalapitiya head office" class="branch-image-lightbox-photo">
      </div>
    </div>

    <section id="records" class="branch-records-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Recent Purchase Records</h2>
          <p>Examples of items evaluated and purchased through our Bambalapitiya branch.</p>
        </div>
        <div class="record-grid">
          <article class="record-card"><span class="record-category">Gold Purchase</span><h3>22K Gold Necklace</h3><p>Clean evaluation, transparent pricing, and same-day payment.</p><strong>Estimated Value: LKR 510,000</strong></article>
          <article class="record-card"><span class="record-category">Luxury Watch</span><h3>Swiss Automatic Watch</h3><p>Condition, model, and market demand reviewed by our team.</p><strong>Estimated Value: LKR 680,000</strong></article>
          <article class="record-card"><span class="record-category">Jewellery</span><h3>Diamond Ring Set</h3><p>Multiple items tested together for one fast settlement process.</p><strong>Estimated Value: LKR 420,000</strong></article>
        </div>
        <p class="records-note">Values are sample references only and may change based on item condition, purity, and current market rates.</p>
      </div>
    </section>

    <section id="features" class="branch-features-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Why Customers Choose Bambalapitiya Branch</h2>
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
          <p>What visitors appreciate about the Bambalapitiya branch experience.</p>
        </div>
        <?php include __DIR__ . '/includes/branch-feedback-section.php'; ?>
        <div class="feedback-grid">
          <div class="feedback-card"><h3>Professional Service</h3><p>"The head office team was extremely professional and efficient throughout the process."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Quick Payment</h3><p>"I received a fair offer and payment was completed quickly on the same visit."</p><span>Customer Review</span></div>
          <div class="feedback-card"><h3>Clean Environment</h3><p>"The branch was modern, well-organized, and gave me full confidence."</p><span>Customer Review</span></div>
        </div>
      </div>
    </section>
<section id="faq" class="branch-faq-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Frequently Asked Questions</h2>
          <p>Quick answers before you visit our Bambalapitiya branch.</p>
        </div>
        <div class="branch-faq-wrap">
          <div class="faq-item-card">
            <button class="faq-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#bambaFaqOne" aria-expanded="true" aria-controls="bambaFaqOne">
              <span>Do I need an appointment before visiting?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="bambaFaqOne" class="collapse show faq-answer-box"><p>No appointment is required, but calling ahead can help reduce waiting time during busy periods.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#bambaFaqTwo" aria-expanded="false" aria-controls="bambaFaqTwo">
              <span>What items can I bring for valuation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="bambaFaqTwo" class="collapse faq-answer-box"><p>You can bring gold jewellery, broken gold, old gold items, selected watches, and other approved valuables.</p></div>
          </div>
          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#bambaFaqThree" aria-expanded="false" aria-controls="bambaFaqThree">
              <span>How is payment made after evaluation?</span><i class="bi bi-plus-lg"></i>
            </button>
            <div id="bambaFaqThree" class="collapse faq-answer-box"><p>Payment can be arranged promptly after you accept the offer, subject to branch procedures and verification.</p></div>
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
          <div class="nearby-card"><span>Kollupitiya</span><p>Convenient access along Galle Road, Colombo 03.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Wellawatte</span><p>Fast service and trusted support for customers near Colombo 06.</p><a href="branches" class="nearby-link">View Branches</a></div>
          <div class="nearby-card"><span>Dehiwala</span><p>Professional branch with quick valuation and payment service.</p><a href="branches" class="nearby-link">View Branches</a></div>
        </div>
      </div>
    </section>

    <section class="branch-cta-section">
      <div class="container">
        <div class="branch-cta-box">
          <h2>Ready to Visit the Bambalapitiya Branch?</h2>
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

    // --- Branch Directions Gallery ---
    document.addEventListener('DOMContentLoaded', function () {
      console.log('[RanLanka] Directions gallery script loaded');
      const mainImage = document.getElementById('bambaMainDirectionImage');
      const mainImageButton = document.getElementById('bambaMainImageBtn');
      const visualCard = document.querySelector('.branch-visual-card');
      const thumbWrap = document.getElementById('bambaDirectionThumbs');
      const lightbox = document.getElementById('bambaImageLightbox');
      const lightboxImage = document.getElementById('bambaLightboxImage');
      const closeButton = document.getElementById('bambaImageLightboxClose');

      if (!mainImage || !mainImageButton || !thumbWrap || !lightbox || !lightboxImage || !closeButton || !visualCard) {
        console.warn('[RanLanka] Directions gallery: missing DOM elements');
        return;
      }

      const thumbButtons = Array.from(thumbWrap.querySelectorAll('.branch-thumb-btn'));
      if (!thumbButtons.length) {
        console.warn('[RanLanka] Directions gallery: no thumbnails found');
        return;
      }
      let currentIndex = 0;
      let autoSlideTimer = null;
      const autoSlideDelay = 3200;
      let isLightboxOpen = false;

      // --- Utility Functions ---
      function setActiveImage(imageSrc, imageAlt, sourceButton) {
        mainImage.src = imageSrc;
        mainImage.alt = imageAlt;
        lightboxImage.src = imageSrc;
        lightboxImage.alt = imageAlt;
        thumbButtons.forEach(btn => btn.classList.remove('is-active'));
        if (sourceButton) sourceButton.classList.add('is-active');
      }

      function activateByIndex(index) {
        if (index < 0 || index >= thumbButtons.length) return;
        const targetButton = thumbButtons[index];
        const imageSrc = targetButton.getAttribute('data-image');
        const imageAlt = targetButton.getAttribute('data-alt') || 'Bambalapitiya branch image';
        if (!imageSrc) return;
        currentIndex = index;
        setActiveImage(imageSrc, imageAlt, targetButton);
      }

      // --- Auto Slide Logic ---
      function stopAutoSlide() {
        if (autoSlideTimer) {
          clearInterval(autoSlideTimer);
          autoSlideTimer = null;
        }
      }

      function startAutoSlide() {
        stopAutoSlide();
        if (isLightboxOpen) return;
        autoSlideTimer = setInterval(function () {
          const nextIndex = (currentIndex + 1) % thumbButtons.length;
          activateByIndex(nextIndex);
        }, autoSlideDelay);
      }

      // --- Thumbnail Clicks ---
      thumbButtons.forEach(function (button, idx) {
        button.addEventListener('click', function (e) {
          e.preventDefault();
          activateByIndex(idx);
          startAutoSlide();
        });
      });

      // --- Main Image Click (Open Lightbox) ---
      function openLightbox() {
        isLightboxOpen = true;
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('branch-lightbox-open');
        stopAutoSlide();
      }
      function closeLightbox() {
        isLightboxOpen = false;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('branch-lightbox-open');
        startAutoSlide();
      }
      mainImageButton.addEventListener('click', function (e) {
        e.preventDefault();
        openLightbox();
      });
      closeButton.addEventListener('click', function (e) {
        e.preventDefault();
        closeLightbox();
      });
      lightbox.addEventListener('click', function (event) {
        if (event.target && event.target.getAttribute('data-close-branch-lightbox') === 'true') {
          closeLightbox();
        }
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isLightboxOpen) {
          closeLightbox();
        }
      });

      // --- Pause/Resume Auto Slide on Hover ---
      [mainImage, thumbWrap, visualCard].forEach(function (el) {
        el.addEventListener('mouseenter', stopAutoSlide);
        el.addEventListener('mouseleave', startAutoSlide);
      });

      // --- Allow thumbnail click in lightbox ---
      lightboxImage.addEventListener('click', function (e) {
        e.stopPropagation();
      });

      // --- Initialize ---
      activateByIndex(0);
      startAutoSlide();
    });
  </script>
</body>
</html>



