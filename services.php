<style>
  /* CEO Lightbox Full Image Styles */
  .ceo-image-lightbox.is-open {
    display: flex !important;
    align-items: center;
    justify-content: center;
    position: fixed;
    top: 0; left: 0; width: 100vw; height: 100vh;
    background: rgba(0,0,0,0.85);
    z-index: 9999;
    transition: opacity 0.3s;
  }
  .ceo-image-lightbox {
    display: none;
  }
  .ceo-image-lightbox-dialog {
    background: transparent;
    box-shadow: none;
    padding: 0;
    border-radius: 0;
    max-width: 96vw;
    max-height: 96vh;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    position: relative;
  }
  .ceo-image-lightbox-photo {
    max-width: 96vw;
    max-height: 90vh;
    width: auto;
    height: auto;
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.25);
    background: #D4CBC4;
    margin: 0 auto;
    display: block;
  }
  .ceo-image-lightbox-close {
    position: absolute;
    top: 12px;
    right: 12px;
    background: rgba(0,0,0,0.7);
    color: #fff;
    border: none;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    font-size: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    cursor: pointer;
    transition: background 0.2s;
  }
  .ceo-image-lightbox-close:hover {
    background: rgba(0,0,0,0.9);
  }
  @media (max-width: 600px) {
    .ceo-image-lightbox-photo {
      max-width: 98vw;
      max-height: 70vh;
    }
  }
</style>
<?php
require_once __DIR__ . '/includes/app.php';
$meta = rl_page_meta('services', 'Gold Buying Services | Free Testing & Quick Payment | RanLanka', 'Explore our gold buying services: free expert testing, transparent pricing, instant payment, and professional support.');
$servicesContent = rl_page_contents('services');
rl_track_event('page_view', 'services');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($meta['title']); ?></title>
  <meta name="description" content="<?php echo rl_h($meta['description']); ?>">
  <?php if ($meta['canonical'] !== ''): ?><link rel="canonical" href="<?php echo rl_h(rtrim($meta['canonical'], '/')); ?>/services"><?php endif; ?>
  <meta name="robots" content="<?php echo rl_h($meta['robots']); ?>">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=20260410-6">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/services.css?v=<?php echo filemtime(__DIR__ . '/assets/css/services.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<section class="services-hero">
  <div class="hero-bg-icons" aria-hidden="true">
    <i class="bi bi-coin icon-coin-1"></i>
    <i class="bi bi-cash-coin icon-coin-2"></i>
    <i class="bi bi-gem icon-coin-3"></i>
    <i class="bi bi-credit-card-2-front icon-coin-4"></i>
    <i class="bi bi-wallet2 icon-coin-5"></i>
  </div>
  <div class="container">
    <div class="services-hero-content">
      <span class="page-badge">Our Services</span>
      <h1><?php echo rl_h($servicesContent['hero_title'] ?? 'Trusted Gold Buying Services with Fast, Transparent Support'); ?></h1>
      <p>
        <?php echo rl_h($servicesContent['hero_subtitle'] ?? 'Sell your gold with confidence through fair pricing, free testing, quick payment, and a professional customer experience.'); ?>
      </p>
      <div class="services-hero-buttons">
        <a href="contact" class="btn btn-brand">Contact Us</a>
        <a href="branches" class="btn btn-outline-light-custom">Visit a Branch</a>
      </div>
    </div>
  </div>
</section>

<!-- Service Quick Links -->


<section class="services-feature-section">
  <!-- CEO Message Popup (reusable) -->


  
  <div class="container">
    <div class="section-title text-center">
      <h2>Our Core Services</h2>
      <p>
        Clean, transparent, and customer-friendly services designed to make the process simple.
      </p>
    </div>

    <div class="services-feature-grid">

      <a href="gold-buying" class="service-feature-card" style="text-decoration:none;color:inherit;">
        <div class="service-feature-icon"><i class="bi bi-currency-dollar"></i></div>
        <h3>Instant Cash for Gold</h3>
        <p>Turn gold into instant cash through a fast and secure service process.</p>
      </a>

      <a href="old-gold" class="service-feature-card" style="text-decoration:none;color:inherit;">
        <div class="service-feature-icon"><i class="bi bi-gem"></i></div>
        <h3>Old Gold Buying</h3>
        <p>We buy old gold, broken gold, damaged gold, and unused jewellery.</p>
      </a>

      <a href="free-gold-testing" class="service-feature-card" style="text-decoration:none;color:inherit;">
        <div class="service-feature-icon"><i class="bi bi-search"></i></div>
        <h3>Free Gold Testing</h3>
        <p>Free gold testing supports accurate valuation with no hidden charges.</p>
      </a>

      <a href="online-gold-selling" class="service-feature-card" style="text-decoration:none;color:inherit;">
        <div class="service-feature-icon"><i class="bi bi-phone"></i></div>
        <h3>Online Gold Selling</h3>
        <p>Customers can share a photo of their gold or jewellery and receive a quick response.</p>
      </a>

    </div>
  </div>
