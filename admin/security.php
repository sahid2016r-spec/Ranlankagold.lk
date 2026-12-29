<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_security');

$pageTitle = 'Security';
$pageSubtitle = 'Change password, manage sessions, 2FA, and IP allowlist.';
$activeMenu = 'security';
$flash = ['type' => '', 'message' => ''];
$sessionTimeoutMinutes = rl_admin_session_timeout_minutes();
$passwordMaxAgeDays = (int) rl_setting('security_password_max_age_days', '90');
$currentAdmin = rl_admin_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'change_password');

        if ($action === 'change_password') {
            $currentPassword  = (string) ($_POST['current_password'] ?? '');
            $newPassword      = (string) ($_POST['new_password'] ?? '');
            $confirmPassword  = (string) ($_POST['confirm_password'] ?? '');
            if ($newPassword !== $confirmPassword) {
                throw new RuntimeException('New password and confirm password do not match.');
            }
            rl_admin_change_password((int) $currentAdmin['id'], $currentPassword, $newPassword);
            $flash = ['type' => 'success', 'message' => 'Password updated successfully.'];

        } elseif ($action === 'toggle_2fa') {
            $enable = !empty($_POST['two_fa_enabled']);
            rl_2fa_toggle((int) $currentAdmin['id'], $enable);
            // Refresh session data
            $db = rl_db();
            if ($db) {
                $row = $db->prepare('SELECT two_fa_enabled FROM admin_users WHERE id = :id LIMIT 1');
                $row->execute(['id' => (int) $currentAdmin['id']]);
                $res = $row->fetch();
            }
            $flash = ['type' => 'success', 'message' => '2FA ' . ($enable ? 'enabled' : 'disabled') . ' for your account.'];

        } elseif ($action === 'revoke_session') {
            $sessionId = (int) ($_POST['session_id'] ?? 0);
            rl_admin_session_revoke($sessionId);
            rl_audit_log('revoke_session', 'admin_sessions', $sessionId, 'Revoked admin session');
            $flash = ['type' => 'success', 'message' => 'Session revoked.'];

        } elseif ($action === 'add_ip') {
            $ipPattern = (string) ($_POST['ip_pattern'] ?? '');
            $label = (string) ($_POST['ip_label'] ?? '');
            rl_ip_allowlist_save($ipPattern, $label);
            rl_audit_log('add_ip_allowlist', 'ip_allowlist', 0, 'Added IP allowlist entry: ' . $ipPattern);
            $flash = ['type' => 'success', 'message' => 'IP added to allowlist.'];

        } elseif ($action === 'delete_ip') {
            $ipId = (int) ($_POST['ip_id'] ?? 0);
            rl_ip_allowlist_delete($ipId);
            rl_audit_log('delete_ip_allowlist', 'ip_allowlist', $ipId, 'Removed IP allowlist entry');
            $flash = ['type' => 'success', 'message' => 'IP removed from allowlist.'];

        } elseif ($action === 'save_sla') {
            $slaHours = max(1, min(168, (int) ($_POST['message_sla_hours'] ?? 24)));
            rl_save_settings(['message_sla_hours' => (string) $slaHours]);
            $flash = ['type' => 'success', 'message' => 'SLA setting saved.'];
        }

    } catch (Throwable $exception) {
        rl_log_error('Security page error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

// Reload current admin to get 2FA state
$twoFaEnabled = false;
$db = rl_db();
if ($db) {
    try {
        $row = $db->prepare('SELECT two_fa_enabled FROM admin_users WHERE id = :id LIMIT 1');
        $row->execute(['id' => (int) $currentAdmin['id']]);
        $res = $row->fetch();
        $twoFaEnabled = !empty($res['two_fa_enabled']);
    } catch (Throwable $e) {}
}

$activeSessions = rl_admin_sessions_list();
$ipAllowlist    = rl_ip_allowlist_list();
$currentIp      = rl_client_ip();
$slaHours       = (int) rl_setting('message_sla_hours', '24');

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<!-- Security Status -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head"><h2>Security Status</h2></div>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="alert alert-info mb-0">
        Session timeout: <strong><?php echo (int) $sessionTimeoutMinutes; ?> min</strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="alert alert-info mb-0">
        Password max age: <strong><?php echo (int) $passwordMaxAgeDays; ?> days</strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="alert <?php echo $twoFaEnabled ? 'alert-success' : 'alert-warning'; ?> mb-0">
        2FA: <strong><?php echo $twoFaEnabled ? 'Enabled' : 'Disabled'; ?></strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="alert <?php echo $ipAllowlist ? 'alert-success' : 'alert-secondary'; ?> mb-0">
        IP Allowlist: <strong><?php echo $ipAllowlist ? count($ipAllowlist) . ' rule(s) active' : 'Open (no restriction)'; ?></strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="alert alert-info mb-0">
        Your current IP: <strong><?php echo rl_h($currentIp); ?></strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="alert alert-info mb-0">
        Message SLA: <strong><?php echo (int) $slaHours; ?> hour(s)</strong>
      </div>
    </div>
  </div>
</section>

<!-- Change Password -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Change Password</h2>
    <p>Use a strong password with at least 8 characters.</p>
  </div>
  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="change_password">
    <div class="col-md-4">
      <label class="form-label" for="current_password">Current password</label>
      <input class="form-control" type="password" id="current_password" name="current_password" required>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="new_password">New password</label>
      <input class="form-control" type="password" id="new_password" name="new_password" minlength="8" required>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="confirm_password">Confirm new password</label>
      <input class="form-control" type="password" id="confirm_password" name="confirm_password" minlength="8" required>
    </div>
    <div class="col-12">
      <button class="btn btn-admin-primary" type="submit">Update Password</button>
    </div>
  </form>
</section>

<!-- Two-Factor Authentication -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Two-Factor Authentication (Email OTP)</h2>
    <p>When enabled, a 6-digit OTP is emailed to your account at each login. Requires a working SMTP configuration.</p>
  </div>
  <form method="post" class="row g-3 align-items-end">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="toggle_2fa">
    <div class="col-md-6">
      <div class="form-check form-switch fs-5">
        <input class="form-check-input" type="checkbox" name="two_fa_enabled" value="1" id="toggle2fa"
               <?php echo $twoFaEnabled ? 'checked' : ''; ?>>
        <label class="form-check-label" for="toggle2fa">
          Enable 2FA for my account (<strong><?php echo rl_h((string) ($currentAdmin['username'] ?? '')); ?></strong>)
        </label>
      </div>
    </div>
    <div class="col-md-3">
      <button class="btn btn-admin-primary" type="submit">Save 2FA Setting</button>
    </div>
  </form>
</section>

<!-- Active Sessions -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Active Sessions</h2>
    <p>All admin sessions active in the last 2 hours. Revoke any suspicious session immediately.</p>
  </div>
  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr><th>Admin</th><th>IP Address</th><th>Last Active</th><th>Browser</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php if (!$activeSessions): ?>
          <tr><td colspan="5">No active sessions tracked. Sessions are logged on next page load.</td></tr>
        <?php else: ?>
          <?php foreach ($activeSessions as $sess): ?>
            <tr>
              <td><?php echo rl_h((string) ($sess['full_name'] ?? $sess['username'] ?? 'Unknown')); ?></td>
              <td>
                <?php echo rl_h((string) $sess['ip_address']); ?>
                <?php if ((string) $sess['ip_address'] === $currentIp): ?>
                  <span class="badge bg-success ms-1">You</span>
                <?php endif; ?>
              </td>
              <td><?php echo rl_h((string) $sess['last_activity']); ?></td>
              <td class="text-muted small" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?php echo rl_h(substr((string) ($sess['user_agent'] ?? ''), 0, 80)); ?>
              </td>
              <td>
                <form method="post" onsubmit="return confirm('Revoke this session?');">
                  <?php echo rl_csrf_field(); ?>
                  <input type="hidden" name="action" value="revoke_session">
                  <input type="hidden" name="session_id" value="<?php echo (int) $sess['id']; ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Revoke</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- IP Allowlist -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>IP Allowlist</h2>
    <p>Restrict admin login to trusted IP addresses. Leave empty to allow all IPs. Supports exact IPs, CIDR (192.168.1.0/24), and wildcards (192.168.*).</p>
  </div>

  <form method="post" class="row g-2 mb-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="add_ip">
    <div class="col-md-4">
      <input class="form-control" type="text" name="ip_pattern" placeholder="e.g. 203.94.12.0/24 or 192.168.*" required>
    </div>
    <div class="col-md-4">
      <input class="form-control" type="text" name="ip_label" placeholder="Label (e.g. Office network)">
    </div>
    <div class="col-md-2">
      <button class="btn btn-admin-primary w-100" type="submit">Add IP</button>
    </div>
    <div class="col-12">
      <div class="alert alert-warning mb-0 small">
        <i class="bi bi-exclamation-triangle"></i>
        <strong>Warning:</strong> Ensure your current IP (<strong><?php echo rl_h($currentIp); ?></strong>) is in the list before saving, or you will be locked out.
      </div>
    </div>
  </form>

  <?php if ($ipAllowlist): ?>
    <div class="table-responsive">
      <table class="table admin-table align-middle">
        <thead><tr><th>IP Pattern</th><th>Label</th><th>Added</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($ipAllowlist as $ip): ?>
            <tr>
              <td><code><?php echo rl_h((string) $ip['ip_pattern']); ?></code></td>
              <td><?php echo rl_h((string) ($ip['label'] ?? '')); ?></td>
              <td><?php echo rl_h((string) $ip['created_at']); ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Remove this IP from allowlist?');">
                  <?php echo rl_csrf_field(); ?>
                  <input type="hidden" name="action" value="delete_ip">
                  <input type="hidden" name="ip_id" value="<?php echo (int) $ip['id']; ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="text-muted small">No IP restrictions configured — all IPs may access the admin panel.</p>
  <?php endif; ?>
</section>

<!-- Message SLA Setting -->
<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Message SLA Target</h2>
    <p>Messages not reviewed within this timeframe will show a breach alert in the Messages inbox.</p>
  </div>
  <form method="post" class="row g-3 align-items-end">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="save_sla">
    <div class="col-md-4">
      <label class="form-label">SLA Hours (1–168)</label>
      <input class="form-control" type="number" name="message_sla_hours" min="1" max="168"
             value="<?php echo (int) $slaHours; ?>">
    </div>
    <div class="col-md-3">
      <button class="btn btn-admin-primary" type="submit">Save SLA</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/partials/bottom.php'; ?>