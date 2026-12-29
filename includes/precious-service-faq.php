<?php
$preciousFaqSets = [
  'gold' => ['Cash for Gold FAQs', 'Important information before bringing gold for testing and valuation', [
    ['Is gold testing free?', 'Standard XRF surface testing and valuation are free, with no obligation to accept an offer.'],
    ['Can I sell broken or damaged gold?', 'Yes. Eligible rings, chains, bangles and other gold items may still have value based mainly on assessed purity and payable gold weight.'],
    ['How is the offer calculated?', 'The evaluator considers assessed purity, payable gold weight and the applicable buying rate. Stones and non-gold parts may be excluded.'],
    ['Is the website estimate final?', 'No. A final quotation requires physical inspection, testing and weighing at a participating Ran Lanka branch.'],
    ['What should I bring?', 'Bring the items securely, valid identification and any supporting documents available for coins, bars or higher-value pieces.'],
  ]],
  'diamond' => ['Diamond Selling FAQs', 'Every diamond is different, so eligibility and value require an in-person assessment', [
    ['What diamond items can be assessed?', 'Eligible loose stones, diamond rings, earrings, necklaces and gem-set jewellery can be reviewed after branch availability is confirmed.'],
    ['What affects a diamond valuation?', 'Relevant factors may include whether the stone is natural, carat weight, cut, colour, clarity, condition, setting, documentation and current demand.'],
    ['Do I need a certificate?', 'Bring any grading report, receipt or certificate you have. An item may still be reviewed without paperwork, but verification requirements can differ.'],
    ['Is the initial assessment an offer?', 'No. A purchase offer is made only after the item has been physically examined and its eligibility has been confirmed.'],
    ['Should I call before visiting?', 'Yes. Call 0114 544 644 first to confirm that diamond assessment is available at your preferred branch.'],
  ]],
  'silver' => ['Cash for Silver FAQs', 'Silver prices and eligibility depend on the item, purity, weight and branch availability', [
    ['What silver items can be assessed?', 'Eligible silver jewellery, coins, bars and scrap pieces may be assessed after the branch confirms availability.'],
    ['How is silver value determined?', 'The assessment considers tested purity, payable weight, item condition where relevant and the applicable silver buying rate.'],
    ['Are stones included in payable weight?', 'Stones and non-silver components may be excluded from payable metal weight after inspection.'],
    ['Are online silver rates final?', 'No. Published or estimated rates are guidance only; the final quotation follows physical testing and weighing.'],
    ['What should I bring?', 'Bring the silver securely, valid identification and any receipts, certificates or assay documents available.'],
  ]],
  'brand-watches' => ['Luxury Watch Selling FAQs', 'Luxury-watch assessment considers more than the brand name alone', [
    ['Which watches can be assessed?', 'Selected premium mechanical, automatic, vintage and precious-metal watches may be considered after eligibility is confirmed.'],
    ['What affects a watch valuation?', 'Brand, model, reference, authenticity, condition, movement, service history, materials, accessories, documentation and market demand can affect value.'],
    ['Do I need the original box and papers?', 'Bring them if available because they can support verification. The team will explain what is required if documents are missing.'],
    ['Can a damaged watch still have value?', 'Possibly. Eligibility and potential value depend on authenticity, model, materials, condition and the extent of any damage.'],
    ['Is there an obligation to sell?', 'No. You can review the completed assessment and offer before deciding whether to proceed.'],
  ]],
];
$preciousFaq = $preciousFaqSets[$currentScript] ?? null;
?>
<?php if ($preciousFaq): ?>
<script type="application/ld+json"<?php echo function_exists('rl_csp_nonce_attr') ? rl_csp_nonce_attr() : ''; ?>><?php echo json_encode([
  '@context' => 'https://schema.org',
  '@type' => 'FAQPage',
  'mainEntity' => array_map(static function (array $item): array {
    return ['@type' => 'Question', 'name' => $item[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]]];
  }, $preciousFaq[2]),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<section class="pp-section pp-faq-section" aria-labelledby="preciousFaqTitle">
  <div class="container">
    <div class="section-title text-center"><span class="pp-kicker">Helpful Answers</span><h2 id="preciousFaqTitle"><?php echo rl_h($preciousFaq[0]); ?></h2><p><?php echo rl_h($preciousFaq[1]); ?>.</p></div>
    <div class="pp-faq-grid">
      <?php foreach ($preciousFaq[2] as $index => $item): ?>
        <details<?php echo $index === 0 ? ' open' : ''; ?>><summary><?php echo rl_h($item[0]); ?></summary><p><?php echo rl_h($item[1]); ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
