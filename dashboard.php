<?php
$pageTitle = "Dashboard";
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/functions.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->getCurrentUser();

// Get dashboard statistics
try {
    $db = Database::getInstance();
    
    // Total inspections
    $stmt = $db->query("SELECT COUNT(*) as total FROM inspections");
    $totalInspections = $stmt->fetch()['total'];
    
    // Inspections by status
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM inspections GROUP BY status");
    $statusCounts = [];
    while ($row = $stmt->fetch()) {
        $statusCounts[$row['status']] = $row['count'];
    }
    
    // Recent inspections
    if ($auth->isManager() || $auth->isAdmin()) {
        $stmt = $db->query("
            SELECT i.*, u.full_name as inspector_name 
            FROM inspections i 
            JOIN users u ON i.user_id = u.id 
            ORDER BY i.created_at DESC 
            LIMIT 5
        ");
    } else {
        $stmt = $db->query("
            SELECT i.*, u.full_name as inspector_name 
            FROM inspections i 
            JOIN users u ON i.user_id = u.id 
            WHERE i.user_id = ? 
            ORDER BY i.created_at DESC 
            LIMIT 5
        ", [$currentUser['id']]);
    }
    $recentInspections = $stmt->fetchAll();
    
    // Pending reviews (for managers)
    $pendingReviews = 0;
    if ($auth->isManager() || $auth->isAdmin()) {
        $stmt = $db->query("SELECT COUNT(*) as count FROM inspections WHERE status = 'pending'");
        $pendingReviews = $stmt->fetch()['count'];
    }
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalInspections = 0;
    $statusCounts = [];
    $recentInspections = [];
    $pendingReviews = 0;
}
?>

<div class="dashboard-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</p>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <?php if ($auth->isManager() || $auth->isAdmin()): ?>
    <div class="stat-card">
        <div class="stat-icon pending">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $pendingReviews; ?></h3>
            <p>Pending Reviews</p>
        </div>
    </div>
    <?php endif; ?>
    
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
        <div class="stat-icon approved">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $statusCounts['approved'] ?? 0; ?></h3>
            <p>Approved</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon pending">
            <i class="fas fa-hourglass-half"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $statusCounts['pending'] ?? 0; ?></h3>
            <p>Pending</p>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <h2>Quick Actions</h2>
    <div class="action-buttons">
        <a href="inspection/new.php" class="action-btn primary">
            <i class="fas fa-plus-circle"></i>
            <span>New Inspection</span>
        </a>
        
        <?php if ($auth->isManager() || $auth->isAdmin()): ?>
        <a href="manager/inspections.php" class="action-btn secondary">
            <i class="fas fa-list"></i>
            <span>Review Inspections</span>
        </a>
        <?php endif; ?>
        
        <a href="profile.php" class="action-btn tertiary">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
    </div>
</div>

<!-- Recent Activity -->
<div class="recent-activity">
    <h2>Recent Inspections</h2>
    
    <?php if (empty($recentInspections)): ?>
        <div class="empty-state">
            <i class="fas fa-clipboard-list"></i>
            <h3>No inspections yet</h3>
            <p>Get started by creating your first vehicle inspection.</p>
            <a href="inspection/new.php" class="btn btn-primary">Create Inspection</a>
        </div>
    <?php else: ?>
        <div class="inspections-table">
            <table>
                <thead>
                    <tr>
                        <th>Vehicle Reg.</th>
                        <th>Inspector</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentInspections as $inspection): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($inspection['vehicle_reg']); ?></td>
                        <td><?php echo htmlspecialchars($inspection['inspector_name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($inspection['inspection_date'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $inspection['status']; ?>">
                                <?php echo ucfirst($inspection['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="inspection/view.php?id=<?php echo $inspection['id']; ?>" class="btn btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="table-actions">
            <?php if ($auth->isManager() || $auth->isAdmin()): ?>
            <a href="manager/inspections.php" class="btn btn-secondary">View All Inspections</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>