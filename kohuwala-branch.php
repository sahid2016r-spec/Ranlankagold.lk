<?php
require_once __DIR__ . '/includes/app.php';
header('Location: branch-details?branch=kohuwala-branch', true, 302); exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Kohuwala Branch | Ran Lanka</title>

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
            <span class="page-badge">Kohuwala Branch</span>
            <h1>Visit Ran Lanka Kohuwala Branch for Trusted Gold Valuation</h1>
            <p>
              Visit our Kohuwala Branch for fair item checks, professional valuation, and a safe customer-focused selling experience.
            </p>

            <div class="branch-hero-actions">
              <a href="#branch-info" class="btn btn-brand">View Branch Info</a>
              <a href="tel:0114544644" class="btn btn-outline-brand">Call Branch</a>
            </div>

            <div class="branch-hero-highlights">
              <div class="hero-highlight-card">
                <strong>Open</strong>
                 <span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span>
              </div>
              <div class="hero-highlight-card">
                <strong>Location</strong>
                <span>Kohuwala</span>
              </div>
              <div class="hero-highlight-card">
                <strong>Services</strong>
                <span>Gold, Jewellery, Watches</span>
              </div>
            </div>
          </div>

          <div class="branch-detail-hero-media">
            <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Ran Lanka Kohuwala Branch">
          </div>
        </div>
      </div>
    </section>

    <section class="branch-detail-nav-wrap">
      <div class="container">
        <nav class="branch-detail-nav" aria-label="Kohuwala Branch page navigation">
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
          <h2>Kohuwala Branch Information</h2>
          <p>Everything you need before visiting our Kohuwala Branch.</p>
        </div>

        <div class="branch-info-grid">
          <div class="branch-info-card">
            <h3>Ran Lanka Kohuwala Branch</h3>

            <ul class="branch-info-list">
              <li>
                <i class="bi bi-geo-alt-fill"></i>
                <div>
                  <strong>Address</strong>
                  <span>2nd Floor, Business Park, Office No: 229, No: 106, Bernard's, Dutugemunu St, 10250, Sri Lanka</span>
                </div>
              </li>
              <li>
                <i class="bi bi-clock-fill"></i>
                <div>
                  <strong>Opening Hours</strong>
                    <span>Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</span>
                </div>
              </li>
              <li>
                <i class="bi bi-telephone-fill"></i>
                <div>
                  <strong>Phone</strong>
                  <span>0114 544 644</span>
                </div>
              </li>
              <li>
                <i class="bi bi-wallet2"></i>
                <div>
                  <strong>Available Services</strong>
                  <span>Gold buying, valuation, free testing, and instant payment</span>
                </div>
              </li>
            </ul>

            <div class="branch-info-actions">
              <a href="contact" class="btn btn-brand">Contact This Branch</a>
              <a href="branches" class="btn branch-outline-btn">All Branches</a>
            </div>
          </div>

          <div class="branch-map-card">
            <iframe
              title="Kohuwala Branch Map"
              src="https://www.google.com/maps?q=2nd%20Floor%2C%20Business%20Park%2C%20Office%20No%3A%20229%2C%20No%3A%20106%2C%20Bernard's%2C%20Dutugemunu%20St%2C%2010250%2C%20Sri%20Lanka&z=15&output=embed"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
        </div>
      </div>
    </section>

    <section id="directions" class="branch-directions-section">
      <div class="container">
        <div class="branch-directions-grid">
          <div class="branch-visual-card">
            <span class="visual-label">Directions to Kohuwala Branch</span>
            <button type="button" class="branch-main-image-btn" id="koh ualaMainImageBtn" aria-label="Open branch image popup">
              <img id="kohuwaiaMainDirectionImage" src="assets/images/branches/Kohuwala/6.png" alt="Front view of Ran Lanka Kohuwala branch">
            </button>
            <div class="branch-thumb-row" id="kohuwaiaDirectionThumbs">
              <button type="button" class="branch-thumb-btn is-active" data-image="assets/images/branches/Kohuwala/6.png" data-alt="Front view of Ran Lanka Kohuwala branch" aria-label="Show front view image">
                <img src="assets/images/branches/Kohuwala/6.png" alt="Kohuwala front thumbnail">
              </button>
              <button type="button" class="branch-thumb-btn" data-image="assets/images/branches/Kohuwala/7.png" data-alt="Roadside view near Ran Lanka Kohuwala branch" aria-label="Show roadside view image">
                <img src="assets/images/branches/Kohuwala/7.png" alt="Kohuwala roadside thumbnail">
              </button>
              <button type="button" class="branch-thumb-btn" data-image="assets/images/branches/Kohuwala/8.png" data-alt="Interior atmosphere of Ran Lanka Kohuwala branch" aria-label="Show interior view image">
                <img src="assets/images/branches/Kohuwala/8.png" alt="Kohuwala interior thumbnail">
              </button>
              <button type="button" class="branch-thumb-btn" data-image="assets/images/branches/Kohuwala/9.png" data-alt="Customer service counter at Ran Lanka Kohuwala branch" aria-label="Show customer service area image">
                <img src="assets/images/branches/Kohuwala/9.png" alt="Kohuwala service area thumbnail">
              </button>
            </div>
          </div>

          <div class="branch-steps-card">
            <div class="section-title section-left">
              <h2>Directions to Kohuwala Branch</h2>
              <p>Simple guidance to help customers find the branch without confusion.</p>
            </div>

            <div class="direction-step-grid">
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 01</span>
                <p>Travel toward the Kohuwala area and follow the nearest main-road access.</p>
              </div>
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 02</span>
                <p>Look for Ran Lanka branding near the listed branch address.</p>
              </div>
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 03</span>
                <p>Walk into the branch reception area and speak with our service team.</p>
              </div>
              <div class="direction-step-card">
                <span class="direction-step-tag">Step 04</span>
                <p>Bring your items for testing, valuation, and quick payment support.</p>
              </div>
            </div>

            <div class="mini-note-box">
              <i class="bi bi-info-circle-fill"></i>
              <span>Customers are encouraged to call ahead during peak hours for faster service.</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <div class="branch-image-lightbox" id="kohuwaiaImageLightbox" aria-hidden="true">
      <div class="branch-image-lightbox-backdrop" data-close-branch-lightbox="true"></div>
      <div class="branch-image-lightbox-dialog" role="dialog" aria-modal="true" aria-label="Kohuwala branch image popup">
        <button type="button" class="branch-image-lightbox-close" id="kohuwaiaImageLightboxClose" aria-label="Close popup">
          <i class="bi bi-x-lg"></i>
        </button>
        <img id="kohuwaiaLightboxImage" src="assets/images/branches/Kohuwala/6.png" alt="Front view of Ran Lanka Kohuwala branch" class="branch-image-lightbox-photo">
      </div>
    </div>

    <section id="records" class="branch-records-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Recent Purchase Records</h2>
          <p>Examples of items evaluated and purchased through our Kohuwala Branch.</p>
        </div>

        <div class="record-grid">
          <article class="record-card">
            <span class="record-category">Gold Purchase</span>
            <h3>22K Gold Chain Set</h3>
            <p>Clean evaluation, transparent pricing, and same-day payment.</p>
            <strong>Estimated Value: LKR 485,000</strong>
          </article>

          <article class="record-card">
            <span class="record-category">Luxury Watch</span>
            <h3>Branded Automatic Watch</h3>
            <p>Condition, model, and market demand reviewed by our team.</p>
            <strong>Estimated Value: LKR 620,000</strong>
          </article>

          <article class="record-card">
            <span class="record-category">Jewellery</span>
            <h3>Mixed Gold Jewellery Bundle</h3>
            <p>Multiple items tested together for one fast settlement process.</p>
            <strong>Estimated Value: LKR 355,000</strong>
          </article>
        </div>

        <p class="records-note">Values are sample references only and may change based on item condition, purity, and current market rates.</p>
      </div>
    </section>

    <section id="features" class="branch-features-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Why Customers Choose Kohuwala Branch</h2>
          <p>Built around trust, speed, and a professional in-branch experience.</p>
        </div>

        <div class="feature-grid">
          <div class="feature-card">
            <div class="feature-icon"><i class="bi bi-lightning-charge-fill"></i></div>
            <h3>Fast Valuation</h3>
            <p>Efficient item checking and pricing without unnecessary delay.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
            <h3>Secure Service</h3>
            <p>Professional handling, clear communication, and customer privacy.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon"><i class="bi bi-cash-stack"></i></div>
            <h3>Instant Payment</h3>
            <p>Receive payment promptly once evaluation and agreement are complete.</p>
          </div>
        </div>
      </div>
    </section>

    <section id="feedback" class="branch-feedback-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Customer Feedback</h2>
          <p>What visitors appreciate about the Kohuwala Branch experience.</p>
        </div>

        <?php include __DIR__ . '/includes/branch-feedback-section.php'; ?>
        <div class="feedback-grid">
          <div class="feedback-card">
            <h3>Friendly and Clear</h3>
            <p>"The staff explained the gold testing process clearly and the service felt very professional."</p>
            <span>Customer Review</span>
          </div>

          <div class="feedback-card">
            <h3>Quick Payment</h3>
            <p>"I received a fair offer and payment was completed quickly on the same visit."</p>
            <span>Customer Review</span>
          </div>

          <div class="feedback-card">
            <h3>Trusted Experience</h3>
            <p>"The branch was clean, organized, and gave me confidence throughout the process."</p>
            <span>Customer Review</span>
          </div>
        </div>
      </div>
    </section>
