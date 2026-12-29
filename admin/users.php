<?php
require_once __DIR__ . '/../includes/app.php';

rl_admin_require_login();
rl_admin_require_permission('manage_users');

$pageTitle = 'Admin Users';
$pageSubtitle = 'Manage admin accounts, roles, and module permissions.';
$activeMenu = 'users';
$flash = ['type' => '', 'message' => ''];

$editUser = null;
if (!empty($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach (rl_admin_users() as $u) {
        if ((int) $u['id'] === $editId) {
            $editUser = $u;
            break;
        }
    }
}

// Role permission templates for JS
                $roleTemplates = [
    'superadmin' => array_fill_keys(rl_admin_permissions_catalog(), true),
    'admin'      => array_fill_keys(rl_admin_permissions_catalog(), true),
    'editor'     => [
        'view_dashboard'  => true,
        'manage_deals'    => true,
        'manage_reviews'  => true,
        'manage_messages' => true,
        'manage_cms'      => true,
        'manage_seo'      => true,
        'view_reports'    => true,
    ],
    'branch'     => ['view_dashboard' => true, 'manage_messages' => true, 'manage_branch_settings' => true],
    'viewer'     => ['view_dashboard' => true, 'view_reports' => true, 'view_logs' => true],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        rl_csrf_verify_or_fail();
        $action = (string) ($_POST['action'] ?? 'save_user');

        if ($action === 'delete_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId === (int) (rl_admin_user()['id'] ?? 0)) {
                throw new RuntimeException('You cannot delete your own account.');
            }
            rl_delete_admin_user($userId);
            rl_audit_log('delete_admin_user', 'admin_user', $userId, 'Deleted admin user');
            $flash = ['type' => 'success', 'message' => 'Admin user deleted.'];

        } elseif ($action === 'revoke_sessions') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            rl_admin_session_revoke_user($userId);
            rl_audit_log('revoke_user_sessions', 'admin_user', $userId, 'Revoked all active sessions for user');
            $flash = ['type' => 'success', 'message' => 'All active sessions revoked for that user.'];

        } else {
            $permissionInput = (array) ($_POST['permissions'] ?? []);
            $permissionMap = [];
            foreach (rl_admin_permissions_catalog() as $perm) {
                $permissionMap[$perm] = isset($permissionInput[$perm]);
            }
            if ((string) ($_POST['role'] ?? '') === 'branch') {
                $permissionMap = ['view_dashboard' => true, 'manage_messages' => true, 'manage_branch_settings' => true];
            }

            $userId = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;
            $newPassword = (string) ($_POST['password'] ?? '');

            if ($userId && $newPassword === '') {
                // Edit without password change
                $db = rl_db();
                if (!$db) {
                    throw new RuntimeException('Database connection is not available.');
                }
                $stmt = $db->prepare(
                    'UPDATE admin_users
                     SET username = :username, email = :email, full_name = :full_name,
                         role = :role, branch_slug = :branch_slug, permissions_json = :permissions_json, updated_at = NOW()
                     WHERE id = :id'
                );
                $stmt->execute([
                    'username'         => trim((string) ($_POST['username'] ?? '')),
                    'email'            => trim((string) ($_POST['email'] ?? '')),
                    'full_name'        => trim((string) ($_POST['full_name'] ?? '')),
                    'role'             => trim((string) ($_POST['role'] ?? 'editor')),
                    'branch_slug'      => trim((string) ($_POST['branch_slug'] ?? 'head-office')) ?: 'head-office',
                    'permissions_json' => json_encode($permissionMap),
                    'id'               => $userId,
                ]);
            } else {
                rl_save_admin_user([
                    'id'               => $userId,
                    'username'         => $_POST['username'] ?? '',
                    'email'            => $_POST['email'] ?? '',
                    'full_name'        => $_POST['full_name'] ?? '',
                    'role'             => $_POST['role'] ?? 'editor',
                    'branch_slug'      => $_POST['branch_slug'] ?? 'head-office',
                    'password'         => $newPassword,
                    'permissions_json' => json_encode($permissionMap),
                ]);
            }

            rl_audit_log('save_admin_user', 'admin_user', $userId ?? 0, 'Saved admin user profile');
            header('Location: users.php?saved=1');
            exit;
        }
    } catch (Throwable $exception) {
        rl_log_error('User management error: ' . $exception->getMessage());
        $flash = ['type' => 'danger', 'message' => $exception->getMessage()];
    }
}

