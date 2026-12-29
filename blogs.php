<?php
require_once __DIR__ . '/includes/app.php';

$meta = rl_page_meta(
  'blogs',
  'Gold News, Prices & Selling Guides Sri Lanka | Ran Lanka',
  'Read Ran Lanka gold articles for Sri Lanka market updates, gold price insights, valuation advice, jewellery guides and tips for selling gold safely.'
);
$metaDescription = trim((string) ($meta['description'] ?? ''));
$metaKeywords = implode(', ', [
  'gold blog sri lanka',
  'gold blogs sri lanka',
  'Ran Lanka blog',
  'gold news sri lanka',
  'latest gold news sri lanka',
  'gold market news sri lanka',
  'gold market updates sri lanka',
  'gold price news sri lanka',
  'gold price trends sri lanka',
  'gold price insights',
  'gold investment news sri lanka',
  'gold selling guide sri lanka',
  'sell gold tips sri lanka',
  'how to sell gold sri lanka',
  'gold selling advice',
  'safe gold selling sri lanka',
  'best time to sell gold sri lanka',
  'gold resale value sri lanka',
  'improve gold resale value',
  'gold valuation guide',
  'gold appraisal guide',
  'gold purity guide',
  'gold jewellery guide sri lanka',
  'jewellery resale tips sri lanka',
  'old gold selling tips',
  'cash for gold tips',
  'gold buyer guide sri lanka',
  'choose a gold buyer',
  'questions before selling gold',
  '18k 21k 22k 24k gold guide',
  'gold rate guide sri lanka',
  'precious metals news sri lanka',
  'sri lanka gold market',
]);
$metaCanonicalBase = trim((string) ($meta['canonical'] ?? ''));
$metaCanonicalUrl = $metaCanonicalBase !== '' ? rtrim($metaCanonicalBase, '/') . '/blogs' : '';
$metaRobots = trim((string) ($meta['robots'] ?? ''));
if ($metaRobots === '') {
  $metaRobots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
}

$blogPosts = rl_blog_posts(true, 30);
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo rl_h($meta['title']); ?></title>
  <meta name="description" content="<?php echo rl_h($metaDescription); ?>">
  <meta name="keywords" content="<?php echo rl_h($metaKeywords); ?>">
  <?php if ($metaCanonicalUrl !== ''): ?><link rel="canonical" href="<?php echo rl_h($metaCanonicalUrl); ?>"><?php endif; ?>
  <meta name="robots" content="<?php echo rl_h($metaRobots); ?>">
  <meta name="author" content="Ran Lanka">

  <meta property="og:type" content="website">
  <meta property="og:locale" content="en_LK">
  <meta property="og:site_name" content="Ran Lanka">
  <meta property="og:title" content="<?php echo rl_h($meta['title']); ?>">
  <meta property="og:description" content="<?php echo rl_h($metaDescription); ?>">
  <?php if ($metaCanonicalUrl !== ''): ?><meta property="og:url" content="<?php echo rl_h($metaCanonicalUrl); ?>"><?php endif; ?>

  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="<?php echo rl_h($meta['title']); ?>">
  <meta name="twitter:description" content="<?php echo rl_h($metaDescription); ?>">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/blogs.css?v=<?php echo filemtime(__DIR__ . '/assets/css/blogs.css'); ?>">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main id="main-content">

<!-- HERO -->
<section class="blogs-hero">
  <div class="hero-bg-icons" aria-hidden="true">
    <i class="bi bi-coin icon-coin-1"></i>
    <i class="bi bi-cash-coin icon-coin-2"></i>
    <i class="bi bi-gem icon-coin-3"></i>
    <i class="bi bi-credit-card-2-front icon-coin-4"></i>
    <i class="bi bi-circle icon-coin-5"></i>
  </div>
  <div class="container">
    <div class="blogs-hero-content">
      <span class="page-badge">Ran Lanka Blogs</span>
      <h1>Gold News, Price Insights &amp; Selling Guides</h1>
      <p>
        Latest updates, useful guides, and trending stories about gold in Sri Lanka
        and around the world.
      </p>
      <div class="blogs-hero-buttons">
        <a href="contact" class="btn btn-brand">Contact Us</a>
        <a href="services" class="btn btn-outline-light-custom">Our Services</a>
      </div>
    </div>
  </div>
