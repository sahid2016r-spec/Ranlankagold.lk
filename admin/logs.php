<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('view_logs');

$pageTitle = 'System Logs';
$pageSubtitle = 'Audit activity search, filter, and application error logs.';
$activeMenu = 'logs';

// Filters from GET
$filterAction    = trim((string) ($_GET['filter_action'] ?? ''));
$filterAdmin     = trim((string) ($_GET['filter_admin'] ?? ''));
$filterDateFrom  = trim((string) ($_GET['filter_date_from'] ?? ''));
$filterDateTo    = trim((string) ($_GET['filter_date_to'] ?? ''));
$filterLimit     = max(10, min(500, (int) ($_GET['filter_limit'] ?? 100)));

$auditRows  = rl_filtered_audit_logs($filterAction, $filterAdmin, $filterDateFrom, $filterDateTo, $filterLimit);
$appLogTail = implode(PHP_EOL, rl_read_log_tail(300));

require __DIR__ . '/partials/top.php';
?>

<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Audit Log</h2>
    <p>Search and filter admin actions captured from the control panel.</p>
  </div>

  <!-- Search/Filter form -->
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
      <input class="form-control" type="text" name="filter_action" placeholder="Action keyword"
             value="<?php echo rl_h($filterAction); ?>">
    </div>
    <div class="col-md-3">
      <input class="form-control" type="text" name="filter_admin" placeholder="Admin username"
             value="<?php echo rl_h($filterAdmin); ?>">
    </div>
    <div class="col-md-2">
      <input class="form-control" type="date" name="filter_date_from" value="<?php echo rl_h($filterDateFrom); ?>">
    </div>
    <div class="col-md-2">
      <input class="form-control" type="date" name="filter_date_to" value="<?php echo rl_h($filterDateTo); ?>">
    </div>
    <div class="col-md-1">
      <select class="form-select" name="filter_limit">
        <?php foreach ([50, 100, 200, 500] as $opt): ?>
          <option value="<?php echo $opt; ?>" <?php echo $filterLimit === $opt ? 'selected' : ''; ?>>
            <?php echo $opt; ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-1">
      <button class="btn btn-admin-primary w-100" type="submit">Filter</button>
    </div>
    <?php if ($filterAction || $filterAdmin || $filterDateFrom || $filterDateTo): ?>
      <div class="col-12">
        <a href="logs.php" class="btn btn-sm btn-outline-secondary">Clear filters</a>
        <span class="text-muted small ms-2">Showing <?php echo count($auditRows); ?> results</span>
      </div>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Time</th>
          <th>Action</th>
          <th>Target</th>
          <th>Admin</th>
          <th>IP</th>
          <th>Details</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$auditRows): ?>
          <tr><td colspan="6">No audit events match the filter.</td></tr>
        <?php else: ?>
          <?php foreach ($auditRows as $row): ?>
            <tr>
              <td><?php echo rl_h((string) ($row['created_at'] ?? '')); ?></td>
              <td>
                <code><?php echo rl_h((string) ($row['action'] ?? '')); ?></code>
              </td>
              <td><?php echo rl_h((string) (($row['entity_type'] ?? '') . '#' . ($row['entity_id'] ?? '0'))); ?></td>
              <td><?php echo rl_h((string) ($row['full_name'] ?? $row['username'] ?? 'System')); ?></td>
              <td><?php echo rl_h((string) ($row['ip_address'] ?? '')); ?></td>
              <td class="small text-muted"><?php echo rl_h((string) ($row['details'] ?? '')); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Application Error Log</h2>
    <p>Last 300 lines from the application log file.</p>
  </div>
  <pre class="admin-log-pre"><?php echo rl_h($appLogTail); ?></pre>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>