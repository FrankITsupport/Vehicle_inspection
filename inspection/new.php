<?php
$pageTitle = "New Inspection";
require_once __DIR__ . '/../includes/header.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/functions.php';

$auth = new Auth();
$auth->requireAuth();
$currentUser = $auth->getCurrentUser();

// Use inspection checklist items from config
$inspectionItems = INSPECTION_ITEMS;
?>

<div class="inspection-form-container">
    <div class="form-header">
        <h1>New Vehicle Inspection</h1>
        <p>Complete the form below to perform a vehicle inspection</p>
    </div>

    <form id="inspectionForm" class="inspection-form" enctype="multipart/form-data" novalidate>
        <!-- Hidden fields -->
        <input type="hidden" name="action" value="create_inspection">
        
        <!-- Basic Information Section -->
        <div class="form-section">
            <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="vehicle_reg">Vehicle Registration *</label>
                        <input type="text" id="vehicle_reg" name="vehicle_reg" class="form-control" 
                               placeholder="e.g. KBU 005M" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="odometer">Odometer Reading</label>
                        <input type="text" id="odometer" name="odometer" class="form-control" 
                               placeholder="e.g. 116,323">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="fuel_amount">Amount Fueled (Litres)</label>
                        <input type="text" id="fuel_amount" name="fuel_amount" class="form-control" 
                               placeholder="e.g. 40">
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="inspection_date">Inspection Date *</label>
                        <input type="date" id="inspection_date" name="inspection_date" class="form-control" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="inspection_time">Inspection Time</label>
                        <input type="time" id="inspection_time" name="inspection_time" class="form-control" 
                               value="<?php echo date('H:i'); ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Inspection Checklist Section -->
        <div class="form-section">
            <h3><i class="fas fa-clipboard-check"></i> Inspection Checklist</h3>
            <p class="section-description">Please evaluate each item as "Yes" (good condition) or "No" (issues found)</p>
            
            <div class="checklist-table">
                <table class="inspection-checklist">
                    <thead>
                        <tr>
                            <th class="item-desc">Item/Fault Description</th>
                            <th class="yes-no">Yes</th>
                            <th class="yes-no">No</th>
                            <th class="remarks-col">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inspectionItems as $key => $label): ?>
                        <tr class="checklist-item">
                            <td class="item-desc"><?php echo htmlspecialchars($label); ?></td>
                            <td class="yes-no">
                                <label class="radio-label">
                                    <input type="radio" name="<?php echo $key; ?>" value="yes">
                                    <span class="radio-custom"></span>
                                </label>
                            </td>
                            <td class="yes-no">
                                <label class="radio-label">
                                    <input type="radio" name="<?php echo $key; ?>" value="no">
                                    <span class="radio-custom"></span>
                                </label>
                            </td>
                            <td class="remarks-col">
                                <input type="text" name="<?php echo $key; ?>_remarks" class="form-control remarks-input" 
                                       placeholder="Enter remarks if applicable">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="form-section">
            <h3><i class="fas fa-comment"></i> Additional Comments</h3>
            <div class="form-group">
                <label for="comments">Comments by Inspector/Driver</label>
                <textarea id="comments" name="comments" class="form-control" rows="4" 
                          placeholder="Write any observations (e.g. check on fan belt...)"></textarea>
            </div>
        </div>

        <!-- Vehicle Condition Section -->
        <div class="form-section">
            <h3><i class="fas fa-clipboard-list"></i> Vehicle Condition Assessment</h3>
            
            <div class="condition-row">
                <div class="condition-col">
                    <div class="form-group">
                        <label>Condition of vehicle acceptable?</label>
                        <select name="acceptable" class="form-control">
                            <option value="yes">YES</option>
                            <option value="no">NO</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="defects-row">
                <div class="defects-col">
                    <div class="form-group">
                        <label for="defects_immediate">Defects noted above need to be repaired immediately</label>
                        <input type="text" id="defects_immediate" name="defects_immediate" class="form-control" 
                               placeholder="Describe immediate repair needs">
                    </div>
                </div>
                <div class="defects-col">
                    <div class="form-group">
                        <label for="defects_days">Defects not urgent (within few days)</label>
                        <input type="text" id="defects_days" name="defects_days" class="form-control" 
                               placeholder="Describe non-urgent repairs">
                    </div>
                </div>
            </div>
        </div>

        <!-- Photo Upload Section -->
        <div class="form-section">
            <h3><i class="fas fa-camera"></i> Vehicle Photos</h3>
            <p class="section-description">Upload up to 5 photos of the vehicle condition (optional)</p>
            
            <div class="photo-upload-container">
                <div class="photo-upload-area" id="photoUploadArea">
                    <div class="upload-placeholder">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <h4>Drag & Drop Photos Here</h4>
                        <p>or <button type="button" class="btn-link" onclick="document.getElementById('photoInput').click()">browse files</button></p>
                        <p class="upload-info">Max 5MB per file, JPG/PNG/GIF only</p>
                    </div>
                </div>
                
                <input type="file" id="photoInput" name="photos[]" multiple accept="image/*" style="display: none;">
                
                <div class="photo-preview-container" id="photoPreviewContainer"></div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="form-actions">
            <button type="button" onclick="window.history.back()" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Cancel
            </button>
            <button type="submit" class="btn btn-primary" id="submitBtn">
                <i class="fas fa-save"></i> Submit Inspection
            </button>
        </div>
    </form>