</section>

<!-- INTRO -->
<section class="blogs-intro-section">
  <div class="container">
    <div class="blogs-intro-grid">
      <div class="blogs-intro-text">
        <div class="section-title section-left">
          <h2>Gold News, Tips & Market Updates</h2>
          <p>
            Ran Lanka’s blog page highlights current gold topics, resale value tips,
            market updates, and selling advice for Sri Lankan customers.
          </p>
        </div>

        <p>
          The current blog listing includes topics such as resale value comparisons,
          questions to ask before selling, gold market profitability, maximizing resale value,
          current gold rates, and safe selling guidance.
        </p>

        <div class="blogs-mini-points">
          <div class="mini-info-box">
            <i class="bi bi-newspaper"></i>
            <span>Latest Gold News</span>
          </div>
          <div class="mini-info-box">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Market Insights</span>
          </div>
          <div class="mini-info-box">
            <i class="bi bi-lightbulb"></i>
            <span>Selling Tips</span>
          </div>
        </div>
      </div>

      <div class="blogs-intro-image">
        <img src="assets/images/blogs/gold-rates-guide.webp" width="1536" height="1024" loading="lazy" decoding="async" alt="Gold market news and valuation guidance">
      </div>
    </div>
  </div>
</section>

<!-- BLOG LIST -->
<section class="blogs-list-section">
  <div class="container">
    <div class="section-title text-center">
      <h2>Latest Gold Articles &amp; Guides</h2>
      <p>Gold news, market insights, and selling tips from Ran Lanka experts.</p>
    </div>

    <div class="blogs-grid">
      <!-- Static blog card for Top 7 Questions blog -->
      
      <?php if ($blogPosts): ?>
        <?php foreach ($blogPosts as $post): ?>
          <article class="blog-card">
            <div class="blog-card-image">
              <?php if (!empty($post['image_path'])): ?>
                <img src="<?php echo rl_h((string) $post['image_path']); ?>" alt="<?php echo rl_h((string) $post['title']); ?>" loading="lazy" decoding="async">
              <?php else: ?>
                <img src="assets/images/blogs/gold-rates-guide.webp" alt="<?php echo rl_h((string) $post['title']); ?>" loading="lazy" decoding="async">
              <?php endif; ?>
            </div>
            <div class="blog-card-content">
              <span class="blog-date"><?php echo $post['published_at'] ? rl_h(date('F j, Y', strtotime((string) $post['published_at']))) : ''; ?></span>
              <h3><?php echo rl_h((string) $post['title']); ?></h3>
              <?php if (!empty($post['excerpt'])): ?>
                <p><?php echo rl_h((string) $post['excerpt']); ?></p>
              <?php endif; ?>
              <a href="blog-post?slug=<?php echo urlencode((string) $post['slug']); ?>" class="blog-read-more" aria-label="Read <?php echo rl_h((string) $post['title']); ?>">Read More <i class="bi bi-arrow-right"></i></a>
            </div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-center w-100" style="padding:2rem 0;">No blog posts published yet. Check back soon.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="blogs-cta-section">
  <div class="container">
    <div class="blogs-cta-box">
      <h2>Need Help Selling Gold?</h2>
      <p>
        Contact our team today for trusted valuation, fair pricing, and customer-friendly support.
      </p>
      <div class="about-cta-buttons">
        <a href="contact" class="btn btn-brand">Contact Us</a>
        <a href="branches" class="btn btn-outline-light-custom">Visit Branches</a>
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
