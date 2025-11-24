<?php
$pageTitle = "User Management";
require_once __DIR__ . '/../includes/header.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

$auth = new Auth();
$auth->requireAuth();

// Only admins can access this page
if (!$auth->isAdmin()) {
    header('Location: ../dashboard.php');
    exit();
}

$currentUser = $auth->getCurrentUser();

try {
    $db = Database::getInstance();
    
    // Handle user actions
    if ($_POST && isset($_POST['action'])) {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
            $_SESSION['error_message'] = 'Invalid request. Please try again.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
    
        $action = $_POST['action'];
    
        if ($action === 'toggle_status') {
            $user_id = validate_numeric($_POST['user_id'] ?? 0);
            $new_status = validate_required($_POST['new_status'] ?? '', 'status');

            if ($user_id > 0 && in_array($new_status, ['active', 'inactive'])) {
                $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $user_id]);

                $_SESSION['success_message'] = "User status updated successfully.";
            }
        } elseif ($action === 'change_role') {
            $user_id = validate_numeric($_POST['user_id'] ?? 0);
            $new_role = validate_required($_POST['new_role'] ?? '', 'role');

            if ($user_id > 0 && in_array($new_role, ['admin', 'manager', 'driver'])) {
                $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$new_role, $user_id]);

                $_SESSION['success_message'] = "User role updated successfully.";
            }
        } elseif ($action === 'create_user') {
            $username = validate_required($_POST['username'] ?? '', 'username');
            $username = validate_length($username, 3, 50, 'username');
            $username = sanitize_string($username);

            $full_name = validate_required($_POST['full_name'] ?? '', 'full name');
            $full_name = validate_length($full_name, 2, 100, 'full name');
            $full_name = sanitize_string($full_name);

            $email = validate_required($_POST['email'] ?? '', 'email');
            $email = validate_email($email);
            $email = sanitize_string($email);

            $role = validate_required($_POST['role'] ?? '', 'role');
            if (!in_array($role, ['admin', 'manager', 'driver'])) {
                $role = 'driver';
            }

            $password = validate_required($_POST['password'] ?? '', 'password');
            $password = validate_length($password, 6, 255, 'password');

            // Check if username already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $_SESSION['error_message'] = "Username already exists.";
            } else {
                // Create user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $stmt = $db->prepare("INSERT INTO users (username, password, role, full_name, email, status) VALUES (?, ?, ?, ?, ?, 'active')");
                    $stmt->execute([$username, $hashed_password, $role, $full_name, $email]);
                } catch (Exception $e) {
                    // Fallback if status column doesn't exist
                    $stmt = $db->prepare("INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $hashed_password, $role, $full_name, $email]);
                }

                $_SESSION['success_message'] = "User created successfully.";
            }
        } elseif ($action === 'delete_user') {
            $user_id = validate_numeric($_POST['user_id'] ?? 0);

            if ($user_id > 0 && $user_id != $currentUser['id']) {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);

                $_SESSION['success_message'] = "User deleted successfully.";
            } else {
                $_SESSION['error_message'] = "Cannot delete your own account.";
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Get all users - handle case where status column might not exist yet
    try {
        $stmt = $db->query("SELECT id, username, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC");
        $users = $stmt->fetchAll();
    } catch (Exception $e) {
        // Fallback if status column doesn't exist
        $stmt = $db->query("SELECT id, username, full_name, email, role, 'active' as status, created_at FROM users ORDER BY created_at DESC");
        $users = $stmt->fetchAll();
    }
    
} catch (Exception $e) {
    error_log("User management error: " . $e->getMessage());
    $users = [];
}
?>

<div class="user-management-container">
    <div class="page-header">
        <h1>User Management</h1>
        <p>Manage system users and their roles</p>
    </div>

    <div class="users-section">
        <div class="section-header">
            <h2>Users</h2>
            <button type="button" class="btn btn-primary" onclick="openCreateUserModal()">
                <i class="fas fa-plus"></i> Create User
            </button>
        </div>

        <div class="table-container">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td class="actions">
                            <?php if ($user['id'] != $currentUser['id']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $user['status'] === 'active' ? 'inactive' : 'active'; ?>">
                                <?php echo csrf_token_field(); ?>
                                <button type="submit" class="btn btn-sm btn-secondary" 
                                        onclick="return confirm('Toggle user status?')">
                                    <?php echo $user['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline; margin-left: 5px;">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <?php echo csrf_token_field(); ?>
                                <select name="new_role" onchange="this.form.submit()">
                                    <option value="">Change Role</option>
                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="manager" <?php echo $user['role'] === 'manager' ? 'selected' : ''; ?>>Manager</option>
                                    <option value="driver" <?php echo $user['role'] === 'driver' ? 'selected' : ''; ?>>Driver</option>
                                </select>
                            </form>

                            <form method="POST" style="display: inline; margin-left: 5px;">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <?php echo csrf_token_field(); ?>
                                <button type="submit" class="btn btn-sm btn-danger"
                                        onclick="return confirm('Are you sure you want to delete this user?')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                            <?php else: ?>
                            <em>Current user</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div id="createUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New User</h3>
            <span class="modal-close" onclick="closeCreateUserModal()">&times;</span>
        </div>
        <form id="createUserForm" method="POST">
            <input type="hidden" name="action" value="create_user">
            <?php echo csrf_token_field(); ?>

            <div class="modal-body">
                <div class="form-group">
                    <label for="create_username">Username *</label>
                    <input type="text" id="create_username" name="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="create_full_name">Full Name *</label>
                    <input type="text" id="create_full_name" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="create_email">Email *</label>
                    <input type="email" id="create_email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="create_role">Role *</label>
                    <select id="create_role" name="role" class="form-control" required>
                        <option value="driver">Driver</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="create_password">Password *</label>
                    <input type="password" id="create_password" name="password" class="form-control" required minlength="6">
                    <small class="form-text">Minimum 6 characters</small>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeCreateUserModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateUserModal() {
    document.getElementById('createUserModal').style.display = 'block';
}

function closeCreateUserModal() {
    document.getElementById('createUserModal').style.display = 'none';
    document.getElementById('createUserForm').reset();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('createUserModal');
    if (event.target === modal) {
        closeCreateUserModal();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>