<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->getCurrentUser();

// Determine navigation base path
$currentScript = basename($_SERVER['SCRIPT_NAME']);
$isSubdirectoryPage = !in_array($currentScript, ['dashboard.php', 'profile.php']);
$navPrefix = $isSubdirectoryPage ? '../' : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Vehicle Inspection System</title>
    <link rel="stylesheet" href="<?php echo $navPrefix; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo $navPrefix; ?>images/logo.png">
    <link rel="shortcut icon" type="image/png" href="<?php echo $navPrefix; ?>images/logo.png">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <img src="<?php echo $navPrefix; ?>images/logo.png" alt="Logo" onerror="this.style.display='none'">
                    <h3>Inspection System</h3>
                </div>
                <button class="sidebar-close" onclick="toggleSidebar()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="<?php echo $navPrefix; ?>dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <?php if ($auth->isManager() || $auth->isAdmin()): ?>
                <li class="nav-item">
                    <a href="<?php echo $navPrefix; ?>manager/inspections.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'inspections.php') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Inspections</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a href="<?php echo $navPrefix; ?>inspection/new.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'new.php' ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle"></i>
                        <span>New Inspection</span>
                    </a>
                </li>
                
                <?php if ($auth->isAdmin()): ?>
                <li class="nav-item">
                    <a href="<?php echo $navPrefix; ?>admin/users.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'users.php') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo $navPrefix; ?>admin/reports.php" class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'reports.php') !== false ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a href="<?php echo $navPrefix; ?>profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                    <div class="user-role"><?php echo ucfirst($currentUser['role']); ?></div>
                </div>
                <a href="<?php echo $navPrefix; ?>auth/logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </nav>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success_message']); 
                    unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <?php 
                    echo htmlspecialchars($_SESSION['error_message']); 
                    unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>