<section id="faq" class="branch-faq-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Frequently Asked Questions</h2>
          <p>Quick answers before you visit our Kohuwala Branch.</p>
        </div>

        <div class="branch-faq-wrap">
          <div class="faq-item-card">
            <button class="faq-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#kohuwalaFaqOne" aria-expanded="true" aria-controls="kohuwalaFaqOne">
              <span>Do I need an appointment before visiting?</span>
              <i class="bi bi-plus-lg"></i>
            </button>
            <div id="kohuwalaFaqOne" class="collapse show faq-answer-box">
              <p>No appointment is required, but calling ahead can help reduce waiting time during busy periods.</p>
            </div>
          </div>

          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#kohuwalaFaqTwo" aria-expanded="false" aria-controls="kohuwalaFaqTwo">
              <span>What items can I bring for valuation?</span>
              <i class="bi bi-plus-lg"></i>
            </button>
            <div id="kohuwalaFaqTwo" class="collapse faq-answer-box">
              <p>You can bring gold jewellery, broken gold, old gold items, selected watches, and other approved valuables.</p>
            </div>
          </div>

          <div class="faq-item-card">
            <button class="faq-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#kohuwalaFaqThree" aria-expanded="false" aria-controls="kohuwalaFaqThree">
              <span>How is payment made after evaluation?</span>
              <i class="bi bi-plus-lg"></i>
            </button>
            <div id="kohuwalaFaqThree" class="collapse faq-answer-box">
              <p>Payment can be arranged promptly after you accept the offer, subject to branch procedures and verification.</p>
            </div>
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
          <div class="nearby-card">
            <span>Colombo</span>
            <p>Professional branch support with valuation and instant payment.</p>
            <a href="colombo-branch" class="nearby-link">View Branch</a>
          </div>

          <div class="nearby-card">
            <span>Nawala</span>
            <p>Convenient access for customers around the Kotte and Nawala area.</p>
            <a href="nawala-branch" class="nearby-link">View Branch</a>
          </div>

          <div class="nearby-card">
            <span>Wellawatte</span>
            <p>Fast service and trusted support for customers near Colombo 06.</p>
            <a href="wellawatte-branch" class="nearby-link">View Branch</a>
          </div>
        </div>
      </div>
    </section>

    <section class="branch-cta-section">
      <div class="container">
        <div class="branch-cta-box">
          <h2>Ready to Visit the Kohuwala Branch?</h2>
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

    // --- Branch Directions Gallery (Kohuwala) ---
    document.addEventListener('DOMContentLoaded', function () {
      const mainImage = document.getElementById('kohuwaiaMainDirectionImage');
      const mainImageButton = document.getElementById('kohuwaiaMainImageBtn');
      const visualCard = document.querySelector('.branch-visual-card');
      const thumbWrap = document.getElementById('kohuwaiaDirectionThumbs');
      const lightbox = document.getElementById('kohuwaiaImageLightbox');
      const lightboxImage = document.getElementById('kohuwaiaLightboxImage');
      const closeButton = document.getElementById('kohuwaiaImageLightboxClose');

      if (!mainImage || !mainImageButton || !thumbWrap || !lightbox || !lightboxImage || !closeButton || !visualCard) return;

      const thumbButtons = Array.from(thumbWrap.querySelectorAll('.branch-thumb-btn'));
      if (!thumbButtons.length) return;

      let currentIndex = 0, autoSlideTimer = null, isLightboxOpen = false;
      const autoSlideDelay = 3200;

      function setActiveImage(imageSrc, imageAlt, sourceButton) {
        mainImage.src = imageSrc; mainImage.alt = imageAlt;
        lightboxImage.src = imageSrc; lightboxImage.alt = imageAlt;
        thumbButtons.forEach(btn => btn.classList.remove('is-active'));
        if (sourceButton) sourceButton.classList.add('is-active');
      }

      function activateByIndex(index) {
        if (index < 0 || index >= thumbButtons.length) return;
        const btn = thumbButtons[index];
        const src = btn.getAttribute('data-image');
        const alt = btn.getAttribute('data-alt') || 'Kohuwala branch image';
        if (!src) return;
        currentIndex = index;
        setActiveImage(src, alt, btn);
      }

      function stopAutoSlide() {
        if (autoSlideTimer) clearInterval(autoSlideTimer), autoSlideTimer = null;
      }

      function startAutoSlide() {
        stopAutoSlide();
        if (isLightboxOpen) return;
        autoSlideTimer = setInterval(() => activateByIndex((currentIndex + 1) % thumbButtons.length), autoSlideDelay);
      }

      thumbButtons.forEach((btn, idx) => btn.addEventListener('click', e => {
        e.preventDefault(); activateByIndex(idx); startAutoSlide();
      }));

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

      mainImageButton.addEventListener('click', e => { e.preventDefault(); openLightbox(); });
      closeButton.addEventListener('click', e => { e.preventDefault(); closeLightbox(); });
      lightbox.addEventListener('click', e => {
        if (e.target?.getAttribute('data-close-branch-lightbox') === 'true') closeLightbox();
      });
      document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && isLightboxOpen) closeLightbox();
      });

      [mainImage, thumbWrap, visualCard].forEach(el => {
        el.addEventListener('mouseenter', stopAutoSlide);
        el.addEventListener('mouseleave', startAutoSlide);
      });

      lightboxImage.addEventListener('click', e => e.stopPropagation());
      activateByIndex(0);
      startAutoSlide();
    });
  </script>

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