if (!empty($_GET['saved'])) {
    $flash = ['type' => 'success', 'message' => 'Admin user saved successfully.'];
}

$users = rl_admin_users();
$permissions = rl_admin_permissions_catalog();

$editPerms = [];
if ($editUser && !empty($editUser['permissions_json'])) {
    $decoded = json_decode((string) $editUser['permissions_json'], true);
    if (is_array($decoded)) {
        $editPerms = $decoded;
    }
}

require __DIR__ . '/partials/top.php';
?>

<?php if ($flash['message'] !== ''): ?>
  <div class="alert alert-<?php echo rl_h($flash['type']); ?>"><?php echo rl_h($flash['message']); ?></div>
<?php endif; ?>

<!-- Role Templates Info -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2>Role Templates</h2>
    <p>Selecting a role auto-fills the permission checkboxes below. You can then customise them individually.</p>
  </div>
  <div class="row g-2">
    <div class="col-md-3"><div class="alert alert-info mb-0 small"><strong>Superadmin / Admin</strong> — All permissions granted.</div></div>
    <div class="col-md-3"><div class="alert alert-success mb-0 small"><strong>Editor</strong> — Dashboard, Deals, Reviews, Messages, CMS, SEO, Reports.</div></div>
    <div class="col-md-3"><div class="alert alert-secondary mb-0 small"><strong>Viewer</strong> — Dashboard, Reports, Logs only.</div></div>
    <div class="col-md-3"><div class="alert alert-warning mb-0 small"><strong>Custom</strong> — Select any role then adjust checkboxes freely.</div></div>
  </div>
</section>

<!-- Create / Edit Form -->
<section class="admin-section-card mb-4">
  <div class="admin-section-head">
    <h2><?php echo $editUser ? 'Edit Admin User' : 'Create Admin User'; ?></h2>
    <?php if ($editUser): ?>
      <a href="users.php" class="btn btn-sm btn-outline-secondary">+ New User</a>
    <?php endif; ?>
  </div>

  <form method="post" class="row g-3">
    <?php echo rl_csrf_field(); ?>
    <input type="hidden" name="action" value="save_user">
    <input type="hidden" name="user_id" value="<?php echo $editUser ? (int) $editUser['id'] : ''; ?>">

    <div class="col-md-3">
      <label class="form-label">Username <span class="text-danger">*</span></label>
      <input class="form-control" type="text" name="username" placeholder="username" required
             value="<?php echo rl_h((string) ($editUser['username'] ?? '')); ?>">
       <div class="form-text">Unique login name for the admin user. Cannot contain spaces.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label">Email</label>
      <input class="form-control" type="email" name="email" placeholder="email@example.com"
             value="<?php echo rl_h((string) ($editUser['email'] ?? '')); ?>">
       <div class="form-text">Optional. Used for password recovery and notifications.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label">Full Name <span class="text-danger">*</span></label>
      <input class="form-control" type="text" name="full_name" placeholder="Full name" required
             value="<?php echo rl_h((string) ($editUser['full_name'] ?? '')); ?>">
       <div class="form-text">Enter the user's real name. This will be shown in audit logs.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label">
        Password <?php echo $editUser ? '<small class="text-muted">(blank = keep current)</small>' : '<span class="text-danger">*</span>'; ?>
      </label>
      <input class="form-control" type="password" name="password" placeholder="Min 8 chars"
             <?php echo !$editUser ? 'minlength="8" required' : ''; ?>>
       <div class="form-text">Set a strong password (min 8 characters). Leave blank to keep current password when editing.</div>
    </div>

    <div class="col-md-4">
      <label class="form-label">Role</label>
      <select class="form-select" name="role" id="roleSelect" onchange="applyRoleTemplate(this.value)">
        <?php foreach (['editor', 'branch', 'admin', 'boss', 'superadmin', 'viewer'] as $r): ?>
          <option value="<?php echo rl_h($r); ?>"
            <?php echo (($editUser['role'] ?? 'editor') === $r) ? 'selected' : ''; ?>>
            <?php echo ucfirst($r); ?>
          </option>
        <?php endforeach; ?>
      </select>
        <div class="form-text">Choose a role to auto-fill permissions. You can adjust permissions below after selecting.</div>
    </div>

    <div class="col-md-4">
      <label class="form-label">Branch access</label>
      <select class="form-select" name="branch_slug">
        <option value="head-office" <?php echo (($editUser['branch_slug'] ?? 'head-office') === 'head-office') ? 'selected' : ''; ?>>Head Office</option>
        <?php foreach (rl_branch_directory() as $branchSlug => $branch): ?>
          <?php if ($branchSlug === 'bambalapitiya-branch') continue; ?>
          <option value="<?php echo rl_h($branchSlug); ?>" <?php echo (($editUser['branch_slug'] ?? '') === $branchSlug) ? 'selected' : ''; ?>><?php echo rl_h((string) ($branch['area'] ?? $branch['name'] ?? $branchSlug)); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="form-text">Branch users can see only invoices and bills created for this branch.</div>
    </div>

    <div class="col-12">
      <label class="form-label fw-semibold">Module Permissions</label>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ($permissions as $perm): ?>
          <?php
          if ($editUser) {
              if (array_key_exists($perm, $editPerms)) {
                  $checked = !empty($editPerms[$perm]);
              } else {
                  $rolePerms = rl_admin_role_permissions((string) ($editUser['role'] ?? 'editor'));
                  $checked = !empty($rolePerms[$perm]);
              }
          } else {
              $checked = true;
          }
          ?>
          <div class="form-check border rounded px-3 py-2 bg-light">
            <input class="form-check-input perm-checkbox" type="checkbox"
                   name="permissions[<?php echo rl_h($perm); ?>]"
                   value="1"
                   id="perm_<?php echo rl_h($perm); ?>"
                   data-perm="<?php echo rl_h($perm); ?>"
                   <?php echo $checked ? 'checked' : ''; ?>>
            <label class="form-check-label small" for="perm_<?php echo rl_h($perm); ?>">
              <?php echo rl_h(str_replace('_', ' ', $perm)); ?>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="col-12">
      <button class="btn btn-admin-primary" type="submit">
        <?php echo $editUser ? 'Update User' : 'Create User'; ?>
      </button>
      <?php if ($editUser): ?>
        <a href="users.php" class="btn btn-outline-secondary ms-2">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<!-- User Table -->
