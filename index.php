<?php
/**
 * Vehicle Inspection System - Entry Point
 * This file serves as the main entry point and redirects users appropriately
 */

// Configure session settings before starting session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 1); // HTTPS only

// Start session
session_start();

// Include required files
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/functions.php';

// Initialize authentication
$auth = new Auth();

// Check if user is logged in
if ($auth->isLoggedIn()) {
    // User is logged in - redirect to dashboard
    $currentUser = $auth->getCurrentUser();
    
    // Set success message
    $_SESSION['success_message'] = "Welcome back, " . $currentUser['full_name'] . "!";
    
    // Redirect based on role
    if ($auth->isAdmin()) {
        header('Location: /inspection/dashboard.php?role=admin');
    } elseif ($auth->isManager()) {
        header('Location: /inspection/dashboard.php?role=manager');
    } else {
        header('Location: /inspection/dashboard.php?role=driver');
    }
    exit();
}

// User is not logged in - redirect to login
header('Location: /inspection/auth/login.php');
exit();
?>