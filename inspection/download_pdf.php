<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->getCurrentUser();

$inspection_id = intval($_GET['id'] ?? 0);

if (!$inspection_id) {
    header('Location: ../dashboard.php');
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
        header('Location: ../dashboard.php');
        exit();
    }

    // Check permissions
    if (!$auth->isManager() && $inspection['user_id'] !== $currentUser['id']) {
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
    error_log("PDF generation error: " . $e->getMessage());
    header('Location: ../dashboard.php');
    exit();
}

// Check if JSON data is requested for JavaScript PDF generation
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json');
    echo json_encode([
        'inspection' => $inspection,
        'inspection_items' => $inspection_items,
        'photos' => $photos
    ]);
    exit();
}

// Generate HTML report optimized for PDF conversion
// Users can save this HTML and convert to PDF using browser print functionality
// For proper PDF generation, install Dompdf or TCPDF (see instructions below)

header('Content-Type: text/html');
header('Content-Disposition: attachment; filename="inspection_' . $inspection['vehicle_reg'] . '_' . date('Y-m-d', strtotime($inspection['inspection_date'])) . '.html"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Add PDF conversion instructions at the top
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Vehicle Inspection Report - <?php echo htmlspecialchars($inspection['vehicle_reg']); ?></title>
    <style>
        .pdf-instructions {
            background: #e3f2fd;
            border: 2px solid #2196f3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-family: Arial, sans-serif;
        }
        .pdf-instructions h3 {
            margin: 0 0 10px 0;
            color: #1976d2;
        }
        .pdf-instructions ol {
            margin: 0;
            padding-left: 20px;
        }
        .pdf-instructions li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="pdf-instructions">
        <h3>📄 PDF Conversion Instructions</h3>
        <ol>
            <li>Open this file in your web browser</li>
            <li>Press <strong>Ctrl+P</strong> (or <strong>Cmd+P</strong> on Mac) to open print dialog</li>
            <li>Change destination to "Save as PDF"</li>
            <li>Click "Save" to create your PDF report</li>
        </ol>
        <p><em>For automatic PDF generation, install Dompdf library (see developer notes below)</em></p>
    </div>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            margin: 20px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }

        .header p {
            margin: 5px 0;
            color: #666;
        }

        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }

        .section h2 {
            font-size: 16px;
            color: #333;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .info-row {
            display: table-row;
        }

        .info-item {
            display: table-cell;
            padding: 5px 10px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            width: 150px;
        }

        .info-value {
            color: #555;
        }

        .checklist-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .checklist-table th,
        .checklist-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 11px;
        }

        .checklist-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .status-yes {
            color: #28a745;
            font-weight: bold;
        }

        .status-no {
            color: #dc3545;
            font-weight: bold;
        }

        .comments-section {
            background-color: #f9f9f9;
            padding: 15px;
            border-left: 4px solid #007bff;
            margin-top: 15px;
        }

        .photo-section {
            page-break-before: always;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .photo-item {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }

        .photo-item img {
            max-width: 100%;
            height: auto;
            max-height: 150px;
        }

        .photo-info {
            margin-top: 8px;
            font-size: 10px;
            color: #666;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10px;
            color: #666;
        }

        @page {
            margin: 1in;
            size: A4;
        }

        @media print {
            body {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Vehicle Inspection Report</h1>
        <p>Vehicle Registration: <?php echo htmlspecialchars($inspection['vehicle_reg']); ?></p>
        <p>Inspection Date: <?php echo date('F d, Y', strtotime($inspection['inspection_date'])); ?></p>
        <p>Report Generated: <?php echo date('F d, Y H:i:s'); ?></p>
    </div>

    <!-- Basic Information -->
    <div class="section">
        <h2>Basic Information</h2>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-item">
                    <span class="info-label">Vehicle Registration:</span>
                    <span class="info-value"><?php echo htmlspecialchars($inspection['vehicle_reg']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Inspector:</span>
                    <span class="info-value"><?php echo htmlspecialchars($inspection['inspector_name']); ?></span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-item">
                    <span class="info-label">Inspection Date:</span>
                    <span class="info-value"><?php echo date('F d, Y', strtotime($inspection['inspection_date'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Inspection Time:</span>
                    <span class="info-value"><?php echo $inspection['inspection_time'] ? date('H:i', strtotime($inspection['inspection_time'])) : 'Not specified'; ?></span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-item">
                    <span class="info-label">Odometer Reading:</span>
                    <span class="info-value"><?php echo htmlspecialchars($inspection['odometer'] ?: 'Not specified'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Fuel Amount:</span>
                    <span class="info-value"><?php echo htmlspecialchars($inspection['fuel_amount'] ?: 'Not specified'); ?> Litres</span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-item">
                    <span class="info-label">Vehicle Condition:</span>
                    <span class="info-value"><?php echo strtoupper($inspection['acceptable']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status:</span>
                    <span class="info-value"><?php echo ucfirst($inspection['status']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Inspection Checklist -->
    <?php if (!empty($inspection_items)): ?>
    <div class="section">
        <h2>Inspection Checklist</h2>
        <table class="checklist-table">
            <thead>
                <tr>
                    <th style="width: 60%;">Item/Fault Description</th>
                    <th style="width: 15%;">Status</th>
                    <th style="width: 25%;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inspection_items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td>
                        <?php if ($item['item_value']): ?>
                            <span class="status-<?php echo $item['item_value']; ?>">
                                <?php echo strtoupper($item['item_value']); ?>
                            </span>
                        <?php else: ?>
                            Not checked
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['remarks'] ?: '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Comments -->
    <?php if (!empty($inspection['comments'])): ?>
    <div class="section">
        <h2>Inspector Comments</h2>
        <div class="comments-section">
            <p><?php echo nl2br(htmlspecialchars($inspection['comments'])); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Defects -->
    <?php if (!empty($inspection['defects_immediate']) || !empty($inspection['defects_days'])): ?>
    <div class="section">
        <h2>Defects Report</h2>
        <?php if (!empty($inspection['defects_immediate'])): ?>
        <div class="comments-section">
            <strong>Immediate Repairs Required:</strong><br>
            <?php echo nl2br(htmlspecialchars($inspection['defects_immediate'])); ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($inspection['defects_days'])): ?>
        <div class="comments-section" style="margin-top: 15px;">
            <strong>Repairs within few days:</strong><br>
            <?php echo nl2br(htmlspecialchars($inspection['defects_days'])); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Review Information -->
    <?php if ($inspection['review_status']): ?>
    <div class="section">
        <h2>Review Information</h2>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-item">
                    <span class="info-label">Review Status:</span>
                    <span class="info-value"><?php echo ucfirst($inspection['review_status']); ?></span>
                </div>
                <?php if ($inspection['reviewer_name']): ?>
                <div class="info-item">
                    <span class="info-label">Reviewed by:</span>
                    <span class="info-value"><?php echo htmlspecialchars($inspection['reviewer_name']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($inspection['reviewed_at']): ?>
            <div class="info-row">
                <div class="info-item">
                    <span class="info-label">Review Date:</span>
                    <span class="info-value"><?php echo date('F d, Y H:i', strtotime($inspection['reviewed_at'])); ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($inspection['review_comments'])): ?>
        <div class="comments-section" style="margin-top: 15px;">
            <strong>Review Comments:</strong><br>
            <?php echo nl2br(htmlspecialchars($inspection['review_comments'])); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Photos -->
    <?php if (!empty($photos)): ?>
    <div class="section photo-section">
        <h2>Vehicle Photos</h2>
        <div class="photo-grid">
            <?php foreach ($photos as $photo): ?>
            <div class="photo-item">
                <div style="height: 150px; display: flex; align-items: center; justify-content: center; background: #f5f5f5; border: 1px solid #ddd;">
                    <span style="color: #666; font-size: 11px;">[Photo: <?php echo htmlspecialchars($photo['original_name']); ?>]</span>
                </div>
                <div class="photo-info">
                    <?php echo htmlspecialchars($photo['original_name']); ?><br>
                    Size: <?php echo number_format($photo['file_size'] / 1024, 1); ?> KB
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <p style="font-size: 10px; color: #666; margin-top: 15px;">
            Note: Actual photos are not embedded in this PDF version for file size optimization.
            Photos are available in the web interface.
        </p>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p>Generated by Vehicle Inspection System on <?php echo date('F d, Y H:i:s'); ?></p>
        <p>Report ID: <?php echo $inspection_id; ?> | Inspector: <?php echo htmlspecialchars($inspection['inspector_name']); ?></p>
    </div>
</body>
</html>
<?php
// PDF Generation Setup Instructions:
// ================================
// To enable proper PDF generation, install one of these libraries:
//
// Option 1: Dompdf (Recommended - Pure PHP)
// composer require dompdf/dompdf
//
// Option 2: TCPDF
// composer require tecnickcom/tcpdf
//
// Option 3: FPDF
// Download from http://www.fpdf.org/
//
// After installation, uncomment the appropriate section below
// and comment out the HTML output section.

/*
// Dompdf Implementation (Uncomment when installed):
require_once __DIR__ . '/../vendor/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Configure Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($htmlContent);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('inspection_' . $inspection['vehicle_reg'] . '_' . date('Y-m-d', strtotime($inspection['inspection_date'])) . '.pdf', array('Attachment' => true));
exit();
*/

/*
// TCPDF Implementation (Uncomment when installed):
require_once __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';

$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Vehicle Inspection System');
$pdf->SetAuthor('System');
$pdf->SetTitle('Inspection Report - ' . $inspection['vehicle_reg']);
$pdf->SetSubject('Vehicle Inspection Report');

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 12);

// Output the HTML content
$pdf->writeHTML($htmlContent, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('inspection_' . $inspection['vehicle_reg'] . '_' . date('Y-m-d', strtotime($inspection['inspection_date'])) . '.pdf', 'D');
exit();
*/

// Get the HTML content and output it
// Current Implementation: HTML-to-PDF via Browser
// Browsers can save this as PDF. For better results, install a PDF library above.
$htmlContent = ob_get_clean();
echo $htmlContent;
?>