</section>


<section class="services-intro-section">
  <div class="container">
    <div class="services-intro-grid">
      <div class="services-intro-image">
        <img src="assets/images/banners/gold-services-valuation.png" alt="Gold buying and valuation services">
      </div>

      <div class="services-intro-text">
        <div class="section-title section-left">
          <h2>Professional Gold Buying & Valuation</h2>
          <p>
            Ran Lanka focuses on instant cash for gold, old gold buying,
            free testing, and online gold buying and selling.
          </p>
        </div>

        <p>
          Customers can turn old, broken, damaged, and unused jewellery into
          cash with quick payment by cash or online bank transfer.
        </p>

        <p>
          The business also supports online gold inquiries, where customers
          can upload a photo of their item with an expected price and receive a response quickly.
        </p>

        <div class="services-mini-points">
          <div class="mini-info-box">
            <i class="bi bi-lightning-charge-fill"></i>
            <span>Fast Service</span>
          </div>
          <div class="mini-info-box">
            <i class="bi bi-cash-coin"></i>
            <span>Instant Payment</span>
          </div>
          <div class="mini-info-box">
            <i class="bi bi-shield-check"></i>
            <span>Trusted Process</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>



<!-- Service Details Section -->
<section class="services-detail-section" style="margin-top: 56px; margin-bottom: 0;">
  <div class="container">
    <div class="section-title text-center">
      <h2>Service Details</h2>
      <p>More reasons customers choose RanLanka for gold buying and valuation.</p>
    </div>
    <div class="services-detail-grid">
      <div class="section-divider"></div>
      <div class="service-detail-timeline">
        <div class="service-detail-timeline-item">
          <span class="service-detail-timeline-icon"><i class="bi bi-cash-coin"></i></span>
          <div>
            <h4>Highest Market Price Focus</h4>
            <p>We aim to provide strong value based on market pricing and fair evaluation.</p>
          </div>
        </div>
        <div class="service-detail-timeline-item">
          <span class="service-detail-timeline-icon"><i class="bi bi-search"></i></span>
          <div>
            <h4>Transparent Valuation</h4>
            <p>Accurate weighing, clear testing, and straightforward communication help customers understand how the value is determined.</p>
          </div>
        </div>
        <div class="service-detail-timeline-item">
          <span class="service-detail-timeline-icon"><i class="bi bi-building"></i></span>
          <div>
            <h4>Office Visit Support</h4>
            <p>Customers can visit the office for testing, evaluation, and direct service support.</p>
          </div>
        </div>
        <div class="service-detail-timeline-item">
          <span class="service-detail-timeline-icon"><i class="bi bi-lightning-charge"></i></span>
          <div>
            <h4>Fast Online Response</h4>
            <p>Online inquiries with a photo and expected price can receive a quick response.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>





<!-- How the Service Works Section (Horizontal Grid) -->
<section class="services-process-section" style="margin-top: 40px; margin-bottom: 0;">
  <div class="container">
    <div class="section-title text-center">
      <h2>How the Service Works</h2>
      <p>Simple steps for a smooth and trusted experience.</p>
    </div>
    <div class="services-process-grid">
      <div class="service-process-box">
        <div class="service-process-number">01</div>
        <h4>Bring or Share Your Item</h4>
        <p>Visit the office or send details online with a photo and your expected price.</p>
      </div>
      <div class="service-process-box">
        <div class="service-process-number">02</div>
        <h4>Testing & Evaluation</h4>
        <p>Your item is checked for purity and accurate valuation.</p>
      </div>
      <div class="service-process-box">
        <div class="service-process-number">03</div>
        <h4>Receive the Offer</h4>
        <p>You receive a transparent market-based offer with clear pricing.</p>
      </div>
      <div class="service-process-box">
        <div class="service-process-number">04</div>
        <h4>Get Paid Quickly</h4>
        <p>Payment can be made immediately by cash or online bank transfer.</p>
      </div>
    </div>
  </div>