</div>

<script>
// Photo upload functionality
const photoInput = document.getElementById('photoInput');
const photoUploadArea = document.getElementById('photoUploadArea');
const photoPreviewContainer = document.getElementById('photoPreviewContainer');
const MAX_PHOTOS = 5;
let selectedFiles = [];

function updatePhotoPreview() {
    photoPreviewContainer.innerHTML = '';
    
    selectedFiles.forEach((file, index) => {
        const previewDiv = document.createElement('div');
        previewDiv.className = 'photo-preview';
        previewDiv.innerHTML = `
            <img src="${URL.createObjectURL(file)}" alt="Preview">
            <button type="button" class="remove-photo" onclick="removePhoto(${index})">
                <i class="fas fa-times"></i>
            </button>
            <div class="photo-info">
                <span class="photo-name">${file.name}</span>
                <span class="photo-size">${formatFileSize(file.size)}</span>
            </div>
        `;
        photoPreviewContainer.appendChild(previewDiv);
    });
}

function removePhoto(index) {
    selectedFiles.splice(index, 1);
    updatePhotoPreview();
    updateFileInput();
}

function updateFileInput() {
    const dt = new DataTransfer();
    selectedFiles.forEach(file => dt.items.add(file));
    photoInput.files = dt.files;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function validateFile(file) {
    const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!validTypes.includes(file.type)) {
        alert('Invalid file type. Only JPG, PNG and GIF files are allowed.');
        return false;
    }
    
    if (file.size > maxSize) {
        alert('File size too large. Maximum size is 5MB.');
        return false;
    }
    
    return true;
}

// Handle file input change
photoInput.addEventListener('change', function(e) {
    const files = Array.from(e.target.files);
    
    files.forEach(file => {
        if (validateFile(file) && selectedFiles.length < MAX_PHOTOS) {
            selectedFiles.push(file);
        }
    });
    
    updatePhotoPreview();
});

// Drag and drop functionality
photoUploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.classList.add('drag-over');
});

photoUploadArea.addEventListener('dragleave', function(e) {
    e.preventDefault();
    this.classList.remove('drag-over');
});

photoUploadArea.addEventListener('drop', function(e) {
    e.preventDefault();
    this.classList.remove('drag-over');
    
    const files = Array.from(e.dataTransfer.files);
    
    files.forEach(file => {
        if (validateFile(file) && selectedFiles.length < MAX_PHOTOS) {
            selectedFiles.push(file);
        }
    });
    
    updatePhotoPreview();
});

// Form submission
document.getElementById('inspectionForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    const formData = new FormData(this);
    
    // Add selected files to form data
    selectedFiles.forEach((file, index) => {
        formData.append(`photos[${index}]`, file);
    });
    
    fetch('submit.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'view.php?id=' + data.inspection_id;
        } else {
            alert('Error: ' + data.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Submit Inspection';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while submitting the inspection.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Submit Inspection';
    });
});
</script>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>