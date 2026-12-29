<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('view_reports');

$pageTitle = 'Reports';
$pageSubtitle = 'Lead trends, traffic metrics, and tracked button activity.';
$activeMenu = 'reports';

$range = (string) ($_GET['range'] ?? 'month');
$rangeOptions = [
    'day' => ['days' => 30, 'group' => 'day', 'bucket' => 'Day', 'label' => 'Last 30 Days'],
    'week' => ['days' => 84, 'group' => 'week', 'bucket' => 'Week', 'label' => 'Last 12 Weeks'],
    'month' => ['days' => 365, 'group' => 'month', 'bucket' => 'Month', 'label' => 'Last 12 Months'],
];
if (!isset($rangeOptions[$range])) {
    $range = 'month';
}

$currentRange = $rangeOptions[$range];
$daysWindow = (int) $currentRange['days'];
$groupBy = (string) $currentRange['group'];
$bucketLabel = (string) $currentRange['bucket'];
$windowLabel = (string) $currentRange['label'];

$overview = rl_reports_overview($daysWindow, $groupBy);
$socialClicks = rl_reports_social_clicks($daysWindow, $groupBy);

$buttonLabels = [
    'facebook_follow' => 'Facebook Follow',
    'facebook_share' => 'Facebook Share',
    'whatsapp_channel' => 'WhatsApp Channel',
    'whatsapp_chat' => 'WhatsApp Chat Now',
    'whatsapp_float' => 'WhatsApp Float Button',
    'whatsapp_social' => 'WhatsApp Social Icon',
];

$totalFbClicks = 0;
$totalWaClicks = 0;
foreach ($socialClicks['totals'] as $row) {
    if (strpos((string) $row['button'], 'facebook_') === 0) {
        $totalFbClicks += (int) $row['total'];
    }
    if (strpos((string) $row['button'], 'whatsapp_') === 0) {
        $totalWaClicks += (int) $row['total'];
    }
}

$totalMessages = array_sum(array_column($overview['messagesByPeriod'], 'total'));
$totalViews = array_sum(array_column($overview['viewsByPeriod'], 'total'));
$totalSocialClicks = array_sum(array_column($socialClicks['totals'], 'total'));
$totalTrackedRequests = array_sum(array_column($overview['inquiriesByPeriod'], 'total'));
$totalBranchFeedback = array_sum(array_column($overview['feedbackByPeriod'], 'total'));

$conversionFunnel = rl_reports_conversion_funnel($daysWindow);

$leadsLabels = json_encode(array_column($overview['messagesByPeriod'], 'period_key'));
$leadsData = json_encode(array_column($overview['messagesByPeriod'], 'total'));
$viewsLabels = json_encode(array_column($overview['viewsByPeriod'], 'period_key'));
$viewsData = json_encode(array_column($overview['viewsByPeriod'], 'total'));
$topPageLabels = json_encode(array_column($overview['topPages'], 'page_slug'));
$topPageData = json_encode(array_column($overview['topPages'], 'total'));
$socialTotalLabels = json_encode(array_map(function ($row) use ($buttonLabels) {
    $key = (string) $row['button'];
    return isset($buttonLabels[$key]) ? $buttonLabels[$key] : $key;
}, $socialClicks['totals']));
$socialTotalData = json_encode(array_column($socialClicks['totals'], 'total'));
$socialPeriodLabels = json_encode(array_column($socialClicks['byPeriod'], 'period_key'));
$socialPeriodData = json_encode(array_column($socialClicks['byPeriod'], 'total'));
$socialBarColors = json_encode(array_map(function ($row) {
    return strpos((string) $row['button'], 'facebook_') === 0 ? '#1877f2' : '#25d366';
}, $socialClicks['totals']));

require __DIR__ . '/partials/top.php';
?>

<section class="admin-section-card mb-4">
  <div class="admin-section-head d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h2>Report Range</h2>
      <p>Switch between day-wise, week-wise, and month-wise analytics.</p>
    </div>
    <div class="btn-group" role="group" aria-label="Report range">
      <a href="reports.php?range=day" class="btn btn-sm <?php echo $range === 'day' ? 'btn-primary' : 'btn-outline-primary'; ?>">Day Wise</a>
      <a href="reports.php?range=week" class="btn btn-sm <?php echo $range === 'week' ? 'btn-primary' : 'btn-outline-primary'; ?>">Week Wise</a>
      <a href="reports.php?range=month" class="btn btn-sm <?php echo $range === 'month' ? 'btn-primary' : 'btn-outline-primary'; ?>">Month Wise</a>
    </div>
  </div>