</section>

<section class="service-notice-section">
  <div class="container">
    <div class="service-notice-box">
      <div class="service-notice-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
      <div>
        <h3>Important Legal Notice</h3>
        <p>
          We do not purchase stolen or counterfeit gold. Selling stolen or false gold
          is a criminal act and will be handed over to law officials.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="about-faq-section">
  <div class="container">
    <div class="section-title text-center">
      <span class="faq-tag">FAQ</span>
      <h2>Frequently Asked Questions</h2>
      <p>Quick answers about our services and gold valuation process.</p>
    </div>

    <div class="faq-wrapper">

      <div class="faq-item">
        <button class="faq-question" type="button" data-bs-toggle="collapse" data-bs-target="#serviceFaqOne" aria-expanded="true" aria-controls="serviceFaqOne">
          <span>What kinds of gold do you buy?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="serviceFaqOne" class="collapse show faq-answer-wrap">
          <div class="faq-answer">
            We buy old gold, broken gold, damaged gold, and unused jewellery.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#serviceFaqTwo" aria-expanded="false" aria-controls="serviceFaqTwo">
          <span>Do you charge for testing and valuation?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="serviceFaqTwo" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            No. Gold testing and valuation are free, with no hidden charges.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#serviceFaqThree" aria-expanded="false" aria-controls="serviceFaqThree">
          <span>Can I sell gold online?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="serviceFaqThree" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            Yes. You can upload a photo of your gold or jewellery with your expected price
            and receive a quick reply.
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<section class="services-cta-section">
  <div class="container">
    <div class="services-cta-box">
      <h2>Ready to Sell Your Gold?</h2>
      <p>
        Contact our team today or visit a branch for fast evaluation and trusted service.
      </p>
      <div class="about-cta-buttons">
        <a href="contact" class="btn btn-brand">Contact Us</a>
        <a href="branches" class="btn btn-outline-light-custom">Visit Branches</a>
      </div>
    </div>
  </div>
</section>


<?php include 'includes/footer.php'; ?>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script<?php echo rl_csp_nonce_attr(); ?>>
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

  // Our Core Services auto-slide on mobile only
  (function () {
    const slider = document.querySelector('.services-feature-grid');
    if (!slider) return;

    const cards = slider.querySelectorAll('.service-feature-card');
    if (cards.length < 2) return;

    let timer = null;

    const isMobileView = function () {
      return window.matchMedia('(max-width: 767px)').matches;
    };

    const getStep = function () {
      const firstCard = slider.querySelector('.service-feature-card');
      if (!firstCard) return 0;

      const styles = window.getComputedStyle(slider);
      const rawGap = parseFloat(styles.columnGap || styles.gap || '0');
      const gap = Number.isFinite(rawGap) ? rawGap : 0;
      return firstCard.getBoundingClientRect().width + gap;
    };

    const goNext = function () {
      if (!isMobileView()) return;

      const step = getStep();
      if (!step) return;

      const maxScrollLeft = slider.scrollWidth - slider.clientWidth;
      const currentLeft = slider.scrollLeft;

      if (currentLeft >= maxScrollLeft - 2) {
        slider.scrollTo({ left: 0, behavior: 'smooth' });
        return;
      }

      const nextLeft = Math.min(currentLeft + step, maxScrollLeft);
      slider.scrollTo({ left: nextLeft, behavior: 'smooth' });
    };

    const start = function () {
      if (timer) clearInterval(timer);
      if (!isMobileView()) return;

      timer = setInterval(goNext, 2400);
    };

    const stop = function () {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    };

    slider.addEventListener('touchstart', stop, { passive: true });
    slider.addEventListener('touchend', start, { passive: true });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    window.addEventListener('resize', start);

    start();
  })();
</script>

<script>
// CEO image popup (reused from index.php)
(function () {
  const trigger = document.getElementById('ceoPhotoTrigger');
  const lightbox = document.getElementById('ceoImageLightbox');
  const closeBtn = document.getElementById('ceoLightboxClose');
  if (!trigger || !lightbox || !closeBtn) return;

  const openPopup = function () {
    lightbox.classList.add('is-open');
    lightbox.setAttribute('aria-hidden', 'false');
    document.body.classList.add('lightbox-open');
  };

  const closePopup = function () {
    lightbox.classList.remove('is-open');
    lightbox.setAttribute('aria-hidden', 'true');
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
</script>
</body>
</html>
