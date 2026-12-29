<?php
require_once __DIR__ . '/includes/app.php';

$siteSettings = rl_site_settings();

$formFlash = '';
$formFlashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'gold_inquiry') {
    try {
        rl_csrf_verify_or_fail();

        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $expectedPrice = trim((string) ($_POST['expected_price'] ?? ''));

        if ($name === '' || $phone === '') {
            throw new RuntimeException('Name and phone number are required.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please enter a valid email address.');
        }

        $imagePath = null;
        $uploadedFile = rl_handle_upload('gold_photo');
        if ($uploadedFile) {
            $imagePath = $uploadedFile;
        }

        $messageBody = "Gold Description: {$description}\nExpected Price: {$expectedPrice}";
        if ($imagePath) {
            $messageBody .= "\nPhoto: {$imagePath}";
        }

        rl_save_contact_message([
          'full_name' => $name,
            'phone' => $phone,
            'email' => $email,
            'subject' => 'Online Gold Selling Inquiry',
            'message' => $messageBody,
        ]);

        rl_track_event('form_submit', 'online_gold_selling_inquiry');
        $formFlash = 'Thank you! Your inquiry has been received. Our team will contact you shortly.';
    } catch (Throwable $e) {
        $formFlashType = 'danger';
        $formFlash = $e->getMessage();
    }
}
?>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Online Gold Selling in Sri Lanka | Ran Lanka</title>

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/gold-buying.css?v=<?php echo filemtime(__DIR__ . '/assets/css/gold-buying.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main>
  <section class="gb-hero">
    <div class="hero-bg-icons" aria-hidden="true">
      <i class="bi bi-coin icon-coin-1"></i>
      <i class="bi bi-cash-coin icon-coin-2"></i>
      <i class="bi bi-gem icon-coin-3"></i>
      <i class="bi bi-credit-card-2-front icon-coin-4"></i>
      <i class="bi bi-circle icon-coin-5"></i>
    </div>
    <div class="container">
      <div class="gb-hero-content">
        <span class="page-badge">Online Gold Selling</span>
        <h1>Sell Gold Online Quickly, Safely, and from Anywhere in Sri Lanka</h1>
        <p>
          No branch visit needed. Share a photo of your gold, state your expected price,
          and receive a fast response from our professional team within hours.
        </p>
        <div class="gb-hero-actions">
          <a href="<?php echo rl_h(rl_whatsapp_link($siteSettings['whatsapp_number'])); ?>" target="_blank" rel="noopener" class="btn btn-brand">
            <i class="bi bi-whatsapp"></i> Chat on WhatsApp
          </a>
          <a href="contact.php" class="btn btn-outline-light-custom">Send an Inquiry</a>
        </div>
      </div>
    </div>
  </section>

  <section class="gb-section gb-why">
    <div class="container">
      <div class="section-title text-center">
        <h2>Why Sell Gold Online with Ran Lanka?</h2>
        <p>Convenient, trusted, and completely transparent from inquiry to payment.</p>
      </div>

      <div class="gb-why-grid">
        <article class="gb-card">
          <div class="gb-icon"><i class="bi bi-phone"></i></div>
          <h3>No Branch Visit Needed</h3>
          <p>Start the process from home by sharing photos and details through WhatsApp or our contact form.</p>
        </article>

        <article class="gb-card">
          <div class="gb-icon"><i class="bi bi-lightning-charge"></i></div>
          <h3>Fast Response</h3>
          <p>Our team reviews your inquiry quickly and gets back to you with a competitive offer.</p>
        </article>

        <article class="gb-card">
          <div class="gb-icon"><i class="bi bi-shield-check"></i></div>
          <h3>Trusted and Secure</h3>
          <p>All inquiries are handled professionally with your privacy and security in mind.</p>
        </article>

        <article class="gb-card">
          <div class="gb-icon"><i class="bi bi-cash-stack"></i></div>
          <h3>Bank Transfer Payment</h3>
          <p>Receive payment quickly and safely via online bank transfer after confirmation.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="gb-section gb-items">
    <div class="container">
      <div class="gb-two-col">
        <div class="gb-col-text">
          <div class="section-title section-left">
            <h2>What You Can Sell Online</h2>
            <p>Share photos and details of your item to start the process immediately.</p>
          </div>
          <ul class="gb-list">
            <li><i class="bi bi-check2-circle"></i> Old and unused gold jewellery</li>
            <li><i class="bi bi-check2-circle"></i> Broken chains, bangles, and rings</li>
            <li><i class="bi bi-check2-circle"></i> Gold coins and gold bars</li>
            <li><i class="bi bi-check2-circle"></i> Scrap gold and mixed gold items</li>
            <li><i class="bi bi-check2-circle"></i> Inherited gold that you want to convert to cash</li>
          </ul>
        </div>

        <div class="gb-col-note">
          <h3>How to Share Your Item</h3>
          <p>
            Take clear photos of your gold item from multiple angles and note the approximate
            weight if available. Share on WhatsApp or through our contact form with your
            expected price and we will respond quickly.
          </p>
          <a href="gold-price-today.php" class="btn btn-brand">Check Live Gold Rate</a>
        </div>
      </div>
    </div>
  </section>

  <section class="gb-section gb-process">
    <div class="container">
      <div class="section-title text-center">
        <h2>Online Gold Selling Process</h2>
        <p>Simple steps to complete your sale with convenience and confidence.</p>
      </div>

      <div class="gb-process-grid">
        <article class="gb-step">
          <span class="gb-step-no">01</span>
          <h3>Share Photos</h3>
          <p>Send clear photos of your gold item via WhatsApp or our contact form.</p>
        </article>

        <article class="gb-step">
          <span class="gb-step-no">02</span>
          <h3>Receive Offer</h3>
          <p>Our team reviews your item and responds with a transparent market offer.</p>
        </article>

        <article class="gb-step">
          <span class="gb-step-no">03</span>
          <h3>Confirm Details</h3>
          <p>Agree on the final value with complete clarity before any commitment.</p>
        </article>

        <article class="gb-step">
          <span class="gb-step-no">04</span>
          <h3>Get Paid Online</h3>
          <p>Payment is transferred securely to your bank account after handover.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="gb-section gb-faq">
    <div class="container">
      <div class="section-title text-center">
        <h2>Online Gold Selling FAQs</h2>
        <p>Answers to common questions about our online selling service.</p>
      </div>

      <div class="gb-faq-grid">
        <article class="gb-faq-item">
          <h3>Do I need to visit a branch?</h3>
          <p>Initial inquiry can be done online. A branch visit or secure handover may be needed for final transaction.</p>
        </article>

        <article class="gb-faq-item">
          <h3>How accurate is an online quote?</h3>
          <p>Quotes are based on the photos and details shared. Final value is confirmed after physical item verification.</p>
        </article>

        <article class="gb-faq-item">
          <h3>Is payment done online?</h3>
          <p>Yes. Once the sale is confirmed, payment can be completed via secure bank transfer.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="gb-section" id="inquiry-form" style="background:#D4CBC4;">
    <div class="container">
      <div class="section-title text-center">
        <h2>Submit Your Gold Inquiry Online</h2>
        <p>Fill in the form below and our team will get back to you with a competitive quote.</p>
      </div>
      <?php if ($formFlash !== ''): ?>
        <div class="alert alert-<?php echo rl_h($formFlashType); ?> text-center"><?php echo rl_h($formFlash); ?></div>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" style="max-width:620px;margin:0 auto;">
        <?php echo rl_csrf_field(); ?>
        <input type="hidden" name="action" value="gold_inquiry">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Full Name <span class="text-danger">*</span></label>
            <input class="form-control" type="text" name="name" required placeholder="Your name">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
            <input class="form-control" type="tel" name="phone" required placeholder="07X XXX XXXX">
          </div>
          <div class="col-12">
            <label class="form-label">Email Address <small class="text-muted">(optional)</small></label>
            <input class="form-control" type="email" name="email" placeholder="you@example.com">
          </div>
          <div class="col-12">
            <label class="form-label">Gold Description</label>
            <textarea class="form-control" rows="3" name="description" placeholder="E.g. 22K necklace, approx 10g, broken chain"></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Expected Price (LKR) <small class="text-muted">(optional)</small></label>
            <input class="form-control" type="text" name="expected_price" placeholder="e.g. 150,000">
          </div>
          <div class="col-md-6">
            <label class="form-label">Photo of Gold <small class="text-muted">(optional)</small></label>
            <input class="form-control" type="file" name="gold_photo" accept="image/*">
          </div>
          <div class="col-12 text-center" style="margin-top:.5rem;">
            <button class="btn btn-brand" type="submit">Submit Inquiry</button>
          </div>
        </div>
      </form>
    </div>
  </section>

  <section class="gb-cta">
    <div class="container">
      <div class="gb-cta-box">
        <h2>Start Your Online Gold Sale Today</h2>
        <p>Get a fast quote from Ran Lanka and convert your gold into cash without delay.</p>
        <div class="gb-cta-actions">
          <a href="<?php echo rl_h(rl_whatsapp_link($siteSettings['whatsapp_number'])); ?>" target="_blank" rel="noopener" class="btn btn-brand">
            <i class="bi bi-whatsapp"></i> WhatsApp Us
          </a>
          <a href="contact.php" class="btn btn-outline-light-custom">Send Inquiry</a>
        </div>
      </div>
    </div>
  </section>
</main>


<?php include 'includes/footer.php'; ?>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
