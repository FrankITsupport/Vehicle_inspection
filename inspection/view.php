<?php
$pageTitle = "View Inspection";
require_once __DIR__ . '/../includes/header.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->getCurrentUser();

$inspection_id = intval($_GET['id'] ?? 0);

if (!$inspection_id) {
    $_SESSION['error_message'] = 'Invalid inspection ID.';
    header('Location: ' . ($auth->isManager() ? 'manager/inspections.php' : '../dashboard.php'));
    exit();
}

try {
    $db = Database::getInstance();
    
    // Get inspection details
    $stmt = $db->prepare("
        SELECT i.*, u.full_name as inspector_name, u.username as inspector_username,
               rs.review_status, rs.comments as review_comments, rs.reviewed_at,
               reviewer.full_name as reviewer_name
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
        WHERE i.id = ?
    ");
    $stmt->execute([$inspection_id]);
    $inspection = $stmt->fetch();
    
    if (!$inspection) {
        $_SESSION['error_message'] = 'Inspection not found.';
        header('Location: ' . ($auth->isManager() ? 'manager/inspections.php' : '../dashboard.php'));
        exit();
    }
    
    // Check permissions - users can only view their own inspections unless they're managers
    if (!$auth->isManager() && $inspection['user_id'] !== $currentUser['id']) {
        $_SESSION['error_message'] = 'You do not have permission to view this inspection.';
        header('Location: ../dashboard.php');
        exit();
    }
    
    // Get inspection items
    $stmt = $db->prepare("SELECT * FROM inspection_items WHERE inspection_id = ? ORDER BY id");
    $stmt->execute([$inspection_id]);
    $inspection_items = $stmt->fetchAll();
    
    // Get photos
    $stmt = $db->prepare("SELECT * FROM photos WHERE inspection_id = ? ORDER BY id");
    $stmt->execute([$inspection_id]);
    $photos = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Inspection view error: " . $e->getMessage());
    $_SESSION['error_message'] = 'Failed to load inspection details.';
    header('Location: ' . ($auth->isManager() ? '../manager/inspections.php' : '../dashboard.php'));
    exit();
}

// Handle review actions (for managers)
if ($_POST && isset($_POST['action']) && $auth->isManager()) {
    $action = $_POST['action'];
    $inspection_id_post = intval($_POST['inspection_id'] ?? 0);
    $review_comments = trim($_POST['review_comments'] ?? '');

    if ($inspection_id_post === $inspection_id && in_array($action, ['approve', 'reject'])) {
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

            // Redirect to refresh the page
            header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $inspection_id);
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Failed to process review: " . $e->getMessage();
        }
    }
}
?>

