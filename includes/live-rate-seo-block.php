<?php
$rateSeoArea = trim((string) ($rateSeoArea ?? 'Sri Lanka'));
$rateSeoRates = function_exists('rl_gold_rates') ? rl_gold_rates() : [];
$rateSeoDefaults = [
    24 => ['buying_rate' => 372000, 'selling_rate' => 392000],
    22 => ['buying_rate' => 340752, 'selling_rate' => 359072],
];
$rateSeo24 = !empty($rateSeoRates[24]['buying_rate']) ? $rateSeoRates[24] : $rateSeoDefaults[24];
$rateSeo22 = !empty($rateSeoRates[22]['buying_rate']) ? $rateSeoRates[22] : $rateSeoDefaults[22];
$rateSeoUpdated = function_exists('rl_latest_gold_rate_updated_at') ? rl_latest_gold_rate_updated_at() : null;
$rateSeoUpdatedLabel = $rateSeoUpdated ? date('F j, Y g:i A', strtotime((string) $rateSeoUpdated)) : date('F j, Y g:i A');
if (!function_exists('rl_live_rate_seo_fmt')) {
    function rl_live_rate_seo_fmt($value): string { return number_format((float) $value, 0); }
}
?>
<section class="live-rate-seo-section" aria-label="Live gold rate today guidance">
  <div class="container">
    <div class="live-rate-seo-box">
      <div class="live-rate-seo-copy">
        <span class="live-rate-seo-eyebrow">Live gold rate today</span>
        <h2>Today Gold Rate Guidance for Sell Gold and Buy Gold in <?php echo rl_h($rateSeoArea); ?></h2>
        <p>Check the live gold rate today before you sell gold, buy gold, value old gold, value broken gold jewellery, or request cash for gold. Ran Lanka uses current gold buying rate and gold selling rate guidance with XRF testing, digital weighing and transparent valuation before a final branch quotation.</p>
        <p>Customers searching for 24K gold rate today, 22K gold rate today, 916 gold rate, gold buyer near me, sell gold near me, cash for gold, old gold buyer or broken gold buyer can contact Ran Lanka before visiting for current-rate guidance and branch support.</p>
      </div>
      <div class="live-rate-seo-rates">
        <div><span>24K buying</span><strong>LKR <?php echo rl_live_rate_seo_fmt($rateSeo24['buying_rate']); ?> / 8g</strong></div>
        <div><span>22K buying</span><strong>LKR <?php echo rl_live_rate_seo_fmt($rateSeo22['buying_rate']); ?> / 8g</strong></div>
        <small>Updated <?php echo rl_h($rateSeoUpdatedLabel); ?>. Final offer depends on physical testing, purity, payable weight and branch confirmation.</small>
        <a href="gold-price-today" class="btn btn-brand">View Full Gold Rate</a>
      </div>
    </div>
  </div>
</section>
