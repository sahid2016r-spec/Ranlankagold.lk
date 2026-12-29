<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_settings');

$pageTitle = 'Webhooks';
$pageSubtitle = 'Send real-time event notifications to Slack, WhatsApp gateways, or CRMs.';
$activeMenu = 'webhooks';
$flash = ['type' => '', 'message' => ''];

$editWebhook = null;
if (!empty($_GET['edit'])) {
    $all = rl_list_webhooks();
    foreach ($all as $wh) {
        if ((int) $wh['id'] === (int) $_GET['edit']) {
            $editWebhook = $wh;
            break;
        }
    }
}

// Delivery log for a specific webhook
$logWebhookId = !empty($_GET['log']) ? (int) $_GET['log'] : 0;
$deliveryLog  = $logWebhookId ? rl_webhook_delivery_log($logWebhookId, 20) : [];
$logWebhook   = null;
if ($logWebhookId) {
    foreach (rl_list_webhooks() as $wh) {
        if ((int) $wh['id'] === $logWebhookId) {
            $logWebhook = $wh;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'save_webhook');

        if ($action === 'delete_webhook') {
            $whId = (int) ($_POST['webhook_id'] ?? 0);
            rl_delete_webhook($whId);
            rl_audit_log('delete_webhook', 'webhooks', $whId, 'Deleted webhook');
            $flash = ['type' => 'success', 'message' => 'Webhook deleted.'];

        } elseif ($action === 'test_webhook') {
            $whId = (int) ($_POST['webhook_id'] ?? 0);
            rl_fire_webhook('test', ['source' => 'manual_test', 'webhook_id' => $whId, 'time' => date('c')]);
            $flash = ['type' => 'success', 'message' => 'Test event fired. Check delivery log for result.'];

        } else {
            $data = [
                'id'         => (int) ($_POST['webhook_id'] ?? 0) ?: null,
                'name'       => (string) ($_POST['name'] ?? ''),
                'event_type' => (string) ($_POST['event_type'] ?? 'new_lead'),
                'channel'    => (string) ($_POST['channel'] ?? 'http'),
                'url'        => (string) ($_POST['url'] ?? ''),
                'secret_key' => (string) ($_POST['secret_key'] ?? ''),
                'extra_json' => (string) ($_POST['extra_json'] ?? ''),
                'is_active'  => !empty($_POST['is_active']) ? 1 : 0,
            ];

            if ($data['url'] === '' || !filter_var($data['url'], FILTER_VALIDATE_URL)) {
                throw new RuntimeException('A valid URL is required for the webhook endpoint.');
            }

            $whId = rl_save_webhook($data);
            rl_audit_log('save_webhook', 'webhooks', $whId, 'Saved webhook: ' . $data['name']);
            $flash  = ['type' => 'success', 'message' => 'Webhook saved.'];
            $editWebhook = null;
        }
    } catch (Throwable $exception) {
        rl_log_error('Webhook action error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

$webhooks   = rl_list_webhooks();
$eventTypes = ['new_lead', 'new_inquiry', 'new_feedback', 'blog_approved', 'test'];
$channels   = ['http' => 'HTTP POST (generic)', 'slack' => 'Slack Incoming Webhook', 'whatsapp' => 'WhatsApp Gateway'];

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<?php if ($logWebhookId && $logWebhook): ?>
  <!-- Delivery log view -->
  <section class="admin-section-card mb-4">
    <div class="admin-section-head">
      <h2>Delivery Log: <?php echo rl_h((string) $logWebhook['name']); ?></h2>
      <a class="btn btn-sm btn-outline-secondary" href="webhooks.php">Back to Webhooks</a>
    </div>
    <?php if (!$deliveryLog): ?>
      <p class="text-muted">No deliveries recorded yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table admin-table align-middle">
          <thead><tr><th>Time</th><th>Event</th><th>Status</th><th>HTTP Code</th><th>Response</th></tr></thead>
          <tbody>
            <?php foreach ($deliveryLog as $entry): ?>
              <tr class="<?php echo ($entry['send_status'] ?? '') === 'failed' ? 'table-danger' : ''; ?>">
                <td><?php echo rl_h((string) ($entry['created_at'] ?? '')); ?></td>
                <td><code><?php echo rl_h((string) $entry['event_type']); ?></code></td>
                <td>
                  <span class="badge <?php echo ($entry['send_status'] ?? '') === 'success' ? 'bg-success' : 'bg-danger'; ?>">
                    <?php echo rl_h((string) ($entry['send_status'] ?? 'unknown')); ?>
                  </span>
                </td>
                <td><?php echo (int) ($entry['response_code'] ?? 0); ?></td>
                <td class="small text-muted" style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                  <?php echo rl_h(substr((string) ($entry['response_body'] ?? ''), 0, 120)); ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php else: ?>

<!-- Create / Edit Webhook -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2><?php echo $editWebhook ? 'Edit Webhook' : 'New Webhook'; ?></h2>
    <p>Webhooks send a signed HTTP POST payload to your endpoint when the selected event fires.</p>
    <?php if ($editWebhook): ?>
      <a class="btn btn-sm btn-outline-secondary" href="webhooks.php">+ New Webhook</a>
    <?php endif; ?>
  </div>

  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="save_webhook">
    <input type="hidden" name="webhook_id" value="<?php echo (int) ($editWebhook['id'] ?? 0); ?>">

    <div class="col-md-6">
      <label class="form-label">Name <span class="text-danger">*</span></label>
      <input class="form-control" type="text" name="name" required
             value="<?php echo rl_h((string) ($editWebhook['name'] ?? '')); ?>"
             placeholder="e.g. Slack new-leads">
    </div>

    <div class="col-md-3">
      <label class="form-label">Event Type</label>
      <select class="form-select" name="event_type">
        <?php foreach ($eventTypes as $et): ?>
          <option value="<?php echo rl_h($et); ?>"
                  <?php echo ($editWebhook['event_type'] ?? 'new_lead') === $et ? 'selected' : ''; ?>>
            <?php echo rl_h(ucwords(str_replace('_', ' ', $et))); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Channel</label>
      <select class="form-select" name="channel">
        <?php foreach ($channels as $chVal => $chLabel): ?>
          <option value="<?php echo rl_h($chVal); ?>"
                  <?php echo ($editWebhook['channel'] ?? 'http') === $chVal ? 'selected' : ''; ?>>
            <?php echo rl_h($chLabel); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-8">
      <label class="form-label">Endpoint URL <span class="text-danger">*</span></label>
      <input class="form-control" type="url" name="url" required
             value="<?php echo rl_h((string) ($editWebhook['url'] ?? '')); ?>"
             placeholder="https://hooks.slack.com/services/...">
    </div>

    <div class="col-md-4">
      <label class="form-label">Secret Key <small class="text-muted">(HMAC signing)</small></label>
      <input class="form-control" type="text" name="secret_key"
             value="<?php echo rl_h((string) ($editWebhook['secret_key'] ?? '')); ?>"
             placeholder="Optional — leave blank to disable signing">
    </div>

    <div class="col-12">
      <label class="form-label">Extra JSON <small class="text-muted">(merged into every payload — optional)</small></label>
      <input class="form-control" type="text" name="extra_json"
             value="<?php echo rl_h((string) ($editWebhook['extra_json'] ?? '')); ?>"
             placeholder='{"team": "sales"}'>
    </div>

    <div class="col-12">
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="wh_active"
               <?php echo !empty($editWebhook['is_active']) || !$editWebhook ? 'checked' : ''; ?>>
        <label class="form-check-label" for="wh_active">Active (fires on events)</label>
      </div>
    </div>

    <div class="col-12">
      <button class="btn btn-admin-primary" type="submit">Save Webhook</button>
    </div>
  </form>
</section>

<!-- Webhook list -->
<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>All Webhooks (<?php echo count($webhooks); ?>)</h2>
  </div>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr><th>Name</th><th>Event</th><th>Channel</th><th>URL</th><th>Status</th><th>Last Fired</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$webhooks): ?>
          <tr><td colspan="7">No webhooks configured yet.</td></tr>
        <?php else: ?>
          <?php foreach ($webhooks as $wh): ?>
            <tr>
              <td><?php echo rl_h((string) $wh['name']); ?></td>
              <td><code><?php echo rl_h((string) $wh['event_type']); ?></code></td>
              <td><?php echo rl_h((string) ($channels[$wh['channel']] ?? $wh['channel'])); ?></td>
              <td class="small text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?php echo rl_h((string) $wh['url']); ?>
              </td>
              <td>
                <span class="badge <?php echo !empty($wh['is_active']) ? 'bg-success' : 'bg-secondary'; ?>">
                  <?php echo !empty($wh['is_active']) ? 'Active' : 'Inactive'; ?>
                </span>
                <?php if (!empty($wh['last_status'])): ?>
                  <span class="badge ms-1 <?php echo $wh['last_status'] === 'success' ? 'bg-success' : 'bg-danger'; ?>">
                    <?php echo rl_h((string) $wh['last_status']); ?>
                  </span>
                <?php endif; ?>
              </td>
              <td><?php echo rl_h((string) ($wh['last_triggered_at'] ?? '—')); ?></td>
              <td class="d-flex gap-1 flex-wrap">
                <a class="btn btn-sm btn-outline-secondary" href="webhooks.php?edit=<?php echo (int) $wh['id']; ?>">Edit</a>
                <a class="btn btn-sm btn-outline-info" href="webhooks.php?log=<?php echo (int) $wh['id']; ?>">Log</a>
                <form method="post" class="d-inline">
                  <?php echo rl_csrf_field(); ?>
                  <input type="hidden" name="action" value="test_webhook">
                  <input type="hidden" name="webhook_id" value="<?php echo (int) $wh['id']; ?>">
                  <button class="btn btn-sm btn-outline-warning" type="submit">Test</button>
                </form>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this webhook?');">
                  <?php echo rl_csrf_field(); ?>
                  <input type="hidden" name="action" value="delete_webhook">
                  <input type="hidden" name="webhook_id" value="<?php echo (int) $wh['id']; ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="alert alert-info mt-3 mb-0 small">
    <i class="bi bi-info-circle"></i>
    All payloads are signed with <code>X-Ran Lanka-Signature: sha256=&lt;hmac&gt;</code> when a secret key is set.
    The <strong>new_lead</strong> event fires automatically when a contact form is submitted.
  </div>
</section>

<?php endif; // end log/list toggle ?>

<?php require __DIR__ . '/partials/bottom.php'; ?>
