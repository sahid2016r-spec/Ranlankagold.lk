<?php
$adminUser = rl_admin_user();
$pageTitle = $pageTitle ?? 'Admin Panel';
$pageSubtitle = $pageSubtitle ?? 'Manage website content';
$activeMenu = $activeMenu ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo rl_h($pageTitle); ?> | Ran Lanka</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo filemtime(__DIR__ . '/../../assets/css/admin.css'); ?>">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?php
  // --- Admin theme CSS injection ---
  $rlAdminTheme = rl_setting('admin_theme', 'default');
  $rlAdminThemes = [
    'default'  => ['sf'=>'#4b032c','st'=>'#6c0d42','hi'=>'#f2c94c','bp'=>'#7a0649','ba'=>'#f7efe3','bb'=>'#f1e2c7','tc'=>'#1f2937','hc'=>'#111827','lc'=>'#7a0649'],
    'navy'     => ['sf'=>'#0a1628','st'=>'#1a3260','hi'=>'#f2c94c','bp'=>'#1a3a8a','ba'=>'#eef2fb','bb'=>'#dce5f7','tc'=>'#1f2937','hc'=>'#0a1628','lc'=>'#1a3a8a'],
    'forest'   => ['sf'=>'#0c2d10','st'=>'#1a5c22','hi'=>'#f59e0b','bp'=>'#166534','ba'=>'#eefbee','bb'=>'#d8f0da','tc'=>'#1f2937','hc'=>'#0c2d10','lc'=>'#166534'],
    'slate'    => ['sf'=>'#1e293b','st'=>'#334155','hi'=>'#f97316','bp'=>'#334155','ba'=>'#f1f5f9','bb'=>'#e2e8f0','tc'=>'#1f2937','hc'=>'#0f172a','lc'=>'#334155'],
    'crimson'  => ['sf'=>'#7f1d1d','st'=>'#991b1b','hi'=>'#cbd5e1','bp'=>'#b91c1c','ba'=>'#fff5f5','bb'=>'#fee2e2','tc'=>'#1f2937','hc'=>'#7f1d1d','lc'=>'#b91c1c'],
    'midnight' => ['sf'=>'#0f0f0f','st'=>'#1a1a2e','hi'=>'#f2c94c','bp'=>'#16213e','ba'=>'#1a1a2e','bb'=>'#16213e','tc'=>'#e5e7eb','hc'=>'#f3f4f6','lc'=>'#fbbf24'],
  ];
  if (!isset($rlAdminThemes[$rlAdminTheme])) { $rlAdminTheme = 'default'; }
  $t = $rlAdminThemes[$rlAdminTheme];
  if ($rlAdminTheme !== 'default'):
  ?>
  <style<?php echo rl_csp_nonce_attr(); ?>>
    body.admin-body,body.admin-login-body{background:linear-gradient(135deg,<?php echo $t['ba']; ?> 0%,<?php echo $t['bb']; ?> 100%)!important;color:<?php echo $t['tc']; ?>!important;}
    .admin-sidebar{background:#5a0336!important;color:#fff!important;}
    .admin-nav a{color:#e5e7eb!important;}
    .admin-nav a.is-active,.admin-nav a:hover{background:<?php echo $t['hi']; ?>!important;color:#1a1a1a!important;}
    .btn-admin-primary,.admin-btn-primary{background:<?php echo $t['bp']; ?>!important;border-color:<?php echo $t['bp']; ?>!important;}
    .btn-admin-primary:hover{filter:brightness(1.12)!important;}
    .admin-stat-card .admin-stat-icon{background:<?php echo $t['hi']; ?>22!important;color:<?php echo $t['bp']; ?>!important;}
    .admin-section-card .admin-section-head h2{color:<?php echo $t['bp']; ?>!important;}
    .admin-topbar{border-bottom-color:<?php echo $t['hi']; ?>55!important;}
    .admin-content{color:<?php echo $t['tc']; ?>!important;}
    .admin-section-card{color:<?php echo $t['tc']; ?>!important;}
    .admin-section-card h2,.admin-section-card h3,.admin-section-card h4,.admin-section-card h5{color:<?php echo $t['hc']; ?>!important;}
    .admin-table{color:<?php echo $t['tc']; ?>!important;}
    .admin-table thead th{color:<?php echo $t['hc']; ?>!important;}
    table a{color:<?php echo $t['lc']; ?>!important;}
    .badge{color:<?php echo $t['tc']; ?>!important;}
    <?php if($rlAdminTheme==='midnight'): ?>
    .admin-section-card{background:#1e293b!important;border-color:#334155!important;}
    .form-control,.form-select{background:#0f172a!important;color:#e5e7eb!important;border-color:#334155!important;}
    .form-control:focus,.form-select:focus{background:#0f172a!important;color:#e5e7eb!important;border-color:<?php echo $t['hi']; ?>!important;}
    .admin-log-pre{background:#0f172a!important;color:#a3e635!important;}
    .table{border-color:#334155!important;}
    .table thead th{border-color:#334155!important;}
    .table tbody td{border-color:#334155!important;}
    <?php endif; ?>
  </style>
  <?php endif; ?>
</head>
<body class="admin-body">
  <div class="admin-shell">
    <button type="button" class="admin-sidebar-overlay" id="adminSidebarOverlay" aria-label="Close menu"></button>
    <aside class="admin-sidebar" id="adminSidebar">
      <div class="admin-sidebar-main">
        <div class="admin-sidebar-head">
          <div class="d-flex align-items-center justify-content-between gap-3">
            <div class="admin-brand-mark mb-0">Ran Lanka Admin</div>
            <button type="button" class="admin-sidebar-close d-lg-none" id="adminSidebarClose" aria-label="Close sidebar">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
          <div class="admin-user-card">
            <strong><?php echo rl_h($adminUser['full_name'] ?? 'Admin User'); ?></strong>
            <span><?php echo rl_h($adminUser['username'] ?? 'admin'); ?></span>
          </div>
        </div>
        <div class="admin-nav-section">
          <p class="admin-nav-title">Daily Documents</p>
          <nav class="admin-nav">
            <?php if (rl_admin_has_permission('view_dashboard')): ?><a class="<?php echo $activeMenu === 'dashboard' ? 'is-active' : ''; ?>" href="index.php"><i class="bi bi-speedometer2" aria-hidden="true"></i><span>Dashboard</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'invoices' ? 'is-active' : ''; ?>" href="invoices.php"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><span>Create Invoice</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'invoice-list' ? 'is-active' : ''; ?>" href="invoice-list.php"><i class="bi bi-list-ul" aria-hidden="true"></i><span>Invoice List</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'bills' ? 'is-active' : ''; ?>" href="bills.php"><i class="bi bi-receipt" aria-hidden="true"></i><span>Bills</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages') && rl_admin_is_head_office()): ?><a class="<?php echo $activeMenu === 'branch-data' ? 'is-active' : ''; ?>" href="branch-data.php"><i class="bi bi-diagram-3" aria-hidden="true"></i><span>Branch Data</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages') && rl_admin_is_head_office()): ?><a class="<?php echo $activeMenu === 'gem-sell-invoices' ? 'is-active' : ''; ?>" href="gem-sell-invoices.php"><i class="bi bi-gem" aria-hidden="true"></i><span>Gem Sell Invoices</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'gold-testing' ? 'is-active' : ''; ?>" href="gold-testing-reports.php"><i class="bi bi-patch-check" aria-hidden="true"></i><span>Gold Testing</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'financial-reports' ? 'is-active' : ''; ?>" href="financial-reports.php"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i><span>Financial Reports</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages') && rl_admin_is_head_office()): ?><a class="<?php echo $activeMenu === 'valuations' ? 'is-active' : ''; ?>" href="valuations.php"><i class="bi bi-file-earmark-medical" aria-hidden="true"></i><span>Valuation Reports</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages') && rl_admin_is_head_office()): ?><a class="<?php echo $activeMenu === 'board-resolutions' ? 'is-active' : ''; ?>" href="board-resolutions.php"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><span>Board Resolution Documents</span></a><?php endif; ?>
          </nav>
        </div>

        <?php if (rl_admin_is_head_office()): ?><div class="admin-nav-section">
          <p class="admin-nav-title">Call Center</p>
          <nav class="admin-nav">
            <a class="<?php echo $activeMenu === 'call-center' ? 'is-active' : ''; ?>" href="call-center.php"><i class="bi bi-headset" aria-hidden="true"></i><span>Call Center CRM</span></a>
            <a class="<?php echo $activeMenu === 'call-center-summary' ? 'is-active' : ''; ?>" href="call-center-summary.php"><i class="bi bi-search" aria-hidden="true"></i><span>Call Center Summary</span></a>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'customer-history' ? 'is-active' : ''; ?>" href="customer-history.php"><i class="bi bi-person-vcard" aria-hidden="true"></i><span>Customer History</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'inquiries' ? 'is-active' : ''; ?>" href="customer-inquiries.php"><i class="bi bi-list-check" aria-hidden="true"></i><span>Track Requests</span></a><?php endif; ?>
          </nav>
        </div><?php endif; ?>

        <?php if (rl_admin_is_head_office()): ?><div class="admin-nav-section">
          <p class="admin-nav-title">Employees</p>
          <nav class="admin-nav">
              <?php if (rl_admin_has_permission('manage_payroll')): ?><a class="<?php echo $activeMenu === 'payroll' ? 'is-active' : ''; ?>" href="payroll.php"><i class="bi bi-wallet2" aria-hidden="true"></i><span>Employee Paysheets</span></a><a class="<?php echo $activeMenu === 'employee-id-cards' ? 'is-active' : ''; ?>" href="employee-id-cards.php"><i class="bi bi-person-badge" aria-hidden="true"></i><span>Employee ID Cards</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_payroll')): ?><a class="<?php echo $activeMenu === 'employment-confirmations' ? 'is-active' : ''; ?>" href="employment-confirmations.php"><i class="bi bi-file-earmark-person" aria-hidden="true"></i><span>Employment Confirmation Letter</span></a><?php endif; ?>
          </nav>
        </div><?php endif; ?>

        <?php if (rl_admin_is_head_office()): ?><div class="admin-nav-section">
          <details class="admin-nav-group" <?php echo in_array($activeMenu, ['contact-settings','email-settings','analytics-settings','security-settings','rates','deals','ticker','reviews','messages','branch-feedback'], true) ? 'open' : ''; ?>>
            <summary><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span>Other Admin Tools</span></summary>
            <nav class="admin-nav admin-nav-nested">
              <?php if (rl_admin_has_permission('manage_settings')): ?><a class="<?php echo $activeMenu === 'contact-settings' ? 'is-active' : ''; ?>" href="contact-settings.php"><i class="bi bi-person-lines-fill" aria-hidden="true"></i><span>Contact Details</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_settings')): ?><a class="<?php echo $activeMenu === 'email-settings' ? 'is-active' : ''; ?>" href="email-settings.php"><i class="bi bi-envelope-at" aria-hidden="true"></i><span>Email Settings</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_settings')): ?><a class="<?php echo $activeMenu === 'analytics-settings' ? 'is-active' : ''; ?>" href="analytics-settings.php"><i class="bi bi-graph-up" aria-hidden="true"></i><span>Analytics & Tracking</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_settings')): ?><a class="<?php echo $activeMenu === 'security-settings' ? 'is-active' : ''; ?>" href="security-settings.php"><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Security Settings</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_rates')): ?><a class="<?php echo $activeMenu === 'rates' ? 'is-active' : ''; ?>" href="gold-rates.php"><i class="bi bi-cash-coin" aria-hidden="true"></i><span>Gold & Silver Prices</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_deals')): ?><a class="<?php echo $activeMenu === 'deals' ? 'is-active' : ''; ?>" href="deals.php"><i class="bi bi-fire" aria-hidden="true"></i><span>Hot Deals</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_cms')): ?><a class="<?php echo $activeMenu === 'ticker' ? 'is-active' : ''; ?>" href="ticker.php"><i class="bi bi-broadcast" aria-hidden="true"></i><span>Sold Ticker</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_reviews')): ?><a class="<?php echo $activeMenu === 'reviews' ? 'is-active' : ''; ?>" href="reviews.php"><i class="bi bi-star" aria-hidden="true"></i><span>Reviews</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'messages' ? 'is-active' : ''; ?>" href="messages.php"><i class="bi bi-envelope" aria-hidden="true"></i><span>Messages</span></a><?php endif; ?>
              <?php if (rl_admin_has_permission('manage_messages')): ?><a class="<?php echo $activeMenu === 'branch-feedback' ? 'is-active' : ''; ?>" href="branch-feedback.php"><i class="bi bi-chat-square-text" aria-hidden="true"></i><span>Branch Feedback</span></a><?php endif; ?>
            </nav>
          </details>
        </div>
        <div class="admin-nav-section">
          <details class="admin-nav-group" <?php echo in_array($activeMenu, ['media','seo','cms','blogs'], true) ? 'open' : ''; ?>>
            <summary><i class="bi bi-layout-text-window-reverse" aria-hidden="true"></i><span>Content & SEO</span></summary>
            <nav class="admin-nav admin-nav-nested">
            <?php if (rl_admin_has_permission('manage_deals')): ?><a class="<?php echo $activeMenu === 'media' ? 'is-active' : ''; ?>" href="media.php"><i class="bi bi-image" aria-hidden="true"></i><span>Media Library</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_seo')): ?><a class="<?php echo $activeMenu === 'seo' ? 'is-active' : ''; ?>" href="seo.php"><i class="bi bi-search" aria-hidden="true"></i><span>SEO</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_cms')): ?><a class="<?php echo $activeMenu === 'cms' ? 'is-active' : ''; ?>" href="cms.php"><i class="bi bi-layout-text-window-reverse" aria-hidden="true"></i><span>CMS</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_cms')): ?><a class="<?php echo $activeMenu === 'blogs' ? 'is-active' : ''; ?>" href="blog2.php"><i class="bi bi-journal-text" aria-hidden="true"></i><span>Blog Posts</span></a><?php endif; ?>
          </nav>
          </details>
        </div>

        <div class="admin-nav-section">
          <details class="admin-nav-group" <?php echo in_array($activeMenu, ['reports','backups','users','security','logs','error-log','themes','webhooks','email_queue'], true) ? 'open' : ''; ?>>
            <summary><i class="bi bi-gear" aria-hidden="true"></i><span>System</span></summary>
            <nav class="admin-nav admin-nav-nested">
            <?php if (rl_admin_has_permission('view_reports')): ?><a class="<?php echo $activeMenu === 'reports' ? 'is-active' : ''; ?>" href="reports.php"><i class="bi bi-bar-chart" aria-hidden="true"></i><span>Reports</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_backups')): ?><a class="<?php echo $activeMenu === 'backups' ? 'is-active' : ''; ?>" href="backups.php"><i class="bi bi-hdd-stack" aria-hidden="true"></i><span>Backups</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_users')): ?><a class="<?php echo $activeMenu === 'users' ? 'is-active' : ''; ?>" href="users.php"><i class="bi bi-people" aria-hidden="true"></i><span>Users</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_users') && rl_admin_is_head_office()): ?><a class="<?php echo $activeMenu === 'branch-password-requests' ? 'is-active' : ''; ?>" href="branch-password-requests.php"><i class="bi bi-key" aria-hidden="true"></i><span>Branch Password Requests</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_security')): ?><a class="<?php echo $activeMenu === 'security' ? 'is-active' : ''; ?>" href="security.php"><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Security</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('view_logs')): ?><a class="<?php echo $activeMenu === 'logs' ? 'is-active' : ''; ?>" href="logs.php"><i class="bi bi-clipboard-data" aria-hidden="true"></i><span>Logs</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('view_logs')): ?><a class="<?php echo $activeMenu === 'error-log' ? 'is-active' : ''; ?>" href="error-log.php"><i class="bi bi-bug" aria-hidden="true"></i><span>Error Log</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_settings')): ?><a class="<?php echo $activeMenu === 'themes' ? 'is-active' : ''; ?>" href="themes.php"><i class="bi bi-palette" aria-hidden="true"></i><span>Themes</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_settings')): ?><a class="<?php echo $activeMenu === 'webhooks' ? 'is-active' : ''; ?>" href="webhooks.php"><i class="bi bi-diagram-3" aria-hidden="true"></i><span>Webhooks</span></a><?php endif; ?>
            <?php if (rl_admin_has_permission('manage_messages') && rl_admin_is_head_office()): ?><a class="<?php echo $activeMenu === 'email_queue' ? 'is-active' : ''; ?>" href="email-queue.php"><i class="bi bi-send-check" aria-hidden="true"></i><span>Email Queue</span></a><?php endif; ?>
            <a href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>Open Website</span></a>
          </nav>
          </details>
        </div>
        <?php endif; ?>
        <?php if (rl_admin_has_permission('manage_branch_settings')): ?><div class="admin-nav-section">
          <p class="admin-nav-title">Branch Settings</p>
          <nav class="admin-nav"><a class="<?php echo $activeMenu === 'branch-settings' ? 'is-active' : ''; ?>" href="branch-settings.php"><i class="bi bi-telephone" aria-hidden="true"></i><span>Branch Settings</span></a></nav>
        </div><?php endif; ?>
      </div>
      <div class="admin-sidebar-footer">
        <a class="btn btn-outline-light mb-2 w-100" href="change-password.php"><i class="bi bi-key" aria-hidden="true"></i> Change Password</a>
        <a class="btn btn-outline-light admin-logout-btn" href="logout.php">Logout</a>
      </div>
    </aside>

    <main class="admin-content">
      <header class="admin-topbar d-flex align-items-center justify-content-between">
        <div>
          <button type="button" class="admin-mobile-toggle d-lg-none" id="adminSidebarToggle" aria-controls="adminSidebar" aria-expanded="false">
            <i class="bi bi-list"></i>
            <span>Menu</span>
          </button>
          <h1><?php echo rl_h($pageTitle); ?></h1>
          <p><?php echo rl_h($pageSubtitle); ?></p>
        </div>
        <div class="admin-topbar-actions d-flex align-items-center gap-3">
          <?php
          // Notification bell logic
          if (!function_exists('rl_admin_notification_target')) {
            function rl_admin_notification_target($link): string
            {
              $link = trim((string) $link);
              if ($link === '' || $link === '#') {
                return 'index.php';
              }
              if (preg_match('#^https?://#i', $link) || strpos($link, '/') === 0) {
                return $link;
              }
              return preg_replace('#^admin/#i', '', $link);
            }
          }
          if (!isset($db) || !$db) { $db = rl_db(); }
          try {
            rl_ensure_admin_notifications_table();
            $db->exec('DELETE FROM admin_notifications WHERE created_at < CURDATE()');
            $notifCount = (int) $db->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0')->fetchColumn();
            $notifs = $db->query('SELECT * FROM admin_notifications ORDER BY created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
          } catch (Throwable $e) {
            $notifCount = 0; $notifs = [];
          }
          ?>
          <div class="dropdown">
            <a class="nav-link position-relative" href="#" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
              <i class="bi bi-bell fs-4"></i>
              <?php if ($notifCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                  <?php echo $notifCount; ?>
                </span>
              <?php endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm admin-notif-menu" aria-labelledby="notifDropdown">
              <li class="dropdown-header fw-bold">Notifications</li>
              <?php if (empty($notifs)): ?>
                <li><span class="dropdown-item text-muted">No notifications</span></li>
              <?php else: ?>
                <?php foreach ($notifs as $n): ?>
                  <li>
                    <a class="dropdown-item d-flex justify-content-between align-items-start<?php if (!$n['is_read']) echo ' fw-bold'; ?>" href="notification-read.php?id=<?php echo (int) $n['id']; ?>">
                      <span>
                        <?php echo htmlspecialchars($n['message']); ?><br>
                        <small class="text-muted"><?php echo date('Y-m-d H:i', strtotime($n['created_at'])); ?></small>
                      </span>
                      <?php if (!$n['is_read']): ?><span class="badge bg-warning ms-2">New</span><?php endif; ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              <?php endif; ?>
            </ul>
          </div>
          <div class="admin-status-badge <?php echo rl_db_ready() ? 'is-good' : 'is-bad'; ?>">
            <?php echo rl_db_ready() ? 'Database Connected' : 'Database Not Connected'; ?>
          </div>
        </div>
      </header>



