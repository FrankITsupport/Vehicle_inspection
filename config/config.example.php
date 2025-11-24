<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'your_db_name');

// Application configuration
define('APP_NAME', 'Vehicle Inspection System');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', '/'); // Application base path
define('UPLOAD_PATH', 'uploads/');
define('PHOTO_PATH', 'uploads/photos/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']);
define('MAX_PHOTOS_PER_INSPECTION', 5);

// Email Configuration
define('SMTP_HOST', 'mail.yourdomain.com');
define('SMTP_PORT', 465);
define('SMTP_USERNAME', 'your-email@yourdomain.com');
define('SMTP_PASSWORD', 'your-email-password');
define('SMTP_FROM_EMAIL', 'your-email@yourdomain.com');
define('SMTP_FROM_NAME', 'Vehicle Inspection System');

// Email Method Selection
define('USE_BUILTIN_MAIL', false); // Use direct SMTP
define('LOG_NOTIFICATIONS_ONLY', false); // Send real emails

// CSRF Protection functions
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_token_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf_token()) . '">';
}

// Input Validation Functions
function validate_required($value, $field_name = '') {
    if (empty(trim($value))) {
        throw new Exception($field_name ? ucfirst($field_name) . ' is required' : 'Required field is empty');
    }
    return trim($value);
}

function validate_email($email) {
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    return $email;
}

function validate_length($value, $min = null, $max = null, $field_name = '') {
    $length = strlen(trim($value));
    if ($min !== null && $length < $min) {
        throw new Exception($field_name ? ucfirst($field_name) . ' must be at least ' . $min . ' characters' : 'Value too short');
    }
    if ($max !== null && $length > $max) {
        throw new Exception($field_name ? ucfirst($field_name) . ' must be no more than ' . $max . ' characters' : 'Value too long');
    }
    return trim($value);
}

function validate_numeric($value, $field_name = '') {
    if (!is_numeric($value)) {
        throw new Exception($field_name ? ucfirst($field_name) . ' must be a number' : 'Invalid number');
    }
    return $value;
}

function validate_date($date, $field_name = '') {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        throw new Exception($field_name ? ucfirst($field_name) . ' must be a valid date' : 'Invalid date');
    }
    return $date;
}

// Inspection checklist items
define('INSPECTION_ITEMS', [
    'gauges' => 'Gauges (fuel, temperature and Dashboard warning light)',
    'leaks' => 'Leaks (Oil, fuel tanks and water)- check underneath',
    'lighting' => 'Lighting System (Headlights, Brake lights, turn lights, Hazards, Reflectors. No plates)',
    'safety' => 'Safety equipment (Fire extinguishers, reflective triangles)',
    'windscreen' => 'Windscreen- check for cracks or other damage and wiper functionality',
    'ac' => 'AC Fans and Defroster',
    'brakes' => 'Brake system (including brake)-inspect the brake pads and shoes for wear',
    'exhaust' => 'Exhaust system check for any leaks or damage and ensure its secured tightly',
    'mirrors' => 'Mirrors (side mirrors and driving mirror)',
    'tires' => 'Tires (Inflation, threads, lug nuts and spare)-check for cuts, bulges or signs wear',
    'horn' => 'Horn - its functionality',
    'seatbelts' => 'Seat belts',
    'body' => 'Body- check for any new dents',
    'jack' => 'Wheel spanner jack',
    'licenses' => 'Licenses and sticker (Driver, insurance and inspection)'
]);

function sanitize_string($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
?>