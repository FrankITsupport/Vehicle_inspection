<?php
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    private function checkRateLimit($username) {
        $key = 'login_attempts_' . md5($username);
        $now = time();
        $window = 900; // 15 minutes
        $max_attempts = 5;

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'first_attempt' => $now];
        }

        $attempts = &$_SESSION[$key];

        // Reset if window has passed
        if ($now - $attempts['first_attempt'] > $window) {
            $attempts = ['count' => 0, 'first_attempt' => $now];
        }

        if ($attempts['count'] >= $max_attempts) {
            return false; // Rate limited
        }

        $attempts['count']++;
        return true;
    }

    public function login($username, $password) {
        // Check rate limiting
        if (!$this->checkRateLimit($username)) {
            return ['success' => false, 'message' => 'Too many login attempts. Please try again later.'];
        }

        try {
            $stmt = $this->db->query(
                "SELECT id, username, password, role, full_name FROM users WHERE username = ?",
                [$username]
            );
            
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['logged_in'] = true;
                
                return [
                    'success' => true,
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'role' => $user['role'],
                        'full_name' => $user['full_name']
                    ]
                ];
            } else {
                return ['success' => false, 'message' => 'Invalid username or password'];
            }
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed'];
        }
    }
    
    public function logout() {
        session_unset();
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public function isManager() {
        return $this->isLoggedIn() && $_SESSION['role'] === 'manager';
    }
    
    public function isAdmin() {
        return $this->isLoggedIn() && $_SESSION['role'] === 'admin';
    }
    
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    public function requireManager() {
        if (!$this->isManager()) {
            header('Location: dashboard.php');
            exit();
        }
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'full_name' => $_SESSION['full_name']
        ];
    }
    
    public function getAllUsers() {
        if (!$this->isAdmin()) {
            return [];
        }
        
        try {
            $stmt = $this->db->query(
                "SELECT id, username, role, full_name, email, created_at FROM users ORDER BY created_at DESC"
            );
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error fetching users: " . $e->getMessage());
            return [];
        }
    }
}
?>