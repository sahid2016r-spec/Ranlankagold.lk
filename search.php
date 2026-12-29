<?php
require_once __DIR__ . '/includes/app.php';

$query = trim((string) ($_GET['q'] ?? ''));
$queryLower = function_exists('mb_strtolower') ? mb_strtolower($query, 'UTF-8') : strtolower($query);
$cityProfiles = function_exists('rl_primary_city_profiles') ? rl_primary_city_profiles() : [];
$results = [];

foreach ($cityProfiles as $slug => $city) {
    $haystack = strtolower((string) ($city['name'] ?? '') . ' ' . ($city['region'] ?? '') . ' ' . ($city['summary'] ?? ''));
    if ($queryLower !== '' && strpos($haystack, $queryLower) !== false) {
        $results[] = ['url' => 'gold-buyer-' . $slug, 'title' => 'Gold Buyer ' . ($city['name'] ?? $slug), 'description' => $city['summary'] ?? 'Gold buyer and sell-gold guidance with nearby branch directions.'];
    }
}

$serviceResults = [
    ['url' => 'gold-price-today', 'title' => 'Gold Price Today Sri Lanka', 'description' => 'Check 22K and 24K gold-rate guidance before you visit.'],
    ['url' => 'sell-gold', 'title' => 'Sell Gold Sri Lanka', 'description' => 'Learn about testing, weighing, valuation and payment.'],
    ['url' => 'branches', 'title' => 'Ran Lanka Branches', 'description' => 'Find branch details, maps, directions, calls and WhatsApp support.'],
    ['url' => 'free-gold-testing', 'title' => 'Free Gold Testing', 'description' => 'Understand the gold testing and valuation process.'],
];
foreach ($serviceResults as $result) {
    $haystack = strtolower($result['title'] . ' ' . $result['description']);
    if ($queryLower === '' || strpos($haystack, $queryLower) !== false) {
        $results[] = $result;
    }
}
$results = array_slice($results, 0, 20);
$pageTitle = $query !== '' ? 'Search Results for ' . $query . ' | Ran Lanka Gold' : 'Search Ran Lanka Gold';
$pageDescription = 'Search Ran Lanka Gold for gold buyers, sell-gold services, today gold price guidance, branches and free gold testing.';
$rlSocialMeta = ['title' => $pageTitle, 'description' => $pageDescription, 'url' => rl_absolute_url('search')];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo rl_h($pageTitle); ?></title>
  <meta name="description" content="<?php echo rl_h($pageDescription); ?>">
  <meta name="robots" content="noindex,follow">
  <?php include __DIR__ . '/includes/pwa-head.php'; ?>
  <style>.search-page{padding:3rem 0 5rem}.search-form{display:flex;gap:.75rem;max-width:720px;margin:1.5rem auto 2rem}.search-form input{flex:1;border:1px solid #d8c7cf;border-radius:12px;padding:.85rem 1rem}.search-results{display:grid;gap:1rem;max-width:900px;margin:auto}.search-result{display:block;padding:1.2rem;border:1px solid #eadde3;border-radius:16px;background:#fff}.search-result h2{margin:0 0 .35rem;color:#760039;font-size:1.2rem}.search-result p{margin:0;color:#4d4550}</style>
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>
  <main id="main-content" class="search-page"><div class="container">
    <nav class="rl-breadcrumb" aria-label="Breadcrumb"><a href="index">Home</a><span>/</span><span>Search</span></nav>
    <div class="section-title text-center"><span class="page-badge">Ran Lanka Gold</span><h1>Search Ran Lanka Gold</h1><p>Find a gold buyer, sell-gold guide, gold price page or branch near you.</p></div>
    <form class="search-form" method="get" action="search"><label class="visually-hidden" for="siteSearch">Search Ran Lanka Gold</label><input id="siteSearch" name="q" value="<?php echo rl_h($query); ?>" placeholder="Try gold buyer Colombo" type="search"><button class="btn btn-brand" type="submit">Search</button></form>
    <?php if ($query !== '' && !$results): ?><p class="text-center">No matching page was found. Try <a href="gold-price-today">gold price today Sri Lanka</a> or <a href="branches">view all branches</a>.</p><?php endif; ?>
    <div class="search-results"><?php foreach ($results as $result): ?><a class="search-result" href="<?php echo rl_h($result['url']); ?>"><h2><?php echo rl_h($result['title']); ?></h2><p><?php echo rl_h($result['description']); ?></p></a><?php endforeach; ?></div>
  </div></main>
  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
