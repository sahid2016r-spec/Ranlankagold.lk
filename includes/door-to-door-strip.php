<?php
require_once __DIR__ . '/app.php';
$doorSettings = rl_site_settings();
$doorPhone = (string) ($doorSettings['phone_primary'] ?? '0114 544 644');
$doorWhatsApp = (string) ($doorSettings['whatsapp_number'] ?? $doorPhone);
?>
<section class="door-service-strip" aria-labelledby="doorServiceStripTitle">
  <div class="container">
    <div class="door-service-strip-card">
      <div class="door-service-strip-icon" aria-hidden="true"><i class="bi bi-house-heart"></i></div>
      <div class="door-service-strip-copy">
        <span class="door-service-strip-kicker">Door to Door Service</span>
        <h2 id="doorServiceStripTitle">Gold, diamond, silver and watch support at your doorstep</h2>
        <p>Call Ran Lanka to request door-to-door service guidance. Our team will confirm eligibility, location availability, required documents and the safest next step before any visit.</p>
      </div>
      <div class="door-service-strip-actions">
        <a class="btn door-service-btn" href="door-to-door-service">Explore door-to-door gold service</a>
        <a class="btn door-service-btn door-service-btn-outline" href="<?php echo rl_h(rl_whatsapp_link($doorWhatsApp, 'I want to ask about Ran Lanka door to door service.')); ?>" target="_blank" rel="noopener">WhatsApp</a>
      </div>
    </div>
  </div>
</section>