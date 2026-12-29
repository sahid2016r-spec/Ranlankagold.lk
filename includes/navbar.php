<?php
if (!function_exists('rl_sold_ticker_items')) {
  $dataFile = __DIR__ . '/data.php';
  if (is_file($dataFile)) {
    require_once $dataFile;
  }
}

$soldTickerItems = function_exists('rl_sold_ticker_items')
  ? rl_sold_ticker_items(true)
  : [];
$soldTickerItems = array_values(array_filter($soldTickerItems, static function (array $item): bool {
  $path = trim((string) ($item['image_path'] ?? ''));
  if ($path === '') {
    return false;
  }
  if (preg_match('#^https?://#i', $path)) {
    return true;
  }
  return is_file(__DIR__ . '/../' . ltrim(str_replace('\\', '/', $path), '/'));
}));

$currentScript = strtolower((string) pathinfo((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'), PATHINFO_FILENAME));
?>

<nav class="navbar custom-navbar">
  <a class="skip-link" href="#main-content">Skip to main content</a>
  <div class="container navbar-wrapper">
    <a class="navbar-brand" href="index.php" aria-label="Ran Lanka home">
      <img src="assets/images/logo/ranlanka-gold-wide-logo-360.webp" alt="Ran Lanka Gold" class="logo-img" width="360" height="198" decoding="async" style="border-radius:16px;clip-path:inset(0 round 16px);overflow:hidden;">
    </a>

    <button
      class="nav-toggle"
      type="button"
      aria-label="Toggle navigation"
      aria-expanded="false"
      aria-controls="siteNav">
      <span></span>
      <span></span>
      <span></span>
    </button>

    <ul class="navbar-nav" id="siteNav">
      <li class="mobile-menu-brand" aria-hidden="true">
        <img src="assets/images/logo/ranlanka-gold-wide-logo-360.webp" alt="Ran Lanka Gold logo" class="mobile-menu-brand-logo" width="360" height="198" decoding="async" style="border-radius:16px;clip-path:inset(0 round 16px);overflow:hidden;">
        <span>Menu</span>
      </li>

      <li class="nav-item nav-search-trigger-mobile-item">
        <button type="button" class="nav-search-trigger-mobile" id="mobileNavSearchTrigger" aria-label="Open site search">
          <span>Search</span>
        </button>
      </li>

      <li class="nav-item"><a class="nav-link<?php if($currentScript==='index'){echo ' active';} ?>" href="index.php">Home</a></li>

      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="services.php" aria-haspopup="true" aria-expanded="false">Services</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="services.php">All Services</a></li>
          <li><a class="dropdown-item" href="sell-gold.php">Sell Gold</a></li>
          <li><a class="dropdown-item" href="buy-gold.php">Buy Gold</a></li>
          <li><a class="dropdown-item" href="cash-for-gold.php">Cash for Gold</a></li>
          <li><a class="dropdown-item" href="diamond.php">Cash for Diamonds</a></li>
          <li><a class="dropdown-item" href="silver.php">Cash for Silver</a></li>
          <li><a class="dropdown-item" href="brand-watches.php">Luxury Watches</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="buy-gold.php">Gold Buying Guide</a></li>
          <li><a class="dropdown-item" href="sell-old-gold.php">Old Gold</a></li>
          <li><a class="dropdown-item" href="free-gold-testing">Gold Testing</a></li>
          <li><a class="dropdown-item" href="door-to-door-service.php">Door to Door Service</a></li>
          <li><a class="dropdown-item" href="sell-gold.php">Online Selling</a></li>
        </ul>
      </li>

      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="branches.php" aria-haspopup="true" aria-expanded="false">Branches</a>
        <ul class="dropdown-menu branches-dropdown-menu">
          <?php
            $navBranches = function_exists('rl_branch_directory') ? rl_branch_directory() : [];
            $navActiveBranches = array_filter($navBranches, static function (array $branch): bool {
              return !empty($branch['active']);
            });
          ?>
          <li><a class="dropdown-item dropdown-item-featured" href="branches.php">All <?php echo count($navActiveBranches); ?> Branches</a></li>
          <li><hr class="dropdown-divider"></li>
          <?php foreach ($navActiveBranches as $navBranchSlug => $navBranch): ?>
            <?php
              $navBranchArea = trim((string) ($navBranch['area'] ?? $navBranch['name'] ?? $navBranchSlug));
              $navBranchLabel = $navBranchArea;
              if ($navBranchSlug === 'bambalapitiya-branch') {
                $navBranchLabel = 'Ran Lanka Gold Buyer Head Office';
              }
            ?>
            <li><a class="dropdown-item" href="<?php echo rl_h($navBranchSlug); ?>"><?php echo rl_h($navBranchLabel); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </li>

      <li class="nav-item"><a class="nav-link<?php if($currentScript==='about'){echo ' active';} ?>" href="about.php">About</a></li>
      <li class="nav-item"><a class="nav-link<?php if($currentScript==='contact'){echo ' active';} ?>" href="contact.php">Contact</a></li>

    </ul>

    <div class="mobile-nav-backdrop" aria-hidden="true"></div>

    <div class="nav-right">
      <button type="button" class="nav-search-trigger" id="navSearchTrigger" aria-label="Open site search">
        <span>Search</span>
      </button>
      <div class="location-box">
        <span class="location-text">Sri Lanka</span>
      </div>
    </div>
  </div>
</nav>

<div class="site-search-modal" id="siteSearchModal" aria-hidden="true" inert>
  <div class="site-search-backdrop" data-search-close="true"></div>
  <div class="site-search-dialog" role="dialog" aria-modal="true" aria-label="Search pages">
    <div class="site-search-head">
      <h3>Search Ran Lanka</h3>
      <button type="button" class="site-search-close" id="siteSearchClose" aria-label="Close search">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
    <div class="site-search-input-wrap">
      <i class="bi bi-search" aria-hidden="true"></i>
      <input type="search" id="siteSearchInput" placeholder="Search services, pages, branches..." autocomplete="off">
    </div>
    <div class="site-search-body" id="siteSearchResults"></div>
  </div>
</div>

<?php
if (!function_exists('rl_ticker_image_path')) {
  function rl_ticker_image_path(array $item): string {
    $original = trim((string) ($item['image_path'] ?? ''));
    if ($original === '' || preg_match('#^https?://#i', $original)) return $original;
    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $original);
    if (is_string($webp) && is_file(__DIR__ . '/../' . ltrim(str_replace('\\', '/', $webp), '/'))) return $webp;
    return $original;
  }
}
?><?php if (!empty($soldTickerItems)): ?>
<section class="sold-ticker" aria-label="Live sold updates">
  <div class="sold-ticker-inner">
    <div class="sold-ticker-label">
      <i class="bi bi-fire"></i>
      <span>Live Updates</span>
    </div>
    <div class="sold-ticker-track-wrap">
      <div class="sold-ticker-track">
        <?php foreach ($soldTickerItems as $item): ?>
          <article class="sold-ticker-item">
            <button
              type="button"
              class="sold-ticker-open"
              data-item-name="<?php echo rl_h((string) ($item['item_name'] ?? '')); ?>"
              data-status-text="<?php echo rl_h((string) ($item['status_text'] ?? '')); ?>"
              data-image-path="<?php echo rl_h(rl_ticker_image_path($item)); ?>"
              aria-label="View <?php echo rl_h((string) ($item['item_name'] ?? 'ticker item')); ?> details">
              <img src="<?php echo rl_h(rl_ticker_image_path($item)); ?>" alt="<?php echo rl_h($item['item_name']); ?>" width="48" height="48" loading="lazy" decoding="async">
              <div class="sold-ticker-copy">
                <strong><?php echo rl_h($item['item_name']); ?></strong>
                <span><?php echo rl_h($item['status_text']); ?></span>
              </div>
            </button>
          </article>
        <?php endforeach; ?>

        <?php foreach ($soldTickerItems as $item): ?>
          <article class="sold-ticker-item" aria-hidden="true" inert>
            <button
              type="button"
              class="sold-ticker-open"
              tabindex="-1"
              data-item-name="<?php echo rl_h((string) ($item['item_name'] ?? '')); ?>"
              data-status-text="<?php echo rl_h((string) ($item['status_text'] ?? '')); ?>"
              data-image-path="<?php echo rl_h(rl_ticker_image_path($item)); ?>">
              <img src="<?php echo rl_h(rl_ticker_image_path($item)); ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
              <div class="sold-ticker-copy">
                <strong><?php echo rl_h($item['item_name']); ?></strong>
                <span><?php echo rl_h($item['status_text']); ?></span>
              </div>
            </button>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<div
  class="sold-ticker-modal"
  id="soldTickerModal"
  aria-hidden="true"
  inert
  data-wa="94712714714">
  <div class="sold-ticker-modal-backdrop" data-sold-ticker-close="true"></div>
  <div class="sold-ticker-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="soldTickerModalTitle">
    <button type="button" class="sold-ticker-modal-close" id="soldTickerModalClose" aria-label="Close live update details">
      <i class="bi bi-x-lg"></i>
    </button>
    <div class="sold-ticker-modal-media">
      <img id="soldTickerModalImage" src="" alt="">
      <button type="button" class="sold-ticker-modal-nav sold-ticker-modal-prev" id="soldTickerModalPrev" aria-label="Previous live update">
        <i class="bi bi-chevron-left"></i>
      </button>
      <button type="button" class="sold-ticker-modal-nav sold-ticker-modal-next" id="soldTickerModalNext" aria-label="Next live update">
        <i class="bi bi-chevron-right"></i>
      </button>
    </div>
    <div class="sold-ticker-modal-body">
      <span class="sold-ticker-modal-kicker">Live Update</span>
      <h3 id="soldTickerModalTitle"></h3>
      <span class="sold-ticker-modal-status" id="soldTickerModalStatus"></span>
      <p id="soldTickerModalText"></p>
      <div class="sold-ticker-modal-dots" id="soldTickerModalDots" role="group" aria-label="Live update slides"></div>
      <a href="#" class="sold-ticker-whatsapp" id="soldTickerWhatsapp" target="_blank" rel="noopener" data-track="whatsapp_chat">
        <i class="bi bi-whatsapp"></i>
        <span>Contact on WhatsApp</span>
      </a>
    </div>
  </div>
</div>
<?php endif; ?>

<style<?php echo rl_csp_nonce_attr(); ?>>
  .custom-navbar,
  .custom-navbar.sticky-active{
    background:#5a0336 !important;
    border-bottom:1px solid rgba(242, 201, 76, 0.28) !important;
    box-shadow:0 8px 24px rgba(122, 6, 73, 0.18) !important;
  }

  .custom-navbar .logo-img,
  .custom-navbar .mobile-menu-brand-logo{
    background:#5a0336 !important;
    border-radius:16px !important;
    clip-path:inset(0 round 16px) !important;
    overflow:hidden !important;
  }

  .custom-navbar .navbar-brand{
    border-radius:16px !important;
    clip-path:inset(0 round 16px) !important;
    overflow:hidden !important;
  }

  .custom-navbar,
  .custom-navbar a,
  .custom-navbar button,
  .custom-navbar span,
  .custom-navbar i,
  .custom-navbar .nav-link,
  .custom-navbar .nav-link:hover,
  .custom-navbar .nav-link:focus,
  .custom-navbar .nav-link.active,
  .custom-navbar .dropdown-toggle,
  .custom-navbar .dropdown-item,
  .custom-navbar .dropdown-item:hover,
  .custom-navbar .dropdown-item:focus,
  .custom-navbar .dropdown-item.active{
    color:#fff !important;
  }

  .custom-navbar .dropdown-menu{
    background:#5a0336 !important;
  }

  .custom-navbar .dropdown-item:hover,
  .custom-navbar .dropdown-item:focus,
  .custom-navbar .dropdown-item.active{
    background:rgba(242, 201, 76, 0.18) !important;
  }

  .custom-navbar .nav-link,
  .custom-navbar .dropdown-item{
    transform-style:preserve-3d;
    transition:all .2s ease;
  }

  .custom-navbar .nav-link:hover,
  .custom-navbar .nav-link:focus,
  .custom-navbar .nav-link.active,
  .custom-navbar .dropdown-item:hover,
  .custom-navbar .dropdown-item:focus,
  .custom-navbar .dropdown-item.active{
    background:linear-gradient(145deg, rgba(212, 203, 196, 0.18), rgba(122, 6, 73, 0.94)) !important;
    border-color:rgba(242, 201, 76, 0.62) !important;
    transform:translateY(-3px) scale(1.02);
    box-shadow:
      4px 5px 0 rgba(42, 0, 25, 0.34),
      0 10px 18px rgba(0, 0, 0, 0.18),
      inset 1px 1px 0 rgba(255, 255, 255, 0.14) !important;
  }

  .mobile-menu-brand{
    display:none;
  }

  .nav-search-trigger-mobile-item{
    display:none;
  }

  .nav-right{
    display:flex;
    align-items:center;
    gap:10px;
    flex:0 0 auto;
    margin-left:auto;
    position:relative;
    z-index:2;
  }

  .nav-search-trigger{
    display:none;
    width:42px;
    height:42px;
    border-radius:50%;
    border:1px solid rgba(242,201,76,.45);
    background:rgba(212, 203, 196, .12);
    display:inline-flex;
    align-items:center;
    justify-content:center;
    color:#fff;
    transition:all .2s ease;
  }

  .nav-search-trigger:hover,
  .nav-search-trigger:focus-visible{
    background:rgba(242, 201, 76, 0.18);
    color:#fff;
    border-color:#f2c94c;
  }

  .nav-search-trigger .bi{
    font-size:16px;
    color:currentColor !important;
  }

  .nav-search-trigger-mobile{
    width:100%;
    border:1px solid rgba(122,6,73,.16);
    border-radius:8px;
    background:#D4CBC4;
    color:#1a1a1a;
    font-size:15px;
    font-weight:600;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:11px 12px;
  }

  .site-search-modal{
    position:fixed;
    inset:0;
    z-index:12000;
    opacity:0;
    pointer-events:none;
    transition:opacity .2s ease;
  }

  .site-search-modal.is-open{
    opacity:1;
    pointer-events:auto;
  }

  .site-search-backdrop{
    position:absolute;
    inset:0;
    background:rgba(14, 7, 11, 0.58);
    backdrop-filter:blur(2px);
  }

  .site-search-dialog{
    position:relative;
    z-index:1;
    width:min(92vw, 720px);
    max-height:86vh;
    overflow:auto;
    margin:6vh auto;
    background:#D4CBC4;
    border-radius:18px;
    border:1px solid rgba(122,6,73,.15);
    box-shadow:0 24px 60px rgba(25, 10, 17, 0.4);
    padding:18px;
  }

  .site-search-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:12px;
  }

  .site-search-head h3{
    font-size:24px;
    margin:0;
    color:#5a0336;
  }

  .site-search-close{
    width:36px;
    height:36px;
    border-radius:10px;
    border:1px solid rgba(122,6,73,.2);
    background:#D4CBC4;
    color:#7a0649;
  }

  .site-search-input-wrap{
    position:relative;
    margin-bottom:12px;
  }

  .site-search-input-wrap i{
    position:absolute;
    left:12px;
    top:50%;
    transform:translateY(-50%);
    color:#7a0649;
  }

  #siteSearchInput{
    width:100%;
    border:1px solid rgba(122,6,73,.25);
    border-radius:12px;
    padding:12px 12px 12px 38px;
    font-size:15px;
  }

  .site-search-body{
    display:grid;
    gap:8px;
    max-height:50vh;
    overflow:auto;
  }

  .site-search-link{
    border:1px solid rgba(122,6,73,.14);
    border-radius:12px;
    padding:10px 12px;
    text-decoration:none;
    color:#1a1a1a;
    background:#D4CBC4;
    display:block;
  }

  .site-search-link strong{
    display:block;
    font-size:14px;
    color:#5a0336;
  }

  .site-search-link span{
    display:block;
    font-size:12px;
    color:#ffffff;
  }

  .site-search-empty{
    border:1px dashed rgba(122,6,73,.24);
    border-radius:12px;
    padding:12px;
    font-size:14px;
    color:#ffffff;
    text-align:center;
  }

  .sold-ticker{
    background:linear-gradient(90deg,#D4CBC4 0%,#D4CBC4 45%,#D4CBC4 100%);
    border-top:1px solid rgba(122,6,73,0.12);
    border-bottom:1px solid rgba(122,6,73,0.12);
    overflow:hidden;
    position:sticky;
    left:0;
    right:0;
    top:var(--ticker-top, 74px);
    z-index:1090;
    box-shadow:0 5px 16px rgba(0,0,0,.08);
  }

  .sold-ticker-inner{
    max-width:1320px;
    margin:0 auto;
    padding:0;
    display:flex;
    align-items:center;
    gap:14px;
  }

  .sold-ticker-label{
    flex-shrink:0;
    margin-left:14px;
    padding:5px 12px;
    background:#7a0649;
    color:#fff;
    font-size:12px;
    font-weight:700;
    letter-spacing:.2px;
    display:inline-flex;
    align-items:center;
    gap:6px;
    box-shadow:0 6px 14px rgba(122,6,73,.22);
  }

  .sold-ticker-label i{
    color:#ffffff;
    font-size:13px;
  }

  .sold-ticker-track-wrap{
    overflow:hidden;
    flex:1;
    min-width:0;
    cursor:grab;
    touch-action:pan-y;
    user-select:none;
  }

  .sold-ticker-track-wrap.is-dragging{
    cursor:grabbing;
  }

  .sold-ticker-track{
    display:flex;
    align-items:center;
    gap:12px;
    width:max-content;
    animation:soldTickerMove 42s linear infinite;
  }

  .sold-ticker-track.is-manual{
    animation:none;
    will-change:transform;
  }

  .sold-ticker-item{
    min-width:260px;
    padding:0;
    border-radius:12px;
    background:#D4CBC4;
    border:2px solid #5a0336;
    box-shadow:0 4px 12px rgba(90,3,54,.16);
    overflow:hidden;
  }

  .sold-ticker-open{
    width:100%;
    border:0;
    background:linear-gradient(145deg, #e5dbd3 0%, #D4CBC4 58%, #bbaaa1 100%) !important;
    color:#5a0336 !important;
    display:flex;
    align-items:center;
    gap:10px;
    padding:6px 11px;
    text-align:left;
    cursor:pointer;
  }

  .sold-ticker-open:hover,
  .sold-ticker-open:focus-visible{
    background:linear-gradient(145deg, #e5dbd3 0%, #D4CBC4 58%, #bbaaa1 100%) !important;
    color:#5a0336 !important;
    outline:none;
  }

  .sold-ticker-open:focus-visible{
    box-shadow:inset 0 0 0 2px rgba(122,6,73,.35);
  }

  .sold-ticker-item img{
    width:42px;
    height:42px;
    object-fit:cover;
    border-radius:10px;
    border:2px solid #5a0336;
    flex-shrink:0;
    background:#f8f8f8;
  }

  .sold-ticker-copy{
    display:flex;
    flex-direction:column;
    gap:1px;
    line-height:1.2;
  }

  .sold-ticker-copy strong{
    font-size:12.5px;
    color:#3a0323;
    font-weight:700;
    white-space:nowrap;
  }

  .sold-ticker-copy span{
    font-size:11.5px;
    color:#b00020;
    font-weight:800;
    letter-spacing:.3px;
    white-space:nowrap;
  }

  .sold-ticker-modal{
    position:fixed;
    inset:0;
    z-index:13000;
    opacity:0;
    pointer-events:none;
    transition:opacity .2s ease;
  }

  .sold-ticker-modal.is-open{
    opacity:1;
    pointer-events:auto;
  }

  .sold-ticker-modal-backdrop{
    position:absolute;
    inset:0;
    background:rgba(17, 8, 12, .66);
    backdrop-filter:blur(3px);
  }

  .sold-ticker-modal-dialog{
    position:relative;
    z-index:1;
    width:min(92vw, 760px);
    max-height:86vh;
    overflow:auto;
    margin:7vh auto;
    background:#D4CBC4;
    border:1px solid rgba(122,6,73,.16);
    border-radius:14px;
    box-shadow:0 24px 70px rgba(14, 7, 11, .38);
    display:grid;
    grid-template-columns:minmax(240px, .9fr) 1fr;
  }

  .sold-ticker-modal-close{
    position:absolute;
    top:12px;
    right:12px;
    z-index:2;
    width:38px;
    height:38px;
    border-radius:10px;
    border:1px solid rgba(122,6,73,.18);
    background:#D4CBC4;
    color:#7a0649;
    display:inline-flex;
    align-items:center;
    justify-content:center;
  }

  .sold-ticker-modal-media{
    position:relative;
    min-height:320px;
    background:#f7f3ef;
  }

  .sold-ticker-modal-media img{
    width:100%;
    height:100%;
    min-height:320px;
    display:block;
    object-fit:cover;
  }

  .sold-ticker-modal-nav{
    position:absolute;
    top:50%;
    transform:translateY(-50%);
    width:40px;
    height:40px;
    border-radius:50%;
    border:1px solid rgba(255,255,255,.72);
    background:rgba(58,3,35,.72);
    color:#fff;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 8px 20px rgba(0,0,0,.22);
  }

  .sold-ticker-modal-nav:hover,
  .sold-ticker-modal-nav:focus-visible{
    background:#7a0649;
    color:#fff;
  }

  .sold-ticker-modal-nav.is-hidden{
    display:none;
  }

  .sold-ticker-modal-prev{
    left:12px;
  }

  .sold-ticker-modal-next{
    right:12px;
  }

  .sold-ticker-modal-body{
    padding:30px 28px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    gap:12px;
  }

  .sold-ticker-modal-kicker{
    width:max-content;
    max-width:100%;
    padding:5px 10px;
    border-radius:999px;
    background:#D4CBC4;
    color:#7a0649;
    font-size:11px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.5px;
  }

  .sold-ticker-modal-body h3{
    margin:0;
    color:#3a0323;
    font-size:26px;
    line-height:1.18;
  }

  .sold-ticker-modal-status{
    width:max-content;
    max-width:100%;
    padding:7px 11px;
    border-radius:8px;
    background:#D4CBC4;
    color:#b00020;
    font-size:13px;
    font-weight:800;
  }

  .sold-ticker-modal-status.is-available{
    background:#edf9f0;
    color:#157347;
  }

  .sold-ticker-modal-status.is-sold{
    background:#D4CBC4;
    color:#b00020;
  }

  .sold-ticker-modal-body p{
    margin:0;
    color:#4d4046;
    font-size:14px;
    line-height:1.6;
  }

  .sold-ticker-modal-dots{
    display:flex;
    flex-wrap:wrap;
    gap:7px;
    align-items:center;
  }

  .sold-ticker-modal-dot{
    width:9px;
    height:9px;
    border-radius:50%;
    border:0;
    background:#dcc9d4;
    padding:0;
  }

  .sold-ticker-modal-dot.is-active{
    width:22px;
    border-radius:999px;
    background:#7a0649;
  }

  .sold-ticker-whatsapp{
    width:max-content;
    max-width:100%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    margin-top:4px;
    padding:11px 15px;
    border-radius:8px;
    background:#25d366;
    color:#063d1e;
    font-size:14px;
    font-weight:800;
    text-decoration:none;
    box-shadow:0 10px 20px rgba(37, 211, 102, .2);
  }

  .sold-ticker-whatsapp:hover,
  .sold-ticker-whatsapp:focus-visible{
    color:#052d17;
    background:#20c461;
    text-decoration:none;
  }

  @keyframes soldTickerMove{
    from{ transform:translateX(0); }
    to{ transform:translateX(-50%); }
  }

  @media(max-width:991px){
    .sold-ticker-track{
      animation-play-state:running;
      animation-duration:34s;
    }

    .sold-ticker-inner{
      padding:7px 0;
      gap:8px;
    }

    .sold-ticker.is-nav-open{
      opacity:0;
      visibility:hidden;
      pointer-events:none;
    }

    .sold-ticker-label{
      margin-left:8px;
      width:32px;
      height:32px;
      padding:0;
      justify-content:center;
      font-size:10px;
    }

    .sold-ticker-label span{
      display:none;
    }

    .sold-ticker-label i{
      font-size:15px;
    }

    .sold-ticker-item{
      min-width:214px;
    }

    .sold-ticker-open{
      padding:5px 8px;
      gap:8px;
    }

    .sold-ticker-item img{
      width:36px;
      height:36px;
      border-radius:8px;
    }

    .sold-ticker-copy strong{ font-size:11px; }
    .sold-ticker-copy span{ font-size:10px; }

    .custom-navbar .nav-toggle{
      display:inline-flex !important;
      margin-left:auto;
    }

    .custom-navbar .nav-right{
      display:none !important;
    }

    .custom-navbar .nav-search-trigger-mobile-item{
      display:block !important;
      width:100%;
    }

    .custom-navbar .navbar-nav{
      display:flex !important;
      position:fixed !important;
      top:0 !important;
      right:0 !important;
      width:min(86vw, 340px) !important;
      height:100vh !important;
      max-height:100vh !important;
      overflow-y:auto !important;
      z-index:10002 !important;
      background:#5a0336 !important;
      box-shadow:-14px 0 34px rgba(0, 0, 0, 0.28) !important;
      border-left:1px solid rgba(242, 201, 76, 0.28) !important;
      flex-direction:column !important;
      align-items:stretch !important;
      justify-content:flex-start !important;
      gap:4px !important;
      margin:0 !important;
      padding:16px 12px 16px !important;
      transform:translateX(110%) !important;
      transition:transform 0.28s ease !important;
    }

    .custom-navbar .mobile-menu-brand{
      display:flex;
      align-items:center;
      gap:10px;
      margin:0 0 10px;
      padding:6px 8px 12px;
      border-bottom:1px solid rgba(242, 201, 76, 0.24);
    }

    .custom-navbar .mobile-menu-brand-logo{
      width:150px;
      max-width:100%;
      height:auto;
      object-fit:contain;
      background:#5a0336;
    }

    .custom-navbar .mobile-menu-brand span{
      font-size:15px;
      font-weight:700;
      color:#fff;
      letter-spacing:0.2px;
    }

    .custom-navbar .mobile-menu-brand,
    .custom-navbar .navbar-nav .nav-item,
    .custom-navbar .navbar-nav .dropdown-menu{
      position:relative;
      z-index:2;
    }

    .custom-navbar.is-menu-open .navbar-nav{
      transform:translateX(0) !important;
    }

    .custom-navbar .mobile-nav-backdrop{
      display:block !important;
      position:fixed;
      inset:0;
      z-index:10001;
      background:rgba(0, 0, 0, 0.4);
      opacity:0;
      pointer-events:none;
      transition:opacity 0.2s ease;
    }

    .custom-navbar.is-menu-open .mobile-nav-backdrop{
      opacity:1;
      pointer-events:auto;
    }

    .custom-navbar .navbar-nav .nav-link{
      width:100% !important;
      display:flex !important;
      justify-content:space-between !important;
      color:#fff !important;
      background:linear-gradient(145deg, rgba(212, 203, 196, 0.14), rgba(90, 3, 54, 0.86)) !important;
      border:1px solid rgba(242, 201, 76, 0.35) !important;
      box-shadow:
        3px 4px 0 rgba(42, 0, 25, 0.28),
        0 8px 14px rgba(0, 0, 0, 0.14),
        inset 1px 1px 0 rgba(255, 255, 255, 0.1) !important;
      opacity:1 !important;
      visibility:visible !important;
    }

    .custom-navbar .navbar-nav .dropdown-item{
      color:#fff !important;
      background:linear-gradient(145deg, rgba(212, 203, 196, 0.12), rgba(90, 3, 54, 0.8)) !important;
      border:1px solid rgba(242, 201, 76, 0.25) !important;
      box-shadow:
        2px 3px 0 rgba(42, 0, 25, 0.25),
        0 7px 12px rgba(0, 0, 0, 0.12),
        inset 1px 1px 0 rgba(255, 255, 255, 0.08) !important;
      opacity:1 !important;
      visibility:visible !important;
    }

    .custom-navbar .navbar-nav .dropdown-menu{
      position:static !important;
      display:none !important;
      opacity:1 !important;
      visibility:visible !important;
      transform:none !important;
      pointer-events:auto !important;
      margin:0 !important;
      padding:4px 0 6px 12px !important;
      border:0 !important;
      box-shadow:none !important;
      background:transparent !important;
      min-width:0 !important;
    }

    .custom-navbar .navbar-nav > .nav-item.dropdown.open > .dropdown-menu{
      display:block !important;
    }

    .custom-navbar.is-menu-open .navbar-nav .nav-item{
      animation:navMobile3dIn .34s ease both;
    }

    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(2){animation-delay:.03s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(3){animation-delay:.06s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(4){animation-delay:.09s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(5){animation-delay:.12s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(6){animation-delay:.15s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(7){animation-delay:.18s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(8){animation-delay:.21s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(9){animation-delay:.24s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(10){animation-delay:.27s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(11){animation-delay:.3s;}
    .custom-navbar.is-menu-open .navbar-nav .nav-item:nth-child(12){animation-delay:.33s;}

    @keyframes navMobile3dIn{
      from{opacity:0;transform:translateX(18px) rotateY(-12deg);}
      to{opacity:1;transform:translateX(0) rotateY(0);}
    }

    .site-search-dialog{
      width:min(94vw, 560px);
      margin:4vh auto;
      padding:14px;
    }

    .sold-ticker-modal-dialog{
      width:min(94vw, 520px);
      max-height:88vh;
      margin:5vh auto;
      grid-template-columns:1fr;
    }

    .sold-ticker-modal-media,
    .sold-ticker-modal-media img{
      min-height:220px;
      max-height:320px;
    }

    .sold-ticker-modal-body{
      padding:22px 18px 20px;
    }

    .sold-ticker-modal-body h3{
      font-size:21px;
    }

    .sold-ticker-modal-nav{
      width:36px;
      height:36px;
    }

    .sold-ticker-modal-status,
    .sold-ticker-whatsapp{
      width:100%;
    }
  }

  @media(min-width:992px){
    .sold-ticker,
    .sold-ticker-modal{
      display:none !important;
    }
  }

  @media(max-width:575px){
    .sold-ticker-modal-dialog{
      width:100vw;
      max-height:100dvh;
      min-height:100dvh;
      margin:0;
      border-radius:0;
    }

    .sold-ticker-modal-close{
      top:10px;
      right:10px;
    }

    .sold-ticker-modal-media,
    .sold-ticker-modal-media img{
      min-height:42vh;
      max-height:46vh;
    }

    .sold-ticker-modal-body{
      padding:18px 16px 22px;
      justify-content:flex-start;
    }

    .sold-ticker-modal-body p{
      font-size:13px;
    }
  }

</style>

<script<?php echo rl_csp_nonce_attr(); ?>>
  (function () {
    const navbar = document.querySelector('.custom-navbar');
    if (!navbar) return;
    navbar.setAttribute('data-dropdowns-managed', 'true');

    const soldTicker = document.querySelector('.sold-ticker');

    const toggle = navbar.querySelector('.nav-toggle');
    const nav = navbar.querySelector('.navbar-nav');
    const backdrop = navbar.querySelector('.mobile-nav-backdrop');
    const dropdownToggles = navbar.querySelectorAll('.dropdown-toggle');
    const searchTriggers = document.querySelectorAll('#navSearchTrigger, #mobileNavSearchTrigger');
    const searchModal = document.getElementById('siteSearchModal');
    const searchClose = document.getElementById('siteSearchClose');
    const searchInput = document.getElementById('siteSearchInput');
    const searchResults = document.getElementById('siteSearchResults');
    const soldTickerModal = document.getElementById('soldTickerModal');
    const soldTickerModalClose = document.getElementById('soldTickerModalClose');
    const soldTickerModalImage = document.getElementById('soldTickerModalImage');
    const soldTickerModalTitle = document.getElementById('soldTickerModalTitle');
    const soldTickerModalStatus = document.getElementById('soldTickerModalStatus');
    const soldTickerModalText = document.getElementById('soldTickerModalText');
    const soldTickerModalPrev = document.getElementById('soldTickerModalPrev');
    const soldTickerModalNext = document.getElementById('soldTickerModalNext');
    const soldTickerModalDots = document.getElementById('soldTickerModalDots');
    const soldTickerWhatsapp = document.getElementById('soldTickerWhatsapp');
    let lastSoldTickerTrigger = null;
    let activeSoldTickerItem = null;
    let soldTickerSlides = [];
    let soldTickerSlideIndex = 0;
    let soldTickerAutoTimer = null;
    let soldTickerTouchStartX = 0;
    const soldTickerAutoDelay = 3800;
    let tickerManualTimer = null;
    let tickerManualX = 0;
    let tickerDragStartX = 0;
    let tickerDragStartOffset = 0;
    let tickerDragging = false;
    let tickerMoved = false;
    let tickerPointerTrigger = null;
    let tickerPointerOpened = false;
    const tickerAutoResumeDelay = 1800;

    const searchItems = [
      { title: 'Home', url: 'index.php', text: 'Main page, hero banner and quick links' },
      { title: 'Services', url: 'services.php', text: 'All professional gold-related services' },
      { title: 'Sell Gold', url: 'sell-gold.php', text: 'Sell old, broken, jewellery, coins or bars with Ran Lanka' },
      { title: 'Buy Gold', url: 'buy-gold.php', text: 'Buy gold with current selling-rate guidance and branch support' },
      { title: 'Cash for Gold', url: 'cash-for-gold.php', text: 'Sell gold for cash with professional testing and valuation' },
      { title: 'Cash for Diamonds', url: 'diamond.php', text: 'Diamond and diamond jewellery assessment service' },
      { title: 'Cash for Silver', url: 'silver.php', text: 'Silver jewellery, coins, bars and scrap assessment' },
      { title: 'Luxury Watches', url: 'brand-watches.php', text: 'Premium and branded watch assessment service' },
      { title: 'Gold Buying', url: 'gold-buying.php', text: 'Sell your gold with transparent valuation' },
{ title: 'Gold Price Today', url: 'gold-price-today', text: 'Latest buying and selling rates' },
      { title: 'Branches', url: 'branches.php', text: 'Find the nearest branch in Sri Lanka' },
      { title: 'Team', url: 'team.php', text: 'Meet Ran Lanka team members' },
      { title: 'Reviews', url: 'reviews.php', text: 'Read customer feedback and ratings' },
      { title: 'Contact', url: 'contact.php', text: 'Call, email, WhatsApp, and location details' },
      { title: 'Track Request', url: 'track.php', text: 'Track your submitted request status' },
      { title: 'About', url: 'about.php', text: 'Company profile and trusted background' }
    ];

    const isMobile = function () {
      return window.innerWidth <= 991;
    };

    const getTickerTrack = function () {
      return soldTicker ? soldTicker.querySelector('.sold-ticker-track') : null;
    };

    const getTickerWrap = function () {
      return soldTicker ? soldTicker.querySelector('.sold-ticker-track-wrap') : null;
    };

    const normalizeTickerOffset = function (value) {
      const track = getTickerTrack();
      if (!track) return 0;
      const halfWidth = track.scrollWidth / 2;
      if (!halfWidth) return value;

      let next = value;
      while (next <= -halfWidth) next += halfWidth;
      while (next > 0) next -= halfWidth;
      return next;
    };

    const setTickerManualOffset = function (value) {
      const track = getTickerTrack();
      if (!track) return;
      tickerManualX = normalizeTickerOffset(value);
      track.classList.add('is-manual');
      track.style.transform = 'translateX(' + tickerManualX + 'px)';
    };

    const resumeTickerAuto = function (delay) {
      const track = getTickerTrack();
      if (!track) return;
      if (tickerManualTimer) window.clearTimeout(tickerManualTimer);

      tickerManualTimer = window.setTimeout(function () {
        track.classList.remove('is-manual');
        track.style.transform = '';
        tickerManualX = 0;
      }, delay || 4200);
    };

    const cleanWhatsappNumber = function () {
      if (!soldTickerModal) return '94712714714';
      const raw = String(soldTickerModal.getAttribute('data-wa') || '94712714714');
      return raw.replace(/[^0-9]/g, '') || '94712714714';
    };

    const getAbsoluteUrl = function (path) {
      if (!path) return '';
      try {
        return new URL(path, window.location.href).href;
      } catch (error) {
        return path;
      }
    };

    const getTickerStatusType = function (statusText) {
      const normalized = String(statusText || '').toLowerCase();
      if (/\bsold\s*out\b/.test(normalized) || /\bout\s*of\s*stock\b/.test(normalized)) {
        return 'sold';
      }
      if (/\bavailable\b|\bin\s*stock\b|\bleft\b/.test(normalized)) {
        return 'available';
      }
      if (/\bsold\b/.test(normalized)) {
        return 'sold';
      }
      return 'available';
    };

    const buildTickerWhatsappMessage = function (itemName, statusText, imageUrl, statusType) {
      let message = 'Hi Ran Lanka, I want to ask about this live update item.';
      if (itemName) message += '\nItem: ' + itemName;
      if (statusText) message += '\nStatus: ' + statusText;
      message += statusType === 'sold'
        ? '\nPlease let me know if this item or a similar item is available.'
        : '\nPlease share availability, price, and purchase details.';
      if (imageUrl) message += '\nImage: ' + imageUrl;
      return message;
    };

    const readTickerItem = function (trigger) {
      const itemName = (trigger.getAttribute('data-item-name') || '').trim();
      const statusText = (trigger.getAttribute('data-status-text') || '').trim();
      const imagePath = (trigger.getAttribute('data-image-path') || '').trim();
      const imageUrl = getAbsoluteUrl(imagePath);
      const statusType = getTickerStatusType(statusText);
      const message = buildTickerWhatsappMessage(itemName, statusText, imageUrl, statusType);
      return { trigger, itemName, statusText, imagePath, imageUrl, statusType, message };
    };

    const collectTickerSlides = function () {
      if (!soldTicker) return [];
      return Array.from(soldTicker.querySelectorAll('.sold-ticker-open:not([tabindex="-1"])')).map(readTickerItem);
    };

    const renderTickerDots = function () {
      if (!soldTickerModalDots) return;
      if (soldTickerSlides.length <= 1) {
        soldTickerModalDots.innerHTML = '';
        return;
      }

      soldTickerModalDots.innerHTML = soldTickerSlides.map(function (_item, index) {
        return '<button type="button" class="sold-ticker-modal-dot' + (index === soldTickerSlideIndex ? ' is-active' : '') + '" data-sold-slide="' + index + '" aria-label="Show live update ' + (index + 1) + '"></button>';
      }).join('');
    };

    const stopSoldTickerAuto = function () {
      if (soldTickerAutoTimer) {
        window.clearInterval(soldTickerAutoTimer);
        soldTickerAutoTimer = null;
      }
    };

    const startSoldTickerAuto = function () {
      stopSoldTickerAuto();
      if (!soldTickerModal || !soldTickerModal.classList.contains('is-open') || soldTickerSlides.length < 2) return;
      soldTickerAutoTimer = window.setInterval(function () {
        showSoldTickerSlide(soldTickerSlideIndex + 1, false);
      }, soldTickerAutoDelay);
    };

    const tryShareTickerImage = async function (item) {
      if (!item || !navigator.share || !navigator.canShare || !item.imagePath) {
        return false;
      }

      try {
        const response = await fetch(item.imageUrl || item.imagePath, { credentials: 'same-origin' });
        if (!response.ok) {
          return false;
        }

        const blob = await response.blob();
        const match = /\.([a-zA-Z0-9]+)(?:$|\?)/.exec(item.imagePath);
        const ext = match ? match[1].toLowerCase() : 'jpg';
        const mimeType = blob.type || (ext === 'png' ? 'image/png' : ext === 'webp' ? 'image/webp' : 'image/jpeg');
        const file = new File([blob], 'ranlanka-live-update.' + ext, { type: mimeType });
        const payload = {
          title: item.itemName || 'Ran Lanka Live Update',
          text: item.message,
          files: [file]
        };

        if (!navigator.canShare(payload)) {
          return false;
        }

        await navigator.share(payload);
        return true;
      } catch (error) {
        return !!(error && error.name === 'AbortError');
      }
    };

    const openTickerWhatsappFallback = function (item) {
      if (!item) return;
      const url = 'https://wa.me/' + encodeURIComponent(cleanWhatsappNumber()) + '?text=' + encodeURIComponent(item.message || '');
      window.open(url, '_blank', 'noopener');
    };

    const closeSoldTickerModal = function () {
      if (!soldTickerModal) return;
      stopSoldTickerAuto();
      soldTickerModal.classList.remove('is-open');
      soldTickerModal.setAttribute('aria-hidden', 'true');
      soldTickerModal.setAttribute('inert', '');
      document.body.classList.remove('lightbox-open');
      if (soldTickerModalImage) {
        soldTickerModalImage.removeAttribute('src');
        soldTickerModalImage.alt = '';
      }
      if (lastSoldTickerTrigger && typeof lastSoldTickerTrigger.focus === 'function') {
        lastSoldTickerTrigger.focus();
      }
    };

    const showSoldTickerSlide = function (index, resetAuto) {
      if (!soldTickerSlides.length) return;
      soldTickerSlideIndex = (index + soldTickerSlides.length) % soldTickerSlides.length;
      const item = soldTickerSlides[soldTickerSlideIndex];
      const itemName = item.itemName;
      const statusText = item.statusText;
      const imagePath = item.imagePath;
      const statusType = item.statusType;
      const hasMultipleSlides = soldTickerSlides.length > 1;

      activeSoldTickerItem = item;
      if (soldTickerModalPrev) soldTickerModalPrev.classList.toggle('is-hidden', !hasMultipleSlides);
      if (soldTickerModalNext) soldTickerModalNext.classList.toggle('is-hidden', !hasMultipleSlides);

      if (soldTickerModalImage) {
        soldTickerModalImage.src = imagePath;
        soldTickerModalImage.alt = itemName ? itemName + ' image' : 'Live update item image';
      }
      if (soldTickerModalTitle) {
        soldTickerModalTitle.textContent = itemName || 'Live update item';
      }
      if (soldTickerModalStatus) {
        soldTickerModalStatus.textContent = statusText || (statusType === 'sold' ? 'Sold' : 'Available');
        soldTickerModalStatus.classList.toggle('is-available', statusType === 'available');
        soldTickerModalStatus.classList.toggle('is-sold', statusType === 'sold');
      }
      if (soldTickerModalText) {
        soldTickerModalText.textContent = statusType === 'sold'
          ? 'This item is marked as sold or sold out. Contact Ran Lanka on WhatsApp with the image so the team can suggest similar available options.'
          : 'This item appears to be available. Contact Ran Lanka on WhatsApp with the image to confirm price, branch pickup, and current stock.';
      }
      if (soldTickerWhatsapp) {
        soldTickerWhatsapp.href = 'https://wa.me/' + encodeURIComponent(cleanWhatsappNumber()) + '?text=' + encodeURIComponent(item.message || '');
        soldTickerWhatsapp.querySelector('span').textContent = statusType === 'sold'
          ? 'Ask for Similar on WhatsApp'
          : 'Contact on WhatsApp';
      }

      renderTickerDots();

      if (resetAuto) {
        startSoldTickerAuto();
      }
    };

    const openSoldTickerModal = function (trigger) {
      if (!soldTickerModal || !trigger) return;

      soldTickerSlides = collectTickerSlides();
      const foundIndex = soldTickerSlides.findIndex(function (item) {
        return item.trigger === trigger
          || (item.itemName === (trigger.getAttribute('data-item-name') || '').trim()
            && item.statusText === (trigger.getAttribute('data-status-text') || '').trim()
            && item.imagePath === (trigger.getAttribute('data-image-path') || '').trim());
      });

      lastSoldTickerTrigger = trigger;
      showSoldTickerSlide(foundIndex >= 0 ? foundIndex : 0, false);

      soldTickerModal.classList.add('is-open');
      soldTickerModal.setAttribute('aria-hidden', 'false');
      soldTickerModal.removeAttribute('inert');
      document.body.classList.add('lightbox-open');
      if (soldTickerModalClose) {
        window.setTimeout(function () { soldTickerModalClose.focus(); }, 60);
      }
      startSoldTickerAuto();
    };

    const closeMenu = function () {
      navbar.classList.remove('is-menu-open');
      if (toggle) toggle.setAttribute('aria-expanded', 'false');
      if (soldTicker) soldTicker.classList.remove('is-nav-open');
      navbar.querySelectorAll('.nav-item.dropdown.open').forEach(function (item) {
        item.classList.remove('open');
      });
    };

    const openSearch = function () {
      if (!searchModal) return;
      searchModal.classList.add('is-open');
      searchModal.setAttribute('aria-hidden', 'false');
      searchModal.removeAttribute('inert');
      document.body.classList.add('lightbox-open');
      renderSearchResults('');
      if (searchInput) {
        searchInput.value = '';
        window.setTimeout(function () { searchInput.focus(); }, 60);
      }
      if (isMobile()) closeMenu();
    };

    const closeSearch = function () {
      if (!searchModal) return;
      searchModal.classList.remove('is-open');
      searchModal.setAttribute('aria-hidden', 'true');
      searchModal.setAttribute('inert', '');
      document.body.classList.remove('lightbox-open');
    };

    const renderSearchResults = function (query) {
      if (!searchResults) return;
      const q = query.trim().toLowerCase();
      const filtered = q === ''
        ? searchItems
        : searchItems.filter(function (item) {
            return (item.title + ' ' + item.text).toLowerCase().indexOf(q) !== -1;
          });

      if (filtered.length === 0) {
        searchResults.innerHTML = '<div class="site-search-empty">No results found. Try another keyword.</div>';
        return;
      }

      searchResults.innerHTML = filtered.map(function (item) {
        return '<a class="site-search-link" href="' + item.url + '"><strong>' + item.title + '</strong><span>' + item.text + '</span></a>';
      }).join('');
    };

    const closeDropdowns = function () {
      navbar.querySelectorAll('.nav-item.dropdown.open').forEach(function (item) {
        item.classList.remove('open');
      });
    };

    if (toggle && nav) {
      toggle.addEventListener('click', function () {
        const opening = !navbar.classList.contains('is-menu-open');
        navbar.classList.toggle('is-menu-open', opening);
        toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (soldTicker) soldTicker.classList.toggle('is-nav-open', opening);
        if (!opening) closeDropdowns();
      });
    }

    if (backdrop) {
      backdrop.addEventListener('click', function () {
        closeMenu();
        closeDropdowns();
      });
    }

    if (searchTriggers.length) {
      searchTriggers.forEach(function (btn) {
        btn.addEventListener('click', openSearch);
      });
    }

    if (searchClose) {
      searchClose.addEventListener('click', closeSearch);
    }

    if (searchModal) {
      searchModal.addEventListener('click', function (event) {
        if (event.target && event.target.getAttribute('data-search-close') === 'true') {
          closeSearch();
        }
      });
    }

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        renderSearchResults(searchInput.value || '');
      });
    }

    if (soldTicker) {
      soldTicker.addEventListener('click', function (event) {
        if (tickerPointerOpened) {
          event.preventDefault();
          event.stopPropagation();
          tickerPointerOpened = false;
          return;
        }

        if (tickerMoved) {
          event.preventDefault();
          event.stopPropagation();
          tickerMoved = false;
          resumeTickerAuto(tickerAutoResumeDelay);
          return;
        }

        const trigger = event.target.closest('.sold-ticker-open');
        if (!trigger) return;
        openSoldTickerModal(trigger);
        resumeTickerAuto(tickerAutoResumeDelay);
      });

      const tickerWrap = getTickerWrap();
      if (tickerWrap && window.PointerEvent) {
        tickerWrap.addEventListener('pointerdown', function (event) {
          if (event.button !== undefined && event.button !== 0) return;
          tickerDragging = true;
          tickerMoved = false;
          tickerPointerOpened = false;
          tickerPointerTrigger = event.target.closest('.sold-ticker-open');
          tickerDragStartX = event.clientX;
          tickerDragStartOffset = tickerManualX;
          tickerWrap.classList.add('is-dragging');
          setTickerManualOffset(tickerManualX);
          if (tickerManualTimer) window.clearTimeout(tickerManualTimer);
          tickerWrap.setPointerCapture(event.pointerId);
        });

        tickerWrap.addEventListener('pointermove', function (event) {
          if (!tickerDragging) return;
          const delta = event.clientX - tickerDragStartX;
          if (Math.abs(delta) > 5) tickerMoved = true;
          setTickerManualOffset(tickerDragStartOffset + delta);
        });

        const finishTickerDrag = function (event) {
          if (!tickerDragging) return;
          tickerDragging = false;
          tickerWrap.classList.remove('is-dragging');
          try {
            tickerWrap.releasePointerCapture(event.pointerId);
          } catch (error) {}

          if (!tickerMoved && tickerPointerTrigger) {
            openSoldTickerModal(tickerPointerTrigger);
            tickerPointerOpened = true;
          }

          tickerPointerTrigger = null;
          resumeTickerAuto(tickerAutoResumeDelay);
          window.setTimeout(function () { tickerMoved = false; }, 120);
        };

        tickerWrap.addEventListener('pointerup', finishTickerDrag);
        tickerWrap.addEventListener('pointercancel', finishTickerDrag);
        tickerWrap.addEventListener('lostpointercapture', function () {
          if (!tickerDragging) return;
          tickerDragging = false;
          tickerWrap.classList.remove('is-dragging');
          tickerPointerTrigger = null;
          resumeTickerAuto(tickerAutoResumeDelay);
          window.setTimeout(function () { tickerMoved = false; }, 120);
        });
      }
    }

    if (soldTickerModalClose) {
      soldTickerModalClose.addEventListener('click', closeSoldTickerModal);
    }

    if (soldTickerModal) {
      soldTickerModal.addEventListener('click', function (event) {
        if (event.target && event.target.getAttribute('data-sold-ticker-close') === 'true') {
          closeSoldTickerModal();
        }
      });

      soldTickerModal.addEventListener('mouseenter', stopSoldTickerAuto);
      soldTickerModal.addEventListener('mouseleave', startSoldTickerAuto);
      soldTickerModal.addEventListener('touchstart', function (event) {
        soldTickerTouchStartX = event.touches && event.touches.length ? event.touches[0].clientX : 0;
        stopSoldTickerAuto();
      }, { passive: true });
      soldTickerModal.addEventListener('touchend', function (event) {
        const endX = event.changedTouches && event.changedTouches.length ? event.changedTouches[0].clientX : soldTickerTouchStartX;
        const diff = soldTickerTouchStartX - endX;
        if (Math.abs(diff) > 42) {
          showSoldTickerSlide(soldTickerSlideIndex + (diff > 0 ? 1 : -1), true);
          return;
        }
        startSoldTickerAuto();
      }, { passive: true });
    }

    if (soldTickerWhatsapp) {
      soldTickerWhatsapp.addEventListener('click', async function (event) {
        if (!activeSoldTickerItem) return;
        event.preventDefault();
        const shared = await tryShareTickerImage(activeSoldTickerItem);
        if (!shared) {
          openTickerWhatsappFallback(activeSoldTickerItem);
        }
      });
    }

    if (soldTickerModalPrev) {
      soldTickerModalPrev.addEventListener('click', function () {
        showSoldTickerSlide(soldTickerSlideIndex - 1, true);
      });
    }

    if (soldTickerModalNext) {
      soldTickerModalNext.addEventListener('click', function () {
        showSoldTickerSlide(soldTickerSlideIndex + 1, true);
      });
    }

    if (soldTickerModalDots) {
      soldTickerModalDots.addEventListener('click', function (event) {
        const dot = event.target.closest('.sold-ticker-modal-dot');
        if (!dot) return;
        const index = parseInt(dot.getAttribute('data-sold-slide'), 10);
        if (Number.isFinite(index)) {
          showSoldTickerSlide(index, true);
        }
      });
    }

    dropdownToggles.forEach(function (link) {
      link.addEventListener('click', function (event) {
        if (!isMobile()) return;
        event.preventDefault();
        const parent = link.closest('.nav-item.dropdown');
        if (!parent) return;

        const isOpen = parent.classList.contains('open');
        closeDropdowns();
        parent.classList.toggle('open', !isOpen);
      });
    });

    nav.querySelectorAll('.nav-link:not(.dropdown-toggle), .dropdown-item').forEach(function (link) {
      link.addEventListener('click', function () {
        if (isMobile()) closeMenu();
      });
    });

    document.addEventListener('click', function (event) {
      if (!navbar.contains(event.target)) {
        if (isMobile()) {
          closeMenu();
        }
        closeDropdowns();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeSoldTickerModal();
        closeSearch();
        closeMenu();
        closeDropdowns();
      }
      if (soldTickerModal && soldTickerModal.classList.contains('is-open')) {
        if (event.key === 'ArrowLeft') {
          showSoldTickerSlide(soldTickerSlideIndex - 1, true);
        }
        if (event.key === 'ArrowRight') {
          showSoldTickerSlide(soldTickerSlideIndex + 1, true);
        }
      }
    });

    window.addEventListener('resize', function () {
      if (!isMobile()) closeMenu();
    });

    // On mobile, place sold ticker after the mobile circle links section (if present).
    const syncSoldTickerOffset = function () {
      if (!soldTicker) return;
      soldTicker.style.setProperty('--ticker-top', navbar.offsetHeight + 'px');
    };

    const placeSoldTicker = function () {
      if (!soldTicker) return;

      const mobileCircleSection = document.querySelector('.subpages-mobile-only');
      const mobileSectionVisible = !!(mobileCircleSection && window.getComputedStyle(mobileCircleSection).display !== 'none');

      if (mobileSectionVisible) {
        if (soldTicker.previousElementSibling !== mobileCircleSection) {
          mobileCircleSection.insertAdjacentElement('afterend', soldTicker);
        }
        return;
      }

      if (navbar.nextElementSibling !== soldTicker) {
        navbar.insertAdjacentElement('afterend', soldTicker);
      }
    };

    window.addEventListener('DOMContentLoaded', placeSoldTicker);
    window.addEventListener('load', placeSoldTicker);
    window.addEventListener('resize', placeSoldTicker);
    window.addEventListener('DOMContentLoaded', syncSoldTickerOffset);
    window.addEventListener('load', syncSoldTickerOffset);
    window.addEventListener('resize', syncSoldTickerOffset);
    window.requestAnimationFrame(placeSoldTicker);
    window.requestAnimationFrame(syncSoldTickerOffset);
    setTimeout(placeSoldTicker, 250);
    setTimeout(syncSoldTickerOffset, 250);

  })();
</script>

<style<?php echo rl_csp_nonce_attr(); ?>>
/* Final navbar active gold override - 2026-09-15 */
.custom-navbar .navbar-nav .nav-link.active,
.custom-navbar .navbar-nav .nav-link.active:focus,
.custom-navbar .navbar-nav .nav-link.active:hover,
.custom-navbar .navbar-nav .nav-item.show > .nav-link,
.custom-navbar .navbar-nav .nav-link.show,
.custom-navbar .navbar-nav .nav-link[aria-current="page"] {
  background: #D4AF37 !important;
  background-color: #D4AF37 !important;
  background-image: none !important;
  border: 1px solid #E3C662 !important;
  color: #000000 !important;
  box-shadow: 0 8px 22px rgba(212,175,55,.28) !important;
}
.custom-navbar .navbar-nav .nav-link.active *,
.custom-navbar .navbar-nav .nav-link.active:focus *,
.custom-navbar .navbar-nav .nav-link.active:hover *,
.custom-navbar .navbar-nav .nav-item.show > .nav-link *,
.custom-navbar .navbar-nav .nav-link.show *,
.custom-navbar .navbar-nav .nav-link[aria-current="page"] * {
  color: #000000 !important;
}
.custom-navbar .navbar-nav .nav-link:hover,
.custom-navbar .navbar-nav .nav-link:focus {
  background: #D4AF37 !important;
  background-color: #D4AF37 !important;
  background-image: none !important;
  color: #000000 !important;
  border-color: #E3C662 !important;
}
.custom-navbar .navbar-nav .nav-link:hover *,
.custom-navbar .navbar-nav .nav-link:focus * {
  color: #000000 !important;
}
</style>




<style id="rl-services-dropdown-desktop-final">
@media (min-width: 992px) {
  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    grid-auto-flow: row !important;
    width: 520px !important;
    min-width: 520px !important;
    max-height: none !important;
    overflow: visible !important;
    gap: 8px 10px !important;
    padding: 12px !important;
    left: 50% !important;
    transform: translate(-50%, -8px) !important;
    border: 2px solid #D4AF37 !important;
    border-radius: 16px !important;
    background: #5A0336 !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4):hover > ul.dropdown-menu,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4).open > ul.dropdown-menu,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type:hover > ul.dropdown-menu,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type.open > ul.dropdown-menu {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transform: translate(-50%, 0) !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li {
    display: block !important;
    margin: 0 !important;
    min-width: 0 !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:has(.dropdown-divider),
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:has(.dropdown-divider) {
    display: none !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu .dropdown-item,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu .dropdown-item {
    height: 36px !important;
    min-height: 36px !important;
    padding: 7px 10px !important;
    display: flex !important;
    align-items: center !important;
    font-size: 12px !important;
    line-height: 1.1 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
  }
}
</style>

<style id="rl-services-dropdown-all-center-final">
@media (min-width: 992px) {
  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:first-child,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child {
    grid-column: 1 / -1 !important;
    display: flex !important;
    justify-content: center !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:first-child > .dropdown-item,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > .dropdown-item {
    width: min(240px, 100%) !important;
    justify-content: center !important;
    text-align: center !important;
    background: #D4AF37 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    border-color: #D4AF37 !important;
    font-weight: 900 !important;
  }
}
</style>

<style id="rl-services-dropdown-white-text-final">
@media (min-width: 992px) {
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu .dropdown-item,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu .dropdown-item:visited,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu .dropdown-item * {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu .dropdown-item:hover,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu .dropdown-item:focus {
    background: rgba(255, 255, 255, 0.12) !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
  }

  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > .dropdown-item,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > .dropdown-item:visited,
  .custom-navbar .navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > .dropdown-item * {
    background: #D4AF37 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
}
</style>

<style id="rl-services-dropdown-white-text-absolute-final">
@media (min-width: 992px) {
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item:visited,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item:hover,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item:focus,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item:visited,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item:hover,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item:focus {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    text-shadow: none !important;
  }

  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item *,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:not(:first-child) > a.dropdown-item * {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    text-shadow: none !important;
  }

  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > a.dropdown-item,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > a.dropdown-item:visited,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > a.dropdown-item:hover,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:first-of-type > ul.dropdown-menu > li:first-child > a.dropdown-item:focus,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:first-child > a.dropdown-item,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:first-child > a.dropdown-item:visited,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:first-child > a.dropdown-item:hover,
  html body .custom-navbar ul.navbar-nav > li.nav-item.dropdown:nth-of-type(4) > ul.dropdown-menu > li:first-child > a.dropdown-item:focus {
    background: #D4AF37 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
}
</style>





