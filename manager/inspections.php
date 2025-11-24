<?php
$pageTitle = "Inspection Review";
require_once __DIR__ . '/../includes/header.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

$auth = new Auth();
$auth->requireAuth();

// Only managers and admins can access this page
if (!$auth->isManager()) {
    header('Location: ../dashboard.php');
    exit();
}

$currentUser = $auth->getCurrentUser();

try {
    $db = Database::getInstance();
    
    // Get filter parameters
    $status_filter = $_GET['status'] ?? 'all';
    $search = $_GET['search'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if ($status_filter !== 'all') {
        $where_conditions[] = "i.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($search)) {
        $where_conditions[] = "(i.vehicle_reg LIKE ? OR u.full_name LIKE ? OR i.comments LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "i.inspection_date >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "i.inspection_date <= ?";
        $params[] = $date_to;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get inspections
    $sql = "
        SELECT i.*, u.full_name as inspector_name, u.username as inspector_username,
               rs.review_status as latest_review_status, rs.comments as review_comments,
               rs.reviewed_at, reviewer.full_name as reviewer_name
        FROM inspections i
        JOIN users u ON i.user_id = u.id
        LEFT JOIN (
            SELECT r1.*
            FROM review_status r1
            INNER JOIN (
                SELECT inspection_id, MAX(reviewed_at) as max_reviewed_at
                FROM review_status
                GROUP BY inspection_id
            ) r2 ON r1.inspection_id = r2.inspection_id AND r1.reviewed_at = r2.max_reviewed_at
        ) rs ON i.id = rs.inspection_id
        LEFT JOIN users reviewer ON rs.reviewed_by = reviewer.id
        $where_clause
        ORDER BY i.created_at DESC
    ";
    
    $stmt = $db->query($sql, $params);
    $inspections = $stmt->fetchAll();
    
    // Get status counts for filters
    $status_counts = [];
    $status_stmt = $db->query("
        SELECT status, COUNT(*) as count 
        FROM inspections 
        GROUP BY status
    ");
    while ($row = $status_stmt->fetch()) {
        $status_counts[$row['status']] = $row['count'];
    }
    
} catch (Exception $e) {
    error_log("Inspection list error: " . $e->getMessage());
    $inspections = [];
    $status_counts = [];
}

// Handle review actions
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    $inspection_id = intval($_POST['inspection_id'] ?? 0);
    $review_comments = trim($_POST['review_comments'] ?? '');
    
    if ($inspection_id > 0 && in_array($action, ['approve', 'reject'])) {
        try {
            $new_status = ($action === 'approve') ? 'approved' : 'rejected';
            
            // Update inspection status
            $stmt = $db->prepare("UPDATE inspections SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $inspection_id]);
            
            // Add review record
            $stmt = $db->prepare("
                INSERT INTO review_status (inspection_id, reviewed_by, review_status, comments)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$inspection_id, $currentUser['id'], $new_status, $review_comments]);
            
            $_SESSION['success_message'] = "Inspection has been " . ($action === 'approve' ? 'approved' : 'rejected') . " successfully.";
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Failed to process review: " . $e->getMessage();
        }
        
        // Redirect to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<div class="inspection-review-container">
    <div class="page-header">
        <h1>Inspection Review</h1>
        <p>Review and manage vehicle inspections</p>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <div class="filter-row">
                <div class="filter-col">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>
                            All Statuses (<?php echo array_sum($status_counts); ?>)
                        </option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>
                            Pending (<?php echo $status_counts['pending'] ?? 0; ?>)
                        </option>
                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>
                            Approved (<?php echo $status_counts['approved'] ?? 0; ?>)
                        </option>
                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>
                            Rejected (<?php echo $status_counts['rejected'] ?? 0; ?>)
                        </option>
                    </select>
                </div>
                
                <div class="filter-col">
                    <label for="search">Search</label>
                    <input type="text" name="search" id="search" class="form-control" 
                           placeholder="Vehicle reg, inspector, comments..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="filter-col">
                    <label for="date_from">Date From</label>
                    <input type="date" name="date_from" id="date_from" class="form-control" 
                           value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                
                <div class="filter-col">
                    <label for="date_to">Date To</label>
                    <input type="date" name="date_to" id="date_to" class="form-control" 
                           value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Inspections List -->
    <div class="inspections-list">
        <?php if (empty($inspections)): ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <h3>No inspections found</h3>
                <p>No inspections match your current filters.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="inspections-table">
                    <thead>
                        <tr>
                            <th>Vehicle Reg.</th>
                            <th>Inspector</th>
                            <th>Inspection Date</th>
                            <th>Odometer</th>
                            <th>Status</th>
                            <th>Review Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inspections as $inspection): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($inspection['vehicle_reg']); ?></strong>
                            </td>
                            <td>
                                <div class="inspector-info">
                                    <div class="inspector-name"><?php echo htmlspecialchars($inspection['inspector_name']); ?></div>
                                    <div class="inspector-username">@<?php echo htmlspecialchars($inspection['inspector_username']); ?></div>
                                </div>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($inspection['inspection_date'])); ?></td>
                            <td><?php echo htmlspecialchars($inspection['odometer'] ?: '-'); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $inspection['status']; ?>">
                                    <?php echo ucfirst($inspection['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($inspection['latest_review_status']): ?>
                                    <div class="review-info">
                                        <div class="review-status"><?php echo ucfirst($inspection['latest_review_status']); ?></div>
                                        <?php if ($inspection['reviewer_name']): ?>
                                            <div class="reviewer">by <?php echo htmlspecialchars($inspection['reviewer_name']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($inspection['reviewed_at']): ?>
                                            <div class="review-date"><?php echo date('M d, Y H:i', strtotime($inspection['reviewed_at'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="no-review">Not reviewed</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a href="../inspection/view.php?id=<?php echo $inspection['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                
                                <?php if ($inspection['status'] === 'pending'): ?>
                                <button type="button" class="btn btn-sm btn-success" onclick="openReviewModal(<?php echo $inspection['id']; ?>, 'approve')">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" onclick="openReviewModal(<?php echo $inspection['id']; ?>, 'reject')">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Review Modal -->
<div id="reviewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Review Inspection</h3>
            <span class="modal-close" onclick="closeReviewModal()">&times;</span>
        </div>
        <form id="reviewForm" method="POST">
            <input type="hidden" name="action" id="reviewAction">
            <input type="hidden" name="inspection_id" id="inspectionId">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="review_comments">Review Comments</label>
                    <textarea id="review_comments" name="review_comments" class="form-control" rows="4" 
                              placeholder="Add your review comments..."></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeReviewModal()">Cancel</button>
                <button type="submit" class="btn" id="submitReviewBtn">Submit Review</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReviewModal(inspectionId, action) {
    const modal = document.getElementById('reviewModal');
    const modalTitle = document.getElementById('modalTitle');
    const reviewAction = document.getElementById('reviewAction');
    const submitBtn = document.getElementById('submitReviewBtn');
    
    modalTitle.textContent = action === 'approve' ? 'Approve Inspection' : 'Reject Inspection';
    reviewAction.value = action;
    document.getElementById('inspectionId').value = inspectionId;
    
    submitBtn.className = 'btn ' + (action === 'approve' ? 'btn-success' : 'btn-danger');
    submitBtn.textContent = action === 'approve' ? 'Approve' : 'Reject';
    
    modal.style.display = 'block';
}

function closeReviewModal() {
    document.getElementById('reviewModal').style.display = 'none';
    document.getElementById('reviewForm').reset();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('reviewModal');
    if (event.target === modal) {
        closeReviewModal();
    }
}
</script>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>