<section class="admin-section-card">
  <div class="admin-section-head">
    <h2>Existing Admin Users</h2>
  </div>

  <div class="table-responsive">
    <table class="table admin-table align-middle">
      <thead>
        <tr>
          <th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Updated</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="6">No users found.</td></tr>
        <?php else: ?>
          <?php foreach ($users as $user): ?>
            <tr class="<?php echo (int) $user['id'] === (int) (rl_admin_user()['id'] ?? 0) ? 'table-active' : ''; ?>">
              <td>
                <?php echo rl_h((string) $user['username']); ?>
                <?php if ((int) $user['id'] === (int) (rl_admin_user()['id'] ?? 0)): ?>
                  <span class="badge bg-primary ms-1">You</span>
                <?php endif; ?>
              </td>
              <td><?php echo rl_h((string) $user['full_name']); ?></td>
              <td><?php echo rl_h((string) ($user['email'] ?? '')); ?></td>
              <td><span class="badge bg-secondary"><?php echo rl_h((string) ($user['role'] ?? 'editor')); ?></span></td>
              <td><?php echo rl_h((string) (($user['branch_slug'] ?? 'head-office') === 'head-office' ? 'Head Office' : ($user['branch_slug'] ?? ''))); ?></td>
              <td><?php echo rl_h((string) ($user['updated_at'] ?? $user['created_at'] ?? '')); ?></td>
              <td class="d-flex gap-1 flex-wrap">
                <a href="users.php?edit=<?php echo (int) $user['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                <?php if ((int) $user['id'] !== (int) (rl_admin_user()['id'] ?? 0)): ?>
                  <form method="post" class="d-inline" title="Force logout all sessions for this user">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="revoke_sessions">
                    <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                    <button class="btn btn-sm btn-outline-warning" type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
                  </form>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this admin user?');">
                    <?php echo rl_csrf_field(); ?>
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                  </form>
                <?php else: ?>
                  <span class="text-muted small">Current user</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
var rolePermissions = <?php echo json_encode($roleTemplates); ?>;
function applyRoleTemplate(role) {
    var perms = rolePermissions[role] || {};
    document.querySelectorAll('.perm-checkbox').forEach(function(cb) {
        cb.checked = !!(perms[cb.getAttribute('data-perm')]);
    });
}
</script>

<?php require __DIR__ . '/partials/bottom.php'; ?>
