<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_rates');

$pageTitle = 'Gold Prices';
$pageSubtitle = 'Update daily gold buying/selling rates.';
$activeMenu = 'rates';
$flash = ['type' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['rate_action'] ?? 'save_rates');

        if ($action === 'save_mode') {
            $mode = (string) ($_POST['gold_rate_mode'] ?? 'manual') === 'auto' ? 'auto' : 'manual';
            $interval = max(5, min(1440, (int) ($_POST['gold_rate_auto_interval_minutes'] ?? 15)));
            rl_save_settings(['gold_rate_mode' => $mode, 'gold_rate_auto_interval_minutes' => (string) $interval]);
            if ($mode === 'auto') rl_sync_gold_rates_from_ranlanka(true);
            rl_audit_log('save_gold_rate_mode', 'gold_rates', 0, 'Set gold rate mode to ' . $mode);
            $flash = ['type' => 'success', 'message' => $mode === 'auto' ? 'Automatic mode enabled and live rates synchronized.' : 'Manual mode enabled. Only rates saved by an admin will be used.'];
        } elseif ($action === 'fetch_live') {
            $result = rl_sync_gold_rates_from_ranlanka(true);
            rl_audit_log('fetch_live_gold_rate', 'gold_rates', 0, 'Fetched live rates from ranlankagoldbuyer.com');
            $flash = ['type' => 'success', 'message' => 'Live rates synchronized from ranlankagoldbuyer.com and saved.'];
        } else {
            $rates = [];
            foreach ((array) ($_POST['rates'] ?? []) as $karat => $rate) {
                $rates[] = [
                    'karat' => (int) $karat,
                    'buying_rate' => $rate['buying_rate'] ?? 0,
                    'selling_rate' => $rate['selling_rate'] ?? 0,
                ];
            }
            rl_save_gold_rates($rates);
            rl_audit_log('save_gold_rates', 'gold_rates', 0, 'Updated manual gold rates');
            $flash = ['type' => 'success', 'message' => 'Gold prices updated successfully.'];
        }
    } catch (Throwable $exception) {
        rl_log_error('Rates save error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$rates = rl_gold_rates();
$syncSettings = rl_gold_rate_sync_settings();
$rateHistory = rl_gold_rate_history(60);
require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<section class="admin-section-card mb-4">
  <div class="admin-section-head"><h2>Gold Rate Update Mode</h2><p>Choose automatic synchronization from ranlankagoldbuyer.com or enter rates manually.</p></div>
  <form method="post" class="row g-3 align-items-end">
    <?php echo rl_csrf_field(); ?><input type="hidden" name="rate_action" value="save_mode">
    <div class="col-md-4"><label class="form-label">Update Mode</label><select class="form-select" name="gold_rate_mode"><option value="auto" <?php echo $syncSettings['mode'] === 'auto' ? 'selected' : ''; ?>>Automatic</option><option value="manual" <?php echo $syncSettings['mode'] === 'manual' ? 'selected' : ''; ?>>Manual</option></select></div>
    <div class="col-md-4"><label class="form-label">Automatic Check Interval</label><select class="form-select" name="gold_rate_auto_interval_minutes"><?php foreach ([5,10,15,30,60] as $minutes): ?><option value="<?php echo $minutes; ?>" <?php echo (int) $syncSettings['interval'] === $minutes ? 'selected' : ''; ?>>Every <?php echo $minutes; ?> minutes</option><?php endforeach; ?></select></div>
    <div class="col-md-4"><button class="btn btn-admin-primary w-100" type="submit">Save Mode</button></div>
    <div class="col-12"><div class="alert <?php echo $syncSettings['mode'] === 'auto' ? 'alert-success' : 'alert-secondary'; ?> mb-0"><strong>Current mode: <?php echo strtoupper(rl_h($syncSettings['mode'])); ?></strong><br>Last successful sync: <?php echo rl_h($syncSettings['last_sync'] ?: 'Not synchronized yet'); ?><br>Source: <?php echo rl_h($syncSettings['source']); ?><?php if ($syncSettings['last_error'] !== ''): ?><br><span class="text-danger">Last error: <?php echo rl_h($syncSettings['last_error']); ?></span><?php endif; ?></div></div>
  </form>
</section>

<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Gold Prices</h2>
    <p>These rates update the gold price page and calculator.</p>
  </div>
  <form method="post" class="admin-rates-form">
    <?php echo rl_csrf_field(); ?>
    <div class="table-responsive admin-rates-table-wrap">
      <table class="table admin-table admin-rates-table align-middle">
        <thead><tr><th>Karat</th><th>Buying Rate (LKR)</th><th>Selling Rate (LKR)</th></tr></thead>
        <tbody>
          <?php foreach ($rates as $karat => $rate): ?>
            <tr>
              <td data-label="Karat"><strong><?php echo rl_h((string) $karat); ?> KT</strong></td>
              <td data-label="Buying Rate (LKR)">
                <input class="form-control" type="number" inputmode="numeric" min="0" step="1" name="rates[<?php echo (int) $karat; ?>][buying_rate]" value="<?php echo rl_h((string) $rate['buying_rate']); ?>">
                <div class="form-text">Enter the buying rate per 8g for <?php echo (int)$karat; ?> karat gold. Customers will see this as the price we pay.</div>
              </td>
              <td data-label="Selling Rate (LKR)">
                <input class="form-control" type="number" inputmode="numeric" min="0" step="1" name="rates[<?php echo (int) $karat; ?>][selling_rate]" value="<?php echo rl_h((string) $rate['selling_rate']); ?>">
                <div class="form-text">Enter the selling rate per 8g for <?php echo (int)$karat; ?> karat gold. Customers will see this as the price we sell at.</div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="admin-rates-actions">
      <div class="admin-rates-action">
        <button class="btn btn-admin-primary" type="submit" name="rate_action" value="save_rates">Save Gold Prices</button>
        <div class="form-text">Click to save the above rates. These will update the public gold price page and calculator.</div>
      </div>
      <div class="admin-rates-action">
        <button class="btn btn-outline-secondary" type="submit" name="rate_action" value="fetch_live"
          onclick="return confirm('Fetch live rates from API and overwrite current rates?');">
          <i class="bi bi-cloud-download"></i> Sync Now from Ran Lanka
        </button>
        <div class="form-text">Tests the connection and immediately saves the current rates from ranlankagoldbuyer.com.</div>
      </div>
    </div>
  </form>
</section>

<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Gold Rate Change History</h2>
    <p>Last 60 gold rate changes saved by admins.</p>
  </div>
  <div class="table-responsive admin-rate-history-wrap">
    <table class="table admin-table admin-rate-history-table align-middle">
      <thead><tr><th>Date/Time</th><th>Karat</th><th>Buying (LKR)</th><th>Selling (LKR)</th><th>Changed By</th></tr></thead>
      <tbody>
        <?php if (!$rateHistory): ?>
          <tr><td colspan="5">No gold history yet.</td></tr>
        <?php else: ?>
          <?php foreach ($rateHistory as $h): ?>
            <tr>
              <td data-label="Date/Time"><?php echo rl_h((string) $h['created_at']); ?></td>
              <td data-label="Karat"><?php echo (int) $h['karat']; ?> KT</td>
              <td data-label="Buying (LKR)"><?php echo number_format((float) $h['buying_rate'], 0); ?></td>
              <td data-label="Selling (LKR)"><?php echo number_format((float) $h['selling_rate'], 0); ?></td>
              <td data-label="Changed By"><?php echo rl_h((string) ($h['username'] ?? 'system')); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>
