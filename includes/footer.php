
<?php
require_once __DIR__ . '/app.php';
$footerSettings = rl_site_settings();
$footerLocationLinks = [];
$footerMainLocationLinks = [];
$footerMainBranchSlugs = [
  'bambalapitiya-branch',
  'colpetty-branch',
  'wellawatte-branch',
  'dehiwala-branch',
  'mount-lavinia-branch',
  'kohuwala-branch',
  'nawala-branch',
  'rajagiriya-branch',
  'bauddhaloka-mawatha-branch',
  'kalubowila-branch',
  'bandaragama-branch',
  'initium-road-branch',
  'dehiwala-hospital-road-branch',
  'alwis-place-branch',
  'colombo-06-branch',
  'pepiliyana-branch',
  'majestic-city-branch',
];
$footerBranchCityLabels = [
  'bambalapitiya-branch' => 'Ran Lanka Gold Buyer Head Office',
  'colpetty-branch' => 'Ran Lanka Gold Buyer - Gold Buyers Near Colombo',
  'wellawatte-branch' => 'Ran Lanka Gold Buyer Colombo 06',
  'dehiwala-branch' => 'Ran Lanka Gold Buyer (Old Gold Buyers Dehiwala Branch)',
  'mount-lavinia-branch' => 'Ran Lanka - Gold Buyer Mount Lavinia',
  'kohuwala-branch' => 'Ran Lanka Gold Buyer kohuwala - Gold Buyers Colombo',
  'nawala-branch' => 'Ran Lanka Gold Buyer - Nawala Branch',
  'rajagiriya-branch' => 'Ran Lanka Gold Buyer - Gold Buyer in Rajagiriya, Colombo Sri Lanka',
  'bauddhaloka-mawatha-branch' => 'Bauddhaloka Mawatha',
  'kalubowila-branch' => 'Kalubowila',
  'bandaragama-branch' => 'Bandaragama',
  'initium-road-branch' => 'Initium Road',
  'dehiwala-hospital-road-branch' => 'Dehiwala (Hospital Rd)',
  'alwis-place-branch' => 'Alwis Place',
  'colombo-06-branch' => 'Ran Lanka Gold Buyer Colombo 06',
  'pepiliyana-branch' => 'Pepiliyana',
  'majestic-city-branch' => 'Majestic City',
];
$footerServiceAreaMapPoints = function_exists('rl_service_area_map_points') ? rl_service_area_map_points() : [];
$footerHeadOfficePhone = (string) ($footerSettings['phone_primary'] ?? '0114 544 644');
$footerHeadOfficeWhatsApp = preg_replace('/\D+/', '', (string) ($footerSettings['whatsapp_number'] ?? $footerHeadOfficePhone));
if ($footerHeadOfficeWhatsApp === '') {
  $footerHeadOfficeWhatsApp = preg_replace('/\D+/', '', $footerHeadOfficePhone);
}
if (function_exists('rl_branch_directory')) {
  foreach (rl_branch_directory() as $footerBranchSlug => $footerBranch) {
    if (empty($footerBranch['active'])) {
      continue;
    }
    $footerBranchLabel = (string) ($footerBranchCityLabels[$footerBranchSlug] ?? ($footerBranch['area'] ?? ''));
    $footerBranchLabel = $footerBranchLabel !== '' ? $footerBranchLabel : $footerBranchSlug;
    if (in_array($footerBranchSlug, $footerMainBranchSlugs, true)) {
      $footerMainLocationLinks[$footerBranchSlug] = $footerBranchLabel;
    } else {
      $footerLocationLinks[$footerBranchSlug] = $footerBranchLabel;
    }
  }
}
$footerOrderedMainLocationLinks = [];
foreach ($footerMainBranchSlugs as $footerMainBranchSlug) {
  if (isset($footerMainLocationLinks[$footerMainBranchSlug])) {
    $footerOrderedMainLocationLinks[$footerMainBranchSlug] = $footerMainLocationLinks[$footerMainBranchSlug];
  }
}
$footerMainLocationLinks = $footerOrderedMainLocationLinks;
$footerLocationLinks = array_merge($footerMainLocationLinks, $footerLocationLinks);
// Ensure $currentScript is set for active page highlighting
if (!isset($currentScript)) {
  $currentScript = strtolower((string) pathinfo((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'), PATHINFO_FILENAME));
}
?>

<?php if (empty($GLOBALS['rl_hide_door_to_door_strip'])) { include __DIR__ . '/door-to-door-strip.php'; } ?>

<div class="mobile-contact-bar" aria-label="Quick contact actions">
  <a href="#branchCallModal" class="js-branch-call-open" data-track="mobile_call"><i class="bi bi-telephone-fill" aria-hidden="true"></i><span>Call Ran Lanka</span></a>
  <a class="mobile-contact-whatsapp" href="<?php echo rl_h(rl_whatsapp_link($footerSettings['whatsapp_number'])); ?>" target="_blank" rel="noopener" data-track="mobile_whatsapp"><i class="bi bi-whatsapp" aria-hidden="true"></i><span>WhatsApp</span></a>
  <a class="mobile-contact-visit" href="https://maps.app.goo.gl/mtcBbyRzuv5vE2gKA" target="_blank" rel="noopener" data-track="mobile_visit"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>Visit Us</span></a>
</div>

<div class="branch-call-modal" id="branchCallModal" aria-hidden="true">
  <div class="branch-call-modal-backdrop" data-branch-call-close></div>
  <div class="branch-call-dialog" role="dialog" aria-modal="true" aria-labelledby="branchCallTitle">
    <div class="branch-call-header">
      <h2 id="branchCallTitle"><i class="bi bi-telephone" aria-hidden="true"></i> Select a Branch to Call</h2>
      <button type="button" class="branch-call-close" data-branch-call-close aria-label="Close branch call list"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
        <div class="branch-call-list">
      <div class="branch-call-row"><div><strong>Head Office - Bambalapitiya</strong><span>011 454 4644</span></div><a href="tel:0114544644" aria-label="Call Head Office Bambalapitiya"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Rajagiriya</strong><span>071 888 4422</span></div><a href="tel:0718884422" aria-label="Call Rajagiriya branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Wellawatte</strong><span>077 554 4714</span></div><a href="tel:0775544714" aria-label="Call Wellawatte branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Dehiwala</strong><span>070 555 5814</span></div><a href="tel:0705555814" aria-label="Call Dehiwala branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Mount Lavinia</strong><span>071 753 7333</span></div><a href="tel:0717537333" aria-label="Call Mount Lavinia branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Initium Road</strong><span>071 054 4644</span></div><a href="tel:0710544644" aria-label="Call Initium Road branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Dehiwala (Hospital Rd)</strong><span>071 011 7711</span></div><a href="tel:0710117711" aria-label="Call Dehiwala Hospital Road branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Alwis Place</strong><span>077 449 5814</span></div><a href="tel:0774495814" aria-label="Call Alwis Place branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Colombo 06</strong><span>074 044 7474</span></div><a href="tel:0740447474" aria-label="Call Colombo 06 branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Kohuwala</strong><span>077 724 6739</span></div><a href="tel:0777246739" aria-label="Call Kohuwala branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Pepiliyana</strong><span>077 449 5814</span></div><a href="tel:0774495814" aria-label="Call Pepiliyana branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Nawala</strong><span>071 371 5715</span></div><a href="tel:0713715715" aria-label="Call Nawala branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Colpetty</strong><span>071 717 4714</span></div><a href="tel:0717174714" aria-label="Call Colpetty branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Sea Street</strong><span>011 454 4644</span></div><a href="tel:0114544644" aria-label="Call Sea Street branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Kalubowila</strong><span>071 011 7711</span></div><a href="tel:0710117711" aria-label="Call Kalubowila branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Bauddhaloka Mawatha</strong><span>071 171 4714</span></div><a href="tel:0711714714" aria-label="Call Bauddhaloka Mawatha branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Bandaragama</strong><span>077 554 4714</span></div><a href="tel:0775544714" aria-label="Call Bandaragama branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
      <div class="branch-call-row"><div><strong>Majestic City</strong><span>077 757 4714</span></div><a href="tel:0777574714" aria-label="Call Majestic City branch"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a></div>
    </div>
  </div>
</div>

<footer class="footer-section">
  <div class="container">
    <div class="footer-grid footer-redesign">
      <!-- Brand & Social -->
      <div class="footer-col footer-col-brand footer-col-brand-stretch">
        <a href="index" class="footer-logo" aria-label="Ran Lanka home">
          <img src="assets/images/logo/ranlanka-maroon-wide-logo-360.webp" alt="Ran Lanka Gold" class="footer-logo-img" width="360" height="198" loading="lazy" decoding="async" style="max-width:260px; height:auto;">
        </a>
        <p class="footer-text"><?php echo rl_h($footerSettings['footer_text']); ?></p>
        <p class="footer-official-domain"><strong>RanLankaGold.lk is the official gold buyer website of Ran Lanka Gem &amp; Jewellery.</strong></p>
        <div class="footer-social">
          <div class="footer-contact-inline" style="font-size:15px;">
            <div><i class="bi bi-geo-alt"></i> <?php echo rl_h($footerSettings['address']); ?></div>
            <div><i class="bi bi-telephone"></i> <?php echo rl_h($footerSettings['phone_primary']); ?></div>
            <div><i class="bi bi-envelope"></i> <?php echo rl_h($footerSettings['email']); ?></div>
            <div class="footer-google-links" style="display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;width:100%!important;min-width:240px!important;max-width:100%!important;gap:7px!important;margin-top:8px!important;"><a href="https://www.google.com/maps/search/?api=1&amp;query=Ran+Lanka+Gold+Buyer+Head+Office+Bambalapitiya" target="_blank" rel="noopener" style="display:block!important;width:max-content!important;max-width:100%!important;min-width:max-content!important;white-space:nowrap!important;word-break:normal!important;overflow-wrap:normal!important;text-align:center!important;">Find us on Google Maps</a><span aria-hidden="true" style="display:none!important;">&middot;</span><a href="https://share.google/i1FilgevRKeNU6KDo" target="_blank" rel="noopener" style="display:block!important;width:max-content!important;max-width:100%!important;min-width:max-content!important;white-space:nowrap!important;word-break:normal!important;overflow-wrap:normal!important;text-align:center!important;">Review us on Google</a></div>
          </div>
          <div class="footer-branches-map footer-brand-map">
            <div class="footer-map-heading">
              <h3 class="footer-title"><i class="bi bi-pin-map"></i> We Are Located At</h3>
              <a href="branches#service-areas">View all branches</a>
            </div>
            <div id="footer-branches-mapbox" role="region" aria-label="Ran Lanka Gold Buyer branches and service areas"></div>
            <p class="footer-map-note">Click any location to view the near Ran Lanka branch.</p>
          </div>
          
        </div>
      </div>

      <!-- Quick Links -->
      <div class="footer-col footer-col-quick">
        <h3 class="footer-title"><i class="bi bi-link-45deg"></i> Quick Links</h3>
        <ul class="footer-links">
          <li><a href="index" class="<?php if($currentScript==="index"){echo 'active';} ?>">Home</a></li>
          <li><a href="about" class="<?php if($currentScript==="about"){echo 'active';} ?>">About</a></li>
          <li><a href="services" class="<?php if($currentScript==="services"){echo 'active';} ?>">Services</a></li>
          <li><a href="gold-price-today" class="<?php if($currentScript==="gold-price-today"){echo 'active';} ?>">Gold Price Today</a></li>
          <li><a href="branches" class="<?php if($currentScript==="branches"){echo 'active';} ?>">Branches</a></li>
          <li><a href="blogs" class="<?php if($currentScript==="blogs"){echo 'active';} ?>">Blogs</a></li>
          <li><a href="gold-partners" class="<?php if($currentScript==="gold-partners"){echo 'active';} ?>">Gold Partners</a></li>
          <li><a href="team" class="<?php if($currentScript==="team"){echo 'active';} ?>">Team</a></li>
          <li><a href="promises" class="<?php if($currentScript==="promises"){echo 'active';} ?>">Promises</a></li>
          <li><a href="contact" class="<?php if($currentScript==="contact"){echo 'active';} ?>">Contact</a></li>
        </ul>
      </div>

      <!-- Services -->
      <div class="footer-col footer-col-services">
        <h3 class="footer-title"><i class="bi bi-gem"></i> Services</h3>
        <ul class="footer-links">
          <li><a href="sell-gold">Sell Gold</a></li>
          <li><a href="buy-gold">Buy Gold</a></li>
          <li><a href="cash-for-gold">Cash for Gold</a></li>
          <li><a href="sell-old-gold">Sell Old Gold</a></li>
          <li><a href="sell-broken-gold">Sell Broken Gold</a></li>
          <li><a href="sell-gold-jewellery">Sell Gold Jewellery</a></li>
          <li><a href="sell-gold-coins">Sell Gold Coins</a></li>
          <li><a href="sell-gold-bars">Sell Gold Bars</a></li>
          <li><a href="diamond">Cash for Diamonds</a></li>
          <li><a href="silver">Cash for Silver</a></li>
          <li><a href="brand-watches">Luxury Watches</a></li>
          <li><a href="online-gold-selling">Gold Selling</a></li>
          <li><a href="free-gold-testing">Valuation & Testing</a></li>
          <li><a href="door-to-door-service">Door to Door Service</a></li>
          <li><a href="contact">Customer Care</a></li>
          <li><a href="gold-price-today">Live Gold Rates</a></li>
        </ul>
      </div>

      <!-- Policies Only -->
      <div class="footer-col footer-col-info">
        <div class="footer-info-block">
          <h3 class="footer-title"><i class="bi bi-shield-check"></i> Policies</h3>
          <ul class="footer-links">
            <li><a href="faq">FAQ</a></li>
            <li><a href="privacy">Privacy Policy</a></li>
            <li><a href="terms">Terms and Conditions</a></li>
          </ul>
        </div>
        <div class="footer-info-block footer-seo-quick-block">
          <h3 class="footer-title"><i class="bi bi-search"></i> Popular Gold Searches</h3>
          <ul class="footer-links">
            <li><a href="sell-gold">Sell Gold</a></li>
            <li><a href="buy-gold">Buy Gold</a></li>
            <li><a href="cash-for-gold">Cash for Gold</a></li>
            <li><a href="gold-buyer-colombo">Sell Gold Colombo</a></li>
            <li><a href="gold-buyer-galle">Sell Gold Galle</a></li>
            <li><a href="gold-buyer-kandy">Sell Gold Kandy</a></li>
            <li><a href="gold-price-today">Gold Rate Today</a></li>
          </ul>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <h3 class="footer-social-title">Ran Lanka Gold Buyer Social Media Profiles</h3>
      <div class="footer-bottom-social">
        <a href="https://www.facebook.com/ranlankalk" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on Facebook" title="Facebook"><i class="bi bi-facebook" aria-hidden="true"></i><span class="visually-hidden">Facebook</span></a>
        <a href="https://www.instagram.com/ranlankalk/" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on Instagram" title="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i><span class="visually-hidden">Instagram</span></a>
        <a href="https://x.com/RanlankaLk" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on X" title="X"><i class="bi bi-twitter-x" aria-hidden="true"></i><span class="visually-hidden">X</span></a>
        <a href="https://www.tiktok.com/@ranlanka.lk" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on TikTok" title="TikTok"><i class="bi bi-tiktok" aria-hidden="true"></i><span class="visually-hidden">TikTok</span></a>
        <a href="https://youtube.com/@ranlankagemjewellery2756" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on YouTube" title="YouTube"><i class="bi bi-youtube" aria-hidden="true"></i><span class="visually-hidden">YouTube</span></a>
        <a href="https://www.pinterest.com/ranlankalk/" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on Pinterest" title="Pinterest"><i class="bi bi-pinterest" aria-hidden="true"></i><span class="visually-hidden">Pinterest</span></a>
        <a href="https://www.linkedin.com/company/ran-lanka-gem-jewellery/" target="_blank" rel="noopener" aria-label="Visit Ran Lanka on LinkedIn" title="LinkedIn"><i class="bi bi-linkedin" aria-hidden="true"></i><span class="visually-hidden">LinkedIn</span></a>
      </div>
      <p>&copy; 2026 Ran Lanka. All Rights Reserved.</p>
    </div>
  </div>
  <style id="install-app-gold-critical">
    .install-app-btn,
    .install-app-btn.is-floating-menu-open,
    .install-app-btn.is-floating-expanded {
      background: #D4AF37 !important;
      background-color: #D4AF37 !important;
      background-image: none !important;
      border: 2px solid #5A0336 !important;
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
    }
    .install-app-btn *,
    .install-app-btn i,
    .install-app-btn .bi,
    .install-app-btn .install-app-label {
      color: #000000 !important;
      -webkit-text-fill-color: #000000 !important;
    }
  </style>
</footer>

  <style<?php echo rl_csp_nonce_attr(); ?>>
    .site-gold-buyer-content{
      padding:46px 0 52px;
      background:#E8DCC6;
      border-top:2px solid #5a0336;
    }
    .site-gold-buyer-box{
      position:relative;
      overflow:hidden;
      display:grid;
      grid-template-columns:minmax(0, 1fr) minmax(260px, 360px);
      gap:26px;
      align-items:center;
      padding:30px;
      border:2px solid #5a0336;
      border-radius:8px;
      background:linear-gradient(145deg, #FFF9F2 0%, #E8DCC6 58%, #E8DCC6 100%);
      box-shadow:
        9px 10px 0 rgba(90, 3, 54, 0.22),
        0 22px 40px rgba(90, 3, 54, 0.16),
        inset 1px 1px 0 rgba(255, 255, 255, 0.45);
      transform-style:preserve-3d;
      transition:transform .28s ease, box-shadow .28s ease;
    }
    .site-gold-buyer-box::before{
      content:"";
      position:absolute;
      inset:0;
      background:linear-gradient(120deg, rgba(255,255,255,.34), transparent 36%, rgba(90,3,54,.08));
      pointer-events:none;
    }
    .site-gold-buyer-box::after{
      content:"";
      position:absolute;
      left:22px;
      right:22px;
      bottom:0;
      height:6px;
      border-radius:8px 8px 0 0;
      background:linear-gradient(90deg, #5a0336 0%, #E8DCC6 52%, #D4AF37 100%);
    }
    .site-gold-buyer-box:hover{
      transform:translateY(-6px) rotateX(3deg) rotateY(-2deg);
      box-shadow:
        12px 14px 0 rgba(90, 3, 54, 0.28),
        0 28px 48px rgba(90, 3, 54, 0.22),
        inset 1px 1px 0 rgba(255, 255, 255, 0.52);
    }
    .site-gold-buyer-copy,
    .site-gold-buyer-links{
      position:relative;
      z-index:1;
    }
    .site-gold-buyer-kicker{
      display:inline-flex;
      margin-bottom:8px;
      color:#7a0649;
      font-weight:700;
      font-size:13px;
    }
    .site-gold-buyer-copy h2{
      margin:0 0 12px;
      color:#7a0649;
      font-size:28px;
      line-height:1.25;
      font-weight:800;
    }
    .site-gold-buyer-copy p{
      margin:0 0 10px;
      color:#454545;
      font-size:15px;
      line-height:1.7;
    }
    .site-gold-buyer-links{
      display:grid;
      grid-template-columns:1fr;
      gap:10px;
    }
    .site-gold-buyer-links a{
      display:flex;
      align-items:center;
      justify-content:center;
      min-height:44px;
      padding:10px 14px;
      border-radius:8px;
      background:linear-gradient(145deg, #FFF9F2 0%, #E8DCC6 58%, #E8DCC6 100%);
      color:#7a0649;
      font-weight:700;
      text-decoration:none;
      border:2px solid #5a0336;
      box-shadow:
        4px 5px 0 rgba(90, 3, 54, 0.2),
        0 10px 18px rgba(90, 3, 54, 0.14),
        inset 1px 1px 0 rgba(255,255,255,.38);
      transition:transform .22s ease, box-shadow .22s ease, background .22s ease, color .22s ease;
    }
    .site-gold-buyer-links a:hover,
    .site-gold-buyer-links a:focus-visible{
      background:linear-gradient(145deg, #7a0649 0%, #5a0336 62%, #5A0336 100%);
      color:#fff;
      transform:translateY(-4px);
      box-shadow:
        6px 7px 0 rgba(90, 3, 54, 0.28),
        0 16px 24px rgba(90, 3, 54, 0.22),
        inset 1px 1px 0 rgba(255,255,255,.2);
    }
    .footer-col-brand-stretch {
      display: flex !important;
      flex-direction: column;
      justify-content: flex-start;
      height: 100%;
      min-height: 260px;
    }
    .footer-social {
      display: flex;
      flex-direction: column;
      flex: 1 1 auto;
      justify-content: space-between;
      height: 100%;
    }
    .footer-social-icons {
      display: flex;
      flex-direction: row;
      gap: 8px;
      margin-top: 6px;
      align-items: flex-end;
    }
    .footer-social-icons {
      display: flex;
      flex-direction: row;
      gap: 12px;
      justify-content: center;
      align-items: center;
      margin-top: 8px;
      flex-wrap: nowrap;
    }
    @media (max-width: 600px) {
      .footer-social-icons {
        gap: 8px;
      }
    }
    .footer-contact-map-row {
      display: flex;
      flex-direction: row;
      align-items: center;
      justify-content: flex-start;
      gap: 48px;
      margin: 32px 0 0 0;
      flex-wrap: wrap;
    }
    .footer-contact-inline {
      
      min-width: 220px;
      max-width: 480px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 12px;
      font-size: 16px;
    }
    .footer-map-inline {
      flex: 0 1 340px;
      min-width: 220px;
      max-width: 420px;
      display: flex;
      align-items: center;
    }
    @media (max-width: 991px) {
      .footer-contact-map-row {
        flex-direction: column;
        align-items: stretch;
        gap: 18px;
      }
      .footer-contact-inline, .footer-map-inline {
        max-width: 100%;
        min-width: 0;
      }
      .footer-map-inline iframe {
        min-width: 0;
        max-width: 100%;
      }
    }
    .footer-section{
      padding:56px 0 20px;
    }

    .footer-section .footer-grid{
      display:grid;
      grid-template-columns:repeat(12, minmax(0, 1fr));
      gap:26px 22px;
      align-items:start;
    }

    .footer-section .footer-col-brand{grid-column:1 / span 4;}
    .footer-section .footer-col-quick{grid-column:5 / span 3;}
    .footer-section .footer-col-services{grid-column:8 / span 2;}
    .footer-section .footer-col-info{grid-column:10 / span 3;}
    .footer-section .footer-col-contact{grid-column:1 / span 6;}
    .footer-section .footer-col-map{grid-column:1 / span 12;}

    .footer-section .footer-logo{
      display:inline-flex;
      align-items:center;
      margin-bottom:12px;
      text-decoration:none;
    }

    .footer-section .footer-logo-img{
      width:260px;
      max-width:100%;
      height:auto;
      object-fit:contain;
      display:block;
    }

    .footer-section .footer-text{
      font-size:14px;
      line-height:1.65;
      margin-bottom:16px;
      max-width:32ch;
    }

    .footer-section .footer-seo-text{
      max-width:44ch;
      font-size:13px;
      line-height:1.7;
    }

    .footer-section .footer-keyword-card{
      display:flex;
      flex-wrap:wrap;
      gap:8px;
      max-width:360px;
      margin:0 0 16px;
      padding:12px;
      border:2px solid rgba(242,201,76,.42);
      border-radius:14px;
      background:linear-gradient(145deg, rgba(212,203,196,.18), rgba(90,3,54,.88));
      box-shadow:
        6px 7px 0 rgba(31,0,18,.28),
        0 14px 24px rgba(0,0,0,.18),
        inset 1px 1px 0 rgba(255,255,255,.14);
    }

    .footer-section .footer-keyword-card span{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      padding:6px 9px;
      border-radius:8px;
      background:#E8DCC6;
      color:#5a0336;
      font-size:11px;
      font-weight:800;
      line-height:1.15;
      box-shadow:3px 4px 0 rgba(31,0,18,.18);
    }

    .footer-section .footer-branch-seo-text{
      margin-top:-6px;
    }

    .footer-section .footer-title{
      font-size:17px;
      margin-bottom:12px;
      letter-spacing:.1px;
    }

    .footer-section .footer-subtitle{
      margin-top:22px;
      margin-bottom:10px;
      font-size:15px;
      color:#D4AF37;
    }

    .footer-section .footer-quick-locations{
      max-height:210px;
      overflow-y:auto;
      padding-right:6px;
      scrollbar-width:thin;
    }

    .footer-section .footer-location-trigger{
      width:100%;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      min-height:0 !important;
      padding:0 !important;
      border:0 !important;
      border-radius:0 !important;
      background:transparent !important;
      color:inherit !important;
      font:inherit !important;
      text-align:left;
      cursor:pointer;
      box-shadow:none !important;
      transform:none !important;
      filter:none !important;
      appearance:none;
      -webkit-appearance:none;
      outline-offset:4px;
    }

    .footer-section .footer-location-trigger:hover,
    .footer-section .footer-location-trigger:focus,
    .footer-section .footer-location-trigger:active{
      background:transparent !important;
      color:inherit !important;
      border:0 !important;
      box-shadow:none !important;
      transform:none !important;
      filter:none !important;
    }

    .footer-section .footer-location-trigger span{
      display:inline-flex;
      align-items:center;
      gap:0;
    }

    .footer-section .footer-location-caret{
      font-size:13px;
      transition:transform .24s ease;
    }

    .footer-section .footer-col-locations{
      min-height:178px;
    }

    .footer-section .footer-location-links{
      max-height:0;
      opacity:0;
      overflow:hidden;
      transform:translateY(-6px);
      transition:max-height .32s ease, opacity .22s ease, transform .22s ease;
      pointer-events:none;
    }

    .footer-section .footer-col-locations:hover .footer-location-links,
    .footer-section .footer-col-locations:focus-within .footer-location-links,
    .footer-section .footer-col-locations.is-open .footer-location-links{
      max-height:70vh;
      opacity:1;
      overflow-y:auto;
      transform:translateY(0);
      pointer-events:auto;
      padding-right:6px;
    }

    .footer-section .footer-col-locations:hover .footer-location-caret,
    .footer-section .footer-col-locations:focus-within .footer-location-caret,
    .footer-section .footer-col-locations.is-open .footer-location-caret{
      transform:rotate(180deg);
    }

    .footer-section .footer-links li,
    .footer-section .footer-contact li{
      margin-bottom:8px;
      line-height:1.6;
    }

    .footer-section .footer-links a,
    .footer-section .footer-contact{
      font-size:14px;
    }

    .footer-section .footer-contact i{
      margin-right:7px;
      min-width:14px;
    }

    .footer-section .footer-social{
      gap:10px;
      margin-top:14px;
    }

    .footer-section .footer-social a{
      width:36px;
      height:36px;
    }

    .footer-section .footer-map-col{align-self:start;}
    .footer-section .footer-branches-map{
      margin-top:8px;
      padding:18px;
      border-radius:14px;
      border:1px solid rgba(242,201,76,.28);
      background:linear-gradient(145deg, rgba(212,203,196,.08), rgba(90,3,54,.58));
      box-shadow:0 18px 32px rgba(0,0,0,.16);
    }

    .footer-section .footer-map-heading{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      margin-bottom:10px;
    }

    .footer-section .footer-map-heading .footer-title{
      margin-bottom:0;
    }

    .footer-section .footer-map-heading a,
    .footer-section .footer-map-note{
      color:rgba(255,255,255,.74);
      font-size:12px;
      line-height:1.45;
    }

    .footer-section .footer-map-heading a:hover{
      color:#D4AF37;
    }

    .footer-section #footer-branches-mapbox{
      width:100%;
      height:360px;
      border-radius:14px;
      border:1px solid rgba(255,255,255,0.18);
      overflow:hidden;
    }

    .footer-section .footer-map-note{
      margin-top:8px;
      margin-bottom:0;
      text-align:left;
    }

    .footer-branches-map .leaflet-popup-content-wrapper{
      border-radius:10px;
    }

    .footer-map-popup{
      min-width:190px;
      color:#2b2026;
      font-family:'Poppins', sans-serif;
    }

    .footer-map-popup strong{
      display:block;
      color:#5a0336;
      font-size:15px;
      margin-bottom:4px;
    }

    .footer-map-popup small{
      display:block;
      color:#4a2037;
      margin-bottom:8px;
    }

    .footer-map-popup-actions{
      display:flex;
      flex-wrap:wrap;
      gap:6px;
      margin-top:8px;
    }

    .footer-map-popup-actions a{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-height:28px;
      padding:6px 9px;
      border-radius:6px;
      background:#D4AF37;
      color:#211601 !important;
      font-size:12px;
      font-weight:800;
      text-decoration:none;
    }

    .footer-map-popup-actions a.is-call{
      background:#12b753;
      color:#fff !important;
    }

    .footer-map-popup-actions a.is-whatsapp{
      background:#D4AF37;
      color:#fff !important;
    }

    .footer-section .footer-bottom{
      margin-top:28px;
      padding-top:14px;
      font-size:13px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 16px;
    }

    .footer-section .footer-bottom-social {
      display: flex;
      flex-direction: row;
      gap: 16px;
      justify-content: center;
      align-items: center;
      margin-bottom: 8px;
    }

    .footer-section .footer-bottom-social a {
      width: 50px;
      height: 50px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: inherit;
      text-decoration: none;
      transition: transform 0.3s ease, color 0.3s ease;
      border-radius: 50%;
      background: rgba(0, 0, 0, 0.05);
    }

    .footer-section .footer-bottom-social a:hover {
      transform: scale(1.2) rotate(5deg);
      background: rgba(0, 0, 0, 0.1);
    }

    .footer-section .footer-bottom p {
      margin: 0;
    }

    @media (max-width:1199px){
      .footer-section{
        padding:48px 0 18px;
      }

      .footer-section .footer-grid{
        grid-template-columns:repeat(6, minmax(0, 1fr));
        gap:22px 18px;
      }

      .footer-section .footer-col-brand{grid-column:1 / span 3;}
      .footer-section .footer-col-quick{grid-column:4 / span 3;}
      .footer-section .footer-col-services{grid-column:1 / span 3;}
      .footer-section .footer-col-info{grid-column:4 / span 3;}
      .footer-section .footer-col-map{grid-column:1 / span 6;}

      .footer-section #footer-branches-mapbox{height:320px;}
    }

    @media (max-width:991px){
      .site-gold-buyer-box{
        grid-template-columns:1fr;
      }
      .footer-section{
        padding:42px 0 16px;
      }

      .footer-section .footer-grid{
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:20px 16px;
      }

      .footer-section .footer-col-brand,
      .footer-section .footer-col-quick,
      .footer-section .footer-col-services,
      .footer-section .footer-col-info,
      .footer-section .footer-col-contact,
      .footer-section .footer-col-map{grid-column:auto;}

      .footer-section .footer-text{max-width:none;}
      .footer-section .footer-keyword-card{max-width:none;}
      .footer-section #footer-branches-mapbox{height:300px;}

      .footer-section .footer-map-heading{
        flex-direction:column;
        align-items:flex-start;
      }
    }

    @media (max-width:575px){
      .site-gold-buyer-content{
        padding:22px 10px;
      }
      .site-gold-buyer-box{
        display:block;
        width:100%;
        max-width:100%;
        padding:18px 14px;
        border-radius:14px;
        text-align:left;
        overflow:hidden;
      }
      .site-gold-buyer-copy h2{
        font-size:22px;
        line-height:1.28;
        overflow-wrap:anywhere;
      }
      .site-gold-buyer-copy p{
        font-size:13px;
        line-height:1.6;
      }
      .site-gold-buyer-links{
        grid-template-columns:1fr;
        gap:10px;
        margin-top:14px;
      }
      .site-gold-buyer-links a{
        width:100%;
        min-height:44px;
        padding:11px 12px;
        font-size:13px;
        line-height:1.25;
        white-space:normal;
      }
      .footer-section{
        padding:24px 0 12px;
      }

      .footer-section .footer-grid{
        grid-template-columns:1fr;
        gap:12px;
      }

      .footer-section .footer-title,
      .footer-section .footer-logo,
      .footer-section .footer-text,
      .footer-section .footer-links,
      .footer-section .footer-contact{
        text-align:center;
      }

      .footer-section .footer-col-brand,
      .footer-section .footer-col-quick,
      .footer-section .footer-col-services,
      .footer-section .footer-col-info {
        text-align: center;
      }

      .footer-section .footer-col-brand-stretch {
        min-height: auto;
        margin-bottom: 8px;
      }

      .footer-section .footer-logo-img {
        width: 80px !important;
        max-width: 80px !important;
      }

      .footer-section .footer-text{
        max-width: none;
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 12px;
      }

      .footer-section .footer-keyword-card{
        justify-content:center;
        margin-left:auto;
        margin-right:auto;
        padding:10px;
        gap:6px;
      }

      .footer-section .footer-keyword-card span{
        font-size:10px;
        padding:5px 7px;
      }

      .footer-section .footer-contact-inline {
        max-width: 100% !important;
        min-width: auto !important;
        font-size: 13px;
        gap: 8px;
      }

      .footer-section .footer-contact-inline div {
        margin-bottom: 4px;
      }

      .footer-section .footer-links {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 4px 8px;
        text-align: center;
      }

      .footer-section .footer-location-links{
        grid-template-columns:1fr;
        margin:0 auto;
        max-width:260px;
      }

      .footer-section .footer-quick-locations{
        max-height:190px;
        max-width:260px;
        margin:0 auto;
      }

      .footer-section .footer-links li {
        margin-bottom: 4px;
      }

      .footer-section .footer-links a {
        font-size: 13px;
      }

      .footer-section .footer-title {
        font-size: 15px;
        margin-bottom: 8px;
      }

      .footer-section .footer-social{
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
      }

      .footer-section .footer-contact-inline {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
      }

      .footer-section .footer-contact-inline div {
        display: flex;
        align-items: flex-start;
        justify-content: center;
        gap: 6px;
        line-height: 1.4;
      }

      .footer-section .footer-bottom {
        margin-top: 16px;
        padding-top: 12px;
        gap: 12px;
      }

      .footer-section .footer-bottom-social {
        gap: 12px;
        margin-bottom: 6px;
      }

      .footer-section .footer-bottom-social a {
        width: 42px;
        height: 42px;
        font-size: 20px;
      }

      .footer-section .footer-bottom p {
        font-size: 12px;
        line-height: 1.4;
      }

      .footer-section .footer-branches-map{
        padding:12px;
      }
      .footer-section #footer-branches-mapbox{height:260px;}
      .footer-section .footer-map-note{
        text-align:center;
      }
    }

    @media (max-width:575px){
      .footer-section .footer-col{
        position:relative;
        overflow:hidden;
        padding:18px 14px;
        border-radius:12px;
        border:2px solid rgba(242,201,76,.34);
        background:linear-gradient(145deg, rgba(212,203,196,.10) 0%, rgba(90,3,54,.92) 58%, rgba(42,1,25,.96) 100%);
        box-shadow:
          6px 7px 0 rgba(31,0,18,.32),
          0 16px 28px rgba(0,0,0,.22),
          inset 1px 1px 0 rgba(255,255,255,.12);
        transform-style:preserve-3d;
        transition:transform .28s ease, box-shadow .28s ease, border-color .28s ease, filter .28s ease;
      }

      .footer-section .footer-col::before{
        content:"";
        position:absolute;
        inset:0;
        background:linear-gradient(120deg, rgba(255,255,255,.12), transparent 42%, rgba(242,201,76,.12));
        pointer-events:none;
      }

      .footer-section .footer-col::after{
        content:"";
        position:absolute;
        left:14px;
        right:14px;
        bottom:0;
        height:4px;
        border-radius:999px 999px 0 0;
        background:linear-gradient(90deg, #5a0336 0%, #E8DCC6 48%, #D4AF37 100%);
        box-shadow:0 -4px 12px rgba(242,201,76,.16);
        pointer-events:none;
      }

      .footer-section .footer-col > *{
        position:relative;
        z-index:1;
      }

      .footer-section .footer-col:hover,
      .footer-section .footer-col:focus-within{
        transform:translateY(-6px) rotateX(4deg);
        filter:brightness(1.04);
        border-color:#D4AF37;
        box-shadow:
          8px 9px 0 rgba(31,0,18,.36),
          0 20px 34px rgba(0,0,0,.28),
          inset 1px 1px 0 rgba(255,255,255,.16);
      }

      .footer-section .footer-title{
        color:#fff;
        text-shadow:0 2px 10px rgba(0,0,0,.2);
      }

      .footer-section .footer-title i{
        color:#D4AF37;
        text-shadow:none;
      }

      .footer-section .footer-links a,
      .footer-section .footer-location-trigger,
      .footer-section .footer-contact-inline,
      .footer-section .footer-contact-inline div,
      .footer-section .footer-text{
        color:rgba(255,255,255,.9);
      }

      .footer-section .footer-links a{
        display:inline-flex;
        justify-content:center;
        padding:5px 8px;
        border-radius:8px;
        transition:transform .22s ease, background .22s ease, color .22s ease, box-shadow .22s ease;
      }

      .footer-section .footer-links a:hover,
      .footer-section .footer-links a:focus-visible{
        background:#E8DCC6;
        color:#5a0336;
        transform:translateY(-3px);
        box-shadow:3px 4px 0 rgba(31,0,18,.24);
      }

      .footer-section .footer-logo-img{
        filter:drop-shadow(0 10px 16px rgba(0,0,0,.22));
      }

      .footer-section .footer-keyword-card,
      .footer-section #footer-branches-mapbox{
        border:2px solid rgba(242,201,76,.38);
        box-shadow:
          4px 5px 0 rgba(31,0,18,.26),
          0 12px 22px rgba(0,0,0,.18),
          inset 1px 1px 0 rgba(255,255,255,.1);
      }
    }

    /* Mobile footer city-directory redesign */
    @media (max-width:575px){
      .footer-section{
        padding:20px 0 84px;
      }

      .footer-section .container{
        padding-left:12px;
        padding-right:12px;
      }

      .footer-section .footer-grid{
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:12px;
      }

      .footer-section .footer-col{
        padding:16px 12px;
        border:1px solid rgba(242,201,76,.28);
        border-radius:16px;
        background:rgba(62,3,38,.72);
        box-shadow:0 10px 24px rgba(21,0,13,.2);
        transform:none;
      }

      .footer-section .footer-col::before,
      .footer-section .footer-col::after{
        display:none;
      }

      .footer-section .footer-col:hover,
      .footer-section .footer-col:focus-within{
        transform:none;
        filter:none;
        border-color:rgba(242,201,76,.5);
        box-shadow:0 10px 24px rgba(21,0,13,.2);
      }

      .footer-section .footer-col-brand,
      .footer-section .footer-col-quick,
      .footer-section .footer-col-map{
        grid-column:1 / -1;
      }

      .footer-section .footer-col-services,
      .footer-section .footer-col-info{
        grid-column:auto;
      }

      .footer-section .footer-title{
        display:flex;
        align-items:center;
        justify-content:center;
        gap:7px;
        margin-bottom:12px;
        font-size:15px;
      }

      .footer-section .footer-subtitle{
        margin-top:18px;
        padding-top:15px;
        border-top:1px solid rgba(255,255,255,.12);
        color:#fff;
      }

      .footer-section .footer-links{
        gap:8px;
      }

      .footer-section .footer-links li{
        margin:0;
      }

      .footer-section .footer-links a{
        width:100%;
        min-height:40px;
        padding:9px 7px;
        border:1px solid rgba(255,255,255,.11);
        border-radius:10px;
        background:rgba(255,255,255,.055);
        line-height:1.25;
      }

      .footer-section .footer-quick-locations{
        max-width:none;
        max-height:none;
        padding:0;
        overflow:visible;
      }

      .footer-section .footer-quick-locations a::before{
        content:"\f3e8";
        margin-right:6px;
        color:#D4AF37;
        font-family:"bootstrap-icons";
        font-size:12px;
      }

      .footer-section .footer-main-location{
        grid-template-columns:repeat(2, minmax(0, 1fr));
      }

      .footer-section .footer-main-location a{
        min-height:46px;
        border-color:rgba(242,201,76,.55);
        background:linear-gradient(135deg, rgba(242,201,76,.2), rgba(255,255,255,.06));
        color:#fff7d0;
        font-weight:800;
      }

      .footer-section .footer-main-location a::before{
        content:"\f586";
      }

      .footer-section .footer-other-locations-title{
        margin-top:14px;
      }

      .footer-section .footer-quick-locations .footer-all-locations{
        grid-column:1 / -1;
      }

      .footer-section .footer-quick-locations .footer-all-locations a{
        border-color:rgba(242,201,76,.48);
        background:#D4AF37;
        color:#333333;
        font-weight:800;
      }

      .footer-section .footer-quick-locations .footer-all-locations a::before{
        content:"\f1c0";
        color:#333333;
      }

      .footer-section .footer-col-services .footer-links,
      .footer-section .footer-col-info .footer-links{
        grid-template-columns:1fr;
      }

      .footer-section .footer-col-services .footer-links a,
      .footer-section .footer-col-info .footer-links a{
        min-height:36px;
        font-size:12px;
      }

      .footer-section .footer-col-map{
        display:none;
      }

      .footer-section .footer-bottom-social{
        flex-wrap:wrap;
        max-width:260px;
      }
    }
    /* RanLankaGold color guide footer override - 2026-09-14 */
    .footer-section{
      background:#5A0336 !important;
      border-top:2px solid #D4AF37 !important;
      color:#FFFFFF !important;
    }
    .footer-section .footer-grid,
    .footer-section .footer-col,
    .footer-section .footer-keyword-card,
    .footer-section .footer-location-links,
    .footer-section .footer-branches-map,
    .footer-section .footer-bottom{
      border-color:#E8DCC6 !important;
    }
    .footer-section .footer-title,
    .footer-section .footer-title i,
    .footer-section .footer-contact i,
    .footer-section .footer-map-heading a:hover{
      color:#D4AF37 !important;
    }
    .footer-section .footer-text,
    .footer-section .footer-seo-text,
    .footer-section .footer-branch-seo-text,
    .footer-section .footer-contact,
    .footer-section .footer-bottom p,
    .footer-section .footer-map-note{
      color:rgba(255,255,255,.78) !important;
    }
    .footer-section .footer-links a,
    .footer-section .footer-location-trigger,
    .footer-section .footer-bottom-social a{
      color:#FFFFFF !important;
      border-color:rgba(232,220,198,.28) !important;
    }
    .footer-section .footer-links a:hover,
    .footer-section .footer-location-trigger:hover,
    .footer-section .footer-location-trigger:focus,
    .footer-section .footer-location-trigger:active,
    .footer-section .footer-bottom-social a:hover{
      background:#D4AF37 !important;
      color:#5A0336 !important;
      border-color:#D4AF37 !important;
    }
    .footer-section .footer-keyword-card span{
      background:#FFF9F2 !important;
      color:#5A0336 !important;
    }
  </style>

  <script src="https://analytics.ahrefs.com/analytics.js" data-key="leEelmTKMx5QAysgVS8xiA" async></script>
  <script<?php echo rl_csp_nonce_attr(); ?>>
  (function(){
    var locationCols = document.querySelectorAll('.footer-col-locations');
    locationCols.forEach(function(col){
      var trigger = col.querySelector('.footer-location-trigger');
      if (!trigger) return;

      trigger.addEventListener('click', function(){
        var isOpen = col.classList.toggle('is-open');
        trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });

      col.addEventListener('mouseenter', function(){
        trigger.setAttribute('aria-expanded', 'true');
      });

      col.addEventListener('mouseleave', function(){
        if (!col.classList.contains('is-open')) {
          trigger.setAttribute('aria-expanded', 'false');
        }
      });
    });
  })();

  (function(){
    var mapCards = document.querySelectorAll('.branch-map-card');
    mapCards.forEach(function(card){
      if (card.querySelector('.branch-map-actions')) return;

      var iframe = card.querySelector('iframe[src*="google.com/maps"]');
      if (!iframe) return;

      var destination = '';
      try {
        var mapUrl = new URL(iframe.getAttribute('src'), window.location.href);
        destination = mapUrl.searchParams.get('q') || '';
      } catch (error) {
        destination = '';
      }

      if (!destination) {
        var title = iframe.getAttribute('title') || 'Ran Lanka Branch';
        destination = title.replace(/\s+Map\s*$/i, '') + ', Sri Lanka';
      }

      var directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(destination);
      var searchUrl = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(destination);
      var actions = document.createElement('div');
      actions.className = 'branch-map-actions';
      actions.innerHTML =
        '<a class="branch-map-action" href="' + directionsUrl + '" target="_blank" rel="noopener">' +
          '<i class="bi bi-signpost-2"></i><span>Directions</span>' +
        '</a>' +
        '<a class="branch-map-action is-secondary" href="' + searchUrl + '" target="_blank" rel="noopener">' +
          '<i class="bi bi-clock-history"></i><span>Live travel time</span>' +
        '</a>';
      card.appendChild(actions);
    });
  })();

  (function(){
    var mapEl = document.getElementById('footer-branches-mapbox');
    if(!mapEl) return;
    var mapStarted = false;
    var renderFallbackMap = function(){
      mapEl.innerHTML = '<iframe title="Ran Lanka Branch Locations Map" src="https://www.openstreetmap.org/export/embed.html?bbox=79.78%2C6.78%2C80.02%2C6.99&layer=mapnik&marker=6.9000%2C79.8700" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="width:100%;height:100%;border:0;display:block"></iframe>';
    };

    var initialiseMap = function(){
      if (mapStarted) return;
      mapStarted = true;
      if (typeof L === 'undefined') {
        renderFallbackMap();
        return;
      }

      var map = L.map('footer-branches-mapbox',{scrollWheelZoom:false,zoomControl:true}).setView([7.60,80.70],7);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
        attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom:19
      }).addTo(map);

      var icon = L.divIcon({
        className:'',
        html:'<div style="background:#b8960c;width:14px;height:14px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.5)"></div>',
        iconSize:[14,14],
        iconAnchor:[7,7],
        popupAnchor:[0,-10]
      });

    var serviceAreas = <?php echo json_encode($footerServiceAreaMapPoints, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    var headOfficePhone = <?php echo json_encode($footerHeadOfficePhone); ?>;
    var headOfficeWhatsApp = <?php echo json_encode($footerHeadOfficeWhatsApp); ?>;
    var bounds = [];
    var escapeHtml = function(value) {
      return String(value == null ? '' : value).replace(/[&<>"']/g, function(char) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
      });
    };

      serviceAreas.forEach(function(area){
      if (!area || !area.lat || !area.lng) return;
      var phoneHref = 'tel:' + String(headOfficePhone).replace(/\s+/g, '');
      var whatsAppHref = 'https://wa.me/' + String(headOfficeWhatsApp).replace(/\D+/g, '') +
        '?text=' + encodeURIComponent('Hi Ran Lanka, I am near ' + area.name + '. Please guide me to the nearest branch.');
      var distanceText = area.near_branch_distance ? ' (~' + area.near_branch_distance + ' km)' : '';
      var popupHtml =
        '<div class="footer-map-popup">' +
          '<strong>' + escapeHtml(area.name) + '</strong>' +
          '<small>Service area</small>' +
          '<div><b>Nearest branch:</b> ' + escapeHtml(area.near_branch) + escapeHtml(distanceText) + '</div>' +
          '<div class="footer-map-popup-actions">' +
            '<a href="' + encodeURI(area.url) + '">View page</a>' +
            '<a class="is-call" href="' + phoneHref + '">Call head office</a>' +
            '<a class="is-whatsapp" href="' + whatsAppHref + '" target="_blank" rel="noopener">WhatsApp</a>' +
          '</div>' +
        '</div>';
      L.marker([area.lat, area.lng],{icon:icon})
        .addTo(map)
        .bindPopup(popupHtml);
      bounds.push([area.lat, area.lng]);
      });

      if (bounds.length > 1) {
        map.fitBounds(bounds, {padding:[12,12]});
      }

      // Footer map is inside a compact layout; recalc size after paint.
      setTimeout(function(){ map.invalidateSize(); }, 200);
      setTimeout(function(){ map.invalidateSize(); }, 700);
    };

    var loadMapAssets = function(){
      if (mapEl.dataset.mapLoading === '1') return;
      mapEl.dataset.mapLoading = '1';
      var stylesheet = document.createElement('link');
      stylesheet.rel = 'stylesheet';
      stylesheet.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
      stylesheet.crossOrigin = '';
      document.head.appendChild(stylesheet);

      var script = document.createElement('script');
      script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
      script.async = true;
      script.crossOrigin = '';
      script.onload = initialiseMap;
      script.onerror = renderFallbackMap;
      document.head.appendChild(script);
    };

    if ('IntersectionObserver' in window) {
      var mapObserver = new IntersectionObserver(function(entries, observer){
        if (!entries.some(function(entry){ return entry.isIntersecting; })) return;
        observer.disconnect();
        loadMapAssets();
      }, {rootMargin:'500px 0px'});
      mapObserver.observe(mapEl);
    } else {
      window.addEventListener('load', function(){ setTimeout(loadMapAssets, 1200); }, {once:true});
    }
  })();
  </script>

  <?php $waLink = rl_whatsapp_link((string) rl_setting('whatsapp_number', '94712714714')); ?>
  <?php
  $hasGlobalHotDeals = function_exists('rl_db_ready')
    && rl_db_ready()
    && function_exists('rl_active_deals')
    && count(rl_active_deals()) > 0;
  $currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
  $showGlobalHotDealBtn = $hasGlobalHotDeals && $currentPage !== 'index.php';
  ?>
  <button type="button" class="install-app-btn" id="installAppBtn" aria-label="Install Ran Lanka app shortcut" style="background:#D4AF37 !important;background-color:#D4AF37 !important;background-image:none !important;border:2px solid #5A0336 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;box-shadow:0 10px 22px rgba(212,175,55,.35) !important;">
    <i class="bi bi-phone" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"></i>
    <span class="install-app-label" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Install App</span>
  </button>
  <div class="install-app-hint" id="installAppHint" aria-live="polite"></div>
  <a href="<?php echo rl_h($waLink); ?>" class="wa-float-btn" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" data-track="whatsapp_float">
    <i class="bi bi-whatsapp"></i>
    <span class="wa-float-label">Chat with us</span>
  </a>
  <?php if ($showGlobalHotDealBtn): ?>
  <a href="index?hot_deal=1#hotDealPopup" class="hot-deal-global-btn" aria-label="Open hot deal popup" style="background:#D4AF37 !important;background-color:#D4AF37 !important;background-image:none !important;border:2px solid #5A0336 !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;box-shadow:0 10px 22px rgba(212,175,55,.35) !important;">
    <i class="bi bi-fire" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;"></i>
    <span class="hot-deal-global-label" style="color:#000000 !important;-webkit-text-fill-color:#000000 !important;">Hot Deal</span>
  </a>
  <?php endif; ?>
  <style<?php echo rl_csp_nonce_attr(); ?>>
.branch-call-modal{position:fixed;inset:0;z-index:10050;display:none;align-items:flex-end;justify-content:center;font-family:Poppins,Arial,sans-serif}.branch-call-modal.is-open{display:flex}.branch-call-modal-backdrop{position:absolute;inset:0;background:rgba(16,12,14,.55);backdrop-filter:blur(2px)}.branch-call-dialog{position:relative;width:min(430px,calc(100vw - 18px));max-height:min(78vh,680px);overflow:hidden;border-radius:18px 18px 0 0;background:#fff;box-shadow:0 -18px 42px rgba(0,0,0,.28);border:1px solid rgba(212,175,55,.55)}.branch-call-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;background:#fff;border-bottom:1px solid #ead8bf}.branch-call-header h2{margin:0;display:flex;align-items:center;gap:9px;color:#23151d;font-size:14px;font-weight:900;line-height:1.2}.branch-call-header h2 i{color:#15803d}.branch-call-close{width:34px;height:34px;border:0;border-radius:50%;display:grid;place-items:center;background:#f5f1ea;color:#5a0336}.branch-call-list{max-height:calc(min(78vh,680px) - 63px);overflow:auto;background:#fff}.branch-call-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;border-bottom:1px solid #efe7da}.branch-call-row strong{display:block;color:#23151d;font-size:12.5px;font-weight:900;line-height:1.25}.branch-call-row span{display:block;margin-top:2px;color:#6d6267;font-size:11px;font-weight:700}.branch-call-row a{display:inline-flex;align-items:center;gap:5px;flex:0 0 auto;padding:7px 10px;border-radius:999px;background:#15803d;color:#fff!important;-webkit-text-fill-color:#fff!important;text-decoration:none;font-size:11px;font-weight:900;box-shadow:0 6px 14px rgba(21,128,61,.22)}@media(min-width:768px){.branch-call-modal{align-items:center}.branch-call-dialog{border-radius:18px;max-height:72vh}}@media(max-width:575px){.branch-call-dialog{width:calc(100vw - 14px)}.branch-call-row{padding:10px 12px}.branch-call-header{padding:12px 14px}}
        .install-app-btn{position:fixed;bottom:24px;right:408px;z-index:9997;display:flex;align-items:center;gap:8px;background:#D4AF37;color:#000;border:2px solid #5A0336;border-radius:50px;padding:12px 18px;font-weight:700;font-size:.88rem;box-shadow:0 10px 22px rgba(212,175,55,.35);cursor:pointer;transition:transform .2s,box-shadow .2s,opacity .2s;}
    .install-app-btn.is-hidden{display:none;}
    .install-app-btn:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(212,175,55,.48);}
    .install-app-btn .bi{font-size:1.05rem;line-height:1;}
    .install-app-hint{position:fixed;right:24px;bottom:148px;z-index:9997;max-width:280px;padding:10px 14px;border-radius:14px;background:rgba(35,16,26,.96);color:#fff;font-size:.83rem;line-height:1.45;box-shadow:0 12px 28px rgba(0,0,0,.26);opacity:0;pointer-events:none;transform:translateY(8px);transition:opacity .2s,transform .2s;}
    .install-app-hint.is-visible{opacity:1;transform:translateY(0);}
    .wa-float-btn{position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;align-items:center;gap:8px;background:#D4AF37;color:#fff;border-radius:50px;padding:12px 20px 12px 16px;text-decoration:none;font-weight:600;font-size:.92rem;box-shadow:0 4px 18px rgba(212,175,55,.45);transition:transform .2s,box-shadow .2s;animation:waFloatPulse 2.2s ease-in-out infinite;}
    .wa-float-btn:hover{color:#fff;transform:translateY(-3px);box-shadow:0 6px 24px rgba(212,175,55,.6);}
    .wa-float-btn .bi-whatsapp{font-size:1.5rem;line-height:1;}
    .hot-deal-global-btn{position:fixed;bottom:24px;right:220px;z-index:9998;display:flex;align-items:center;gap:8px;background:#D4AF37;color:#000;border-radius:50px;padding:12px 16px;text-decoration:none;font-weight:700;font-size:.86rem;box-shadow:0 10px 20px rgba(48,3,29,.38);transition:transform .2s,box-shadow .2s;animation:hotDealFirePulse 1.7s ease-in-out infinite;}
    .hot-deal-global-btn:hover{color:#fff;transform:translateY(-2px);box-shadow:0 14px 26px rgba(48,3,29,.45);}
    .hot-deal-global-btn .bi-fire{font-size:1.2rem;line-height:1;}
    @keyframes waFloatPulse{0%,100%{transform:translateY(0) scale(1);box-shadow:0 4px 18px rgba(212,175,55,.45),0 0 0 0 rgba(212,175,55,.32);}50%{transform:translateY(-2px) scale(1.05);box-shadow:0 8px 24px rgba(212,175,55,.6),0 0 0 10px rgba(212,175,55,0);}}
    @keyframes hotDealFirePulse{0%,100%{transform:translateY(0) scale(1);box-shadow:0 10px 20px rgba(48,3,29,.38),0 0 0 0 rgba(255,143,56,.35);}50%{transform:translateY(-2px) scale(1.06);box-shadow:0 14px 26px rgba(48,3,29,.45),0 0 0 10px rgba(255,143,56,0);}}
    @media (prefers-reduced-motion: reduce){.wa-float-btn,.hot-deal-global-btn{animation:none !important;}}
    @media(max-width:1200px){.install-app-btn{right:24px;bottom:144px;}}
    @media(max-width:900px){.hot-deal-global-btn{right:24px;bottom:84px;}}
    @media(max-width:480px){.install-app-label,.wa-float-label,.hot-deal-global-label{display:none;}.install-app-btn,.wa-float-btn,.hot-deal-global-btn{padding:14px;border-radius:50%;width:52px;height:52px;justify-content:center;}.install-app-hint{right:14px;bottom:86px;max-width:calc(100vw - 28px);}.install-app-btn{right:134px;bottom:14px;}.hot-deal-global-btn{right:74px;bottom:14px;}.wa-float-btn{right:14px;bottom:14px;}}
  </style>

  <script<?php echo rl_csp_nonce_attr(); ?>>
  (function(){
    var modal = document.getElementById('branchCallModal');
    if (!modal) return;
    var lastFocus = null;
    var openModal = function(ev){
      if (ev) ev.preventDefault();
      lastFocus = document.activeElement;
      modal.classList.add('is-open');
      modal.setAttribute('aria-hidden','false');
      document.documentElement.classList.add('branch-call-open');
      var first = modal.querySelector('.branch-call-row a, .branch-call-close');
      if (first) first.focus({preventScroll:true});
    };
    var closeModal = function(){
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden','true');
      document.documentElement.classList.remove('branch-call-open');
      if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus({preventScroll:true});
    };
    document.addEventListener('click', function(ev){
      var opener = ev.target.closest('.js-branch-call-open, a[data-track="mobile_call"]');
      if (opener && !opener.closest('.branch-call-modal')) { openModal(ev); return; }
      if (ev.target.closest('[data-branch-call-close]')) closeModal();
    });
    document.addEventListener('keydown', function(ev){ if (ev.key === 'Escape' && modal.classList.contains('is-open')) closeModal(); });
  })();
  </script>

  <?php
  $gaId = rl_setting('ga_tracking_id', '');
  $gtmId = rl_setting('gtm_container_id', '');
  if ($gaId !== ''): ?>
  <!-- Load analytics after the critical rendering window or first interaction. -->
  <script<?php echo rl_csp_nonce_attr(); ?>>
  (function(){
    var loaded=false;
    var analyticsId=<?php echo json_encode((string) $gaId); ?>;
    var loadAnalytics=function(){
      if(loaded) return;
      loaded=true;
      window.dataLayer=window.dataLayer||[];
      window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};
      window.gtag('js',new Date());
      window.gtag('config',analyticsId);
      var script=document.createElement('script');
      script.async=true;
      script.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(analyticsId);
      document.head.appendChild(script);
    };
    ['pointerdown','keydown','touchstart'].forEach(function(eventName){
      window.addEventListener(eventName,loadAnalytics,{once:true,passive:true});
    });
    window.addEventListener('load',function(){
      window.setTimeout(loadAnalytics,12000);
    },{once:true});
  })();
  </script>

  <?php endif; ?>
  <script<?php echo rl_csp_nonce_attr(); ?>>
  (function () {
    if (!document.body || document.body.classList.contains('admin-body') || location.pathname.indexOf('/admin/') !== -1 || document.querySelector('.hero-section')) return;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var sections = Array.prototype.slice.call(document.querySelectorAll('main > section'));
    var itemSelector = 'article, .card, [class*="-card"], [class*="-box"], details';
    var items = Array.prototype.slice.call(document.querySelectorAll('main ' + itemSelector));
    sections.forEach(function (section) { section.classList.add('rl-motion-section'); });
    items.forEach(function (item, index) {
      if (item.closest('[hidden], .modal, .offcanvas, .carousel-item:not(.active)')) return;
      item.classList.add('rl-motion-item');
      item.style.setProperty('--rl-motion-delay', ((index % 6) * 65) + 'ms');
    });
    document.body.classList.add('rl-motion-ready');
    var targets = sections.concat(items.filter(function (item) { return item.classList.contains('rl-motion-item'); }));
    if (reduceMotion || !('IntersectionObserver' in window)) {
      targets.forEach(function (target) { target.classList.add('rl-motion-visible'); });
      return;
    }
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('rl-motion-visible');
        observer.unobserve(entry.target);
      });
    }, {rootMargin:'0px 0px -7% 0px', threshold:0.08});
    targets.forEach(function (target, index) {
      if (index === 0 || target.getBoundingClientRect().top < window.innerHeight * .92) {
        window.requestAnimationFrame(function () { target.classList.add('rl-motion-visible'); });
      } else {
        observer.observe(target);
      }
    });
  })();
  </script>
  <?php if ($gtmId !== ''): ?>
  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo rl_h($gtmId); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <?php endif; ?>

  <!-- Shared conversion event tracker. Reuses the configured GA4 gtag/dataLayer; no duplicate tag is installed. -->
  <script<?php echo rl_csp_nonce_attr(); ?>>
  (function(){
    var mainEl = document.querySelector('main');
    if (mainEl && !mainEl.id) {
      mainEl.id = 'main-content';
    }

    document.querySelectorAll('img:not([loading])').forEach(function (img) {
      if (!img.closest('.hero-section, .branch-detail-hero, .contact-hero, .about-banner, .services-hero, .promises-hero, .team-hero, .blogs-hero, .branches-hero')) {
        img.setAttribute('loading', 'lazy');
      }
      if (!img.hasAttribute('decoding')) {
        img.setAttribute('decoding', 'async');
      }
    });

    document.querySelectorAll('iframe:not([loading])').forEach(function (frame) {
      frame.setAttribute('loading', 'lazy');
    });

    var pagePath = location.pathname || '/';
    var hasConfiguredGtm = <?php echo json_encode($gtmId !== ''); ?>;
    var safeDestination = function(href) {
      href = String(href || '').toLowerCase();
      if (href.indexOf('tel:') === 0) return 'tel';
      if (href.indexOf('wa.me') !== -1 || href.indexOf('whatsapp') !== -1) return 'whatsapp';
      if (href.indexOf('google.com/maps') !== -1 || href.indexOf('maps.app') !== -1) return 'directions';
      return 'internal';
    };
    var buttonLocation = function(el) {
      var explicit = el.getAttribute('data-button-location');
      if (explicit) return explicit.slice(0, 40);
      if (el.closest('.rl-mobile-cta')) return 'mobile_sticky';
      if (el.closest('.seo-service-hero, .hero-section, .contact-hero')) return 'hero';
      if (el.closest('.footer-section, footer')) return 'footer';
      if (el.closest('.branch-card, .branch-item, [data-branch-card]')) return 'branch_card';
      if (el.closest('form')) return 'form';
      return 'content';
    };
    var branchName = function(el) {
      var holder = el.closest('[data-branch-name], [data-branch]');
      var value = holder && (holder.getAttribute('data-branch-name') || holder.getAttribute('data-branch'));
      return value ? value.slice(0, 80) : undefined;
    };
    var emit = function(eventName, el, extra) {
      var params = {page_path: pagePath};
      if (el) {
        params.button_location = buttonLocation(el);
        params.destination = safeDestination(el.getAttribute('href') || '');
        var branch = branchName(el);
        if (branch) params.branch_name = branch;
      }
      Object.keys(extra || {}).forEach(function(key){ if (extra[key] !== undefined && extra[key] !== '') params[key] = extra[key]; });
      try {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(Object.assign({event:eventName}, params));
        // If a GTM container is configured, let its existing tags consume the
        // dataLayer event. This prevents a second direct GA4 event from firing.
        if (!hasConfiguredGtm && typeof window.gtag === 'function') window.gtag('event', eventName, params);
      } catch(err) {}
    };
    window.rlTrackConversion = emit;
    var mapEvent = function(action) {
      return action === 'directions_click' ? 'branch_directions_click' : action;
    };
    document.addEventListener('click', function(e){
      var el = e.target.closest('[data-track-event], [data-track] , a[href^="tel:"], a[href*="wa.me"], a[href*="google.com/maps"], a[href*="maps.app"]');
      if(!el) return;
      var action = el.getAttribute('data-track-event') || el.getAttribute('data-track');
      if(!action) action = safeDestination(el.getAttribute('href')) === 'tel' ? 'call_click' : (safeDestination(el.getAttribute('href')) === 'whatsapp' ? 'whatsapp_click' : 'branch_directions_click');
      action = mapEvent(action);
      if (['call_click','whatsapp_click','branch_directions_click'].indexOf(action) !== -1) emit(action, el);
      var legacy = el.getAttribute('data-track');
      if (legacy && legacy !== action) {
        try { navigator.sendBeacon && navigator.sendBeacon('track-event.php', JSON.stringify({action:legacy,page:pagePath})); } catch(err) {}
      }
    });
    document.querySelectorAll('[data-track-form-success="contact_form_submit"], [data-track-form-success="form_submit"]').forEach(function(el){
      emit('contact_form_submit', el, {button_location:'form', destination:'contact_form'});
    });
    document.querySelectorAll('[data-track-gold-rate-view]').forEach(function(el){
      var sent = false;
      var send = function(){ if (sent) return; sent = true; emit('gold_rate_view', el, {button_location:'gold_rate_section', destination:'gold_rate'}); };
      if ('IntersectionObserver' in window) new IntersectionObserver(function(entries, observer){ if(entries.some(function(entry){return entry.isIntersecting;})){ send(); observer.disconnect(); }}).observe(el);
      else send();
    });
  })();
  </script>
  <script<?php echo rl_csp_nonce_attr(); ?>>
  (function () {
    var installBtn = document.getElementById('installAppBtn');
    var installHint = document.getElementById('installAppHint');
    var deferredPrompt = null;
    var hintTimer = null;
    if (!installBtn || !installHint) return;

    var isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
    var isInStandaloneMode = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

    var showHint = function (message) {
      installHint.textContent = message;
      installHint.classList.add('is-visible');
      window.clearTimeout(hintTimer);
      hintTimer = window.setTimeout(function () {
        installHint.classList.remove('is-visible');
      }, 3600);
    };

    var showInstallButton = function () {
      if (isInStandaloneMode) return;
      installBtn.classList.remove('is-hidden');
    };

    window.addEventListener('beforeinstallprompt', function (event) {
      event.preventDefault();
      deferredPrompt = event;
      showInstallButton();
    });

    window.addEventListener('appinstalled', function () {
      deferredPrompt = null;
      installBtn.classList.add('is-hidden');
      showHint('Ran Lanka has been added to your home screen.');
    });

    if (isIos && !isInStandaloneMode) {
      showInstallButton();
    }

    installBtn.addEventListener('click', function () {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
          deferredPrompt = null;
        });
        return;
      }

      if (isIos && !isInStandaloneMode) {
        showHint('On iPhone or iPad, tap Share and then choose Add to Home Screen.');
        return;
      }

      if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        showHint('Install prompt needs HTTPS or localhost. Open this site on HTTPS to add it like an app.');
        return;
      }

      showHint('Use your browser menu or address bar install option if the app prompt does not open automatically.');
    });

    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function () {
        navigator.serviceWorker.register('sw.js').catch(function () {
          // Ignore registration failures silently.
        });
      });
    }
  })();
  </script>






  <style<?php echo rl_csp_nonce_attr(); ?>>
    /* Pure white/black text override for floating UI - 2026-09-14 */
    .install-app-btn,
    .hot-deal-global-btn,
    .wa-float-btn{
      color:#FFFFFF !important;
    }
    .install-app-hint{
      background:#5A0336 !important;
      color:#FFFFFF !important;
    }
  </style>

  <style<?php echo rl_csp_nonce_attr(); ?>>
    /* Force all footer and floating text black - 2026-09-14 */
    .footer-section,
    .footer-section *,
    .install-app-btn,
    .install-app-btn *,
    .hot-deal-global-btn,
    .hot-deal-global-btn *,
    .wa-float-btn,
    .wa-float-btn *,
    .install-app-hint,
    .install-app-hint *{
      color:#000000 !important;
      text-shadow:none !important;
    }
  </style>

