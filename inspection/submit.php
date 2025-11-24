<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

// Check if user is logged in
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to perform this action.']);
    exit();
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Check if it's a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Get current user
    $currentUser = $auth->getCurrentUser();
    
    // Start transaction
    $conn->beginTransaction();
    
    // Validate required fields
    $vehicle_reg = trim($_POST['vehicle_reg'] ?? '');
    $inspection_date = trim($_POST['inspection_date'] ?? '');
    
    if (empty($vehicle_reg) || empty($inspection_date)) {
        throw new Exception('Vehicle registration and inspection date are required.');
    }
    
    // Sanitize and prepare data
    $odometer = trim($_POST['odometer'] ?? '');
    $fuel_amount = trim($_POST['fuel_amount'] ?? '');
    $inspection_time = trim($_POST['inspection_time'] ?? '');
    $comments = trim($_POST['comments'] ?? '');
    $acceptable = $_POST['acceptable'] ?? 'yes';
    $defects_immediate = trim($_POST['defects_immediate'] ?? '');
    $defects_days = trim($_POST['defects_days'] ?? '');
    
    // Validate acceptable field
    if (!in_array($acceptable, ['yes', 'no'])) {
        $acceptable = 'yes';
    }
    
    // Insert inspection record
    $stmt = $conn->prepare("
        INSERT INTO inspections (
            user_id, vehicle_reg, odometer, fuel_amount, 
            inspection_date, inspection_time, comments, 
            acceptable, defects_immediate, defects_days, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $currentUser['id'],
        $vehicle_reg,
        $odometer,
        $fuel_amount,
        $inspection_date,
        $inspection_time ?: null,
        $comments,
        $acceptable,
        $defects_immediate,
        $defects_days
    ]);
    
    $inspection_id = $conn->lastInsertId();
    
    // Insert inspection items
    $inspection_items = INSPECTION_ITEMS;
    
    $item_stmt = $conn->prepare("
        INSERT INTO inspection_items (inspection_id, item_name, item_value, remarks)
        VALUES (?, ?, ?, ?)
    ");
    
    foreach ($inspection_items as $key => $item_name) {
        $item_value = $_POST[$key] ?? null;
        $remarks = trim($_POST[$key . '_remarks'] ?? '');
        
        if (in_array($item_value, ['yes', 'no']) || !empty($remarks)) {
            $item_stmt->execute([
                $inspection_id,
                $item_name,
                $item_value,
                $remarks
            ]);
        }
    }
    
    // Handle photo uploads
    $upload_dir = __DIR__ . '/../' . PHOTO_PATH;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $photo_count = 0;
    if (isset($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $photo_stmt = $conn->prepare("
            INSERT INTO photos (inspection_id, filename, original_name, file_size, mime_type)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($_FILES['photos']['name'] as $key => $name) {
            if ($_FILES['photos']['error'][$key] === UPLOAD_ERR_OK && $photo_count < MAX_PHOTOS_PER_INSPECTION) {
                $tmp_name = $_FILES['photos']['tmp_name'][$key];
                $file_size = $_FILES['photos']['size'][$key];
                $mime_type = $_FILES['photos']['type'][$key];
                
                // Validate file
                if (in_array($mime_type, $allowed_types) && $file_size <= $max_size) {
                    $file_extension = pathinfo($name, PATHINFO_EXTENSION);
                    $filename = $inspection_id . '_' . uniqid() . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($tmp_name, $filepath)) {
                        $photo_stmt->execute([
                            $inspection_id,
                            $filename,
                            $name,
                            $file_size,
                            $mime_type
                        ]);
                        $photo_count++;
                    }
                }
            }
        }
    }
    
    // Commit transaction
    $conn->commit();

    // Send email alerts to managers and admins (non-blocking)
    $inspectionData = [
        'id' => $inspection_id,
        'vehicle_reg' => $vehicle_reg,
        'inspector_name' => $currentUser['full_name'],
        'inspection_date' => $inspection_date,
        'inspection_time' => $inspection_time,
        'odometer' => $odometer,
        'acceptable' => $acceptable
    ];

    try {
        sendInspectionAlert($inspectionData);
    } catch (Exception $e) {
        // Log email failure but don't fail the inspection submission
        error_log("Email alert failed for inspection {$inspection_id}: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Inspection created successfully.',
        'inspection_id' => $inspection_id,
        'photos_uploaded' => $photo_count
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($conn)) {
        $conn->rollback();
    }
    
    error_log("Inspection submission error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to submit inspection: ' . $e->getMessage()
    ]);
}
?>