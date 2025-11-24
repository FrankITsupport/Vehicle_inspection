<?php
// Configure session settings before starting session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 1); // HTTPS only

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

// Start fresh session to avoid conflicts
session_regenerate_id(true);

// Clear all session data
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: /inspection/auth/login.php?logout=1');
exit();
?>