<style id="rl-floating-expand-style">
  @media(max-width:480px){
    .install-app-btn,.wa-float-btn,.hot-deal-global-btn{overflow:hidden!important;transition:width .22s ease,border-radius .22s ease,transform .2s,box-shadow .2s!important;}
    .install-app-btn.is-floating-expanded,.wa-float-btn.is-floating-expanded,.hot-deal-global-btn.is-floating-expanded{width:auto!important;min-width:148px!important;border-radius:999px!important;padding:14px 16px!important;gap:8px!important;}
    .install-app-btn.is-floating-expanded .install-app-label,.wa-float-btn.is-floating-expanded .wa-float-label,.hot-deal-global-btn.is-floating-expanded .hot-deal-global-label{display:inline!important;white-space:nowrap!important;font-size:13px!important;font-weight:900!important;}
  }
</style>
<script id="rl-floating-expand-script">
(function(){
  var selectors = '.install-app-btn,.wa-float-btn,.hot-deal-global-btn';
  function buttons(){ return Array.prototype.slice.call(document.querySelectorAll(selectors)); }
  function closeAll(except){ buttons().forEach(function(btn){ if(btn !== except){ btn.classList.remove('is-floating-expanded'); }}); }
  function isSmall(){ return window.matchMedia && window.matchMedia('(max-width: 480px)').matches; }
  buttons().forEach(function(btn){
    btn.addEventListener('click', function(event){
      if(!isSmall()) return;
      if(!btn.classList.contains('is-floating-expanded')){
        event.preventDefault();
        closeAll(btn);
        btn.classList.add('is-floating-expanded');
      }
    });
  });
  document.addEventListener('click', function(event){
    if(!isSmall()) return;
    if(!event.target.closest(selectors)) closeAll(null);
  });
  window.addEventListener('resize', function(){ if(!isSmall()) closeAll(null); });
})();
</script>

