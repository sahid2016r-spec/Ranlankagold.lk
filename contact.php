<?php
require_once __DIR__ . '/includes/app.php';

$siteSettings = rl_site_settings();
$meta = rl_page_meta('contact', 'Contact RanLanka Gold Buying - 11 Branches | Sri Lanka', 'Contact RanLanka for gold buying support, valuation guidance, and trusted customer service. Visit our 11 branches nationwide.');
rl_track_event('page_view', 'contact');

$contactSuccess = '';
$contactError = '';
$contactInquiryCode = '';

// Backend health check: verify DB connection and contact_messages table
try {
  $db = rl_db();
  if (!$db) {
    throw new Exception('Database connection failed.');
  }
  $check = $db->query("SHOW TABLES LIKE 'contact_messages'");
  if ($check->rowCount() === 0) {
    throw new Exception('contact_messages table missing.');
  }
} catch (Throwable $e) {
  $contactError = 'Sorry, the contact form is temporarily unavailable. Please try again later.';
  // Log the real error for admin review
  if (function_exists('rl_log_error')) {
    rl_log_error('Contact form health check failed: ' . $e->getMessage());
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $contactError === '') {
  // CSRF check
  try { rl_csrf_verify_or_fail(); } catch (Throwable $e) {
    $contactError = 'Invalid form submission. Please refresh and try again.';
  }

  // Rate limiting: max 3 submissions per IP per 10 minutes
  if ($contactError === '') {
    $ip = rl_client_ip();
    $rateKey = 'contact_rate_' . md5($ip);
    if (!isset($_SESSION[$rateKey])) { $_SESSION[$rateKey] = []; }
    $_SESSION[$rateKey] = array_filter($_SESSION[$rateKey], function($t){ return (time() - $t) < 600; });
    if (count($_SESSION[$rateKey]) >= 3) {
      $contactError = 'Too many submissions. Please wait 10 minutes and try again.';
    } else {
      $_SESSION[$rateKey][] = time();
    }
  }

  // Honeypot check (bot trap — hidden field must be empty)
  if ($contactError === '' && trim((string)($_POST['website'] ?? '')) !== '') {
    $contactError = 'Submission blocked.';
  }

  if ($contactError === '') {
    $contactPayload = [
      'full_name' => trim((string) ($_POST['name'] ?? '')),
      'phone' => trim((string) ($_POST['phone'] ?? '')),
      'email' => trim((string) ($_POST['email'] ?? '')),
      'subject' => trim((string) ($_POST['subject'] ?? '')),
      'message' => trim((string) ($_POST['message'] ?? '')),
    ];

    if (in_array('', $contactPayload, true)) {
      $contactError = 'Please complete all fields before sending your message.';
    } elseif (!filter_var($contactPayload['email'], FILTER_VALIDATE_EMAIL)) {
      $contactError = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9+\s\-]{7,20}$/', $contactPayload['phone'])) {
      $contactError = 'Please enter a valid phone number.';
    } else {
      try {
        rl_save_contact_message($contactPayload);

        // Fire webhook for new lead integrations (Slack / WhatsApp / CRM)
        rl_fire_webhook('new_lead', [
          'full_name' => $contactPayload['full_name'],
          'phone'     => $contactPayload['phone'],
          'email'     => $contactPayload['email'],
          'subject'   => $contactPayload['subject'],
        ]);

        $contactInquiryCode = rl_create_customer_inquiry([
          'full_name' => $contactPayload['full_name'],
          'phone' => $contactPayload['phone'],
          'email' => $contactPayload['email'],
          'service_type' => $contactPayload['subject'],
          'branch_name' => 'Not specified',
          'item_summary' => substr($contactPayload['message'], 0, 255),
        ]);

        $adminEmail = trim((string) ($siteSettings['email'] ?? ''));
        if ($adminEmail !== '') {
          $adminBody = "New website inquiry received.\n\nName: " . $contactPayload['full_name'] . "\nPhone: " . $contactPayload['phone'] . "\nEmail: " . $contactPayload['email'] . "\nSubject: " . $contactPayload['subject'] . "\n\nMessage:\n" . $contactPayload['message'];
          rl_send_notification_email($adminEmail, 'New Contact Inquiry - RanLanka', $adminBody);
        }

        if ($contactPayload['email'] !== '') {
          $customerBody = "Thank you for contacting RanLanka.\n\nWe received your message and our team will respond soon.\n\nSubject: " . $contactPayload['subject'] . "\nTracking Code: " . $contactInquiryCode . "\nTrack URL: " . rtrim((string) rl_setting('canonical_url', ''), '/') . "/track";
          rl_send_notification_email($contactPayload['email'], 'We received your message - RanLanka', $customerBody);
        }

        $contactSuccess = 'Your message has been sent. Our team will contact you soon. Tracking code: ' . $contactInquiryCode;
      } catch (Throwable $exception) {
        $contactError = 'Sorry, we could not process your request. Please try again later.';
        // Log the real error for admin review
        if (function_exists('rl_log_error')) {
          rl_log_error('Contact form submission failed: ' . $exception->getMessage());
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($meta['title']); ?></title>
  <meta name="description" content="<?php echo rl_h($meta['description']); ?>">
  <?php if ($meta['canonical'] !== ''): ?><link rel="canonical" href="<?php echo rl_h(rtrim($meta['canonical'], '/')); ?>/contact"><?php endif; ?>
  <meta name="robots" content="<?php echo rl_h($meta['robots']); ?>">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=20260410-6">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/contact.css?v=<?php echo filemtime(__DIR__ . '/assets/css/contact.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- Contact Hero -->
<section class="contact-hero">
  <div class="hero-bg-icons" aria-hidden="true">
    <i class="bi bi-coin icon-coin-1"></i>
    <i class="bi bi-cash-coin icon-coin-2"></i>
    <i class="bi bi-gem icon-coin-3"></i>
    <i class="bi bi-credit-card-2-front icon-coin-4"></i>
    <i class="bi bi-wallet2 icon-coin-5"></i>
  </div>
  <div class="container">
    <div class="contact-hero-content">
      <span class="page-badge">Contact RanLanka</span>
      <h1>Get the Best Value for Your Gold with Complete Confidence</h1>
      <p>
        Contact our team for gold buying, valuation support, branch visits, and quick assistance.
        We are here to make the process secure, transparent, and customer-friendly.
      </p>
      <div class="contact-hero-buttons">
        <a href="<?php echo rl_h(rl_tel_link($siteSettings['phone_primary'])); ?>" class="btn btn-brand">Call Now</a>
        <a href="#contact-form-section" class="btn btn-outline-light-custom">Send Message</a>
      </div>
    </div>
  </div>
</section>

<!-- Hero Highlights -->
<section class="contact-highlight-strip">
  <div class="container">
    <div class="contact-highlight-grid">
      <div class="contact-highlight-item">
        <span class="contact-highlight-icon"><i class="bi bi-patch-check-fill"></i></span>
        <h3>Trusted Valuation</h3>
      </div>

      <div class="contact-highlight-item">
        <span class="contact-highlight-icon"><i class="bi bi-cash-coin"></i></span>
        <h3>Instant Payment</h3>
      </div>

      <div class="contact-highlight-item">
        <span class="contact-highlight-icon"><i class="bi bi-shield-check"></i></span>
        <h3>Secure Process</h3>
      </div>

      <div class="contact-highlight-item">
        <span class="contact-highlight-icon"><i class="bi bi-geo-alt-fill"></i></span>
        <h3>Islandwide Branches</h3>
      </div>
    </div>
  </div>
</section>

<!-- Quick Contact Cards -->
<section class="contact-cards-section">
  <div class="container">
    <div class="contact-card-grid">

      <div class="contact-info-card">
        <div class="contact-card-icon"><i class="bi bi-telephone-fill"></i></div>
        <h3>Call Us</h3>
        <p>Speak directly with our team for quick support and branch assistance.</p>
        <a href="<?php echo rl_h(rl_tel_link($siteSettings['phone_secondary'])); ?>" class="contact-link"><?php echo rl_h($siteSettings['phone_secondary']); ?></a>
        <a href="<?php echo rl_h(rl_tel_link($siteSettings['phone_primary'])); ?>" class="contact-link"><?php echo rl_h($siteSettings['phone_primary']); ?></a>
      </div>

      <div class="contact-info-card">
        <div class="contact-card-icon"><i class="bi bi-envelope-fill"></i></div>
        <h3>Email Us</h3>
        <p>Send us your inquiry and our team will get back to you.</p>
        <a href="mailto:<?php echo rl_h($siteSettings['email']); ?>" class="contact-link"><?php echo rl_h($siteSettings['email']); ?></a>
      </div>

      <div class="contact-info-card">
        <div class="contact-card-icon"><i class="bi bi-geo-alt-fill"></i></div>
        <h3>Head Office</h3>
        <p>Visit our office for direct support and trusted service.</p>
        <span class="contact-address"><?php echo rl_h($siteSettings['address']); ?></span>
      </div>

    </div>
  </div>
</section>

<!-- Main Contact -->
<section class="contact-main-section" id="contact-form-section">
  <div class="container">
    <div class="contact-main-grid">

      <div class="contact-main-left">
        <div class="section-title section-left">
          <h2>Let’s Get in Touch</h2>
          <p>
            Whether you want to sell gold, ask about valuation, or confirm a branch visit,
            our team is ready to help you.
          </p>
        </div>

        <div class="contact-feature-list">
          <div class="contact-feature-item">
            <i class="bi bi-patch-check-fill"></i>
            <div>
              <h4>Transparent Service</h4>
              <p>We focus on fair evaluation, clear communication, and customer trust.</p>
            </div>
          </div>

          <div class="contact-feature-item">
            <i class="bi bi-shield-check"></i>
            <div>
              <h4>Secure Process</h4>
              <p>Your valuables and personal details are handled with care and privacy.</p>
            </div>
          </div>

          <div class="contact-feature-item">
            <i class="bi bi-lightning-charge-fill"></i>
            <div>
              <h4>Fast Support</h4>
              <p>Reach us quickly by phone, email, or contact form for prompt assistance.</p>
            </div>
          </div>
        </div>

        <div class="contact-note-box">
          <h4>Important Notice</h4>
          <p>
            We do not purchase stolen or counterfeit gold. Any attempt to sell stolen or false gold
            will be treated as a serious legal matter.
          </p>
        </div>
      </div>

      <div class="contact-main-right">
        <div class="contact-form-box">
          <h3>Send Us a Message</h3>
          <p>Fill out the form below and our team will contact you soon.</p>

          <?php if ($contactSuccess !== ''): ?>
            <div class="alert alert-success" role="status" aria-live="polite"><?php echo rl_h($contactSuccess); ?></div>
            <?php if ($contactInquiryCode !== ''): ?>
              <div class="alert alert-info" role="status" aria-live="polite">Track your request here: <a href="track?code=<?php echo rl_h(urlencode($contactInquiryCode)); ?>&phone=<?php echo rl_h(urlencode((string) ($_POST['phone'] ?? ''))); ?>">Check Status</a></div>
            <?php endif; ?>
          <?php endif; ?>

          <?php if ($contactError !== ''): ?>
            <div class="alert alert-danger" role="alert"><?php echo rl_h($contactError); ?></div>
          <?php endif; ?>

          <form action="#contact-form-section" method="post" class="custom-contact-form">
            <?php echo rl_csrf_field(); ?>
            <!-- Honeypot: must remain empty -->
            
            <div class="form-row-grid">
              <div class="form-group-custom">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your name" value="<?php echo rl_h($_POST['name'] ?? ''); ?>" required>
              </div>

              <div class="form-group-custom">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" placeholder="Enter your phone number" value="<?php echo rl_h($_POST['phone'] ?? ''); ?>" required>
              </div>
            </div>

            <div class="form-row-grid">
              <div class="form-group-custom">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" value="<?php echo rl_h($_POST['email'] ?? ''); ?>" required>
              </div>

              <div class="form-group-custom">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" placeholder="Enter subject" value="<?php echo rl_h($_POST['subject'] ?? ''); ?>" required>
              </div>
            </div>

            <div class="form-group-custom">
              <label for="message">Message</label>
              <textarea id="message" name="message" rows="6" placeholder="Write your message" required><?php echo rl_h($_POST['message'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn btn-brand">Send Message</button>
          </form>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- Visit Us -->
<section class="contact-visit-section">
  <div class="container">
    <div class="section-title text-center">
      <h2>Visit Us</h2>
      <p>Come to our Bambalapitiya Head Office for direct consultation and professional support.</p>
    </div>

    <div class="contact-visit-grid">
      <div class="visit-info-box">
        <h3>Bambalapitiya Head Office</h3>
        <ul class="visit-info-list">
          <li><i class="bi bi-geo-alt"></i> Bauddhaloka Mawatha, Bambalapitiya, Colombo 04, Sri Lanka</li>
          <li><i class="bi bi-telephone"></i> <?php echo rl_h($siteSettings['phone_primary']); ?></li>
          <li><i class="bi bi-envelope"></i> <?php echo rl_h($siteSettings['email']); ?></li>
          <li><i class="bi bi-clock"></i> <?php echo rl_h($siteSettings['office_hours']); ?></li>
          <li>
            <i class="bi bi-map"></i>
            <a href="https://maps.google.com/?q=Ran+Lanka+Gem+and+Jewellery+Bauddhaloka+Mawatha+Bambalapitiya+Colombo+04" target="_blank" rel="noopener noreferrer" style="color:var(--primary);font-weight:600;">
              Get Directions
            </a>
          </li>
        </ul>
      </div>

      <div class="visit-map-box">
        <iframe
          title="RanLanka Bambalapitiya Head Office Location"
          src="https://www.google.com/maps?q=Ran+Lanka+Gem+and+Jewellery,+Bauddhaloka+Mawatha,+Bambalapitiya,+Colombo+04,+Sri+Lanka&z=16&output=embed"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
          style="width:100%;height:100%;border:0;display:block;"
          allowfullscreen>
        </iframe>
      </div>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="contact-faq-section">
  <div class="container">
    <div class="section-title text-center">
      <h2>Before You Contact Us</h2>
      <p>Helpful information for a faster and smoother service experience.</p>
    </div>

    <div class="faq-wrapper">
      <div class="faq-item">
        <button class="faq-question" type="button" data-bs-toggle="collapse" data-bs-target="#contactFaqOne" aria-expanded="true" aria-controls="contactFaqOne">
          <span>What can I contact RanLanka about?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="contactFaqOne" class="collapse show faq-answer-wrap">
          <div class="faq-answer">
            You can contact us for gold buying inquiries, valuation support, branch directions,
            payment-related questions, and general customer assistance.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contactFaqTwo" aria-expanded="false" aria-controls="contactFaqTwo">
          <span>How can I reach the team quickly?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="contactFaqTwo" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            The fastest way is by phone. You can also email us or use the contact form on this page.
          </div>
        </div>
      </div>

      <div class="faq-item">
        <button class="faq-question collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contactFaqThree" aria-expanded="false" aria-controls="contactFaqThree">
          <span>Can I visit the head office directly?</span>
          <span class="faq-icon"></span>
        </button>
        <div id="contactFaqThree" class="collapse faq-answer-wrap">
          <div class="faq-answer">
            Yes, but it is better to call first and confirm details before visiting so the team can assist you more efficiently.
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="contact-cta-section">
  <div class="container">
    <div class="contact-cta-box">
      <h2>Need Immediate Help?</h2>
      <p>Call our team now for quick assistance and trusted customer support.</p>
      <div class="about-cta-buttons">
        <a href="tel:0114544644" class="btn btn-brand">Call 011 454 4644</a>
        <a href="mailto:<?php echo rl_h($siteSettings['email']); ?>" class="btn btn-outline-light-custom">Email Us</a>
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
