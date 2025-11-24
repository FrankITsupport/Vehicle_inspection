<?php
$pageTitle = "Profile";
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/functions.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->getCurrentUser();

// Handle profile update
if ($_POST && isset($_POST['action'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $_SESSION['error_message'] = 'Invalid request. Please try again.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    $action = $_POST['action'];

    if ($action === 'update_profile') {
        try {
            $full_name = validate_required($_POST['full_name'] ?? '', 'full name');
            $full_name = validate_length($full_name, 2, 100, 'full name');
            $full_name = sanitize_string($full_name);

            $email = validate_required($_POST['email'] ?? '', 'email');
            $email = validate_email($email);
            $email = sanitize_string($email);

            $db = Database::getInstance();
            $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $currentUser['id']]);

            $_SESSION['success_message'] = "Profile updated successfully.";

            // Refresh current user data
            $currentUser = $auth->getCurrentUser();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Failed to update profile: " . $e->getMessage();
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<div class="profile-container">
    <div class="profile-header">
        <h1>User Profile</h1>
        <p>Manage your account information</p>
    </div>

    <div class="profile-content">
        <div class="profile-card">
            <h3>Account Information</h3>
            
            <form method="POST" class="profile-form">
                <input type="hidden" name="action" value="update_profile">
                <?php echo csrf_token_field(); ?>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" class="form-control" 
                           value="<?php echo htmlspecialchars($currentUser['username']); ?>" readonly>
                    <small class="form-text">Username cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" 
                           value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="role">User Role</label>
                    <input type="text" id="role" class="form-control" 
                           value="<?php echo ucfirst($currentUser['role']); ?>" readonly>
                    <small class="form-text">Contact administrator to change role</small>
                </div>
                
                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" class="form-control" 
                           value="<?php echo date('F j, Y', strtotime($currentUser['created_at'])); ?>" readonly>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>