<?php
require_once __DIR__ . '/includes/app.php';
$slug = $_GET['slug'] ?? '';
$post = $slug ? rl_blog_post_by_slug($slug) : null;
$blogFaqs = [];
$relatedBlogPosts = [];
if ($post) {
  $postSlug = (string) ($post['slug'] ?? '');
  $postTitle = (string) ($post['title'] ?? '');
  $GLOBALS['rl_social_meta_override'] = [
    'title' => $postTitle . ' | Ran Lanka Gold Guide',
    'description' => trim((string) ($post['excerpt'] ?? '')) ?: 'Practical guidance from Ran Lanka about gold testing, valuation and selling gold safely in Sri Lanka.',
    'url' => rl_absolute_url('blog-post?slug=' . rawurlencode($postSlug)),
    'image' => !empty($post['image_path']) ? rl_absolute_url((string) $post['image_path']) : rl_default_og_image_url(),
    'type' => 'article',
  ];
  $blogFaqs = [
    ['q' => 'How do I sell gold safely in Sri Lanka?', 'a' => 'Check current gold rate guidance, bring valid identification, use a verified branch, and ask the team to explain purity, payable weight and the final quotation before you decide.'],
    ['q' => 'Do I need identification to sell gold?', 'a' => 'Yes. Bring a valid NIC or passport for secure record keeping. If you have a bill, certificate or previous valuation, bring it as supporting information.'],
    ['q' => 'Can old or broken gold be valued?', 'a' => 'Yes. Old gold, broken jewellery, rings, chains, bangles, coins and bars can be assessed. Final value depends on physical testing, purity, condition and payable weight.'],
    ['q' => 'Is an online gold estimate final?', 'a' => 'No. Online guidance is only a reference. A final quotation requires physical item inspection, XRF testing where suitable, digital weighing and branch confirmation.'],
  ];
  if (stripos($postTitle . ' ' . $postSlug, 'buy gold') !== false) {
    $blogFaqs[0] = ['q' => 'How can I buy gold from Ran Lanka?', 'a' => 'Contact Ran Lanka before visiting for current selling-rate guidance, available item guidance, branch support and VAT or invoice information where applicable.'];
  }
  if (stripos($postTitle . ' ' . $postSlug, 'cash for gold') !== false) {
    $blogFaqs[0] = ['q' => 'How does cash for gold work?', 'a' => 'Bring your gold and identification to a suitable branch. The team checks purity, weight and current rate guidance before confirming the final amount and available payment options.'];
  }
  if (stripos($postTitle . ' ' . $postSlug, 'galle') !== false || stripos($postTitle . ' ' . $postSlug, 'colombo') !== false || stripos($postTitle . ' ' . $postSlug, 'negombo') !== false || stripos($postTitle . ' ' . $postSlug, 'kandy') !== false) {
    $blogFaqs[] = ['q' => 'Which city page should I open before visiting?', 'a' => 'Open the matching city page such as Sell Gold Colombo, Sell Gold Galle, Sell Gold Negombo or Sell Gold Kandy for local branch guidance, directions and service details.'];
  }
  $relatedBlogPosts = array_values(array_filter(rl_blog_posts(true, 8, 0), static function (array $relatedPost) use ($postSlug): bool {
    return (string) ($relatedPost['slug'] ?? '') !== $postSlug;
  }));
  $relatedBlogPosts = array_slice($relatedBlogPosts, 0, 4);
}
?>
<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <title><?php echo $post ? rl_h($post['title']) . ' | Blog | Ran Lanka' : 'Blog Post | Ran Lanka'; ?></title>
  <?php if ($post): ?>
  <script type="application/ld+json"><?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    '@id' => $GLOBALS['rl_social_meta_override']['url'] . '#article',
    'headline' => (string) $post['title'],
    'description' => (string) $GLOBALS['rl_social_meta_override']['description'],
    'image' => [(string) $GLOBALS['rl_social_meta_override']['image']],
    'datePublished' => (string) ($post['publish_date'] ?: $post['published_at']),
    'dateModified' => (string) ($post['updated_at'] ?: $post['published_at']),
    'author' => ['@type' => 'Organization', 'name' => trim((string) $post['author']) ?: 'Ran Lanka Editorial Team'],
    'publisher' => ['@id' => rl_absolute_url('') . '#organization'],
    'mainEntityOfPage' => (string) $GLOBALS['rl_social_meta_override']['url'],
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
  <?php if ($blogFaqs): ?>
  <script type="application/ld+json"><?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    '@id' => $GLOBALS['rl_social_meta_override']['url'] . '#faq',
    'mainEntity' => array_map(static function (array $faq): array {
      return ['@type' => 'Question', 'name' => (string) $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $faq['a']]];
    }, $blogFaqs),
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
  <?php endif; ?>
  <?php endif; ?>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/common.css?v=<?php echo filemtime(__DIR__ . '/assets/css/common.css'); ?>">
  <link rel="stylesheet" href="assets/css/navbar.css?v=<?php echo filemtime(__DIR__ . '/assets/css/navbar.css'); ?>">
  <link rel="stylesheet" href="assets/css/blogs.css?v=20260410-2">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/assets/css/responsive.css'); ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<main class="blog-post-main">
  <nav class="rl-breadcrumb container" aria-label="Breadcrumb"><a href="index">Home</a><span>/</span><a href="blogs">Blogs</a><span>/</span><span><?php echo $post ? rl_h((string) $post['title']) : 'Blog Post'; ?></span></nav>
  <div class="container py-4">
    <?php if ($post): ?>
      <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-8">
          <section class="blog-post-hero mb-4">
            <h1><?php echo rl_h($post['title']); ?></h1>
            <div class="blog-post-meta mb-2">
              <span class="blog-post-date"><i class="bi bi-calendar-event"></i> <?php
                $date = !empty($post['publish_date']) ? $post['publish_date'] : $post['published_at'];
                echo rl_h(date('F j, Y', strtotime($date)));
              ?></span>
              <span class="mx-2">|</span>
              <span class="blog-post-author"><i class="bi bi-person-circle"></i> <?php echo rl_h($post['author']); ?></span>
            </div>
            <?php if (!empty($post['image_path'])): ?>
              <img src="<?php echo rl_h($post['image_path']); ?>" alt="<?php echo rl_h((string) $post['title'] . ' - gold buyer, sell gold and cash for gold guide'); ?>" title="<?php echo rl_h((string) $post['title']); ?>" class="blog-post-hero-img mb-3">
            <?php endif; ?>
          </section>
          <section class="blog-post-content card p-4 p-md-5 mb-5 shadow-sm border-0">
            <?php
              $body = (string)($post['body'] ?? '');
              // If content looks like plain text (no HTML tags), convert newlines to paragraphs
              if (strip_tags($body) === $body) {
                $paragraphs = array_filter(array_map('trim', explode("\n\n", $body)));
                if (empty($paragraphs)) {
                  $paragraphs = array_filter(array_map('trim', explode("\n", $body)));
                }
                echo implode('', array_map(function($p) { return '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>'; }, $paragraphs));
              } else {
                echo $body;
              }
            ?>
          </section>
          <section class="blog-related-city-links card p-4 p-md-5 mb-5 shadow-sm border-0" aria-labelledby="blogCityLinksTitle">
            <span class="page-badge">City gold buyer pages</span>
            <h2 id="blogCityLinksTitle">Sell gold by city</h2>
            <p>Choose a city page for gold buyer, sell gold, cash for gold, buy gold, gold valuation, XRF testing and nearby Ran Lanka branch guidance.</p>
            <div class="blog-city-link-grid">
              <a href="gold-buyer-colombo">Sell Gold Colombo</a>
              <a href="gold-buyer-galle">Sell Gold Galle</a>
              <a href="gold-buyer-negombo">Sell Gold Negombo</a>
              <a href="gold-buyer-kandy">Sell Gold Kandy</a>
              <a href="gold-buyer-chilaw">Sell Gold Chilaw</a>
              <a href="gold-buyer-kurunegala">Sell Gold Kurunegala</a>
            </div>
          </section>
          <section class="blog-priority-links card p-4 p-md-5 mb-5 shadow-sm border-0" aria-labelledby="blogPriorityLinksTitle">
            <span class="page-badge">Plan your next step</span>
            <h2 id="blogPriorityLinksTitle">Gold price, selling and branch guides</h2>
            <p>After reading this guide, use the relevant Ran Lanka page for current rates, selling steps, nearby branches or Colombo service guidance.</p>
            <div class="blog-city-link-grid">
              <a href="gold-price-today">Gold Price Today Sri Lanka</a>
              <a href="sell-gold">Sell Gold Sri Lanka</a>
              <a href="branches">Gold Buyer Near Me</a>
              <a href="gold-buyer-colombo">Gold Buyer Colombo</a>
            </div>
          </section>
          <?php if ($blogFaqs): ?>
          <section class="blog-faq-section card p-4 p-md-5 mb-5 shadow-sm border-0" aria-labelledby="blogFaqTitle">
            <span class="page-badge">Gold guide FAQ</span>
            <h2 id="blogFaqTitle">Common questions</h2>
            <div class="blog-faq-grid">
              <?php foreach ($blogFaqs as $index => $faq): ?>
                <details <?php echo $index === 0 ? 'open' : ''; ?>>
                  <summary><?php echo rl_h((string) $faq['q']); ?></summary>
                  <p><?php echo rl_h((string) $faq['a']); ?></p>
                </details>
              <?php endforeach; ?>
            </div>
          </section>
          <?php endif; ?>
          <?php if ($relatedBlogPosts): ?>
          <section class="blog-related-articles card p-4 p-md-5 mb-5 shadow-sm border-0" aria-labelledby="blogRelatedTitle">
            <span class="page-badge">Related gold guides</span>
            <h2 id="blogRelatedTitle">Read next</h2>
            <div class="blog-related-article-grid">
              <?php foreach ($relatedBlogPosts as $relatedPost): ?>
                <a href="blog-post?slug=<?php echo urlencode((string) $relatedPost['slug']); ?>">
                  <strong><?php echo rl_h((string) $relatedPost['title']); ?></strong>
                  <span>Read guide <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-danger mt-5">Blog post not found.</div>
    <?php endif; ?>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
</body>
</html>
