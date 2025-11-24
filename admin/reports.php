<?php
$pageTitle = "Reports";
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
    
    // Get report statistics
    $stmt = $db->query("SELECT COUNT(*) as total FROM inspections");
    $totalInspections = $stmt->fetch()['total'];
    
    // Inspections by status
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM inspections GROUP BY status");
    $statusCounts = [];
    while ($row = $stmt->fetch()) {
        $statusCounts[$row['status']] = $row['count'];
    }
    
    // User activity
    $stmt = $db->query("
        SELECT u.role, COUNT(i.id) as inspection_count 
        FROM users u 
        LEFT JOIN inspections i ON u.id = i.user_id 
        GROUP BY u.role
    ");
    $userActivity = [];
    while ($row = $stmt->fetch()) {
        $userActivity[$row['role']] = $row['inspection_count'];
    }
    
    // Recent activity summary
    $stmt = $db->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM inspections 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at) 
        ORDER BY date DESC
    ");
    $dailyActivity = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Reports error: " . $e->getMessage());
    $totalInspections = 0;
    $statusCounts = [];
    $userActivity = [];
    $dailyActivity = [];
}
?>

<div class="reports-container">
    <div class="page-header">
        <h1>System Reports</h1>
        <p>Overview of system usage and statistics</p>
    </div>

    <!-- Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon total">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $totalInspections; ?></h3>
                <p>Total Inspections</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon pending">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $statusCounts['pending'] ?? 0; ?></h3>
                <p>Pending Reviews</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon approved">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $statusCounts['approved'] ?? 0; ?></h3>
                <p>Approved</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon rejected">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $statusCounts['rejected'] ?? 0; ?></h3>
                <p>Rejected</p>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-section">
        <div class="chart-container">
            <h3>Inspections by Status</h3>
            <div class="status-chart">
                <?php if (!empty($statusCounts)): ?>
                    <?php foreach ($statusCounts as $status => $count): ?>
                    <div class="chart-item">
                        <div class="chart-bar" style="width: <?php echo ($count / max($statusCounts)) * 100; ?>%"></div>
                        <div class="chart-label">
                            <span class="status-badge status-<?php echo $status; ?>"><?php echo ucfirst($status); ?></span>
                            <span class="count"><?php echo $count; ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-data">No inspection data available</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="chart-container">
            <h3>User Activity by Role</h3>
            <div class="role-chart">
                <?php if (!empty($userActivity)): ?>
                    <?php foreach ($userActivity as $role => $count): ?>
                    <div class="chart-item">
                        <div class="chart-bar" style="width: <?php echo ($count / max($userActivity)) * 100; ?>%"></div>
                        <div class="chart-label">
                            <span class="role-badge role-<?php echo $role; ?>"><?php echo ucfirst($role); ?></span>
                            <span class="count"><?php echo $count; ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-data">No user activity data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="activity-section">
        <h3>Daily Activity (Last 30 Days)</h3>
        <div class="table-container">
            <table class="activity-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Inspections</th>
                        <th>Day of Week</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyActivity as $activity): ?>
                    <tr>
                        <td><?php echo date('M j, Y', strtotime($activity['date'])); ?></td>
                        <td><?php echo $activity['count']; ?></td>
                        <td><?php echo date('l', strtotime($activity['date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($dailyActivity)): ?>
                    <tr>
                        <td colspan="3" class="no-data">No recent activity data available</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>