</section>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-envelope"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalMessages; ?></div>
        <div class="admin-stat-label">Leads (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-eye"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalViews; ?></div>
        <div class="admin-stat-label">Page Views (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-cursor"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalSocialClicks; ?></div>
        <div class="admin-stat-label">Tracked Clicks (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-calendar3"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo count($overview['messagesByPeriod']); ?></div>
        <div class="admin-stat-label">Active <?php echo rl_h($bucketLabel); ?>s</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-search"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalTrackedRequests; ?></div>
        <div class="admin-stat-label">Tracked Requests (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-chat-square-text"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalBranchFeedback; ?></div>
        <div class="admin-stat-label">Branch Feedback (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
</div>

<!-- Conversion Funnel -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Conversion Funnel (<?php echo rl_h($windowLabel); ?>)</h2>
    <p>Drop-off at each stage from raw traffic to completed inquiries.</p>
  </div>
  <?php
    $funnelStages = ['Page Views', 'CTA Clicks', 'Leads', 'Inquiries Tracked', 'Completed'];
    $funnelCounts = [
        (int) ($conversionFunnel['page_views'] ?? $totalViews),
        (int) ($conversionFunnel['cta_clicks'] ?? $totalSocialClicks),
        (int) ($conversionFunnel['leads'] ?? $totalMessages),
        (int) ($conversionFunnel['inquiries'] ?? $totalTrackedRequests),
        (int) ($conversionFunnel['completed'] ?? 0),
    ];
    $funnelMax = max(1, $funnelCounts[0]);
  ?>
  <div class="row g-2">
    <?php foreach ($funnelStages as $idx => $stageName): ?>
      <?php
        $count = $funnelCounts[$idx];
        $pct   = round($count / $funnelMax * 100);
        $dropPct = $idx > 0 && $funnelCounts[$idx - 1] > 0
          ? round((1 - $count / max(1, $funnelCounts[$idx - 1])) * 100)
          : 0;
        $barColors = ['bg-primary', 'bg-info', 'bg-success', 'bg-warning', 'bg-secondary'];
      ?>
      <div class="col-12">
        <div class="d-flex align-items-center gap-3">
          <div style="width:140px;flex-shrink:0;" class="small text-end">
            <strong><?php echo rl_h($stageName); ?></strong><br>
            <span class="text-muted"><?php echo number_format($count); ?></span>
          </div>
          <div class="flex-grow-1">
            <div class="progress" style="height:26px;">
              <div class="progress-bar <?php echo $barColors[$idx]; ?>"
                   style="width:<?php echo $pct; ?>%;font-size:0.8rem;line-height:26px;">
                <?php echo $pct; ?>%
              </div>
            </div>
          </div>
          <?php if ($idx > 0 && $dropPct > 0): ?>
            <div class="small text-danger" style="width:70px;">-<?php echo $dropPct; ?>% drop</div>
          <?php else: ?>
            <div style="width:70px;"></div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head"><h2><?php echo rl_h($bucketLabel); ?>-wise Leads (<?php echo rl_h($windowLabel); ?>)</h2></div>
      <?php if ($overview['messagesByPeriod']): ?>
        <canvas id="leadsChart" height="220"></canvas>
      <?php else: ?>
        <p class="text-muted">No lead data yet. Data appears once visitors submit the contact form.</p>
      <?php endif; ?>
    </section>
  </div>
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head"><h2><?php echo rl_h($bucketLabel); ?>-wise Page Views (<?php echo rl_h($windowLabel); ?>)</h2></div>
      <?php if ($overview['viewsByPeriod']): ?>
        <canvas id="viewsChart" height="220"></canvas>
      <?php else: ?>
        <p class="text-muted">No page view data yet. Data appears after visitors browse public pages.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head"><h2>Top Pages (<?php echo rl_h($windowLabel); ?>)</h2></div>
      <?php if ($overview['topPages']): ?>
        <canvas id="topPagesChart" height="220"></canvas>
      <?php else: ?>
        <p class="text-muted">No page-view rankings yet.</p>
      <?php endif; ?>
    </section>
  </div>
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head"><h2>Top Pages Detail</h2></div>
      <div class="table-responsive">
        <table class="table admin-table align-middle">
          <thead><tr><th>#</th><th>Page</th><th>Views</th></tr></thead>
          <tbody>
            <?php if (!$overview['topPages']): ?>
              <tr><td colspan="3">No data yet.</td></tr>
            <?php else: ?>
              <?php foreach ($overview['topPages'] as $i => $row): ?>
                <tr>
                  <td><?php echo $i + 1; ?></td>
                  <td><?php echo rl_h((string) $row['page_slug']); ?></td>
                  <td><?php echo (int) $row['total']; ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-facebook" style="color:#1877f2"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalFbClicks; ?></div>
        <div class="admin-stat-label">Facebook Clicks (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="admin-stat-card">
      <div class="admin-stat-icon"><i class="bi bi-whatsapp" style="color:#25d366"></i></div>
      <div class="admin-stat-body">
        <div class="admin-stat-value"><?php echo (int) $totalWaClicks; ?></div>
        <div class="admin-stat-label">WhatsApp Clicks (<?php echo rl_h($windowLabel); ?>)</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head"><h2><?php echo rl_h($bucketLabel); ?>-wise Tracked Clicks</h2></div>
      <?php if ($socialClicks['byPeriod']): ?>
        <canvas id="socialTrendChart" height="220"></canvas>
      <?php else: ?>
        <p class="text-muted">No tracked click trend data yet.</p>
      <?php endif; ?>
    </section>
  </div>
  <div class="col-md-6">
    <section class="admin-section-card h-100">
      <div class="admin-section-head"><h2>Tracked Button Breakdown</h2></div>
      <?php if ($socialClicks['totals']): ?>
        <canvas id="socialTotalsChart" height="220"></canvas>
      <?php else: ?>
        <p class="text-muted">No tracked social button clicks yet.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-12">
    <section class="admin-section-card">
      <div class="admin-section-head"><h2>Tracked Button Detail</h2></div>
      <div class="table-responsive">
        <table class="table admin-table align-middle">
          <thead><tr><th>Button</th><th>Clicks</th></tr></thead>
          <tbody>
            <?php if (!$socialClicks['totals']): ?>
              <tr><td colspan="2">No data yet.</td></tr>
            <?php else: ?>
              <?php foreach ($socialClicks['totals'] as $row): ?>
                <?php
                $btnKey = (string) $row['button'];
                $isFb = strpos($btnKey, 'facebook_') === 0;
                $iconClass = $isFb ? 'bi-facebook' : 'bi-whatsapp';
                $iconColor = $isFb ? '#1877f2' : '#25d366';
                $label = isset($buttonLabels[$btnKey]) ? $buttonLabels[$btnKey] : $btnKey;
                ?>
                <tr>
                  <td><i class="bi <?php echo rl_h($iconClass); ?>" style="color:<?php echo rl_h($iconColor); ?>"></i> <?php echo rl_h($label); ?></td>
                  <td><strong><?php echo (int) $row['total']; ?></strong></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script<?php echo rl_csp_nonce_attr(); ?>>
(function () {
  const chartDefaults = {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { maxRotation: 45, minRotation: 30, font: { size: 11 } } },
      y: { beginAtZero: true, ticks: { precision: 0 } }
    }
  };

  <?php if ($overview['messagesByPeriod']): ?>
  new Chart(document.getElementById('leadsChart'), {
    type: 'bar',
    data: {
      labels: <?php echo $leadsLabels; ?>,
      datasets: [{ label: 'Leads', data: <?php echo $leadsData; ?>, backgroundColor: '#c8922a', borderRadius: 4 }]
    },
    options: chartDefaults
  });
  <?php endif; ?>

  <?php if ($overview['viewsByPeriod']): ?>
  new Chart(document.getElementById('viewsChart'), {
    type: 'line',
    data: {
      labels: <?php echo $viewsLabels; ?>,
      datasets: [{ label: 'Page Views', data: <?php echo $viewsData; ?>, borderColor: '#4a90d9', backgroundColor: 'rgba(74,144,217,0.15)', fill: true, tension: 0.3, pointRadius: 3 }]
    },
    options: chartDefaults
  });
  <?php endif; ?>

  <?php if ($overview['topPages']): ?>
  new Chart(document.getElementById('topPagesChart'), {
    type: 'bar',
    data: {
      labels: <?php echo $topPageLabels; ?>,
      datasets: [{ label: 'Views', data: <?php echo $topPageData; ?>, backgroundColor: '#3a7a3a', borderRadius: 4 }]
    },
    options: Object.assign({}, chartDefaults, { indexAxis: 'y' })
  });
  <?php endif; ?>

  <?php if ($socialClicks['byPeriod']): ?>
  new Chart(document.getElementById('socialTrendChart'), {
    type: 'line',
    data: {
      labels: <?php echo $socialPeriodLabels; ?>,
      datasets: [{ label: 'Tracked Clicks', data: <?php echo $socialPeriodData; ?>, borderColor: '#8a5bd1', backgroundColor: 'rgba(138,91,209,0.15)', fill: true, tension: 0.3, pointRadius: 3 }]
    },
    options: chartDefaults
  });
  <?php endif; ?>

  <?php if ($socialClicks['totals']): ?>
  new Chart(document.getElementById('socialTotalsChart'), {
    type: 'bar',
    data: {
      labels: <?php echo $socialTotalLabels; ?>,
      datasets: [{ label: 'Clicks', data: <?php echo $socialTotalData; ?>, backgroundColor: <?php echo $socialBarColors; ?>, borderRadius: 4 }]
    },
    options: Object.assign({}, chartDefaults, { indexAxis: 'y' })
  });
  <?php endif; ?>
}());
</script>
<?php require __DIR__ . '/partials/bottom.php'; ?>