<div class="inspection-view-container">
    <div class="page-header">
        <h1>Inspection Details</h1>
        <div class="header-actions">
            <a href="<?php echo $auth->isManager() ? '../manager/inspections.php' : '../dashboard.php'; ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Print
            </button>
            <button onclick="generatePDF(<?php echo $inspection_id; ?>)" class="btn btn-success">
                <i class="fas fa-download"></i> Download PDF
            </button>
            <?php if ($auth->isManager() && $inspection['status'] === 'pending'): ?>
            <div class="review-actions">
                <button type="button" class="btn btn-success" onclick="openReviewModal('approve')">
                    <i class="fas fa-check"></i> Approve
                </button>
                <button type="button" class="btn btn-danger" onclick="openReviewModal('reject')">
                    <i class="fas fa-times"></i> Reject
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="inspection-details">
        <!-- Basic Information -->
        <div class="detail-section">
            <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <label>Vehicle Registration:</label>
                    <span><?php echo htmlspecialchars($inspection['vehicle_reg']); ?></span>
                </div>
                <div class="info-item">
                    <label>Inspector:</label>
                    <span><?php echo htmlspecialchars($inspection['inspector_name']); ?></span>
                </div>
                <div class="info-item">
                    <label>Inspection Date:</label>
                    <span><?php echo date('F d, Y', strtotime($inspection['inspection_date'])); ?></span>
                </div>
                <div class="info-item">
                    <label>Inspection Time:</label>
                    <span><?php echo $inspection['inspection_time'] ? date('H:i', strtotime($inspection['inspection_time'])) : 'Not specified'; ?></span>
                </div>
                <div class="info-item">
                    <label>Odometer Reading:</label>
                    <span><?php echo htmlspecialchars($inspection['odometer'] ?: 'Not specified'); ?></span>
                </div>
                <div class="info-item">
                    <label>Fuel Amount:</label>
                    <span><?php echo htmlspecialchars($inspection['fuel_amount'] ?: 'Not specified'); ?></span>
                </div>
                <div class="info-item">
                    <label>Vehicle Condition:</label>
                    <span class="condition-badge condition-<?php echo $inspection['acceptable']; ?>">
                        <?php echo strtoupper($inspection['acceptable']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <label>Status:</label>
                    <span class="status-badge status-<?php echo $inspection['status']; ?>">
                        <?php echo ucfirst($inspection['status']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Inspection Checklist -->
        <?php if (!empty($inspection_items)): ?>
        <div class="detail-section">
            <h3><i class="fas fa-clipboard-check"></i> Inspection Checklist</h3>
            <div class="checklist-results">
                <table class="results-table">
                    <thead>
                        <tr>
                            <th>Item/Fault Description</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inspection_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td>
                                <?php if ($item['item_value']): ?>
                                    <span class="check-result check-<?php echo $item['item_value']; ?>">
                                        <?php echo strtoupper($item['item_value']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="check-result not-checked">Not checked</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($item['remarks'] ?: '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Comments -->
        <?php if (!empty($inspection['comments'])): ?>
        <div class="detail-section">
            <h3><i class="fas fa-comment"></i> Inspector Comments</h3>
            <div class="comments-section">
                <p><?php echo nl2br(htmlspecialchars($inspection['comments'])); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Defects -->
        <?php if (!empty($inspection['defects_immediate']) || !empty($inspection['defects_days'])): ?>
        <div class="detail-section">
            <h3><i class="fas fa-exclamation-triangle"></i> Defects Report</h3>
            <div class="defects-section">
                <?php if (!empty($inspection['defects_immediate'])): ?>
                <div class="defect-item immediate">
                    <label><i class="fas fa-exclamation-circle"></i> Immediate Repairs Required:</label>
                    <p><?php echo htmlspecialchars($inspection['defects_immediate']); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($inspection['defects_days'])): ?>
                <div class="defect-item days">
                    <label><i class="fas fa-clock"></i> Repairs within few days:</label>
                    <p><?php echo htmlspecialchars($inspection['defects_days']); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Photos -->
        <?php if (!empty($photos)): ?>
        <div class="detail-section">
            <h3><i class="fas fa-camera"></i> Vehicle Photos</h3>
            <div class="photos-gallery">
                <?php foreach ($photos as $photo): ?>
                <div class="photo-item">
                    <img src="../<?php echo PHOTO_PATH . htmlspecialchars($photo['filename']); ?>" 
                         alt="<?php echo htmlspecialchars($photo['original_name']); ?>"
                         onclick="openImageModal(this.src)">
                    <div class="photo-info">
                        <div class="photo-name"><?php echo htmlspecialchars($photo['original_name']); ?></div>
                        <div class="photo-size"><?php echo formatFileSize($photo['file_size']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Review Information -->
        <?php if ($inspection['review_status']): ?>
        <div class="detail-section">
            <h3><i class="fas fa-stamp"></i> Review Information</h3>
            <div class="review-info">
                <div class="review-item">
                    <label>Review Status:</label>
                    <span class="status-badge status-<?php echo $inspection['review_status']; ?>">
                        <?php echo ucfirst($inspection['review_status']); ?>
                    </span>
                </div>
                <?php if ($inspection['reviewer_name']): ?>
                <div class="review-item">
                    <label>Reviewed by:</label>
                    <span><?php echo htmlspecialchars($inspection['reviewer_name']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($inspection['reviewed_at']): ?>
                <div class="review-item">
                    <label>Review Date:</label>
                    <span><?php echo date('F d, Y H:i', strtotime($inspection['reviewed_at'])); ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($inspection['review_comments'])): ?>
                <div class="review-item">
                    <label>Review Comments:</label>
                    <p><?php echo nl2br(htmlspecialchars($inspection['review_comments'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Review Modal (for managers) -->
<?php if ($auth->isManager() && $inspection['status'] === 'pending'): ?>
<div id="reviewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Review Inspection</h3>
            <span class="modal-close" onclick="closeReviewModal()">&times;</span>
        </div>
        <form id="reviewForm" method="POST">
            <input type="hidden" name="action" id="reviewAction">
            <input type="hidden" name="inspection_id" value="<?php echo $inspection_id; ?>">
            <?php echo csrf_token_field(); ?>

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
<?php endif; ?>

<!-- Image Modal -->
<div id="imageModal" class="image-modal">
    <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
    <img class="image-modal-content" id="modalImage">
</div>

<script>
function openImageModal(src) {
    document.getElementById('modalImage').src = src;
    document.getElementById('imageModal').style.display = 'block';
}

function closeImageModal() {
    document.getElementById('imageModal').style.display = 'none';
}

<?php if ($auth->isManager() && $inspection['status'] === 'pending'): ?>
function openReviewModal(action) {
    const modal = document.getElementById('reviewModal');
    const modalTitle = document.getElementById('modalTitle');
    const reviewAction = document.getElementById('reviewAction');
    const submitBtn = document.getElementById('submitReviewBtn');

    modalTitle.textContent = action === 'approve' ? 'Approve Inspection' : 'Reject Inspection';
    reviewAction.value = action;

    submitBtn.className = 'btn ' + (action === 'approve' ? 'btn-success' : 'btn-danger');
    submitBtn.textContent = action === 'approve' ? 'Approve' : 'Reject';

    modal.style.display = 'block';
}

function closeReviewModal() {
    document.getElementById('reviewModal').style.display = 'none';
    document.getElementById('reviewForm').reset();
}
<?php endif; ?>

// Close modal when clicking outside
window.onclick = function(event) {
    const imageModal = document.getElementById('imageModal');
    if (event.target === imageModal) {
        closeImageModal();
    }

    <?php if ($auth->isManager() && $inspection['status'] === 'pending'): ?>
    const reviewModal = document.getElementById('reviewModal');
    if (event.target === reviewModal) {
        closeReviewModal();
    }
    <?php endif; ?>
}
</script>


<?php 
function formatFileSize($bytes) {
    if ($bytes === 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>