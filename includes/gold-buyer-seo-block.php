<?php
$rlSeoCurrentPage = strtolower((string) pathinfo((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PATHINFO_FILENAME));
$rlSeoBranchName = '';

if (function_exists('rl_branch_directory')) {
  $rlSeoBranches = rl_branch_directory();
  if (isset($rlSeoBranches[$rlSeoCurrentPage]['name'])) {
    $rlSeoBranchName = (string) $rlSeoBranches[$rlSeoCurrentPage]['name'];
    $rlSeoBranchName = trim((string) preg_replace('/^Ran Lanka\s+/i', '', $rlSeoBranchName));
    $rlSeoBranchName = trim((string) preg_replace('/\s+Branch$/i', '', $rlSeoBranchName));
  }
}

$rlSeoIsBranch = $rlSeoBranchName !== '';
$rlSeoTitle = $rlSeoIsBranch
  ? 'Gold Selling Service in ' . $rlSeoBranchName
  : 'How Our Gold Selling Service Works';
$rlSeoIntro = $rlSeoIsBranch
  ? 'At our ' . $rlSeoBranchName . ' branch, the team weighs and tests each item, explains the applicable rate, and presents an offer before you decide whether to sell.'
  : 'Ran Lanka assesses eligible gold items in person. We explain the tested purity, measured weight, applicable rate, and offered amount before completing any transaction.';
$rlSeoBody = $rlSeoIsBranch
  ? 'Bring a valid ID and the item to the branch. Acceptance and payment are subject to verification and company procedures.'
  : 'Visit the branches page for verified addresses, telephone numbers, opening information, and map directions.';
?>

<section class="site-gold-buyer-seo-section" aria-labelledby="siteGoldBuyerSeoTitle">
  <div class="container">
    <div class="site-gold-buyer-seo-box">
      <div>
        <span class="site-gold-buyer-kicker">Gold Buyer Service</span>
        <h2 id="siteGoldBuyerSeoTitle"><?php echo rl_h($rlSeoTitle); ?></h2>
        <p><?php echo rl_h($rlSeoIntro); ?></p>
        <p><?php echo rl_h($rlSeoBody); ?></p>
      </div>
      <div class="site-gold-buyer-seo-links">
        <a href="gold-buying">Gold Buying Process</a>
        <a href="branches">Branch Locations</a>
        <a href="gold-price-today">Published Gold Rates</a>
        <a href="contact">Contact Ran Lanka</a>
      </div>
    </div>
  </div>
</section>
