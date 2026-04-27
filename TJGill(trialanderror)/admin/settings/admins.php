<?php
/**
 * TJ Grill Admin — Admin User Management
 */
$pageTitle = 'Admin Users';
require_once dirname(__DIR__) . '/includes/auth-check.php';
requireSuperAdmin();

$message = '';
$msgType = 'success';

// Handle add admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'staff';

    if (!$fullName || !$email || !$password) {
        $message = 'All fields are required.';
        $msgType = 'danger';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters.';
        $msgType = 'danger';
    } else {
        $existing = $db->selectOne("SELECT admin_id FROM admins WHERE email = ?", [$email]);
        if ($existing) {
            $message = 'An admin with this email already exists.';
            $msgType = 'danger';
        } else {
            $db->insert('admins', [
                'full_name' => $fullName,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_BCRYPT),
                'role' => in_array($role, ['super_admin','staff']) ? $role : 'staff',
            ]);
            $message = 'Admin user created successfully.';
        }
    }
}

// Handle update role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $adminId = (int)$_POST['admin_id'];
    $newRole = $_POST['role'] ?? 'staff';
    if ($adminId != $_SESSION['admin_id']) {
        $db->update('admins', ['role' => in_array($newRole, ['super_admin','staff']) ? $newRole : 'staff'], 'admin_id = ?', [$adminId]);
        $message = 'Role updated successfully.';
    } else {
        $message = 'You cannot change your own role.';
        $msgType = 'danger';
    }
}

// Handle reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $adminId = (int)$_POST['admin_id'];
    $newPassword = $_POST['new_password'] ?? '';
    if (strlen($newPassword) >= 8) {
        $db->update('admins', ['password' => password_hash($newPassword, PASSWORD_BCRYPT)], 'admin_id = ?', [$adminId]);
        $message = 'Password reset successfully.';
    } else {
        $message = 'Password must be at least 8 characters.';
        $msgType = 'danger';
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin'])) {
    $adminId = (int)$_POST['admin_id'];
    if ($adminId != $_SESSION['admin_id']) {
        $db->delete('admins', 'admin_id = ?', [$adminId]);
        $message = 'Admin user deleted.';
    } else {
        $message = 'You cannot delete your own account.';
        $msgType = 'danger';
    }
}

$admins = $db->selectAll("SELECT * FROM admins ORDER BY role DESC, full_name ASC");

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('settings/store.php') ?>">Settings</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Admin Users</li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-users-cog"></i> Admin Users</h1>
        <p class="page-subtitle"><?= count($admins) ?> admin accounts</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" onclick="openModal('addModal')">
            <i class="fas fa-user-plus"></i> Add Admin
        </button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?>"><i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i> <?= e($message) ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="review-avatar"><?= strtoupper(substr($admin['full_name'], 0, 1)) ?></div>
                            <div>
                                <strong><?= e($admin['full_name']) ?></strong>
                                <?php if ($admin['admin_id'] == $_SESSION['admin_id']): ?>
                                    <span class="badge badge-info badge-sm">You</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= e($admin['email']) ?></td>
                    <td>
                        <span class="badge badge-<?= $admin['role'] === 'super_admin' ? 'primary' : 'secondary' ?>">
                            <?= $admin['role'] === 'super_admin' ? 'Super Admin' : 'Staff' ?>
                        </span>
                    </td>
                    <td><?= formatDate($admin['created_at']) ?></td>
                    <td>
                        <?php if ($admin['admin_id'] != $_SESSION['admin_id']): ?>
                        <div class="action-btns">
                            <button class="btn btn-sm btn-outline" onclick="openRoleModal(<?= $admin['admin_id'] ?>, '<?= e($admin['full_name']) ?>', '<?= $admin['role'] ?>')" title="Change Role">
                                <i class="fas fa-user-shield"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="openPasswordModal(<?= $admin['admin_id'] ?>, '<?= e($admin['full_name']) ?>')" title="Reset Password">
                                <i class="fas fa-key"></i>
                            </button>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this admin?');">
                                <input type="hidden" name="admin_id" value="<?= $admin['admin_id'] ?>">
                                <button type="submit" name="delete_admin" class="btn btn-sm btn-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Admin Modal -->
<div class="modal" id="addModal">
    <div class="modal-backdrop" onclick="closeModal('addModal')"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add Admin User</h3>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="post">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span class="required">*</span></label>
                    <input type="email" name="email" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password <span class="required">*</span></label>
                    <input type="password" name="password" class="form-input" required minlength="8">
                    <small class="form-hint">Min 8 characters</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="staff">Staff</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" name="add_admin" class="btn btn-primary"><i class="fas fa-save"></i> Create Admin</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Role Modal -->
<div class="modal" id="roleModal">
    <div class="modal-backdrop" onclick="closeModal('roleModal')"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-shield"></i> Change Role</h3>
            <button class="modal-close" onclick="closeModal('roleModal')">&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="admin_id" id="roleAdminId">
            <div class="modal-body">
                <p>Change role for <strong id="roleAdminName"></strong>:</p>
                <div class="form-group">
                    <select name="role" id="roleSelect" class="form-select">
                        <option value="staff">Staff</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('roleModal')">Cancel</button>
                <button type="submit" name="update_role" class="btn btn-primary">Update Role</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal" id="passwordModal">
    <div class="modal-backdrop" onclick="closeModal('passwordModal')"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-key"></i> Reset Password</h3>
            <button class="modal-close" onclick="closeModal('passwordModal')">&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="admin_id" id="pwAdminId">
            <div class="modal-body">
                <p>Reset password for <strong id="pwAdminName"></strong>:</p>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-input" required minlength="8">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('passwordModal')">Cancel</button>
                <button type="submit" name="reset_password" class="btn btn-warning">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'SCRIPTS'
<script>
function openRoleModal(id, name, role) {
    document.getElementById('roleAdminId').value = id;
    document.getElementById('roleAdminName').textContent = name;
    document.getElementById('roleSelect').value = role;
    openModal('roleModal');
}
function openPasswordModal(id, name) {
    document.getElementById('pwAdminId').value = id;
    document.getElementById('pwAdminName').textContent = name;
    openModal('passwordModal');
}
</script>
SCRIPTS;
require_once dirname(__DIR__) . '/includes/footer.php';
?>
