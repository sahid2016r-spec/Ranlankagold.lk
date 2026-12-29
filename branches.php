<?php
require_once __DIR__ . '/includes/app.php';
$serviceAreaGroups = function_exists('rl_service_area_groups') ? rl_service_area_groups() : [];
$branchDirectory = function_exists('rl_branch_directory') ? rl_branch_directory() : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title>Branches | RanLanka</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=20260410-6">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/branches.css?v=<?php echo filemtime(__DIR__ . '/assets/css/branches.css'); ?>">
  <link rel="stylesheet" href="assets/css/branches-feedback.css?v=<?php echo filemtime(__DIR__ . '/assets/css/branches-feedback.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
  <?php include 'includes/navbar.php'; ?>
  <main>
    <section class="branches-hero">
      <div class="container">
        <div class="branches-hero-content">
          <span class="page-badge">Our Branches</span>
          <h1>Visit a RanLanka Branch Near You</h1>
          <p>Explore our trusted branch network and enjoy a professional, transparent, and customer-friendly service experience.</p>
        </div>
      </div>
    </section><br><br>
    <section class="branch-list-section">
      <div class="container">
        <div class="section-title text-center">
          <h2>Our Branch Locations</h2>
          <p>All our branches are listed below. Click any branch for more details.</p>
        </div>
        <div class="branch-card-grid">
          <div class="branch-card" data-city="bambalapitiya">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8753.webp" alt="Bambalapitiya Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Bambalapitiya</span>
              <h3>Bambalapitiya Head Office</h3>
              <p class="branch-address">McLarens Building, 2nd Floor, Bauddhaloka Mawatha, Colombo 04, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> Monday to Friday: 9.00 am – 5.00 pm<br>Saturday: 9.00 am – 3.00 pm</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday to Friday & Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="bambalapitiya-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="sea-street">
            <div class="branch-card-image">
              <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Sea Street Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Sea Street</span>
              <h3>Sea Street Branch</h3>
              <p class="branch-address">Sea Street, Pettah, Colombo 11, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="sea-street-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="kollupitiya">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8742.webp" alt="Kollupitiya Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Kollupitiya</span>
              <h3>Kollupitiya Branch</h3>
              <p class="branch-address">Galle Road, Kollupitiya, Colombo 03, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="kollupitiya-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="orion-city">
            <div class="branch-card-image">
              <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Orion City Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Orion City</span>
              <h3>Orion City Branch</h3>
              <p class="branch-address">Orion City, 969, Station Road, Colombo 10, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="orion-city-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="rajagiriya">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8733.webp" alt="Rajagiriya Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Rajagiriya</span>
              <h3>Rajagiriya Branch</h3>
              <p class="branch-address">1st Floor, Se Saya Poshtel & Bistro, Rajagiriya, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:30 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="rajagiriya-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="nawala">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8727.webp" alt="Nawala Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Nawala</span>
              <h3>Nawala Branch</h3>
              <p class="branch-address">Dialog Building, Level 02, 275 Nawala Rd, Sri Jayawardenepura Kotte 10250, Nawala 10100, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="nawala-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="kohuwala">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8719.webp" alt="Kohuwala Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Kohuwala</span>
              <h3>Kohuwala Branch</h3>
              <p class="branch-address">2nd Floor, Business Park, Office No: 229, No: 106, Bernard's, Dutugemunu St, 10250, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="kohuwala-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="dehiwala">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8682.webp" alt="Dehiwala Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Dehiwala</span>
              <h3>Dehiwala Branch</h3>
              <p class="branch-address">No. 126, Galle Road, Dehiwala, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:30 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="dehiwala-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="nugegoda">
            <div class="branch-card-image">
              <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Nugegoda Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Nugegoda</span>
              <h3>Nugegoda Branch</h3>
              <p class="branch-address">No. 88, High Level Road, Nugegoda, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:30 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="nugegoda-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="wellawatte">
            <div class="branch-card-image">
              <img src="assets/images/branches/IMG_8746.webp" alt="Wellawatte Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Wellawatte</span>
              <h3>Wellawatte Branch</h3>
              <p class="branch-address">No. 214, Galle Road, Wellawatte, Colombo 06, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="wellawatte-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="bandaragama">
            <div class="branch-card-image">
              <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Bandaragama Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Bandaragama</span>
              <h3>Bandaragama Branch</h3>
              <p class="branch-address">Ran Lanka, Marawa Atulugama Rd, Bandaragama 12530</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:00 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="bandaragama-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
          <div class="branch-card" data-city="negombo">
            <div class="branch-card-image">
              <img src="assets/images/banners/compressed_e16b278707bd95172562b26d1fe3669c.webp" alt="Negombo Branch">
            </div>
            <div class="branch-card-body">
              <span class="branch-city-tag">Negombo</span>
              <h3>Negombo Branch</h3>
              <p class="branch-address">No. 18, Beach Rd, Negombo 11500, Sri Lanka</p>
              <ul class="branch-meta">
                <li><i class="bi bi-clock"></i> 9:30 AM - 5:00 PM</li>
                <li><i class="bi bi-telephone"></i> 011 454 4644</li>
                <li><i class="bi bi-calendar-check"></i> Monday - Saturday</li>
              </ul>
              <div class="branch-actions">
                <a href="contact" class="btn btn-brand">Contact Branch</a>
                <a href="negombo-branch" class="btn btn-branch-outline">More Info</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php if (!empty($serviceAreaGroups)): ?>
    <section class="branch-service-areas-section" id="service-areas" aria-labelledby="branchServiceAreasTitle">
      <div class="container">
        <div class="section-title text-center">
          <span class="page-badge">Near Branch Locations</span>
          <h2 id="branchServiceAreasTitle">Island Wide Gold Buying and Selling</h2>
          <p>Select your location to view the nearest RanLanka branch for gold buying, gold selling, valuation, directions, and customer support.</p>
        </div>
        <div class="service-area-grid">
          <?php foreach ($serviceAreaGroups as $serviceAreaTitle => $serviceAreaItems): ?>
            <article class="service-area-card">
              <h3><?php echo rl_h($serviceAreaTitle); ?></h3>
              <div class="service-area-list">
                <?php foreach ($serviceAreaItems as $serviceAreaName): ?>
                  <?php
                    $nearBranchSlugs = function_exists('rl_near_branch_slugs_for_service_area')
                      ? rl_near_branch_slugs_for_service_area($serviceAreaName, $serviceAreaTitle)
                      : [];
                    $nearBranchSlug = $nearBranchSlugs[0] ?? '';
                    $nearBranch = $branchDirectory[$nearBranchSlug] ?? null;
                    $nearBranchName = is_array($nearBranch) ? (string) ($nearBranch['name'] ?? '') : '';
                    $nearBranchLabel = trim(str_replace(['RanLanka', 'Branch', 'Main'], '', $nearBranchName));
                    if ($nearBranchLabel === '') {
                      $nearBranchLabel = 'Head Office';
                    }
                  ?>
                  <a href="<?php echo rl_h(rl_service_area_url($serviceAreaName)); ?>" class="service-area-location">
                    <span class="service-area-name"><?php echo rl_h($serviceAreaName); ?></span>
                    <span class="service-area-near">Near: <?php echo rl_h($nearBranchLabel); ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>
    <section class="branches-intro">
      <div class="container">
        <div class="branches-intro-grid">
          <div class="branches-intro-image">
            <img src="assets/images/about/about-home.jpg" alt="RanLanka Branches">
          </div>
          <div class="branches-intro-text">
            <div class="section-title section-left">
              <h2>Branch Information</h2>
              <p>Our branches are designed to provide fast valuation, secure service, and a clean professional environment for every customer.</p>
            </div>
            <p>Whether you are visiting to sell gold, silver, diamonds, or luxury watches, our team is ready to assist you with fair valuation and trusted support.</p>
            <div class="branch-benefits">
              <div class="branch-benefit-box">
                <div class="branch-benefit-icon"><i class="bi bi-lightning-charge-fill"></i></div>
                <h4>Fast Estimation</h4>
                <p>Quick checking and valuation by our experienced team.</p>
              </div>
              <div class="branch-benefit-box">
                <div class="branch-benefit-icon"><i class="bi bi-cash-coin"></i></div>
                <h4>Instant Payment</h4>
                <p>Fast payment once your item is evaluated and confirmed.</p>
              </div>
              <div class="branch-benefit-box">
                <div class="branch-benefit-icon"><i class="bi bi-shield-check"></i></div>
                <h4>Safe Process</h4>
                <p>Secure and professional service with customer privacy.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="branch-locator-section">
      <div class="container">
        <div class="branch-locator-box">
          <h2>Need Help Finding the Right Branch?</h2>
          <p>Contact our team and we will help you choose the nearest and most convenient location.</p>
          <div class="about-cta-buttons">
            <a href="contact" class="btn btn-brand">Contact Us</a>
            <a href="tel:0114544644" class="btn btn-outline-light-custom">Call Now</a>
          </div>
        </div>
      </div>
    </section>
  </main>
  <?php include 'includes/footer.php'; ?>
  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <!-- All branches always visible. Filter and duplicate HTML removed. -->
</body>
</html>