<style id="rl-mobile-one-launcher-style">
  @media(max-width:480px){
    .install-app-btn,.hot-deal-global-btn{right:14px!important;bottom:14px!important;width:52px!important;height:52px!important;padding:14px!important;border-radius:50%!important;opacity:0!important;visibility:hidden!important;pointer-events:none!important;transform:translateY(0) scale(.86)!important;transition:opacity .2s ease,visibility .2s ease,transform .22s ease,bottom .22s ease!important;}
    .install-app-btn.is-floating-menu-open,.hot-deal-global-btn.is-floating-menu-open{opacity:1!important;visibility:visible!important;pointer-events:auto!important;}
    .hot-deal-global-btn.is-floating-menu-open{bottom:76px!important;transform:translateY(0) scale(1)!important;}
    .install-app-btn.is-floating-menu-open{bottom:138px!important;transform:translateY(0) scale(1)!important;}
    .wa-float-btn{right:14px!important;bottom:14px!important;width:56px!important;height:56px!important;padding:0!important;border-radius:50%!important;justify-content:center!important;background:#D4AF37!important;color:#5A0336!important;border:2px solid #5A0336!important;box-shadow:0 10px 24px rgba(212,175,55,.38)!important;}
    .wa-float-btn .wa-float-label{display:none!important;}
    .wa-float-btn .bi-whatsapp{display:none!important;}
    .wa-float-btn::before{content:"\\F479";font-family:"bootstrap-icons"!important;font-size:24px!important;line-height:1!important;color:#5A0336!important;-webkit-text-fill-color:#5A0336!important;}
    .wa-float-btn.is-floating-menu-root{animation:none!important;}
    .wa-float-btn.is-floating-menu-root::after{content:"";position:absolute;inset:-6px;border-radius:50%;border:1px solid rgba(212,175,55,.55);pointer-events:none;}
  }
</style>
<script id="rl-mobile-one-launcher-script">
(function(){
  var root = document.querySelector('.wa-float-btn');
  var items = Array.prototype.slice.call(document.querySelectorAll('.install-app-btn,.hot-deal-global-btn'));
  if(!root || !items.length) return;
  function small(){ return window.matchMedia && window.matchMedia('(max-width:480px)').matches; }
  function close(){ root.classList.remove('is-floating-menu-open'); items.forEach(function(i){ i.classList.remove('is-floating-menu-open'); }); }
  function open(){ root.classList.add('is-floating-menu-open'); root.classList.add('is-floating-menu-root'); items.forEach(function(i){ i.classList.add('is-floating-menu-open'); }); }
  root.classList.add('is-floating-menu-root');
  root.addEventListener('click', function(event){
    if(!small()) return;
    if(!root.classList.contains('is-floating-menu-open')){
      event.preventDefault();
      open();
    }
  });
  document.addEventListener('click', function(event){
    if(!small()) return;
    if(!event.target.closest('.wa-float-btn,.install-app-btn,.hot-deal-global-btn')) close();
  });
  window.addEventListener('resize', function(){ if(!small()) close(); });
})();
</script>

<script id="rl-process-flip-script">
(function(){
  var cards = Array.prototype.slice.call(document.querySelectorAll('.process-flip-card'));
  if(!cards.length) return;
  function closeAll(except){ cards.forEach(function(card){ if(card !== except){ card.classList.remove('is-flipped'); card.setAttribute('aria-expanded','false'); } }); }
  cards.forEach(function(card){
    card.addEventListener('click', function(event){
      event.stopPropagation();
      var open = card.classList.contains('is-flipped');
      closeAll(card);
      card.classList.toggle('is-flipped', !open);
      card.setAttribute('aria-expanded', String(!open));
    });
  });
  document.addEventListener('click', function(event){ if(!event.target.closest('.process-flip-card')) closeAll(null); });
})();
</script>


<style id="rl-floating-yellow-buttons">
  .install-app-btn,
  .hot-deal-global-btn,
  .install-app-btn.is-floating-menu-open,
  .hot-deal-global-btn.is-floating-menu-open,
  .install-app-btn.is-floating-expanded,
  .hot-deal-global-btn.is-floating-expanded {
    background: #D4AF37 !important;
    border: 1.5px solid #5A0336 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    box-shadow: 0 12px 24px rgba(90, 3, 54, .18) !important;
  }

  .install-app-btn *,
  .hot-deal-global-btn *,
  .install-app-btn i,
  .hot-deal-global-btn i,
  .install-app-btn .bi,
  .hot-deal-global-btn .bi {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }

  .install-app-btn:hover,
  .hot-deal-global-btn:hover,
  .install-app-btn:focus-visible,
  .hot-deal-global-btn:focus-visible {
    background: #e2bf42 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
</style>

<style id="rl-services-light-faq-final">
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-item,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-item.rl-motion-item {
    background: #ffffff !important;
    border: 1.5px solid rgba(90, 3, 54, .22) !important;
    box-shadow: 0 14px 30px rgba(90, 3, 54, .10) !important;
    overflow: hidden !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question.collapsed {
    background: #ffffff !important;
    background-image: none !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    border: 0 !important;
    border-bottom: 1px solid rgba(212, 175, 55, .45) !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question:not(.collapsed) {
    background: linear-gradient(135deg, #D4AF37 0%, #e6c857 100%) !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question span,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer-wrap,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer {
    background: #ffffff !important;
    background-image: none !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon {
    background: #5A0336 !important;
    border: 2px solid #D4AF37 !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon::before,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon::after {
    background: #D4AF37 !important;
  }
</style>

<style id="rl-services-gold-faq-final">
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-item,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-item.rl-motion-item {
    background: #D4AF37 !important;
    border: 1.5px solid #5A0336 !important;
    box-shadow: 0 14px 30px rgba(90, 3, 54, .13) !important;
    overflow: hidden !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question.collapsed,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question:not(.collapsed) {
    background: #D4AF37 !important;
    background-image: none !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    border: 0 !important;
    border-bottom: 1px solid rgba(90, 3, 54, .22) !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question span,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer-wrap,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer {
    background: #fff8dd !important;
    background-image: none !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon {
    background: #5A0336 !important;
    border: 2px solid #ffffff !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon::before,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon::after {
    background: #D4AF37 !important;
  }
</style>

<style id="rl-services-faq-question-gold-final">
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-item,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-item.rl-motion-item {
    background: #fff8dd !important;
    border: 1.5px solid #5A0336 !important;
    box-shadow: 0 14px 30px rgba(90, 3, 54, .13) !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question.collapsed,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question:not(.collapsed) {
    background: #D4AF37 !important;
    background-image: none !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    border-bottom: 1px solid rgba(90, 3, 54, .25) !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-question span,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer-wrap,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-answer {
    background: #fff8dd !important;
    background-image: none !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon {
    background: #5A0336 !important;
    border: 2px solid #ffffff !important;
  }

  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon::before,
  body:has(.services-hero) .about-faq-section .faq-wrapper .faq-icon::after {
    background: #D4AF37 !important;
  }
</style>

<style id="rl-faq-gold-absolute-final">
  .about-faq-section .faq-wrapper .faq-item,
  .about-faq-section .faq-wrapper .faq-item.rl-motion-item {
    background: #fff8dd !important;
    border: 1.5px solid #5A0336 !important;
    box-shadow: 0 14px 30px rgba(90, 3, 54, .13) !important;
    overflow: hidden !important;
  }

  .about-faq-section .faq-wrapper .faq-question,
  .about-faq-section .faq-wrapper .faq-question.collapsed,
  .about-faq-section .faq-wrapper .faq-question:not(.collapsed),
  .about-faq-section .faq-wrapper button.faq-question,
  .about-faq-section .faq-wrapper button.faq-question.collapsed,
  .about-faq-section .faq-wrapper button.faq-question:not(.collapsed) {
    background: #D4AF37 !important;
    background-image: none !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    border: 0 !important;
    border-bottom: 1px solid rgba(90, 3, 54, .25) !important;
  }

  .about-faq-section .faq-wrapper .faq-question span,
  .about-faq-section .faq-wrapper .faq-answer {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }

  .about-faq-section .faq-wrapper .faq-answer-wrap,
  .about-faq-section .faq-wrapper .faq-answer {
    background: #fff8dd !important;
    background-image: none !important;
  }

  .about-faq-section .faq-wrapper .faq-icon {
    background: #5A0336 !important;
    border: 2px solid #ffffff !important;
  }

  .about-faq-section .faq-wrapper .faq-icon::before,
  .about-faq-section .faq-wrapper .faq-icon::after {
    background: #D4AF37 !important;
  }
</style>

<style id="install-app-gold-last-word">
  html body .install-app-btn,
  html body button.install-app-btn,
  html body .install-app-btn.is-floating-menu-open,
  html body .install-app-btn.is-floating-expanded {
    background: #D4AF37 !important;
    background-color: #D4AF37 !important;
    background-image: none !important;
    border: 2px solid #5A0336 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  html body .install-app-btn *,
  html body .install-app-btn i,
  html body .install-app-btn .bi,
  html body .install-app-btn .install-app-label {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
</style>
<style id="floating-buttons-gold-final-last">
  html body .install-app-btn,
  html body button.install-app-btn,
  html body .hot-deal-global-btn,
  html body a.hot-deal-global-btn,
  html body .install-app-btn.is-floating-menu-open,
  html body .hot-deal-global-btn.is-floating-menu-open,
  html body .install-app-btn.is-floating-expanded,
  html body .hot-deal-global-btn.is-floating-expanded {
    background: #D4AF37 !important;
    background-color: #D4AF37 !important;
    background-image: none !important;
    border: 2px solid #5A0336 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    box-shadow: 0 10px 22px rgba(212, 175, 55, .35) !important;
  }
  html body .install-app-btn *,
  html body .install-app-btn i,
  html body .install-app-btn .bi,
  html body .install-app-btn .install-app-label,
  html body .hot-deal-global-btn *,
  html body .hot-deal-global-btn i,
  html body .hot-deal-global-btn .bi,
  html body .hot-deal-global-btn .hot-deal-global-label {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  html body .install-app-btn:hover,
  html body .hot-deal-global-btn:hover {
    background: #e2bf42 !important;
    background-color: #e2bf42 !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
</style>
<script id="floating-buttons-gold-runtime-fix">
(function(){
  function paintGold(){
    document.querySelectorAll('.install-app-btn,.hot-deal-global-btn').forEach(function(btn){
      btn.style.setProperty('background', '#D4AF37', 'important');
      btn.style.setProperty('background-color', '#D4AF37', 'important');
      btn.style.setProperty('background-image', 'none', 'important');
      btn.style.setProperty('border', '2px solid #5A0336', 'important');
      btn.style.setProperty('color', '#000000', 'important');
      btn.style.setProperty('-webkit-text-fill-color', '#000000', 'important');
      btn.style.setProperty('box-shadow', '0 10px 22px rgba(212,175,55,.35)', 'important');
      btn.querySelectorAll('*').forEach(function(child){
        child.style.setProperty('color', '#000000', 'important');
        child.style.setProperty('-webkit-text-fill-color', '#000000', 'important');
      });
    });
  }
  paintGold();
  document.addEventListener('DOMContentLoaded', paintGold);
  window.addEventListener('load', paintGold);
  setTimeout(paintGold, 300);
  setTimeout(paintGold, 1200);
})();
</script>








<style id="footer-desktop-clean-map-final">
@media (min-width: 992px) {
  html body .footer-section .footer-grid.footer-redesign {
    grid-template-columns: minmax(320px, 1.18fr) minmax(220px, .82fr) minmax(210px, .72fr) minmax(230px, .78fr) !important;
    gap: 30px !important;
    align-items: start !important;
  }
  html body .footer-section .footer-col-brand,
  html body .footer-section .footer-col-quick,
  html body .footer-section .footer-col-services,
  html body .footer-section .footer-col-info {
    grid-column: auto !important;
  }
  html body .footer-section .footer-col,
  html body .footer-section .footer-col-brand,
  html body .footer-section .footer-col-quick,
  html body .footer-section .footer-col-services,
  html body .footer-section .footer-col-info {
    border: 0 !important;
    outline: 0 !important;
    background: transparent !important;
    background-image: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
  }
  html body .footer-section .footer-col::before,
  html body .footer-section .footer-col::after {
    display: none !important;
    content: none !important;
  }
  html body .footer-section .footer-brand-map {
    display: block !important;
    margin-top: 22px !important;
    padding: 14px !important;
    border: 1px solid rgba(212,175,55,.42) !important;
    border-radius: 16px !important;
    background: rgba(255,255,255,.06) !important;
    box-shadow: 0 16px 32px rgba(31,0,18,.18) !important;
  }
  html body .footer-section .footer-brand-map .footer-map-heading {
    align-items: flex-start !important;
  }
  html body .footer-section .footer-brand-map .footer-title {
    font-size: 15px !important;
    margin-bottom: 0 !important;
  }
  html body .footer-section .footer-brand-map #footer-branches-mapbox {
    height: 230px !important;
    border-radius: 12px !important;
    border: 1px solid rgba(212,175,55,.34) !important;
  }
  html body .footer-section .footer-social {
    justify-content: flex-start !important;
    height: auto !important;
  }
}
@media (max-width: 991px) {
  html body .footer-section .footer-brand-map {
    margin-top: 18px !important;
  }
}
</style>

<style id="footer-link-contrast-final">
html body .footer-section .footer-links a,
html body .footer-section .footer-contact-inline,
html body .footer-section .footer-contact-inline div,
html body .footer-section .footer-text,
html body .footer-section .footer-map-note,
html body .footer-section .footer-map-heading a {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  opacity: 1 !important;
}
html body .footer-section .footer-links a.active,
html body .footer-section .footer-links a:hover,
html body .footer-section .footer-links a:focus {
  background: #d4af37 !important;
  background-color: #d4af37 !important;
  background-image: none !important;
  color: #000000 !important;
  -webkit-text-fill-color: #000000 !important;
  border-radius: 10px !important;
  padding: 6px 10px !important;
  opacity: 1 !important;
}
html body .footer-section .footer-links a.active *,
html body .footer-section .footer-links a:hover *,
html body .footer-section .footer-links a:focus * {
  color: #000000 !important;
  -webkit-text-fill-color: #000000 !important;
}
html body .footer-section .footer-title,
html body .footer-section .footer-title i,
html body .footer-section .footer-contact-inline i {
  color: #f4d96f !important;
  -webkit-text-fill-color: #f4d96f !important;
  opacity: 1 !important;
}
@media (min-width: 992px) {
  html body .footer-section .footer-links a.active,
  html body .footer-section .footer-links a:hover,
  html body .footer-section .footer-links a:focus {
    display: inline-flex !important;
    align-items: center !important;
    min-width: 54px !important;
    min-height: 30px !important;
  }
}
</style>

<style id="rl-whatsapp-green-final">
@media (max-width: 767px) {
  html body .wa-float-btn {
    background: #25d366 !important;
    border-color: #128c4a !important;
    color: #ffffff !important;
    box-shadow: 0 10px 24px rgba(37, 211, 102, .38) !important;
  }
  html body .wa-float-btn i,
  html body .wa-float-btn .wa-float-label {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
  }
}
</style>

<style id="rl-floating-whatsapp-green-final">
/* Floating Chat with us button green - 2026-09-29 */
html body .wa-float-btn {
  background: #25d366 !important;
  background-color: #25d366 !important;
  background-image: none !important;
  border-color: #128c4a !important;
  color: #ffffff !important;
  box-shadow: 0 10px 24px rgba(37, 211, 102, .38) !important;
}
html body .wa-float-btn:hover,
html body .wa-float-btn:focus-visible {
  background: #1faa59 !important;
  background-color: #1faa59 !important;
  border-color: #0d6f3a !important;
  color: #ffffff !important;
}
html body .wa-float-btn i,
html body .wa-float-btn .wa-float-label {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
}
</style>

<style id="rl-footer-gold-black-final">
  .footer-section {
    background: #D4AF37 !important;
    background-color: #D4AF37 !important;
    background-image: none !important;
    color: #000000 !important;
    border-top: 2px solid #8C6A00 !important;
  }
  .footer-section .footer-col,
  .footer-section .footer-text,
  .footer-section .footer-contact-inline,
  .footer-section .footer-contact-inline div,
  .footer-section .footer-title,
  .footer-section .footer-title i,
  .footer-section .footer-map-note,
  .footer-section .footer-bottom,
  .footer-section .footer-bottom p,
  .footer-section .footer-social-title,
  .footer-section .footer-subtitle,
  .footer-section .footer-links a,
  .footer-section .footer-links a:visited,
  .footer-section .footer-location-trigger,
  .footer-section .footer-location-trigger span,
  .footer-section .footer-location-trigger i {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  .footer-section .footer-title { text-shadow: none !important; font-weight: 900 !important; }
  .footer-section .footer-links a { text-decoration-color: rgba(0,0,0,.35) !important; }
  .footer-section .footer-links a:hover,
  .footer-section .footer-links a:focus-visible,
  .footer-section .footer-location-trigger:hover,
  .footer-section .footer-location-trigger:focus-visible {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: rgba(255,255,255,.3) !important;
    border-color: #000000 !important;
  }
  .footer-section .footer-bottom {
    background: rgba(255,255,255,.28) !important;
    border-top: 1px solid rgba(0,0,0,.32) !important;
  }
  .footer-section .footer-bottom-social a {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: rgba(255,255,255,.42) !important;
    border: 1px solid rgba(0,0,0,.4) !important;
    box-shadow: 0 5px 12px rgba(90,3,54,.16) !important;
  }
  .footer-section .footer-bottom-social a:hover,
  .footer-section .footer-bottom-social a:focus-visible {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: #FFFFFF !important;
    border-color: #000000 !important;
  }
  .footer-section .footer-keyword-card,
  .footer-section .footer-info-block,
  .footer-section .footer-branches-map,
  .footer-section #footer-branches-mapbox { border-color: rgba(0,0,0,.3) !important; }
  .footer-section .footer-keyword-card {
    background: rgba(255,255,255,.28) !important;
    box-shadow: 0 8px 18px rgba(90,3,54,.14) !important;
  }
  .footer-section .footer-keyword-card span {
    background: rgba(255,255,255,.62) !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  .footer-section .footer-map-heading a {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
</style>

<style id="rl-footer-gold-contrast-hover-final">
  footer.footer-section,
  footer.footer-section * {
    opacity: 1 !important;
    text-shadow: none !important;
  }
  footer.footer-section .footer-title,
  footer.footer-section .footer-title i,
  footer.footer-section .footer-text,
  footer.footer-section .footer-contact-inline,
  footer.footer-section .footer-contact-inline * ,
  footer.footer-section .footer-map-note,
  footer.footer-section .footer-social-title,
  footer.footer-section .footer-bottom,
  footer.footer-section .footer-bottom p,
  footer.footer-section .footer-subtitle,
  footer.footer-section .footer-links a,
  footer.footer-section .footer-links a:visited,
  footer.footer-section .footer-location-trigger,
  footer.footer-section .footer-location-trigger * {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  footer.footer-section .footer-title {
    font-weight: 900 !important;
    letter-spacing: .02em !important;
  }
  footer.footer-section .footer-links li::marker { color: #000000 !important; }
  footer.footer-section .footer-links a {
    display: inline-block !important;
    border-radius: 7px !important;
    padding: 3px 6px !important;
    margin: -3px -6px !important;
    transition: color .18s ease, background-color .18s ease, transform .18s ease !important;
  }
  footer.footer-section .footer-links a:hover,
  footer.footer-section .footer-links a:focus-visible,
  footer.footer-section .footer-location-trigger:hover,
  footer.footer-section .footer-location-trigger:focus-visible {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: #FFFFFF !important;
    text-decoration: none !important;
    transform: translateX(3px) !important;
    outline: 2px solid rgba(0,0,0,.25) !important;
    outline-offset: 1px !important;
  }
  footer.footer-section .footer-map-heading a,
  footer.footer-section .footer-map-heading a:hover,
  footer.footer-section .footer-map-heading a:focus-visible {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
  footer.footer-section .footer-bottom-social a {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: rgba(255,255,255,.55) !important;
    border-color: rgba(0,0,0,.46) !important;
  }
  footer.footer-section .footer-bottom-social a:hover,
  footer.footer-section .footer-bottom-social a:focus-visible {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: #FFFFFF !important;
    border-color: #000000 !important;
    transform: translateY(-3px) scale(1.04) !important;
  }
  footer.footer-section .footer-keyword-card span {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    background: rgba(255,255,255,.7) !important;
  }
</style>

<style id="rl-footer-champagne-unified-final">
  footer.footer-section {
    background: linear-gradient(135deg, #F4E7B0 0%, #EBCF6A 48%, #DDB842 100%) !important;
    background-color: #EBCF6A !important;
    background-image: linear-gradient(135deg, #F4E7B0 0%, #EBCF6A 48%, #DDB842 100%) !important;
    color: #17130B !important;
    border-top: 2px solid #9A7410 !important;
  }
  footer.footer-section .footer-logo {
    display: inline-flex !important;
    padding: 8px 14px !important;
    border-radius: 12px !important;
    background: rgba(255,255,255,.78) !important;
    border: 1px solid rgba(90,3,54,.22) !important;
  }
  footer.footer-section * {
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    text-shadow: none !important;
  }
  footer.footer-section .footer-title,
  footer.footer-section .footer-title i,
  footer.footer-section .footer-text,
  footer.footer-section .footer-contact-inline,
  footer.footer-section .footer-contact-inline *,
  footer.footer-section .footer-map-note,
  footer.footer-section .footer-social-title,
  footer.footer-section .footer-subtitle,
  footer.footer-section .footer-bottom,
  footer.footer-section .footer-bottom *,
  footer.footer-section .footer-links a,
  footer.footer-section .footer-links a:visited,
  footer.footer-section .footer-location-trigger,
  footer.footer-section .footer-location-trigger * {
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    opacity: 1 !important;
  }
  footer.footer-section .footer-links a,
  footer.footer-section .footer-location-trigger {
    border-radius: 7px !important;
    transition: background-color .18s ease, transform .18s ease !important;
  }
  footer.footer-section .footer-links a:hover,
  footer.footer-section .footer-links a:focus-visible,
  footer.footer-section .footer-location-trigger:hover,
  footer.footer-section .footer-location-trigger:focus-visible {
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    background: rgba(255,255,255,.72) !important;
    text-decoration: none !important;
    transform: translateX(3px) !important;
  }
  footer.footer-section .footer-bottom {
    background: rgba(255,255,255,.3) !important;
    border-top: 1px solid rgba(90,3,54,.28) !important;
  }
  footer.footer-section .footer-bottom-social a {
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    background: rgba(255,255,255,.62) !important;
    border: 1px solid rgba(90,3,54,.38) !important;
  }
  footer.footer-section .footer-bottom-social a:hover,
  footer.footer-section .footer-bottom-social a:focus-visible {
    background: #FFFFFF !important;
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    border-color: #5A0336 !important;
  }
  footer.footer-section .footer-keyword-card,
  footer.footer-section .footer-info-block,
  footer.footer-section .footer-branches-map {
    border-color: rgba(90,3,54,.25) !important;
  }
  footer.footer-section .footer-keyword-card {
    background: rgba(255,255,255,.28) !important;
  }
  footer.footer-section .footer-keyword-card span {
    background: rgba(255,255,255,.72) !important;
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
  }
</style>

<style id="rl-footer-match-promo-card-background">
  footer.footer-section {
    background-color: #FFF9E8 !important;
    background-image:
      radial-gradient(circle at 88% 18%, rgba(212,175,55,.22) 0 12%, transparent 34%),
      radial-gradient(circle at 12% 92%, rgba(212,175,55,.12) 0 10%, transparent 32%),
      linear-gradient(135deg, #FFFFFF 0%, #FFF9E8 58%, #F7E7A8 100%) !important;
    color: #000000 !important;
    border-top: 1.5px solid #D4AF37 !important;
  }
  footer.footer-section .footer-bottom {
    background: rgba(255,255,255,.38) !important;
  }
</style>

<style id="rl-footer-force-black-text-final">
  footer.footer-section,
  footer.footer-section *:not(img):not(svg):not(path) {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    text-shadow: none !important;
    opacity: 1 !important;
  }
  footer.footer-section a,
  footer.footer-section a:visited,
  footer.footer-section button,
  footer.footer-section button span,
  footer.footer-section button i,
  footer.footer-section h1,
  footer.footer-section h2,
  footer.footer-section h3,
  footer.footer-section h4,
  footer.footer-section h5,
  footer.footer-section p,
  footer.footer-section li,
  footer.footer-section span,
  footer.footer-section strong,
  footer.footer-section small,
  footer.footer-section i {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
</style>

<style id="rl-footer-match-service-box-style-final">
  footer.footer-section {
    background-color: #FFF8E7 !important;
    background-image:
      radial-gradient(circle at 90% 18%, rgba(230,211,154,.55) 0 14%, transparent 35%),
      radial-gradient(circle at 12% 86%, rgba(212,175,55,.14) 0 12%, transparent 34%),
      linear-gradient(135deg, #FFFFFF 0%, #FFF8E7 54%, #E6D39A 100%) !important;
    border-top: 1.5px solid #B8953B !important;
    color: #000000 !important;
  }
  footer.footer-section *:not(img):not(svg):not(path),
  footer.footer-section h1,
  footer.footer-section h2,
  footer.footer-section h3,
  footer.footer-section h4,
  footer.footer-section h5,
  footer.footer-section p,
  footer.footer-section li,
  footer.footer-section a,
  footer.footer-section a:visited,
  footer.footer-section span,
  footer.footer-section strong,
  footer.footer-section small,
  footer.footer-section i,
  footer.footer-section button {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    text-shadow: none !important;
    opacity: 1 !important;
  }
  footer.footer-section .footer-bottom {
    background: rgba(255,255,255,.42) !important;
    border-top: 1px solid rgba(141,107,25,.3) !important;
  }
  footer.footer-section .footer-bottom-social a {
    background: rgba(255,255,255,.68) !important;
    border-color: rgba(141,107,25,.48) !important;
  }
  footer.footer-section .footer-links a:hover,
  footer.footer-section .footer-links a:focus-visible,
  footer.footer-section .footer-location-trigger:hover,
  footer.footer-section .footer-location-trigger:focus-visible,
  footer.footer-section .footer-bottom-social a:hover,
  footer.footer-section .footer-bottom-social a:focus-visible {
    background: #FFFFFF !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
  }
</style>

<style id="rl-footer-rendered-black-final">
  html body footer.footer-section .footer-text,
  html body footer.footer-section .footer-contact-inline,
  html body footer.footer-section .footer-contact-inline div,
  html body footer.footer-section .footer-contact-inline i,
  html body footer.footer-section .footer-title,
  html body footer.footer-section .footer-title i,
  html body footer.footer-section .footer-map-heading a,
  html body footer.footer-section .footer-map-note,
  html body footer.footer-section .footer-links,
  html body footer.footer-section .footer-links li,
  html body footer.footer-section .footer-links li a,
  html body footer.footer-section .footer-links li a:visited,
  html body footer.footer-section .footer-social-title,
  html body footer.footer-section .footer-bottom p {
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    opacity: 1 !important;
    text-shadow: none !important;
  }
</style>

<style id="rl-branch-call-reference-style">
  @media (max-width: 700px) {
    html body .branch-call-dialog {
      width: min(430px, calc(100vw - 8px)) !important;
      max-height: 86vh !important;
      border-radius: 16px 16px 0 0 !important;
    }
    html body .branch-call-header {
      padding: 10px 12px !important;
    }
    html body .branch-call-header h2 {
      font-size: 12px !important;
    }
    html body .branch-call-close {
      width: 28px !important;
      height: 28px !important;
    }
    html body .branch-call-list {
      max-height: calc(86vh - 50px) !important;
    }
    html body .branch-call-row {
      min-height: 39px !important;
      padding: 7px 10px !important;
      gap: 8px !important;
    }
    html body .branch-call-row strong {
      font-size: 10.5px !important;
    }
    html body .branch-call-row span {
      margin-top: 1px !important;
      font-size: 9px !important;
    }
    html body .branch-call-row a {
      padding: 5px 8px !important;
      font-size: 9px !important;
      background: #15803d !important;
      border-radius: 999px !important;
    }
  }
</style>

<style id="rl-branch-call-close-fix">
  html body .branch-call-dialog {
    z-index: 2 !important;
  }
  html body .branch-call-header,
  html body .branch-call-close {
    position: relative !important;
    z-index: 3 !important;
  }
  html body .branch-call-close {
    pointer-events: auto !important;
    touch-action: manipulation !important;
    cursor: pointer !important;
  }
  html body .branch-call-modal-backdrop {
    z-index: 1 !important;
    pointer-events: auto !important;
  }
</style>
<script<?php echo rl_csp_nonce_attr(); ?> id="rl-branch-call-close-fix-script">
(function () {
  var modal = document.getElementById('branchCallModal');
  if (!modal) return;
  var close = function (event) {
    if (event) {
      event.preventDefault();
      event.stopPropagation();
    }
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.documentElement.classList.remove('branch-call-open');
  };
  modal.querySelectorAll('[data-branch-call-close]').forEach(function (element) {
    element.addEventListener('click', close, true);
    element.addEventListener('pointerup', close, true);
  });
  modal.addEventListener('pointerdown', function (event) {
    if (event.target.closest('[data-branch-call-close]')) {
      event.preventDefault();
    }
  }, true);
})();
</script>

<style id="rl-footer-all-link-buttons">
  html body footer.footer-section .footer-links a {
    display: flex !important;
    align-items: center !important;
    min-height: 38px !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 8px 11px !important;
    border: 1.5px solid #D4AF37 !important;
    border-radius: 9px !important;
    background: rgba(255,255,255,.08) !important;
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    text-decoration: none !important;
    transform: none !important;
  }
  html body footer.footer-section .footer-links a:hover,
  html body footer.footer-section .footer-links a:focus-visible,
  html body footer.footer-section .footer-links a.active {
    border-color: #8A6410 !important;
    background: #D4AF37 !important;
    color: #17130B !important;
    -webkit-text-fill-color: #17130B !important;
    transform: translateY(-1px) !important;
  }
  html body footer.footer-section .footer-col-quick .footer-links a {
    justify-content: center !important;
  }
</style>

<style id="rl-footer-left-align">
  html body footer.footer-section .footer-links a,
  html body footer.footer-section .footer-col-quick .footer-links a {
    justify-content: flex-start !important;
    text-align: left !important;
  }
</style>

<style id="rl-mobile-contact-no-bottom-gap">
  @media (max-width: 700px) {
    html body {
      padding-bottom: 40px !important;
    }
    html body .mobile-contact-bar {
      min-height: 0 !important;
      height: 40px !important;
      padding: 4px 6px 4px !important;
      gap: 4px !important;
      align-items: stretch !important;
    }
    html body .mobile-contact-bar a {
      min-height: 32px !important;
      height: 32px !important;
      margin: 0 !important;
      padding: 3px 3px !important;
    }
  }
</style>

<style id="rl-mobile-hide-duplicate-whatsapp">
  @media (max-width: 700px) {
    html body .wa-float-btn {
      display: none !important;
    }
  }
</style>


<style id="rl-footer-map-popup-buttons-final">
  .footer-section .footer-map-popup {
    min-width: 0 !important;
    max-width: 238px !important;
    box-sizing: border-box !important;
  }
  .footer-section .footer-map-popup-actions {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 5px !important;
    width: 100% !important;
    margin-top: 10px !important;
  }
  .footer-section .footer-map-popup-actions a {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 0 !important;
    min-height: 34px !important;
    padding: 5px 3px !important;
    box-sizing: border-box !important;
    border: 1px solid #d4af37 !important;
    border-radius: 6px !important;
    background: #d4af37 !important;
    color: #2a1020 !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    line-height: 1.1 !important;
    text-align: center !important;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    text-decoration: none !important;
  }
  .footer-section .footer-map-popup-actions a.is-call {
    background: #20c968 !important;
    border-color: #15994b !important;
    color: #061b0e !important;
  }
  .footer-section .footer-map-popup-actions a.is-whatsapp {
    background: #20c968 !important;
    border-color: #15994b !important;
    color: #061b0e !important;
  }
  .footer-section .footer-map-popup-actions a:hover,
  .footer-section .footer-map-popup-actions a:focus-visible {
    filter: brightness(.96) !important;
    transform: translateY(-1px) !important;
  }
  @media (max-width: 600px) {
    .footer-section .leaflet-popup-content {
      margin: 9px 10px !important;
    }
    .footer-section .footer-map-popup {
      width: 100% !important;
      max-width: 218px !important;
    }
    .footer-section .footer-map-popup-actions a {
      min-height: 32px !important;
      font-size: 9px !important;
      padding: 4px 2px !important;
    }
  }
</style>


<style id="rl-footer-light-maroon-map-final">
  .footer-section .footer-brand-map {
    background: #ead8e2 !important;
    border-color: #b87998 !important;
    box-shadow: 0 12px 26px rgba(90, 3, 54, .12) !important;
  }
  .footer-section .footer-brand-map .footer-title,
  .footer-section .footer-brand-map .footer-title i,
  .footer-section .footer-brand-map .footer-map-note {
    color: #5a0336 !important;
    -webkit-text-fill-color: #5a0336 !important;
  }
  .footer-section .footer-brand-map #footer-branches-mapbox {
    border-color: #b87998 !important;
  }
</style>

<style id="rl-mobile-google-links-layout-fix">
@media (max-width: 767px) {
  html body footer.footer-section .footer-contact-inline .footer-google-links {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 7px !important;
    width: 100% !important;
    min-width: 0 !important;
    margin-top: 8px !important;
  }
  html body footer.footer-section .footer-contact-inline .footer-google-links a {
    display: block !important;
    width: auto !important;
    max-width: 100% !important;
    min-width: 0 !important;
    white-space: nowrap !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
    text-align: center !important;
  }
  html body footer.footer-section .footer-contact-inline .footer-google-links > span {
    display: none !important;
  }
}
</style>
